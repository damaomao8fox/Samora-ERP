{{--
|
| Navigation menu desktop.
|
| This is the navigation menu for bigger screens (desktop, laptop, etc).
|
--}}

<div class="d-flex w-100">

  {{-- Top menu buttons. --}}
  @if ($cmsNavMenu)
    {{-- Home page --}}
    @include ('partials.cms.top-menu-button', [
      'btnRoute' => 'website-home',
      'iconFaClass' => 'fas fa-building',
      'btnText' => __('Home'),
    ])

    @foreach ($cmsNavMenu->cmsNavMenuItems()->orderBy('order', 'asc')->get() as $cmsNavMenuItem)
      @if ($cmsNavMenuItem->type == 'item')
        {{-- Do not show if linked webpage's visibility is not public --}}
        @if (! \App\Helpers\RouteHelper::webpageEnabled($cmsNavMenuItem->webpage))
          @continue
        @endif
        @include ('partials.cms.top-menu-button', [
          'btnRoute' => 'website-webpage',
          'btnParams' => ['permalink' => ltrim($cmsNavMenuItem->webpage->permalink, '/')],
          'iconFaClass' => 'fas fa-building',
          'btnText' => \App\Support\UiLabels::display($cmsNavMenuItem->name),
        ])
      @else
        @continue(! $cmsNavMenuItem->cmsNavMenuDropdownItems->contains(fn ($i) => \App\Helpers\RouteHelper::webpageEnabled($i->webpage)))
        @include ('partials.cms.top-menu-dropdown', [
          'iconFaClass' => 'fas fa-building',
          'btnText' => \App\Support\UiLabels::display($cmsNavMenuItem->name),
        ])
      @endif
    @endforeach
  @endif

</div>
