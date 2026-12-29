<div>

  {{--
    Product Category List View
    
    This template displays the list of product categories with action buttons.
    Used by the ProductCategoryList Livewire component.
  --}}

  <x-list-component>
    <x-slot name="listInfo">
      {{ __('Total product categories:') }} {{ $totalProductCategoryCount }}
    </x-slot>
  
    {{-- Table header --}}
    <x-slot name="listHeadingRow">
      <th>{{ __('ID') }}</th>
      <th>{{ __('Category') }}</th>
      <th>{{ __('Products') }}</th>
      <th class="text-right">{{ __('Action') }}</th>
    </x-slot>
  
    <x-slot name="listBody">
      @foreach ($productCategories as $productCategory)
        <x-table-row-component>
          <x-table-cell>
              {{ $productCategory->product_category_id }}
          </x-table-cell>
          <x-table-cell>
              {{ $productCategory->name }}
          </x-table-cell>
          <td>
            {{ count($productCategory->products) }}
          </td>
          <td class="text-right">
            @if ($modes['confirmDelete'])
              @if ($deletingProductCategory->product_category_id == $productCategory->product_category_id)
                <button class="btn btn-danger mr-1" wire:click="deleteProductCategory">
                  {{ __('Confirm delete') }}
                </button>
                <button class="btn btn-light mr-1" wire:click="cancelDeleteProductCategory">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            @if ($modes['cannotDelete'])
              @if ($deletingProductCategory->product_category_id == $productCategory->product_category_id)
                <span class="text-danger mr-3">
                  <i class="fas fa-exclamation-circle mr-1"></i>
                  {{ __('Product category cannot be deleted') }}
                </span>
                <button class="btn btn-light mr-1" wire:click="cancelCannotDeleteProductCategory">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            <x-list-edit-button-component clickMethod="$dispatch('displayProductCategory', { productCategoryId: {{ $productCategory->product_category_id }} } )">
            </x-list-edit-button-component>
            <x-list-view-button-component clickMethod="$dispatch('displayProductCategory', { productCategoryId: {{ $productCategory->product_category_id }} } )">
            </x-list-view-button-component>
            <x-list-delete-button-component clickMethod="confirmDeleteProductCategory({{ $productCategory->product_category_id }})">
            </x-list-delete-button-component>
          </td>
        </x-table-row-component>
      @endforeach
    </x-slot>
  
    {{-- Pagination --}}
    <x-slot name="listPaginationLinks">
      {{ $productCategories->links() }}
    </x-slot>
  </x-list-component>

</div>
