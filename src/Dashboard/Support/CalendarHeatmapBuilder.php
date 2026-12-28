<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Support;

use Carbon\CarbonImmutable;
use Closure;

class CalendarHeatmapBuilder
{
    /**
     * Build a GitHub-style calendar heatmap matrix for a given year.
     *
     * @param  array<string, int>  $data  Map of YYYY-MM-DD => count
     * @param  Closure(string, int): string|null  $tooltipResolver
     * @return array{
     *     weeks: int,
     *     monthLabels: array<int, string>,
     *     weekdayLabels: array<int, string>,
     *     columns: array<int, array<int, array{key: string, value: int, level: int, tooltip: string}|null>>,
     *     cells: array<string, array{key: string, value: int, level: int, tooltip: string}>
     * }
     */
    public static function buildForYear(
        int $year,
        array $data,
        int $weekStartsOn = 0,
        ?string $locale = null,
        ?Closure $tooltipResolver = null,
    ): array {
        $resolvedLocale = $locale ?? app()->getLocale();

        $startOfYear = CarbonImmutable::create($year, 1, 1);
        $endOfYear = CarbonImmutable::create($year, 12, 31);

        $offset = ($startOfYear->dayOfWeek - $weekStartsOn + 7) % 7;
        $gridStart = $startOfYear->subDays($offset);

        $endOffset = (6 - (($endOfYear->dayOfWeek - $weekStartsOn + 7) % 7));
        $gridEnd = $endOfYear->addDays($endOffset);

        $columns = [];
        $cells = [];
        $monthLabels = [];
        $seenMonths = [];

        $cursor = $gridStart;
        $weekIndex = 0;

        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $weekColumn = [];

            for ($dayIndex = 0; $dayIndex < 7; $dayIndex++) {
                $current = $cursor->addDays($dayIndex);

                if ($current->year !== $year) {
                    $weekColumn[$dayIndex] = null;

                    continue;
                }

                $key = $current->format('Y-m-d');
                $value = max(0, (int) ($data[$key] ?? 0));
                $level = self::resolveLevel($value);
                $tooltip = $tooltipResolver instanceof Closure
                    ? $tooltipResolver($key, $value)
                    : "{$value} ({$key})";

                $cell = [
                    'key' => $key,
                    'value' => $value,
                    'level' => $level,
                    'tooltip' => $tooltip,
                ];

                $weekColumn[$dayIndex] = $cell;
                $cells[$key] = $cell;

                $monthKey = $current->format('Y-m');
                if (! isset($seenMonths[$monthKey]) && ($current->day <= 7 || $weekIndex === 0)) {
                    $seenMonths[$monthKey] = true;
                    $monthLabels[$weekIndex] = rtrim($current->locale($resolvedLocale)->shortMonthName, '.');
                }
            }

            $columns[$weekIndex] = $weekColumn;
            $cursor = $cursor->addWeek();
            $weekIndex++;
        }

        // Weekday labels on rows 1, 3, 5 (Mon, Wed, Fri when weekStartsOn = 0)
        $weekdayLabels = [];
        $referenceSunday = CarbonImmutable::create(2024, 1, 7)->addDays($weekStartsOn);

        for ($dayIndex = 0; $dayIndex < 7; $dayIndex++) {
            $weekdayLabels[$dayIndex] = in_array($dayIndex, [1, 3, 5], true)
                ? rtrim($referenceSunday->addDays($dayIndex)->locale($resolvedLocale)->shortDayName, '.')
                : '';
        }

        return [
            'weeks' => count($columns),
            'monthLabels' => $monthLabels,
            'weekdayLabels' => $weekdayLabels,
            'columns' => $columns,
            'cells' => $cells,
        ];
    }

    public static function resolveLevel(int $value): int
    {
        return match (true) {
            $value <= 0 => 0,
            $value <= 2 => 1,
            $value <= 5 => 2,
            $value <= 10 => 3,
            default => 4,
        };
    }
}
