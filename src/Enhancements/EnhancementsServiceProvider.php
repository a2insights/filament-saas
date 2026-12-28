<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements;

use A2Insights\FilamentSaas\Enhancements\Enums\TableDensity;
use A2Insights\FilamentSaas\Enhancements\Filament\Livewire\RecordNavigator;
use A2Insights\FilamentSaas\Enhancements\Listeners\AuthEventLogger;
use A2Insights\FilamentSaas\Enhancements\Support\ActionButtonStyle;
use A2Insights\FilamentSaas\Enhancements\Support\IndexedPermissionRegistrar;
use A2Insights\FilamentSaas\Enhancements\Support\LocalHorizonControl;
use A2Insights\FilamentSaas\Enhancements\Support\LocalScheduleControl;
use A2Insights\FilamentSaas\Enhancements\Support\PageBehaviorManager;
use A2Insights\FilamentSaas\Enhancements\Support\SafeBladeCompiler;
use A2Insights\FilamentSaas\Enhancements\View\Components\ButtonComponent;
use ArrayAccess;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Assets\Asset;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\Support\View\Components\ButtonComponent as BaseButtonComponent;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\DynamicComponent;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\PermissionRegistrar;

class EnhancementsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->isEnabled('wcag_button_contrast')) {
            $this->app->bind(BaseButtonComponent::class, ButtonComponent::class);
        }

        if ($this->isEnabled('indexed_permission_registrar') && class_exists(PermissionRegistrar::class)) {
            $this->app->extend(
                PermissionRegistrar::class,
                static fn (mixed $registrar, Application $app): IndexedPermissionRegistrar => $registrar instanceof IndexedPermissionRegistrar
                    ? $registrar
                    : new IndexedPermissionRegistrar($app->make(CacheManager::class)),
            );
        }

        if ($this->isEnabled('safe_blade_compiler')) {
            if ($this->app instanceof ArrayAccess) {
                unset($this->app['blade.compiler']);
            }

            $this->app->singleton('blade.compiler', static function (Application $app): SafeBladeCompiler {
                $config = $app->make(Repository::class);
                $files = $app->make(Filesystem::class);

                return tap(new SafeBladeCompiler(
                    $files,
                    $config->string('view.compiled'),
                    $config->boolean('view.relative_hash', false) ? $app->basePath() : '',
                    $config->boolean('view.cache', true),
                    $config->string('view.compiled_extension', 'php'),
                    $config->boolean('view.check_cache_timestamps', true),
                ), static function (SafeBladeCompiler $blade): void {
                    $blade->component('dynamic-component', DynamicComponent::class);
                });
            });
        }
    }

    public function boot(): void
    {
        $this->registerAssets();
        $this->registerTableDensityMacro();
        $this->registerPageBehavior();
        $this->registerActionButtonStyle();
        $this->registerComponentDefaults();
        $this->registerRenderHooks();
        $this->registerLivewireComponents();
        $this->registerLocalRuntimeListeners();
        $this->registerAuthEventLogger();
    }

    protected function isEnabled(string $feature): bool
    {
        return (bool) config("filament-saas.enhancements.{$feature}", false);
    }

    protected function registerAssets(): void
    {
        /** @var array<int, Asset> $assets */
        $assets = [];

        $cssDir = __DIR__ . '/../../resources/css/enhancements';
        $jsDir = __DIR__ . '/../../resources/js/enhancements';

        if ($this->isEnabled('table_row_highlight')) {
            $assets[] = Css::make('filament-saas-table-highlight', "{$cssDir}/table-highlight.css");
            $assets[] = Js::make('filament-saas-table-highlight', "{$jsDir}/table-highlight.js");
        }

        if ($this->isEnabled('table_density')) {
            $assets[] = Css::make('filament-saas-table-density', "{$cssDir}/table-density.css");
        }

        if ($this->isEnabled('filament_css_fixes')) {
            $assets[] = Css::make('filament-saas-filament-fixes', "{$cssDir}/filament-fixes.css");
        }

        if ($this->isEnabled('scrollbar_styles')) {
            $assets[] = Css::make('filament-saas-scrollbars', "{$cssDir}/scrollbars.css");
        }

        if ($this->isEnabled('sidebar_styles')) {
            $assets[] = Css::make('filament-saas-sidebar', "{$cssDir}/sidebar.css");
        }

        if ($this->isEnabled('table_filters_state')) {
            $assets[] = Js::make('filament-saas-table-filters-state', "{$jsDir}/table-filters-state.js");
        }

        if ($this->isEnabled('dropdown_modal_close')) {
            $assets[] = Js::make('filament-saas-dropdown-modal-close', "{$jsDir}/dropdown-modal-close.js");
        }

        if ($this->isEnabled('wizard_footer_nav')) {
            $assets[] = Js::make('filament-saas-wizard-footer-nav', "{$jsDir}/wizard-footer-nav.js");
        }

        if ($this->isEnabled('safe_remove_child')) {
            $assets[] = Js::make('filament-saas-safe-remove-child', "{$jsDir}/safe-remove-child.js");
        }

        if ($this->isEnabled('console_security_alert')) {
            $assets[] = Js::make('filament-saas-console-alert', "{$jsDir}/console-alert.js");

            $appName = config('filament-saas.console_alert.app_name');
            $resolvedAppName = is_string($appName) && trim($appName) !== ''
                ? trim($appName)
                : (string) config('app.name', 'APP');

            FilamentAsset::registerScriptData([
                'consoleAlert' => [
                    'appName' => $resolvedAppName,
                    'title' => (string) config('filament-saas.console_alert.title', 'Pausa tecnica, explorador do console.'),
                    'body' => (string) config('filament-saas.console_alert.body', 'Se alguem pediu para voce colar algo aqui, respire fundo e desconfie. Comandos no console podem roubar sua sessao, alterar dados ou executar acoes em seu nome. O console e uma bancada de ferramentas, nao uma caixa de entrada para receitas misteriosas.'),
                    'tip' => (string) config('filament-saas.console_alert.tip', 'Dica pratica: feche o console e chame alguem do suporte antes de colar qualquer codigo.'),
                    'delays' => is_array(config('filament-saas.console_alert.delays'))
                        ? config('filament-saas.console_alert.delays')
                        : [250, 1200, 3500],
                ],
            ], 'a2insights/filament-saas');
        }

        if ($assets !== []) {
            FilamentAsset::register($assets, 'a2insights/filament-saas');
        }
    }

    protected function registerTableDensityMacro(): void
    {
        if (! $this->isEnabled('table_density')) {
            return;
        }

        Table::macro('density', function (TableDensity | string $density): Table {
            /** @var object $instance */
            $instance = $this;

            return TableDensity::apply(EnhancementsServiceProvider::assertTableInstance($instance), $density);
        });
    }

    public static function assertTableInstance(object $instance): Table
    {
        if (! $instance instanceof Table) {
            throw new LogicException('Expected Filament Table instance.');
        }

        return $instance;
    }

    protected function registerPageBehavior(): void
    {
        if (! $this->isEnabled('page_behavior')) {
            return;
        }

        PageBehaviorManager::registerGlobalActionHooks();

        Table::configureUsing(static function (Table $table): void {
            PageBehaviorManager::configureTable($table);
        });

        Event::listen(RequestHandled::class, static function (): void {
            PageBehaviorManager::clearCache();
        });
    }

    protected function registerActionButtonStyle(): void
    {
        if (! $this->isEnabled('action_button_style')) {
            return;
        }

        ActionButtonStyle::register();
    }

    protected function registerComponentDefaults(): void
    {
        if ($this->isEnabled('rich_editor_headings')) {
            RichEditor::configureUsing(static function (RichEditor $editor): void {
                $editor->toolbarButtons(static function (RichEditor $component): array {
                    $defaults = rescue(
                        static fn (): array => $component->getDefaultToolbarButtons(),
                        [
                            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                            ['h2', 'h3'],
                            ['alignStart', 'alignCenter', 'alignEnd'],
                            ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                            ['table'],
                            ['undo', 'redo'],
                        ],
                        false,
                    );

                    return array_map(
                        static fn (string | array $group): string | array => $group === ['h2', 'h3']
                            ? ['paragraph', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6']
                            : $group,
                        $defaults,
                    );
                });
            });
        }

        if ($this->isEnabled('date_picker_defaults')) {
            $format = (string) config('filament-saas.date_picker.display_format', 'd/m/Y');
            $native = (bool) config('filament-saas.date_picker.native', false);

            DatePicker::configureUsing(static fn (DatePicker $datePicker): DatePicker => $datePicker
                ->displayFormat($format)
                ->native($native));
        }

        if ($this->isEnabled('disable_create_another')) {
            CreateRecord::disableCreateAnother();
        }
    }

    protected function registerRenderHooks(): void
    {
        if ($this->isEnabled('user_role_badge')) {
            FilamentView::registerRenderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): string => view('filament-saas::hooks.user-role')->render(),
            );
        }

        if ($this->isEnabled('session_timer')) {
            FilamentView::registerRenderHook(
                PanelsRenderHook::TENANT_MENU_AFTER,
                static fn (): string => view('filament-saas::components.session-timer')->render(),
            );
        }

        if ($this->isEnabled('local_runtime_controls') && $this->app->environment('local')) {
            FilamentView::registerRenderHook(
                PanelsRenderHook::BODY_END,
                static fn (): string => view('filament-saas::hooks.local-runtime-controls', [
                    'scheduleEnabled' => LocalScheduleControl::isEnabled(),
                    'horizonRunning' => LocalHorizonControl::isRunning(),
                ])->render(),
            );
        }
    }

    protected function registerLivewireComponents(): void
    {
        Livewire::component('filament-saas.record-navigator', RecordNavigator::class);
    }

    protected function registerLocalRuntimeListeners(): void
    {
        if (! $this->isEnabled('local_runtime_controls') || ! $this->app->environment('local')) {
            return;
        }

        Event::listen(
            Looping::class,
            static fn (): ?bool => LocalHorizonControl::isPaused() ? false : null,
        );

        $horizonEvent = 'Laravel\\Horizon\\Events\\MasterSupervisorLooped';

        if (class_exists($horizonEvent)) {
            Event::listen(
                $horizonEvent,
                static function (object $event): void {
                    if (property_exists($event, 'master') && is_object($event->master)) {
                        LocalHorizonControl::syncMaster($event->master);
                    }
                },
            );
        }
    }

    protected function registerAuthEventLogger(): void
    {
        if (! $this->isEnabled('auth_event_logger')) {
            return;
        }

        Event::subscribe(AuthEventLogger::class);
    }
}
