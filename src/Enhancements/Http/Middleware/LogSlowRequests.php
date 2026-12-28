<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Redis\Events\CommandExecuted;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class LogSlowRequests
{
    /**
     * Octane keeps PHP workers alive across requests. Registering DB::listen()
     * inside handle() would add another permanent listener on every request.
     */
    private static bool $queryListenerRegistered = false;

    private static bool $collectingQueries = false;

    private static int $queryCount = 0;

    private static float $queryTimeMs = 0.0;

    /** @var array<string, array{sql: string, connection: string, count: int, total_ms: float, max_ms: float}> */
    private static array $queryGroups = [];

    private static bool $redisListenerRegistered = false;

    private static int $redisCommandCount = 0;

    private static float $redisTimeMs = 0.0;

    /** @var array<string, array{count: int, total_ms: float, max_ms: float}> */
    private static array $redisCommands = [];

    /**
     * Log requests that are slow overall or spend a significant time in SQL.
     * SQL bindings and request inputs are deliberately never recorded.
     *
     * @param  Closure(Request): mixed  $next
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $enabled = (bool) config('filament-saas.performance.enabled', config('performance.enabled', true));
        $ignorePaths = array_values(array_filter(
            Arr::wrap(config('filament-saas.performance.ignore_paths', config('performance.ignore_paths', []))),
            is_string(...),
        ));

        if (! $enabled || ($ignorePaths !== [] && $request->is(...$ignorePaths))) {
            return $next($request);
        }

        $startedAt = hrtime(true);
        $this->registerQueryListenerOnce();
        self::$queryCount = 0;
        self::$queryTimeMs = 0.0;
        self::$queryGroups = [];
        self::$redisCommandCount = 0;
        self::$redisTimeMs = 0.0;
        self::$redisCommands = [];
        self::$collectingQueries = true;
        $this->registerRedisListenerOnce();

        $response = null;

        try {
            $response = $next($request);
        } finally {
            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;
            self::$collectingQueries = false;
            $queryTimeMs = round(self::$queryTimeMs, 2);
            $durationMs = round($durationMs, 2);
            $redisTimeMs = round(self::$redisTimeMs, 2);
            $slowRequestMs = (float) config('filament-saas.performance.slow_request_ms', config('performance.slow_request_ms', 1500));
            $slowDatabaseMs = (float) config('filament-saas.performance.slow_sql_ms', config('performance.slow_database_ms', 500));

            if ($durationMs >= $slowRequestMs || $queryTimeMs >= $slowDatabaseMs) {
                $rawChannel = (string) config('filament-saas.performance.log_channel', config('performance.log_channel', 'stack'));
                $channel = $rawChannel !== '' ? $rawChannel : 'stack';
                $referer = $request->header('referer');
                $route = $request->route();
                $context = [
                    'method' => $request->method(),
                    'path' => '/' . ltrim($request->path(), '/'),
                    'referer_path' => is_string($referer) && $referer !== ''
                        ? parse_url($referer, PHP_URL_PATH)
                        : null,
                    'route' => is_object($route) && method_exists($route, 'getName') ? $route->getName() : null,
                    'status' => is_object($response) && method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null,
                    'duration_ms' => $durationMs,
                    'database' => [
                        'query_count' => self::$queryCount,
                        'duration_ms' => $queryTimeMs,
                        'top_queries' => $this->topQueryGroups(),
                    ],
                    'redis' => [
                        'command_count' => self::$redisCommandCount,
                        'duration_ms' => $redisTimeMs,
                        'commands' => self::$redisCommands,
                    ],
                    'php_other_ms' => round(max(0, $durationMs - $queryTimeMs - $redisTimeMs), 2),
                    'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                    'environment' => app()->environment(),
                ];

                Log::channel($channel)->warning('Slow HTTP request', $context);

                if ((bool) config('filament-saas.performance.log_stderr', config('performance.log_stderr', false)) && $channel !== 'stderr') {
                    Log::channel('stderr')->warning('Slow HTTP request', $context);
                }
            }
        }

        return $response;
    }

    private function registerQueryListenerOnce(): void
    {
        if (self::$queryListenerRegistered) {
            return;
        }

        DB::listen(static function (QueryExecuted $query): void {
            if (! self::$collectingQueries) {
                return;
            }

            $queryTime = (float) $query->time;
            self::$queryCount++;
            self::$queryTimeMs += $queryTime;

            $sql = self::redactSqlLiterals($query->sql);
            $key = $query->connectionName . ':' . sha1($sql);
            self::$queryGroups[$key] ??= [
                'sql' => $sql,
                'connection' => $query->connectionName,
                'count' => 0,
                'total_ms' => 0.0,
                'max_ms' => 0.0,
            ];
            self::$queryGroups[$key]['count']++;
            self::$queryGroups[$key]['total_ms'] += $queryTime;
            self::$queryGroups[$key]['max_ms'] = max(self::$queryGroups[$key]['max_ms'], $queryTime);
        });

        self::$queryListenerRegistered = true;
    }

    private function registerRedisListenerOnce(): void
    {
        if (self::$redisListenerRegistered) {
            return;
        }

        try {
            Redis::enableEvents();
            Redis::listen(static function (CommandExecuted $event): void {
                if (! self::$collectingQueries) {
                    return;
                }

                $command = strtoupper($event->command);
                $eventTime = (float) $event->time;
                self::$redisCommandCount++;
                self::$redisTimeMs += $eventTime;
                self::$redisCommands[$command] ??= [
                    'count' => 0,
                    'total_ms' => 0.0,
                    'max_ms' => 0.0,
                ];
                self::$redisCommands[$command]['count']++;
                self::$redisCommands[$command]['total_ms'] += $eventTime;
                self::$redisCommands[$command]['max_ms'] = max(self::$redisCommands[$command]['max_ms'], $eventTime);
            });
        } catch (Throwable) {
            // Redis may not be configured in all applications or test environments
        }

        self::$redisListenerRegistered = true;
    }

    /**
     * @return array<int, array{connection: string, count: int, total_ms: float, max_ms: float, sql: string}>
     */
    private function topQueryGroups(): array
    {
        $groups = array_values(self::$queryGroups);
        usort($groups, static fn (array $a, array $b): int => $b['total_ms'] <=> $a['total_ms']);

        return array_map(static fn (array $group): array => [
            'connection' => $group['connection'],
            'count' => $group['count'],
            'total_ms' => round($group['total_ms'], 2),
            'max_ms' => round($group['max_ms'], 2),
            'sql' => $group['sql'],
        ], array_slice($groups, 0, 8));
    }

    public static function redactSqlLiterals(string $sql): string
    {
        $sql = preg_replace("/'(?:''|\\\\.|[^'])*'/s", "'?'", $sql) ?? $sql;

        return preg_replace('/(?<![A-Za-z0-9_])[-+]?\\d+(?:\\.\\d+)?(?![A-Za-z0-9_])/', '?', $sql) ?? $sql;
    }
}
