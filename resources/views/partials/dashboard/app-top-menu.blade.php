<div class="d-none d-md-block {{ config('app.app_top_menu_bg_color') }}-rm bg-white text-dark {{ config('app.app_top_menu_text_color') }}-rm border-bottom">
  <div class="d-flex justify-content-between o-darker-rm py-2">
    @guest
    @else
      <div class="d-flex align-items-center p-2 px-3">
        <img src="{{ asset('favicon.ico') }}" alt="" width="36" height="36" class="mr-2">
        <span class="h5 mb-0 font-weight-bold text-primary">{{ __('Samora ERP') }}</span>
      </div>

      {{-- Top menu buttons. --}}
      <div>
        {{-- User related. Is placed on top right part. --}}
        @include ('partials.dashboard.app-top-menu-user-dropdown')
      </div>
    @endguest
  </div>
</div>
