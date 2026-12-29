<div class="card">

  <div class="card-body">
    <h3 class="h5 text-secondary">{{ __('Add item to menu') }}</h3>
  
    <div class="form-group">
      <label>{{ __('Name') }}</label>
      <input type="text"
          class="form-control"
          wire:model="name">
      @error('name') <span class="text-danger">{{ $message }}</span> @enderror
    </div>

    <div class="form-group">
      <label>{{ __('Type') }}</label>
      <select class="custom-select" wire:model="o_type">
        <option>---</option>
          <option value="item">{{ __('Link') }}</option>
          <option value="dropdown">{{ __('Dropdown') }}</option>
      </select>
      @error('o_type') <span class="text-danger">{{ $message }}</span>@enderror
    </div>

    <div class="form-group">
      <label>{{ __('Webpage') }}</label>
      <select class="custom-select" wire:model="webpage_id">
        <option>---</option>
        @foreach($webpages as $webpage)
          <option value="{{ $webpage->webpage_id }}">{{ \App\Support\UiLabels::display($webpage->name) }}</option>
        @endforeach
      </select>
      @error('webpage_id') <span class="text-danger">{{ $message }}</span>@enderror
    </div>

    <div class="mt-4">
      @include ('partials.button-store')
      @include ('partials.button-cancel', ['clickEmitEventName' => 'exitCreateCmsNavMenuItemMode',])
    </div>
  </div>

</div>
