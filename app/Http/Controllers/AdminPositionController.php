<?php

namespace App\Http\Controllers;

use App\Services\Authorization\PositionAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPositionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'isAdmin', 'can:is-verified-admin']);
    }

    public function index(Request $request)
    {
        Gate::authorize('is-verified-admin');
        $positions = DB::table('rbac_positions')->orderBy('name')->get();
        $warehouses = DB::table('warehouses')->orderBy('name')->get(['id', 'name', 'code']);
        $members = DB::table('users')->where('role', 'standard')->orderBy('name')->orderBy('id')
            ->simplePaginate(20, ['id', 'name', 'email'], 'page')->withQueryString();
        $grants = DB::table('rbac_position_permissions')->get()->groupBy('position_id');
        $locations = DB::table('rbac_position_warehouses')->get()->groupBy('position_id');
        $position = null;
        if ($request->filled('edit')) {
            $id = filter_var($request->query('edit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $position = $id ? $positions->firstWhere('id', $id) : null;
            abort_unless($position, 404);
        }
        $member = null;
        if ($request->filled('member')) {
            $id = filter_var($request->query('member'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $member = $id ? DB::table('users')->where('id', $id)->where('role', 'standard')
                ->first(['id', 'name', 'email']) : null;
            abort_unless($member, 404);
        }
        $ids = $members->pluck('id')->all();
        if ($member) {
            $ids[] = $member->id;
        }
        $assignments = DB::table('rbac_user_positions')->whereIn('user_id', $ids)->get()->groupBy('user_id');

        return response()->view('dashboard.positions', [
            'positions' => $positions, 'warehouses' => $warehouses, 'members' => $members,
            'grants' => $grants, 'locations' => $locations, 'assignments' => $assignments,
            'position' => $position, 'member' => $member, 'catalog' => PositionAccess::catalog(),
        ], 200, ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'same-origin']);
    }

    public function store(Request $request)
    {
        Gate::authorize('is-verified-admin');
        return $this->savePosition($request, null);
    }

    public function update(Request $request, int $position)
    {
        Gate::authorize('is-verified-admin');
        return $this->savePosition($request, $position);
    }

    private function savePosition(Request $request, ?int $positionId)
    {
        $catalog = PositionAccess::catalog();
        $id = DB::transaction(function () use ($request, $positionId, $catalog) {
            $current = $positionId === null ? null : DB::table('rbac_positions')->where('id', $positionId)->lockForUpdate()->first();
            if ($positionId !== null) {
                abort_unless($current, 404);
            }
            $unique = Rule::unique('rbac_positions', 'name');
            if ($current) {
                $unique->ignore($current->id);
            }
            $data = $request->validate([
                'name' => ['required', 'string', 'max:100', $unique],
                'description' => ['nullable', 'string', 'max:500'],
                'is_active' => ['sometimes', 'boolean'],
                'owner_scope' => ['required', Rule::in(['own', 'all'])],
                'warehouse_scope' => ['required', Rule::in(['selected', 'all'])],
                'permissions' => ['sometimes', 'array', 'list', 'max:'.count($catalog)],
                'permissions.*' => ['bail', 'required', 'string', 'distinct', Rule::in(array_keys($catalog))],
                'warehouse_ids' => ['sometimes', 'array', 'list'],
                'warehouse_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
            ], [
                'name.required' => '请填写岗位名称。', 'name.unique' => '岗位名称已存在。',
                'name.max' => '岗位名称最多 100 个字符。', 'description.max' => '岗位说明最多 500 个字符。',
                'owner_scope.*' => '请选择有效的单据数据范围。', 'warehouse_scope.*' => '请选择有效的仓库范围。',
                'permissions.*' => '菜单或操作选项无效，请重新选择。', 'warehouse_ids.*' => '仓库选项无效，请重新选择。',
                'is_active.*' => '岗位状态无效。',
            ]);
            $permissions = $data['permissions'] ?? [];
            foreach ($permissions as $key) {
                foreach ($catalog[$key]['requires'] as $menu) {
                    if (!in_array($menu, $permissions, true)) {
                        throw ValidationException::withMessages(['permissions' =>
                            '“'.$catalog[$key]['label'].'”还需要勾选“'.$catalog[$menu]['label'].'”。']);
                    }
                }
            }
            if (in_array('inventory.warehouses.create', $permissions, true) && $data['warehouse_scope'] !== 'all') {
                throw ValidationException::withMessages(['warehouse_scope' => '允许新建仓库时，仓库范围必须为“全部仓库”。']);
            }
            $warehouseIds = array_map('intval', $data['warehouse_ids'] ?? []);
            $this->assertIds('warehouses', $warehouseIds, 'warehouse_ids', '所选仓库已不存在，请刷新。');
            // An empty selected scope grants no warehouses. Never infer "all" from an empty selection.
            $attrs = [
                'name' => $data['name'], 'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? ($current->is_active ?? true)),
                'owner_scope' => $data['owner_scope'], 'warehouse_scope' => $data['warehouse_scope'],
                'updated_at' => now(),
            ];
            if ($current) {
                $id = (int) $current->id;
                DB::table('rbac_positions')->where('id', $id)->update($attrs);
            } else {
                $id = DB::table('rbac_positions')->insertGetId($attrs + ['created_at' => now()]);
            }
            $this->replaceLinks('rbac_position_permissions', 'position_id', $id, 'permission_key', $permissions);
            $this->replaceLinks('rbac_position_warehouses', 'position_id', $id, 'warehouse_id',
                $data['warehouse_scope'] === 'selected' ? $warehouseIds : []);
            return $id;
        }, 3);
        return redirect()->route('positions.index', ['edit' => $id])->with('positions_status', '岗位权限已保存。');
    }

    public function assign(Request $request)
    {
        Gate::authorize('is-verified-admin');
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'position_ids' => ['sometimes', 'array', 'list'],
            'position_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
        ], ['user_id.*' => '请选择普通账户。', 'position_ids.*' => '岗位选项无效，请重新选择。']);
        $userId = (int) $data['user_id'];
        $ids = array_map('intval', $data['position_ids'] ?? []);
        DB::transaction(function () use ($request, $userId, $ids) {
            $target = DB::table('users')->where('id', $userId)->lockForUpdate()->first(['id', 'role']);
            if (!$target || $target->role !== 'standard' || (int) $request->user()->id === $userId) {
                throw ValidationException::withMessages(['user_id' => '只能为其他普通账户分配岗位。']);
            }
            $this->assertIds('rbac_positions', $ids, 'position_ids', '请选择存在且启用的岗位。', true);
            $this->replaceLinks('rbac_user_positions', 'user_id', $userId, 'position_id', $ids);
        }, 3);
        return redirect()->route('positions.index', ['member' => $userId])->with('positions_status',
            $ids ? '账户岗位已保存。' : '已撤销此账户的所有岗位；账户仍然保留。');
    }

    private function assertIds(string $table, array $ids, string $field, string $message, bool $activeOnly = false): void
    {
        if (!$ids) {
            return;
        }
        $q = DB::table($table)->whereIntegerInRaw('id', $ids);
        if ($activeOnly) {
            $q->where('is_active', true);
        }
        if ($q->orderBy('id')->lockForUpdate()->get(['id'])->count() !== count($ids)) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function replaceLinks(string $table, string $parentKey, int $id, string $childKey, array $values): void
    {
        DB::table($table)->where($parentKey, $id)->delete();
        // Bound per-statement parameters so SQLite supports larger selections.
        foreach (array_chunk($values, 200) as $chunk) {
            DB::table($table)->insert(array_map(fn ($v) => [$parentKey => $id, $childKey => $v], $chunk));
        }
    }
}
