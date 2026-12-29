<div>
  
  <x-base-component moduleName="{{ __('Product') }}">

    {{--
    |
    | Toolbar.
    |
    --}}

    <x-slot name="toolbar">
      @include ('partials.dashboard.spinner-button')

      @if ($modes['list'] || !array_search(true, $modes))
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "enterMode('createProduct')",
            'btnIconFaClass' => 'fas fa-plus-circle',
            'btnText' => __('New'),
            'btnCheckMode' => 'createProduct',
        ])
      @endif

      @if ($modes['updateProduct'])
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "",
            'btnIconFaClass' => 'fas fa-circle',
            'btnText' => __('Product update'),
            'btnCheckMode' => 'updateProduct',
        ])
      @endif

      @if ($modes['list'] || !array_search(true, $modes))
        <x-toolbar-dropdown-component toolbarButtonDropdownId="productToolbarDropdown">
          <x-toolbar-dropdown-item-component clickMethod="enterMode('search')">
            {{ __('Search') }}
          </x-toolbar-dropdown-item-component>
        </x-toolbar-dropdown-button>
      @endif
    </x-slot>

    <div>

      {{--
      |
      | Use required component as per mode.
      |
      --}}

      @if ($modes['createProduct'])
        @livewire ('product.dashboard.product-create')
      @elseif ($modes['createProductFromCsvMode'])
        @livewire ('product.dashboard.product-create-from-csv')
      @elseif ($modes['list'])
        @livewire ('product.dashboard.product-list')
      @elseif ($modes['search'])
        @livewire ('product.dashboard.product-search')
      @elseif ($modes['displayProduct'])
        @livewire ('product.dashboard.product-display', ['product' => $displayingProduct,])
      @else
        @livewire ('product.dashboard.product-list')
      @endif

    </div>
  </x-base-component>

</div>
