<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Concerns;

use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;
use Throwable;

trait ParsesDashboardFilters
{
    public ?string $filter = null;

    public ?string $date_range = null;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->schema([
                DateRangePicker::make('date_range')
                    ->hiddenLabel()
                    ->placeholder('Selecione o período')
                    ->defaultThisYear()
                    ->autoApply()
                    ->disableClear(false)
                    ->format('d/m/Y')
                    ->inlineSuffix()
                    ->live(),
            ]);
    }

    /**
     * @return array<string, string>|null
     */
    protected function getFilters(): ?array
    {
        return null;
    }

    /**
     * Parse the date range from the widget period filter or dashboard filters fallback.
     *
     * @return array{?Carbon, ?Carbon}
     */
    protected function parseDateRange(string $filterName = 'date_range'): array
    {
        $filters = property_exists($this, 'filters') && is_array($this->filters) ? $this->filters : [];
        $range = $this->date_range ?? ($filters[$filterName] ?? null);

        if (filled($range) && is_string($range)) {
            $parts = explode(' - ', $range);

            if (count($parts) === 2) {
                try {
                    $startDate = Date::createFromFormat('d/m/Y', trim($parts[0]));
                    $endDate = Date::createFromFormat('d/m/Y', trim($parts[1]));

                    if ($startDate instanceof Carbon && $endDate instanceof Carbon) {
                        return [
                            $startDate->startOfDay(),
                            $endDate->endOfDay(),
                        ];
                    }
                } catch (Throwable) {
                    try {
                        $startDate = Date::parse(trim($parts[0]));
                        $endDate = Date::parse(trim($parts[1]));

                        return [
                            $startDate->startOfDay(),
                            $endDate->endOfDay(),
                        ];
                    } catch (Throwable) {
                        // Fall through to null range
                    }
                }
            }
        }

        return [null, null];
    }
}
