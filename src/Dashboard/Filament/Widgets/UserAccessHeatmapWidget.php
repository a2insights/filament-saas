<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Filament\Widgets;

use A2Insights\FilamentSaas\Dashboard\Concerns\HasWidgetConfiguration;
use A2Insights\FilamentSaas\Dashboard\Contracts\ConfigurableWidget;
use A2Insights\FilamentSaas\Dashboard\Support\CalendarHeatmapBuilder;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Widgets\Widget;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilderContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class UserAccessHeatmapWidget extends Widget implements ConfigurableWidget
{
    use HasWidgetConfiguration;

    public static bool $gridSizeToContent = false;

    public static int $gridMinH = 8;

    public static int $gridH = 8;

    public ?Model $record = null;

    public ?int $userId = null;

    public ?int $selectedYear = null;

    public ?string $selectedCell = null;

    protected static ?int $sort = 50;

    protected int | string | array $columnSpan = 'full';

    protected int $weekStartsOn = 0;

    protected string $view = 'filament-saas::dashboard.widgets.user-access-heatmap-widget';

    /**
     * @return array<string, mixed>
     */
    public static function getDefaultWidgetConfiguration(): array
    {
        return [
            'title' => __('filament-saas::default.dashboard.heatmap.heading'),
            'color_scheme' => (string) config('filament-saas.dashboard.heatmap.color_scheme', 'github'),
            'show_user' => (bool) config('filament-saas.dashboard.heatmap.show_user', true),
            'show_legend' => (bool) config('filament-saas.dashboard.heatmap.show_legend', true),
        ];
    }

    /**
     * @return array<int, Component>
     */
    public static function getWidgetConfigurationSchema(): array
    {
        return [
            TextInput::make('title')
                ->label(__('filament-saas::default.dashboard.heatmap.fields.title'))
                ->placeholder(__('filament-saas::default.dashboard.heatmap.heading'))
                ->default(__('filament-saas::default.dashboard.heatmap.heading'))
                ->required(),

            Select::make('color_scheme')
                ->label(__('filament-saas::default.dashboard.heatmap.fields.color_scheme'))
                ->options([
                    'github' => __('filament-saas::default.dashboard.heatmap.palettes.github'),
                    'ocean' => __('filament-saas::default.dashboard.heatmap.palettes.ocean'),
                    'amethyst' => __('filament-saas::default.dashboard.heatmap.palettes.amethyst'),
                    'amber' => __('filament-saas::default.dashboard.heatmap.palettes.amber'),
                ])
                ->default('github')
                ->required(),

            Toggle::make('show_user')
                ->label(__('filament-saas::default.dashboard.heatmap.fields.show_user'))
                ->default(true),

            Toggle::make('show_legend')
                ->label(__('filament-saas::default.dashboard.heatmap.fields.show_legend'))
                ->default(true),
        ];
    }

    public function getHeading(): string
    {
        $title = $this->getWidgetConfig('title', __('filament-saas::default.dashboard.heatmap.heading'));

        return is_string($title) && $title !== ''
            ? $title
            : __('filament-saas::default.dashboard.heatmap.heading');
    }

    public function mount(?Model $record = null, ?int $userId = null): void
    {
        $authUser = Auth::user();
        $this->record = $record ?? ($authUser instanceof Model ? $authUser : null);

        $recordKey = $this->record instanceof Model ? $this->record->getKey() : null;
        $authId = Auth::id();

        $this->userId = $userId
            ?? (is_numeric($recordKey) ? (int) $recordKey : (is_numeric($authId) ? (int) $authId : null));

        $this->selectedYear ??= now()->year;
    }

    public function setYear(int $year): void
    {
        $this->selectedYear = $year;
        $this->selectedCell = null;
    }

    public function selectCell(string $key): void
    {
        $this->selectedCell = $this->selectedCell === $key ? null : $key;
    }

    public function getTargetUserId(): ?int
    {
        if ($this->record instanceof Model) {
            $recordKey = $this->record->getKey();

            return is_numeric($recordKey) ? (int) $recordKey : null;
        }

        if ($this->userId !== null) {
            return $this->userId;
        }

        $authId = Auth::id();

        return is_numeric($authId) ? (int) $authId : null;
    }

    /**
     * Resolves all user IDs representing this user across central and tenant contexts.
     *
     * @return array<int>
     */
    public function resolveUserIds(): array
    {
        $ids = [];
        $authUser = Auth::user();
        $targetUser = $this->record ?? ($authUser instanceof Model ? $authUser : null);

        if ($targetUser instanceof Model) {
            $targetKey = $targetUser->getKey();
            if (is_numeric($targetKey)) {
                $ids[] = (int) $targetKey;
            }

            $ids = array_merge($ids, $this->resolveCrossContextUserIds($targetUser));
        } elseif ($this->userId !== null) {
            $ids[] = $this->userId;
        } else {
            $authId = Auth::id();
            if (is_numeric($authId)) {
                $ids[] = (int) $authId;
            }
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * Hook for multi-DB tenancy apps to resolve matching user IDs between central and tenant user models.
     *
     * @return array<int>
     */
    protected function resolveCrossContextUserIds(Model $targetUser): array
    {
        $ids = [];
        $centralModel = config('filament-saas.user.model');
        $tenantModel = config('filament-saas.dashboard.heatmap.tenant_user_model');

        if (! is_string($centralModel) || ! class_exists($centralModel) || ! is_string($tenantModel) || ! class_exists($tenantModel)) {
            return $ids;
        }

        $globalId = $targetUser->getAttribute('global_id');
        $email = $targetUser->getAttribute('email');

        try {
            if ($targetUser instanceof $tenantModel) {
                $matched = $this->findMatchingUser($centralModel, $globalId, $email);
                if ($matched instanceof Model && is_numeric($matched->getKey())) {
                    $ids[] = (int) $matched->getKey();
                }
            } elseif ($targetUser instanceof $centralModel && function_exists('tenancy') && tenancy()->initialized) {
                $matched = $this->findMatchingUser($tenantModel, $globalId, $email);
                if ($matched instanceof Model && is_numeric($matched->getKey())) {
                    $ids[] = (int) $matched->getKey();
                }
            }
        } catch (Throwable) {
            //
        }

        return $ids;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function findMatchingUser(string $modelClass, mixed $globalId, mixed $email): ?Model
    {
        $matched = null;

        if (is_string($globalId) && $globalId !== '') {
            $matched = $modelClass::query()->where('global_id', $globalId)->first();
        }

        if (! $matched instanceof Model && is_string($email) && $email !== '') {
            $matched = $modelClass::query()->where('email', $email)->first();
        }

        return $matched instanceof Model ? $matched : null;
    }

    protected function getActivityTable(): string
    {
        $table = config('filament-saas.dashboard.heatmap.table', 'activity_log');

        return is_string($table) && $table !== '' ? $table : 'activity_log';
    }

    /**
     * Connections to query for access logs (checks tenant and central if initialized).
     *
     * @return array<string>
     */
    public function getConnections(): array
    {
        $connections = [DB::getDefaultConnection()];

        if (function_exists('tenancy') && tenancy()->initialized) {
            $centralConnection = config('tenancy.database.central_connection', config('database.default'));
            if (is_string($centralConnection) && $centralConnection !== '' && $centralConnection !== DB::getDefaultConnection()) {
                $connections[] = $centralConnection;
            }
        }

        $table = $this->getActivityTable();

        return array_values(array_filter(array_unique($connections), static function (string $conn) use ($table): bool {
            try {
                return Schema::connection($conn)->hasTable($table);
            } catch (Throwable) {
                return false;
            }
        }));
    }

    /**
     * @param  array<int>  $userIds
     */
    protected function buildBaseQuery(string $connection, array $userIds): Builder
    {
        $query = DB::connection($connection)->table($this->getActivityTable())
            ->where(static function (QueryBuilderContract $q): void {
                $q->where('event', 'login')
                    ->orWhere('description', 'login')
                    ->orWhere(static function (QueryBuilderContract $sub): void {
                        $sub->where('log_name', 'auth')
                            ->where('event', 'login');
                    });
            });

        if ($userIds !== []) {
            $query->where(static function (QueryBuilderContract $q) use ($userIds): void {
                $q->whereIn('causer_id', $userIds)
                    ->orWhereIn('subject_id', $userIds);
            });
        }

        return $query;
    }

    protected function getYearExpression(string $connection): string
    {
        $driver = DB::connection($connection)->getDriverName();

        return match ($driver) {
            'pgsql' => 'EXTRACT(YEAR FROM created_at)::int',
            'sqlite' => "CAST(strftime('%Y', created_at) AS INTEGER)",
            default => 'YEAR(created_at)',
        };
    }

    protected function getDateExpression(string $connection): string
    {
        $driver = DB::connection($connection)->getDriverName();

        return match ($driver) {
            'pgsql' => 'DATE(created_at)::text',
            'sqlite' => "strftime('%Y-%m-%d', created_at)",
            default => 'DATE(created_at)',
        };
    }

    /**
     * @return array<int>
     */
    public function getYears(): array
    {
        $currentYear = now()->year;
        $userIds = $this->resolveUserIds();
        $minFound = null;

        foreach ($this->getConnections() as $connection) {
            try {
                $yearExpr = $this->getYearExpression($connection);
                $earliestYear = $this->buildBaseQuery($connection, $userIds)
                    ->min(DB::raw($yearExpr));

                if (is_numeric($earliestYear)) {
                    $earliestInt = (int) $earliestYear;
                    $minFound = $minFound === null ? $earliestInt : min($minFound, $earliestInt);
                }
            } catch (Throwable) {
                //
            }
        }

        $minYear = $minFound ?? $currentYear - 2;
        $minYear = min($minYear, $currentYear - 2);

        return range($currentYear, $minYear);
    }

    /**
     * @return array<string, int>
     */
    public function getData(): array
    {
        $year = $this->selectedYear ?? now()->year;
        $userIds = $this->resolveUserIds();
        $data = [];

        foreach ($this->getConnections() as $connection) {
            try {
                $dateExpr = $this->getDateExpression($connection);
                $rows = $this->buildBaseQuery($connection, $userIds)
                    ->whereYear('created_at', $year)
                    ->selectRaw("{$dateExpr} as date, count(*) as total")
                    ->groupBy(DB::raw($dateExpr))
                    ->pluck('total', 'date')
                    ->all();

                foreach ($rows as $date => $total) {
                    if (is_string($date) && is_numeric($total)) {
                        $data[$date] = ($data[$date] ?? 0) + (int) $total;
                    }
                }
            } catch (Throwable) {
                //
            }
        }

        ksort($data);

        return $data;
    }

    /**
     * @return array<int, int>
     */
    public function getYearTotals(): array
    {
        $userIds = $this->resolveUserIds();
        $totals = [];

        foreach ($this->getConnections() as $connection) {
            try {
                $yearExpr = $this->getYearExpression($connection);
                $rows = $this->buildBaseQuery($connection, $userIds)
                    ->selectRaw("{$yearExpr} as year, count(*) as total")
                    ->groupBy(DB::raw($yearExpr))
                    ->pluck('total', 'year')
                    ->all();

                foreach ($rows as $year => $total) {
                    if (is_numeric($year) && is_numeric($total)) {
                        $yearInt = (int) $year;
                        $totals[$yearInt] = ($totals[$yearInt] ?? 0) + (int) $total;
                    }
                }
            } catch (Throwable) {
                //
            }
        }

        return $totals;
    }

    public function getTotalAccessesForSelectedYear(): int
    {
        return array_sum($this->getData());
    }

    protected function formatCellTooltip(string $dateKey, int $value): string
    {
        $locale = app()->getLocale();
        $date = CarbonImmutable::parse($dateKey)->locale($locale);
        $formattedDate = $date->translatedFormat($locale === 'pt_BR' ? 'd \d\e F \d\e Y' : 'F j, Y');

        if ($value === 0) {
            return __('filament-saas::default.dashboard.heatmap.no_access_on', ['date' => $formattedDate]);
        }

        return trans_choice('filament-saas::default.dashboard.heatmap.access_on', $value, [
            'count' => $value,
            'date' => $formattedDate,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $selectedYear = $this->selectedYear ?? now()->year;
        $data = $this->getData();
        $heatmap = CalendarHeatmapBuilder::buildForYear(
            year: $selectedYear,
            data: $data,
            weekStartsOn: $this->weekStartsOn,
            locale: app()->getLocale(),
            tooltipResolver: fn (string $key, int $value): string => $this->formatCellTooltip($key, $value),
        );

        return [
            'heatmap' => $heatmap,
            'years' => $this->getYears(),
            'selectedYear' => $selectedYear,
            'selectedCell' => $this->selectedCell,
            'yearTotals' => $this->getYearTotals(),
            'totalAccesses' => array_sum($data),
            'userRecord' => $this->record ?? Auth::user(),
            'legendLessLabel' => __('filament-saas::default.dashboard.heatmap.less'),
            'legendMoreLabel' => __('filament-saas::default.dashboard.heatmap.more'),
        ];
    }
}
