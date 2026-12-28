<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Tables\Table;
use InvalidArgumentException;

enum TableDensity: string implements HasLabel
{
    case ExtraSmall = 'xs';
    case Small = 'sm';
    case Medium = 'md';
    case Large = 'lg';

    public function getLabel(): string
    {
        return match ($this) {
            self::ExtraSmall => 'Extra compacto (XS)',
            self::Small => 'Compacto (SM)',
            self::Medium => 'Intermediário (MD)',
            self::Large => 'Espaçoso (LG)',
        };
    }

    public function cssClass(): string
    {
        return "fi-table-density-{$this->value}";
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public static function tryFromMixed(self | string | null $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return self::tryFrom(strtolower(trim($value)));
    }

    public static function fromMixed(self | string $value): self
    {
        $resolved = self::tryFromMixed($value);

        if (! $resolved instanceof self) {
            $allowed = implode(', ', self::values());
            $raw = $value instanceof self ? $value->value : $value;

            throw new InvalidArgumentException("Invalid table density \"{$raw}\". Allowed values: {$allowed}.");
        }

        return $resolved;
    }

    public static function apply(Table $table, self | string $density): Table
    {
        $resolved = self::fromMixed($density);
        $existing = $table->getExtraAttributes();
        $rawClass = $existing['class'] ?? '';
        $splitClasses = preg_split('/\s+/', trim(is_scalar($rawClass) ? (string) $rawClass : ''));
        $existingClasses = is_array($splitClasses) ? $splitClasses : [];

        $filteredClasses = array_values(array_filter(
            $existingClasses,
            static fn (string $class): bool => $class !== '' && ! str_starts_with($class, 'fi-table-density-'),
        ));

        $filteredClasses[] = $resolved->cssClass();

        return $table->extraAttributes([
            ...$existing,
            'class' => implode(' ', $filteredClasses),
            'data-table-density' => $resolved->value,
        ]);
    }
}
