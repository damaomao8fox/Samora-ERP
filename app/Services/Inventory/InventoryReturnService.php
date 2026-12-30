<?php

namespace App\Services\Inventory;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class InventoryReturnService
{
    public function __construct(private WarehouseInventoryService $inventory) {}

    public static function source(string $kind): array
    {
        return match ($kind) {
            'sale' => ['sale_invoice', 'sale_invoice_item', 'closed', 'price_per_unit'],
            'purchase' => ['purchase', 'purchase_item', 'created', 'purchase_price_per_unit'],
            default => throw ValidationException::withMessages(['kind' => '请选择销售或采购退货。']),
        };
    }

    public static function documentHasReturns(string $kind, int $doc): bool
    {
        return DB::table('inventory_returns')->where('kind', $kind)->where('document_id', $doc)->exists();
    }

    /** Validate scale before converting. 14,2 fits safely in signed 64-bit cents. */
    private static function hundredths($value): int
    {
        return (int) round((float) $value * 100);
    }

    private function replay(object $row, array $v, int $actor): int
    {
        [, $table] = self::source($v['kind']);
        $key = $table.'_id';
        if ($row->kind !== $v['kind'] || (int) $row->document_id !== (int) $v['document_id']
            || (int) $row->$key !== (int) $v['line_id'] || (int) $row->warehouse_id !== (int) $v['warehouse_id']
            || (int) $row->actor_id !== $actor || $row->reason !== $v['reason']
            || self::hundredths($row->quantity) !== self::hundredths($v['quantity'])) {
            throw ValidationException::withMessages(['operation_key' => '此提交编号已用于另一笔业务，请刷新原单后重试。']);
        }
        return (int) $row->id;
    }

    public function post(array $input, int $actor): int
    {
        $v = Validator::make($input, [
            'kind' => ['required', 'in:sale,purchase'],
            'document_id' => ['required', 'integer', 'min:1'], 'line_id' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['bail', 'required', 'numeric', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D', 'gt:0'],
            'reason' => ['required', 'string', 'max:200'], 'operation_key' => ['required', 'uuid'],
        ], ['quantity.regex' => '退货数量最多保留两位小数。', 'quantity.gt' => '退货数量必须大于零。'])->validate();
        $v['reason'] = trim($v['reason']);
        $v['operation_key'] = strtolower($v['operation_key']);
        [$doc, $table, $status, $price] = self::source($v['kind']);
        $docKey = $doc.'_id';
        $lineKey = $table.'_id';
        try {
            return DB::transaction(function () use ($v, $actor, $doc, $table, $status, $price, $docKey, $lineKey) {
                // Serialize all returns for a source document before reading aggregate quantities.
                $head = DB::table($doc)->where($docKey, $v['document_id'])->whereNull('deleted_at')->lockForUpdate()->first();
                if (! $head || $head->creation_status !== $status) {
                    throw ValidationException::withMessages(['document_id' => '只能对已完成且未删除的原单登记退货。']);
                }
                $line = DB::table($table)->where($lineKey, $v['line_id'])->where($docKey, $v['document_id'])
                    ->whereNull('deleted_at')->lockForUpdate()->first();
                if (! $line) {
                    throw ValidationException::withMessages(['line_id' => '未找到此原单中的商品明细。']);
                }
                $prior = DB::table('inventory_returns')->where('operation_key', $v['operation_key'])->first();
                if ($prior) {
                    return $this->replay($prior, $v, $actor);
                }
                if (! DB::table('warehouses')->where('id', $v['warehouse_id'])->exists()) {
                    throw ValidationException::withMessages(['warehouse_id' => '请选择有效的收货或发货仓库。']);
                }
                $used = DB::table('inventory_returns')->where($lineKey, $line->$lineKey)->sum('quantity');
                if (self::hundredths($v['quantity']) > self::hundredths($line->quantity) - self::hundredths($used)) {
                    throw ValidationException::withMessages(['quantity' => '超过该原单明细的剩余可退数量。']);
                }
                $product = DB::table('product')->where('product_id', $line->product_id)->lockForUpdate()->first();
                if (! $product) {
                    throw ValidationException::withMessages(['line_id' => '原单商品不存在，不能登记库存退货。']);
                }
                [$stockProduct, $stockQty] = $this->inventory->resolveStockItem($line->product_id, $v['quantity']);
                // New source documents have a line-level ledger. Refuse a return if the SKU or
                // conversion factor has since changed (or if only part of a legacy line was journaled).
                $journal = DB::table('stock_movements')->where('reference_type', $v['kind'].'_item')
                    ->where('reference_id', $line->$lineKey)->selectRaw('product_id, SUM(delta) AS net')
                    ->groupBy('product_id')->get();
                if ($journal->isNotEmpty()) {
                    [, $expected] = $this->inventory->resolveStockItem($line->product_id, $line->quantity);
                    $signed = ($v['kind'] === 'sale' ? -1 : 1) * self::hundredths($expected);
                    if ($journal->count() !== 1 || (int) $journal[0]->product_id !== $stockProduct
                        || self::hundredths($journal[0]->net) !== $signed) {
                        throw ValidationException::withMessages(['line_id' => '原单库存流水与当前商品换算不一致，请先人工核对，不会过账。']);
                    }
                } elseif ($used > 0) {
                    // Legacy documents lack source postings. Subsequent returns must still use
                    // the same base product and conversion as the first successful return.
                    $first = DB::table('inventory_returns as r')->join('stock_movements as m', function ($join) {
                        $join->on('r.id', '=', 'm.reference_id')->where('m.reference_type', '=', 'inventory_return');
                    })->where("r.$lineKey", $line->$lineKey)->orderBy('r.id')
                        ->first(['m.product_id', 'm.quantity as stock_qty', 'r.quantity']);
                    if (! $first) {
                        throw ValidationException::withMessages(['line_id' => '历史退货库存流水缺失，不会重复过账。']);
                    }
                    [, $sameUnits] = $this->inventory->resolveStockItem($line->product_id, $first->quantity);
                    if ((int) $first->product_id !== $stockProduct || self::hundredths($first->stock_qty) !== self::hundredths($sameUnits)) {
                        throw ValidationException::withMessages(['line_id' => '商品的换算已与已有退货记录不同，请先人工核对。']);
                    }
                }
                $id = DB::table('inventory_returns')->insertGetId([
                    'kind' => $v['kind'], 'document_id' => $v['document_id'], $lineKey => $line->$lineKey,
                    'product_id' => $line->product_id, 'warehouse_id' => $v['warehouse_id'],
                    'original_quantity' => $line->quantity, 'quantity' => $v['quantity'], 'unit_price' => $line->$price,
                    'product_name' => $product->name, 'unit' => $line->unit, 'actor_id' => $actor,
                    'reason' => $v['reason'], 'operation_key' => $v['operation_key'], 'created_at' => now(),
                ]);
                $sale = $v['kind'] === 'sale';
                $reason = ($sale ? '销售退货' : '采购退货')." #{$id}（原单 #".$v['document_id'].'）';
                $move = $sale ? 'receive' : 'issue';
                $this->inventory->$move((int) $v['warehouse_id'], $stockProduct, $stockQty, $reason, $actor,
                    'inventory_return', $id, 'return:'.$v['operation_key']);
                return $id;
            }, 5);
        } catch (UniqueConstraintViolationException $e) {
            // Handles two different document locks receiving the same client-generated key.
            $prior = DB::table('inventory_returns')->where('operation_key', $v['operation_key'])->first();
            if (! $prior) {
                throw $e;
            }
            return $this->replay($prior, $v, $actor);
        }
    }
}
