<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Actions;

use A2Insights\FilamentSaas\Enhancements\Filament\Actions\Traits\CanCascadeDelete;
use Filament\Actions\DeleteAction;

class CascadeDeleteAction extends DeleteAction
{
    use CanCascadeDelete;

    public static function getDefaultName(): ?string
    {
        return 'cascadeDelete';
    }
}
