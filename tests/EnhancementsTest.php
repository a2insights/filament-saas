<?php

use A2Insights\FilamentSaas\Enhancements\EnhancementsPlugin;
use A2Insights\FilamentSaas\Enhancements\Enums\TableDensity;
use A2Insights\FilamentSaas\Enhancements\Filament\Actions\CascadeDeleteAction;
use A2Insights\FilamentSaas\Enhancements\Filament\Actions\ExportRecordJsonAction;
use A2Insights\FilamentSaas\Enhancements\Filament\Actions\FullWidthAction;
use A2Insights\FilamentSaas\Enhancements\Filament\Actions\RecordNavigatorAction;
use A2Insights\FilamentSaas\Enhancements\Filament\Concerns\HasHeaderSaveAction;
use A2Insights\FilamentSaas\Enhancements\Filament\Concerns\ParsesDashboardFilters;
use A2Insights\FilamentSaas\Enhancements\Filament\Forms\Components\PeriodoPicker;
use A2Insights\FilamentSaas\Enhancements\Filament\Forms\Components\PrimaryColorPicker;
use A2Insights\FilamentSaas\Enhancements\Filament\Tables\Filters\ExactSearchFilter;
use A2Insights\FilamentSaas\Enhancements\Http\Middleware\LogSlowRequests;
use A2Insights\FilamentSaas\Enhancements\Listeners\AuthEventLogger;
use A2Insights\FilamentSaas\Enhancements\Support\ActionButtonStyle;
use A2Insights\FilamentSaas\Enhancements\Support\CreatorResolver;
use A2Insights\FilamentSaas\Enhancements\Support\EnumColorResolver;
use A2Insights\FilamentSaas\Enhancements\Support\FieldHelp;
use A2Insights\FilamentSaas\Enhancements\Support\LocalHorizonControl;
use A2Insights\FilamentSaas\Enhancements\Support\LocalScheduleControl;
use A2Insights\FilamentSaas\Enhancements\Support\MorphTypeNormalizer;
use A2Insights\FilamentSaas\Enhancements\Support\PageBehaviorManager;
use A2Insights\FilamentSaas\Enhancements\Support\RelatedResourceLink;
use A2Insights\FilamentSaas\Enhancements\Support\SafeBladeCompiler;
use A2Insights\FilamentSaas\User\Filament\Pages\EditProfile;
use A2Insights\FilamentSaas\User\UserPreferences;
use Filament\Actions\Action;
use Filament\Pages\SettingsPage;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Events\Dispatcher;

it('registers enhancement assets when enabled in config', function () {
    $styles = FilamentAsset::getStyles(['a2insights/filament-saas']);
    $scripts = FilamentAsset::getScripts(['a2insights/filament-saas']);

    $styleIds = array_map(fn ($asset) => $asset->getId(), $styles);
    $scriptIds = array_map(fn ($asset) => $asset->getId(), $scripts);

    expect($styleIds)->toContain(
        'filament-saas-table-highlight',
        'filament-saas-table-density',
        'filament-saas-filament-fixes',
        'filament-saas-scrollbars',
        'filament-saas-sidebar',
    )
        ->and($scriptIds)->toContain(
            'filament-saas-table-highlight',
            'filament-saas-table-filters-state',
            'filament-saas-dropdown-modal-close',
            'filament-saas-wizard-footer-nav',
            'filament-saas-safe-remove-child',
            'filament-saas-console-alert',
        );

    $scriptData = FilamentAsset::getScriptData(['a2insights/filament-saas']);

    expect($scriptData)->toHaveKey('consoleAlert')
        ->and($scriptData['consoleAlert'])->toHaveKeys(['appName', 'title', 'body', 'tip', 'delays']);
});

it('registers table density macro and validates density values', function () {
    expect(Table::hasMacro('density'))->toBeTrue()
        ->and(TableDensity::values())->toBe(['xs', 'sm', 'md', 'lg'])
        ->and(TableDensity::fromMixed('SM'))->toBe(TableDensity::Small)
        ->and(TableDensity::Small->cssClass())->toBe('fi-table-density-sm')
        ->and(TableDensity::tryFromMixed('invalid'))->toBeNull();

    expect(fn () => TableDensity::fromMixed('xxl'))->toThrow(InvalidArgumentException::class);
});

it('supports extended user preferences helpers', function () {
    $prefs = new UserPreferences(
        show_summary_widgets: false,
        expanded_summaries: ['/admin/users'],
        collapsed_summaries: ['/admin/orders'],
        table_filters_open_by_default: true,
        open_table_filters: ['users'],
        collapsed_table_filters: ['invoices'],
        collapsed_infolist_blocks: ['user-default:header', 'stats:expanded'],
    );

    expect($prefs->isSummaryVisible('/admin/users'))->toBeTrue()
        ->and($prefs->isSummaryVisible('/admin/orders'))->toBeFalse()
        ->and($prefs->isSummaryVisible('/admin/other'))->toBeFalse()
        ->and($prefs->isTableFiltersOpen('users'))->toBeTrue()
        ->and($prefs->isTableFiltersOpen('invoices'))->toBeFalse()
        ->and($prefs->isTableFiltersOpen('products'))->toBeTrue()
        ->and(UserPreferences::normalizeModuleKey('App\\Users/List_Page'))->toBe('app-users-list-page')
        ->and($prefs->isInfolistHeaderCollapsed('user-default'))->toBeTrue()
        ->and($prefs->isInfolistStatsCollapsed('user-default'))->toBeFalse();
});

it('styles form actions according to accessibility standards', function () {
    $save = ActionButtonStyle::styleFormAction(Action::make('save'));
    $createAnother = ActionButtonStyle::styleFormAction(Action::make('createAnother'));
    $cancel = ActionButtonStyle::styleFormAction(Action::make('cancel'));
    $custom = ActionButtonStyle::styleFormAction(Action::make('custom'));

    expect($save->getColor())->toBe('success')
        ->and($save->getSize())->toBe(Size::Large)
        ->and($createAnother->getColor())->toBe('success')
        ->and($createAnother->isOutlined())->toBeTrue()
        ->and($cancel->getColor())->toBe('danger')
        ->and($cancel->getSize())->toBe(Size::Large)
        ->and($custom->getColor())->toBeNull();
});

it('attaches reactive dirty-state tracking to header save actions and removes duplicate bottom save', function () {
    $page = new class extends SettingsPage
    {
        use HasHeaderSaveAction;

        protected ?bool $hasUnsavedDataChangesAlert = false;

        public function getSaveFormAction(): Action
        {
            return Action::make('save')
                ->label('Save changes')
                ->color('success')
                ->keyBindings(['mod+s']);
        }

        public function exposedHeaderActions(): array
        {
            return $this->getHeaderActions();
        }

        public function triggerRemember(): void
        {
            $this->rememberData();
        }
    };

    $headerActions = $page->exposedHeaderActions();
    $formActions = $page->getFormActions();

    expect($headerActions)->toHaveCount(1)
        ->and($headerActions[0]->getName())->toBe('headerSave')
        ->and($headerActions[0]->getLabel())->toBe('Save changes')
        ->and($headerActions[0]->getColor())->toBe('success')
        ->and($headerActions[0]->getKeyBindings())->toBe(['mod+s'])
        ->and($headerActions[0]->getExtraAttributes())->toHaveKeys(['x-data', 'x-bind:disabled', 'x-bind:aria-disabled', 'x-bind:class'])
        ->and($headerActions[0]->getExtraAttributes()['x-data'])->toContain('permanentlyDisabled: false')
        ->and($headerActions[0]->getExtraAttributes()['x-bind:disabled'])->toBe('permanentlyDisabled || ! isDirty')
        ->and($formActions)->toBeEmpty();

    expect($page->saveActionVersion)->toBe(0);
    $page->triggerRemember();
    expect($page->saveActionVersion)->toBe(1);

    $disabledAction = HasHeaderSaveAction::applyDirtyStateToSaveAction(
        Action::make('save')->disabled(),
    );
    expect($disabledAction->getExtraAttributes()['x-data'])->toContain('permanentlyDisabled: true');
});

it('renders related resource link safely', function () {
    $withUrl = RelatedResourceLink::render('https://example.com/users/1', 'Ver usuário')->toHtml();
    $withoutUrl = RelatedResourceLink::render(null)->toHtml();

    expect($withUrl)->toContain('data-related-resource-url="https://example.com/users/1"')
        ->and($withUrl)->toContain('aria-label="Ver usuário"')
        ->and($withoutUrl)->toBe('</span>');
});

it('builds field help modal action', function () {
    $action = FieldHelp::make('help.users', 'Ajuda de Usuários');

    expect($action->getName())->toBe('help_help_users')
        ->and($action->getModalHeading())->toBe('Ajuda de Usuários')
        ->and($action->getModalWidth())->toBe(Width::TwoExtraLarge);
});

it('resolves enum colors and tailwind classes', function () {
    expect(EnumColorResolver::gradientForColor('success'))->toBe('from-emerald-600 to-teal-800')
        ->and(EnumColorResolver::swatchForColor('danger'))->toBe('bg-red-600')
        ->and(EnumColorResolver::gradientForColor('unknown'))->toBe('from-primary-600 to-primary-800');
});

it('parses period ranges cleanly', function () {
    [$from, $to] = PeriodoPicker::parseRange('01/03/2026 - 31/03/2026');

    expect($from?->format('Y-m-d'))->toBe('2026-03-01')
        ->and($to?->format('Y-m-d'))->toBe('2026-03-31')
        ->and(PeriodoPicker::parseRange(null))->toBe([null, null])
        ->and(PeriodoPicker::parseRange('invalid'))->toBe([null, null]);
});

it('manages page behavior settings and filter state detection', function () {
    PageBehaviorManager::setSettings(PageBehaviorManager::makeDefaultSettings([
        'create_mode' => PageBehaviorManager::MODE_SLIDE_OVER,
        'edit_mode' => PageBehaviorManager::MODE_MODAL,
        'view_mode' => PageBehaviorManager::MODE_ROUTE,
        'default_modal_width' => '4xl',
        'slide_over_position' => 'right',
        'after_create_redirect' => PageBehaviorManager::REDIRECT_INDEX,
        'after_edit_redirect' => PageBehaviorManager::REDIRECT_VIEW,
        'action_group_alignment' => PageBehaviorManager::ACTION_GROUP_ALIGNMENT_END,
        'table_initial_render_mode' => PageBehaviorManager::TABLE_RENDER_ON_FILTER,
    ]));

    expect(PageBehaviorManager::isSlideOver('create'))->toBeTrue()
        ->and(PageBehaviorManager::isModal('edit'))->toBeTrue()
        ->and(PageBehaviorManager::isRoute('view'))->toBeTrue()
        ->and(PageBehaviorManager::usesOverlay('create'))->toBeTrue()
        ->and(PageBehaviorManager::usesOverlay('view'))->toBeFalse()
        ->and(PageBehaviorManager::getDefaultWidth())->toBe(Width::FourExtraLarge)
        ->and(PageBehaviorManager::getAfterCreateRedirect())->toBe('index')
        ->and(PageBehaviorManager::getAfterEditRedirect())->toBe('view')
        ->and(PageBehaviorManager::shouldRenderTableOnlyOnFilter())->toBeTrue()
        ->and(PageBehaviorManager::hasNonEmptyFilterState(['__applied' => true]))->toBeFalse()
        ->and(PageBehaviorManager::hasNonEmptyFilterState(['status' => 'active']))->toBeTrue()
        ->and(PageBehaviorManager::hasNonEmptyFilterState(['exact_search' => ['search_field' => 'id', 'search_term' => '']]))->toBeFalse()
        ->and(PageBehaviorManager::hasNonEmptyFilterState(['exact_search' => ['search_field' => 'id', 'search_term' => '42']]))->toBeTrue();

    PageBehaviorManager::clearCache();
});

it('redacts sql literals in slow request logger', function () {
    $sql = "select * from users where email = 'john@example.com' and id = 123 and balance > 45.67";

    expect(LogSlowRequests::redactSqlLiterals($sql))
        ->toBe("select * from users where email = '?' and id = ? and balance > ?");
});

it('keeps local runtime controls inactive outside local environment', function () {
    expect(LocalHorizonControl::isAvailable())->toBeFalse()
        ->and(LocalHorizonControl::isRunning())->toBeTrue()
        ->and(LocalScheduleControl::isAvailable())->toBeFalse()
        ->and(LocalScheduleControl::isEnabled())->toBeTrue();
});

it('instantiates reusable actions, filters and enhancements plugin', function () {
    $plugin = EnhancementsPlugin::make()
        ->globalSearchShortcuts()
        ->userNavigationLayout()
        ->pageBehaviorRedirects()
        ->collapsibleHeaderWidgets()
        ->userRoleBadge()
        ->sessionTimer();

    $filter = ExactSearchFilter::make()
        ->fields([
            'id' => ['label' => 'ID', 'type' => 'numeric'],
            'email' => 'E-mail',
        ]);

    $exportAction = ExportRecordJsonAction::make();
    $navigatorAction = RecordNavigatorAction::make()->columns(['id' => 'ID', 'name' => 'Nome']);

    expect($plugin->getId())->toBe('filament-saas-enhancements')
        ->and($filter->getName())->toBe('exact_search')
        ->and($exportAction->getName())->toBe('export_record_json')
        ->and($navigatorAction->getName())->toBe('record-navigator');
});

it('instantiates full width and cascade delete actions and edit profile page', function () {
    $fullWidth = FullWidthAction::make();
    $cascadeDelete = CascadeDeleteAction::make()->relationships([
        'items' => ['label' => 'Itens'],
    ]);

    expect($fullWidth->getName())->toBe('full_width')
        ->and($cascadeDelete->getName())->toBe('cascadeDelete')
        ->and(class_exists(EditProfile::class))->toBeTrue()
        ->and(class_exists(SafeBladeCompiler::class))->toBeTrue();
});

it('formats and anonymizes brazilian masks and cpf/cnpj helpers', function () {
    expect(mask('60123456', '#####-###'))->toBe('60123-456')
        ->and(mask_cpf_cnpj('12345678901'))->toBe('123.456.789-01')
        ->and(mask_cpf_cnpj('12345678000199'))->toBe('12.345.678/0001-99')
        ->and(anonymize_cpf_cnpj('12345678901'))->toBe('***.456.789-**')
        ->and(anonymize_cpf_cnpj('12345678000199'))->toBe('**.345.678/0001-**')
        ->and(anonymize_cpf_cnpj(null))->toBe('—')
        ->and(label_cpf_cnpj('12345678901'))->toBe('CPF')
        ->and(label_cpf_cnpj('12345678000199'))->toBe('CNPJ')
        ->and(label_cpf_cnpj('123', 'Doc'))->toBe('Doc');
});

it('normalizes polymorphic morph types and resolves candidates', function () {
    $model = new class extends Model {};

    Relation::morphMap([
        'sample_alias' => $model::class,
    ], merge: true);

    expect(MorphTypeNormalizer::normalize($model::class))->toBe('sample_alias')
        ->and(MorphTypeNormalizer::candidates($model))->toContain('sample_alias', $model::class)
        ->and(MorphTypeNormalizer::matches('sample_alias', $model))->toBeTrue()
        ->and(MorphTypeNormalizer::matches('other_alias', $model))->toBeFalse();
});

it('detects creator attributes via CreatorResolver', function () {
    $modelWithCreator = new class extends Model
    {
        protected $fillable = ['created_by_user_id'];
    };

    $modelWithoutCreator = new class extends Model
    {
        protected $table = 'non_existent_table_for_test';
    };

    expect(CreatorResolver::hasCreator($modelWithCreator))->toBeTrue()
        ->and(CreatorResolver::hasCreator($modelWithoutCreator))->toBeFalse();

    CreatorResolver::clearCache();
});

it('parses dashboard widget date ranges via ParsesDashboardFilters trait', function () {
    $widget = new class
    {
        use ParsesDashboardFilters;

        public function parse(?string $range): array
        {
            $this->date_range = $range;

            return $this->parseDateRange();
        }
    };

    [$start, $end] = $widget->parse('01/05/2026 - 15/05/2026');

    expect($start?->format('Y-m-d'))->toBe('2026-05-01')
        ->and($end?->format('Y-m-d'))->toBe('2026-05-15')
        ->and($widget->parse(null))->toBe([null, null]);
});

it('subscribes login and logout events in AuthEventLogger', function () {
    $logger = new AuthEventLogger;
    $events = $logger->subscribe(app(Dispatcher::class));

    expect($events)->toHaveKeys([
        Login::class,
        Logout::class,
    ]);
});

it('builds primary color picker palette and resolves named and hex colors', function () {
    $palette = PrimaryColorPicker::palette();

    expect($palette)->toHaveKey('indigo')
        ->and($palette)->toHaveKey('amber')
        ->and($palette)->not->toHaveKey('gray')
        ->and($palette)->not->toHaveKey('zinc')
        ->and($palette)->not->toHaveKey('neutral')
        ->and($palette)->not->toHaveKey('stone');

    $field = PrimaryColorPicker::make('color')->exclude(['slate']);
    expect($field->getColors())->not->toHaveKey('slate')
        ->and($field->getColors())->toHaveKey('gray');

    $custom = PrimaryColorPicker::make('color')->colors(['brand' => '#123456']);
    expect($custom->getColors())->toBe(['brand' => '#123456'])
        ->and(PrimaryColorPicker::swatchColor('#123456'))->toBe('#123456');

    expect(PrimaryColorPicker::resolveColor('amber'))->toBe(Color::Amber)
        ->and(PrimaryColorPicker::resolveColor('#3b82f6'))->toBe(Color::hex('#3b82f6'))
        ->and(PrimaryColorPicker::resolveColor(null, Color::Emerald))->toBe(Color::Emerald)
        ->and(PrimaryColorPicker::resolveColor('not-a-color', Color::Rose))->toBe(Color::Rose);
});
