<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Tables\Filters;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reusable exact-search table filter with selectable search field (ToggleButtons)
 * and optional multi-select type filter.
 */
class ExactSearchFilter extends Filter
{
    /**
     * @var array<string, array{
     *     label: string,
     *     column: string,
     *     type: string,
     *     icon: ?string,
     *     callback: (Closure(Builder<Model>, string, string): mixed)|null
     * }>
     */
    protected array $configuredFields = [];

    protected ?string $defaultField = null;

    /** @var string|(Closure(): ?string)|null */
    protected string | Closure | null $placeholder = 'Digite o valor exato a ser buscado...';

    /** @var string|(Closure(): ?string)|null */
    protected string | Closure | null $searchInputLabel = 'Termo de busca exata';

    /** @var string|(Closure(): ?string)|null */
    protected string | Closure | null $searchFieldLabel = 'Buscar por';

    /** @var array<string, int>|int */
    protected array | int $searchInputSpan = ['sm' => 12, 'md' => 5, 'lg' => 4];

    /** @var array<string, int>|int */
    protected array | int $toggleButtonsSpan = ['sm' => 12, 'md' => 7, 'lg' => 8];

    /** @var array<string, string>|null */
    protected ?array $typeOptions = null;

    protected ?string $typeColumn = null;

    /** @var string|(Closure(): ?string)|null */
    protected string | Closure | null $typeLabel = 'Tipo';

    protected bool $typeMultiple = true;

    /** @var (Closure(Builder<Model>, mixed): mixed)|null */
    protected ?Closure $typeQueryUsing = null;

    public static function getDefaultName(): string
    {
        return 'exact_search';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->columnSpanFull();
        $this->label('Busca Exata');

        $this->schema(fn (): array => $this->buildSchema());

        $this->query(function (Builder $query, array $data): Builder {
            /** @var array<string, mixed> $typedData */
            $typedData = $data;

            return $this->applyExactSearch($query, $typedData);
        });

        $this->indicateUsing(function (array $data): array {
            /** @var array<string, mixed> $typedData */
            $typedData = $data;

            return $this->buildIndicator($typedData);
        });
    }

    /**
     * Register a searchable field.
     *
     * Supported types: 'text', 'numeric', 'document' (digits-only), 'like', 'ilike'.
     *
     * @param  (Closure(Builder<Model>, string, string): mixed)|null  $callback
     */
    public function addField(
        string $key,
        string $label,
        ?string $column = null,
        string $type = 'text',
        ?string $icon = null,
        ?Closure $callback = null,
    ): static {
        $this->configuredFields[$key] = [
            'label' => $label,
            'column' => $column ?? $key,
            'type' => $type,
            'icon' => $icon,
            'callback' => $callback,
        ];

        $this->defaultField ??= $key;

        return $this;
    }

    /**
     * @param  array<string, string|array{label: string, column?: string, type?: string, icon?: ?string, callback?: (Closure(Builder<Model>, string, string): mixed)|null}>  $fields
     */
    public function fields(array $fields): static
    {
        foreach ($fields as $key => $config) {
            if (is_string($config)) {
                $this->addField($key, $config);

                continue;
            }

            $this->addField(
                key: $key,
                label: $config['label'],
                column: $config['column'] ?? $key,
                type: $config['type'] ?? 'text',
                icon: $config['icon'] ?? null,
                callback: $config['callback'] ?? null,
            );
        }

        return $this;
    }

    public function defaultField(string $field): static
    {
        $this->defaultField = $field;

        return $this;
    }

    public function placeholder(string | Closure | null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /**
     * @param  array<string, string>  $options
     * @param  (Closure(Builder<Model>, mixed): mixed)|null  $queryUsing
     */
    public function typeFilter(
        array $options,
        ?string $column = 'tipo',
        string | Closure | null $label = 'Tipo',
        bool $multiple = true,
        ?Closure $queryUsing = null,
    ): static {
        $this->typeOptions = $options;
        $this->typeColumn = $column;
        $this->typeLabel = $label;
        $this->typeMultiple = $multiple;
        $this->typeQueryUsing = $queryUsing;

        return $this;
    }

    /**
     * @return array<int, mixed>
     */
    protected function buildSchema(): array
    {
        $fieldOptions = [];
        $fieldIcons = [];

        foreach ($this->configuredFields as $key => $field) {
            $fieldOptions[$key] = $field['label'];
            if ($field['icon'] !== null) {
                $fieldIcons[$key] = $field['icon'];
            }
        }

        $components = [
            TextInput::make('search_term')
                ->label($this->evaluate($this->searchInputLabel))
                ->placeholder($this->evaluate($this->placeholder))
                ->columnSpan($this->searchInputSpan),
            ToggleButtons::make('search_field')
                ->label($this->evaluate($this->searchFieldLabel))
                ->options($fieldOptions)
                ->icons($fieldIcons)
                ->default($this->defaultField)
                ->inline()
                ->columnSpan($this->toggleButtonsSpan),
        ];

        if ($this->typeOptions !== null && $this->typeOptions !== []) {
            $components[] = ToggleButtons::make('tipo')
                ->label($this->evaluate($this->typeLabel))
                ->options($this->typeOptions)
                ->multiple($this->typeMultiple)
                ->inline()
                ->columnSpanFull();
        }

        return [
            Grid::make(12)->schema($components),
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $data
     * @return Builder<Model>
     */
    protected function applyExactSearch(Builder $query, array $data): Builder
    {
        $term = is_scalar($data['search_term'] ?? null) ? trim((string) $data['search_term']) : '';
        $fieldKey = is_string($data['search_field'] ?? null) ? $data['search_field'] : $this->defaultField;

        if ($term !== '' && $fieldKey !== null && isset($this->configuredFields[$fieldKey])) {
            $field = $this->configuredFields[$fieldKey];

            if ($field['callback'] instanceof Closure) {
                ($field['callback'])($query, $term, $field['column']);
            } else {
                $this->applyDefaultFieldCondition($query, $field['column'], $term, $field['type']);
            }
        }

        if ($this->typeOptions !== null && filled($data['tipo'] ?? null)) {
            if ($this->typeQueryUsing instanceof Closure) {
                ($this->typeQueryUsing)($query, $data['tipo']);
            } elseif ($this->typeColumn !== null) {
                $values = is_array($data['tipo']) ? $data['tipo'] : [$data['tipo']];
                $query->whereIn($this->typeColumn, $values);
            }
        }

        return $query;
    }

    /**
     * @param  Builder<Model>  $query
     */
    protected function applyDefaultFieldCondition(Builder $query, string $column, string $term, string $type): void
    {
        if (str_contains($column, '.')) {
            [$relation, $relationColumn] = explode('.', $column, 2);
            $query->whereHas($relation, function (Builder $subQuery) use ($relationColumn, $term, $type): void {
                $this->applyDefaultFieldCondition($subQuery, $relationColumn, $term, $type);
            });

            return;
        }

        match ($type) {
            'document' => $query->where($column, (string) preg_replace('/\D+/', '', $term)),
            'numeric' => is_numeric($term)
                ? $query->where($column, $term)
                : $query->whereRaw('1 = 0'),
            'like' => $query->where($column, 'like', "%{$term}%"),
            'ilike' => $query->where($column, 'ilike', "%{$term}%"),
            default => $query->where($column, $term),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    protected function buildIndicator(array $data): array
    {
        $indicators = [];
        $term = is_scalar($data['search_term'] ?? null) ? trim((string) $data['search_term']) : '';
        $fieldKey = is_string($data['search_field'] ?? null) ? $data['search_field'] : $this->defaultField;

        if ($term !== '' && $fieldKey !== null && isset($this->configuredFields[$fieldKey])) {
            $indicators[] = "{$this->configuredFields[$fieldKey]['label']}: {$term}";
        }

        if ($this->typeOptions !== null && filled($data['tipo'] ?? null)) {
            $selected = is_array($data['tipo']) ? $data['tipo'] : [$data['tipo']];
            $labels = array_values(array_filter(array_map(
                fn (mixed $value): ?string => is_scalar($value) ? ($this->typeOptions[(string) $value] ?? (string) $value) : null,
                $selected,
            )));

            if ($labels !== []) {
                $typeLabel = $this->evaluate($this->typeLabel) ?? 'Tipo';
                $indicators[] = "{$typeLabel}: " . implode(', ', $labels);
            }
        }

        return $indicators;
    }
}
