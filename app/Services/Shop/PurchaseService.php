<?php

namespace App\Services\Shop;

use App\Services\Inventory\TradeStockService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Purchase\Purchase;

class PurchaseService
{
    /**
     * Get paginated list of purchases
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginatedPurchases(int $perPage = 5): LengthAwarePaginator
    {
        return Purchase::orderBy('purchase_id', 'DESC')->paginate($perPage);
    }

    /**
     * Create a new purchase
     *
     * @param array $data
     * @return Purchase
     */
    public function createPurchase(array $data): void // Todo
    {
        // Todo
    }

    /**
     * Check if a purchase can be deleted.
     *
     * @param int $purchase_id
     * @return bool
     */
    public function canDeletePurchase(int $purchase_id): bool
    {
        return app(TradeStockService::class)->canEditDocument('purchase', $purchase_id);
    }

    /**
     * Delete purchase
     *
     * @param int $purchase_id
     * @return void
     */
    public function deletePurchase(int $purchase_id): void
    {
        app(TradeStockService::class)->removeDocument('purchase', $purchase_id);
    }
}
