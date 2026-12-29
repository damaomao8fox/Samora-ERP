<div>
  <h2 class="my-4">
    {{ $abAccount->name }}
    A/c 
    {{ __('Ledger book') }}
  </h2>

  <div class="table-responsive bg-white">
    <table class="table table-bordered">
      <thead>
        <tr>
          <th>{{ __('Date') }}</th>
          <th>{{ __('Particulars') }}</th>
          <th>{{ __('Journal Entry ID') }}</th>
          <th>{{ __('Amount ID') }}</th>
          <th>{{ __('Date') }}</th>
          <th>{{ __('Particulars') }}</th>
          <th>{{ __('Journal Entry ID') }}</th>
          <th>{{ __('Amount ID') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($ledgerEntries as $ledgerEntry)
          <tr>
            @if ($ledgerEntry->type == 'debit')
              <td>
                {{ $ledgerEntry->date }}
              </td>
              <td>
                {{ $ledgerEntry->particulars }}
              </td>
              <td>
                {{ $ledgerEntry->journalEntry->journal_entry_id }}
              </td>
              <td>
                {{ $ledgerEntry->amount }}
              </td>
              <td>
              </td>
              <td>
              </td>
              <td>
              </td>
              <td>
              </td>
            @elseif ($ledgerEntry->type == 'credit')
              <td>
              </td>
              <td>
              </td>
              <td>
              </td>
              <td>
              </td>
              <td>
                {{ $ledgerEntry->date }}
              </td>
              <td>
                {{ $ledgerEntry->particulars }}
              </td>
              <td>
                {{ $ledgerEntry->journalEntry->journal_entry_id }}
              </td>
              <td>
                {{ $ledgerEntry->amount }}
              </td>
            @else
              {{ __('WHOOPS') }}
            @endif
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
