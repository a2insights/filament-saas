<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Concerns;

use A2Insights\FilamentSaas\Enhancements\Support\ActionButtonStyle;
use Filament\Actions\Action;
use Filament\Support\Enums\Alignment;

/**
 * Standardizes header alignment and form submit/cancel button styling on Filament resource pages.
 */
trait HasCommonHeaderActions
{
    public function getHeaderActionsAlignment(): ?Alignment
    {
        return Alignment::End;
    }

    protected function getSaveFormAction(): Action
    {
        /** @var Action $action */
        /** @phpstan-ignore-next-line */
        $action = parent::getSaveFormAction();

        return ActionButtonStyle::styleFormAction($action);
    }

    protected function getCreateFormAction(): Action
    {
        /** @var Action $action */
        /** @phpstan-ignore-next-line */
        $action = parent::getCreateFormAction();

        return ActionButtonStyle::styleFormAction($action);
    }

    protected function getCancelFormAction(): Action
    {
        /** @var Action $action */
        /** @phpstan-ignore-next-line */
        $action = parent::getCancelFormAction();

        return ActionButtonStyle::styleFormAction($action);
    }
}
