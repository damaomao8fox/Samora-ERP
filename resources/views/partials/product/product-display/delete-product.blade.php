<div class="mb-4 bg-white o-border-radius">
  <div class="d-flex justify-content-between p-3">
    <div>
      <h2 class="h6 o-heading">
        {{ __('Delete this product') }}
      </h2>
    </div>

    <div>
      @if ($modes['delete'])
        @if ($modes['cannotDelete'])
          <span class="text-danger mr-3">
            <i class="fas fa-exclamation-circle"></i>
            {{ __('This product cannot be deleted') }}
          </span>
        @else
          <button class="btn btn-danger" wire:click="deleteProductConfirm">
            {{ __('Confirm delete') }}
          </button>
        @endif
        <button class="btn btn-light" wire:click="exitMode('delete')">
          {{ __('Cancel') }}
        </button>
      @else
        <button class="btn btn-danger"
            style="min-width: 200px;"
            wire:click="deleteProduct">
          {{ __('Delete') }}
        </button>
      @endif
    </div>
  </div>
</div>
