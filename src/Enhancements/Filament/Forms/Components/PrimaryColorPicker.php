<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Support\Colors\Color;
use Illuminate\Support\Arr;

class PrimaryColorPicker extends Field
{
    protected string $view = 'filament-saas::forms.components.primary-color-picker';

    /**
     * @var array<int, string>
     */
    public const DEFAULT_EXCLUDED_COLORS = ['gray', 'zinc', 'neutral', 'stone'];

    /**
     * @var array<string, array<int, string>|string>|Closure|null
     */
    protected array | Closure | null $customColors = null;

    /**
     * @var array<int, string>|Closure|null
     */
    protected array | Closure | null $excludedColors = null;

    /**
     * @param  array<string, array<int, string>|string>|Closure|null  $colors
     */
    public function colors(array | Closure | null $colors): static
    {
        $this->customColors = $colors;

        return $this;
    }

    /**
     * @param  array<int, string>|Closure|null  $colors
     */
    public function exclude(array | Closure | null $colors): static
    {
        $this->excludedColors = $colors;

        return $this;
    }

    /**
     * @return array<string, array<int, string>|string>
     */
    public function getColors(): array
    {
        $custom = $this->evaluate($this->customColors);

        if (is_array($custom)) {
            return $custom;
        }

        $excluded = $this->evaluate($this->excludedColors);

        return static::palette(is_array($excluded) ? $excluded : null);
    }

    /**
     * Return Filament's Tailwind color palette excluding neutral gray tones by default.
     *
     * @param  array<int, string>|null  $exclude
     * @return array<string, array<int, string>>
     */
    public static function palette(?array $exclude = null): array
    {
        /** @var array<string, array<int, string>> $all */
        $all = Color::all();

        /** @var array<string, array<int, string>> $filtered */
        $filtered = Arr::except($all, $exclude ?? self::DEFAULT_EXCLUDED_COLORS);

        return $filtered;
    }

    /**
     * Resolve a stored color key (e.g. 'indigo', 'amber') or hex value ('#3b82f6')
     * into a Filament-compatible color palette array.
     *
     * @param  array<int, string>|string  $default
     * @return array<int, string>|string
     */
    public static function resolveColor(?string $color, array | string $default = Color::Indigo): array | string
    {
        if (! is_string($color) || trim($color) === '') {
            return $default;
        }

        $normalized = strtolower(trim($color));
        $all = Color::all();

        if (isset($all[$normalized])) {
            return $all[$normalized];
        }

        if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $normalized) === 1) {
            return Color::hex($normalized);
        }

        return $default;
    }

    /**
     * Resolve the swatch CSS color value (500 shade or direct string) for rendering.
     *
     * @param  array<int, string>|string  $color
     */
    public static function swatchColor(array | string $color): string
    {
        if (is_array($color)) {
            $shade = $color[500] ?? reset($color);

            return is_string($shade) ? $shade : '#6366f1';
        }

        return $color;
    }
}
