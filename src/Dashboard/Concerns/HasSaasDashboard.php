<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Concerns;

use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\AccountWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\AppInfoWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\BetaInfoWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\TabsWidget;
use A2Insights\FilamentSaas\Dashboard\Filament\Widgets\UserAccessHeatmapWidget;
use A2Insights\FilamentSaas\Dashboard\Support\WidgetConfigService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Widgets\AccountWidget as FilamentAccountWidget;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Facades\Auth;
use ReflectionClass;
use Throwable;

trait HasSaasDashboard
{
    /**
     * Action to configure any configurable widget directly from the dashboard grid.
     */
    public function configureWidgetOnGridAction(): Action
    {
        return Action::make('configureWidgetOnGrid')
            ->label(__('filament-saas::default.dashboard.widget_config.configure'))
            ->icon('heroicon-m-cog-6-tooth')
            ->iconButton()
            ->size('sm')
            ->color('gray')
            ->tooltip(__('filament-saas::default.dashboard.widget_config.configure_tooltip'))
            ->extraAttributes([
                'class' => 'bg-white/90 dark:bg-gray-800/90 shadow-sm backdrop-blur rounded-md border border-gray-200 dark:border-white/10',
            ])
            ->modalHeading(function (array $arguments): string {
                $rawWidget = $arguments['widget'] ?? '';
                $widgetClass = is_string($rawWidget) ? $rawWidget : '';
                $title = $this->resolveWidgetTitle($widgetClass);

                return __('filament-saas::default.dashboard.widget_config.modal_heading', ['title' => $title]);
            })
            ->modalDescription(__('filament-saas::default.dashboard.widget_config.modal_description'))
            ->modalSubmitActionLabel(__('filament-saas::default.dashboard.widget_config.save'))
            ->schema(function (array $arguments): array {
                $rawWidget = $arguments['widget'] ?? '';
                $widgetClass = is_string($rawWidget) ? $rawWidget : '';

                if ($widgetClass !== '' && class_exists($widgetClass) && method_exists($widgetClass, 'getWidgetConfigurationSchema')) {
                    $schema = $widgetClass::getWidgetConfigurationSchema();

                    return is_array($schema) ? $schema : [];
                }

                return [];
            })
            ->fillForm(function (array $arguments): array {
                $rawWidget = $arguments['widget'] ?? '';
                $widgetClass = is_string($rawWidget) ? $rawWidget : '';

                if ($widgetClass !== '' && class_exists($widgetClass)) {
                    return app(WidgetConfigService::class)->all($widgetClass);
                }

                return [];
            })
            ->action(function (array $data, array $arguments): void {
                $rawWidget = $arguments['widget'] ?? '';
                $widgetClass = is_string($rawWidget) ? $rawWidget : '';

                if ($widgetClass !== '' && class_exists($widgetClass)) {
                    /** @var array<string, mixed> $data */
                    app(WidgetConfigService::class)->set($widgetClass, $data);

                    Notification::make()
                        ->title(__('filament-saas::default.dashboard.widget_config.saved'))
                        ->success()
                        ->send();

                    if (method_exists($this, 'dispatch')) {
                        $this->dispatch('reboot-grid');
                    }

                    if (method_exists($this, 'js')) {
                        $this->js('setTimeout(() => window.location.reload(), 300);');
                    }
                }
            })
            ->visible(fn (): bool => $this->canConfigureDashboardWidgets());
    }

    protected function canConfigureDashboardWidgets(): bool
    {
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        $roles = config('filament-saas.dashboard.widget_config.admin_roles', ['admin', 'super_admin']);
        if (! is_array($roles) || $roles === []) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole')) {
            return (bool) $user->hasAnyRole($roles);
        }

        return false;
    }

    protected function resolveWidgetTitle(string $widgetClass): string
    {
        if (! class_exists($widgetClass)) {
            return 'Widget';
        }

        try {
            $ref = new ReflectionClass($widgetClass);
            $instance = app($widgetClass);

            if ($ref->hasMethod('getHeading') && is_object($instance)) {
                $method = $ref->getMethod('getHeading');
                $heading = $method->invoke($method->isStatic() ? null : $instance);
                if (is_string($heading) && filled($heading)) {
                    return $heading;
                }
            }

            if ($ref->hasProperty('heading')) {
                $prop = $ref->getProperty('heading');
                $val = $prop->isStatic() ? $prop->getValue() : (is_object($instance) ? $prop->getValue($instance) : null);
                if (is_string($val) && filled($val)) {
                    return $val;
                }
            }

            if (method_exists($widgetClass, 'getDefaultWidgetConfiguration')) {
                $defaults = $widgetClass::getDefaultWidgetConfiguration();
                if (is_array($defaults)) {
                    $title = $defaults['title'] ?? $defaults['titulo'] ?? null;
                    if (is_string($title) && $title !== '') {
                        return $title;
                    }
                }
            }
        } catch (Throwable) {
        }

        return class_basename($widgetClass);
    }

    /**
     * Filter out widgets already rendered inside TabsWidget instances.
     *
     * @param  array<int, class-string|WidgetConfiguration>  $widgets
     * @return array<int, class-string|WidgetConfiguration>
     */
    protected function filterDashboardWidgets(array $widgets): array
    {
        $widgetClasses = array_values(array_filter(
            $widgets,
            static fn (WidgetConfiguration | string $widget): bool => is_string($widget),
        ));

        $tabSubWidgets = $this->resolveTabSubWidgets($widgetClasses);

        if ($tabSubWidgets === []) {
            return $widgets;
        }

        return array_values(array_filter(
            $widgets,
            static fn (WidgetConfiguration | string $widget): bool => ! is_string($widget) || ! in_array($widget, $tabSubWidgets, true),
        ));
    }

    /**
     * Resolve all widget classes configured to be rendered inside TabsWidget instances.
     *
     * @param  array<int, string>  $widgets
     * @return array<int, string>
     */
    protected function resolveTabSubWidgets(array $widgets): array
    {
        $subWidgets = [];

        foreach ($widgets as $widgetClass) {
            if (class_exists($widgetClass) && is_subclass_of($widgetClass, TabsWidget::class)) {
                try {
                    /** @var TabsWidget $tabsWidget */
                    $tabsWidget = app($widgetClass);

                    foreach ($tabsWidget->getNormalizedTabs() as $tab) {
                        foreach ($tab['widgets'] as $child) {
                            $subWidgets[] = $child['class'];
                        }
                    }
                } catch (Throwable) {
                }
            }
        }

        return array_values(array_unique($subWidgets));
    }

    /**
     * Curated 12-column default grid coordinates for SaaS widgets.
     * Override in your app's Dashboard class to customize or add domain widgets.
     *
     * @return array<class-string, array{x: int, y: int, w: int, h: int, visible: bool}>
     */
    protected function getCuratedWidgetGridLayout(): array
    {
        return [
            AccountWidget::class => [
                'x' => 0,
                'y' => 0,
                'w' => 6,
                'h' => 2,
                'visible' => true,
            ],
            FilamentAccountWidget::class => [
                'x' => 0,
                'y' => 0,
                'w' => 6,
                'h' => 2,
                'visible' => true,
            ],
            AppInfoWidget::class => [
                'x' => 6,
                'y' => 0,
                'w' => 6,
                'h' => 2,
                'visible' => true,
            ],
            BetaInfoWidget::class => [
                'x' => 0,
                'y' => 2,
                'w' => 12,
                'h' => 2,
                'visible' => true,
            ],
            UserAccessHeatmapWidget::class => [
                'x' => 0,
                'y' => 4,
                'w' => 12,
                'h' => 9,
                'visible' => true,
            ],
        ];
    }

    /**
     * Compatible with JohnRivera7\FilamentWidgetGrid\Concerns\HasWidgetGrid::defaultPackedLayout().
     *
     * @param  array<int, string>  $allowed
     * @return array<int, array{widget: string, x: int, y: int, w: int, h: int, visible: bool}>
     */
    protected function defaultPackedLayout(array $allowed): array
    {
        $curatedConfig = $this->getCuratedWidgetGridLayout();

        $items = [];
        $nextY = 0;

        foreach ($allowed as $class) {
            if (isset($curatedConfig[$class])) {
                $entry = $curatedConfig[$class];
                $items[] = array_merge(['widget' => $class], $entry);
                $nextY = max($nextY, $entry['y'] + $entry['h']);
            }
        }

        foreach ($allowed as $class) {
            if (! isset($curatedConfig[$class])) {
                $items[] = [
                    'widget' => $class,
                    'x' => 0,
                    'y' => $nextY,
                    'w' => 12,
                    'h' => 6,
                    'visible' => true,
                ];
                $nextY += 6;
            }
        }

        return $items;
    }
}
