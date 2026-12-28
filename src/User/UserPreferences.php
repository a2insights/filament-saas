<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\User;

use ArrayAccess;
use Illuminate\Support\Facades\Auth;
use ReflectionProperty;
use Spatie\LaravelData\Data;

/**
 * @implements ArrayAccess<string, mixed>
 */
class UserPreferences extends Data implements ArrayAccess
{
    /**
     * @param  array<int, string>  $dismissed_alerts
     * @param  array<int, string>  $collapsed_alerts
     * @param  array<int, string>  $expanded_summaries
     * @param  array<int, string>  $collapsed_summaries
     * @param  array<int, string>  $collapsed_infolist_blocks
     * @param  array<int, string>  $open_table_filters
     * @param  array<int, string>  $collapsed_table_filters
     */
    public function __construct(
        public ?string $app_theme = 'default',
        public ?string $infolist_theme = null,
        public ?string $navigation_layout = 'sidebar',
        public ?int $zoom_level = 100,
        public ?int $infolist_font_size = 100,
        public array $dismissed_alerts = [],
        public array $collapsed_alerts = [],
        public bool $show_alerts_globally = true,
        public ?string $last_seen_version = null,
        public bool $show_summary_widgets = false,
        public array $expanded_summaries = [],
        public array $collapsed_summaries = [],
        public bool $infolist_header_collapsed = false,
        public bool $infolist_stats_collapsed = false,
        public array $collapsed_infolist_blocks = [],
        public bool $table_filters_open_by_default = true,
        public array $open_table_filters = [],
        public array $collapsed_table_filters = [],
    ) {}

    public static function current(): self
    {
        $user = Auth::user();
        $preferences = $user !== null && isset($user->preferences) ? $user->preferences : null;

        return $preferences instanceof self ? $preferences : new self;
    }

    public static function normalizeSummaryKey(?string $key = null): string
    {
        if (filled($key)) {
            $normalized = rtrim('/' . ltrim($key, '/'), '/');

            return $normalized !== '' ? $normalized : '/';
        }

        if (! app()->bound('request')) {
            return '/';
        }

        $request = request();
        $path = '/' . ltrim($request->path(), '/');

        if (str_starts_with($path, '/livewire')) {
            $referer = (string) $request->header('Referer', '');
            $refererPath = parse_url($referer, PHP_URL_PATH);

            if (is_string($refererPath) && $refererPath !== '') {
                $path = '/' . ltrim($refererPath, '/');
            }
        }

        $normalized = rtrim($path, '/');

        return $normalized !== '' ? $normalized : '/';
    }

    public function isSummaryVisible(?string $summaryKey = null): bool
    {
        $key = self::normalizeSummaryKey($summaryKey);

        if (in_array($key, $this->expanded_summaries, true)) {
            return true;
        }

        if (in_array($key, $this->collapsed_summaries, true)) {
            return false;
        }

        return $this->show_summary_widgets;
    }

    public static function isSummaryVisibleForCurrentUser(?string $summaryKey = null): bool
    {
        return self::current()->isSummaryVisible($summaryKey);
    }

    public function isInfolistHeaderCollapsed(?string $layoutKey = null): bool
    {
        if (filled($layoutKey)) {
            if (in_array("{$layoutKey}:header:expanded", $this->collapsed_infolist_blocks, true)) {
                return false;
            }

            if (in_array("{$layoutKey}:header", $this->collapsed_infolist_blocks, true)) {
                return true;
            }
        }

        if (in_array('header:expanded', $this->collapsed_infolist_blocks, true)) {
            return false;
        }

        if (in_array('header', $this->collapsed_infolist_blocks, true)) {
            return true;
        }

        return $this->infolist_header_collapsed;
    }

    public static function isInfolistHeaderCollapsedForCurrentUser(?string $layoutKey = null): bool
    {
        return self::current()->isInfolistHeaderCollapsed($layoutKey);
    }

    public function isInfolistStatsCollapsed(?string $layoutKey = null): bool
    {
        if (filled($layoutKey)) {
            if (in_array("{$layoutKey}:stats:expanded", $this->collapsed_infolist_blocks, true)) {
                return false;
            }

            if (in_array("{$layoutKey}:stats", $this->collapsed_infolist_blocks, true)) {
                return true;
            }
        }

        if (in_array('stats:expanded', $this->collapsed_infolist_blocks, true)) {
            return false;
        }

        if (in_array('stats', $this->collapsed_infolist_blocks, true)) {
            return true;
        }

        return $this->infolist_stats_collapsed;
    }

    public static function isInfolistStatsCollapsedForCurrentUser(?string $layoutKey = null): bool
    {
        return self::current()->isInfolistStatsCollapsed($layoutKey);
    }

    public static function normalizeModuleKey(?string $key = null): string
    {
        if (blank($key)) {
            return 'default';
        }

        return strtolower(trim(str_replace(['\\', '/', '_'], '-', $key)));
    }

    public function isTableFiltersOpen(string $moduleKey, ?bool $default = null): bool
    {
        $normalized = self::normalizeModuleKey($moduleKey);

        if (in_array($normalized, $this->open_table_filters, true)) {
            return true;
        }

        if (in_array($normalized, $this->collapsed_table_filters, true)) {
            return false;
        }

        return $default ?? $this->table_filters_open_by_default;
    }

    public static function isTableFiltersOpenForCurrentUser(string $moduleKey, ?bool $default = null): bool
    {
        return self::current()->isTableFiltersOpen($moduleKey, $default);
    }

    public function offsetExists(mixed $offset): bool
    {
        return is_string($offset) && property_exists($this, $offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        if (! is_string($offset) || ! property_exists($this, $offset)) {
            return null;
        }

        return (new ReflectionProperty($this, $offset))->getValue($this);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (! is_string($offset) || ! property_exists($this, $offset)) {
            return;
        }

        (new ReflectionProperty($this, $offset))->setValue($this, $value);
    }

    public function offsetUnset(mixed $offset): void
    {
        if (! is_string($offset) || ! property_exists($this, $offset)) {
            return;
        }

        (new ReflectionProperty($this, $offset))->setValue($this, null);
    }
}
