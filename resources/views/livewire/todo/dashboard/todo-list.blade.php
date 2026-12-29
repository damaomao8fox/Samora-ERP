<div>

  <x-list-component>
    <x-slot name="listInfo">
      <div class="py-3 d-flex justify-content-between">
        <div class="px-2 pt-2 font-weight-bold mr-4">
          {{ __('Total :') }} {{ $totalTodoCount }}
        </div>
        <div class="font-weight-bold h6 d-flex">
          <div class="d-flex">
            <div class="d-flex flex-column justify-content-center mr-3 o-heading o-linear-gradient-text-color">
              <i class="fas fa-funnel mr-1"></i>
              {{ __('Filter') }}
            </div>
            <div class="dropdown p-0 px-2">
              <button class="btn
                  @if ($modes['showOnlyPendingMode'])
                    btn-danger
                  @elseif ($modes['showOnlyDoneMode'])
                    btn-success
                  @elseif ($modes['showOnlyProgressMode'])
                    btn-warning
                  @elseif ($modes['showOnlyDeferredMode'])
                    btn-light
                  @elseif ($modes['showOnlyCancelledMode'])
                    btn-light
                  @elseif ($modes['showAllMode'])
                    btn-light border border-white
                  @endif
                  dropdown-toggle"
                  style="min-width: 100px;"
                  type="button" id="dropdownMenuButtonToolbar" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                @if ($modes['showOnlyPendingMode'])
                  {{ __('Pending') }}
                @elseif ($modes['showOnlyDoneMode'])
                  {{ __('Done') }}
                @elseif ($modes['showOnlyProgressMode'])
                  {{ __('Progress') }}
                @elseif ($modes['showAllMode'])
                  {{ __('All') }}
                @elseif ($modes['showOnlyDeferredMode'])
                  {{ __('Deferred') }}
                @elseif ($modes['showOnlyCancelledMode'])
                  {{ __('Cancelled') }}
                @else
                  {{ __('Whoops') }}
                @endif
              </button>
              <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuButtonToolbar">
                <button class="dropdown-item" wire:click="enterMode('showOnlyPendingMode')">
                  {{ __('Pending') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyProgressMode')">
                  {{ __('Progress') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyDoneMode')">
                  {{ __('Done') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyDeferredMode')">
                  {{ __('Deferred') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showOnlyCancelledMode')">
                  {{ __('Cancelled') }}
                </button>
                <button class="dropdown-item" wire:click="enterMode('showAllMode')">
                  {{ __('All') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </x-slot>

    <x-slot name="listHeadingRow">
      <th>
        {{ __('ID') }}
      </th>
      <th>
        {{ __('Title') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Priority') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Due date') }}
      </th>
      <th class="d-none d-md-table-cell">
        {{ __('Assigned to') }}
      </th>
      <th>
        {{ __('Status') }}
      </th>
      <th class="text-right">
        {{ __('Action') }}
      </th>
    </x-slot>

    <x-slot name="listBody">
      @foreach ($todos as $todo)
        <x-table-row-component>
          <x-table-cell>
            {{ $todo->todo_id }}
          </x-table-cell>
          <x-table-cell>
            {{ \Illuminate\Support\Str::limit($todo->title, 60, $end=' ...') }}
          </x-table-cell>
          <td class="d-none d-md-table-cell">
            <i class="fas fa-circle text-primary mr-1"></i>
            {{ $todo->priority }}
          </td>
          <td class="d-none d-md-table-cell">
            @if ($todo->due_date)
              {{ $todo->due_date }}
            @else
              <i class="far fa-question-circle text-muted"></i>
            @endif
          </td>
          <td class="d-none d-md-table-cell">
            @if ($todo->assignedTo)
              <i class="fas fa-user-circle mr-1"></i>
              {{ $todo->assignedTo->name }}
            @else
              <i class="far fa-question-circle text-muted"></i>
            @endif
          </td>
          <td>
            @if ($todo->status == 'pending')
              <span class="badge badge-pill badge-danger">
                {{ __('Pending') }}
              </span>
            @elseif ($todo->status == 'progress')
              <span class="badge badge-pill badge-warning">
                {{ __('Progress') }}
              </span>
            @elseif ($todo->status == 'done')
              <span class="badge badge-pill badge-success">
                {{ __('Done') }}
              </span>
            @else
              {{ $todo->status }}
            @endif
          </td>
          <td class="text-right">
            @if ($modes['confirmDelete'])
              @if ($deletingTodo->todo_id == $todo->todo_id)
                <button class="btn btn-danger mr-1" wire:click="deleteTodo">
                  {{ __('Confirm delete') }}
                </button>
                <button class="btn btn-light mr-1" wire:click="cancelDeleteTodo">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            @if ($modes['cannotDelete'])
              @if ($deletingTodo->todo_id == $todo->todo_id)
                <span class="text-danger mr-3">
                  <i class="fas fa-exclamation-circle mr-1"></i>
                  {{ __('Todo cannot be deleted') }}
                </span>
                <button class="btn btn-light mr-1" wire:click="cancelCannotDeleteTodo">
                  {{ __('Cancel') }}
                </button>
              @endif
            @endif
            <x-list-edit-button-component clickMethod="$dispatch('displayTodo', { todoId: {{ $todo->todo_id }} })">
            </x-list-edit-button-component>
            <x-list-view-button-component clickMethod="$dispatch('displayTodo', { todoId: {{ $todo->todo_id }} })">
            </x-list-view-button-component>
            <x-list-delete-button-component clickMethod="confirmDeleteTodo({{ $todo->todo_id }})">
            </x-list-delete-button-component>
          </td>
        </x-table-row-component>
      @endforeach
    </x-slot>

    <x-slot name="listPaginationLinks">
      {{ $todos->links() }}
    </x-slot>
  </x-list-component>

</div>
