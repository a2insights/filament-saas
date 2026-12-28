<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Actions;

use Filament\Actions\Action;

class FullWidthAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'full_width';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Largura Total')
            ->icon('heroicon-o-chevron-left')
            ->iconButton()
            ->color('gray')
            ->tooltip('Alternar modo largura total')
            ->view('filament-saas::actions.full-width-table');
    }
}
