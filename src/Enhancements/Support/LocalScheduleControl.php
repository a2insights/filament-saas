<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Illuminate\Support\Facades\Cache;

final class LocalScheduleControl
{
    public const string CACHE_KEY = 'local:schedule:disabled';

    public static function isAvailable(): bool
    {
        return app()->environment('local');
    }

    public static function isDisabled(): bool
    {
        if (! self::isAvailable()) {
            return false;
        }

        return (bool) Cache::get(self::CACHE_KEY, false);
    }

    public static function isEnabled(): bool
    {
        return ! self::isDisabled();
    }

    public static function disable(): void
    {
        if (self::isAvailable()) {
            Cache::forever(self::CACHE_KEY, true);
        }
    }

    public static function enable(): void
    {
        if (self::isAvailable()) {
            Cache::forget(self::CACHE_KEY);
        }
    }
}
