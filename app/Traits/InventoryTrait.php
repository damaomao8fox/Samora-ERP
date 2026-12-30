<?php

namespace App\Traits;

use App\Services\Inventory\WarehouseInventoryService;
use Illuminate\Support\Facades\DB;

/** Read-only compatibility helper. Mutations belong to TradeStockService. */
trait InventoryTrait
{
    protected function stockAvailable($product, $quantity): bool
    {
        $stock = app(WarehouseInventoryService::class);
        [$id, $units] = $stock->resolveStockItem($product->getKey(), $quantity);
        return (float)DB::table('warehouse_stocks')->where('warehouse_id', $stock->defaultWarehouseId())
            ->where('product_id', $id)->value('quantity') >= (float)$units;
    }
}
