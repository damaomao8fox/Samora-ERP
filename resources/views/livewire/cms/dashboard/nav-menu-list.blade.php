<div>

  <div class="table-responsive">
    <table class="table table-hover table-bordered">
      <thead>
        <tr class="bg-white text-dark">
          <th>
            {{ __('Name') }}
          </th>
          <th>
            {{ __('Action') }}
          </th>
        </tr>
      </thead>
      <tbody class="bg-white">
        @if (!is_null($cmsNavMenus) && count($cmsNavMenus) > 0)
          @foreach ($cmsNavMenus as $cmsNavMenu)
            <x-table-row-component wire:click="$dispatch('displayCmsNavMenu', {cmsNavMenuId: {{ $cmsNavMenu->cms_nav_menu_id }} })" role="button">
              <td>
                {{ \App\Support\UiLabels::display($cmsNavMenu->name) }}
              </td>
              <td>
                <i class="fas fa-pencil-alt"></i>
              </td>
            </x-table-row-component>
          @endforeach
        @else
          <tr>
            <td colspan="2">
              <p class="font-weight-bold h4 py-4 text-center" style="color: #fe8d01;">
                <i class="fas fa-exclamation-circle mr-2"></i>
                {{ __('No nav menu') }}
              <p>
            </td>
          </tr>
        @endif
      </tbody>
    </table>
  </div>

</div>
