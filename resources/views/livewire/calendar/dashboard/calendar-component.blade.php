<div>
  
  <x-base-component moduleName="{{ __('Calendar') }}">

    {{--
    |
    | Toolbar.
    |
    --}}

    <x-slot name="toolbar">
      @include ('partials.dashboard.spinner-button')

      @if (! array_search(true, $modes))
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "enterMode('eventCreate')",
            'btnIconFaClass' => 'fas fa-plus-circle',
            'btnText' => __('Create event'),
            'btnCheckMode' => 'eventCreate',
        ])
      @endif

      @if (! array_search(true, $modes))
        <x-toolbar-dropdown-component toolbarButtonDropdownId="calendarToolbarDropdown">
          <x-toolbar-dropdown-item-component clickMethod="enterMode('search')">
            {{ __('Search') }}
          </x-toolbar-dropdown-item-component>
        </x-toolbar-dropdown-button>
      @endif
    </x-slot>

    <div>

      {{--
         |
         | Use the required component as per mode
         |
      --}}

      @if ($modes['eventCreate'])
        @if ($eventCreationDay)
          @livewire ('calendar.dashboard.calendar-event-create', ['eventCreationDay' => $eventCreationDay,])
        @else
          @livewire ('calendar.dashboard.calendar-event-create')
        @endif
      @elseif ($modes['displayCalendarEventMode'])
        @livewire ('calendar.dashboard.calendar-event-display', ['calendarEvent' => $displayingCalendarEvent,])
      @else
      <div class="d-flex bg-white mb-1">
        <div class="d-flex flex-column justify-content-center mr-2 px-3">
          <div class="dropdown py-3">
            <button class="btn dropdown-toggle" type="button" id="monthDropdownMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              {{ __('Select Month') }}
            </button>
            <div class="dropdown-menu" aria-labelledby="monthDropdownMenu">
              <button class="dropdown-item" type="button" wire:click="selectMonth('Baisakh')">{{ __('Baisakh') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Jestha')">{{ __('Jestha') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Asadh')">{{ __('Asadh') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Shrawan')">{{ __('Shrawan') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Bhadra')">{{ __('Bhadra') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Ashwin')">{{ __('Ashwin') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Kartik')">{{ __('Kartik') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Mangsir')">{{ __('Mangsir') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Poush')">{{ __('Poush') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Magh')">{{ __('Magh') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Falgun')">{{ __('Falgun') }}</button>
              <button class="dropdown-item" type="button" wire:click="selectMonth('Chaitra')">{{ __('Chaitra') }}</button>
            </div>
          </div>
          @if ($displayMonthName)
            <div>
              <h2 class="h2 pb-3 text-center mb-0 o-heading">
                {{ \App\Support\UiLabels::nepaliDate((string) $displayMonthName) }}
              </h2>
            </div>
          @endif
        </div>
      </div>

      <div class="border bg-white">
        @if ($displayMonthName)
          <div class="table-responsive border mb-4">
            <table class="table table-sm table-hover mb-0 text-nowrap">
              <thead>
                <tr class="bg-light py-5">
                  <th class="o-heading py-4" style="width: 300px;">{{ __('Date') }}</th>
                  <th class="o-heading py-4">{{ __('Day') }}</th>
                  <th class="o-heading py-4">{{ __('Details') }}</th>
                  <th class="o-heading py-4 text-right">{{ __('Action') }}</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($monthBook as $day)
                  <tr
                      class="
                          @if ($day['day']->format('l') == 'Saturday') table-danger @endif
                          @if ($day['is_holiday']) table-danger @endif
                      "
                  >
                    <td class="font-weight-bold">
                      <span class="mr-3">
                        {{ \App\Support\UiLabels::nepaliDate((string) $displayMonthName) }}
                        {{ $loop->iteration }}
                      </span>
                      <span class="text-secondary">
                        {{ \App\Support\UiLabels::date($day['day'], 'Y F d') }}
                      </span>
                      @if (\Carbon\Carbon::today() == $day['day'])
                        <span class="badge badge-pill badge-success ml-3">
                          {{ __('TODAY') }}
                        </span>
                      @endif
                    </td>
                    <td class="font-weight-bold">
                      {{ \App\Support\UiLabels::date($day['day'], 'l') }}
                    </td>
                    <td>
                      @if ($day['day']->format('l') == 'Saturday')
                        <span>
                          {{ __('Holiday') }}
                        </span>
                        <br />
                      @endif
                      @foreach ($day['events'] as $event)
                        <span>
                          {{ $event->title }}
                        </span>
                        <button class="btn text-primary" wire:click="displayCalendarEvent({{ $event }})">
                          <i class="fas fa-pencil-alt"></i>
                          {{ __('Edit event') }}
                        </button>
                        <br />
                      @endforeach
                    </td>
                    <td class="text-right">
                      <button class="btn btn-light"
                          wire:click="addEventForADate({{ json_encode($day['day']->toDateString()) }})">
                        <i class="fas fa-plus-circle"></i>
                        {{ __('Add event') }}
                      </button>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="p-3">
            {{ __('Month not selected.') }}
            {{ __('Please select a month.') }}
          </div>
        @endif
      </div>
      @endif
    </div>
  </x-base-component>

</div>
