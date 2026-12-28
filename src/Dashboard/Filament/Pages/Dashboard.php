<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Filament\Pages;

use A2Insights\FilamentSaas\Dashboard\Concerns\HasSaasDashboard;
use Filament\Pages\Dashboard as FilamentDashboard;

class Dashboard extends FilamentDashboard
{
    use HasSaasDashboard;

    public function getWidgets(): array
    {
        return $this->filterDashboardWidgets(parent::getWidgets());
    }
}
