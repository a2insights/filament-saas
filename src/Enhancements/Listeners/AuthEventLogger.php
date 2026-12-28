<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tracks user `last_login_at`, `last_login_ip` (Cloudflare-aware) and `last_logout_at`
 * with short cache deduplication to avoid redundant writes on parallel requests.
 */
class AuthEventLogger
{
    public function onUserLogin(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof Model) {
            return;
        }

        $key = is_scalar($user->getKey()) ? (string) $user->getKey() : '';
        if ($key === '') {
            return;
        }

        $cacheKey = "filament_saas_user_login_logged_{$key}";
        if (! Cache::add($cacheKey, true, now()->addMinute())) {
            return;
        }

        try {
            $ip = request()->header('CF-Connecting-IP') ?? request()->ip();
            $updates = [];

            if ($this->hasColumn($user, 'last_login_at')) {
                $updates['last_login_at'] = now();
            }

            if ($this->hasColumn($user, 'last_login_ip')) {
                $updates['last_login_ip'] = is_string($ip) ? $ip : null;
            }

            if ($updates !== []) {
                $user->forceFill($updates)->saveQuietly();
            }
        } catch (Throwable) {
            // Never break login flow if optional tracking columns are unavailable
        }
    }

    public function onUserLogout(Logout $event): void
    {
        $user = $event->user;

        if (! $user instanceof Model) {
            return;
        }

        $key = is_scalar($user->getKey()) ? (string) $user->getKey() : '';
        if ($key !== '') {
            Cache::forget("filament_saas_user_login_logged_{$key}");
        }

        try {
            if ($this->hasColumn($user, 'last_logout_at')) {
                $user->forceFill(['last_logout_at' => now()])->saveQuietly();
            }
        } catch (Throwable) {
            // Never break logout flow
        }
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onUserLogin',
            Logout::class => 'onUserLogout',
        ];
    }

    private function hasColumn(Model $model, string $column): bool
    {
        if (array_key_exists($column, $model->getAttributes()) || in_array($column, $model->getFillable(), true)) {
            return true;
        }

        return $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), $column);
    }
}
