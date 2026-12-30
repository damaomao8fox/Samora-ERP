<?php

namespace App\Http\Controllers;

use App\Services\Authorization\PositionAccess;
use App\Services\Inventory\InventoryReturnService;
use App\Services\Inventory\WarehouseInventoryService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryReturnsController extends Controller
{
    private const MENU = 'inventory.returns.view';
    private const WRITE = [self::MENU, 'inventory.returns.create'];

    public function __construct(private readonly PositionAccess $access, private readonly WarehouseInventoryService $stock) {}

    // Original sale/purchase lines are booked in the default warehouse by TradeStockService.
    // Require one position covering that source AND the actual return warehouse AND document owner.
    private function documents(string $kind, ?array $owners): Builder
    {
        [$table, , $status] = InventoryReturnService::source($kind);
        return DB::table($table)->whereNull('deleted_at')->where('creation_status', $status)
            ->when($owners !== null, fn ($q) => $q->whereIn('creator_id', $owners));
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($this->access->allows($user, self::MENU), 403);
        $v = $request->validate(['kind' => ['nullable', 'in:sale,purchase'], 'document_id' => ['nullable', 'integer', 'min:1'],
            'warehouse_id' => ['nullable', 'integer', 'min:1']]);
        $default = $this->stock->defaultWarehouseId();
        $admin = $user->role === 'admin';
        $ids = $this->access->allowedWarehouseIds($user, self::MENU, null, [$default]);
        $warehouses = DB::table('warehouses')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderByDesc('is_default')->orderBy('name')->get(['id','name','is_default']);
        $warehouseId = (int) ($v['warehouse_id'] ?? $default);
        abort_unless($warehouses->contains('id', $warehouseId), 403);
        $warehouse = $warehouses->firstWhere('id', $warehouseId);
        $owners = $this->access->allowedOwnerIds($user, self::MENU, [$default, $warehouseId]);
        $canViewStock = $this->access->allows($user, 'inventory.warehouses.view');
        $kind = $v['kind'] ?? 'sale';
        $docId = $v['document_id'] ?? null;
        [$doc, $table, , $price] = InventoryReturnService::source($kind);
        $docKey = $doc.'_id';
        $lineKey = $table.'_id';
        $head = $lines = null;
        $canPost = false;
        if ($docId) {
            $head = $this->documents($kind, $owners)->where($docKey, $docId)->first([$docKey, 'creator_id']);
            if ($head) {
                $writeOwners = $this->access->allowedOwnerIds($user, self::WRITE, [$default, $warehouseId]);
                $canPost = $writeOwners === null || ($head->creator_id !== null && in_array((int) $head->creator_id, $writeOwners, true));
                // Do not disclose quantities already returned at another warehouse to a staff account.
                $used = DB::table('inventory_returns')->where('kind', $kind)->where('document_id', $docId)
                    ->when(! $admin, fn ($q) => $q->where('warehouse_id', $warehouseId))
                    ->selectRaw("$lineKey AS line_id, SUM(quantity) AS returned")->groupBy($lineKey);
                $lines = DB::table("$table as line")->join('product as p', 'line.product_id', '=', 'p.product_id')
                    ->leftJoinSub($used, 'used', "line.$lineKey", '=', 'used.line_id')
                    ->where("line.$docKey", $docId)->whereNull('line.deleted_at')
                    ->selectRaw("line.$lineKey AS line_id, p.name, line.quantity, line.unit, line.$price AS unit_price, COALESCE(used.returned,0) AS returned")
                    ->orderBy("line.$lineKey")->simplePaginate(25, ['*'], 'lines_page')->withQueryString();
            }
        }
        $recent = [];
        foreach (['sale', 'purchase'] as $k) {
            [$h] = InventoryReturnService::source($k);
            $pk = $h.'_id';
            $recent[$k] = $this->documents($k, $owners)->orderByDesc($pk)->limit(5)->pluck($pk);
        }
        $history = DB::table('inventory_returns as r')->join('warehouses as w', 'r.warehouse_id', '=', 'w.id');
        if (! $admin) {
            $history->where('r.warehouse_id', $warehouseId)->where(function ($q) use ($owners) {
                foreach (['sale', 'purchase'] as $kind) {
                    [$doc] = InventoryReturnService::source($kind);
                    $q->orWhere(function ($branch) use ($kind, $owners, $doc) {
                        $branch->where('r.kind', $kind)->whereIn('r.document_id', $this->documents($kind, $owners)->select($doc.'_id'));
                    });
                }
            });
        }
        $history = $history->select('r.*', 'w.name as warehouse_name')->orderByDesc('r.id')
            ->simplePaginate(20, ['*'], 'history_page')->withQueryString();
        return view('dashboard.inventory-returns', compact('kind', 'docId', 'head', 'lines', 'recent', 'warehouses', 'warehouse',
            'history', 'canPost', 'admin', 'canViewStock'));
    }

    public function store(Request $request, InventoryReturnService $returns)
    {
        $user = $request->user();
        abort_unless($this->access->allows($user, self::WRITE), 403);
        $v = $request->validate(['kind' => ['required', 'in:sale,purchase'], 'document_id' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['required', 'integer', 'min:1']]);
        $id = DB::transaction(function () use ($user, $v, $request, $returns) {
            [$doc] = InventoryReturnService::source($v['kind']);
            $owners = $this->access->allowedOwnerIds($user, self::WRITE, [$this->stock->defaultWarehouseId(), (int) $v['warehouse_id']]);
            abort_if($owners === [], 403);
            $source = $this->documents($v['kind'], $owners)->where($doc.'_id', $v['document_id'])
                ->lockForUpdate()->first([$doc.'_id']);
            if ($owners !== null || $user->role !== 'admin') {
                abort_unless($source, 403);
            }
            // The service rechecks line-to-document membership, cumulative quantity and actual warehouse at posting.
            return $returns->post($request->all(), (int) $user->getAuthIdentifier());
        }, 5);
        return redirect()->route('inventory.returns.index', $request->only('kind','document_id','warehouse_id'))
            ->with('return_status', "退货单 #$id 已登记。库存已过账；退款及财务冲销请另行核对。");
    }
}
