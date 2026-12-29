<div>

  <x-list-component>
    <x-slot name="listInfo">
      <div class="py-3 bg-white-rm d-flex justify-content-between">
        <div class="pt-2">
          <div class="d-flex">
            <div class="mr-4 font-weight-bold">
              {{ __('Total :') }} {{ count($websiteOrders) }}
            </div>
          </div>
        </div>
        <div class="font-weight-bold h6 d-flex">
          <div class="d-flex">
            <div class="d-flex flex-column justify-content-center mr-3 o-heading o-linear-gradient-text-color">
              <i class="fas fa-funnel mr-1"></i>
              {{ __('Filter') }}
            </div>
            <div class="dropdown">
              <button class="btn
                  @if ($modes['showOnlyNewMode'])
                    btn-danger
                  @elseif ($modes['showOnlyOpenMode'])
                    btn-warning
                  @elseif ($modes['showOnlyRejectedMode'])
                    btn-secondary
                  @elseif ($modes['showOnlyDeliveredMode'])
                    btn-success
                  @elseif ($modes['showAllMode'])
                    btn-light border border-white
                  @endif
                  dropdown-toggle"
                  type="button" id="dropdownMenuButtonToolbar" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                @if ($modes['showOnlyNewMode'])
                  {{ __('New') }}
                @elseif ($modes['showOnlyOpenMode'])
                  {{ __('Open') }}
                @elseif ($modes['showOnlyRejectedMode'])
                  {{ __('Rejected') }}
                @elseif ($modes['showOnlyDeliveredMode'])
                  {{ __('Delivered') }}
                @elseif ($modes['showAllMode'])
                  {{ __('All') }}
                @else
                  {{ __('Whoops') }}
                @endif
              </button>
              <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuButtonToolbar">
                <button class="dropdown-item" wire:click="enterMode('showOnlyNewMode')">
                  {{ __('New') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyOpenMode')">
                  {{ __('Open') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyDeliveredMode')">
                  {{ __('Delivered') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyRejectedMode')">
                  {{ __('Rejected') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showAllMode')">
                  {{ __('All') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </x-slot>

    <x-slot name="listHeadingRow">
      <th class="d-none d-md-table-cell" style="width: 120px;">
        {{ __('Order ID') }}
      </th>
      <th class="d-none d-md-table-cell" style="width: 200px;">
        {{ __('Date') }}
      </th>
      <th class="d-none d-md-table-cell" style="width: 200px;">
        {{ __('Time') }}
      </th>
      <th class="d-none d-md-table-cell" style="width: 200px;">
        {{ __('Phone') }}
      </th>
      <th class="d-none d-md-table-cell" style="width: 200px;">
        {{ __('Address') }}
      </th>
      <th class="d-none d-md-table-cell" style="width: 200px;">
        {{ __('Total') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Status') }}
      </th>
      <th class="d-none d-md-table-cell text-right">
        {{ __('Action') }}
      </th>
    </x-slot>

    <x-slot name="listBody">
      @foreach ($websiteOrders as $order)
        {{-- Show in bigger screens --}}
        <x-table-row-component bsClass="d-none d-md-table-row">
          <x-table-cell>
            {{ $order->website_order_id }}
          </x-table-cell>
          <x-table-cell>
            @if ($order->created_at->isToday())
              <span class="text-success" style="font-weight: bold;">
                {{ __('Today') }}
              </span>
            @else
              {{ $order->created_at->toDateString() }}
            @endif
          </x-table-cell>
          <td>
            {{ $order->created_at->format('g:i A') }}
          </td>
          <td class="pl-3">
            {{ $order->phone }}
          </td>
          <td>
            {{ \Illuminate\Support\Str::limit($order->address, 15, $end=' ...') }}
          </td>
          <td class="font-weight-bold">
            {{ config('app.transaction_currency_symbol') }}
            @php echo number_format( $order->getTotalAmount() ); @endphp
          </td>
          <td>
            @if ($order->status == 'new')
              <span class="badge badge-pill badge-danger">
                {{ $order->status }}
              </span>
            @elseif ($order->status == 'open')
              <span class="badge badge-pill badge-warning" style="background-color: orange;">
                {{ $order->status }}
              </span>
            @elseif ($order->status == 'rejected')
              <span class="badge badge-pill badge-secondary">
                {{ $order->status }}
              </span>
            @elseif ($order->status == 'delivered')
              <span class="badge badge-pill badge-success">
                {{ $order->status }}
              </span>
            @else
              <span class="badge">
                {{ $order->status }}
              </span>
            @endif
          </td>
          <td class="text-right">
            <x-list-edit-button-component clickMethod="$dispatch('displayOnlineOrder', { onlineOrderId: {{ $order->website_order_id }} })">
            </x-list-edit-button-component>
            <x-list-view-button-component clickMethod="$dispatch('displayOnlineOrder', { onlineOrderId: {{ $order->website_order_id }} })">
            </x-list-view-button-component>
        </x-table-row-component>

        {{-- Show in smaller screens --}}
        <x-table-row-component bsClass="d-md-none" role="button" wire:click="$dispatch('displayOnlineOrder', { onlineOrderId: {{ $order->website_order_id }} })">
          <td>
            {{ $order->website_order_id }}
            <div>
              @if ($order->created_at->isToday())
                <i class="fas fa-star mr-3 text-primary"></i>
                <span class="text-primary" style="font-weight: bold;">
                  {{ __('Today') }}
                </span>
              @else
                {{ $order->created_at->toDateString() }}
              @endif
            <div>
          </td>
          <td>
          </td>
          <td class="pl-3">
            {{ $order->phone }}
            <div>
              {{ \Illuminate\Support\Str::limit($order->address, 15, $end=' ...') }}
            <div>
          </td>
          <td>
            {{ config('app.transaction_currency_symbol') }}
            @php echo number_format( $order->getTotalAmount() ); @endphp
          </td>
          <td>
            @if ($order->status == 'new')
              <span class="badge badge-pill badge-danger">
                {{ $order->status }}
              </span>
            @elseif ($order->status == 'open')
              <span class="badge badge-pill badge-warning" style="background-color: orange;">
                {{ $order->status }}
              </span>
            @elseif ($order->status == 'rejected')
              <span class="badge badge-pill badge-secondary">
                {{ $order->status }}
              </span>
            @elseif ($order->status == 'delivered')
              <span class="badge badge-pill badge-success">
                {{ $order->status }}
              </span>
            @else
              <span class="badge">
                {{ $order->status }}
              </span>
            @endif
          </td>
        </x-table-row-component>
      @endforeach
    </x-slot>

    <x-slot name="listPaginationLinks">
      {{ $websiteOrders->links() }}
    </x-slot>
  </x-list-component>

</div>
