{{--
 **
 * Samora ERP - Laravel Livewire dashboard
 *
--}}


{{--
|--------------------------------------------------------------------------
| Welcome to the dashboard
|--------------------------------------------------------------------------
|
| Dashboard blade file.
|
| This is the blade file of dashboard main screen. It is this screen
| that the admin users will see most of the time.
|
| If you want to modify the dashboard screen of our application,
| then this is the file that you have to edit.
|
--}}


@extends ('layouts.app')

@section ('content')
  <div class="p-0">
    @can ('is-verified-admin')
      <div class="card border-0 shadow-sm mt-3">
        <div class="card-body d-flex flex-wrap align-items-center">
          <strong class="mr-3">中国财务管理</strong>
          <a class="btn btn-outline-primary mr-2 my-1" href="{{ route('cn.accounting.index') }}">中国财务账套</a>
          <a class="btn btn-outline-primary my-1" href="{{ route('china-vat.index') }}">中国增值税</a>
        </div>
      </div>
    @endcan
    {{--
    |
    | Upper part
    |
    --}}
    <div class="row mb-4 pt-3">
      {{-- Shop glance --}}
      @if (has_module('shop'))
        <div class="col-12 col-md-3">
          <div class="mb-2">
            @livewire ('shop.dashboard.shop-glance')
          </div>
        </div>
      @endif

      {{-- Online order glance --}}
      @if (has_module('shop'))
        <div class="col-12 col-md-3">
          <div class="mb-2">
            @livewire ('online-order.dashboard.online-order-glance')
          </div>
        </div>
      @endif

      {{-- Notice glance --}}
      @if (\App\Support\ModuleFlags::enabled('collaboration'))
        <div class="col-12 col-md-3">
          <div class="mb-2">
            @livewire ('cms.dashboard.notice-glance-component')
          </div>
        </div>
      @endif

      {{-- Contact form glance --}}
			@if (\App\Support\ModuleFlags::enabled('marketing'))
        <div class="col-12 col-md-3">
          <div class="mb-2">
            @livewire ('contact-form.dashboard.contact-message-glance-component')
          </div>
        </div>
      @endif
    </div>

    {{--
    |
    | Lower part
    |
    --}}
    <div>
			@if (\App\Support\ModuleFlags::enabled('collaboration'))
        @livewire ('todo.dashboard.todo-glance')
      @endif
    </div>

    {{--
    |
    | Show create company message if company does not exist.
    |
    | TODO: Make it more user friendly and intuitive to create
    |       a company if company does not exist.
    |
    --}}
    @if (! $company)
      <div class="my-4 p-3 border bg-white">
        <i class="fas fa-exclamation-circle text-danger mr-1"></i>
        {{ __('It seems you have not created company yet. Please create company.') }}
        <br />
        <i class="fas fa-exclamation-circle text-danger mr-1"></i>
        请到「系统管理 → 企业资料」创建企业。
      </div>
    @endif
  </div>

@endsection
