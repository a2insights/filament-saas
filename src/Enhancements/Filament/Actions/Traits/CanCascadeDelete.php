<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Actions\Traits;

use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

trait CanCascadeDelete
{
    protected mixed $relationships = [];

    protected mixed $prependSchema = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Excluir');
        $this->icon('heroicon-o-trash');
        $this->color('danger');
        $this->authorize('delete');
        $this->requiresConfirmation();

        $this->modalHeading(function (Model $record): string {
            $codigo = $record->getAttribute('codigo');
            $identifier = is_scalar($codigo) ? (string) $codigo : (is_scalar($record->getKey()) ? (string) $record->getKey() : '');

            return 'Excluir ' . class_basename($record) . ' #' . $identifier;
        });
        $this->modalSubmitActionLabel('Confirmar Exclusão');
        $this->modalWidth(Width::Large);

        $this->action(function (Model $record, array $data): void {
            $relationships = $this->resolveRelationships();

            foreach ($relationships as $relation => $config) {
                $relationInstance = $this->resolveRelation($record, $relation);
                if (! $relationInstance instanceof Relation) {
                    continue;
                }

                $block = $config['block'] ?? null;
                $blockedItem = $relationInstance
                    ->get()
                    ->first(fn (mixed $item): bool => $block !== null && (bool) $this->evaluate($block, ['item' => $item]));

                if ($blockedItem !== null) {
                    $blockMessage = is_string($config['blockMessage'] ?? null)
                        ? $config['blockMessage']
                        : 'Este registro possui vínculos que impedem a exclusão.';

                    Notification::make()
                        ->danger()
                        ->title('Exclusão bloqueada')
                        ->body($blockMessage)
                        ->send();

                    throw new Halt;
                }
            }

            DB::transaction(function () use ($record, $data, $relationships): void {
                foreach (array_keys($relationships) as $relation) {
                    $relationInstance = $this->resolveRelation($record, $relation);
                    if (! $relationInstance instanceof Relation) {
                        continue;
                    }

                    $ids = $data["{$relation}_ids"] ?? [];
                    if (is_array($ids) && $ids !== []) {
                        $relatedQuery = $relationInstance->getRelated()->newQuery();
                        $relatedQuery->getQuery()->whereIn($relationInstance->getRelated()->getKeyName(), $ids);
                        $relatedQuery->delete();
                    }

                    if ($relationInstance instanceof BelongsToMany) {
                        $relationInstance->detach();
                    }
                }

                $record->delete();
            });

            $this->success();
        });

        $this->schema(function (Model $record): array {
            $relationships = $this->resolveRelationships();
            $prepended = $this->evaluate($this->prependSchema, ['record' => $record]);
            $schema = is_array($prepended) ? array_values($prepended) : [];

            $hasAnyItems = false;
            /** @var array<string, Collection<int, Model>> $relationsData */
            $relationsData = [];

            foreach (array_keys($relationships) as $relation) {
                $relationInstance = $this->resolveRelation($record, $relation);
                if (! $relationInstance instanceof Relation) {
                    continue;
                }

                /** @var Collection<int, Model> $items */
                $items = $relationInstance->get();
                if ($items->isNotEmpty()) {
                    $hasAnyItems = true;
                    $relationsData[$relation] = $items;
                }
            }

            if (! $hasAnyItems) {
                return array_merge($schema, [
                    Section::make()
                        ->heading('Confirmação')
                        ->description('Este registro não possui outros vínculos limitantes. A exclusão é definitiva.')
                        ->schema([]),
                ]);
            }

            $schema[] = Section::make()
                ->heading('Atenção')
                ->description('Este registro possui relacionamentos vinculados. Selecione quais devem ser excluídos definitivamente junto dele:')
                ->schema([]);

            foreach ($relationsData as $relationName => $relationItems) {
                $config = $relationships[$relationName] ?? [];
                $block = $config['block'] ?? null;
                $blockMessage = is_string($config['blockMessage'] ?? null)
                    ? $config['blockMessage']
                    : 'Este vínculo impede a exclusão.';

                $blockedIds = $relationItems
                    ->filter(fn (Model $item): bool => $block !== null && (bool) $this->evaluate($block, ['item' => $item]))
                    ->map(static fn (Model $item): string => is_scalar($item->getKey()) ? (string) $item->getKey() : '')
                    ->all();

                $label = is_string($config['label'] ?? null) ? $config['label'] : ucfirst($relationName);
                $itemLabel = $config['itemLabel'] ?? static function (Model $i): string {
                    $key = $i->getKey();

                    return 'Registro #' . (is_scalar($key) ? (string) $key : '');
                };
                $itemDescription = $config['itemDescription'] ?? null;

                /** @var array<string, string> $options */
                $options = [];
                /** @var array<string, string> $descriptions */
                $descriptions = [];

                foreach ($relationItems as $item) {
                    $key = $item->getKey();
                    if (! is_scalar($key)) {
                        continue;
                    }
                    $keyStr = (string) $key;
                    $evaluatedLabel = $this->evaluate($itemLabel, ['item' => $item]);
                    $options[$keyStr] = is_scalar($evaluatedLabel) ? (string) $evaluatedLabel : '';

                    if ($block !== null && (bool) $this->evaluate($block, ['item' => $item])) {
                        $descriptions[$keyStr] = $blockMessage;
                    } elseif ($itemDescription !== null) {
                        $evaluatedDesc = $this->evaluate($itemDescription, ['item' => $item]);
                        if (is_scalar($evaluatedDesc) && (string) $evaluatedDesc !== '') {
                            $descriptions[$keyStr] = (string) $evaluatedDesc;
                        }
                    }
                }

                $schema[] = CheckboxList::make("{$relationName}_ids")
                    ->label($label)
                    ->options($options)
                    ->descriptions($descriptions)
                    ->disableOptionWhen(static fn (mixed $value): bool => in_array(is_scalar($value) ? (string) $value : '', $blockedIds, true))
                    ->bulkToggleable()
                    ->columns(1);
            }

            return $schema;
        });

        $this->successNotification(
            Notification::make()
                ->success()
                ->title('Registro excluído com sucesso.'),
        );
    }

    /**
     * @param  array<string, array<string, mixed>>|Closure  $relationships
     */
    public function relationships(array | Closure $relationships): static
    {
        $this->relationships = $relationships;

        return $this;
    }

    /**
     * @param  array<int, mixed>|Closure  $schema
     */
    public function prependSchema(array | Closure $schema): static
    {
        $this->prependSchema = $schema;

        return $this;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function resolveRelationships(): array
    {
        $evaluated = $this->evaluate($this->relationships);
        if (! is_array($evaluated)) {
            return [];
        }

        $result = [];
        foreach ($evaluated as $relation => $config) {
            if (is_string($relation) && is_array($config)) {
                /** @var array<string, mixed> $normalizedConfig */
                $normalizedConfig = $config;
                $result[$relation] = $normalizedConfig;
            }
        }

        return $result;
    }

    /**
     * @return Relation<Model, Model, mixed>|null
     */
    private function resolveRelation(Model $record, string $relation): ?Relation
    {
        if (! method_exists($record, $relation)) {
            return null;
        }

        /** @var callable(): mixed $callback */
        $callback = [$record, $relation];
        $result = $callback();

        return $result instanceof Relation ? $result : null;
    }
}
