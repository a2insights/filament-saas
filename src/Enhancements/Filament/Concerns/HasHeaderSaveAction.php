<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Livewire\Attributes\Locked;

/**
 * Moves the form's Save action to the page header and keeps it disabled
 * until unsaved changes are detected in the form state.
 *
 * Compatible with Filament `SettingsPage`, `EditRecord`, and custom pages
 * that expose `$data` and a `save()` method.
 */
trait HasHeaderSaveAction
{
    #[Locked]
    public int $saveActionVersion = 0;

    protected function rememberData(): void
    {
        if (method_exists(get_parent_class($this) ?: '', 'rememberData')) {
            /** @phpstan-ignore-next-line */
            parent::rememberData();
        }

        $this->saveActionVersion++;
    }

    /**
     * @return array<Action | ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->getHeaderSaveAction(),
        ];
    }

    /**
     * Removes the duplicate bottom `save` button while preserving any other form actions (e.g. `cancel`).
     *
     * @return array<Action | ActionGroup>
     */
    public function getFormActions(): array
    {
        if (! method_exists(get_parent_class($this) ?: '', 'getFormActions')) {
            return [];
        }

        /** @var array<Action | ActionGroup> $actions */
        /** @phpstan-ignore-next-line */
        $actions = parent::getFormActions();

        return array_values(array_filter(
            $actions,
            static fn (Action | ActionGroup $action): bool => ! ($action instanceof Action && $action->getName() === 'save'),
        ));
    }

    protected function getHeaderSaveAction(): Action
    {
        /** @var Action $saveAction */
        $saveAction = $this->getSaveFormAction();

        $method = method_exists($this, 'getSubmitFormLivewireMethodName')
            ? $this->getSubmitFormLivewireMethodName()
            : 'save';

        $action = Action::make('headerSave')
            ->label($saveAction->getLabel())
            ->action($method)
            ->keyBindings($saveAction->getKeyBindings() ?: ['mod+s'])
            ->visible($saveAction->isVisible())
            ->disabled($saveAction->isDisabled());

        if (($color = $saveAction->getColor()) !== null) {
            $action->color($color);
        }

        if (($size = $saveAction->getSize()) !== null) {
            $action->size($size);
        }

        if (($icon = $saveAction->getIcon()) !== null) {
            $action->icon($icon);
        }

        return static::applyDirtyStateToSaveAction($action);
    }

    /**
     * Attaches reactive Alpine.js dirty-state tracking to a Save action so it stays
     * disabled whenever `$wire.data` matches the last loaded or saved snapshot.
     */
    public static function applyDirtyStateToSaveAction(Action $action, string $statePath = 'data'): Action
    {
        $isPermanentlyDisabled = $action->isDisabled() ? 'true' : 'false';
        $stateExpression = "\$wire.{$statePath} ?? {}";

        $alpineData = implode(' ', [
            '{',
            'initialSnapshot: null,',
            'lastVersion: null,',
            "permanentlyDisabled: {$isPermanentlyDisabled},",
            'serialize() {',
            "try { return JSON.stringify({$stateExpression}); } catch { return ''; }",
            '},',
            'capture() {',
            'this.initialSnapshot = this.serialize();',
            'this.lastVersion = $wire.saveActionVersion ?? 0;',
            '},',
            'get isDirty() {',
            'if (this.initialSnapshot === null) { return false; }',
            'return this.serialize() !== this.initialSnapshot;',
            '},',
            'init() {',
            'this.$nextTick(() => this.capture());',
            "this.\$watch('\$wire.saveActionVersion', (value) => {",
            'if (value !== this.lastVersion) { this.$nextTick(() => this.capture()); }',
            '});',
            '},',
            '}',
        ]);

        return $action->extraAttributes([
            'x-data' => $alpineData,
            'x-bind:disabled' => 'permanentlyDisabled || ! isDirty',
            'x-bind:aria-disabled' => "(permanentlyDisabled || ! isDirty) ? 'true' : 'false'",
            'x-bind:class' => "{ 'fi-disabled': permanentlyDisabled || ! isDirty }",
        ], merge: true);
    }
}
