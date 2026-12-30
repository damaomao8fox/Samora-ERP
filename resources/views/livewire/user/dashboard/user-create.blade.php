<div>

  <x-create-box-component title="{{ __('Create user') }}">
    <div class="form-group">
      <label>{{ __('Name') }}</label>
      <input type="text" class="form-control" wire:model="name">
      @error('name') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Email') }}</label>
      <input type="email" class="form-control" wire:model="email">
      @error('email') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Role') }}</label>
      <select class="form-control" wire:model="role">
        <option>---</option>
        <option value="admin">{{ __('Admin') }}</option>
        <option value="standard">{{ __('Standard') }}</option>
      </select>
      @error('role') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Password') }}</label>
      <input type="password" class="form-control" wire:model="password">
      @error('password') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Confirm Password') }}</label>
      <input type="password" class="form-control" wire:model="password_confirm">
      @error('password_confirm') <span class="text-danger">{{ $message }}</span> @enderror
    </div>
    
    <div class="py-3">
      @include ('partials.button-store')
      @include ('partials.button-cancel', ['clickEmitEventName' => 'exitCreateUserMode',])
    </div>
  </x-create-box-component>

</div>
