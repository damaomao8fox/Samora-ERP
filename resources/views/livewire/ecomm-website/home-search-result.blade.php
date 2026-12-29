<div>

  <div class="container">
    <div class="my-3 text-scondary">
      {{ __('Displaying') }}
      {{ count($products) }}
      {{ __('out of') }}
      {{ count($products) }}
      {{ __('products') }}
    </div>

    @if (count($products) > 0)
      <div class="row">
        @foreach ($products as $product)
          <div class="col-md-4 mb-4">
            @livewire ('website-product-list-display', ['product' => $product,])
          </div>
        @endforeach
      </div>
    @else
      <div class="p-2 text-secondary">
        {{ __('No products') }}
      </div>
    @endif
  </div>

</div>
