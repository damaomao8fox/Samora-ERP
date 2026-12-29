<?php

namespace App\Livewire\Takeaway;

use Livewire\Component;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Takeaway\Takeaway;
use App\Models\SaleInvoice\SaleInvoice;

class TakeawayCreate extends Component
{
    public $takeaway;

    public function mount(): void
    {
        $this->takeaway = DB::transaction(fn () => $this->startTakeaway());
    }

    public function render(): View
    {
        return view('livewire.takeaway.takeaway-create');
    }

    protected function startTakeaway(): Takeaway
    {
        $takeaway = new Takeaway;
        $takeaway->status = 'open';
        $takeaway->save();

        $saleInvoice = new SaleInvoice;

        $saleInvoice->sale_invoice_date = date('Y-m-d');
        $saleInvoice->takeaway_id = $takeaway->takeaway_id;
        $saleInvoice->payment_status = 'pending';
        $saleInvoice->creation_status = 'progress';

        /* User which created this record. */
        $saleInvoice->creator_id = Auth::user()->id;

        $saleInvoice->save();

        return $takeaway;
    }
}
