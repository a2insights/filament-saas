<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

class FieldHelp
{
    public static function make(
        string $page,
        ?string $heading = null,
        ?string $name = null,
        string $view = 'filament-saas::help.modal',
    ): Action {
        $name ??= 'help_' . trim((string) preg_replace('/[^A-Za-z0-9_]+/', '_', $page), '_');
        $heading ??= 'Ajuda';

        return Action::make($name)
            ->label($heading)
            ->hiddenLabel()
            ->icon('heroicon-o-question-mark-circle')
            ->iconButton()
            ->tooltip($heading)
            ->color('gray')
            ->modalIcon('heroicon-o-question-mark-circle')
            ->modalHeading($heading)
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelAction(fn (Action $action): Action => $action->label('Fechar'))
            ->modalContent(fn (): View => view($view, [
                'page' => $page,
            ]));
    }
}
