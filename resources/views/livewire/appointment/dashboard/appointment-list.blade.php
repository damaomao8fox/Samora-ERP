<div>

  <x-list-component>
    <x-slot name="listInfo">
      {{ __('Total :') }} {{ $totalAppointmentCount }}
    </x-slot>

    <x-slot name="listHeadingRow">
      <th>
        {{ __('ID') }}
      </th>
      <th>
        {{ __('Applicant') }}
      </th>
      <th>
        {{ __('Phone') }}
      </th>
      <th>
        {{ __('Staff name') }}
      </th>
      <th>
        {{ __('Date') }}
      </th>
      <th>
        {{ __('Time') }}
      </th>
      <th>
        {{ __('Status') }}
      </th>
      <th class="text-right">
        {{ __('Action') }}
      </th>
    </x-slot>

    <x-slot name="listBody">
      @foreach ($appointments as $appointment)
        <x-table-row-component>
          <x-table-cell>
            {{ $appointment->appointment_id }}
          </x-table-cell>
          <x-table-cell>
            <strong>
              {{ $appointment->applicant_name }}
            </strong>
          </x-table-cell>
          <td>
            <div>
              {{ $appointment->applicant_phone }}
            </div>
          </td>
          <td class="h6 font-weight-bold" role="button" wire:click="$dispatch('displayAppointment', { appointment: {{ $appointment }} })">
            {{ $appointment->teamMember->name }}
          </td>
          <td>
            {{ \Carbon\Carbon::create($appointment->appointment_date_time)->toDateString() }}
          </td>
          <td>
            {{ \Carbon\Carbon::create($appointment->appointment_date_time)->toTimeString() }}
          </td>
          <td>
            @if ($appointment->status == 'requested')
              <span class="badge badge-pill badge-danger badge-primary">
              {{ $appointment->status }}
              </span>
            @elseif ($appointment->status == 'accepted')
              <span class="badge badge-pill badge-primary badge-primary">
              {{ $appointment->status }}
              </span>
            @elseif ($appointment->status == 'rejected')
              <span class="badge badge-pill badge-dark badge-primary">
              {{ $appointment->status }}
              </span>
            @elseif ($appointment->status == 'progress')
              <span class="badge badge-pill badge-warning badge-primary">
              {{ $appointment->status }}
              </span>
            @elseif ($appointment->status == 'done')
              <span class="badge badge-pill badge-success badge-primary">
              {{ $appointment->status }}
              </span>
            @else
              <span class="badge badge-pill badge-light badge-primary">
                {{ __('Unknown') }}
              </span>
            @endif
          </td>
          <td class="text-right">
            @if ($modes['confirmDelete'])
              @if ($deletingAppointment->appointment_id == $appointment->appointment_id)
                <button class="btn btn-danger mr-1" wire:click="deleteAppointment">
                  {{ __('Confirm delete') }}
                </button>
                <button class="btn btn-light mr-1" wire:click="cancelDeleteAppointment">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            @if ($modes['cannotDelete'])
              @if ($deletingAppointment->appointment_id == $appointment->appointment_id)
                <span class="text-danger mr-3">
                  <i class="fas fa-exclamation-circle mr-1"></i>
                  {{ __('Appointment cannot be deleted') }}
                </span>
                <button class="btn btn-light mr-1" wire:click="cancelCannotDeleteAppointment">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            <x-list-edit-button-component clickMethod="$dispatch('displayAppointment', { appointmentId: {{ $appointment->appointment_id }} })">
            </x-list-edit-button-component>
            <x-list-view-button-component clickMethod="$dispatch('displayAppointment', { appointmentId: {{ $appointment->appointment_id }} })">
            </x-list-view-button-component>
            <x-list-delete-button-component clickMethod="confirmDeleteAppointment({{ $appointment->appointment_id }})">
            </x-list-delete-button-component>
          </td>
        </x-table-row-component>
      @endforeach
    </x-slot>

    <x-slot name="listPaginationLinks">
      {{ $appointments->links() }}
    </x-slot>
  </x-list-component>

</div>
