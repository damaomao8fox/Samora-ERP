<?php

namespace App\Livewire\SaleInvoice\Dashboard;

use App\Traits\ModesTrait;
use Illuminate\View\View;
use App\Services\Inventory\TradeStockService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\SaleInvoice\SaleInvoiceItem;
use App\Models\Takeaway\Takeaway;

class SaleInvoiceEditorAddItem extends Component
{
    use ModesTrait;

    public $saleInvoice;

    /* Search options */
    public $add_item_name;
    public $search_product_category_id;

    /* Products and Categories */
    public $products;
    public $productCategories;

    public $product_id;
    public $quantity;
    public $price;
    public $total;

    public $selectedProduct = null;

    public $modes = [
        'showMobForm' => false,
        'productSelected' => false,
    ];

    public function mount(): void
    {
        // $this->products = Product::where('name', 'like', '%'.$this->add_item_name.'%')
        //     ->where('is_base_product', false)
        //     ->orderBy('name', 'ASC')
        //     ->get();
    }

    public function render(): View
    {
        $this->productCategories = ProductCategory::where('does_sell', 'yes')
            ->orderBy('name', 'ASC')
            ->get();

        return view('livewire.sale-invoice.dashboard.sale-invoice-editor-add-item');
    }

    public function addItemToSaleInvoice(): void
    {
        if (!$this->selectedProduct || (int)$this->product_id !== (int)$this->selectedProduct->getKey()) return;
        try {
            app(TradeStockService::class)->addSale($this->saleInvoice->getKey(), $this->product_id, $this->quantity);
        } catch (ValidationException $e) {
            session()->flash('errorMessage', collect($e->errors())->flatten()->first());
            return;
        }
        $this->saleInvoice->refresh();
        $this->resetInputFields();
        $this->dispatch('itemAddedToSaleInvoice');
        if ($this->modes['showMobForm']) $this->exitMode('showMobForm');
    }

    public function updateProductList(): void
    {
        $this->products = Product::where('name', 'like', '%'.$this->add_item_name.'%')
            ->where('is_base_product', false)
            ->orderBy('name', 'ASC')
            ->get();
    }

    public function selectItem(): void
    {
        $product = Product::find($this->product_id);

        $this->price = $product->selling_price;
        $this->quantity = 1;
        $this->total = $this->price * $this->quantity;

        $this->selectedProduct = $product;
    }

    public function resetInputFields(): void
    {
        $this->add_item_name = '';
        $this->product_id = '';
        $this->quantity = '';
        $this->price = '';
        $this->total = null;

        $this->products = null;
        $this->selectedProduct = null;
        $this->search_product_category_id = null;

        $this->exitMode('productSelected');

        // $this->products = Product::all();
    }

    public function updateTotal(): void
    {
        $this->total = $this->selectedProduct->selling_price * $this->quantity;
    }

    public function selectProductCategory(): void
    {
        $validatedData = $this->validate([
            'search_product_category_id' => 'required|integer',
        ]);

        $this->selectedProduct = null;
        $this->quantity = '';

        $this->products =
            ProductCategory::find($validatedData['search_product_category_id'])
                ->products()->where('is_base_product', false)
                ->orderBy('name', 'ASC')
                ->get();
    }

    public function showAddItemFormMob(): void
    {
        $this->enterMode('showMobForm');
    }

    public function hideAddItemFormMob(): void
    {
        $this->exitMode('showMobForm');
    }

    public function selectItemNew(Product $product): void
    {
        $this->product_id = $product->product_id;
        $this->selectedProduct = $product;
        $this->enterMode('productSelected');
        $this->quantity = 1;
        $this->price_per_unit = $this->selectedProduct->selling_price;;
        $this->updateTotal();

        // $this->addItemToSaleInvoice();
    }
}
