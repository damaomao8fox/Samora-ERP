<?php

namespace App\Livewire\CafeSale\Dashboard;

use Livewire\Component;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\Inventory\TradeStockService;
use App\Traits\ModesTrait;
use App\Models\SeatTable\SeatTable;
use App\Models\SeatTable\SeatTableBooking;
use App\Models\SaleInvoice\SaleInvoice;
use App\Models\SaleInvoice\SaleInvoiceItem;

class SeatTableWorkDisplay extends Component
{
    use ModesTrait;

    public SeatTable $seatTable;

    public ?SaleInvoiceItem $deletingSaleInvoiceItem = null;

    public $modes = [
        'addItem' => true,
        'makePayment' => true,
        'confirmRemoveSaleInvoiceItem' => false,
    ];

    protected $listeners = [
        'exitAddItemMode',
        'exitMakePaymentMode',
        'itemAddedToBooking',
        'removeItemFromCurrentBooking',
        'exitDeleteSaleInvoiceItem',
    ];

    public function render(): View
    {
        return view('livewire.cafe-sale.dashboard.seat-table-work-display');
    }

    public function bookSeatTable(): void
    {
        /*
         * --------------------------------------------------------------------
         * CONCEPT
         * --------------------------------------------------------------------
         *
         * When you book a seat table you start a new sale_invoice.
         *
         *
         */

        /* Create a seat table booking. */
        $seatTableBooking = new SeatTableBooking;

        $seatTableBooking->seat_table_id = $this->seatTable->seat_table_id;
        $seatTableBooking->booking_date = date('Y-m-d');
        $seatTableBooking->status = 'open';

        $seatTableBooking->save();

        /* Create a sale invoice */
        $saleInvoice = new SaleInvoice;

        $saleInvoice->sale_invoice_date = date('Y-m-d');
        $saleInvoice->seat_table_booking_id = $seatTableBooking->seat_table_booking_id;
        $saleInvoice->payment_status = 'pending';
        $saleInvoice->creation_status = 'progress';

        /* User which created this record. */
        $saleInvoice->creator_id = Auth::user()->id;

        $saleInvoice->save();

        $this->render();
    }

    public function exitAddItemMode(): void
    {
        $this->exitMode('addItem');
    }

    public function exitMakePaymentMode(): void
    {
        $this->exitMode('makePayment');
    }

    public function itemAddedToBooking(): void
    {
        $this->dispatch('makePaymentPleaseUpdate');
        $this->render();
    }

    public function closeTable(): void
    {
        $currentBooking = $this->seatTable->getCurrentBooking();
        $saleInvoice = $currentBooking->saleInvoice;

        /* Dont do anything if any items added in sale invoice */
        if (count($currentBooking->saleInvoice->saleInvoiceItems) > 0) {
            return;
        }

        DB::beginTransaction();

        try {
            $currentBooking->status = 'closed';
            $currentBooking->save();

            $saleInvoice->payment_status = 'aborted';
            $saleInvoice->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            session()->flash('errorDbTransaction', __('Some error in DB transaction.'));
        }
    }

    public function confirmRemoveItemFromCurrentBooking($saleInvoiceItemId): void
    {
        $saleInvoiceItem = $this->seatTable->getCurrentBooking()->saleInvoice->saleInvoiceItems()->findOrFail($saleInvoiceItemId);

        $this->deletingSaleInvoiceItem = $saleInvoiceItem;
        $this->enterMode('confirmRemoveSaleInvoiceItem');
    }

    public function removeItemFromCurrentBooking($saleInvoiceItemId): void
    {
        $invoice = $this->seatTable->getCurrentBooking()->saleInvoice;
        app(TradeStockService::class)->removeLine('sale', $invoice->getKey(), (int)$saleInvoiceItemId);
        $this->deletingSaleInvoiceItem = null;
        $this->exitMode('confirmRemoveSaleInvoiceItem');
        $this->dispatch('updatePaymentComponent');
    }

    public function exitDeleteSaleInvoiceItem(): void
    {
        $this->deletingSaleInvoiceItem = null;
        $this->exitMode('confirmRemoveSaleInvoiceItem');
    }

    public function enterMultiMode($modeName): void
    {
        $this->modes[$modeName] = true;
    }

    public function deleteSeatTable(): void
    {
        $this->seatTable->delete();
        $this->dispatch('seatTableDeleted');
    }
}
