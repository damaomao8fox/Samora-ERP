<div>
  @php($invoice = $seatTableBooking?->saleInvoice)
  @if ($invoice)
    <div class="card mb-3 shadow-sm">
      <div class="table-responsive">
        <table class="table">
          <tbody>
            <tr><th>{{ __('Customer') }}</th><td>{{ $invoice->customer?->name ?? __('None') }}</td></tr>
            <tr><th>{{ __('Bill ID') }}</th><td>{{ $invoice->sale_invoice_id }}</td></tr>
            <tr><th>{{ __('Total') }}</th><td>{{ number_format($invoice->getTotalAmount()) }}</td></tr>
            <tr><th>{{ __('Payment Status') }}</th><td>{{ \App\Support\UiLabels::display($invoice->payment_status) }}</td></tr>
          </tbody>
        </table>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead><tr><th>#</th><th>{{ __('Item') }}</th><th>{{ __('Price') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Amount') }}</th></tr></thead>
        <tbody>
          @foreach ($invoice->saleInvoiceItems as $item)
            <tr>
              <td>{{ $loop->iteration }}</td>
              <td>{{ $item->product?->name ?? __('Unknown') }}</td>
              <td>{{ number_format($item->price_per_unit) }}</td>
              <td>{{ $item->quantity }}</td>
              <td>{{ number_format($item->getTotalAmount()) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <p class="text-muted p-3">{{ __('No associated invoice.') }}</p>
  @endif
</div>
