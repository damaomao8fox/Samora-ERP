<div>

  {{--
  |
  | Toolbar
  |
  --}}

  <x-toolbar-classic toolbarTitle="{{ __('Users') }}">
    @include ('partials.dashboard.spinner-button')
    @if (! array_search(true, $modes) || $modes['listUserMode'])
      @can('is-verified-admin')
        <a class="btn btn-outline-primary align-self-center mr-2" href="{{ route('positions.index') }}">岗位与权限</a>
      @endcan
      <a class="btn btn-outline-primary align-self-center mr-2" href="{{ route('admin-invitations.index') }}">
        {{ __('admin_invites.title') }}
      </a>
      @include ('partials.dashboard.tool-bar-button-pill', [
          'btnClickMethod' => "enterMode('createUserMode')",
          'btnIconFaClass' => 'fas fa-plus-circle',
          'btnText' => __('Create'),
          'btnCheckMode' => 'createUserMode',
      ])
    @endif

    @if (! array_search(true, $modes) || $modes['listUserMode'])
      <x-toolbar-dropdown-component toolbarButtonDropdownId="userToolbarDropdown">
        <x-toolbar-dropdown-item-component clickMethod="enterMode('search')">
          {{ __('Search') }}
        </x-toolbar-dropdown-item-component>
      </x-toolbar-dropdown-button>
    @endif
  </x-toolbar-classic>

  {{--
  |
  | Flash message div.
  |
  --}}

  @if (session()->has('message'))
    @include ('partials.flash-message', ['message' => session('message'),])
  @endif

  {{--
  | 
  | Show required components as per mode
  |
  --}}

  @if ($modes['createUserMode'])
    @livewire ('user.dashboard.user-create')
  @elseif ($modes['listUserMode'])
    @livewire ('user.dashboard.user-list')
  @elseif ($modes['displayUserMode'])
    @livewire ('user.dashboard.user-display', ['user' => $displayingUser,])
  @else
    @livewire ('user.dashboard.user-list')
  @endif

</div>
