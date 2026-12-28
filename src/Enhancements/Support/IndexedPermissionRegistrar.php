<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\PermissionRegistrar;

class IndexedPermissionRegistrar extends PermissionRegistrar
{
    /**
     * @var array<string, array<string, list<Model>>>|null
     */
    private ?array $permissionsByGuardAndName = null;

    /**
     * @var array<string, list<Model>>|null
     */
    private ?array $permissionsByName = null;

    public function clearPermissionsCollection(): void
    {
        parent::clearPermissionsCollection();
        $this->permissionsByGuardAndName = null;
        $this->permissionsByName = null;
    }

    public function forgetCachedPermissions(): bool
    {
        $this->permissionsByGuardAndName = null;
        $this->permissionsByName = null;

        return parent::forgetCachedPermissions();
    }

    /**
     * @param  array<int|string, mixed>  $params
     * @return Collection<int, Model>
     */
    public function getPermissions(array $params = [], bool $onlyOne = false): Collection
    {
        if ($params === [] && ! $onlyOne) {
            return parent::getPermissions($params, $onlyOne);
        }

        // Only use the O(1) index when looking up by 'name' (and optionally 'guard_name')
        // with scalar values, falling back to parent for any other attribute filters.
        $allowedKeys = ['name' => true, 'guard_name' => true];
        if (! isset($params['name']) || ! is_scalar($params['name']) || array_diff_key($params, $allowedKeys) !== []) {
            return parent::getPermissions($params, $onlyOne);
        }

        if (isset($params['guard_name']) && ! is_scalar($params['guard_name'])) {
            return parent::getPermissions($params, $onlyOne);
        }

        $this->ensurePermissionIndexBuilt();

        $name = (string) $params['name'];

        if (array_key_exists('guard_name', $params)) {
            $guard = (string) $params['guard_name'];
            $matches = $this->permissionsByGuardAndName[$guard][$name] ?? [];
        } else {
            $matches = $this->permissionsByName[$name] ?? [];
        }

        if ($onlyOne) {
            return new Collection(isset($matches[0]) ? [$matches[0]] : []);
        }

        return new Collection($matches);
    }

    private function ensurePermissionIndexBuilt(): void
    {
        if ($this->permissions === null) {
            $this->permissionsByGuardAndName = null;
            $this->permissionsByName = null;
        }

        if ($this->permissionsByGuardAndName !== null && $this->permissionsByName !== null) {
            return;
        }

        $all = parent::getPermissions([], false);
        $byGuardAndName = [];
        $byName = [];

        foreach ($all as $permission) {
            $rawName = $permission->getAttribute('name');
            $rawGuard = $permission->getAttribute('guard_name');
            $name = is_scalar($rawName) ? (string) $rawName : '';
            $guard = is_scalar($rawGuard) ? (string) $rawGuard : '';
            $byGuardAndName[$guard][$name][] = $permission;
            $byName[$name][] = $permission;
        }

        $this->permissionsByGuardAndName = $byGuardAndName;
        $this->permissionsByName = $byName;
    }
}
