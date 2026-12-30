<?php

namespace App\Livewire\Takeaway;

use Livewire\Component;
use Illuminate\View\View;
use App\Services\Inventory\TradeStockService;
use Illuminate\Support\Facades\DB;
use App\Models\Takeaway\Takeaway;

class TakeawayListConfirmDelete extends Component
{
    public $takeaway;

    public function render(): View
    {
        return view('livewire.takeaway.takeaway-list-confirm-delete');
    }

    public function deleteTakeaway(): void
    {
        DB::transaction(function () {
            $takeaway = Takeaway::lockForUpdate()->findOrFail($this->takeaway->getKey());
            app(TradeStockService::class)->removeDocument('sale', $takeaway->saleInvoice->getKey());
            $takeaway->delete();
        }, 5);
        $this->dispatch('takeawayDeleted');
    }

}
