<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Illuminate\Database\Eloquent\Model;
use Throwable;

final class CreatorResolver
{
    /** @var array<string, bool> */
    private static array $hasColumnCache = [];

    public static function hasCreator(Model $record, string $column = 'created_by_user_id'): bool
    {
        if (array_key_exists($column, $record->getAttributes()) || $record->getAttribute($column) !== null) {
            return true;
        }

        if (in_array($column, $record->getFillable(), true)) {
            return true;
        }

        if (method_exists($record, 'createdBy')) {
            return true;
        }

        $table = $record->getTable();
        $conn = $record->getConnectionName() ?? 'default';
        $cacheKey = "{$conn}:{$table}:{$column}";

        if (! array_key_exists($cacheKey, self::$hasColumnCache)) {
            try {
                self::$hasColumnCache[$cacheKey] = $record->getConnection()
                    ->getSchemaBuilder()
                    ->hasColumn($table, $column);
            } catch (Throwable) {
                self::$hasColumnCache[$cacheKey] = false;
            }
        }

        return self::$hasColumnCache[$cacheKey];
    }

    public static function resolve(Model $record, string $column = 'created_by_user_id'): ?Model
    {
        $creatorId = $record->getAttribute($column);

        if ((! is_int($creatorId) && ! is_string($creatorId)) || $creatorId === '' || $creatorId === 0) {
            $creator = method_exists($record, 'createdBy') ? $record->getRelationValue('createdBy') : null;

            return $creator instanceof Model ? $creator : null;
        }

        if (method_exists($record, 'createdBy')) {
            $creator = $record->getRelationValue('createdBy');
            if ($creator instanceof Model) {
                return $creator;
            }
        }

        $userModel = config('filament-saas.user.model', config('auth.providers.users.model'));
        if (is_string($userModel) && class_exists($userModel) && is_subclass_of($userModel, Model::class)) {
            $found = $userModel::query()->find($creatorId);

            return $found instanceof Model ? $found : null;
        }

        return null;
    }

    public static function clearCache(): void
    {
        self::$hasColumnCache = [];
    }
}
