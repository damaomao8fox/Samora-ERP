<?php

namespace App\Livewire\Purchase\Dashboard;

use Livewire\Component;
use Illuminate\View\View;
use App\Traits\ModesTrait;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Services\Inventory\TradeStockService;

class PurchaseEditorAddItem extends Component
{
    use ModesTrait;

    public $purchase;

    /* Search options */
    public $add_item_name;
    public $search_product_category_id;

    /* Products and Categories */
    public $products;
    public $productCategories;

    public $product_id;
    public $quantity;
    public $price;
    public $unit;
    public $purchase_price_per_unit;
    public $total;

    public $selectedProduct = null;

    public $modes = [
        'showMobForm' => false,
    ];

    public function mount(): void
    {
        $this->products = Product::where('name', 'like', '%'.$this->add_item_name.'%')->get();
    }

    public function render(): View
    {
        $this->productCategories = ProductCategory::all();

        return view('livewire.purchase.dashboard.purchase-editor-add-item');
    }

    public function addItemToPurchase(): void
    {
        if (!$this->selectedProduct || (int)$this->product_id !== (int)$this->selectedProduct->getKey()) return;
        $this->validate(['quantity'=>'required|numeric|gt:0','unit'=>'required|string','purchase_price_per_unit'=>'required|numeric|min:0']);
        app(TradeStockService::class)->addPurchase($this->purchase->getKey(), $this->product_id,
            $this->quantity, $this->unit, $this->purchase_price_per_unit);
        $this->purchase->refresh();
        $this->resetInputFields();
        $this->dispatch('itemAddedToPurchase');
    }

    public function updateProductList(): void
    {
        $this->products = Product::where('name', 'like', '%'.$this->add_item_name.'%')->get();
    }

    public function selectItem(): void
    {
        $product = Product::find($this->product_id);

        $this->price = $product->selling_price;
        $this->quantity = 1;
        if ($this->purchase_price_per_unit) {
            $this->total = $this->purchase_price_per_unit * $this->quantity;
        }

        $this->selectedProduct = $product;
    }

    public function resetInputFields(): void
    {
        $this->add_item_name = '';
        $this->product_id = '';
        $this->quantity = '';
        $this->price = '';
        $this->purchase_price_per_unit = '';
        $this->unit = '';
        $this->total = null;

        $this->selectedProduct = null;
        $this->search_product_category_id = null;

        $this->products = Product::all();
    }

    public function updateTotal(): void
    {
        $this->total = $this->purchase_price_per_unit * $this->quantity;
    }

    public function selectProductCategory(): void
    {
        $validatedData = $this->validate([
            'search_product_category_id' => 'required|integer',
        ]);

        $this->selectedProduct = null;
        $this->quantity = '';

        $this->products = ProductCategory::find($validatedData['search_product_category_id'])->products;
    }

    public function showAddItemFormMob(): void
    {
        $this->enterMode('showMobForm');
    }

    public function hideAddItemFormMob(): void
    {
        $this->exitMode('showMobForm');
    }

}
