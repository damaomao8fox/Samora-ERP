<div>

  @if (!is_null($purchases) && count($purchases) > 0)
    {{-- Show in bigger screens --}}
    <div class="table-responsive d-none d-md-block bg-white">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>{{ __('ID') }}</th>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Vendor') }}</th>
            <th>{{ __('Items') }}</th>
            <th>{{ __('Payment') }}</th>
            <th>{{ __('Pending') }}</th>
            <th>{{ __('Amount') }}</th>
            <th>{{ __('Action') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($purchases as $purchase)
            <tr>
              <td>
                {{ $purchase->purchase_id }}
              </td>
              <td>
                {{ $purchase->created_at->toDateString() }}
              </td>
              <td>
                @if ($purchase->vendor)
                  {{ $purchase->vendor->name }}
                @else
                  <i class="fas fa-exclamation-circle mr-3 text-warning"></i>
                  <span class="text-secondary">
                    {{ __('Unknown') }}
                  </span>
                @endif
              </td>
              <td>
                @if ($purchase->purchaseItems)
                  @foreach ($purchase->purchaseItems as $purchaseItem )
                    {{ $purchaseItem->product->name }}
                  @endforeach
                @else
                  {{ __('NONE') }}
                @endif
              </td>
              <td>
                @if ($purchase->payment_status == 'pending')
                  <span class="badge badge-pill badge-danger">
                    {{ __('Pending') }}
                  </span>
                @elseif ($purchase->payment_status == 'partially_paid')
                  <span class="badge badge-pill badge-warning">
                    {{ __('Partial') }}
                  </span>
                @elseif ($purchase->payment_status == 'paid')
                  <span class="badge badge-pill badge-success">
                    {{ __('Paid') }}
                  </span>
                @else
                  {{ \App\Support\UiLabels::display($purchase->payment_status) }}
                @endif
              </td>
              <td>
                {{ config('app.transaction_currency_symbol') }}
                {{ $purchase->getPendingAmount() }}
              </td>
              <td>
                {{ config('app.transaction_currency_symbol') }}
                {{ $purchase->getTotalAmount() }}
              </td>
              <td>
                <div class="dropdown">
                  <button class="btn btn-light dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-cog text-secondary"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                    <button class="dropdown-item" wire:click="$dispatch('displayPurchase', {purchase: {{ $purchase }} })">
                      <i class="fas fa-folder text-primary mr-2"></i>
                      {{ __('View bill') }}
                    </button>
                    <button class="dropdown-item" wire:click="$dispatch('makePurchasePayment', {purchaseId: {{ $purchase->purchase_id }} })">
                      <i class="fas fa-money-check-alt text-primary mr-2"></i>
                      {{ __('Make payment') }}
                    </button>
                    <button class="dropdown-item" wire:click="">
                      <i class="fas fa-print text-primary mr-2"></i>
                      {{ __('Print') }}
                    </button>
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    {{-- Show in smaller screens --}}
    <div class="table-responsive d-md-none border">
      <table class="table">
        <tbody>
          @foreach ($purchases as $purchase)
            <tr>
              <td>
                {{ $purchase->purchase_id }}
                <div>
                  {{ $purchase->created_at->toDateString() }}
                </div>
              </td>
              <td>
                @if ($purchase->purchaseItems)
                  @foreach ($purchase->purchaseItems as $purchaseItem )
                    {{ $purchaseItem->product->name }}
                  @endforeach
                @else
                  {{ __('NONE') }}
                @endif
              </td>
              <td>
                <div class="font-weight-bold">
                {{ config('app.transaction_currency_symbol') }}
                @php echo number_format( $purchase->getTotalAmount() ); @endphp
                </div>
                <div>
                  @if ($purchase->payment_status == 'pending')
                    <span class="badge badge-pill badge-danger">
                      {{ __('Pending') }}
                    </span>
                  @elseif ($purchase->payment_status == 'partially_paid')
                    <span class="badge badge-pill badge-warning">
                      {{ __('Partial') }}
                    </span>
                  @elseif ($purchase->payment_status == 'paid')
                    <span class="badge badge-pill badge-success">
                      {{ __('Paid') }}
                    </span>
                  @else
                    {{ \App\Support\UiLabels::display($purchase->payment_status) }}
                  @endif
                </div>
              </td>
              <td>
                <div class="dropdown">
                  <button class="btn btn-light dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-cog text-secondary"></i>
                  </button>
                  <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                    <button class="dropdown-item" wire:click="">
                      <i class="fas fa-money-check-alt text-primary mr-2"></i>
                      {{ __('Receive payment') }}
                    </button>
                    <button class="dropdown-item" wire:click="">
                      <i class="fas fa-print text-primary mr-2"></i>
                      {{ __('Print') }}
                    </button>
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="p-3 text-secondary">
      {{ __('No purchases') }}
    </div>
  @endif

</div>
