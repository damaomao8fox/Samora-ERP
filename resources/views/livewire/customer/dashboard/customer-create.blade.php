<div>

  <x-create-box-component title="{{ __('Create customer') }}">
    <div class="my-3 mb-4 bg-light border p-2">
      <i class="fas fa-exclamation-circle mr-1"></i>
      Fields marked with asterik (*) are compulsory.
    </div>

    <div class="form-group">
      <label>Name *</label>
      <input type="text" class="form-control" wire:model="name">
      @error('name') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>
        {{ __('Phone') }}
      </label>
      <input type="text" class="form-control" wire:model="phone">
      @error('phone') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Email') }}</label>
      <input type="text" class="form-control" wire:model="email">
      @error('email') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Address') }}</label>
      <input type="text" class="form-control" wire:model="address">
      @error('email') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('PAN Number') }}</label>
      <input type="text" class="form-control" wire:model="pan_num">
      @error('pan_num') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div>
      @include ('partials.button-store')
      @include ('partials.button-cancel', ['clickEmitEventName' => 'exitCreateMode',])
      @include ('partials.dashboard.spinner-button')
    </div>
  </x-create-box-component>

</div>
