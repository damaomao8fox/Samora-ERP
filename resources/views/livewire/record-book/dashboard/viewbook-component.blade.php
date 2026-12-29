<div>

  {{-- User select Menu --}}
  <div>
    <div class="dropdown" wire:key="rand">
      <button class="btn btn-success dropdown-toggle"
          type="button" id="bookDropdown"
          data-toggle="dropdown" aria-expanded="false">
        {{ __('Book') }}
      </button>
      <div class="dropdown-menu" aria-labelledby="bookDropdown">
        <button class="dropdown-item" wire:click="enterDaybookMode">
          {{ __('Daybook') }}
        </button>
        <button class="dropdown-item" wire:click="enterWeekbookMode">
          {{ __('Weekbook') }}
        </button>
        <button class="dropdown-item" wire:click="enterMonthbookMode">
          {{ __('Monthbook') }}
        </button>
        <button class="dropdown-item" wire:click="enterYearbookMode">
          {{ __('Yearbook') }}
        </button>
      </div>
    </div>
    @include ('partials.dashboard.spinner-button')
  </div>

  @if (
      $modes['daybook'] ||
      $modes['weekbook'] ||
      $modes['monthbook'] ||
      $modes['yearbook']
  )
    {{-- Previous Next Menu --}}
    <div class="my-3">
      <button class="btn btn-success"
          @if ($modes['daybook'])
            wire:click="goToPrevious('day')"
          @elseif ($modes['weekbook'])
            wire:click="goToPrevious('week')"
          @elseif ($modes['monthbook'])
            wire:click="goToPrevious('month')"
          @elseif ($modes['yearbook'])
            wire:click="goToPrevious('year')"
          @else
          @endif
          >
        <i class="fas fa-arrow-left mr-3"></i>
        {{ __('Previous') }}
      </button>
      <button class="btn btn-success"
          @if ($modes['daybook'])
            wire:click="goToNext('day')"
          @elseif ($modes['weekbook'])
            wire:click="goToNext('week')"
          @elseif ($modes['monthbook'])
            wire:click="goToNext('month')"
          @elseif ($modes['yearbook'])
            wire:click="goToNext('year')"
          @else
          @endif
          >
        <i class="fas fa-arrow-right mr-3"></i>
        {{ __('Next') }}
      </button>
    </div>

    {{-- Display info --}}
    <div class="my-3 py-3 pl-3 bg-white border">
      @if ($modes['daybook'])
        <div style="color: orange">
          <h2>
            {{ __('Date') }}
          </h2>
        </div>
        {{ $startDate->toDateString() }}
        {{ \App\Support\UiLabels::date($startDate, 'l') }}
      @elseif ($modes['weekbook'])
        <div class="mb-2">
          <div style="color: orange">
            <h2>
              {{ __('Start Date') }}
            </h2>
          </div>
          {{ $startDate->toDateString() }} {{ \App\Support\UiLabels::date($startDate, 'l') }}
        </div>
        <div>
          <div style="color: orange">
            <h2>
              {{ __('End Date') }}
            </h2>
          </div>
          {{ $endDate->toDateString() }} {{ \App\Support\UiLabels::date($endDate, 'l') }}
        </div>
      @elseif ($modes['monthbook'])
        {{ __('Month:') }} {{ \App\Support\UiLabels::date($startDate, 'F') }} {{ $startDate->format('Y') }}
      @elseif ($modes['yearbook'])
        {{ __('Year:') }} {{ $startDate->format('Y') }}
      @else
      @endif
    </div>

    <div class="table-responsive bg-white">
      <table class="table table-bordered">
        <thead>
          <tr class="bg-success text-white">
            <th>
              {{ $unitName }}
            </th>
            @if ($modes['weekbook'] || $modes['monthbook'])
              <th>
                {{ __('Day') }}
              </th>
            @endif
            <th>
              {{ __('Amount') }}
            </th>
          <tr>
        </thead>
        <tbody>
          @foreach ($book as $line)
            <tr
              @if ($modes['monthbook'])
                @if ($line['unit']->format('l') == 'Sunday')
                  style="background-color: #cec;"
                @endif
              @endif

            >
              <td>
                @if ($modes['daybook'])
                  {{ $line['unit']->toTimeString() }}
                @elseif ($modes['weekbook'] || $modes['monthbook'])
                  {{ $line['unit']->toDateString() }}
                @elseif ($modes['yearbook'])
                  {{ $line['unit'] }}
                @else
                @endif
              </td>
              @if ($modes['weekbook'] || $modes['monthbook'])
                <th>
                  {{ \App\Support\UiLabels::date($line['unit'], 'l') }}
                </th>
              @endif
              <td>
                @php echo number_format( $line['totalAmount'] ); @endphp
              </td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr>
            <th class="font-weight-bold" @if ($modes['weekbook'] || $modes['monthbook']) colspan="2" @endif>
              {{ __('TOTAL') }}
            </th>
            <td class="font-weight-bold">
              @php echo number_format($totalAmount); @endphp
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  @endif

</div>
