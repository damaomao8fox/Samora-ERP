<?php

namespace App\Services\Authorization;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A grant is a position, not the Cartesian product of several positions.
 * Pass the authenticated user and resource IDs loaded by the server. Null owner
 * means "no owner dimension on this check", NOT "this row is unowned".
 */
final class PositionAccess
{
    /** @return array<string,array{label:string,kind:string,requires:list<string>}> */
    public static function catalog(): array
    {
        $menu = static fn(string $label) => ['label'=>$label, 'kind'=>'menu', 'requires'=>[]];
        $op = static fn(string $label, string $requires) => ['label'=>$label, 'kind'=>'operation', 'requires'=>[$requires]];
        $wh = 'inventory.warehouses.view';
        $rt = 'inventory.returns.view';

        return [
            $wh => $menu('仓库作业台'),
            $rt => $menu('销售和采购退货'),
            'sales.view' => $menu('销售单据'),
            'purchase.view' => $menu('采购单据'),
            'expense.view' => $menu('费用单据'),
            'inventory.warehouses.create' => $op('新建仓库', $wh),
            'inventory.receive' => $op('入库', $wh),
            'inventory.issue' => $op('出库', $wh),
            'inventory.transfer' => $op('仓库调拨', $wh),
            'inventory.count' => $op('库存盘点', $wh),
            'inventory.returns.create' => $op('办理退货', $rt),
        ];
    }

    public function allows(?User $user, string|array $permissions, array $warehouseIds = [], ?int $ownerId = null): bool
    {
        return $this->matchingGrants($user, $permissions, $warehouseIds, $ownerId) !== [];
    }

    /** null => all warehouses, [] => no warehouses. Required warehouses must all fit the same grant as each result. */
    public function allowedWarehouseIds(?User $user, string|array $permissions, ?int $ownerId = null, array $requiredWarehouseIds = []): ?array
    {
        $ids = [];
        foreach ($this->matchingGrants($user, $permissions, $requiredWarehouseIds, $ownerId) as $grant) {
            if ($grant['warehouse_scope'] === 'all') {
                return null;
            }
            $ids += $grant['warehouses'];
        }
        ksort($ids, SORT_NUMERIC);
        return array_keys($ids);
    }

    /** null => all owners (including ownerless history), [] => no owners. */
    public function allowedOwnerIds(?User $user, string|array $permissions, array $warehouseIds = []): ?array
    {
        $grants = $this->matchingGrants($user, $permissions, $warehouseIds, null);
        foreach ($grants as $grant) {
            if ($grant['owner_scope'] === 'all') {
                return null;
            }
        }
        return $grants === [] ? [] : [(int) $user->getKey()];
    }

    /**
     * Filter before counting, pagination, or eager loading. Both dimensions, if
     * present on a record, must be checked in the SAME position. Supply trusted
     * SQL column names (qualified if joins are involved), never request fields.
     * A null column means the resource genuinely has no such dimension.
     */
    public function scopeRows(Builder|EloquentBuilder $query, ?User $user, string|array $permissions,
        ?string $warehouseColumn = null, ?string $ownerColumn = null): Builder|EloquentBuilder
    {
        foreach ([$warehouseColumn, $ownerColumn] as $column) {
            if ($column !== null && !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?$/D', $column)) {
                throw new InvalidArgumentException('Expected a trusted column name');
            }
        }
        if ($warehouseColumn === null && $ownerColumn === null) {
            throw new InvalidArgumentException('scopeRows requires at least one resource dimension');
        }

        $grants = $this->matchingGrants($user, $permissions, [], null);
        if ($grants === []) {
            return $query->whereRaw('1 = 0');
        }
        foreach ($grants as $grant) {
            if (($warehouseColumn === null || $grant['warehouse_scope'] === 'all') &&
                ($ownerColumn === null || $grant['owner_scope'] === 'all')) {
                return $query;
            }
        }
        // Even if one column is NULL on a row, an "own" / "selected" predicate
        // must never match it. Normal SQL equality and IN give that behavior.
        return $query->where(function ($or) use ($grants, $warehouseColumn, $ownerColumn, $user) {
            foreach ($grants as $grant) {
                $or->orWhere(function ($and) use ($grant, $warehouseColumn, $ownerColumn, $user) {
                    if ($warehouseColumn !== null && $grant['warehouse_scope'] === 'selected') {
                        $and->whereIn($warehouseColumn, array_keys($grant['warehouses']));
                    }
                    if ($ownerColumn !== null && $grant['owner_scope'] === 'own') {
                        $and->where($ownerColumn, (int) $user->getKey());
                    }
                });
            }
        });
    }

    /** No process/session cache: assignments, account changes and revocations must take effect immediately. */
    private function matchingGrants(?User $user, string|array $permissions, array $warehouseIds, ?int $ownerId): array
    {
        $keys = $this->requiredKeys($permissions);
        $needed = $this->normalizeIds($warehouseIds);
        if (!$user || !$user->exists || $keys === [] || $needed === null || ($ownerId !== null && $ownerId < 1)) {
            return [];
        }
        $uid = (int) $user->getKey();
        if ($uid < 1) {
            return [];
        }
        // Consult persisted account state. A stale in-memory user or mass-filled
        // role/verification attributes must never supply the authorization.
        $role = DB::table('users')->where('id', $uid)->whereNotNull('email_verified_at')->value('role');
        if ($role === 'admin') {
            return [['owner_scope'=>'all', 'warehouse_scope'=>'all', 'warehouses'=>[]]];
        }
        if ($role !== 'standard') {
            return [];
        }
        $qualifying = DB::table('rbac_position_permissions')
            ->select('position_id')->whereIn('permission_key', $keys)->groupBy('position_id')
            ->havingRaw('COUNT(*) = ?', [count($keys)]);

        $positions = DB::table('rbac_positions as p')
            ->join('rbac_user_positions as a', 'a.position_id', '=', 'p.id')
            ->where('a.user_id', $uid)->where('p.is_active', true)->whereIn('p.id', $qualifying)
            ->whereIn('p.warehouse_scope', ['selected', 'all'])->whereIn('p.owner_scope', ['own', 'all']);
        if ($ownerId !== null && $ownerId !== $uid) {
            $positions->where('p.owner_scope', 'all');
        }
        // Creating a new warehouse cannot be authorized by a list of existing ones.
        if (in_array('inventory.warehouses.create', $keys, true)) {
            $positions->where('p.warehouse_scope', 'all');
        }
        $rows = $positions->leftJoin('rbac_position_warehouses as w', 'w.position_id', '=', 'p.id')
            ->get(['p.id','p.owner_scope','p.warehouse_scope','w.warehouse_id']);
        $grants = [];
        foreach ($rows as $row) {
            $grants[$row->id] ??= ['owner_scope'=>$row->owner_scope, 'warehouse_scope'=>$row->warehouse_scope, 'warehouses'=>[]];
            if ($row->warehouse_id !== null) {
                $grants[$row->id]['warehouses'][(int) $row->warehouse_id] = true;
            }
        }
        $requiresWarehouse = (bool) array_filter($keys, static fn($k) => str_starts_with($k, 'inventory.'));
        return array_values(array_filter($grants, static function ($g) use ($needed, $requiresWarehouse) {
            return $g['warehouse_scope'] === 'all' ||
                ((!$requiresWarehouse || $g['warehouses'] !== []) && !array_diff_key($needed, $g['warehouses']));
        }));
    }

    /** A typo/unknown key, including in an array of valid keys, fails closed. */
    private function requiredKeys(string|array $permissions): array
    {
        $catalog = self::catalog();
        $keys = [];
        foreach ((array) $permissions as $key) {
            if (!is_string($key) || !isset($catalog[$key])) {
                return [];
            }
            $keys[$key] = true;
            foreach ($catalog[$key]['requires'] as $dependency) {
                $keys[$dependency] = true;
            }
        }
        return array_keys($keys);
    }

    /** Positive, representable integer IDs only; never turn malformed IDs into a different resource. */
    private function normalizeIds(array $ids): ?array
    {
        $result = [];
        foreach ($ids as $id) {
            if (is_string($id) && ctype_digit($id) && (string) (int) $id === $id) {
                $id = (int) $id;
            }
            if (!is_int($id) || $id < 1) {
                return null;
            }
            $result[$id] = true;
        }
        return $result;
    }
}
