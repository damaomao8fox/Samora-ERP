<?php

namespace App\Http\Controllers;

use App\Services\Inventory\InventoryReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InventoryReturnsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('is-verified-admin');
        $v = $request->validate(['kind' => ['nullable', 'in:sale,purchase'], 'document_id' => ['nullable', 'integer', 'min:1']]);
        $kind = $v['kind'] ?? 'sale';
        $docId = $v['document_id'] ?? null;
        [$doc, $table, $status, $price] = InventoryReturnService::source($kind);
        $docKey = $doc.'_id';
        $lineKey = $table.'_id';
        $head = null;
        $lines = null;
        if ($docId) {
            $head = DB::table($doc)->where($docKey, $docId)->whereNull('deleted_at')->where('creation_status', $status)->first();
            if ($head) {
                $used = DB::table('inventory_returns')->where('kind', $kind)->where('document_id', $docId)
                    ->selectRaw("$lineKey AS line_id, SUM(quantity) AS returned")->groupBy($lineKey);
                $lines = DB::table("$table as line")->join('product as p', 'line.product_id', '=', 'p.product_id')
                    ->leftJoinSub($used, 'used', "line.$lineKey", '=', 'used.line_id')
                    ->where("line.$docKey", $docId)->whereNull('line.deleted_at')
                    ->selectRaw("line.$lineKey AS line_id, p.name, line.quantity, line.unit, line.$price AS unit_price, COALESCE(used.returned,0) AS returned")
                    ->orderBy("line.$lineKey")->simplePaginate(25, ['*'], 'lines_page')->withQueryString();
            }
        }
        $recent = [];
        foreach (['sale' => '销售', 'purchase' => '采购'] as $k => $label) {
            [$h, , $st] = InventoryReturnService::source($k);
            $pk = $h.'_id';
            $recent[$k] = DB::table($h)->whereNull('deleted_at')->where('creation_status', $st)
                ->orderByDesc($pk)->limit(5)->pluck($pk);
        }
        $warehouses = DB::table('warehouses')->orderByDesc('is_default')->orderBy('name')->get(['id','name','is_default']);
        $history = DB::table('inventory_returns as r')->join('warehouses as w', 'r.warehouse_id', '=', 'w.id')
            ->select('r.*', 'w.name as warehouse_name')->orderByDesc('r.id')
            ->simplePaginate(20, ['*'], 'history_page')->withQueryString();
        return view('dashboard.inventory-returns', compact('kind', 'docId', 'head', 'lines', 'recent', 'warehouses', 'history'));
    }

    public function store(Request $request, InventoryReturnService $returns)
    {
        Gate::authorize('is-verified-admin');
        $id = $returns->post($request->all(), (int) $request->user()->getAuthIdentifier());
        return redirect()->route('inventory.returns.index', $request->only('kind','document_id'))
            ->with('return_status', "退货单 #$id 已登记。库存已过账，退款及往来账请另行核对。");
    }
}
