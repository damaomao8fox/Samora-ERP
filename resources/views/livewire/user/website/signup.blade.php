<div class="p-3 border bg-white">

  <h2 class="h5 font-weight-bold">
    {{ __('Signup') }}
  </h2>

  <div class="text-secondary mb-4">
    {{ __('Easy signup') }}
  </div>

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
    <label>{{ __('Password') }}</label>
    <input type="password" class="form-control" wire:model="password">
    @error('password') <span class="text-danger">{{ $message }}</span> @enderror
  </div>

  <div class="form-group">
    <label>{{ __('Confirm Password') }}</label>
    <input type="password" class="form-control" wire:model="password_confirm">
    @error('password') <span class="text-danger">{{ $message }}</span> @enderror
  </div>

  <div class="py-3">
    @include ('partials.button-general', ['btnText' => __('Signup'), 'clickMethod' => 'store',])
  </div>

  <div class="py-3 text-secondary">
    <small>
      {{ __('By continuing, you aggree to our') }} <a href="">{{ __('Terms of Use') }}</a> {{ __('and') }} <a href="">{{ __('Privacy policy') }}</a>.
    </small>
  </div>

</div>
