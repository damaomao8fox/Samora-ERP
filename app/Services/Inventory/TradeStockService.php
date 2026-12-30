<?php

namespace App\Services\Inventory;

use App\Models\Product\Product;
use App\Models\Purchase\Purchase;
use App\Models\Purchase\PurchaseItem;
use App\Models\SaleInvoice\SaleInvoice;
use App\Models\SaleInvoice\SaleInvoiceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** The business document and its warehouse posting always commit or roll back together. */
final class TradeStockService
{
    public function __construct(private WarehouseInventoryService $stock) {}

    private function isDraft(string $kind, object $doc): bool
    {
        if ($doc->creation_status === 'progress') return true;
        // Older open cafe tickets did not populate creation_status.
        return $kind === 'sale' && $doc->creation_status === null && $doc->seat_table_booking_id &&
            $doc->payment_status === 'pending' && $doc->seatTableBooking?->status === 'open';
    }

    public function canEditDocument(string $kind, int $id): bool
    {
        $doc = ($kind === 'sale' ? SaleInvoice::query() : Purchase::query())->find($id);
        return $doc !== null && $this->isDraft($kind, $doc) && !InventoryReturnService::documentHasReturns($kind, $id);
    }

    private function lockDocument(string $kind, int $id): object
    {
        Gate::authorize('is-verified-admin');
        $doc = ($kind === 'sale' ? SaleInvoice::query() : Purchase::query())->lockForUpdate()->findOrFail($id);
        // Early cafe builds left creation_status NULL on open table tickets.
        $legacyCafeDraft = $kind === 'sale' && $doc->creation_status === null && $doc->seat_table_booking_id &&
            $doc->payment_status === 'pending' && $doc->seatTableBooking?->status === 'open';
        if ($doc->creation_status !== 'progress' && !$legacyCafeDraft) {
            throw ValidationException::withMessages(['document'=>'已完成或非草稿的单据不能修改库存，请按原单退货。']);
        }
        if (InventoryReturnService::documentHasReturns($kind, $id)) {
            throw ValidationException::withMessages(['document'=>'该单据已有退货记录，不能再修改明细或删除。']);
        }
        return $doc;
    }

    public function addSale(int $invoiceId, int $productId, mixed $quantity): void
    {
        Validator::make(['quantity'=>$quantity], ['quantity'=>'required|integer|min:1|max:2147483647'])->validate();
        DB::transaction(function () use ($invoiceId,$productId,$quantity) {
            $invoice = $this->lockDocument('sale', $invoiceId);
            $product = Product::findOrFail($productId);
            $line = $invoice->saleInvoiceItems()->where('product_id',$productId)->lockForUpdate()->first();
            if (!$line) {
                $line = new SaleInvoiceItem();
                $line->sale_invoice_id = $invoiceId;
                $line->product_id = $productId;
                $line->price_per_unit = $product->selling_price;
            }
            $line->quantity = (int)$line->quantity + (int)$quantity;
            if ($line->quantity > 2147483647) throw ValidationException::withMessages(['quantity'=>'该明细数量超出上限。']);
            $line->save();
            $this->stock->postLine($line, 'sale', false, (string)$quantity);
            $invoice->total_amount += $line->price_per_unit * $quantity;
            $invoice->save();
        }, 5);
    }

    public function addPurchase(int $purchaseId,int $productId,mixed $quantity,string $unit,mixed $unitPrice): void
    {
        Validator::make(compact('quantity','unit','unitPrice'), [
            'quantity'=>['required','numeric','gt:0','regex:/^\d{1,12}(?:\.\d{1,2})?$/D'],
            'unit'=>'required|string|max:255', 'unitPrice'=>'required|numeric|min:0',
        ])->validate();
        DB::transaction(function () use ($purchaseId,$productId,$quantity,$unit,$unitPrice) {
            $purchase = $this->lockDocument('purchase',$purchaseId);
            Product::findOrFail($productId);
            $line = $purchase->purchaseItems()->where('product_id',$productId)->lockForUpdate()->first();
            if (!$line) {
                $line = new PurchaseItem();
                $line->purchase_id = $purchaseId;
                $line->product_id = $productId;
                $line->unit = $unit;
                $line->purchase_price_per_unit = $unitPrice;
            }
            $line->quantity = number_format((float)$line->quantity + $quantity, 2, '.', '');
            if ($line->quantity > 999999999999.99) throw ValidationException::withMessages(['quantity'=>'该明细数量超出上限。']);
            $line->purchase_price_total = $line->quantity * $line->purchase_price_per_unit;
            $line->save();
            $this->stock->postLine($line, 'purchase',false,(string)$quantity);
        }, 5);
    }

    public function removeLine(string $kind, int $documentId,int $lineId): void
    {
        DB::transaction(function () use ($kind,$documentId,$lineId) {
            $doc = $this->lockDocument($kind,$documentId);
            $sale = $kind === 'sale';
            $line = ($sale ? $doc->saleInvoiceItems() : $doc->purchaseItems())->lockForUpdate()->findOrFail($lineId);
            $this->stock->postLine($line,$kind,true);
            if ($sale) {
                $line->delete_reason = '用户撤销明细';
                $line->save();
                $doc->total_amount -= $line->getTotalAmount();
                $doc->save();
            }
            $line->delete();
        },5);
    }

    public function removeDocument(string $kind,int $documentId): void
    {
        DB::transaction(function () use ($kind,$documentId) {
            $doc = $this->lockDocument($kind,$documentId);
            $sale = $kind === 'sale';
            foreach (($sale ? $doc->saleInvoiceItems() : $doc->purchaseItems())->orderBy('product_id')->lockForUpdate()->get() as $line) {
                $this->stock->postLine($line,$kind,true);
                $line->delete();
            }
            foreach (($sale ? $doc->saleInvoicePayments : $doc->purchasePayments) as $payment) $payment->delete();
            foreach (($sale ? $doc->saleInvoiceAdditions : $doc->purchaseAdditions) as $addition) $addition->delete();
            $doc->delete();
        },5);
    }
}
