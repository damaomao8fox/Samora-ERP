<div class="border p-3 mb-3 bg-white o-border-radius">

  <h2 class="h4 o-heading mb-4">
    {{ __('Any question?') }}
  </h2>

  @if (session()->has('message'))
    {{-- Flash message div --}}
    <div class="p-2">
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <div>
          <h2 class="h4 font-weight-bold">
            <i class="fas fa-check-circle mr-1"></i>
            {{ __('Thank you!') }}
          </h2>
          <p>
            {{ __('Thank you for submitting your enquiry. We will get back') }}
            {{ __('to you soon.') }}
          </p>
        </div>
        <button type="button" class="close text-white" data-dismiss="alert" aria-label="{{ __('Close') }}">
          <span class="text-success" aria-hidden="true">&times;</span>
        </button>
      </div>
    </div>
  @endif

  <div class="form-group">
    <input class="form-control" type="text" placeholder="{{ __('Name') }}" wire:model="writer_name">
    @error ('writer_name')
      <span class="text-danger" role="alert">
          <strong>{{ $message }}</strong>
      </span>
    @enderror
  </div>
  <div class="form-group">
    <input class="form-control" type="text" placeholder="{{ __('Email') }}" wire:model="writer_email">
    @error ('writer_email')
      <span class="text-danger" role="alert">
          <strong>{{ $message }}</strong>
      </span>
    @enderror
  </div>
  <div class="form-group">
    <input class="form-control" type="text" placeholder="{{ __('Phone') }}" wire:model="writer_phone">
    @error ('writer_phone')
      <span class="text-danger" role="alert">
          <strong>{{ $message }}</strong>
      </span>
    @enderror
  </div>
  <div class="form-group">
    <textarea class="form-control" rows="3" placeholder="{{ __('Question') }}" wire:model="enquiry_text"></textarea>
    @error ('enquiry_text')
      <span class="text-danger" role="alert">
          <strong>{{ $message }}</strong>
      </span>
    @enderror
  </div>
  <button class="btn btn-outline-primary btn-block badge-pill py-2" wire:click="store">
    {{ __('Submit') }}
  </button>

</div>
