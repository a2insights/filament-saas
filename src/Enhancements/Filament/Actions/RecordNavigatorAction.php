<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Actions;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class RecordNavigatorAction extends Action
{
    protected ?string $navigationPage = null;

    /** @var array<string, string>|null */
    protected ?array $customColumns = null;

    protected ?string $orderColumn = null;

    protected ?string $orderDirection = null;

    protected int $perPage = 10;

    public static function getDefaultName(): ?string
    {
        return 'record-navigator';
    }

    public function navigateTo(?string $page): static
    {
        $this->navigationPage = $page;

        return $this;
    }

    /**
     * @param  array<string, string>  $columns
     */
    public function columns(array $columns): static
    {
        $this->customColumns = $columns;

        return $this;
    }

    public function orderColumn(string $column): static
    {
        $this->orderColumn = $column;

        return $this;
    }

    public function orderDirection(string $direction): static
    {
        $this->orderDirection = $direction;

        return $this;
    }

    public function perPage(int $perPage): static
    {
        $this->perPage = $perPage;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Navegar')
            ->icon('heroicon-o-queue-list')
            ->tooltip('Navegação rápida de registros')
            ->button()
            ->color('gray')
            ->modalHeading('Navegação de Registros')
            ->modalWidth(Width::FourExtraLarge)
            ->slideOver()
            ->modalSubmitAction(false)
            ->modalCancelAction(fn (Action $action): Action => $action->label('Fechar'))
            ->modalContent(function (object $livewire): View {
                $record = method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null;
                $resourceClass = method_exists($livewire, 'getResource') ? $livewire::getResource() : null;
                $targetPage = $this->navigationPage ?? ($livewire instanceof EditRecord ? 'edit' : 'view');

                return view('filament-saas::components.record-navigator-modal', [
                    'recordId' => $record instanceof Model ? $record->getKey() : null,
                    'resourceClass' => is_string($resourceClass) ? $resourceClass : null,
                    'pageClass' => $livewire::class,
                    'targetPage' => $targetPage,
                    'customColumns' => $this->customColumns,
                    'orderColumn' => $this->orderColumn,
                    'orderDirection' => $this->orderDirection,
                    'perPage' => $this->perPage,
                ]);
            });
    }
}
