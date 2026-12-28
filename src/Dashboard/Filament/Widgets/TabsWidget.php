<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Filament\Widgets;

use A2Insights\FilamentSaas\Dashboard\Concerns\HasWidgetConfiguration;
use A2Insights\FilamentSaas\Dashboard\Contracts\ConfigurableWidget;
use A2Insights\FilamentSaas\Dashboard\Support\DashboardTab;
use A2Insights\FilamentSaas\Dashboard\Support\WidgetConfigService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

abstract class TabsWidget extends Widget implements ConfigurableWidget, HasActions, HasSchemas
{
    use HasWidgetConfiguration;
    use InteractsWithActions;
    use InteractsWithPageFilters, InteractsWithSchemas {
        InteractsWithSchemas::__get insteadof InteractsWithPageFilters;
        InteractsWithSchemas::__get as getSchemaProperty;
    }

    public function __get(mixed $property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters;
        }

        return $this->getSchemaProperty($property);
    }

    protected string $view = 'filament-saas::dashboard.widgets.tabs-widget';

    protected int | string | array $columnSpan = 'full';

    public ?string $activeTab = null;

    public function canConfigureTabs(): bool
    {
        return $this->canConfigureWidget();
    }

    /**
     * Catalog of available widgets that can be embedded into tabs.
     * Override in your app's TabsWidget subclass to expose domain widgets.
     *
     * @return array<class-string, string>
     */
    public function getAvailableWidgets(): array
    {
        return [
            AccountWidget::class => AccountWidget::getHeading(),
            AppInfoWidget::class => AppInfoWidget::getHeading(),
            BetaInfoWidget::class => BetaInfoWidget::getHeading(),
            UserAccessHeatmapWidget::class => __('filament-saas::default.dashboard.heatmap.heading'),
        ];
    }

    protected function makeIconField(): Component
    {
        $iconPickerClass = 'Guava\\IconPicker\\Forms\\Components\\IconPicker';

        if (class_exists($iconPickerClass) && is_callable([$iconPickerClass, 'make'])) {
            /** @var Component $field */
            $field = $iconPickerClass::make('icon')
                ->label(__('filament-saas::default.dashboard.tabs.fields.icon'))
                ->searchable()
                ->closeOnSelect()
                ->nullable();

            return $field;
        }

        return TextInput::make('icon')
            ->label(__('filament-saas::default.dashboard.tabs.fields.icon'))
            ->placeholder('heroicon-o-chart-bar')
            ->nullable();
    }

    public function configureTabsAction(): Action
    {
        return Action::make('configureTabs')
            ->label(__('filament-saas::default.dashboard.tabs.configure'))
            ->icon('heroicon-m-adjustments-horizontal')
            ->button()
            ->color('gray')
            ->size('sm')
            ->tooltip(__('filament-saas::default.dashboard.tabs.configure_tooltip'))
            ->modalHeading(__('filament-saas::default.dashboard.tabs.modal_heading'))
            ->modalDescription(__('filament-saas::default.dashboard.tabs.modal_description'))
            ->modalSubmitActionLabel(__('filament-saas::default.dashboard.tabs.save'))
            ->modalWidth('4xl')
            ->schema([
                Repeater::make('tabs')
                    ->label(__('filament-saas::default.dashboard.tabs.fields.tabs'))
                    ->addActionLabel(__('filament-saas::default.dashboard.tabs.add_tab'))
                    ->reorderable()
                    ->cloneable()
                    ->collapsible()
                    ->collapsed(false)
                    ->itemLabel(fn (array $state): string => is_string($state['label'] ?? null) && $state['label'] !== ''
                        ? $state['label']
                        : __('filament-saas::default.dashboard.tabs.new_tab'))
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('id')
                                ->label(__('filament-saas::default.dashboard.tabs.fields.id'))
                                ->required()
                                ->alphaDash()
                                ->placeholder('overview'),

                            TextInput::make('label')
                                ->label(__('filament-saas::default.dashboard.tabs.fields.label'))
                                ->required(),

                            $this->makeIconField(),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('badge')
                                ->label(__('filament-saas::default.dashboard.tabs.fields.badge')),

                            Select::make('badgeColor')
                                ->label(__('filament-saas::default.dashboard.tabs.fields.badge_color'))
                                ->options([
                                    'primary' => 'Primary',
                                    'success' => 'Success',
                                    'warning' => 'Warning',
                                    'danger' => 'Danger',
                                    'info' => 'Info',
                                    'gray' => 'Gray',
                                ])
                                ->default('primary'),
                        ]),

                        Repeater::make('widgets')
                            ->label(__('filament-saas::default.dashboard.tabs.fields.widgets'))
                            ->addActionLabel(__('filament-saas::default.dashboard.tabs.add_widget'))
                            ->reorderable()
                            ->schema([
                                Grid::make(12)->schema([
                                    Select::make('class')
                                        ->label(__('filament-saas::default.dashboard.tabs.fields.widget'))
                                        ->options(fn (): array => $this->getAvailableWidgets())
                                        ->required()
                                        ->searchable()
                                        ->columnSpan(8),

                                    Select::make('columnSpan')
                                        ->label(__('filament-saas::default.dashboard.tabs.fields.column_span'))
                                        ->options([
                                            '12' => '12 / 12',
                                            '8' => '8 / 12',
                                            '6' => '6 / 12',
                                            '4' => '4 / 12',
                                        ])
                                        ->default('6')
                                        ->required()
                                        ->columnSpan(4),
                                ]),
                            ]),
                    ]),
            ])
            ->fillForm(fn (): array => [
                'tabs' => $this->getTabsForConfigurationForm(),
            ])
            ->action(function (array $data): void {
                $rawTabs = is_array($data['tabs'] ?? null) ? $data['tabs'] : [];
                $tabs = [];
                foreach ($rawTabs as $tab) {
                    if (is_array($tab)) {
                        /** @var array<string, mixed> $tabData */
                        $tabData = $tab;
                        $tabs[] = $tabData;
                    }
                }
                $this->saveTabsConfiguration($tabs);

                Notification::make()
                    ->title(__('filament-saas::default.dashboard.tabs.saved'))
                    ->success()
                    ->send();

                $this->dispatch('$refresh');
                $this->js('setTimeout(() => window.location.reload(), 300);');
            })
            ->extraModalFooterActions([
                Action::make('resetTabsToDefault')
                    ->label(__('filament-saas::default.dashboard.tabs.reset'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('filament-saas::default.dashboard.tabs.reset_heading'))
                    ->modalDescription(__('filament-saas::default.dashboard.tabs.reset_description'))
                    ->action(function (): void {
                        $this->resetTabsConfiguration();

                        Notification::make()
                            ->title(__('filament-saas::default.dashboard.tabs.reset_done'))
                            ->success()
                            ->send();

                        $this->dispatch('$refresh');
                        $this->js('setTimeout(() => window.location.reload(), 300);');
                    }),
            ])
            ->visible(fn (): bool => $this->canConfigureTabs());
    }

    public function configureChildWidgetAction(): Action
    {
        return Action::make('configureChildWidget')
            ->label(__('filament-saas::default.dashboard.widget_config.configure_instance'))
            ->icon('heroicon-m-cog-6-tooth')
            ->iconButton()
            ->size('xs')
            ->color('gray')
            ->tooltip(__('filament-saas::default.dashboard.widget_config.configure_instance_tooltip'))
            ->extraAttributes([
                'class' => 'bg-white/80 dark:bg-gray-900/80 hover:bg-white dark:hover:bg-gray-900 text-gray-400 hover:text-gray-700 dark:text-gray-500 dark:hover:text-gray-200 shadow-xs backdrop-blur-xs rounded-md border border-gray-200/70 dark:border-white/10 transition-all',
            ])
            ->modalHeading(function (array $arguments): string {
                $widgetClass = is_string($arguments['widget'] ?? null) ? $arguments['widget'] : '';
                $instanceId = is_scalar($arguments['instanceId'] ?? null) ? (string) $arguments['instanceId'] : '';
                $name = class_exists($widgetClass) ? class_basename($widgetClass) : 'Widget';

                return $instanceId !== ''
                    ? __('filament-saas::default.dashboard.widget_config.modal_heading_instance', ['title' => $name, 'instance' => $instanceId])
                    : __('filament-saas::default.dashboard.widget_config.modal_heading', ['title' => $name]);
            })
            ->modalDescription(__('filament-saas::default.dashboard.widget_config.modal_description'))
            ->modalSubmitActionLabel(__('filament-saas::default.dashboard.widget_config.save_instance'))
            ->schema(function (array $arguments): array {
                $widgetClass = is_string($arguments['widget'] ?? null) ? $arguments['widget'] : '';
                if ($widgetClass !== '' && class_exists($widgetClass) && method_exists($widgetClass, 'getWidgetConfigurationSchema')) {
                    /** @var array<int, Component|Action|ActionGroup> $schema */
                    $schema = $widgetClass::getWidgetConfigurationSchema();

                    return $schema;
                }

                return [];
            })
            ->fillForm(function (array $arguments): array {
                $widgetClass = is_string($arguments['widget'] ?? null) ? $arguments['widget'] : '';
                $instanceId = is_scalar($arguments['instanceId'] ?? null) ? (string) $arguments['instanceId'] : null;
                if ($widgetClass !== '' && class_exists($widgetClass)) {
                    return app(WidgetConfigService::class)->all($widgetClass, $instanceId);
                }

                return [];
            })
            ->action(function (array $data, array $arguments): void {
                /** @var array<string, mixed> $configData */
                $configData = $data;
                $widgetClass = is_string($arguments['widget'] ?? null) ? $arguments['widget'] : '';
                $instanceId = is_scalar($arguments['instanceId'] ?? null) ? (string) $arguments['instanceId'] : null;
                if ($widgetClass !== '' && class_exists($widgetClass)) {
                    app(WidgetConfigService::class)->set($widgetClass, $configData, null, $instanceId);

                    Notification::make()
                        ->title(__('filament-saas::default.dashboard.widget_config.saved_instance'))
                        ->success()
                        ->send();

                    $this->dispatch('$refresh');
                    $this->js('setTimeout(() => window.location.reload(), 300);');
                }
            })
            ->visible(fn (): bool => $this->canConfigureTabs());
    }

    /**
     * @return array<string|int, DashboardTab|array{
     *     label: string,
     *     icon?: string|null,
     *     badge?: string|null,
     *     badgeColor?: string|null,
     *     widgets?: array<int|string, class-string|array{widget?: class-string, class?: class-string, columnSpan?: int|string}>,
     *     view?: string|null
     * }>
     */
    public function getDefaultTabs(): array
    {
        return [];
    }

    /**
     * @return array<string|int, DashboardTab|array{
     *     label: string,
     *     icon?: string|null,
     *     badge?: string|null,
     *     badgeColor?: string|null,
     *     widgets?: array<int|string, class-string|array{widget?: class-string, class?: class-string, columnSpan?: int|string}>,
     *     view?: string|null
     * }>
     */
    public function getTabs(): array
    {
        return $this->getDefaultTabs();
    }

    public function mount(): void
    {
        $tabs = $this->getNormalizedTabs();
        if (($this->activeTab === null || ! isset($tabs[$this->activeTab])) && $tabs !== []) {
            $this->activeTab = array_key_first($tabs);
        }
    }

    public function setActiveTab(string $tabId): void
    {
        $this->activeTab = $tabId;
    }

    /**
     * @return array<int, array{
     *     id: string,
     *     label: string,
     *     icon: ?string,
     *     badge: ?string,
     *     badgeColor: ?string,
     *     widgets: array<int, array{class: string, columnSpan: string}>
     * }>
     */
    public function getTabsForConfigurationForm(): array
    {
        $saved = $this->getWidgetConfig('tabs');
        if (is_array($saved) && $saved !== []) {
            $formatted = [];
            foreach ($saved as $id => $tab) {
                if (! is_array($tab)) {
                    continue;
                }
                $widgets = [];
                $rawSavedWidgets = is_array($tab['widgets'] ?? null) ? $tab['widgets'] : [];
                foreach ($rawSavedWidgets as $w) {
                    if (is_array($w) && is_string($w['class'] ?? null) && $w['class'] !== '') {
                        $rawSpan = $w['columnSpan'] ?? '6';
                        $widgets[] = [
                            'class' => $w['class'],
                            'columnSpan' => is_scalar($rawSpan) ? (string) $rawSpan : '6',
                        ];
                    }
                }

                $rawTabId = $tab['id'] ?? $id;
                $rawTabLabel = $tab['label'] ?? $id;
                $rawIcon = $tab['icon'] ?? null;
                $rawBadge = $tab['badge'] ?? null;
                $rawBadgeColor = $tab['badgeColor'] ?? null;

                $formatted[] = [
                    'id' => is_scalar($rawTabId) ? (string) $rawTabId : '',
                    'label' => is_scalar($rawTabLabel) ? (string) $rawTabLabel : '',
                    'icon' => is_string($rawIcon) && $rawIcon !== '' ? $rawIcon : null,
                    'badge' => is_string($rawBadge) && $rawBadge !== '' ? $rawBadge : null,
                    'badgeColor' => is_string($rawBadgeColor) && $rawBadgeColor !== '' ? $rawBadgeColor : 'primary',
                    'widgets' => $widgets,
                ];
            }

            return $formatted;
        }

        $formTabs = [];
        foreach ($this->getDefaultTabs() as $key => $tab) {
            if ($tab instanceof DashboardTab) {
                $id = $tab->getId();
                $label = $tab->getLabel();
                $icon = $tab->getIcon();
                $badge = $tab->getBadge();
                $badgeColor = $tab->getBadgeColor();
                $rawWidgets = $tab->getWidgets();
            } else {
                $id = (string) $key;
                $label = $tab['label'];
                $icon = $tab['icon'] ?? null;
                $badge = $tab['badge'] ?? null;
                $badgeColor = $tab['badgeColor'] ?? null;
                $rawWidgets = $tab['widgets'] ?? [];
            }

            $widgetsList = [];
            foreach ($rawWidgets as $widgetKey => $widgetConfig) {
                if (is_string($widgetConfig) && class_exists($widgetConfig)) {
                    $widgetsList[] = [
                        'class' => $widgetConfig,
                        'columnSpan' => '6',
                    ];
                } elseif (is_string($widgetKey) && class_exists($widgetKey) && is_array($widgetConfig)) {
                    $rawSpan = $widgetConfig['columnSpan'] ?? '6';
                    $widgetsList[] = [
                        'class' => $widgetKey,
                        'columnSpan' => (string) $rawSpan,
                    ];
                } elseif (is_array($widgetConfig) && isset($widgetConfig['widget']) && class_exists($widgetConfig['widget'])) {
                    $rawSpan = $widgetConfig['columnSpan'] ?? '6';
                    $widgetsList[] = [
                        'class' => $widgetConfig['widget'],
                        'columnSpan' => (string) $rawSpan,
                    ];
                } elseif (is_array($widgetConfig) && isset($widgetConfig['class']) && class_exists($widgetConfig['class'])) {
                    $rawSpan = $widgetConfig['columnSpan'] ?? '6';
                    $widgetsList[] = [
                        'class' => $widgetConfig['class'],
                        'columnSpan' => (string) $rawSpan,
                    ];
                }
            }

            $formTabs[] = [
                'id' => $id,
                'label' => $label,
                'icon' => $icon,
                'badge' => $badge,
                'badgeColor' => $badgeColor ?? 'primary',
                'widgets' => $widgetsList,
            ];
        }

        return $formTabs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $tabs
     */
    public function saveTabsConfiguration(array $tabs): void
    {
        $cleaned = [];
        foreach ($tabs as $index => $tab) {
            $rawId = is_string($tab['id'] ?? null) ? $tab['id'] : '';
            $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', $rawId);
            if ($id === '' || $id === null) {
                $id = "tab-{$index}";
            }

            $rawLabel = $tab['label'] ?? 'Tab';
            $rawIcon = $tab['icon'] ?? null;
            $rawBadge = $tab['badge'] ?? null;
            $rawBadgeColor = $tab['badgeColor'] ?? null;
            $rawWidgets = is_array($tab['widgets'] ?? null) ? $tab['widgets'] : [];

            $cleaned[$id] = [
                'id' => $id,
                'label' => is_scalar($rawLabel) ? (string) $rawLabel : 'Tab',
                'icon' => is_string($rawIcon) && $rawIcon !== '' ? $rawIcon : null,
                'badge' => is_string($rawBadge) && $rawBadge !== '' ? $rawBadge : null,
                'badgeColor' => is_string($rawBadgeColor) && $rawBadgeColor !== '' ? $rawBadgeColor : null,
                'widgets' => array_values(array_filter(
                    $rawWidgets,
                    static fn (mixed $w): bool => is_array($w) && is_string($w['class'] ?? null) && $w['class'] !== '' && class_exists($w['class'])
                )),
            ];
        }

        $this->setWidgetConfig('tabs', $cleaned);
    }

    public function resetTabsConfiguration(): void
    {
        app(WidgetConfigService::class)->reset($this, $this->getWidgetInstanceId());
    }

    /**
     * @return array<string, array{
     *     id: string,
     *     label: string,
     *     icon: ?string,
     *     badge: ?string,
     *     badgeColor: ?string,
     *     widgets: array<int, array{class: class-string, columnSpan: int, key: string}>,
     *     view: ?string
     * }>
     */
    public function getNormalizedTabs(): array
    {
        $saved = $this->getWidgetConfig('tabs');
        $rawTabs = (is_array($saved) && $saved !== []) ? $saved : $this->getTabs();

        $normalized = [];

        foreach ($rawTabs as $key => $tab) {
            if ($tab instanceof DashboardTab) {
                $id = $tab->getId();
                $rawWidgets = $tab->getWidgets();
                $label = $tab->getLabel();
                $icon = $tab->getIcon();
                $badge = $tab->getBadge();
                $badgeColor = $tab->getBadgeColor();
                $customView = $tab->getView();
            } elseif (is_array($tab)) {
                $rawId = $tab['id'] ?? $key;
                $id = is_scalar($rawId) ? (string) $rawId : (string) $key;
                $rawWidgets = is_array($tab['widgets'] ?? null) ? $tab['widgets'] : [];
                $rawLabel = $tab['label'] ?? null;
                $label = is_string($rawLabel) ? $rawLabel : str($id)->headline()->toString();
                $icon = is_string($tab['icon'] ?? null) ? $tab['icon'] : null;
                $badge = is_string($tab['badge'] ?? null) ? $tab['badge'] : null;
                $badgeColor = is_string($tab['badgeColor'] ?? null) ? $tab['badgeColor'] : null;
                $customView = is_string($tab['view'] ?? null) ? $tab['view'] : null;
            } else {
                continue;
            }

            $widgets = [];
            foreach ($rawWidgets as $widgetKey => $widgetConfig) {
                $widgetKeyStr = (string) $widgetKey;
                if (is_string($widgetConfig) && class_exists($widgetConfig)) {
                    $widgets[] = [
                        'class' => $widgetConfig,
                        'columnSpan' => 6,
                        'key' => "tab-{$id}-{$widgetKeyStr}",
                    ];
                } elseif (is_string($widgetKey) && class_exists($widgetKey) && is_array($widgetConfig)) {
                    $rawSpan = $widgetConfig['columnSpan'] ?? 6;
                    $widgets[] = [
                        'class' => $widgetKey,
                        'columnSpan' => is_numeric($rawSpan) ? (int) $rawSpan : 6,
                        'key' => "tab-{$id}-" . str_replace('\\', '_', $widgetKey),
                    ];
                } elseif (is_array($widgetConfig) && is_string($widgetConfig['class'] ?? null) && class_exists($widgetConfig['class'])) {
                    $rawSpan = $widgetConfig['columnSpan'] ?? 6;
                    $widgets[] = [
                        'class' => $widgetConfig['class'],
                        'columnSpan' => is_numeric($rawSpan) ? (int) $rawSpan : 6,
                        'key' => "tab-{$id}-{$widgetKeyStr}",
                    ];
                } elseif (is_array($widgetConfig) && is_string($widgetConfig['widget'] ?? null) && class_exists($widgetConfig['widget'])) {
                    $rawSpan = $widgetConfig['columnSpan'] ?? 6;
                    $widgets[] = [
                        'class' => $widgetConfig['widget'],
                        'columnSpan' => is_numeric($rawSpan) ? (int) $rawSpan : 6,
                        'key' => "tab-{$id}-{$widgetKeyStr}",
                    ];
                }
            }

            $normalized[$id] = [
                'id' => $id,
                'label' => $label,
                'icon' => $icon,
                'badge' => $badge,
                'badgeColor' => $badgeColor,
                'widgets' => $widgets,
                'view' => $customView,
            ];
        }

        return $normalized;
    }
}
