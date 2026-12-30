<div>

  <h1 class="h5">
    {{ $product->name }}
  </h1>
  <p class="alert alert-info">以下为历史采购、销售单据的推算记录，不包含手工出入库、跨仓调拨、盘点或退货。请在
    <a class="alert-link" href="{{ route('inventory.warehouses', ['item'=>$product->product_id, 'q'=>$product->product_id]) }}">仓库作业台</a>核对当前结存与流水。</p>


  <div class="d-flex py-2 mb-3 border-top border-bottom  bg-white">
    <div class="mr-3">
      {{ __('Inventory Unit:') }}
      {{ $product->inventory_unit }}
    </div>
  </div>

  <div class="mb-3 text-secondary d-flex">
    <div>
      <input type="date" wire:model="startDate" class="mr-3" />
      <input type="date" wire:model="endDate" class="mr-3" />
      <button class="btn btn-success mr-3" wire:click="getTransactionsForDateRange">
        {{ __('Go') }}
      </button>
    </div>
    @include ('partials.dashboard.spinner-button')
  </div>

  <div>
    <div class="d-flex p-2 mb-3">
      <div class="bg-success mr-3">
        &nbsp;
      </div>
      <div class="d-flex flex-column justify-content-center">
        <h2 class="h5 font-weight-bold">
          {{ __('Opening stock:') }}
          {{ $startingBalance }}
          {{ $product->inventory_unit }}
        </h2>
      </div>
    </div>

    @php
      $balance = $startingBalance;
    @endphp

    <h2 class="h5">
      {{ __('Purchases') }}
    </h2>
    @if (count($purchaseItems) > 0)
    <div class="table-responsive border mb-3 bg-white">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Purchase ID') }}</th>
            <th>{{ __('Item') }}</th>
            <th>{{ __('Qty') }}</th>
            @if ($product->subProducts)
              <th>{{ __('Units') }}</th>
            @endif
          </tr>
        </thead>
        <tbody>
          {{-- First show all the purchases --}}
          @foreach ($purchaseItems as $purchaseItem)
            @php
              $balance += $purchaseItem->quantity * $purchaseItem->product->inventory_unit_consumption;
            @endphp
            <tr>
              <td>
                {{ $purchaseItem->purchase->purchase_date }}
              </td>
              <td>
                {{ $purchaseItem->purchase->purchase_id }}
              </td>
              <td>
                {{ $purchaseItem->product->name }}
              </td>
              <td>
                {{ $purchaseItem->quantity }}
              </td>
              @if ($product->subProducts)
                <td>
                  {{ $purchaseItem->quantity * $purchaseItem->product->inventory_unit_consumption }}
                  {{ $purchaseItem->product->inventory_unit }}
                </td>
              @endif
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @else
      <div class="my-3 text-muted">
        <i class="fas fa-exclamation-circle mr-3"></i>
        {{ __('No purchases') }}
      </div>
    @endif

    <h2 class="h5">
      {{ __('Sales') }}
    </h2>
    @if (count($saleInvoiceItems) > 0)
      <div class="table-responsive border mb-3 bg-white">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>{{ __('Date') }}</th>
              <th>{{ __('Sale Invoice ID') }}</th>
              <th>{{ __('Item') }}</th>
              <th>{{ __('Qty') }}</th>
              @if ($product->subProducts)
                <th>{{ __('Units') }}</th>
              @endif
            </tr>
          </thead>
          <tbody>
            {{-- Next show all the sales --}}
            @if (count($saleInvoiceItems) > 0)
              @foreach ($saleInvoiceItems as $saleInvoiceItem)
                @php
                  $balance -= $saleInvoiceItem->quantity * $saleInvoiceItem->product->inventory_unit_consumption;
                @endphp

                <tr>
                  <td>
                    {{ $saleInvoiceItem->saleInvoice->sale_invoice_date }}
                  </td>
                  <td>
                    {{ $saleInvoiceItem->saleInvoice->sale_invoice_id }}
                  </td>
                  <td>
                    {{ $saleInvoiceItem->product->name }}
                  </td>
                  <td>
                    {{ $saleInvoiceItem->quantity }}
                  </td>
                  @if ($product->subProducts)
                    <td>
                      {{ $saleInvoiceItem->quantity * $saleInvoiceItem->product->inventory_unit_consumption }}
                      {{ $saleInvoiceItem->product->inventory_unit }}
                    </td>
                  @endif
                </tr>
              @endforeach
            @endif
          </tbody>
        </table>
      </div>
    @else
      <div class="my-3 text-muted">
        <i class="fas fa-exclamation-circle mr-3"></i>
        {{ __('No sales') }}
      </div>
    @endif
    <div class="d-flex p-2 mb-3">
      <div class="bg-success mr-3">
        &nbsp;
      </div>
      <div class="d-flex flex-column justify-content-center">
        <h2 class="h5 font-weight-bold">
          {{ __('Closing stock:') }}
          {{ $balance }}
          {{ $product->inventory_unit }}
        </h2>
      </div>
    </div>
  </div>

</div>
