<div>

  <div class="mt-2 mb-2">
    <h2 class="h4 o-heading py-3">
      {{ __('User profile') }}
    </h2>
  </div>

  {{-- Basic info --}}
  <div class="py-5 mb-4 text-center o-linear-gradient o-border-radius">
    <div class="h2 o-heading o-linear-gradient-text-color">
      {{ Auth::user()->name }}
    </div>
    <div class="h5">
      {{ Auth::user()->email }}
    </div>
  </div>

  {{--
  |
  | Username
  |
  --}}
  <div class="bg-white p-3 mb-4 o-border-radius">
    <div class="h5 o-heading text-muted mb-2">
      {{ __('Username') }}
    </div>
    <div class="">
      {{ $user->name }}
    </div>
  </div>

  {{--
  |
  | Email
  |
  --}}
  <div class="bg-white p-3 mb-4 o-border-radius">
    <div class="h5 o-heading text-muted mb-2">
      {{ __('Email Address') }}
    </div>
    <div class="">
      {{ $user->email }}
    </div>
  </div>

  {{--
  |
  | Role
  |
  --}}
  <div class="bg-white p-3 mb-4 o-border-radius">
    <div class="h5 o-heading text-muted mb-2">
      {{ __('User Role') }}
    </div>
    <div class="">
      @if ($user->role == 'standard')
        <span class="badge badge-pill badge-success h4 o-heading text-white">
          {{ __('Standard') }}
        </span>
      @elseif ($user->role == 'admin')
        <span class="badge badge-pill badge-danger h4 o-heading text-white">
          {{ __('Admin') }}
        </span>
      @else
        {{ \App\Support\UiLabels::display($user->role) }}
      @endif
    </div>
  </div>

</div>
