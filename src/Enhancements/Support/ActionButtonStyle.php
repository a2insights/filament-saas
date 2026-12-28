<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Filament\Actions\Action;
use Filament\Pages\BasePage;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Size;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Centralizes the visual standard of confirmation/cancel buttons (accessibility):
 * - Submit actions are green (`success`) and Large;
 * - Cancel actions are red (`danger`) and Large (except destructive confirmation dialogs or close/back buttons);
 * - Form and modal footer actions are aligned to the right (`Alignment::End`).
 */
final class ActionButtonStyle
{
    public const string SUBMIT_COLOR = 'success';

    public const string CANCEL_COLOR = 'danger';

    public const Size SIZE = Size::Large;

    /**
     * Form action names considered as "submit" buttons on resource pages.
     *
     * @var list<string>
     */
    private const array SUBMIT_FORM_ACTIONS = ['save', 'create', 'headerSave'];

    /**
     * Colors that carry their own semantic meaning and must not be overridden
     * (e.g. destructive confirmations).
     *
     * @var list<string>
     */
    private const array PRESERVED_SUBMIT_COLORS = ['danger', 'warning'];

    /**
     * Cancel labels that represent non-destructive dismissal and keep neutral color.
     *
     * @var list<string>
     */
    private const array NEUTRAL_CANCEL_LABELS = ['fechar', 'voltar', 'close', 'back'];

    public static function register(): void
    {
        BasePage::alignFormActionsEnd();

        Action::configureUsing(static function (Action $parent): void {
            $parent
                ->modalFooterActionsAlignment(static fn (): Alignment => $parent->isConfirmationRequired()
                    ? Alignment::Center
                    : Alignment::End)
                ->modalSubmitAction(static fn (Action $action): Action => self::styleModalSubmit($action))
                ->modalCancelAction(static fn (Action $action): Action => self::styleModalCancel($action, $parent));
        });
    }

    public static function styleFormAction(Action $action): Action
    {
        $name = $action->getName();

        if (in_array($name, self::SUBMIT_FORM_ACTIONS, true)) {
            return $action->color(self::SUBMIT_COLOR)->size(self::SIZE);
        }

        if ($name === 'createAnother') {
            return $action->color(self::SUBMIT_COLOR)->outlined()->size(self::SIZE);
        }

        if ($name === 'cancel') {
            return $action->color(self::CANCEL_COLOR)->size(self::SIZE);
        }

        return $action;
    }

    private static function styleModalSubmit(Action $action): Action
    {
        $color = $action->getColor();

        if (is_string($color) && in_array($color, self::PRESERVED_SUBMIT_COLORS, true)) {
            return $action->size(self::SIZE);
        }

        return $action->color(self::SUBMIT_COLOR)->size(self::SIZE);
    }

    private static function styleModalCancel(Action $action, Action $parent): Action
    {
        $action->size(self::SIZE);

        if ($parent->isConfirmationRequired()) {
            return $action;
        }

        $rawLabel = $action->getLabel();
        $labelText = $rawLabel instanceof Htmlable
            ? strip_tags($rawLabel->toHtml())
            : ($rawLabel ?? '');
        $label = mb_strtolower(trim($labelText));

        if (in_array($label, self::NEUTRAL_CANCEL_LABELS, true)) {
            return $action;
        }

        return $action->color(self::CANCEL_COLOR);
    }
}
