<div>
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
  @endif

  <x-list-component>
    <x-slot name="listInfo">
      <div class="py-3 bg-white-rm d-flex justify-content-between">
        <div class="pt-2">
          <div class="d-flex">
            <div class="mr-4 px-2 font-weight-bold">
              {{ __('Today :') }} {{ $todaySaleInvoiceCount }}
            </div>
            <div class="mr-4 px-2 font-weight-bold">
              {{ __('Total :') }} {{ $totalSaleInvoiceCount }}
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
                  @if ($modes['showOnlyPendingMode'])
                    btn-danger
                  @elseif ($modes['showOnlyPaidMode'])
                    btn-success
                  @elseif ($modes['showOnlyPartiallyPaidMode'])
                    btn-warning
                  @elseif ($modes['showAllMode'])
                    btn-light border border-white
                  @endif
                  dropdown-toggle"
                  style="min-width: 100px;"
                  type="button" id="dropdownMenuButtonToolbar" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                @if ($modes['showOnlyPendingMode'])
                  {{ __('Pending') }}
                @elseif ($modes['showOnlyPaidMode'])
                  {{ __('Paid') }}
                @elseif ($modes['showOnlyPartiallyPaidMode'])
                  {{ __('Partially paid') }}
                @elseif ($modes['showAllMode'])
                  {{ __('All') }}
                @else
                  {{ __('Whoops') }}
                @endif
              </button>
              <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuButtonToolbar">
                <button class="dropdown-item" wire:click="enterMode('showOnlyPendingMode')">
                  {{ __('Pending') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyPartiallyPaidMode')">
                  {{ __('Partially paid') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyPaidMode')">
                  {{ __('Paid') }}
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
      <th class="d-none d-md-table-cell">
        {{ __('ID') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Date') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Time') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Customer') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Amount') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Payment Status') }}
      </th>
      <th class="d-none d-md-table-cell text-right">
        {{ __('Action') }}
      </th>
    </x-slot>

    <x-slot name="listBody">
      @foreach ($saleInvoices as $saleInvoice)
        <x-table-row-component bsClass="">
          <x-table-cell>
            {{ $saleInvoice->sale_invoice_id }}
          </x-table-cell>
          <x-table-cell>
            {{--
                Todo: Should show saleInvoice date
                if needed then set appropriate date for
                back dated saleInvoice entries
            --}}
            {{ $saleInvoice->sale_invoice_date }}
          </x-table-cell>
          <td class="d-none d-md-table-cell">
            {{ $saleInvoice->created_at->format('H:i A') }}
          </td>
          <td class="d-none d-md-table-cell">
            @if ($saleInvoice->customer)
              <span class="font-weight-bold">
                {{ $saleInvoice->customer->name }}
              </span>
            @else
              <i class="far fa-question-circle text-muted"></i>
            @endif
          </td>
          <td class="font-weight-bold">
            {{ config('app.transaction_currency_symbol') }}
            @if ($saleInvoice->creation_status == 'progress')
              @if ($hasVat)
                @php echo number_format( $saleInvoice->getTotalAmount() * 1.13); @endphp
              @else
                @php echo number_format( $saleInvoice->getTotalAmount() ); @endphp
              @endif
            @else
              @php echo number_format( $saleInvoice->getTotalAmount() ); @endphp
            @endif
          </td>
          <td>
            @if ($saleInvoice->payment_status == 'pending')
              <span class="badge badge-pill badge-danger">
                {{ __('Pending') }}
              </span>
            @elseif ($saleInvoice->payment_status == 'partially_paid')
              <span class="badge badge-pill badge-warning">
                {{ __('Partial') }}
              </span>
            @elseif ($saleInvoice->payment_status == 'paid')
              <span class="badge badge-pill badge-success">
                {{ __('Paid') }}
              </span>
            @else
              {{ \App\Support\UiLabels::display($saleInvoice->payment_status) }}
            @endif
          </td>
          <td class="text-right">
            @if ($modes['confirmDelete'])
              @if ($deletingSaleInvoice->sale_invoice_id == $saleInvoice->sale_invoice_id)
                <button class="btn btn-danger mr-1" wire:click="deleteSaleInvoice">
                  {{ __('Confirm delete') }}
                </button>
                <button class="btn btn-light mr-1" wire:click="cancelDeleteSaleInvoice">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            @if ($modes['cannotDelete'])
              @if ($deletingSaleInvoice->sale_invoice_id == $saleInvoice->sale_invoice_id)
                <span class="text-danger mr-3">
                  <i class="fas fa-exclamation-circle mr-1"></i>
                  {{ __('Sale invoice cannot be deleted') }}
                </span>
                <button class="btn btn-light mr-1" wire:click="cancelCannotDeleteSaleInvoice">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            <x-list-edit-button-component clickMethod="$dispatch('displaySaleInvoice', { saleInvoiceId: {{ $saleInvoice->sale_invoice_id }} })">
            </x-list-edit-button-component>
            <x-list-view-button-component clickMethod="$dispatch('displaySaleInvoice', { saleInvoiceId: {{ $saleInvoice->sale_invoice_id }} })">
            </x-list-view-button-component>
          </td>
        </x-table-row-component>

      @endforeach
    </x-slot>

    <x-slot name="listPaginationLinks">
      {{ $saleInvoices->links() }}
    </x-slot>
  </x-list-component>

</div>
