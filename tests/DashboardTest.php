<?php

use A2Insights\FilamentSaas\Dashboard\DashboardPlugin;
use A2Insights\FilamentSaas\Dashboard\Filament\Pages\Dashboard;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\AccountWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\AppInfoWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\BetaInfoWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\TabsWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\UserAccessHeatmapWidget;
use A2Insights\FilamentSaas\Dashboard\Support\CalendarHeatmapBuilder;
use A2Insights\FilamentSaas\Dashboard\Support\DashboardTab;
use A2Insights\FilamentSaas\Dashboard\Support\WidgetConfigService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('configures DashboardPlugin widgets and fluent options', function () {
    $plugin = DashboardPlugin::make()
        ->accountWidget()
        ->appInfoWidget()
        ->betaInfoWidget()
        ->userAccessHeatmapWidget();

    expect($plugin->getId())->toBe('filament-saas-dashboard')
        ->and($plugin->getRegisteredWidgets())->toBe([
            AccountWidget::class,
            AppInfoWidget::class,
            BetaInfoWidget::class,
            UserAccessHeatmapWidget::class,
        ]);

    $minimal = DashboardPlugin::make()
        ->withoutPage()
        ->betaInfoWidget(false)
        ->userAccessHeatmapWidget(false);

    expect($minimal->getRegisteredWidgets())->toBe([
        AccountWidget::class,
        AppInfoWidget::class,
    ]);
});

it('cascades and persists widget configuration via WidgetConfigService', function () {
    Schema::create('settings', function (Blueprint $table) {
        $table->id();
        $table->string('group');
        $table->string('name');
        $table->boolean('locked')->default(false);
        $table->text('payload');
        $table->timestamps();
    });

    $service = app(WidgetConfigService::class);
    $service->clearCache();

    // Defaults
    expect($service->get(BetaInfoWidget::class, 'show_active_badge'))->toBeTrue();

    // Base config override persisted to DB
    $service->set(BetaInfoWidget::class, ['title' => 'Custom Beta', 'version' => 'v2.0.0']);
    $service->clearCache();

    expect($service->get(BetaInfoWidget::class, 'title'))->toBe('Custom Beta')
        ->and($service->get(BetaInfoWidget::class, 'version'))->toBe('v2.0.0');

    // Instance override cascades over base config
    $service->set(BetaInfoWidget::class, ['title' => 'Instance Beta'], null, 'tab-1');
    $service->clearCache();

    expect($service->get(BetaInfoWidget::class, 'title', null, 'tab-1'))->toBe('Instance Beta')
        ->and($service->get(BetaInfoWidget::class, 'version', null, 'tab-1'))->toBe('v2.0.0')
        ->and($service->get(BetaInfoWidget::class, 'title'))->toBe('Custom Beta');

    // Reset instance reverts to base
    $service->reset(BetaInfoWidget::class, 'tab-1');
    expect($service->get(BetaInfoWidget::class, 'title', null, 'tab-1'))->toBe('Custom Beta');

    Schema::dropIfExists('settings');
});

it('builds a full-year calendar heatmap matrix with levels and labels', function () {
    $heatmap = CalendarHeatmapBuilder::buildForYear(
        year: 2026,
        data: [
            '2026-01-01' => 1,
            '2026-06-15' => 4,
            '2026-12-25' => 12,
        ],
        weekStartsOn: 0,
        locale: 'en',
        tooltipResolver: fn (string $date, int $val): string => "{$val} on {$date}",
    );

    expect($heatmap['weeks'])->toBeGreaterThanOrEqual(52)
        ->and($heatmap['cells'])->toHaveCount(365)
        ->and($heatmap['cells']['2026-01-01']['level'])->toBe(1)
        ->and($heatmap['cells']['2026-01-01']['tooltip'])->toBe('1 on 2026-01-01')
        ->and($heatmap['cells']['2026-06-15']['level'])->toBe(2)
        ->and($heatmap['cells']['2026-12-25']['level'])->toBe(4)
        ->and($heatmap['cells']['2026-01-02']['level'])->toBe(0)
        ->and($heatmap['monthLabels'])->toHaveCount(12)
        ->and($heatmap['weekdayLabels'][1])->not->toBeEmpty()
        ->and($heatmap['weekdayLabels'][0])->toBe('');
});

it('queries user access logs portably in UserAccessHeatmapWidget', function () {
    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->string('description')->nullable();
        $table->string('event')->nullable();
        $table->unsignedBigInteger('subject_id')->nullable();
        $table->unsignedBigInteger('causer_id')->nullable();
        $table->timestamp('created_at')->nullable();
    });

    DB::table('activity_log')->insert([
        ['log_name' => 'auth', 'description' => 'login', 'event' => 'login', 'causer_id' => 7, 'created_at' => '2026-03-10 09:00:00'],
        ['log_name' => 'auth', 'description' => 'login', 'event' => 'login', 'causer_id' => 7, 'created_at' => '2026-03-10 14:00:00'],
        ['log_name' => 'auth', 'description' => 'login', 'event' => 'login', 'causer_id' => 7, 'created_at' => '2025-11-01 08:00:00'],
        ['log_name' => 'auth', 'description' => 'login', 'event' => 'login', 'causer_id' => 99, 'created_at' => '2026-03-10 10:00:00'],
    ]);

    $widget = new UserAccessHeatmapWidget;
    $widget->userId = 7;
    $widget->selectedYear = 2026;

    expect($widget->getData())->toBe(['2026-03-10' => 2])
        ->and($widget->getTotalAccessesForSelectedYear())->toBe(2)
        ->and($widget->getYearTotals())->toBe([2025 => 1, 2026 => 2]);

    $widget->selectCell('2026-03-10');
    expect($widget->selectedCell)->toBe('2026-03-10');

    $widget->selectCell('2026-03-10');
    expect($widget->selectedCell)->toBeNull();

    $widget->setYear(2025);
    expect($widget->selectedYear)->toBe(2025)
        ->and($widget->getData())->toBe(['2025-11-01' => 1]);

    Schema::dropIfExists('activity_log');
});

it('reads AppInfoWidget and BetaInfoWidget defaults from config', function () {
    config()->set('filament-saas.dashboard.app_info', [
        'name' => 'B2LK Platform',
        'version' => 'v1.2.0',
        'description' => 'Unified SaaS Workspace',
        'docs_url' => 'https://docs.example.com',
        'support_url' => 'https://support.example.com',
    ]);

    config()->set('filament-saas.dashboard.beta_info.enabled', true);

    $appDefaults = AppInfoWidget::getDefaultWidgetConfiguration();

    expect($appDefaults['name'])->toBe('B2LK Platform')
        ->and($appDefaults['version'])->toBe('v1.2.0')
        ->and($appDefaults['docs_url'])->toBe('https://docs.example.com')
        ->and(AppInfoWidget::getWidgetConfigurationSchema())->not->toBeEmpty()
        ->and(BetaInfoWidget::canView())->toBeTrue()
        ->and(BetaInfoWidget::getWidgetConfigurationSchema())->not->toBeEmpty();

    config()->set('filament-saas.dashboard.beta_info.enabled', false);
    expect(BetaInfoWidget::canView())->toBeFalse();
});

it('normalizes DashboardTab definitions inside TabsWidget and filters sub-widgets on Dashboard', function () {
    $tabsWidget = new class extends TabsWidget
    {
        public function getDefaultTabs(): array
        {
            return [
                DashboardTab::make('overview')
                    ->label('Overview')
                    ->icon('heroicon-o-home')
                    ->badge('Live')
                    ->badgeColor('success')
                    ->widgets([
                        AccountWidget::class => ['columnSpan' => 6],
                        AppInfoWidget::class => ['columnSpan' => 6],
                    ]),
            ];
        }
    };

    $normalized = $tabsWidget->getNormalizedTabs();

    expect($normalized)->toHaveKey('overview')
        ->and($normalized['overview']['label'])->toBe('Overview')
        ->and($normalized['overview']['badge'])->toBe('Live')
        ->and($normalized['overview']['widgets'])->toHaveCount(2);

    $dashboard = new class extends Dashboard
    {
        public function exposeDefaultPackedLayout(array $allowed): array
        {
            return $this->defaultPackedLayout($allowed);
        }
    };

    $layout = $dashboard->exposeDefaultPackedLayout([
        AccountWidget::class,
        AppInfoWidget::class,
        UserAccessHeatmapWidget::class,
    ]);

    expect($layout)->toHaveCount(3)
        ->and($layout[0]['w'])->toBe(6)
        ->and($layout[1]['x'])->toBe(6)
        ->and($layout[2]['w'])->toBe(12);
});
