<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use UnitEnum;

class RecordPageJsonExporter
{
    /**
     * @param  class-string<resource>  $resource
     * @return array<string, mixed>
     */
    public function export(Model $record, string $resource, ViewRecord $page): array
    {
        return [
            'schema_version' => 1,
            'resource' => [
                'class' => $resource,
                'model' => $record::class,
                'record_key' => $record->getRouteKey(),
            ],
            'record' => $record->attributesToArray(),
            'relations' => $this->serializeRelations($record, $resource, $page),
            'actions' => array_values(array_map(
                $this->serializeAction(...),
                $page->getCachedHeaderActions(),
            )),
        ];
    }

    /**
     * @param  class-string<resource>  $resource
     * @return array<int, array<string, mixed>>
     */
    protected function serializeRelations(Model $record, string $resource, ViewRecord $page): array
    {
        $relations = [];

        foreach ($resource::getRelations() as $manager) {
            if ($manager instanceof RelationGroup) {
                $manager->ownerRecord($record)->pageClass($page::class);

                foreach ($manager->getManagers() as $groupedManager) {
                    $relations[] = $this->serializeRelation($record, $groupedManager, $page, $manager->getLabel());
                }

                continue;
            }

            $relations[] = $this->serializeRelation($record, $manager, $page);
        }

        return $relations;
    }

    /**
     * @param  class-string<RelationManager>|RelationManagerConfiguration  $manager
     * @return array<string, mixed>
     */
    protected function serializeRelation(
        Model $record,
        string | RelationManagerConfiguration $manager,
        ViewRecord $page,
        ?string $group = null,
    ): array {
        $managerClass = $manager instanceof RelationManagerConfiguration
            ? $manager->relationManager
            : $manager;
        $relationshipName = $managerClass::getRelationshipName();

        if (! $managerClass::canViewForRecord($record, $page::class)) {
            return [
                'name' => $relationshipName,
                'manager' => $managerClass,
                'visible' => false,
            ];
        }

        /** @var callable(): mixed $relationResolver */
        $relationResolver = [$record, $relationshipName];
        $relationship = $relationResolver();

        if (! $relationship instanceof Relation) {
            throw new LogicException("The [{$relationshipName}] method must return an Eloquent relation.");
        }

        $data = $relationship->getResults();
        $serializedData = $data instanceof Arrayable ? $data->toArray() : $data;

        return array_filter([
            'name' => $relationshipName,
            'label' => $managerClass::getRelationshipTitle(),
            'group' => $group,
            'manager' => $managerClass,
            'related_model' => $relationship->getRelated()::class,
            'type' => class_basename($relationship),
            'visible' => true,
            'count' => is_countable($data) ? count($data) : ($data === null ? 0 : 1),
            'data' => $serializedData,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeAction(Action | ActionGroup $action): array
    {
        if ($action instanceof ActionGroup) {
            return [
                'type' => 'group',
                'label' => $this->normalize($action->getLabel()),
                'icon' => $this->normalize($action->getIcon()),
                'visible' => ! $action->isHidden(),
                'actions' => array_values(array_map(
                    $this->serializeAction(...),
                    $action->getActions(),
                )),
            ];
        }

        return [
            'type' => 'action',
            'class' => $action::class,
            'name' => $action->getName(),
            'label' => $this->normalize($action->getLabel()),
            'icon' => $this->normalize($action->getIcon()),
            'color' => $this->normalize($action->getColor()),
            'visible' => $action->isVisible(),
            'disabled' => $action->isDisabled(),
            'url' => $action->getUrl(),
        ];
    }

    protected function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => $value->name,
            $value instanceof Htmlable => $value->toHtml(),
            $value instanceof Arrayable => $value->toArray(),
            default => $value,
        };
    }
}
