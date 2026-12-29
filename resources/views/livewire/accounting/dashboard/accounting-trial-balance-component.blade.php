<div>

  <div class="bg-white p-3 mt-3 mb-4">
    <h1 class="h4 text-primary o-heading">
      {{ __('Trial Balance') }}
    </h1>
    <h2 class="h5">
      {{ $company->name }}
    </h2>
    <h2 class="h6">
      {{ \App\Support\UiLabels::date(\Carbon\Carbon::now(), 'd F Y') }}
    </h2>
  </div>

  @php
    $debitBalance = 0;
    $creditBalance = 0;
  @endphp

  <div class="table-responsive">
    <table class="table table-bordered table-striped bg-white mb-0">
      <thead>
        <tr class="border bg-success text-white" style="border-width: 10px;">
          <th>{{ __('Account') }}</th>
          <th>{{ __('Debit Balance') }}</th>
          <th>{{ __('Credit Balance') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($abAccounts as $account)
          <tr>
            <td>
              {{ $account->name }}
            </td>
            <td>
              @if ($account->hasDebitBalance())
                @php echo number_format( $account->getLedgerBalance() ); @endphp

                @php
                  $debitBalance += $account->getLedgerBalance();
                @endphp

              @endif
            </td>
            <td>
              @if ($account->hasCreditBalance())
                @php echo number_format( $account->getLedgerBalance() * (-1) ); @endphp

                @php
                  $creditBalance += $account->getLedgerBalance() * (-1);
                @endphp

              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <th>
            {{ __('Total') }}
          </th>
          <td class="font-weight-bold">
            @php echo number_format( $debitBalance ); @endphp
          </td>
          <td class="font-weight-bold">
            @php echo number_format( $creditBalance ); @endphp
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>
