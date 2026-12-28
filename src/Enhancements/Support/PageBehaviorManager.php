<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use A2Insights\FilamentSaas\Enhancements\Settings\PageBehaviorSettings;
use A2Insights\FilamentSaas\User\UserPreferences;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Pages\Page;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\SlideOverPosition;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\Tables\View\TablesIconAlias;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use ReflectionClass;
use ReflectionProperty;
use Throwable;

class PageBehaviorManager
{
    public const string MODE_ROUTE = 'route';

    public const string MODE_MODAL = 'modal';

    public const string MODE_SLIDE_OVER = 'slide_over';

    /** @var list<string> */
    public const array MODES = [
        self::MODE_ROUTE,
        self::MODE_MODAL,
        self::MODE_SLIDE_OVER,
    ];

    /** @var list<string> */
    public const array TYPES = [
        'create',
        'edit',
        'view',
    ];

    public const string REDIRECT_VIEW = 'view';

    public const string REDIRECT_EDIT = 'edit';

    public const string REDIRECT_INDEX = 'index';

    /** @var list<string> */
    public const array REDIRECTS = [
        self::REDIRECT_VIEW,
        self::REDIRECT_EDIT,
        self::REDIRECT_INDEX,
    ];

    public const string ACTION_GROUP_ALIGNMENT_START = 'start';

    public const string ACTION_GROUP_ALIGNMENT_CENTER = 'center';

    public const string ACTION_GROUP_ALIGNMENT_END = 'end';

    /** @var list<string> */
    public const array ACTION_GROUP_ALIGNMENTS = [
        self::ACTION_GROUP_ALIGNMENT_START,
        self::ACTION_GROUP_ALIGNMENT_CENTER,
        self::ACTION_GROUP_ALIGNMENT_END,
    ];

    public const string TABLE_RENDER_IMMEDIATE = 'immediate';

    public const string TABLE_RENDER_ON_FILTER = 'on_filter';

    /** @var list<string> */
    public const array TABLE_RENDER_MODES = [
        self::TABLE_RENDER_IMMEDIATE,
        self::TABLE_RENDER_ON_FILTER,
    ];

    protected static ?PageBehaviorSettings $settings = null;

    /**
     * Clusters whose tables should always load immediately and never defer rendering.
     *
     * @var array<int, class-string>
     */
    protected static array $alwaysImmediateClusters = [];

    /**
     * Resources whose tables should always load immediately and never defer rendering.
     *
     * @var array<int, class-string>
     */
    protected static array $alwaysImmediateResources = [];

    /**
     * Clusters whose tables should always use the built-in popover/dropdown filter layout.
     *
     * @var array<int, class-string>
     */
    protected static array $popoverFilterClusters = [];

    /**
     * Resources whose tables should always use the built-in popover/dropdown filter layout.
     *
     * @var array<int, class-string>
     */
    protected static array $popoverFilterResources = [];

    /**
     * Resources whose actions (create, edit, view) should ALWAYS open as full pages (route)
     * and never as modal or slide-over, regardless of global settings.
     *
     * @var array<int, class-string>
     */
    protected static array $alwaysRouteResources = [];

    protected static bool $isResettingTableFilters = false;

    public static function isAlwaysRouteResource(?string $resourceClass): bool
    {
        if ($resourceClass === null || $resourceClass === '') {
            return false;
        }

        return in_array($resourceClass, static::$alwaysRouteResources, true);
    }

    /**
     * @param  class-string  $resourceClass
     */
    public static function registerAlwaysRouteResource(string $resourceClass): void
    {
        if (! in_array($resourceClass, static::$alwaysRouteResources, true)) {
            static::$alwaysRouteResources[] = $resourceClass;
        }
    }

    /**
     * @param  class-string  $clusterClass
     */
    public static function registerAlwaysImmediateCluster(string $clusterClass): void
    {
        if (! in_array($clusterClass, static::$alwaysImmediateClusters, true)) {
            static::$alwaysImmediateClusters[] = $clusterClass;
        }
    }

    /**
     * @param  class-string  $resourceClass
     */
    public static function registerAlwaysImmediateResource(string $resourceClass): void
    {
        if (! in_array($resourceClass, static::$alwaysImmediateResources, true)) {
            static::$alwaysImmediateResources[] = $resourceClass;
        }
    }

    /**
     * @param  class-string  $clusterClass
     */
    public static function registerPopoverFilterCluster(string $clusterClass): void
    {
        if (! in_array($clusterClass, static::$popoverFilterClusters, true)) {
            static::$popoverFilterClusters[] = $clusterClass;
        }
    }

    /**
     * @param  class-string  $resourceClass
     */
    public static function registerPopoverFilterResource(string $resourceClass): void
    {
        if (! in_array($resourceClass, static::$popoverFilterResources, true)) {
            static::$popoverFilterResources[] = $resourceClass;
        }
    }

    public static function getSettings(): PageBehaviorSettings
    {
        if (static::$settings instanceof PageBehaviorSettings) {
            return static::$settings;
        }

        try {
            static::$settings = resolve(PageBehaviorSettings::class);
        } catch (Throwable) {
            static::$settings = static::makeDefaultSettings();
        }

        return static::$settings;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function makeDefaultSettings(array $overrides = []): PageBehaviorSettings
    {
        $reflection = new ReflectionClass(PageBehaviorSettings::class);
        /** @var PageBehaviorSettings $settings */
        $settings = $reflection->newInstanceWithoutConstructor();

        $defaults = [
            'create_mode' => self::MODE_ROUTE,
            'edit_mode' => self::MODE_ROUTE,
            'view_mode' => self::MODE_ROUTE,
            'default_modal_width' => '5xl',
            'slide_over_position' => 'right',
            'after_create_redirect' => self::REDIRECT_VIEW,
            'after_edit_redirect' => self::REDIRECT_VIEW,
            'action_group_alignment' => self::ACTION_GROUP_ALIGNMENT_CENTER,
            'table_initial_render_mode' => self::TABLE_RENDER_IMMEDIATE,
        ];

        foreach (array_merge($defaults, $overrides) as $property => $value) {
            if ($reflection->hasProperty($property)) {
                $reflection->getProperty($property)->setValue($settings, $value);
            }
        }

        return $settings;
    }

    public static function setSettings(?PageBehaviorSettings $settings): void
    {
        static::$settings = $settings;
    }

    public static function clearCache(): void
    {
        static::$settings = null;
    }

    public static function getMode(string $type): string
    {
        $mode = match ($type) {
            'create' => static::getSettings()->create_mode,
            'edit' => static::getSettings()->edit_mode,
            'view' => static::getSettings()->view_mode,
            default => self::MODE_ROUTE,
        };

        return in_array($mode, self::MODES, true) ? $mode : self::MODE_ROUTE;
    }

    public static function getAfterCreateRedirect(): string
    {
        return static::normalizeRedirect(static::getSettings()->after_create_redirect);
    }

    public static function getAfterEditRedirect(): string
    {
        return static::normalizeRedirect(static::getSettings()->after_edit_redirect);
    }

    public static function getAfterSaveRedirect(string $type): string
    {
        return match ($type) {
            'create' => static::getAfterCreateRedirect(),
            'edit' => static::getAfterEditRedirect(),
            default => self::REDIRECT_VIEW,
        };
    }

    public static function getActionGroupAlignment(): string
    {
        $alignment = static::getSettings()->action_group_alignment;

        return in_array($alignment, self::ACTION_GROUP_ALIGNMENTS, true)
            ? $alignment
            : self::ACTION_GROUP_ALIGNMENT_CENTER;
    }

    public static function getTableInitialRenderMode(): string
    {
        try {
            $mode = static::getSettings()->table_initial_render_mode;
        } catch (Throwable) {
            return self::TABLE_RENDER_IMMEDIATE;
        }

        return in_array($mode, self::TABLE_RENDER_MODES, true)
            ? $mode
            : self::TABLE_RENDER_IMMEDIATE;
    }

    public static function shouldRenderTableOnlyOnFilter(): bool
    {
        return static::getTableInitialRenderMode() === self::TABLE_RENDER_ON_FILTER;
    }

    /**
     * @return class-string<resource>|null
     */
    public static function resolveResourceFromTable(Table $table): ?string
    {
        $livewire = $table->getLivewire();

        if (method_exists($livewire, 'getResource')) {
            $resource = $livewire->getResource();

            if (is_string($resource) && is_subclass_of($resource, Resource::class)) {
                return $resource;
            }
        }

        return null;
    }

    /**
     * @return class-string|null
     */
    public static function resolveClusterFromTable(Table $table): ?string
    {
        $resource = static::resolveResourceFromTable($table);
        if ($resource !== null) {
            $cluster = $resource::getCluster();
            if ($cluster !== null) {
                return $cluster;
            }
        }

        $livewire = $table->getLivewire();
        if ($livewire instanceof Page) {
            $cluster = $livewire::getCluster();
            if ($cluster !== null) {
                return $cluster;
            }
        }

        return null;
    }

    public static function isTableExcludedFromDeferredRender(Table $table): bool
    {
        $resource = static::resolveResourceFromTable($table);
        if ($resource !== null) {
            if (in_array($resource, static::$alwaysImmediateResources, true)) {
                return true;
            }

            if (property_exists($resource, 'alwaysRenderTableImmediately') && (bool) $resource::$alwaysRenderTableImmediately) {
                return true;
            }

            if (method_exists($resource, 'shouldRenderTableImmediately') && (bool) $resource::shouldRenderTableImmediately()) {
                return true;
            }
        }

        $cluster = static::resolveClusterFromTable($table);
        if ($cluster !== null && in_array($cluster, static::$alwaysImmediateClusters, true)) {
            return true;
        }

        $livewire = $table->getLivewire();
        if (property_exists($livewire, 'alwaysRenderTableImmediately') && (bool) $livewire->alwaysRenderTableImmediately) {
            return true;
        }

        return method_exists($livewire, 'shouldRenderTableImmediately') && (bool) $livewire->shouldRenderTableImmediately();
    }

    public static function resolveTableFilterPreferenceModuleKey(Table $table): string
    {
        $resource = static::resolveResourceFromTable($table);
        if ($resource !== null) {
            return $resource::getSlug();
        }

        $cluster = static::resolveClusterFromTable($table);
        if ($cluster !== null) {
            if (method_exists($cluster, 'getSlug')) {
                $slug = $cluster::getSlug();

                return is_string($slug) ? $slug : class_basename($cluster);
            }

            return class_basename($cluster);
        }

        return class_basename($table->getLivewire());
    }

    public static function shouldForceDropdownFiltersLayout(Table $table): bool
    {
        $resource = static::resolveResourceFromTable($table);
        if ($resource !== null) {
            if (in_array($resource, static::$popoverFilterResources, true)) {
                return true;
            }

            if (property_exists($resource, 'forceDropdownFiltersLayout') && (bool) $resource::$forceDropdownFiltersLayout) {
                return true;
            }

            if (method_exists($resource, 'shouldUseDropdownFiltersLayout') && (bool) $resource::shouldUseDropdownFiltersLayout()) {
                return true;
            }
        }

        $cluster = static::resolveClusterFromTable($table);
        if ($cluster !== null && in_array($cluster, static::$popoverFilterClusters, true)) {
            return true;
        }

        $livewire = $table->getLivewire();
        if (property_exists($livewire, 'forceDropdownFiltersLayout') && (bool) $livewire->forceDropdownFiltersLayout) {
            return true;
        }

        return method_exists($livewire, 'shouldUseDropdownFiltersLayout') && (bool) $livewire->shouldUseDropdownFiltersLayout();
    }

    public static function appliesDeferredFilterRenderToTable(Table $table): bool
    {
        if (! static::shouldRenderTableOnlyOnFilter()) {
            return false;
        }

        $livewire = $table->getLivewire();
        if (! $livewire instanceof ListRecords) {
            return false;
        }

        if (static::isTableExcludedFromDeferredRender($table)) {
            return false;
        }

        return $table->isFilterable();
    }

    public static function isTableAwaitingFilter(Table $table): bool
    {
        if (! static::appliesDeferredFilterRenderToTable($table)) {
            return false;
        }

        /** @var ListRecords $livewire */
        $livewire = $table->getLivewire();

        if (filled($livewire->getTableSearch())) {
            return false;
        }

        if (static::hasNonEmptyFilterState($livewire->getTableColumnSearches())) {
            return false;
        }

        if (static::isInitialUnfilteredTableMount($livewire)) {
            return true;
        }

        if (filter_var(request()->input('filters.__applied') ?? request()->input('tableFilters.__applied'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        if (
            (is_array($livewire->tableFilters) && (bool) ($livewire->tableFilters['__applied'] ?? false))
            || (is_array($livewire->tableDeferredFilters) && (bool) ($livewire->tableDeferredFilters['__applied'] ?? false))
        ) {
            return false;
        }

        if ($table->isFiltered()) {
            return false;
        }

        return ! static::hasNonEmptyFilterState($livewire->tableFilters);
    }

    protected static function isInitialUnfilteredTableMount(object $livewire): bool
    {
        try {
            $reflection = new ReflectionProperty($livewire, 'shouldMountInteractsWithTable');
            $isInitialMount = (bool) $reflection->getValue($livewire);
        } catch (Throwable) {
            $isInitialMount = false;
        }

        if (! $isInitialMount) {
            return false;
        }

        $request = request();

        return ! (
            $request->filled('filters')
            || $request->filled('tableFilters')
            || $request->filled('search')
            || $request->filled('tableSearch')
            || $request->filled('tableColumnSearches')
        );
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    public static function hasNonEmptyFilterState(?array $state): bool
    {
        if ($state === null || $state === []) {
            return false;
        }

        foreach ($state as $key => $value) {
            if ($key === '__applied') {
                continue;
            }

            if (is_array($value)) {
                if (array_key_exists('search_field', $value) && array_key_exists('search_term', $value)) {
                    $hasTerm = filled($value['search_term']);
                    $hasType = (bool) ($value['tipo'] ?? false);

                    if ($hasTerm || $hasType) {
                        return true;
                    }

                    continue;
                }

                /** @var array<string, mixed> $nested */
                $nested = $value;
                if (static::hasNonEmptyFilterState($nested)) {
                    return true;
                }

                continue;
            }

            if (in_array($value, [null, '', false], true)) {
                continue;
            }

            if (is_string($value) && trim($value) === '') {
                continue;
            }

            return true;
        }

        return false;
    }

    protected static function normalizeRedirect(?string $redirect): string
    {
        return in_array($redirect, self::REDIRECTS, true)
            ? $redirect
            : self::REDIRECT_VIEW;
    }

    /**
     * @param  class-string<resource>|null  $resourceClass
     */
    public static function getAfterSaveRedirectUrl(string $type, Model $record, ?string $resourceClass = null): ?string
    {
        if (! in_array($type, ['create', 'edit'], true)) {
            return null;
        }

        if ($resourceClass === null || ! is_subclass_of($resourceClass, Resource::class)) {
            return null;
        }

        $target = static::getAfterSaveRedirect($type);

        if ($target === self::REDIRECT_EDIT && ! $resourceClass::canEdit($record)) {
            $target = self::REDIRECT_VIEW;
        }

        if ($target === self::REDIRECT_VIEW && ! $resourceClass::canView($record)) {
            $target = self::REDIRECT_INDEX;
        }

        if (! static::resourceHasPage($resourceClass, $target)) {
            $target = static::resourceHasPage($resourceClass, self::REDIRECT_VIEW)
                ? self::REDIRECT_VIEW
                : self::REDIRECT_INDEX;
        }

        if (! static::resourceHasPage($resourceClass, $target)) {
            return null;
        }

        return $resourceClass::getUrl(
            $target,
            $target === self::REDIRECT_INDEX ? [] : ['record' => $record],
        );
    }

    public static function applyAfterSaveRedirectToAction(Action $action, string $type): void
    {
        if (! in_array($type, ['create', 'edit'], true)) {
            return;
        }

        $action->successRedirectUrl(function (Action $action, ?Model $record = null) use ($type): ?string {
            $record ??= $action->getRecord();

            if (! $record instanceof Model) {
                return null;
            }

            $resourceClass = static::resolveResourceFromAction($action);
            $redirectUrl = static::getAfterSaveRedirectUrl($type, $record, $resourceClass);

            if ($redirectUrl === null || $redirectUrl === '') {
                return null;
            }

            $livewire = $action->getLivewire();

            if ($livewire instanceof ViewRecord && $type === 'edit') {
                $viewUrl = ($resourceClass !== null && static::resourceHasPage($resourceClass, self::REDIRECT_VIEW))
                    ? $resourceClass::getUrl(self::REDIRECT_VIEW, ['record' => $record])
                    : null;

                if ($redirectUrl === $viewUrl) {
                    if ($livewire->record instanceof Model) {
                        $livewire->record->refresh();
                    }

                    $livewire->dispatch('$refresh');

                    return null;
                }
            }

            if ($livewire instanceof ListRecords && $type === 'edit') {
                $indexUrl = ($resourceClass !== null && static::resourceHasPage($resourceClass, self::REDIRECT_INDEX))
                    ? $resourceClass::getUrl(self::REDIRECT_INDEX)
                    : null;

                if ($redirectUrl === $indexUrl) {
                    return null;
                }
            }

            $currentUrl = (string) (request()->header('Referer') ?? request()->url());
            $currentBase = (string) strtok($currentUrl, '?#');
            $redirectBase = (string) strtok($redirectUrl, '?#');

            if (rtrim($currentBase, '/') === rtrim($redirectBase, '/')) {
                if ($livewire !== null && property_exists($livewire, 'record') && $livewire->record instanceof Model) {
                    $livewire->record->refresh();
                }

                if ($livewire !== null && method_exists($livewire, 'dispatch')) {
                    $livewire->dispatch('$refresh');
                }

                return null;
            }

            return $redirectUrl;
        });
    }

    public static function isSlideOver(string $type): bool
    {
        return static::getMode($type) === self::MODE_SLIDE_OVER;
    }

    public static function isModal(string $type): bool
    {
        return static::getMode($type) === self::MODE_MODAL;
    }

    public static function isRoute(string $type): bool
    {
        return static::getMode($type) === self::MODE_ROUTE;
    }

    /**
     * @param  class-string<resource>|null  $resourceClass
     */
    public static function usesOverlay(string $type, ?string $resourceClass = null): bool
    {
        if (static::isAlwaysRouteResource($resourceClass)) {
            return false;
        }

        return in_array(static::getMode($type), [self::MODE_MODAL, self::MODE_SLIDE_OVER], true);
    }

    public static function resolveWidth(?string $widthString): ?Width
    {
        if (blank($widthString)) {
            return null;
        }

        return match ($widthString) {
            'xs' => Width::ExtraSmall,
            'sm' => Width::Small,
            'md' => Width::Medium,
            'lg' => Width::Large,
            'xl' => Width::ExtraLarge,
            '2xl' => Width::TwoExtraLarge,
            '3xl' => Width::ThreeExtraLarge,
            '4xl' => Width::FourExtraLarge,
            '5xl' => Width::FiveExtraLarge,
            '6xl' => Width::SixExtraLarge,
            '7xl' => Width::SevenExtraLarge,
            'full' => Width::Full,
            'screen' => Width::Screen,
            default => null,
        };
    }

    public static function getDefaultWidth(): Width
    {
        return static::resolveWidth(static::getSettings()->default_modal_width) ?? Width::FiveExtraLarge;
    }

    public static function applyBehavior(Action $action, string $type, ?string $resourceClass = null): Action
    {
        if (! in_array($type, self::TYPES, true)) {
            return $action;
        }

        static::applyAfterSaveRedirectToAction($action, $type);

        $resolvedResource = $resourceClass ?? static::resolveResourceFromAction($action);
        if (static::isAlwaysRouteResource($resolvedResource)) {
            return static::applyRouteBehavior($action, $type, $resolvedResource);
        }

        $mode = static::getMode($type);

        if ($mode === self::MODE_ROUTE) {
            return static::applyRouteBehavior($action, $type, $resourceClass);
        }

        return static::applyOverlayBehavior($action, $type, $mode, $resourceClass);
    }

    public static function applyDefaultActionBehavior(Action $action, string $type): void
    {
        if (! in_array($type, self::TYPES, true)) {
            return;
        }

        static::applyAfterSaveRedirectToAction($action, $type);

        $resourceClass = static::resolveResourceFromAction($action);
        if (static::isAlwaysRouteResource($resourceClass) || ! static::usesOverlay($type, $resourceClass)) {
            $action->slideOver(false);

            return;
        }

        static::applyOverlayBehavior($action, $type, static::getMode($type), $resourceClass);
    }

    protected static function applyOverlayBehavior(Action $action, string $type, string $mode, ?string $resourceClass = null): Action
    {
        $action->modal(true);
        $action->modalWidth(static::getDefaultWidth());
        $action->url(null);
        $action->overlayParentActions();

        if ($mode === self::MODE_SLIDE_OVER) {
            $action->slideOver(true);
            $action->slideOverPosition(
                static::getSettings()->slide_over_position === 'left'
                    ? SlideOverPosition::Start
                    : SlideOverPosition::End,
            );
        } else {
            $action->slideOver(false);
        }

        $validatedResource = (is_string($resourceClass) && is_subclass_of($resourceClass, Resource::class))
            ? $resourceClass
            : null;
        static::attachSchemaIfNeeded($action, $type, $validatedResource);

        return $action;
    }

    protected static function applyRouteBehavior(Action $action, string $type, ?string $resourceClass = null): Action
    {
        $action->slideOver(false);

        if ($resourceClass === null || $resourceClass === '') {
            $resourceClass = static::resolveResourceFromAction($action);
        }

        if ($resourceClass === null || ! is_subclass_of($resourceClass, Resource::class) || ! static::resourceHasPage($resourceClass, $type)) {
            return $action;
        }

        $action->modal(false);

        if ($type === 'create') {
            $action->url(fn (): string => $resourceClass::getUrl('create'));

            return $action;
        }

        $action->url(function (Action $action, ?Model $record = null) use ($resourceClass, $type): ?string {
            $target = $record ?? $action->getRecord();

            return $target instanceof Model
                ? $resourceClass::getUrl($type, ['record' => $target])
                : null;
        });

        return $action;
    }

    /**
     * @param  class-string<resource>  $resourceClass
     */
    public static function resourceHasPage(string $resourceClass, string $type): bool
    {
        if (! is_subclass_of($resourceClass, Resource::class)) {
            return false;
        }

        try {
            return $resourceClass::hasPage($type);
        } catch (Throwable) {
            return false;
        }
    }

    public static function configureTable(Table $table): void
    {
        $table->modifyUngroupedRecordActionsUsing(function (Action $action): void {
            static::normalizeRecordAction($action);
        });

        if (static::usesOverlay('view')) {
            $table->recordUrl(null);
        }

        $table->extraAttributes(function (Table $table): array {
            if (! $table->isFilterable()) {
                return [];
            }

            $moduleKey = static::resolveTableFilterPreferenceModuleKey($table);
            $isOpen = UserPreferences::isTableFiltersOpenForCurrentUser($moduleKey);

            return [
                'x-table-filter-preference' => $moduleKey,
                'data-filter-module' => $moduleKey,
                'data-filter-open' => $isOpen ? 'true' : 'false',
            ];
        }, merge: true);

        $table->filtersApplyAction(function (Action $action, Table $table): Action {
            if (static::shouldForceDropdownFiltersLayout($table) || ! $table->isFilterable()) {
                $table->filtersLayout(FiltersLayout::Dropdown);
            } elseif (static::appliesDeferredFilterRenderToTable($table)) {
                $table->filtersLayout(FiltersLayout::AboveContentCollapsible);
            }

            return $action;
        });

        $table->modifyQueryUsing(function (Builder $query, bool $isResolvingRecord, Table $table): void {
            if (static::shouldForceDropdownFiltersLayout($table) || ! $table->isFilterable()) {
                $table->filtersLayout(FiltersLayout::Dropdown);
            } elseif (static::appliesDeferredFilterRenderToTable($table)) {
                $table->filtersLayout(FiltersLayout::AboveContentCollapsible);
            }

            if (! $isResolvingRecord && static::isTableAwaitingFilter($table)) {
                $query->getQuery()->whereRaw('1 = 0');
            }
        });

        $table->emptyStateHeading(function (Table $table): string {
            if (static::isTableAwaitingFilter($table)) {
                return 'Utilize os filtros para consultar os registros';
            }

            $heading = __('filament-tables::table.empty.heading', [
                'model' => $table->getPluralModelLabel(),
            ]);

            return is_string($heading) ? $heading : '';
        });

        $table->emptyStateDescription(function (Table $table): ?string {
            if (static::isTableAwaitingFilter($table)) {
                return 'Preencha um ou mais filtros acima ou utilize a barra de busca e clique em Filtrar para carregar os resultados.';
            }

            if (! $table->hasAction('create')) {
                return null;
            }

            $description = __('filament-tables::table.empty.description', [
                'model' => $table->getModelLabel(),
            ]);

            return is_string($description) ? $description : null;
        });

        $table->emptyStateIcon(function (Table $table): string | BackedEnum {
            if (static::isTableAwaitingFilter($table)) {
                return Heroicon::OutlinedFunnel;
            }

            $resolved = FilamentIcon::resolve(TablesIconAlias::EMPTY_STATE);

            return is_string($resolved) && $resolved !== ''
                ? $resolved
                : Heroicon::OutlinedXMark;
        });
    }

    public static function normalizeRecordAction(Action $action): void
    {
        $type = static::resolveActionType($action);

        if ($type === null) {
            return;
        }

        static::applyDefaultActionBehavior($action, $type);
    }

    public static function resolveActionType(Action $action): ?string
    {
        if ($action instanceof CreateAction) {
            return 'create';
        }

        if ($action instanceof EditAction) {
            return 'edit';
        }

        if ($action instanceof ViewAction) {
            return 'view';
        }

        return null;
    }

    /**
     * @return class-string<resource>|null
     */
    protected static function resolveResourceFromAction(Action $action): ?string
    {
        $livewire = $action->getLivewire();

        if ($livewire !== null && method_exists($livewire, 'getResource')) {
            $resource = $livewire->getResource();

            if (is_string($resource) && is_subclass_of($resource, Resource::class)) {
                return $resource;
            }
        }

        return null;
    }

    public static function registerGlobalActionHooks(): void
    {
        Action::macro(
            'pageBehavior',
            /** @phpstan-ignore-next-line Macro closures are bound to the action instance. */
            fn (string $type, ?string $resourceClass = null): Action => PageBehaviorManager::applyBehavior($this, $type, $resourceClass)
        );

        CreateAction::configureUsing(function (CreateAction $action): void {
            static::applyDefaultActionBehavior($action, 'create');
        });

        EditAction::configureUsing(function (EditAction $action): void {
            static::applyDefaultActionBehavior($action, 'edit');
        });

        ViewAction::configureUsing(function (ViewAction $action): void {
            static::applyDefaultActionBehavior($action, 'view');
        });

        ActionGroup::configureUsing(function (ActionGroup $group): void {
            static::applyActionGroupAlignment($group);
        });

        Livewire::listen('render', function (object $component): void {
            if (! $component instanceof ListRecords) {
                return;
            }

            try {
                $table = $component->getTable();

                if (static::shouldForceDropdownFiltersLayout($table) || ! $table->isFilterable()) {
                    $table->filtersLayout(FiltersLayout::Dropdown);
                } elseif (static::appliesDeferredFilterRenderToTable($table)) {
                    $table->filtersLayout(FiltersLayout::AboveContentCollapsible);
                }
            } catch (Throwable) {
            }
        });

        Livewire::listen('call', function (object $component, string $method): ?Closure {
            if (! $component instanceof ListRecords) {
                return null;
            }

            if ($method === 'applyTableFilters') {
                if (static::$isResettingTableFilters) {
                    return null;
                }

                if (! is_array($component->tableDeferredFilters)) {
                    $component->tableDeferredFilters = [];
                }
                $component->tableDeferredFilters['__applied'] = true;

                return function () use ($component): void {
                    if (static::$isResettingTableFilters) {
                        return;
                    }

                    if (! is_array($component->tableFilters)) {
                        $component->tableFilters = [];
                    }
                    $component->tableFilters['__applied'] = true;
                };
            }

            if (in_array($method, ['resetTableFiltersForm', 'removeTableFilters'], true)) {
                static::$isResettingTableFilters = true;

                return function () use ($component): void {
                    static::$isResettingTableFilters = false;

                    if (is_array($component->tableFilters)) {
                        unset($component->tableFilters['__applied']);
                    }
                    if (is_array($component->tableDeferredFilters)) {
                        unset($component->tableDeferredFilters['__applied']);
                    }
                };
            }

            return null;
        });
    }

    public static function applyActionGroupAlignment(ActionGroup $group): void
    {
        if ($group->getDefaultTriggerView() === null) {
            return;
        }

        $alignment = static::getActionGroupAlignment();

        $justifyContent = match ($alignment) {
            self::ACTION_GROUP_ALIGNMENT_START => 'flex-start',
            self::ACTION_GROUP_ALIGNMENT_END => 'flex-end',
            default => 'center',
        };

        $alignmentClass = match ($alignment) {
            self::ACTION_GROUP_ALIGNMENT_START => 'justify-start',
            self::ACTION_GROUP_ALIGNMENT_END => 'justify-end',
            default => 'justify-center',
        };

        $isButtonGroup = $group->isButtonGroup();

        foreach ($group->getActions() as $action) {
            if (! $action instanceof Action) {
                continue;
            }

            if ($isButtonGroup) {
                $action->button();
            } else {
                $action->grouped();
                $action->outlined(false);
            }

            $extraAttributes = $action->getExtraAttributes();

            $style = trim(is_scalar($extraAttributes['style'] ?? null) ? (string) $extraAttributes['style'] : '');
            if (! $isButtonGroup) {
                $style = trim((string) preg_replace('/background-color:\s*[^;]+;?/', '', $style));
            }
            $style = trim((string) preg_replace('/justify-content:\s*[^;]+;?/', '', $style));

            $extraAttributes['style'] = ($style !== '' ? rtrim($style, ';') . '; ' : '')
                . "justify-content: {$justifyContent};";

            $existingClass = is_scalar($extraAttributes['class'] ?? null) ? (string) $extraAttributes['class'] : '';
            $cleanedClass = trim((string) preg_replace('/\bjustify-(start|center|end)\b/', '', $existingClass));
            $extraAttributes['class'] = trim($cleanedClass . ' ' . $alignmentClass);

            $action->extraAttributes($extraAttributes);
        }
    }

    /**
     * @param  class-string<resource>|null  $resourceClass
     */
    protected static function attachSchemaIfNeeded(Action $action, string $type, ?string $resourceClass = null): void
    {
        $resourceClass ??= static::resolveResourceFromAction($action);

        if ($resourceClass === null) {
            return;
        }

        if ($type === 'create' || $type === 'edit') {
            $action->schema(fn (Schema $schema): Schema => $resourceClass::form($schema));

            return;
        }

        if ($type === 'view') {
            if (static::resourceHasInfolist($resourceClass)) {
                $action->schema(fn (Schema $schema): Schema => $resourceClass::infolist($schema));

                return;
            }

            $action->schema(fn (Schema $schema): Schema => $resourceClass::form($schema)->disabled());
        }
    }

    /**
     * @param  class-string<resource>  $resourceClass
     */
    protected static function resourceHasInfolist(string $resourceClass): bool
    {
        try {
            return count($resourceClass::infolist(Schema::make())->getComponents()) > 0;
        } catch (Throwable) {
            return false;
        }
    }
}
