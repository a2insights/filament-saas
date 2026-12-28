<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use ErrorException;
use Illuminate\Support\Facades\Log;
use Illuminate\View\Compilers\BladeCompiler;
use Throwable;

/**
 * BladeCompiler resilient to compiled view file ownership conflicts.
 *
 * When a compiled view was created by another OS user (e.g. Docker container / Octane / root deploy),
 * touch() or file_put_contents() can fail with "Utime failed" or "Permission denied".
 * This compiler self-heals by unlinking and recreating the compiled file as the current user.
 */
class SafeBladeCompiler extends BladeCompiler
{
    /**
     * @param  string|null  $path
     */
    public function compile($path = null): void
    {
        try {
            parent::compile($path);
        } catch (ErrorException $e) {
            if (! $this->isOwnershipFailure($e)) {
                throw $e;
            }

            $compiledPath = $this->getCompiledPath($this->getPath());

            if ($this->rebuildCompiledFile($compiledPath)) {
                Log::warning('SafeBladeCompiler: compiled view recreated after ownership conflict.', [
                    'view' => $this->getPath(),
                    'compiled' => $compiledPath,
                    'error' => $e->getMessage(),
                ]);
            } else {
                throw $e;
            }
        }
    }

    private function isOwnershipFailure(ErrorException $e): bool
    {
        return str_contains($e->getMessage(), 'Utime failed')
            || (str_contains($e->getMessage(), 'Failed to open stream')
                && str_contains($e->getMessage(), 'Permission denied'));
    }

    private function rebuildCompiledFile(string $compiledPath): bool
    {
        try {
            $directory = dirname($compiledPath);

            if (! is_dir($directory) || ! is_writable($directory)) {
                return false;
            }

            $contents = $this->compileString($this->files->get($this->getPath()));

            if ($this->getPath() !== '') {
                $contents = $this->appendFilePath($contents);
            }

            @unlink($compiledPath);

            $this->files->put($compiledPath, $contents);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
