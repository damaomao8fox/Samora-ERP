<div>

  <h2 class="h4 mt-4 mb-5">
    {{ __('Product sales count') }}
  </h2>

  {{-- Date bar --}}
  <div class="my-3 text-secondary">
    <input type="date" wire:model="startDate" class="mr-3" />
    <input type="date" wire:model="endDate" class="mr-3" />
  </div>

  {{-- Product bar --}}
  <div class="d-flex flex-wrap my-3">
    <div class="mr-3">
      <label>{{ __('Category') }}</label>
      <select class="custom-control" wire:model="search_product_category_id" wire:change="updateProducts">
        <option>---</option>
        @foreach ($productCategories as $productCategory)
          <option value="{{ $productCategory->product_category_id }}">
            {{ $productCategory->name }}
          </option>
        @endforeach
      </select>
    </div>
    <div class="mr-3">
      <label>{{ __('Product') }}</label>
      <select class="custom-control"
          wire:model="search_product_id"
          >
        <option>---</option>
        @foreach ($products as $product)
          <option value="{{ $product->product_id }}">
            {{ $product->name }}
          </option>
        @endforeach
      </select>
    </div>
  </div>

  {{-- Go button --}}
  <div class="my-3">
    <button class="btn btn-success" wire:click="getCount">
      {{ __('Go') }}
    </button>
     @include ('partials.dashboard.spinner-button')
  </div>

  @if ($todayItems && count($todayItems) > 0)
    <div class="table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr class="bg-success text-white">
            <th>
              {{ __('Item') }}
            </th>
            <th>
              {{ __('Quantity') }}
            </th>
          </tr>
        </thead>
        <tbody class="bg-white">
            @foreach ($todayItems as $item)
              <tr>
                <td>
                  {{ $item['product']->name }}
                </td>
                <td>
                  {{ $item['quantity'] }}
                </td>
              <tr>
            @endforeach
        </tbody>
      </table>
    </div>
  @endif

</div>
