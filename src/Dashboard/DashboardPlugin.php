<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard;

use A2Insights\FilamentSaas\Dashboard\Filament\Pages\Dashboard;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\AccountWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\AppInfoWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\BetaInfoWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\UserAccessHeatmapWidget;
use Filament\Contracts\Plugin;
use Filament\Panel;

class DashboardPlugin implements Plugin
{
    /**
     * @var class-string|null
     */
    protected ?string $dashboardPage = Dashboard::class;

    protected bool $registerDashboardPage = true;

    protected bool $accountWidget = true;

    protected bool $appInfoWidget = true;

    protected bool $betaInfoWidget = false;

    protected bool $userAccessHeatmapWidget = true;

    /**
     * @var array<int, class-string>
     */
    protected array $extraWidgets = [];

    protected bool $widgetGrid = false;

    protected int $widgetGridColumns = 12;

    protected bool $widgetGridTemplates = true;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-saas-dashboard';
    }

    /**
     * @param  class-string|null  $page
     */
    public function page(?string $page = Dashboard::class): static
    {
        $this->dashboardPage = $page;
        $this->registerDashboardPage = $page !== null;

        return $this;
    }

    public function withoutPage(): static
    {
        $this->registerDashboardPage = false;

        return $this;
    }

    public function accountWidget(bool $condition = true): static
    {
        $this->accountWidget = $condition;

        return $this;
    }

    public function appInfoWidget(bool $condition = true): static
    {
        $this->appInfoWidget = $condition;

        return $this;
    }

    public function betaInfoWidget(bool $condition = true): static
    {
        $this->betaInfoWidget = $condition;

        return $this;
    }

    public function userAccessHeatmapWidget(bool $condition = true): static
    {
        $this->userAccessHeatmapWidget = $condition;

        return $this;
    }

    /**
     * @param  array<int, class-string>  $widgets
     */
    public function widgets(array $widgets): static
    {
        $this->extraWidgets = $widgets;

        return $this;
    }

    /**
     * Optionally register JohnRivera7\FilamentWidgetGrid\FilamentWidgetGridPlugin when installed.
     */
    public function widgetGrid(bool $condition = true, int $columns = 12, bool $templates = true): static
    {
        $this->widgetGrid = $condition;
        $this->widgetGridColumns = $columns;
        $this->widgetGridTemplates = $templates;

        return $this;
    }

    /**
     * @return array<int, class-string>
     */
    public function getRegisteredWidgets(): array
    {
        $widgets = [];

        if ($this->accountWidget) {
            $widgets[] = AccountWidget::class;
        }

        if ($this->appInfoWidget) {
            $widgets[] = AppInfoWidget::class;
        }

        if ($this->betaInfoWidget) {
            $widgets[] = BetaInfoWidget::class;
        }

        if ($this->userAccessHeatmapWidget) {
            $widgets[] = UserAccessHeatmapWidget::class;
        }

        return array_values(array_unique(array_merge($widgets, $this->extraWidgets)));
    }

    public function register(Panel $panel): void
    {
        if ($this->registerDashboardPage && $this->dashboardPage !== null) {
            $panel->pages([$this->dashboardPage]);
        }

        $widgets = $this->getRegisteredWidgets();
        if ($widgets !== []) {
            $panel->widgets($widgets);
        }

        if ($this->widgetGrid) {
            $gridPluginClass = 'JohnRivera7\\FilamentWidgetGrid\\FilamentWidgetGridPlugin';

            if (class_exists($gridPluginClass) && is_callable([$gridPluginClass, 'make'])) {
                /** @var Plugin $gridPlugin */
                $gridPlugin = $gridPluginClass::make()
                    ->columns($this->widgetGridColumns)
                    ->templates($this->widgetGridTemplates)
                    ->canViewWidget(static fn (string $widget): bool => ! method_exists($widget, 'canView') || (bool) $widget::canView())
                    ->canCustomize(static fn (): bool => true)
                    ->canShareTemplates(static fn (): bool => true)
                    ->canManageDefaults(static fn (): bool => true);

                $panel->plugin($gridPlugin);
            }
        }
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
