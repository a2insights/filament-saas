<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Concerns;

use A2Insights\FilamentSaas\Dashboard\Support\WidgetConfigService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Auth;
use ReflectionMethod;

trait HasWidgetConfiguration
{
    /**
     * Unique instance identifier (optional). If null, applies to the base widget.
     */
    public ?string $widgetInstanceId = null;

    /**
     * Define default configuration values for this widget.
     *
     * @return array<string, mixed>
     */
    public static function getDefaultWidgetConfiguration(): array
    {
        return [];
    }

    /**
     * Define the form schema used to configure this widget.
     *
     * @return array<int, Component|Action|ActionGroup>
     */
    public static function getWidgetConfigurationSchema(): array
    {
        return [];
    }

    public function getWidgetInstanceId(): ?string
    {
        return $this->widgetInstanceId;
    }

    public function setWidgetInstanceId(?string $id): static
    {
        $this->widgetInstanceId = $id;

        return $this;
    }

    /**
     * Retrieve a configuration value for this widget instance.
     */
    public function getWidgetConfig(?string $key = null, mixed $default = null): mixed
    {
        return app(WidgetConfigService::class)->get($this, $key, $default, $this->getWidgetInstanceId());
    }

    /**
     * Save configuration values for this widget instance.
     *
     * @param  array<string, mixed>|string  $keyOrData
     */
    public function setWidgetConfig(string | array $keyOrData, mixed $value = null): void
    {
        app(WidgetConfigService::class)->set($this, $keyOrData, $value, $this->getWidgetInstanceId());
    }

    /**
     * Determine if the currently authenticated user can configure this widget.
     */
    public function canConfigureWidget(): bool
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

    /**
     * Action to open a modal and edit the configuration of this widget instance.
     */
    public function configureWidgetAction(): Action
    {
        return Action::make('configureWidget')
            ->label(__('filament-saas::default.dashboard.widget_config.configure_instance'))
            ->icon('heroicon-m-cog-6-tooth')
            ->iconButton()
            ->size('xs')
            ->color('gray')
            ->tooltip(__('filament-saas::default.dashboard.widget_config.configure_instance_tooltip'))
            ->extraAttributes([
                'class' => 'bg-white/80 dark:bg-gray-900/80 hover:bg-white dark:hover:bg-gray-900 text-gray-400 hover:text-gray-700 dark:text-gray-500 dark:hover:text-gray-200 shadow-xs backdrop-blur-xs rounded-md border border-gray-200/70 dark:border-white/10 transition-all',
            ])
            ->modalHeading(function (): string {
                $heading = null;
                if (method_exists($this, 'getHeading')) {
                    $reflection = new ReflectionMethod($this, 'getHeading');
                    $rawHeading = $reflection->invoke($reflection->isStatic() ? null : $this);
                    $heading = is_string($rawHeading) ? $rawHeading : null;
                }

                $instance = $this->getWidgetInstanceId();
                $title = (is_string($heading) && filled($heading)) ? $heading : class_basename(static::class);

                return $instance !== null && $instance !== ''
                    ? __('filament-saas::default.dashboard.widget_config.modal_heading_instance', ['title' => $title, 'instance' => $instance])
                    : __('filament-saas::default.dashboard.widget_config.modal_heading', ['title' => $title]);
            })
            ->modalDescription(__('filament-saas::default.dashboard.widget_config.modal_description'))
            ->modalSubmitActionLabel(__('filament-saas::default.dashboard.widget_config.save_instance'))
            ->schema(static::getWidgetConfigurationSchema())
            ->fillForm(fn (): array => app(WidgetConfigService::class)->all($this, $this->getWidgetInstanceId()))
            ->action(function (array $data): void {
                /** @var array<string, mixed> $typedData */
                $typedData = $data;
                $this->setWidgetConfig($typedData);

                Notification::make()
                    ->title(__('filament-saas::default.dashboard.widget_config.saved_instance'))
                    ->success()
                    ->send();

                if (method_exists($this, 'dispatch')) {
                    $this->dispatch('$refresh');
                }

                if (method_exists($this, 'js')) {
                    $this->js('setTimeout(() => window.location.reload(), 300);');
                }
            })
            ->visible(fn (): bool => $this->canConfigureWidget());
    }
}
