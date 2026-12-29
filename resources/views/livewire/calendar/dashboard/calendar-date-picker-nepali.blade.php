<div>

  <div class="d-flex flex-column">
    <div class="d-flex justify-content-start">
      <button class="btn btn-light badge-pill mr-4" wire:click="selectPreviousMonth">
        {{ __('Previous') }}
      </button>
      <div class="dropdown">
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
      <button class="btn btn-light badge-pill" wire:click="selectNextMonth">
        {{ __('Next') }}
      </button>
    </div>

    <div class="d-flex justify-content-center">
      <strong>
        {{ \App\Support\UiLabels::nepaliDate((string) $displayMonthName) }}
      </strong>
    </div>

    <div class="d-flex justify-content-start p-0">
      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Sun') }}
        </div>
        @foreach ($sunday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>

      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Mon') }}
        </div>
        @foreach ($monday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>

      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Tue') }}
        </div>
        @foreach ($tuesday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>

      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Wed') }}
        </div>
        @foreach ($wednesday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>

      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Thu') }}
        </div>
        @foreach ($thursday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>

      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Fri') }}
        </div>
        @foreach ($friday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>

      <div class="p-0 border m-0">
        <div class="border bg-danger text-white p-2">
          {{ __('Sat') }}
        </div>
        @foreach ($saturday as $day)
          <div class="border">
            @if ($day)
              <div wire:click="selectDate({{ json_encode($day) }})" role="button">
                {{ $day[1] }}
              </div>
            @else
              &nbsp;
            @endif
          </div>
        @endforeach
      </div>
    </div>
  </div>

</div>
