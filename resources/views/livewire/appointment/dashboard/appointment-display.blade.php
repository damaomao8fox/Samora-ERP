<div>

  {{-- Basic info --}}
  <div class="py-5 mb-2 text-center o-linear-gradient o-border-radius">
    <div class="h2 o-heading o-linear-gradient-text-color">
      {{ $appointment->teamMember->name }}
    </div>
    <div class="h5">
      {{ $appointment->appointment_date_time }}
    </div>
  </div>

  {{--
  |
  | Toolbar.
  |
  --}}

  <x-toolbar-component>
    <x-slot name="toolbarInfo">
      {{ __('Appointment') }}
      <i class="fas fa-angle-right mx-2"></i>
      {{ $appointment->appointment_id }}
    </x-slot>
    <x-slot name="toolbarButtons">
      <x-toolbar-button-component btnBsClass="btn-light" btnClickMethod="$refresh">
        <i class="fas fa-refresh"></i>
      </x-toolbar-button-component>
      <x-toolbar-button-component btnBsClass="btn-light" btnClickMethod="$dispatch('exitAppointmentDisplay')">
        <i class="fas fa-times-circle text-danger mr-1"></i>
        {{ __('Close') }}
      </x-toolbar-button-component>
    </x-slot>
  </x-toolbar-component>

  <div class="table-responsive bg-white border mb-2">
    <table class="table border-bottom border mb-0">
      <tbody>
        <tr>
          <th class="o-heading">
            <i class="fas fa-user-circle mr-1"></i>
            {{ __('Employee name') }}
          </th>
          <td>
            {{ $appointment->teamMember->name }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            <i class="fas fa-user-circle mr-1"></i>
            {{ __('Applicant Name') }}
          </th>
          <td>
            {{ $appointment->applicant_name }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            <i class="fas fa-user-circle mr-1"></i>
            {{ __('Appointment date time') }}
          </th>
          <td>
            {{ $appointment->appointment_date_time }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            <i class="fas fa-phone mr-1"></i>
            {{ __('Applicant Phone') }}
          </th>
          <td>
            {{ $appointment->applicant_phone }}
          </td>
        </tr>
        <tr>
          <th class="o-heading">
            <i class="fas fa-envelope mr-1"></i>
            {{ __('Description') }}
          </th>
          <td>
            {{ $appointment->applicant_description }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  @if (false)
  {{-- Delete appointment --}}
  <div class="bg-white border p-3 mb-2">
    <div class="o-heading">
      {{ __('Delete this appointment') }}
    </div>
    <div>
      {{ __('Please delete from the list') }}
    </div>
  </div>
  @endif

</div>
