<div>

  <select class="custom-control w-75" wire:model="status">
    <option value="pending">{{ __('Pending') }}</option>
    <option value="progress">{{ __('Progress') }}</option>
    <option value="deferred">{{ __('Deferred') }}</option>
    <option value="cancelled">{{ __('Cancelled') }}</option>
    <option value="done">{{ __('Done') }}</option>
  </select>

  <div class="my-3">
    @include ('partials.button-update')
    @include ('partials.button-cancel', ['clickEmitEventName' => 'todoUpdateStatusCancelled',])
  </div>

</div>
