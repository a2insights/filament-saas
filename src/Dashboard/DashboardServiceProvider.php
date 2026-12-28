<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard;

use A2Insights\FilamentSaas\Dashboard\Support\WidgetConfigService;
use Illuminate\Support\ServiceProvider;

class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WidgetConfigService::class);
    }

    public function boot(): void
    {
        //
    }
}
