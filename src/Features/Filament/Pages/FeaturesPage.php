<?php

namespace A2Insights\FilamentSaas\Features\Filament\Pages;

use A2Insights\FilamentSaas\Enhancements\Filament\Concerns\HasHeaderSaveAction;
use A2Insights\FilamentSaas\Features\Features;
use A2Insights\FilamentSaas\Settings\reCAPTCHASettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\App;

class FeaturesPage extends SettingsPage
{
    use HasHeaderSaveAction;
    use HasPageShield;

    protected static string $settings = Features::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static ?string $slug = 'settings/features';

    public static function getNavigationGroup(): ?string
    {
        return __('filament-saas::default.settings.title');
    }

    public function getTitle(): string
    {
        return __('filament-saas::default.features.title');
    }

    public function getHeading(): string
    {
        return __('filament-saas::default.features.heading');
    }

    public function getSubheading(): ?string
    {
        return __('filament-saas::default.features.subheading') ?? null;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-saas::default.features.title');
    }

    private function recaptcha()
    {
        return App::make(reCAPTCHASettings::class);
    }

    protected function afterSave(): void
    {
        // $data = $this->form->getState();

        // if ($data['recaptcha']) {
        //     $recaptchaSettings = $this->recaptcha();
        //     $recaptchaSettings->site_key = $data['recaptcha-site_key'];
        //     $recaptchaSettings->secret_key = $data['recaptcha-secret_key'];

        //     $recaptchaSettings->save();
        // }

        cache()->forget('filament-saas.features');
        cache()->forget('filament-saas.settings');

        redirect(FeaturesPage::getUrl());
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // $recaptchaSettings = $this->recaptcha();
        // $data['recaptcha-site_key'] = $recaptchaSettings->site_key;
        // $data['recaptcha-secret_key'] = $recaptchaSettings->secret_key;

        return $data;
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
        return [
            // TODO: dark_mode not work with hasnayeen themes
            // Fieldset::make('Style')
            //     ->schema([
            //         Toggle::make('dark_mode')
            //             ->hint('You can enable the toggle button for switching between light and dark mode.')
            //             ->helperText('Caution: If you enable dark mode, your site will be displayed the toggle button for switching between light and dark mode.')
            //             ->default(false),
            //     ])->columns(1),
            Section::make(__('filament-saas::default.features.user.title'))
                ->description(__('filament-saas::default.features.user.subtitle'))
                ->schema([
                    Toggle::make('auth_registration')
                        ->label(__('filament-saas::default.features.user.registration.label'))
                        ->helperText(__('filament-saas::default.features.user.registration.help_text')),
                    Toggle::make('user_phone')
                        ->label(__('filament-saas::default.features.user.phone.label'))
                        ->helperText(__('filament-saas::default.features.user.phone.help_text')),
                    Toggle::make('username')
                        ->label(__('filament-saas::default.features.user.username.label'))
                        ->helperText(__('filament-saas::default.features.user.username.help_text')),
                    Toggle::make('switch_language')
                        ->label(__('filament-saas::default.features.user.switch_language.label'))
                        ->helperText(__('filament-saas::default.features.user.switch_language.help_text')),
                    // TODO: Make this configurable
                    // Toggle::make('auth_login')
                    //     ->label('Login')
                    //     ->hint('You can disable login to your site.')
                    //     ->helperText('Caution: If you disable login, users will not be able to login to your site.'),
                    // //TODO: Make this configurable
                    // Toggle::make('auth_2fa')
                    //     ->label('2FA')
                    //     ->hint('You can enable 2FA to your site.')
                    //     ->helperText('Caution: If you enable 2FA, users will can enable 2FA to their account.'),
                    // // TODO: Implement feature and Make this configurable
                    // Toggle::make('recaptcha')
                    //     ->label('reCAPTCHA')
                    //     ->reactive()
                    //     ->hint('You can enable reCAPTCHA to your site.')
                    //     ->helperText('Caution: If you enable reCAPTCHA, users will login with reCAPTCHA.'),
                    // TextInput::make('recaptcha-site_key')
                    //     ->label('reCAPTCHA Site Key')
                    //     ->required(fn($state, callable $get) => $get('recaptcha'))
                    //     ->visible(fn($state, callable $get) => $get('recaptcha'))
                    //     ->hint('You can set reCAPTCHA site key to your site.'),
                    // TextInput::make('recaptcha-secret_key')
                    //     ->label('reCAPTCHA Secret Key')
                    //     ->required(fn($state, callable $get) => $get('recaptcha'))
                    //     ->visible(fn($state, callable $get) => $get('recaptcha'))
                    //     ->hint('You can set reCAPTCHA secret key to your site.'),
                ])
                ->collapsed()
                ->columns(1),
        ];
    }
}
