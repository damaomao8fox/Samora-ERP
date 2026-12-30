{{-- A script-free page: no shared dashboard scripts or external services can read the code. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ __('admin_invites.title') }} | {{ config('app.name') }}</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-light">
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <a class="d-inline-block mb-3" href="{{ route('dashboard-users') }}">&larr; {{ __('admin_invites.back') }}</a>
        <div class="card">
          <div class="card-body">
            <h1 class="h4 mb-3">{{ __('admin_invites.title') }}</h1>
            @isset($code)
              <p class="alert alert-success" role="status">{{ __('admin_invites.created', ['email' => $email]) }}</p>
              <div class="form-group">
                <label for="invitation-code">{{ __('admin_invites.code_label') }}</label>
                <input id="invitation-code" class="form-control text-monospace" type="text"
                       value="{{ $code }}" readonly autocomplete="off" spellcheck="false"
                       aria-describedby="invite-delivery">
              </div>
              <p id="invite-delivery">{{ __('admin_invites.delivery') }}</p>
              <p>{{ __('admin_invites.registration') }}
                <a href="{{ route('register') }}">{{ route('register') }}</a>
              </p>
              @if (in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]', '::1'], true))
                <p class="small text-muted">{{ __('admin_invites.local_only') }}</p>
              @endif
              <a class="btn btn-outline-primary" href="{{ route('admin-invitations.index') }}">{{ __('admin_invites.another') }}</a>
            @else
              <p>{{ __('admin_invites.explanation') }}</p>
              <form method="post" action="{{ route('admin-invitations.store') }}">
                @csrf
                <div class="form-group">
                  <label for="invite-email">{{ __('admin_invites.recipient') }}</label>
                  <input id="invite-email" name="email" type="email" maxlength="255" required
                         class="form-control @error('email') is-invalid @enderror" autocomplete="off"
                         value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                  @error('email')
                    <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                  @enderror
                </div>
                <button type="submit" class="btn btn-primary">{{ __('admin_invites.issue') }}</button>
              </form>
            @endisset
          </div>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
