<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Livewire;

use Filament\Resources\Resource;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class RecordNavigator extends Component
{
    use WithPagination;

    public string | int | null $recordId = null;

    public ?string $resourceClass = null;

    public ?string $pageClass = null;

    public ?string $targetPage = 'view';

    /** @var array<string, string>|null */
    public ?array $customColumns = null;

    public string $search = '';

    public int $perPage = 10;

    public string $orderColumn = 'id';

    public string $orderDirection = 'desc';

    /**
     * @param  array<string, string>|null  $customColumns
     */
    public function mount(
        string | int | null $recordId = null,
        ?string $resourceClass = null,
        ?string $pageClass = null,
        ?string $targetPage = 'view',
        ?array $customColumns = null,
        ?string $orderColumn = null,
        ?string $orderDirection = null,
        int $perPage = 10,
    ): void {
        $this->recordId = $recordId;
        $this->resourceClass = $resourceClass;
        $this->pageClass = $pageClass;
        $this->targetPage = $targetPage ?? 'view';
        $this->customColumns = $customColumns;
        $this->perPage = max(1, $perPage);

        if ($orderColumn !== null && $orderColumn !== '') {
            $this->orderColumn = $orderColumn;
        }

        if ($orderDirection !== null && in_array(strtolower($orderDirection), ['asc', 'desc'], true)) {
            $this->orderDirection = strtolower($orderDirection);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, string>
     */
    public function getColumns(): array
    {
        if (is_array($this->customColumns) && $this->customColumns !== []) {
            return $this->customColumns;
        }

        return [
            'id' => 'ID',
        ];
    }

    public function getRecordUrl(Model $record): ?string
    {
        if ($this->resourceClass === null || ! is_subclass_of($this->resourceClass, Resource::class)) {
            return null;
        }

        $page = $this->targetPage ?? 'view';

        try {
            if (! $this->resourceClass::hasPage($page)) {
                $page = $this->resourceClass::hasPage('view') ? 'view' : 'edit';
            }

            return $this->resourceClass::getUrl($page, ['record' => $record]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    public function getRecords(): LengthAwarePaginator
    {
        if ($this->resourceClass === null || ! is_subclass_of($this->resourceClass, Resource::class)) {
            return new ConcreteLengthAwarePaginator([], 0, $this->perPage);
        }

        /** @var Builder<Model> $query */
        $query = $this->resourceClass::getEloquentQuery();

        if (filled($this->search)) {
            $term = trim($this->search);
            $columns = array_keys($this->getColumns());

            $query->where(function (Builder $subQuery) use ($columns, $term): void {
                foreach ($columns as $column) {
                    if (! str_contains($column, '.')) {
                        $subQuery->orWhere($column, 'like', "%{$term}%");
                    }
                }
            });
        }

        return $query
            ->orderBy($this->orderColumn, $this->orderDirection)
            ->paginate($this->perPage);
    }

    public function render(): View
    {
        return view('filament-saas::livewire.record-navigator', [
            'records' => $this->getRecords(),
            'columns' => $this->getColumns(),
        ]);
    }
}
