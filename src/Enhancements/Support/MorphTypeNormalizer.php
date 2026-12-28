<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final class MorphTypeNormalizer
{
    /**
     * Normalize a polymorphic type (FQCN, legacy alias, or canonical alias)
     * into its canonical morph alias when registered in Relation::morphMap().
     */
    public static function normalize(?string $type): ?string
    {
        if ($type === null || trim($type) === '') {
            return $type;
        }

        $trimmed = trim($type);
        $resolvedClass = Relation::getMorphedModel($trimmed) ?? $trimmed;

        if (class_exists($resolvedClass) && is_subclass_of($resolvedClass, Model::class)) {
            return (string) Relation::getMorphAlias($resolvedClass);
        }

        return $trimmed;
    }

    /**
     * Return every possible stored polymorphic type value for a given model
     * or morph alias (canonical alias, secondary/legacy aliases, and FQCN).
     *
     * @param  class-string<Model>|Model|string  $modelOrType
     * @return array<int, string>
     */
    public static function candidates(string | Model $modelOrType): array
    {
        $class = $modelOrType instanceof Model
            ? $modelOrType::class
            : (Relation::getMorphedModel($modelOrType) ?? $modelOrType);

        $candidates = [];

        if ($modelOrType instanceof Model) {
            $candidates[] = $modelOrType->getMorphClass();
        } else {
            $candidates[] = $modelOrType;
        }

        if (class_exists($class) && is_subclass_of($class, Model::class)) {
            $canonical = (string) Relation::getMorphAlias($class);
            if ($canonical !== '') {
                $candidates[] = $canonical;
            }

            foreach (Relation::morphMap() as $alias => $mappedClass) {
                if ($mappedClass === $class && $alias !== '') {
                    $candidates[] = $alias;
                }
            }

            $candidates[] = $class;
        }

        return array_values(array_unique(array_filter(
            $candidates,
            static fn (string $value): bool => $value !== '',
        )));
    }

    /**
     * Check whether a stored polymorphic type value corresponds to the target model.
     *
     * @param  class-string<Model>|Model|string  $modelOrType
     */
    public static function matches(?string $storedType, string | Model $modelOrType): bool
    {
        if ($storedType === null || trim($storedType) === '') {
            return false;
        }

        return in_array(trim($storedType), self::candidates($modelOrType), true);
    }

    /**
     * Build a map of legacy namespace values (FQCNs and moved namespaces)
     * to their canonical morph aliases based on the registered morphMap.
     *
     * @return array<string, string>
     */
    public static function legacyNamespaceToCanonicalMap(): array
    {
        $map = [];

        foreach (Relation::morphMap() as $alias => $modelClass) {
            $canonical = (string) Relation::getMorphAlias($modelClass);

            if ($canonical === '' || str_contains($canonical, '\\')) {
                continue;
            }

            if ($modelClass !== $canonical) {
                $map[$modelClass] = $canonical;
            }

            if (str_contains($alias, '\\') && $alias !== $canonical) {
                $map[$alias] = $canonical;
            }
        }

        return $map;
    }
}
