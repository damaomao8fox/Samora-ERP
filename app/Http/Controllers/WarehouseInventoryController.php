<?php

namespace App\Http\Controllers;

use App\Services\Authorization\PositionAccess;
use App\Services\Inventory\WarehouseInventoryService;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseInventoryController extends Controller
{
    private const TYPES = [
        'opening' => '期初结存', 'receive' => '入库', 'issue' => '出库',
        'transfer_out' => '调拨转出', 'transfer_in' => '调拨转入', 'count' => '实物盘点',
    ];

    private const MENU = 'inventory.warehouses.view';
    private const MODES = ['receive' => '入库', 'issue' => '出库', 'transfer' => '调拨', 'count' => '盘点'];

    public function __construct(private readonly PositionAccess $access)
    {
        $this->middleware(['auth', 'verified']);
    }

    public function index(Request $request, WarehouseInventoryService $inventory): View
    {
        $user = $request->user();
        abort_unless($this->access->allows($user, self::MENU), 403);
        $ids = $this->access->allowedWarehouseIds($user, self::MENU);
        $warehouses = DB::table('warehouses')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderByDesc('is_default')->orderBy('code')->get(['id', 'name', 'code', 'is_default']);
        $warehouseId = $request->filled('warehouse_id') ? $request->integer('warehouse_id') : (int) $warehouses->first()?->id;
        $warehouse = $warehouses->firstWhere('id', $warehouseId);
        abort_unless($warehouse, 404);
        $admin = $user->role === 'admin';
        $canManageWarehouse = $this->access->allows($user, [self::MENU, 'inventory.warehouses.create']);
        $default = $inventory->defaultWarehouseId();
        $canViewReturns = $this->access->allows($user, 'inventory.returns.view', [$default]);
        $modes = array_filter(self::MODES,
            fn ($k) => $this->access->allows($user, [self::MENU, 'inventory.'.$k], [$warehouseId], (int) $user->id), ARRAY_FILTER_USE_KEY);
        $mode = $request->query('mode');
        abort_if(is_string($mode) && isset(self::MODES[$mode]) && ! isset($modes[$mode]), 403);
        $transferIds = isset($modes['transfer'])
            ? $this->access->allowedWarehouseIds($user, [self::MENU, 'inventory.transfer'], (int) $user->id, [$warehouseId]) : [];
        $transferTargets = $warehouses->filter(fn ($w) => (int) $w->id !== $warehouseId
            && ($transferIds === null || in_array((int) $w->id, $transferIds, true)));
        $keyword = mb_substr(trim(is_string($request->query('q')) ? $request->query('q') : ''), 0, 100);
        $type = is_string($request->query('type')) ? $request->query('type') : '';
        $type = array_key_exists($type, self::TYPES) ? $type : '';
        $visibleIds = $this->access->allowedWarehouseIds($user, self::MENU, null, [$warehouseId]);
        $productQuery = $this->stockProducts($warehouseId, $admin, $visibleIds, $default);
        $selected = $request->filled('item') ? (clone $productQuery)->where('p.product_id', $request->integer('item'))->first() : null;
        $products = $productQuery->when($keyword !== '', function (Builder $query) use ($keyword) {
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('p.name', 'like', '%'.$keyword.'%');
                if (ctype_digit($keyword)) {
                    $q->orWhere('p.product_id', $keyword);
                }
            });
        })->orderBy('p.name')->orderBy('p.product_id')->paginate(12, ['*'], 'stock_page')->withQueryString();

        $movements = DB::table('stock_movements as m')
            ->leftJoin('product as p', 'p.product_id', '=', 'm.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.actor_id')
            ->where('m.warehouse_id', $warehouseId)
            ->when($type !== '', fn (Builder $q) => $q->where('m.type', $type))
            ->when($keyword !== '', function (Builder $q) use ($keyword) {
                $q->where(function (Builder $q) use ($keyword) {
                    $q->where('p.name', 'like', '%'.$keyword.'%');
                    if (ctype_digit($keyword)) {
                        $q->orWhere('m.product_id', $keyword);
                    }
                });
            })
            ->select('m.id', 'm.created_at', 'm.warehouse_id', 'm.product_id', 'm.type', 'm.actor_id',
                'm.before_quantity', 'm.delta', 'm.after_quantity', 'p.name as product_name', 'u.name as actor_name')
            ->when($admin, fn ($q) => $q->addSelect('m.reason', 'm.reference_type', 'm.reference_id'),
                fn ($q) => $q->selectRaw('CASE WHEN m.reference_type IS NULL THEN m.reason ELSE NULL END AS reason'));
        $movements = $this->access->scopeRows($movements, $user, self::MENU, 'm.warehouse_id', 'm.actor_id')
            ->orderByDesc('m.id')->paginate(15, ['*'], 'ledger_page')->withQueryString();
        $types = self::TYPES;
        return view('dashboard.warehouse-inventory', compact(
            'warehouses', 'warehouse', 'keyword', 'type', 'products', 'movements', 'selected', 'types', 'admin', 'modes', 'canManageWarehouse', 'canViewReturns', 'transferTargets'
        ));
    }

    private function stockProducts(int $warehouseId, bool $admin, ?array $visibleIds, int $default): Builder
    {
        return DB::table('product as p')
            ->leftJoin('warehouse_stocks as s', function ($join) use ($warehouseId) {
                $join->on('s.product_id', '=', 'p.product_id')->where('s.warehouse_id', '=', $warehouseId);
            })
            ->whereNull('p.base_product_id')->where(fn (Builder $q) => $q->where('p.stock_applicable', 'yes')->orWhereNotNull('p.stock_count'))
            // SKU masters have no warehouse ID. Show those linked to an authorized stock row.
            // Uninitialized legacy items post their opening balance to MAIN; require MAIN for them.
            ->when($visibleIds !== null, function (Builder $q) use ($visibleIds, $default) {
                $q->where(function (Builder $eligible) use ($visibleIds, $default) {
                    $stockRows = fn (Builder $s) => $s->selectRaw('1')->from('warehouse_stocks as existing')
                        ->whereColumn('existing.product_id', 'p.product_id');
                    $eligible->whereExists(fn ($s) => $stockRows($s)->whereIn('existing.warehouse_id', $visibleIds));
                    if (in_array($default, $visibleIds, true)) {
                        $eligible->orWhereNotExists($stockRows);
                    }
                });
            })
            ->select('p.product_id', 'p.name', 'p.inventory_unit')->when($admin, fn ($q) => $q->addSelect('p.stock_count'))
            ->selectRaw('COALESCE(s.quantity, 0) as warehouse_quantity');
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        abort_unless($this->access->allows($request->user(), [self::MENU, 'inventory.warehouses.create']), 403);
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $fields = $request->validate([
            'code' => ['bail', 'required', 'string', 'regex:/\A[A-Z0-9][A-Z0-9_-]{0,31}\z/', 'unique:warehouses,code'],
            'name' => ['bail', 'required', 'string', 'max:80'],
        ], [
            'code.required' => '请填写仓库编码。', 'code.string' => '仓库编码无效。',
            'code.regex' => '仓库编码限 1 至 32 个字母、数字、连字符或下划线，首位为字母或数字。',
            'code.unique' => '此仓库编码已存在，请使用其他编码。', 'name.required' => '请填写仓库名称。',
            'name.string' => '仓库名称无效。', 'name.max' => '仓库名称不能超过 80 个字符。',
        ]);
        try {
            $id = DB::table('warehouses')->insertGetId($fields + ['is_default' => false, 'created_at' => now(), 'updated_at' => now()]);
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['code' => '此仓库编码已存在，请使用其他编码。']);
        }
        return redirect()->route('inventory.warehouses', ['warehouse_id' => $id])->with('inventory_status', '仓库已建立，尚未录入的商品结存为 0。');
    }

    public function postMovement(Request $request, WarehouseInventoryService $inventory): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->allows($user, self::MENU), 403);
        $kind = $request->input('kind');
        if (! is_string($kind) || ! isset(self::MODES[$kind])) {
            throw ValidationException::withMessages(['kind' => '请选择有效的库存操作。']);
        }
        $ids = [$request->integer('warehouse_id')];
        if ($kind === 'transfer') {
            $ids[] = $request->integer('to_warehouse_id');
        }
        // Require a single effective position for the menu, action and both ends of a transfer.
        abort_unless($this->access->allows($user, [self::MENU, 'inventory.'.$kind], $ids, (int) $user->id), 403);
        $productId = $request->integer('product_id');
        if ($user->role !== 'admin') {
            $eligibleIds = $this->access->allowedWarehouseIds($user, [self::MENU, 'inventory.'.$kind], (int) $user->id, $ids);
            abort_unless($this->stockProducts($ids[0], false, $eligibleIds, $inventory->defaultWarehouseId())
                ->where('p.product_id', $productId)->exists(), 403);
        }
        $fields = $request->validate([
            'warehouse_id' => ['bail', 'required', 'integer', 'exists:warehouses,id'],
            'product_id' => ['bail', 'required', 'integer', Rule::exists('product', 'product_id')->whereNull('base_product_id')->where(fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('stock_applicable', 'yes')->orWhereNotNull('stock_count')))],
            'kind' => ['required', Rule::in(['receive', 'issue', 'transfer', 'count'])],
            'quantity' => ['bail', 'required', 'numeric', 'decimal:0,2', $kind === 'count' ? 'min:0' : 'min:0.01', 'max:999999999999.99'],
            'to_warehouse_id' => ['exclude_unless:kind,transfer', 'bail', 'required', 'integer', 'different:warehouse_id', 'exists:warehouses,id'],
            'expected_quantity' => ['exclude_unless:kind,count', 'bail', 'required', 'numeric', 'decimal:0,2', 'between:-999999999999.99,999999999999.99'],
            'reason' => ['bail', 'required', 'string', 'max:200'],
            'operation_key' => ['bail', 'required', 'uuid'],
        ], [
            'warehouse_id.*' => '请选择有效的作业仓库。', 'product_id.*' => '请选择参与库存核算的独立商品或基础商品。',
            'kind.*' => '请选择有效的库存操作。', 'quantity.*' => $kind === 'count' ? '实盘数量不能小于 0，最多 12 位整数、2 位小数。' : '出入库及调拨数量须大于 0，最多 12 位整数、2 位小数。',
            'to_warehouse_id.different' => '调出仓与调入仓不能相同。', 'to_warehouse_id.*' => '调拨时请选择有效的调入仓。',
            'expected_quantity.*' => '盘点前请刷新商品账面数后重试。', 'reason.*' => '请填写不超过 200 字的业务事由。',
            'operation_key.*' => '操作凭证无效，请重新打开商品作业表单。',
        ]);
        $warehouse = (int) $fields['warehouse_id'];
        $product = (int) $fields['product_id'];
        $quantity = $fields['quantity'];
        $reason = $fields['reason'];
        $actor = $request->user()->getAuthIdentifier();
        $key = 'manual:'.$fields['operation_key'];

        $movement = match ($kind) {
            'receive' => $inventory->receive($warehouse, $product, $quantity, $reason, $actor, null, null, $key),
            'issue' => $inventory->issue($warehouse, $product, $quantity, $reason, $actor, null, null, $key),
            'transfer' => $inventory->transfer($warehouse, (int) $fields['to_warehouse_id'], $product, $quantity, $reason, $actor, $key),
            'count' => $inventory->count($warehouse, $product, $quantity, $reason, $actor, $key, $fields['expected_quantity']),
        };
        return redirect()->route('inventory.warehouses', ['warehouse_id' => $warehouse, 'item' => $product])
            ->with('inventory_status', '已记账，库存流水号 #'.$movement.'。');
    }
}
