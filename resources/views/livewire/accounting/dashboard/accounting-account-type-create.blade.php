<div class="p-2 border bg-white">

  <h1 class="h5 py-3">
    {{ __('Create new account type') }}
  </h1>

  <div class="form-group">
    <label>{{ __('Name') }}</label>
    <input type="text" class="form-control" wire:model="name">
    @error('name') <span class="text-danger">{{ $message }}</span> @enderror
  </div>

  <div class="form-group">
    <label>{{ __('Parent account type') }}</label>
    <select class="custom-select" wire:model="parent_ab_account_type_id">
      <option>---</option>
      @foreach ($abAccountTypes as $abAccountType)
        <option value="{{ $abAccountType->ab_account_type_id }}">
          {{ \App\Support\UiLabels::display($abAccountType->name) }}
        </option>
      @endforeach
    </select>
    @error('parent_ab_account_type_id') <span class="text-danger">{{ $message }}</span> @enderror
  </div>

  <div class="py-3">
    <button type="submit" class="btn btn-success" wire:click="store">
      {{ __('Submit') }}
    </button>
    <button type="submit" class="btn btn-danger" wire:click="$dispatch('exitAccountTypeCreateMode')">
      {{ __('Cancel') }}
    </button>
  </div>

</div>
