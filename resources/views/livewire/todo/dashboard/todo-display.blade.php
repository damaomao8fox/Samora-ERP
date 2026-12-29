<div>

  {{-- Basic info --}}
  <div class="py-5 mb-2 text-center o-linear-gradient o-border-radius">
    <div class="h4-rm h-md-1 o-heading o-linear-gradient-text-color">
      {{ $todo->title }}
    </div>
    <div class="h5">
      {{ $todo->created_at }}
    </div>
  </div>

  {{--
  |
  | Toolbar.
  |
  --}}

  <x-toolbar-component>
    <x-slot name="toolbarInfo">
      {{ __('Task') }}
      <i class="fas fa-angle-right mx-2"></i>
      {{ $todo->todo_id }}
    </x-slot>
    <x-slot name="toolbarButtons">
      <x-toolbar-button-component btnBsClass="btn-light" btnClickMethod="$refresh">
        <i class="fas fa-refresh"></i>
      </x-toolbar-button-component>
      <x-toolbar-button-component btnBsClass="btn-light" btnClickMethod="$dispatch('exitTodoDisplay')">
        <i class="fas fa-times-circle text-danger mr-1"></i>
        {{ __('Close') }}
      </x-toolbar-button-component>
    </x-slot>
  </x-toolbar-component>

  {{--
     |
     | Task general information
     |
  --}}

  <div class="bg-white p-3 border">
    <div class="mb-0 h5 font-weight-bold bg-white">
      @if ($modes['updateTitleMode'])
        <div class="p-3">
          @livewire ('todo.dashboard.todo-edit-title', ['todo' => $todo,])
        </div>
      @else
        <div class="d-flex justify-content-between py-3">
          <div class="pl-3 d-flex flex-column justify-content-center o-heading">
            {{ $todo->title }}
          </div>
          <div>
            <button class="btn mx-3" wire:click="enterMode('updateTitleMode')">
              {{ __('Edit') }}
            </button>
          </div>
        </div>
      @endif
    </div>

    <div>
      <div class="row border-bottom" style="margin: auto;">
        <div class="col-md-2 border-rm p-3 bg-white o-heading">
          {{ __('Task ID') }}
        </div>
        <div class="col-md-10 border-rm bg-white p-3">
          {{ $todo->todo_id }}
        </div>
      </div>
    </div>

    <div>
      <div class="row border-bottom" style="margin: auto;">
        <div class="col-md-2 border-rm p-3 bg-light o-heading">
          {{ __('Posted Date') }}
        </div>
        <div class="col-md-10 border-rm bg-white p-3">
          {{ $todo->created_at->toDateString() }}
        </div>
      </div>
    </div>

    <div>
      <div class="row border-bottom" style="margin: auto;">
        <div class="col-md-2 border-rm p-3 bg-light o-heading">
          {{ __('Due Date') }}
        </div>
        <div class="col-md-10 border-rm bg-white p-3">
          @if ($modes['updateDueDateMode'])
            <div class="p-3">
              @livewire ('todo.dashboard.todo-edit-due-date', ['todo' => $todo,])
            </div>
          @else
            <div class="d-flex justify-content-between">
              <div>
                @if ($todo->due_date)
                  {{ $todo->due_date }}
                @else
                  <span class="badge badge-warning badge-pill">
                    {{ __('Not set') }}
                  </span>
                @endif
              </div>
              <div>
                <button class="btn" wire:click="enterMode('updateDueDateMode')">
                  {{ __('Edit') }}
                </button>
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div>
      <div class="row border-bottom" style="margin: auto;">
        <div class="col-md-2 border-rm p-3 bg-light o-heading">
          {{ __('Priority') }}
        </div>
        <div class="col-md-10 border-rm bg-white p-3">
          @if ($modes['updatePriorityMode'])
            <div class="p-3">
              @livewire ('todo.dashboard.todo-edit-priority', ['todo' => $todo,])
            </div>
          @else
            <div class="d-flex justify-content-between">
              <div>
                {{ $todo->priority }}
              </div>
              <div>
                <button class="btn" wire:click="enterMode('updatePriorityMode')">
                  {{ __('Edit') }}
                </button>
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div>
      <div class="row border-bottom" style="margin: auto;">
        <div class="col-md-2 border-rm p-3 bg-light o-heading">
          {{ __('Description') }}
        </div>
        <div class="col-md-10 border-rm bg-white p-3">
          @if ($modes['updateDescriptionMode'])
            @livewire ('todo.dashboard.todo-edit-description', ['todo' => $todo,])
          @else
            <div class="d-flex justify-content-between">
              <div>
                @if ($todo->description)
                  {{ $todo->description }}
                @else
                  <div class="text-secondary">
                    {{ __('Description not provided') }}
                  </div>
                @endif
              </div>
              <div>
                <button class="btn" wire:click="enterMode('updateDescriptionMode')">
                  {{ __('Edit') }}
                </button>
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>

  </div>


  {{--
     |
     | Assigned to
     |
  --}}
  <div class="bg-white border p-3 my-3">

    <div class="o-heading mb-3">
      {{ __('Assigned to') }}
    </div>

    <div>

      @if ($modes['updateAssignedToMode'])
        @livewire ('todo.dashboard.todo-edit-assigned-to', ['todo' => $todo,])
      @else
        <div class="d-flex justify-content-between">
          <div>
            @if ($todo->assignedTo)
              <i class="fas fa-user-circle mr-1"></i>
              {{ $todo->assignedTo->name }}
            @else
              <span class="badge badge-warning badge-pill">
                {{ __('Not set') }}
              </span>
            @endif
          </div>

          <div>
            <button class="btn" wire:click="enterMode('updateAssignedToMode')">
              {{ __('Edit') }}
            </button>
          </div>
        </div>
      @endif
    </div>
  </div>


  {{--
     |
     | Status
     |
  --}}
  <div class="bg-white border p-3 my-3">

    <div class="o-heading mb-3">
      {{ __('Status') }}
    </div>

    <div>
      @if ($modes['updateStatusMode'])
        @livewire ('todo.dashboard.todo-edit-status', ['todo' => $todo,])

      @else
        <div class="d-flex justify-content-between">
          <div>
            @if ($todo->status == 'pending')
              <span class="badge badge-danger badge-pill">
                {{ __('Pending') }}
              </span>
            @elseif ($todo->status == 'progress')
              <span class="badge badge-warning badge-pill">
                {{ __('Progress') }}
              </span>
            @elseif ($todo->status == 'deferred')
              <span class="badge badge-light badge-pill">
                {{ __('Deferred') }}
              </span>
            @elseif ($todo->status == 'cancelled')
              <span class="badge badge-light badge-pill">
                {{ __('Cancelled') }}
              </span>
            @elseif ($todo->status == 'done')
              <span class="badge badge-success badge-pill">
                {{ __('Done') }}
              </span>
            @else
              {{ $todo->status }}
            @endif
          </div>

          <div>
            <button class="btn" wire:click="enterMode('updateStatusMode')">
              {{ __('Edit') }}
            </button>
          </div>
        </div>
      @endif
    </div>
  </div>


  {{--
     |
     | Delete task
     |
  --}}
  <div class="bg-white border my-3">
    <div>
      <div class="d-flex justify-content-between p-3">
        <div>
          <div class="o-heading">
              {{ __('Delete this task') }}
          </div>
          <div>
            {{ __('Please be sure') }}
          </div>
        </div>
        <div>
          @if ($modes['deleteMode'])
            <button class="btn btn-danger" wire:click="deleteTodo">
              {{ __('Confirm delete') }}
            </button>
            <button class="btn btn-light" wire:click="exitMode('deleteMode')">
              {{ __('Cancel') }}
            </button>
          @else
            <button class="btn btn-danger" wire:click="enterMode('deleteMode')">
              {{ __('Delete') }}
            </button>
          @endif
        </div>
      </div>
    </div>
  </div>

</div>
