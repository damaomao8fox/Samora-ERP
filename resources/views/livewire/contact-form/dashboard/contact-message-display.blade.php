<div>

  {{-- Basic info --}}
  <div class="py-5 mb-2 text-center o-linear-gradient o-border-radius">
    <div class="h2 o-heading o-linear-gradient-text-color">
      {{ $contactMessage->sender_name }}
    </div>
    <div class="h5">
      {{ $contactMessage->message }}
    </div>
  </div>

  {{--
  |
  | Toolbar.
  |
  --}}

  <x-toolbar-component>
    <x-slot name="toolbarInfo">
      {{ __('Contact message') }}
      <i class="fas fa-angle-right mx-2"></i>
      {{ $contactMessage->contact_message_id }}
    </x-slot>
    <x-slot name="toolbarButtons">
      <x-toolbar-button-component btnBsClass="btn-light" btnClickMethod="$refresh">
        <i class="fas fa-refresh"></i>
      </x-toolbar-button-component>
      <x-toolbar-button-component btnBsClass="btn-light" btnClickMethod="$dispatch('exitContactMessageDisplay')">
        <i class="fas fa-times-circle text-danger mr-1"></i>
        {{ __('Close') }}
      </x-toolbar-button-component>
    </x-slot>
  </x-toolbar-component>

  <div class="table-responsive bg-white border mb-2">
    <table class="table border-bottom mb-0">
      <tbody>
        <tr class="border-0">
          <th class="border-0 o-heading">
            {{ __('Sender Name') }}
          </th>
          <td class="border-0">
            {{ $contactMessage->sender_name }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            {{ __('Sender Phone') }}
          </th>
          <td>
            {{ $contactMessage->sender_phone }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            {{ __('Sender Email') }}
          </th>
          <td>
            {{ $contactMessage->sender_email }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            {{ __('Message') }}
          </th>
          <td>
            {{ $contactMessage->message }}
          </td>
        </tr>
        <tr wire:key="{{ rand() }}">
          <th class="o-heading">
            {{ __('Status') }}
          </th>
          <td>
            <div>
              @if ($modes['updateStatus'])
                <select class="custom-control w-75" wire:model="contact_message_status">
                  <option value="new">{{ __('New') }}</option>
                  <option value="progress">{{ __('Progress') }}</option>
                  <option value="done">{{ __('Done') }}</option>
                </select>
                <div class="my-3">
                  <button class="btn btn-sm btn-success ml-2" wire:click="changeStatus">
                    {{ __('Save') }}
                  </button>
                  <button class="btn btn-sm btn-danger ml-2" wire:click="exitMode('updateStatus')">
                    {{ __('Cancel') }}
                  </button>
                </div>
              @else
                <div role="button" wire:click="enterMode('updateStatus')">
                  @if ($contactMessage->status == 'new')
                    <span class="badge badge-danger badge-pill">
                      {{ __('New') }}
                    </span>
                  @elseif ($contactMessage->status == 'progress')
                    <span class="badge badge-warning badge-pill">
                      {{ __('Progress') }}
                    </span>
                  @elseif ($contactMessage->status == 'done')
                    <span class="badge badge-success badge-pill">
                      {{ __('Done') }}
                    </span>
                  @else
                    {{ $contactMessage->status }}
                  @endif
                </div>
              @endif
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  @if (false)
  {{-- Delete contact message --}}
  <div class="bg-white border p-3-rm mb-2">
    <div class="o-heading">
      {{ __('Delete this contact message') }}
    </div>
    <div>
      {{ __('Once you delete, it cannot be undone. Please be sure.') }}
    </div>
  </div>
  @endif


</div>
