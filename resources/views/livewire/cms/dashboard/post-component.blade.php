<div>
  
  <x-base-component moduleName="{{ __('Posts') }}">

    {{--
    |
    | Toolbar.
    |
    --}}

    <x-slot name="toolbar">
      @include ('partials.dashboard.spinner-button')

      @if ($modes['listPostMode'] || !array_search(true, $modes))
      @include ('partials.dashboard.tool-bar-button-pill', [
          'btnClickMethod' => "enterMode('createPostMode')",
          'btnIconFaClass' => 'fas fa-plus-circle',
          'btnText' => __('Create'),
          'btnCheckMode' => 'createPostMode',
      ])
      @endif

      @if ($modes['listPostMode'] || !array_search(true, $modes))
        <x-toolbar-dropdown-component toolbarButtonDropdownId="postToolbarDropdown">
          <x-toolbar-dropdown-item-component clickMethod="enterMode('search')">
            {{ __('Search') }}
          </x-toolbar-dropdown-item-component>
          <x-toolbar-dropdown-item-component clickMethod="enterMode('createPostCategoryMode')">
            {{ __('Create post category') }}
          </x-toolbar-dropdown-item-component>
        </x-toolbar-dropdown-button>
      @endif
    </x-slot>

    <div>

      {{--
      |
      | Use required component as per mode.
      |
      --}}

      @if ($modes['createPostMode'])
        @livewire ('cms.dashboard.webpage-create', ['is_post' => 'yes',])
      @elseif ($modes['listPostMode'])
        @livewire ('cms.dashboard.post-list')
      @elseif ($modes['search'])
        @livewire ('webpage.dashboard.post-search')
      @elseif ($modes['displayPostMode'])
        @livewire ('cms.dashboard.webpage-display', ['webpage' => $displayingPost,])
      @elseif ($modes['createPostCategoryMode'])
        @livewire ('cms.dashboard.post-category-create')
      @else
        @livewire ('cms.dashboard.post-list')
      @endif

    </div>
  </x-base-component>

</div>
