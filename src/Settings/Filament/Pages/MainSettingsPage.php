<?php

namespace A2Insights\FilamentSaas\Settings\Filament\Pages;

use A2Insights\FilamentSaas\Enhancements\Filament\Concerns\HasHeaderSaveAction;
use A2Insights\FilamentSaas\FilamentSaas;
use A2Insights\FilamentSaas\Settings\Actions\GenerateSitemap;
use A2Insights\FilamentSaas\Settings\Actions\UpdateRobots;
use A2Insights\FilamentSaas\Settings\Settings;
use A2Insights\FilamentSaas\Settings\SitemapSettings;
use A2Insights\FilamentSaas\Settings\TermsSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\Intl\Locales;
use Symfony\Component\Intl\Timezones;

class MainSettingsPage extends SettingsPage
{
    use HasHeaderSaveAction;
    use HasPageShield;

    protected static string $settings = Settings::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog';

    protected static ?string $slug = 'settings/main';

    public static function getNavigationGroup(): ?string
    {
        return __('filament-saas::default.settings.title');
    }

    public function getTitle(): string
    {
        return __('filament-saas::default.settings.title');
    }

    public function getHeading(): string
    {
        return __('filament-saas::default.settings.heading');
    }

    public function getSubheading(): ?string
    {
        return __('filament-saas::default.settings.subheading') ?? null;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-saas::default.settings.title');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        parent::mutateFormDataBeforeFill($data);

        $termsSettings = $this->terms();
        $data['terms-service'] = $termsSettings->service;
        $data['terms-privacy_policy'] = $termsSettings->privacy_policy;

        $sitemapSettings = $this->sitemap();
        $data['sitemap-pages'] = $sitemapSettings->pages;

        $data['robots_allowed_domains'] = config('filament-saas.robots_allowed_domains');

        if (blank($data['robots'] ?? null)) {
            $data['robots'] = Settings::defaultRobots();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $data = $this->form->getState();

        if ($data['terms']) {
            $termsSettings = $this->terms();
            $termsSettings->service = $data['terms-service'];
            $termsSettings->privacy_policy = $data['terms-privacy_policy'];

            $termsSettings->save();
        }

        if ($data['sitemap']) {
            $sitemapSettings = $this->sitemap();
            $sitemapSettings->pages = $data['sitemap-pages'];

            $sitemapSettings->save();
        }

        GenerateSitemap::run();
        // UpdateRobots::run($data['robots']);

        cache()->forget('filament-saas.features');
        cache()->forget('filament-saas.settings');
        cache()->forget('filament-saas.webhooks');
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->schema($this->getFormSchema())->disabled(! $this->canEdit())
            ->inlineLabel($this->hasInlineLabels())
            ->statePath('data');
    }

    protected function getFormSchema(): array
    {
        $locales = collect(Locales::getNames())->mapWithKeys(fn ($name, $code) => [$code => Str::title($name)])->toArray();
        $timezones = collect(Timezones::getNames())->mapWithKeys(fn ($name, $code) => [$code => Str::title($name)])->toArray();

        return [
            Tabs::make('settings')
                ->vertical()
                ->contained(false)
                ->persistTabInQueryString()
                ->columnSpanFull()
                ->tabs([
                    Tab::make(__('filament-saas::default.settings.seo.title'))
                        ->id('seo')
                        ->icon('heroicon-o-magnifying-glass')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.seo.title'))
                                ->description(__('filament-saas::default.settings.seo.subtitle'))
                                ->schema([
                                    TextInput::make('name')
                                        ->label(__('filament-saas::default.settings.seo.name.label')),
                                    TagsInput::make('keywords')
                                        ->label(__('filament-saas::default.settings.seo.keywords.label'))
                                        ->helperText(__('filament-saas::default.settings.seo.keywords.help_text'))
                                        ->suggestions([
                                            'tailwindcss',
                                            'alpinejs',
                                            'laravel',
                                            'livewire',
                                        ]),
                                    Textarea::make('description')
                                        ->label(__('filament-saas::default.settings.seo.description.label'))
                                        ->helperText(__('filament-saas::default.settings.seo.description.help_text'))
                                        ->rows(2),
                                ])
                                ->columns(1),
                        ]),
                    Tab::make(__('filament-saas::default.settings.sitemap.title'))
                        ->id('sitemap')
                        ->icon('heroicon-o-map')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.sitemap.title'))
                                ->description(__('filament-saas::default.settings.sitemap.subtitle'))
                                ->schema([
                                    Toggle::make('sitemap')
                                        ->label(__('filament-saas::default.settings.sitemap.active.label'))
                                        ->reactive()
                                        ->columnSpanFull(),
                                    Repeater::make('sitemap-pages')
                                        ->label(__('filament-saas::default.settings.sitemap.pages.title'))
                                        ->schema([
                                            Group::make()
                                                ->schema([
                                                    Select::make('path')
                                                        ->label(__('filament-saas::default.settings.sitemap.pages.page.label'))
                                                        ->searchable()
                                                        ->required()
                                                        ->options($this->guestPages())
                                                        ->columnSpan(1),
                                                ])
                                                ->columns(3),
                                        ])
                                        ->visible(fn ($state, callable $get) => $get('sitemap'))
                                        ->collapsed()
                                        ->columnSpanFull()
                                        ->defaultItems(2),
                                ])
                                ->columns(4),
                        ]),
                    Tab::make(__('filament-saas::default.settings.robots.title'))
                        ->id('robots')
                        ->icon('heroicon-o-cpu-chip')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.robots.title'))
                                ->description(__('filament-saas::default.settings.robots.subtitle'))
                                ->schema([
                                    CodeEditor::make('robots')
                                        ->required()
                                        ->default(fn (): string => Settings::defaultRobots())
                                        ->label(__('filament-saas::default.settings.robots.label')),
                                    TagsInput::make('robots_allowed_domains')
                                        ->label(__('filament-saas::default.settings.robots.allowed_domains.label'))
                                        ->helperText(__('filament-saas::default.settings.robots.allowed_domains.helper_text'))
                                        ->disabled(),
                                ])
                                ->columns(1),
                        ]),
                    Tab::make(__('filament-saas::default.settings.style.title'))
                        ->id('style')
                        ->icon('heroicon-o-paint-brush')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.style.title'))
                                ->description(__('filament-saas::default.settings.style.subtitle'))
                                ->schema([
                                    FileUpload::make('logo')
                                        ->label(__('filament-saas::default.settings.style.logo.label'))
                                        ->helperText(__('filament-saas::default.settings.style.logo.help_text'))
                                        ->disk('public')
                                        ->image()
                                        ->directory('images')
                                        ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                                            return 'logo.' . $file->guessExtension();
                                        }),
                                    FileUpload::make('og')
                                        ->label(__('filament-saas::default.settings.style.og.label'))
                                        ->helperText(__('filament-saas::default.settings.style.og.help_text'))
                                        ->disk('public')
                                        ->image()
                                        ->directory('images')
                                        ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                                            return 'og.' . $file->guessExtension();
                                        }),
                                    TextInput::make('logo_size')
                                        ->label(__('filament-saas::default.settings.style.logo_size.label'))
                                        ->helperText(__('filament-saas::default.settings.style.logo_size.help_text')),
                                    FileUpload::make('favicon')
                                        ->label(__('filament-saas::default.settings.style.favicon.label'))
                                        ->helperText(__('filament-saas::default.settings.style.favicon.help_text'))
                                        ->disk('public')
                                        ->image()
                                        ->directory('images')
                                        ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                                            return 'favicon.' . $file->guessExtension();
                                        }),
                                ])
                                ->columns(1),
                        ]),
                    Tab::make(__('filament-saas::default.settings.embed.title'))
                        ->id('embed')
                        ->icon('heroicon-o-code-bracket')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.embed.title'))
                                ->description(__('filament-saas::default.settings.embed.subtitle'))
                                ->schema([
                                    CodeEditor::make('head')
                                        ->label(__('filament-saas::default.settings.embed.head.label'))
                                        ->helperText(__('filament-saas::default.settings.embed.head.help_text')),
                                ])
                                ->columns(1),
                        ]),
                    Tab::make(__('filament-saas::default.settings.terms_and_privacy_policy.title'))
                        ->id('terms')
                        ->icon('heroicon-o-document-text')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.terms_and_privacy_policy.title'))
                                ->description(__('filament-saas::default.settings.terms_and_privacy_policy.subtitle'))
                                ->schema([
                                    Toggle::make('terms')
                                        ->label(__('filament-saas::default.settings.terms_and_privacy_policy.title'))
                                        ->reactive(),
                                    MarkdownEditor::make('terms-service')
                                        ->label(__('filament-saas::default.settings.terms_and_privacy_policy.terms.label'))
                                        ->fileAttachmentsDisk(config('filament.default_filesystem_disk'))
                                        // ->fileAttachmentsVisibility('public')
                                        ->visible(fn ($state, callable $get) => $get('terms')),
                                    MarkdownEditor::make('terms-privacy_policy')
                                        ->label(__('filament-saas::default.settings.terms_and_privacy_policy.privacy_policy.label'))
                                        ->fileAttachmentsDisk(config('filament.default_filesystem_disk'))
                                        // ->fileAttachmentsVisibility('public')
                                        ->visible(fn ($state, callable $get) => $get('terms')),
                                ])
                                ->columns(1),
                        ]),
                    Tab::make(__('filament-saas::default.settings.security.title'))
                        ->id('security')
                        ->icon('heroicon-o-shield-check')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.security.title'))
                                ->description(__('filament-saas::default.settings.security.subtitle'))
                                ->schema([
                                    TagsInput::make('restrict_ips')
                                        ->label(__('filament-saas::default.settings.security.restrict_ips.label'))
                                        ->helperText(__('filament-saas::default.settings.security.restrict_ips.help_text'))
                                        ->suggestions([
                                            request()->ip(),
                                        ]),
                                    Select::make('restrict_users')
                                        ->label(__('filament-saas::default.settings.security.restrict_users.label'))
                                        ->helperText(__('filament-saas::default.settings.security.restrict_users.help_text'))
                                        ->multiple()
                                        ->searchable()
                                        ->options(fn () => FilamentSaas::getUserModel()::all()->pluck('name', 'id'))
                                        ->getSearchResultsUsing(fn (string $search) => FilamentSaas::getUserModel()::where('name', 'like', "%{$search}%")->limit(10)->pluck('name', 'id'))
                                        ->getOptionLabelUsing(fn ($value): ?string => FilamentSaas::getUserModel()::find($value)?->name),
                                ])
                                ->columns(1),
                        ]),
                    Tab::make(__('filament-saas::default.settings.localization.title'))
                        ->id('localization')
                        ->icon('heroicon-o-globe-alt')
                        ->schema([
                            Section::make(__('filament-saas::default.settings.localization.title'))
                                ->description(__('filament-saas::default.settings.localization.subtitle'))
                                ->schema([
                                    Select::make('timezone')
                                        ->label(__('filament-saas::default.settings.localization.timezone.label'))
                                        ->helperText(__('filament-saas::default.settings.localization.timezone.help_text', ['time' => now()->format('Y-m-d H:i:s')]))
                                        ->options($timezones)
                                        ->searchable(),
                                    Select::make('locales')
                                        ->label(__('filament-saas::default.settings.localization.locales.label'))
                                        ->helperText(__('filament-saas::default.settings.localization.locales.help_text'))
                                        ->multiple()
                                        ->options($locales)
                                        ->searchable(),
                                    Select::make('locale')
                                        ->label(__('filament-saas::default.settings.localization.locale.label'))
                                        ->helperText(__('filament-saas::default.settings.localization.locale.help_text'))
                                        ->options(collect(app(Settings::class)->locales)->mapWithKeys(fn ($locale) => [$locale => Str::title(Locales::getName($locale))])->toArray())
                                        ->searchable()
                                        ->dehydrateStateUsing(fn ($state) => ! in_array($state, app(Settings::class)->locales) ? app(Settings::class)->locales[0] : $state),
                                ])
                                ->columns(1),
                        ]),
                ]),
        ];
    }

    private function terms()
    {
        return App::make(TermsSettings::class);
    }

    private function sitemap()
    {
        return App::make(SitemapSettings::class);
    }

    private function guestPages(): array
    {
        $routes = Route::getRoutes();

        $excludedUris = [
            'sanctum',
            'banned',
            'filament-impersonate/leave',
            'sysadmin/log-viewer',
        ];

        $guestRoutes = collect($routes)
            ->filter(
                fn ($route) => in_array('web', $route->middleware()) &&
                    in_array('GET', $route->methods()) &&
                    ! $this->uriContainsAny($route->uri(), $excludedUris)
            )
            ->mapWithKeys(fn ($route) => [$route->uri() => $route->uri()]);

        // TODO: Map route params
        $guestRoutes = $guestRoutes->filter(
            fn ($uri) => ! Str::contains($uri, '{')
        );

        return $guestRoutes->toArray();
    }

    private function uriContainsAny(string $uri, array $excludedUris): bool
    {
        foreach ($excludedUris as $excluded) {
            if (Str::contains($uri, $excluded)) {
                return true;
            }
        }

        return false;
    }
}
