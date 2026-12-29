<div class="card">

  <div class="card-body">
    <h3 class="h5">{{ __('Upload members from file') }}</h3>
    <div wire:loading class="text-primary">
      <div class="spinner-border text-primary" role="status">
      </div>
       {{ __('Processing ...') }}
    </div>

    @if ($startMode)
      <button type="submit" class="btn btn-primary" wire:click="preview">{{ __('Upload') }}</button>
    @elseif ($previewMode)
      <button type="submit" class="btn btn-primary" wire:click="importFromFile">{{ __('Import') }}</button>
    @endif
    <button type="submit" class="btn btn-danger" wire:click="$dispatch('exitAddNewStudentsFromFileMode')">{{ __('Cancel') }}</button>

    <div class="form-group">
      <label for="">{{ __('File') }}</label>
      <input type="file" class="form-control" wire:model.live="members_file">
      @error('members_file') <span class="text-danger">{{ $message }}</span> @enderror
    </div>
  
    @if ($previewMode)
      Total Lines {{ $totLines }}
      <br />
      <table class="table table-sm table-hover table-striped">
        <thead>
          <tr class="bg-light table-info">
            <th>#</th>
            <th>{{ __('Member') }}</th>
            <th>{{ __('Post') }}</th>
            <th>{{ __('Phone') }}</th>
            <th>{{ __('Email') }}</th>
            <th>{{ __('Address') }}</th>
          </tr>
        <thead>
        <tbody>
          @foreach ($lines as $line)
            <tr>
              <td>
                {{ $loop->iteration }}
              </td>
              @foreach ($line as $value)
                <td>{{ $value }}</td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

</div>
