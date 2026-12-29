<div>

  <div class="bg-white">
    <h2 class="mt-5 m-3">
      {{ __('Payments') }}
    </h2>
    <div class="ml-3 mb-1 p-1">
      {{ __('Total:') }} {{ count($saleInvoice->saleInvoicePayments) }}
    </div>
  </div>

  @foreach ($saleInvoice->saleInvoicePayments as $payment)
  <div class="table-responsive shadow">
    <table class="table bg-white">
      <tbody>
        <tr>
          <td>
            {{ __('Paid By') }}
          </td>
          <td>
            @if ($payment->deposited_by)
              {{ $payment->deposited_by }}
            @else
              {{ __('SELF') }}
            @endif
          </td>
        </tr>
        <tr>
          <td>
            {{ __('Payment ID:') }}
          </td>
          <td class="text-secondary">
            {{ $payment->sale_invoice_payment_id }}
          </td>
        </tr>
        <tr>
          <td>
            {{ __('Date') }}
          </td>
          <td class="text-secondary">
            {{ $payment->created_at->toDateString() }}
          </td>
        </tr>
        <tr>
          <td>
            {{ __('Payment type') }}
          </td>
          <td>
            @if ($payment->saleInvoicePaymentType)
              {{ \App\Support\UiLabels::display($payment->saleInvoicePaymentType->name) }}
            @else
            @endif
          </td>
        </tr>
        <tr>
          <td>
            {{ __('Amount') }}
          </td>
          <td>
            <span class="mr-2">
            Rs
            </span>
            @php echo number_format( $payment->amount ); @endphp
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  @endforeach

</div>
