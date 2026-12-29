{{-- Show on smaller screens --}}
{{-- Show on all screens --update -- --}}
<div class="row p-3-rm justify-content-between-rm bg-light-rm mb-3" style="margin: auto;">

  @if (has_module('shop'))
  <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
    <a href="{{ route('sale') }}" class="btn btn-light p-3 w-100">
      @if (config('app.cmp_type') === 'cafe')
        <i class="fas fa-skating mr-3"></i>
        <br/>
        {{ __('Takeaway') }}
      @else
        <i class="fas fa-dice-d6 mr-3"></i>
        <br/>
        {{ __('Sales') }}
      @endif
    </a>
  </div>
  @endif

  @if (has_module('shop'))
    @if (config('app.cmp_type') === 'cafe')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('cafesale') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-table mr-3"></i>
        <br/>
        {{ __('Tables') }}
      </a>
    </div>
    @endif
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('daybook') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-book mr-3"></i>
        <br/>
        {{ __('Daybook') }}
      </a>
    </div>
    @endcan
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('weekbook') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-book mr-3"></i>
        <br/>
        {{ __('Weekbook') }}
      </a>
    </div>
    @endcan
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('menu') }}" class="btn btn-light p-3 w-100">
        @if (config('app.cmp_type') === 'cafe')
          <i class="fas fa-list mr-3"></i>
          <br/>
          {{ __('Menu') }}
        @else
          <i class="fas fa-list mr-3"></i>
          <br/>
          {{ __('Products') }}
        @endif
      </a>
    </div>
    @endcan
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('customer') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-users mr-3"></i>
        <br/>
        {{ __('Customer') }}
      </a>
    </div>
    @endcan
  @endif

  @if (has_module('shop'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('online-order') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-cloud-download-alt mr-3"></i>
        <br/>
        {{ __('Weborders') }}
      </a>
    </div>
    @endcan
  @endif

  @if (has_module('cms'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('dashboard-cms-post') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-edit mr-3"></i>
        <br/>
        {{ __('Post') }}
      </a>
    </div>
    @endcan
  @endif

  @if (has_module('school'))
    @can ('is-admin')
    <div class="col-6 col-md-3-rm mr-3-rm mb-3 p-0 pr-3">
      <a href="{{ route('dashboard-school-calendar') }}" class="btn btn-light p-3 w-100">
        <i class="fas fa-calendar mr-3"></i>
        <br/>
        {{ __('Calendar') }}
      </a>
    </div>
    @endcan
  @endif

</div>
