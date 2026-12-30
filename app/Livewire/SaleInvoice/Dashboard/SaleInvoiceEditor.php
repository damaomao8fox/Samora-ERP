<?php

namespace App\Livewire\SaleInvoice\Dashboard;

use App\Traits\ModesTrait;
use App\Traits\TaxTrait;
use Illuminate\View\View;
use Livewire\Component;
use App\Services\Inventory\TradeStockService;
use App\Models\SaleInvoice\SaleInvoice;
use App\Models\SaleInvoice\SaleInvoiceItem;
use App\Models\SaleInvoice\SaleInvoiceAdditionHeading;
use App\Models\Customer\Customer;

class SaleInvoiceEditor extends Component
{
    use ModesTrait;
    use TaxTrait;

    public $saleInvoice;

    public $deletingSaleInvoiceItem = null;
    public $has_vat;
    public $sale_invoice_date;

    public $customers;
    public $customer_id;

    public $modes = [
        'addItem' => false,
        'makePayment' => true,
        'confirmRemoveSaleInvoiceItem' => false,
        'backDate' => false,
        'customerSelected' => false,
    ];

    protected $listeners = [
        'exitAddItemMode',
        'exitMakePaymentMode',
        'itemAddedToSaleInvoice',
        'removeItemFromSaleInvoice',
        'exitDeleteSaleInvoiceItem',
        'completeTheTransaction',
    ];

    public function render(): View
    {
        $this->has_vat = $this->hasVat();
        $this->sale_invoice_date = $this->saleInvoice->sale_invoice_date;
        $this->customers = Customer::all();

        return view('livewire.sale-invoice.dashboard.sale-invoice-editor');
    }

    public function exitMakePaymentMode(): void
    {
        $this->exitMode('makePayment');
    }

    public function confirmRemoveItemFromSaleInvoice($saleInvoiceItemId): void
    {
        $saleInvoiceItem = $this->saleInvoice->saleInvoiceItems()->findOrFail($saleInvoiceItemId);

        $this->deletingSaleInvoiceItem = $saleInvoiceItem;
        $this->modes['confirmRemoveSaleInvoiceItem'] = true;
    }

    public function removeItemFromSaleInvoice($saleInvoiceItemId): void
    {
        app(TradeStockService::class)->removeLine('sale', $this->saleInvoice->getKey(), (int)$saleInvoiceItemId);
        $this->saleInvoice->refresh();
        $this->deletingSaleInvoiceItem = null;
        $this->exitMode('confirmRemoveSaleInvoiceItem');
        $this->dispatch('makePaymentPleaseUpdate');
    }

    public function exitDeleteSaleInvoiceItem(): void
    {
        $this->deletingSaleInvoiceItem = null;
        $this->exitMode('confirmRemoveSaleInvoiceItem');
    }

    public function itemAddedToSaleInvoice(): void
    {
        $this->dispatch('makePaymentPleaseUpdate');
        $this->render();
    }

    public function changeSaleInvoiceDate(): void
    {
        $validatedData = $this->validate([
            'sale_invoice_date' => 'required|date',
        ]);

        $saleInvoice = $this->saleInvoice;
        $saleInvoice->sale_invoice_date = $validatedData['sale_invoice_date'];
        $saleInvoice->save();

        $this->saleInvoice = $this->saleInvoice->fresh();
        $this->modes['backDate'] = false;
        $this->render();
    }

    public function linkCustomerToSaleInvoice(): void
    {
        $validatedData = $this->validate([
            'customer_id' => 'required|integer',
        ]);

        $this->saleInvoice->customer_id = $validatedData['customer_id'];
        $this->saleInvoice->save();
        $this->saleInvoice = $this->saleInvoice->fresh();

        $this->modes['customerSelected'] = true;
    }

    public function closeThisComponent(): void
    {
        $this->dispatch('exitSaleInvoiceWorkMode');
    }

    public function completeTheTransaction(): void
    {
        $this->saleInvoice = $this->saleInvoice->fresh();
        $this->render();
    }
}
