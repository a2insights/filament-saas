<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Contracts;

use Filament\Schemas\Schema;

interface HasDashboardFiltersForm
{
    public function filtersForm(Schema $schema): Schema;
}
