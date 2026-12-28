<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Illuminate\Support\Facades\Cache;

final class LocalHorizonControl
{
    public const string CACHE_KEY = 'local:horizon:paused';

    public static function isAvailable(): bool
    {
        return app()->environment('local');
    }

    public static function isPaused(): bool
    {
        if (! self::isAvailable()) {
            return false;
        }

        return (bool) Cache::get(self::CACHE_KEY, false);
    }

    public static function isRunning(): bool
    {
        return ! self::isPaused();
    }

    public static function pause(): void
    {
        if (self::isAvailable()) {
            Cache::forever(self::CACHE_KEY, true);
        }
    }

    public static function resume(): void
    {
        if (self::isAvailable()) {
            Cache::forget(self::CACHE_KEY);
        }
    }

    /**
     * Synchronize a Laravel Horizon MasterSupervisor instance with the local pause state.
     */
    public static function syncMaster(object $master): void
    {
        if (! self::isAvailable()) {
            return;
        }

        if (! property_exists($master, 'working') || ! method_exists($master, 'continue') || ! method_exists($master, 'pause') || ! method_exists($master, 'persist')) {
            return;
        }

        $shouldRun = self::isRunning();

        if ((bool) $master->working === $shouldRun) {
            return;
        }

        $shouldRun ? $master->continue() : $master->pause();
        $master->persist();
    }
}
