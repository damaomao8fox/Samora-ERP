<div class="bg-white">

  <div class="table-responsive">
    <table class="table table-hover table-bordered">
      <thead>
        <tr>
          <th>
            {{ __('Invoice ID') }}
          </th>
          <th>
            {{ __('Customer') }}
          </th>
          <th>
            {{ __('Amount') }}
          </th>
        </tr>
      </thead>
      <tbody>
        @foreach ($saleInvoices as $saleInvoice)
          <tr>
            <td>
              90{{ $saleInvoice->sale_invoice_id }}
            </td>
            <td>
              @if ($saleInvoice->customer)
              {{ $saleInvoice->customer->name }}
              @else
                <span class="text-secondary">
                  {{ __('CASH') }}
                </span>
              @endif
            </td>
            <td>
              Rs.
              {{ $saleInvoice->getTotalAmount() }}
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

</div>
