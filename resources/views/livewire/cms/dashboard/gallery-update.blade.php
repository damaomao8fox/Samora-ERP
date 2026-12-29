<div class="p-2">

  <div class="d-flex my-3">
    <small>
      <span class="text-secondary mr-1">
        {{ __('Gallery ID:') }}
      </span>
      {{ $gallery->gallery_id }}
      &nbsp;&nbsp;&nbsp;&nbsp;
      <span class="text-secondary mr-1">
        {{ __('Published:') }}
      </span>
      {{ $gallery->created_at->toDateString() }}
      &nbsp;&nbsp;&nbsp;&nbsp;
      <span class="text-secondary mr-1">
        {{ __('Last Updated:') }}
      </span>
      {{ $gallery->updated_at->toDateString() }}
    </small>
    @include ('partials.dashboard.spinner-button')
  </div>

  <div class="mb-3">
    <div class="form-group">
      <label>{{ __('Gallery Name') }}</label>
      <input type="text" class="form-control" wire:model="name" placeholder="{{ __('Name') }}">
      @error('name') <span class="text-danger">{{ $message }}</span>@enderror
    </div>

    <h4 class="h5">
      {{ __('Images') }}
    </h4>
    <hr />

    <div class="row">
      @foreach ($gallery->galleryImages as $galleryImage)
        <div class="col-md-3 mb-3">
          <div>
            <img src="{{ asset('storage/' . $galleryImage->image_path) }}" style="max-height:100px; max-width:100ps;">
          </div>
          <div>
            <button class="btn" wire:click="deleteImageFromGallery({{ $galleryImage }})">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </div>
      @endforeach
    </div>
    <hr />

    <strong>
      {{ __('Add Images') }}
    </strong>
    <div class="form-group">
        <input type="file" class="form-control" wire:model.live="new_images" multiple>
        @error('new_images') <span class="text-danger">{{ $message }}</span> @enderror
    </div>
    <br />

    <div class="p-2">
      <button type="submit" class="btn btn-primary" wire:click="update">{{ __('Update') }}</button>
      <button type="submit" class="btn btn-danger" wire:click="$dispatch('exitUpdate')">{{ __('Cancel') }}</button>
    </div>
  </div>

</div>
