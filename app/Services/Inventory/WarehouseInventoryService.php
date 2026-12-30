<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** One writer for warehouse balances, the legacy product total and the append-only journal. */
final class WarehouseInventoryService
{
    private const MAX = 99999999999999; // hundredths, DECIMAL(14,2)

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['quantity' => $message]);
    }

    private function units(mixed $value): int
    {
        if (is_float($value) && is_finite($value) && round($value, 2) === $value) {
            $value = number_format($value, 2, '.', '');
        }
        if ((!is_string($value) && !is_int($value)) ||
            !preg_match('/^(-?)([0-9]{1,12})(?:\.([0-9]{1,2}))?$/D', (string)$value, $m)) {
            $this->invalid('库存数量最多 12 位整数及 2 位小数。');
        }
        return ($m[1] === '-' ? -1 : 1) * ((int)$m[2] * 100 + (int)str_pad($m[3] ?? '', 2, '0'));
    }

    private function fmt(int $hundredths): string
    {
        $n = abs($hundredths);
        return ($hundredths < 0 ? '-' : '').intdiv($n, 100).'.'.str_pad((string)($n % 100), 2, '0', STR_PAD_LEFT);
    }

    public function defaultWarehouseId(): int
    {
        $id = DB::table('warehouses')->where('is_default', true)->orderBy('id')->value('id');
        if (!$id) $this->invalid('未设置默认仓库。');
        return (int)$id;
    }

    /** A converted sale/purchase unit shares its parent SKU's balance; never books both. */
    public function resolveStockItem(int $productId, mixed $lineQuantity): array
    {
        $n = $this->units($lineQuantity);
        if ($n <= 0) $this->invalid('商品数量必须大于零。');
        $p = DB::table('product')->where('product_id', $productId)->first();
        if (!$p) $this->invalid('商品不存在。');
        if ($p->base_product_id !== null) {
            $factor = (int)$p->inventory_unit_consumption;
            if ($factor < 1 || $factor > intdiv(self::MAX, $n)) $this->invalid('基础商品换算系数或数量无效。');
            $n *= $factor;
            $p = DB::table('product')->where('product_id', $p->base_product_id)->first();
        }
        $this->requireStockProduct($p);
        return [(int)$p->product_id, $this->fmt($n)];
    }

    private function requireStockProduct(?object $p): void
    {
        if (!$p || $p->base_product_id !== null || ($p->stock_applicable !== 'yes' && $p->stock_count === null)) {
            $this->invalid('请使用启用库存的商品或其基础商品。');
        }
    }

    /** Also used by the desktop fixture importer, which inserts its products after migrations. */
    public function initializeUntrackedProducts(): void
    {
        DB::table('product')->where(function ($q) {
            $q->whereNotNull('stock_count')->orWhere(fn ($q) => $q->whereNull('base_product_id')->where('stock_applicable', 'yes'));
        })->whereNotExists(fn ($q) => $q->selectRaw('1')->from('warehouse_stocks')->whereColumn('warehouse_stocks.product_id', 'product.product_id'))
          ->select('product_id')->chunkById(100, function ($rows) {
              foreach ($rows as $row) $this->initializeProduct((int)$row->product_id);
          }, 'product_id');
    }

    public function initializeProduct(int $id): void
    {
        DB::transaction(function () use ($id) {
            $p = DB::table('product')->where('product_id', $id)->lockForUpdate()->first();
            if ($p && ($p->stock_count !== null || ($p->base_product_id === null && $p->stock_applicable === 'yes'))) {
                $this->openIfMissing($p);
            }
        }, 3);
    }

    private function openIfMissing(object $p): void
    {
        if (DB::table('warehouse_stocks')->where('product_id', $p->product_id)->lockForUpdate()->first(['id'])) return;
        $warehouse = $this->defaultWarehouseId();
        $n = $this->units($p->stock_count ?? 0);
        $now = now();
        DB::table('warehouse_stocks')->insert(['warehouse_id'=>$warehouse,'product_id'=>$p->product_id,
            'quantity'=>$this->fmt($n),'created_at'=>$now,'updated_at'=>$now]);
        $this->journal($warehouse, $p->product_id, 'opening', 0, $n, '期初库存：按商品已有余额建账', null, 'product', $p->product_id, null, null);
    }

    public function receive(int $warehouseId, int $productId, mixed $quantity, string $reason, ?int $actorId=null,
                            ?string $referenceType=null, ?int $referenceId=null, ?string $operationKey=null): int
    {
        return $this->post('receive', $warehouseId, $productId, $quantity, $reason, $actorId, $referenceType, $referenceId, $operationKey);
    }

    public function issue(int $warehouseId, int $productId, mixed $quantity, string $reason, ?int $actorId=null,
                          ?string $referenceType=null, ?int $referenceId=null, ?string $operationKey=null): int
    {
        return $this->post('issue', $warehouseId, $productId, $quantity, $reason, $actorId, $referenceType, $referenceId, $operationKey);
    }

    public function transfer(int $fromWarehouseId, int $toWarehouseId, int $productId, mixed $quantity, string $reason,
                             ?int $actorId=null, ?string $operationKey=null): int
    {
        if ($fromWarehouseId === $toWarehouseId) $this->invalid('调出仓库与调入仓库不能相同。');
        return $this->post('transfer_out', $fromWarehouseId, $productId, $quantity, $reason, $actorId, 'warehouse', $toWarehouseId, $operationKey);
    }

    public function count(int $warehouseId, int $productId, mixed $actualQuantity, string $reason, ?int $actorId=null,
                          ?string $operationKey=null, mixed $expectedQuantity=null): int
    {
        return $this->post('count', $warehouseId, $productId, $actualQuantity, $reason, $actorId, null, null,
            $operationKey, $expectedQuantity === null ? null : $this->units($expectedQuantity));
    }

    private function post(string $type, int $w, int $p, mixed $value, string $reason, ?int $actor,
                          ?string $ref, ?int $refId, ?string $key, ?int $expected=null): int
    {
        $n = $this->units($value);
        $reason = trim($reason);
        if ($n < 0 || ($type !== 'count' && $n === 0)) $this->invalid('库存变动数量必须大于零，盘点实数可以为零。');
        if (!$reason || mb_strlen($reason) > 255 || ($ref !== null && mb_strlen($ref) > 64) ||
            ($key !== null && (trim($key) === '' || strlen($key) > 128))) $this->invalid('库存事由、来源或操作编号不合法。');
        $hash = hash('sha256', serialize([$type,$w,$p,$n,$reason,$actor,$ref,$refId,$expected]));
        return DB::transaction(function () use ($type,$w,$p,$n,$reason,$actor,$ref,$refId,$key,$expected,$hash) {
            // One product lock serializes all its warehouses and the mirrored aggregate.
            $product = DB::table('product')->where('product_id', $p)->lockForUpdate()->first();
            $this->requireStockProduct($product);
            if ($key !== null && ($previous = DB::table('stock_movements')->where('operation_key', $key)->lockForUpdate()->first())) {
                if ($previous->request_hash !== $hash) $this->invalid('同一操作编号不能用于不同的库存变动。');
                return (int)$previous->id;
            }
            $transfer = $type === 'transfer_out';
            $ids = $transfer ? [$w,$refId] : [$w];
            if (DB::table('warehouses')->whereIn('id', $ids)->count() !== count($ids)) $this->invalid('所选仓库不存在。');
            $this->openIfMissing($product);
            $before = $this->balance($w,$p);
            if ($expected !== null && $expected !== $before) $this->invalid('账面库存已经变化，请刷新后重新盘点。');
            $delta = match ($type) {
                'count' => $n - $before, 'issue','transfer_out' => -$n, default => $n,
            };
            $after = $before + $delta;
            if ($delta < 0 && $after < 0) $this->invalid('所选仓库库存不足，未扣减库存。');
            $total = $this->units($product->stock_count ?? 0) + ($transfer ? 0 : $delta);
            if (abs($total) > self::MAX || abs($after) > self::MAX) $this->invalid('库存数量超出范围。');
            $this->setBalance($w, $p, $before, $after);
            $id = $this->journal($w,$p,$type,$before,$after,$reason,$actor,$ref,$refId,$key,$hash);
            if ($transfer) {
                $other = $this->balance($refId,$p);
                if ($other + $n > self::MAX) $this->invalid('目标仓库库存数量超出范围。');
                $this->setBalance($refId,$p,$other,$other+$n);
                $this->journal($refId,$p,'transfer_in',$other,$other+$n,$reason,$actor,'stock_movement',$id,null,null);
            }
            DB::table('product')->where('product_id',$p)->update(['stock_count'=>$this->fmt($total),'updated_at'=>now()]);
            return $id;
        }, 5);
    }

    private function balance(int $w,int $p): int
    {
        $q = DB::table('warehouse_stocks')->where(['warehouse_id'=>$w,'product_id'=>$p]);
        $row = $q->lockForUpdate()->first();
        if ($row) return $this->units($row->quantity);
        DB::table('warehouse_stocks')->insert(['warehouse_id'=>$w,'product_id'=>$p,'quantity'=>0,'created_at'=>now(),'updated_at'=>now()]);
        return 0;
    }

    private function setBalance(int $w,int $p,int $before,int $after): void
    {
        if ($before === $after) return;
        if (DB::table('warehouse_stocks')->where(['warehouse_id'=>$w,'product_id'=>$p,'quantity'=>$this->fmt($before)])
            ->update(['quantity'=>$this->fmt($after),'updated_at'=>now()]) !== 1) {
            $this->invalid('库存刚刚发生变化，请刷新后重试。');
        }
    }

    private function journal(int $w,int $p,string $type,int $before,int $after,string $reason,?int $actor,
                             ?string $ref,?int $refId,?string $key,?string $hash): int
    {
        return DB::table('stock_movements')->insertGetId(['warehouse_id'=>$w,'product_id'=>$p,'type'=>$type,
            'quantity'=>$this->fmt(abs($after-$before)),'delta'=>$this->fmt($after-$before),'before_quantity'=>$this->fmt($before),
            'after_quantity'=>$this->fmt($after),'reason'=>$reason,'reference_type'=>$ref,'reference_id'=>$refId,
            'operation_key'=>$key,'request_hash'=>$hash,'actor_id'=>$actor,'created_at'=>now()]);
    }

    /** Legacy document posting; service lines with no stock tracking have no movement. */
    public function postLine(object $line, string $kind, bool $reverse=false, ?string $quantity=null): ?int
    {
        $p = $line->product;
        if (!$p) $this->invalid('原单商品不存在。');
        if ($p->base_product_id === null && $p->stock_applicable !== 'yes' && $p->stock_count === null) return null;
        [$id,$qty] = $this->resolveStockItem($p->product_id, $quantity ?? $line->quantity);
        $receive = ($kind === 'purchase') !== $reverse;
        $reason = ($kind === 'purchase' ? '采购' : '销售').($reverse ? '撤销' : '').($receive ? '入库' : '出库');
        $ref = $kind.'_item';
        return $this->{$receive ? 'receive' : 'issue'}($this->defaultWarehouseId(),$id,$qty,$reason,auth()->id(),
            $ref,$line->getKey(),$reverse ? 'cancel:'.$ref.':'.$line->getKey() : null);
    }
}
