<div>

  <x-list-component>
    <x-slot name="listInfo">
      {{ __('Total :') }} {{ $totalUrlLinkCount }}
    </x-slot>

    <x-slot name="listHeadingRow">
      <th>
        {{ __('ID') }}
      </th>
      <th>
        {{ __('Link') }}
      </th>
      <th>
        {{ __('Description') }}
      </th>
      <th>
        {{ __('Groups') }}
      </th>
      <th class="text-right">
        {{ __('Action') }}
      </th>
    </x-slot>

    <x-slot name="listBody">
      @foreach ($urlLinks as $urlLink)
        <x-table-row-component>
          <x-table-cell>
            {{ $urlLink->url_link_id }}
          </x-table-cell>
          <x-table-cell>
            <span>
              {{ $urlLink->url }}
            </span>
          </x-table-cell>
          <td wire:click="$dispatch('displayUrlLink', {urlLink: {{ $urlLink }} })" role="button">
          {{ $urlLink->description }}
          </td>
          <td>
            @foreach ($urlLink->userGroups as $userGroup)
              <span class="badge badge-primary mr-2">
                {{ $userGroup->name }}
              </span>
            @endforeach
          </td>
          <td class="text-right">
            @if ($modes['confirmDelete'])
              @if ($deletingUrlLink->url_link_id == $urlLink->url_link_id)
                <button class="btn btn-danger mr-1" wire:click="deleteUrlLink">
                  {{ __('Confirm delete') }}
                </button>
                <button class="btn btn-light mr-1" wire:click="cancelDeleteUrlLink">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            @if ($modes['cannotDelete'])
              @if ($deletingUrlLink->url_link_id == $urlLink->url_link_id)
                <span class="text-danger mr-3">
                  <i class="fas fa-exclamation-circle mr-1"></i>
                  {{ __('Url link cannot be deleted') }}
                </span>
                <button class="btn btn-light mr-1" wire:click="cancelCannotDeleteUrlLink">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            <x-list-edit-button-component clickMethod="$dispatch('displayUrlLink', {urlLinkId: {{ $urlLink->url_link_id }} })">
            </x-list-edit-button-component>
            <x-list-view-button-component clickMethod="$dispatch('displayUrlLink', {urlLinkId: {{ $urlLink->url_link_id }} })">
            </x-list-view-button-component>
            <x-list-delete-button-component clickMethod="confirmDeleteUrlLink({{ $urlLink->url_link_id }})">
            </x-list-delete-button-component>
          </td>
        </x-table-row-component>
      @endforeach
    </x-slot>

    <x-slot name="listPaginationLinks">
      {{ $urlLinks->links() }}
    </x-slot>
  </x-list-component>

</div>
