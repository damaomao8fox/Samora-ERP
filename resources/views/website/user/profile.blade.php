@extends ('website.cms.base')

@section ('content')
  <div class="container p-3">
    <div class="row">
      <div class="col-md-8 pt-4 pt-md-0">
        <div class="bg-white border shadow-sm mb-4">
          <h2 class="h5 font-weight-bold p-3">
            {{ Auth::user()->name }}
          </h2>

          {{-- Basic info --}}
          <div class="table-responsive">
            <table class="table mb-0">
              <tr class="border-top">
                <th class="border-0">{{ __('Name') }}</th>
                <td class="border-0">{{ Auth::user()->name }}</td>
              </tr>
              <tr>
                <th class="border-0">{{ __('Email') }}</th>
                <td class="border-0">{{ Auth::user()->email }}</td>
              </tr>
            </table>
          </div>
        </div>

        @if(count(\App\Http\Controllers\StaffWorkspaceController::accessibleMenu(auth()->user(), app(\App\Services\Authorization\PositionAccess::class))) > 0)
        <div class="bg-white border my-3 p-3">
          <h2 class="h5 font-weight-bold">岗位工作台</h2>
          <p class="text-muted">进入管理员分配的业务菜单及授权数据。</p>
          <a class="btn btn-primary" href="{{ route('staff.index') }}">进入岗位工作台</a>
        </div>
        @endif

        {{-- Cart --}}
        <div class="bg-white border my-3 p-3">
          <h2 class="h5 font-weight-bold">
            {{ __('Your cart') }}
          </h2>
          <div class="text-secondary">
            {{ __('Visit') }}
            <a href="{{ route('website-checkout') }}">{{ __('checkout') }}</a>
            {{ __('page to view your shoppping cart.') }}
          </div>
        </div>

        {{-- Orders --}}
        <div class="bg-white border my-3 p-3">
          <h2 class="h5 font-weight-bold">
            {{ __('Your orders') }}
          </h2>
          <div class="text-secondary">
            {{ __('No previous orders') }}
          </div>
        </div>
      </div>

      <div class="col-md-4 pt-3">
        <div class="d-none d-md-block">
          <div class="d-flex justify-content-center h-100">
            <div class="d-flex flex-column justify-content-center">
              <h2 class="h2 font-weight-bold mb-4">
                <i class="fas fa-user-circle fa-2x text-secondary"></i>
              </h2>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
