<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Forms\Components;

use Carbon\Carbon;
use DateTimeInterface;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Date;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;
use Throwable;

class PeriodoPicker extends DateRangePicker
{
    protected string $startFieldName = 'data_inicio';

    protected string $endFieldName = 'data_fim';

    public function hydrateFromFields(string $startField, string $endField): static
    {
        $this->startFieldName = $startField;
        $this->endFieldName = $endField;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Período')
            ->placeholder('Selecione o período')
            ->format('d/m/Y')
            ->displayFormat('DD/MM/YYYY')
            ->autoApply()
            ->disableClear(false)
            ->inlineSuffix()
            ->afterStateHydrated(function (PeriodoPicker $component, mixed $state, Get $get): void {
                if (blank($state)) {
                    $inicio = $get($this->startFieldName);
                    $fim = $get($this->endFieldName);

                    if (($inicio instanceof DateTimeInterface || (is_string($inicio) && $inicio !== ''))
                        && ($fim instanceof DateTimeInterface || (is_string($fim) && $fim !== ''))) {
                        try {
                            $fromStr = Date::parse($inicio)->format('d/m/Y');
                            $toStr = Date::parse($fim)->format('d/m/Y');
                            $component->state("{$fromStr} - {$toStr}");
                        } catch (Throwable) {
                            // Keep state empty when date format is incompatible
                        }
                    }
                }
            });
    }

    /**
     * @return array{?Carbon, ?Carbon}
     */
    public static function parseRange(?string $range): array
    {
        if ($range === null || $range === '') {
            return [null, null];
        }

        $parts = explode(' - ', $range);

        if (count($parts) !== 2) {
            return [null, null];
        }

        try {
            $from = Date::createFromFormat('d/m/Y', trim($parts[0]))?->startOfDay();
            $to = Date::createFromFormat('d/m/Y', trim($parts[1]))?->endOfDay();

            return [$from instanceof Carbon ? $from : null, $to instanceof Carbon ? $to : null];
        } catch (Throwable) {
            return [null, null];
        }
    }
}
