<?php

namespace App\Services\Shop;

use App\Services\Inventory\TradeStockService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\SaleInvoice\SaleInvoice;

class SaleInvoiceService
{
    /**
     * Get paginated list of sale invoices
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginatedSaleInvoices(int $perPage = 5): LengthAwarePaginator
    {
        return SaleInvoice::orderBy('sale_invoice_id', 'DESC')->paginate($perPage);
    }

    /**
     * Create a new sale invoice
     *
     * @param array $data
     * @return SaleInvoice
     */
    public function createSaleInvoice(array $data): void // Todo
    {
        // Todo
    }

    /**
     * Check if a sale invoice can be deleted.
     *
     * @param int $sale_invoice_id
     * @return bool
     */
    public function canDeleteSaleInvoice(int $sale_invoice_id): bool
    {
        return app(TradeStockService::class)->canEditDocument('sale', $sale_invoice_id);
    }

    /**
     * Delete sale invoice
     *
     * @param int $sale_invoice_id
     * @return void
     */
    public function deleteSaleInvoice(int $sale_invoice_id): void
    {
        app(TradeStockService::class)->removeDocument('sale', $sale_invoice_id);
    }
}
