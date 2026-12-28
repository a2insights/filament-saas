<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionEnum;
use UnitEnum;

class EnumColorResolver
{
    /**
     * Map a Filament color name to a Tailwind CSS gradient string.
     */
    public static function gradientForColor(mixed $color): string
    {
        if (is_array($color)) {
            return 'from-blue-600 to-blue-800';
        }

        $colorName = is_scalar($color) ? strtolower(trim((string) $color)) : '';

        return match ($colorName) {
            'info', 'blue', 'sky', 'cyan' => 'from-blue-600 to-blue-800',
            'warning', 'amber', 'orange', 'yellow' => 'from-amber-600 to-amber-800',
            'danger', 'red', 'rose' => 'from-red-600 to-red-800',
            'success', 'green', 'emerald' => 'from-emerald-600 to-teal-800',
            'teal' => 'from-teal-600 to-emerald-800',
            'indigo' => 'from-indigo-600 to-violet-800',
            'purple', 'violet', 'fuchsia' => 'from-violet-600 to-purple-800',
            'slate', 'gray', 'zinc', 'neutral', 'stone' => 'from-slate-600 to-slate-800',
            default => 'from-primary-600 to-primary-800',
        };
    }

    /**
     * Map a Filament color name to a Tailwind CSS background swatch class.
     */
    public static function swatchForColor(mixed $color): string
    {
        if (is_array($color)) {
            return 'bg-blue-600';
        }

        $colorName = is_scalar($color) ? strtolower(trim((string) $color)) : '';

        return match ($colorName) {
            'info', 'blue', 'sky', 'cyan' => 'bg-blue-600',
            'warning', 'amber', 'orange', 'yellow' => 'bg-amber-600',
            'danger', 'red', 'rose' => 'bg-red-600',
            'success', 'green', 'emerald' => 'bg-emerald-600',
            'teal' => 'bg-teal-600',
            'indigo' => 'bg-indigo-600',
            'purple', 'violet', 'fuchsia' => 'bg-violet-600',
            'slate', 'gray', 'zinc', 'neutral', 'stone' => 'bg-slate-600',
            default => 'bg-primary-600',
        };
    }

    /**
     * Resolve color and label from a BackedEnum / UnitEnum instance or model attribute.
     *
     * @return array{color: string|null, label: string|null, gradient: string, swatch: string}
     */
    public static function resolve(mixed $value): array
    {
        $color = null;
        $label = null;

        if ($value instanceof HasColor) {
            $resolvedColor = $value->getColor();
            $color = is_string($resolvedColor) ? $resolvedColor : null;
        }

        if ($value instanceof HasLabel) {
            $resolvedLabel = $value->getLabel();
            $label = $resolvedLabel instanceof Htmlable ? $resolvedLabel->toHtml() : (is_string($resolvedLabel) ? $resolvedLabel : null);
        } elseif ($value instanceof BackedEnum) {
            $label = Str::headline((string) $value->value);
        } elseif ($value instanceof UnitEnum) {
            $label = Str::headline($value->name);
        }

        return [
            'color' => $color,
            'label' => $label,
            'gradient' => self::gradientForColor($color),
            'swatch' => self::swatchForColor($color),
        ];
    }

    /**
     * Resolve an enum class from a model's casts for a given attribute name.
     *
     * @return class-string<UnitEnum>|null
     */
    public static function enumClassForAttribute(Model $model, string $attribute): ?string
    {
        $casts = $model->getCasts();
        $cast = $casts[$attribute] ?? null;

        if (! is_string($cast) || ! enum_exists($cast)) {
            return null;
        }

        $reflection = new ReflectionEnum($cast);

        return $reflection->getName();
    }
}
