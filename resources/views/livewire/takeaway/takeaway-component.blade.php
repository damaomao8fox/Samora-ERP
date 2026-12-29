<div class="p-3 p-md-0">

  <div class="mb-3">
    <div>
      {{-- Toolbar --}}
      <x-toolbar-classic toolbarTitle="{{ __('Sales') }}">
        @include ('partials.dashboard.spinner-button')
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "enterMode('create')",
            'btnIconFaClass' => 'fas fa-plus-circle',
            'btnText' => __('New'),
            'btnCheckMode' => 'create',
        ])
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "enterMode('list')",
            'btnIconFaClass' => 'fas fa-list',
            'btnText' => __('List'),
            'btnCheckMode' => 'list',
        ])
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "enterMode('search')",
            'btnIconFaClass' => 'fas fa-search',
            'btnText' => __('Search'),
            'btnCheckMode' => 'search',
        ])
        @if ($modes['display'])
          @include ('partials.dashboard.tool-bar-button-pill', [
              'btnClickMethod' => "enterMode('display')",
              'btnIconFaClass' => 'fas fa-circle',
              'btnText' => __('Takeaway display'),
              'btnCheckMode' => 'display',
          ])
        @endif
        @include ('partials.dashboard.tool-bar-button-pill', [
            'btnClickMethod' => "clearModes",
            'btnIconFaClass' => 'fas fa-times',
            'btnText' => '',
            'btnCheckMode' => '',
        ])
      </x-toolbar-classic>
    </div>
  </div>

  {{--
     |
     | Use required component as per mode
     |
  --}}

  @if ($modes['create'])
    @livewire ('takeaway.takeaway-create')
  @elseif ($modes['display'])
    @if ($displayingTakeaway && $displayingTakeaway->status == 'closed')
      @livewire ('core.dashboard.core-sale-invoice-display', ['saleInvoice' => $displayingTakeaway->saleInvoice,])
    @else
      @livewire ('sale-invoice.dashboard.sale-invoice-editor', ['saleInvoice' => $displayingTakeaway->saleInvoice,])
    @endif
  @elseif ($modes['list'])
    @livewire ('takeaway.takeaway-list')
  @elseif ($modes['search'])
    <div class="alert alert-info">{{ __('Takeaway search is not available yet.') }}</div>
  @else
  @endif

</div>
