<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Filament\Widgets;

use A2Insights\FilamentSaas\Dashboard\Concerns\HasWidgetConfiguration;
use A2Insights\FilamentSaas\Dashboard\Contracts\ConfigurableWidget;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Widgets\Widget;

class BetaInfoWidget extends Widget implements ConfigurableWidget
{
    use HasWidgetConfiguration;

    protected static ?int $sort = -1;

    protected int | string | array $columnSpan = 'full';

    public ?string $title = null;

    public ?string $version = null;

    public ?string $description = null;

    public ?string $icon = null;

    public ?bool $showActiveBadge = null;

    public ?string $activeBadgeLabel = null;

    public ?bool $showButton = null;

    public ?string $linkText = null;

    public ?string $linkUrl = null;

    protected string $view = 'filament-saas::dashboard.widgets.beta-info-widget';

    public static function canView(): bool
    {
        return (bool) config('filament-saas.dashboard.beta_info.enabled', true);
    }

    public static function getHeading(): string
    {
        return __('filament-saas::default.dashboard.beta_info.heading');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getDefaultWidgetConfiguration(): array
    {
        return [
            'title' => (string) (config('filament-saas.dashboard.beta_info.title') ?? __('filament-saas::default.dashboard.beta_info.default_title', ['app' => config('app.name', 'App')])),
            'version' => config('filament-saas.dashboard.beta_info.version'),
            'description' => (string) (config('filament-saas.dashboard.beta_info.description') ?? __('filament-saas::default.dashboard.beta_info.default_description')),
            'sub_description' => config('filament-saas.dashboard.beta_info.sub_description'),
            'icon' => (string) config('filament-saas.dashboard.beta_info.icon', 'heroicon-o-rocket-launch'),
            'show_active_badge' => (bool) config('filament-saas.dashboard.beta_info.show_active_badge', true),
            'active_badge_label' => (string) (config('filament-saas.dashboard.beta_info.active_badge_label') ?? __('filament-saas::default.dashboard.beta_info.active')),
            'show_button' => (bool) config('filament-saas.dashboard.beta_info.show_button', true),
            'link_text' => (string) (config('filament-saas.dashboard.beta_info.link_text') ?? __('filament-saas::default.dashboard.beta_info.default_link_text')),
            'link_url' => config('filament-saas.dashboard.beta_info.link_url'),
        ];
    }

    /**
     * @return array<int, Component>
     */
    public static function getWidgetConfigurationSchema(): array
    {
        return [
            TextInput::make('title')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.title'))
                ->required(),

            TextInput::make('version')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.version'))
                ->placeholder('v0.1.0-beta'),

            TextInput::make('description')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.description'))
                ->required(),

            Textarea::make('sub_description')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.sub_description'))
                ->rows(2),

            Toggle::make('show_active_badge')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.show_active_badge'))
                ->default(true),

            TextInput::make('active_badge_label')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.active_badge_label'))
                ->default(__('filament-saas::default.dashboard.beta_info.active')),

            Toggle::make('show_button')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.show_button'))
                ->default(true),

            TextInput::make('link_text')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.link_text'))
                ->default(__('filament-saas::default.dashboard.beta_info.default_link_text')),

            TextInput::make('link_url')
                ->label(__('filament-saas::default.dashboard.beta_info.fields.link_url'))
                ->url(),
        ];
    }
}
