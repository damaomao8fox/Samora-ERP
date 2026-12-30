<?php

namespace App\Livewire\Purchase\Dashboard;

use Livewire\Component;
use Illuminate\View\View;
use App\Services\Inventory\TradeStockService;

class PurchaseEditorConfirmPurchaseItemDelete extends Component
{
    public $purchaseItem;

    public function render(): View
    {
        return view('livewire.purchase.dashboard.purchase-editor-confirm-purchase-item-delete');
    }

    public function deletePurchaseItem(): void
    {
        app(TradeStockService::class)->removeLine('purchase', $this->purchaseItem->purchase_id, $this->purchaseItem->getKey());
        $this->dispatch('purchaseItemDeleted');
    }

}
