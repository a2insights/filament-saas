<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Filament\Widgets;

use A2Insights\FilamentSaas\Dashboard\Concerns\HasWidgetConfiguration;
use A2Insights\FilamentSaas\Dashboard\Contracts\ConfigurableWidget;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Widgets\Widget;

class AppInfoWidget extends Widget implements ConfigurableWidget
{
    use HasWidgetConfiguration;

    protected static ?int $sort = -2;

    protected static bool $isLazy = false;

    public ?string $name = null;

    public ?string $version = null;

    public ?string $description = null;

    public ?string $icon = null;

    public ?string $docsLabel = null;

    public ?string $docsUrl = null;

    public ?string $supportLabel = null;

    public ?string $supportUrl = null;

    protected string $view = 'filament-saas::dashboard.widgets.app-info-widget';

    public static function getHeading(): string
    {
        return __('filament-saas::default.dashboard.app_info.heading');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getDefaultWidgetConfiguration(): array
    {
        $configuredName = config('filament-saas.dashboard.app_info.name');
        $name = is_string($configuredName) && $configuredName !== ''
            ? $configuredName
            : (string) config('app.name', 'Application');

        return [
            'name' => $name,
            'version' => config('filament-saas.dashboard.app_info.version'),
            'description' => config('filament-saas.dashboard.app_info.description'),
            'icon' => (string) config('filament-saas.dashboard.app_info.icon', 'heroicon-o-sparkles'),
            'docs_label' => (string) (config('filament-saas.dashboard.app_info.docs_label') ?? __('filament-saas::default.dashboard.app_info.docs')),
            'docs_url' => config('filament-saas.dashboard.app_info.docs_url'),
            'support_label' => (string) (config('filament-saas.dashboard.app_info.support_label') ?? __('filament-saas::default.dashboard.app_info.support')),
            'support_url' => config('filament-saas.dashboard.app_info.support_url'),
        ];
    }

    /**
     * @return array<int, Component>
     */
    public static function getWidgetConfigurationSchema(): array
    {
        return [
            TextInput::make('name')
                ->label(__('filament-saas::default.dashboard.app_info.fields.name'))
                ->default((string) config('app.name', 'Application'))
                ->required(),

            TextInput::make('version')
                ->label(__('filament-saas::default.dashboard.app_info.fields.version'))
                ->placeholder('v1.0.0'),

            TextInput::make('description')
                ->label(__('filament-saas::default.dashboard.app_info.fields.description')),

            TextInput::make('icon')
                ->label(__('filament-saas::default.dashboard.app_info.fields.icon'))
                ->default('heroicon-o-sparkles'),

            TextInput::make('docs_label')
                ->label(__('filament-saas::default.dashboard.app_info.fields.docs_label'))
                ->default(__('filament-saas::default.dashboard.app_info.docs')),

            TextInput::make('docs_url')
                ->label(__('filament-saas::default.dashboard.app_info.fields.docs_url'))
                ->url(),

            TextInput::make('support_label')
                ->label(__('filament-saas::default.dashboard.app_info.fields.support_label'))
                ->default(__('filament-saas::default.dashboard.app_info.support')),

            TextInput::make('support_url')
                ->label(__('filament-saas::default.dashboard.app_info.fields.support_url'))
                ->url(),
        ];
    }
}
