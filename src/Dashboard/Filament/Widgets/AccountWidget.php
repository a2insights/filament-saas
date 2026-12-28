<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Filament\Widgets;

use Filament\Widgets\Widget;

class AccountWidget extends Widget
{
    protected static ?int $sort = -3;

    protected static bool $isLazy = false;

    protected string $view = 'filament-saas::dashboard.widgets.account-widget';

    public static function getHeading(): string
    {
        return __('filament-saas::default.dashboard.account.heading');
    }
}
