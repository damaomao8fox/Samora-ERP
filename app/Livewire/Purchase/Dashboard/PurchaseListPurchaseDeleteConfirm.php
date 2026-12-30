<?php

namespace App\Livewire\Purchase\Dashboard;

use Livewire\Component;
use Illuminate\View\View;
use App\Services\Inventory\TradeStockService;

class PurchaseListPurchaseDeleteConfirm extends Component
{
    public $purchase;

    public function render(): View
    {
        return view('livewire.purchase.dashboard.purchase-list-purchase-delete-confirm');
    }

    public function deletePurchase(): void
    {
        app(TradeStockService::class)->removeDocument('purchase', $this->purchase->getKey());
        $this->dispatch('purchaseDeleted');
    }

}
