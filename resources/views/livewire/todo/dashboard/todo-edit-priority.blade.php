<div>

  <select class="custom-control w-75" wire:model="priority">
    <option value="low">{{ __('Low') }}</option>
    <option value="medium">{{ __('Medium') }}</option>
    <option value="high">{{ __('High') }}</option>
  </select>

  <div class="my-3">
    @include ('partials.button-update')
    @include ('partials.button-cancel', ['clickEmitEventName' => 'todoUpdatePriorityCancelled',])
  </div>

</div>
