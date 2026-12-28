<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Contracts;

use Filament\Actions\Action;

interface ConfigurableWidget
{
    public function setWidgetInstanceId(?string $id): static;

    public function configureWidgetAction(): Action;
}
