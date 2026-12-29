<div class="bg-white border p-3">

  <div class="mb-3 font-weight-bold">
    {{ __('Edit company info') }}
  </div>
  <div class="form-group">
    <label class="font-weight-bold">
      {{ __('Key') }}
    </label>
    <input type="text" class="form-control" wire:model="info_key">
  </div>
  <div class="form-group">
    <label class="font-weight-bold">
      {{ __('Value') }}
    </label>
    <input type="text" class="form-control" wire:model="info_value">
  </div>

  <div>
    @include ('partials.button-store')
    @include ('partials.button-cancel', ['clickEmitEventName' => 'companyInfoUpdateCancelled',])
  </div>

</div>
