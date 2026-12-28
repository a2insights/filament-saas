<?php

use A2Insights\FilamentSaas\User\Filament\UserResource;
use App\Models\Company;
use App\Models\User;

return [
    'user' => [
        'model' => User::class,
        'resource' => UserResource::class,
        'tenant_scope' => false,
    ],

    'company' => [
        'model' => Company::class,
    ],

    'terms_of_use_path' => 'terms-of-use',
    'privacy_policy_path' => 'privacy-policy',

    'legal_pages' => false,

    'robots_allowed_domains' => [
        'localhost',
    ],

    /*
    |--------------------------------------------------------------------------
    | Shared UI / UX & Behavior Enhancements
    |--------------------------------------------------------------------------
    |
    | Toggle reusable Filament enhancements across all apps using this package.
    |
    */
    'enhancements' => [
        'table_row_highlight' => true,
        'table_density' => true,
        'table_filters_state' => true,
        'dropdown_modal_close' => true,
        'wizard_footer_nav' => true,
        'safe_remove_child' => true,
        'console_security_alert' => true,
        'filament_css_fixes' => true,

        'page_behavior' => false,
        'action_button_style' => false,
        'wcag_button_contrast' => false,
        'rich_editor_headings' => false,
        'date_picker_defaults' => false,
        'disable_create_another' => false,

        'indexed_permission_registrar' => false,
        'safe_blade_compiler' => false,
        'auth_event_logger' => false,

        'user_role_badge' => false,
        'session_timer' => false,
        'local_runtime_controls' => false,
    ],

    'date_picker' => [
        'display_format' => 'd/m/Y',
        'native' => false,
    ],

    'session_timer' => [
        'enable' => true,
        'idle_limit' => 120, // minutes
        'warning_before' => 60, // seconds
    ],

    'performance' => [
        'enabled' => true,
        'slow_request_ms' => 1000.0,
        'slow_sql_ms' => 500.0,
        'slow_query_count' => 100,
        'ignore_paths' => [
            'livewire/upload-file*',
            'telescope*',
            'horizon*',
        ],
    ],

    'themes' => [
        // Additional custom themes mapped as 'theme_key' => 'resources/css/filament/theme/theme.css'
    ],

    'console_alert' => [
        'app_name' => null, // Defaults to config('app.name')
        'title' => 'Pausa tecnica, explorador do console.',
        'body' => 'Se alguem pediu para voce colar algo aqui, respire fundo e desconfie. Comandos no console podem roubar sua sessao, alterar dados ou executar acoes em seu nome. O console e uma bancada de ferramentas, nao uma caixa de entrada para receitas misteriosas.',
        'tip' => 'Dica pratica: feche o console e chame alguem do suporte antes de colar qualquer codigo.',
        'delays' => [250, 1200, 3500],
    ],
];
