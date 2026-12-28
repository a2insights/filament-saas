<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class WidgetConfigService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    protected array $cache = [];

    /**
     * Base key of widget (e.g. "beta_info_widget").
     */
    public function getWidgetBaseKey(string | object $widget): string
    {
        $class = is_object($widget) ? $widget::class : $widget;

        return Str::snake(class_basename($class));
    }

    /**
     * Complete key, with optional instance identifier (e.g. "beta_info_widget:main").
     */
    public function getWidgetKey(string | object $widget, ?string $instanceId = null): string
    {
        $baseKey = $this->getWidgetBaseKey($widget);

        if (($instanceId === null || $instanceId === '') && is_object($widget) && property_exists($widget, 'widgetInstanceId')) {
            $rawInstanceId = $widget->widgetInstanceId;
            if (is_string($rawInstanceId) || is_int($rawInstanceId)) {
                $candidate = (string) $rawInstanceId;
                if ($candidate !== '') {
                    $instanceId = $candidate;
                }
            }
        }

        return ($instanceId !== null && $instanceId !== '') ? "{$baseKey}:{$instanceId}" : $baseKey;
    }

    /**
     * Get all configuration settings for a given widget instance.
     * Cascades: Code Defaults < Base Config < Instance Config.
     *
     * @return array<string, mixed>
     */
    public function all(string | object $widget, ?string $instanceId = null): array
    {
        $fullKey = $this->getWidgetKey($widget, $instanceId);

        if (isset($this->cache[$fullKey])) {
            return $this->cache[$fullKey];
        }

        $defaults = [];
        $class = is_object($widget) ? $widget::class : $widget;

        if (class_exists($class) && method_exists($class, 'getDefaultWidgetConfiguration')) {
            $rawDefaults = $class::getDefaultWidgetConfiguration();
            if (is_array($rawDefaults)) {
                $defaults = $this->normalizeStringKeyedArray($rawDefaults);
            }
        }

        $baseKey = $this->getWidgetBaseKey($widget);
        $baseConfig = $this->readPersistedConfig($baseKey);
        $instanceConfig = $fullKey !== $baseKey ? $this->readPersistedConfig($fullKey) : [];

        return $this->cache[$fullKey] = array_merge($defaults, $baseConfig, $instanceConfig);
    }

    /**
     * Get a specific configuration value for a widget instance.
     */
    public function get(string | object $widget, ?string $configKey = null, mixed $default = null, ?string $instanceId = null): mixed
    {
        $all = $this->all($widget, $instanceId);

        if ($configKey === null) {
            return $all;
        }

        return data_get($all, $configKey, $default);
    }

    /**
     * Save configuration values for a widget instance (or base widget).
     *
     * @param  array<string, mixed>|string  $keyOrData
     */
    public function set(string | object $widget, string | array $keyOrData, mixed $value = null, ?string $instanceId = null): void
    {
        $fullKey = $this->getWidgetKey($widget, $instanceId);
        $current = $this->all($widget, $instanceId);

        if (is_array($keyOrData)) {
            $updated = array_merge($current, $keyOrData);
        } else {
            $current[$keyOrData] = $value;
            $updated = $current;
        }

        $this->cache[$fullKey] = $updated;
        $this->writePersistedConfig($fullKey, $updated);
    }

    /**
     * Reset widget instance (or base widget) configuration.
     */
    public function reset(string | object $widget, ?string $instanceId = null): void
    {
        $fullKey = $this->getWidgetKey($widget, $instanceId);
        unset($this->cache[$fullKey]);

        $this->deletePersistedConfig($fullKey);
    }

    public function clearCache(): void
    {
        $this->cache = [];
    }

    protected function getSettingsTable(): string
    {
        $table = config('filament-saas.dashboard.widget_config.table')
            ?? config('settings.repositories.database.table', 'settings');

        return is_string($table) && $table !== '' ? $table : 'settings';
    }

    protected function getSettingsGroup(): string
    {
        $group = config('filament-saas.dashboard.widget_config.group', 'widgets');

        return is_string($group) && $group !== '' ? $group : 'widgets';
    }

    protected function getSettingsConnection(): ?string
    {
        $connection = config('filament-saas.dashboard.widget_config.connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }

    protected function hasSettingsTable(): bool
    {
        try {
            $connection = $this->getSettingsConnection();

            return ($connection !== null ? Schema::connection($connection) : Schema::getFacadeRoot())
                ->hasTable($this->getSettingsTable());
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function readPersistedConfig(string $name): array
    {
        if (! $this->hasSettingsTable()) {
            return [];
        }

        try {
            $row = DB::connection($this->getSettingsConnection())
                ->table($this->getSettingsTable())
                ->where('group', $this->getSettingsGroup())
                ->where('name', $name)
                ->first();

            if (! is_object($row) || ! isset($row->payload) || ! is_string($row->payload) || $row->payload === '') {
                return [];
            }

            $decoded = json_decode($row->payload, true);

            return is_array($decoded) ? $this->normalizeStringKeyedArray($decoded) : [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function writePersistedConfig(string $name, array $data): void
    {
        if (! $this->hasSettingsTable()) {
            return;
        }

        try {
            $connection = DB::connection($this->getSettingsConnection());
            $table = $this->getSettingsTable();
            $group = $this->getSettingsGroup();
            $now = now();
            $encoded = json_encode($data, JSON_THROW_ON_ERROR);

            $exists = $connection->table($table)
                ->where('group', $group)
                ->where('name', $name)
                ->exists();

            if ($exists) {
                $connection->table($table)
                    ->where('group', $group)
                    ->where('name', $name)
                    ->update([
                        'payload' => $encoded,
                        'locked' => false,
                        'updated_at' => $now,
                    ]);
            } else {
                $connection->table($table)->insert([
                    'group' => $group,
                    'name' => $name,
                    'payload' => $encoded,
                    'locked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } catch (Throwable) {
            // Keep in-memory cache intact even if persistence is unavailable
        }
    }

    protected function deletePersistedConfig(string $name): void
    {
        if (! $this->hasSettingsTable()) {
            return;
        }

        try {
            DB::connection($this->getSettingsConnection())
                ->table($this->getSettingsTable())
                ->where('group', $this->getSettingsGroup())
                ->where('name', $name)
                ->delete();
        } catch (Throwable) {
            //
        }
    }

    /**
     * @param  array<mixed, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeStringKeyedArray(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }
}
