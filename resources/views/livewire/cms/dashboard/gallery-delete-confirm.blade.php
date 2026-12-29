<div>

  <div class="modal enter" tabindex="-1" role="dialog" data-backdrop="static" id="galleryDeleteConfirmModal">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="fas fa-exclamation-triangle text-danger mr-2"></i>
            {{ __('Confirm Delete') }}
          </h5>
        </div>
  
        <div class="modal-body p-0">
          <div class="p-3">
            <p>
              {{ __('Do you really want to delete ?') }}
            </p>
            <div class="row text-muted">
              <div class="col">
                <strong>
                  {{ __('Gallery ID') }}
                </strong>
                <br />
                {{ $deletingGallery->gallery_id }}
              </div>
              <div class="col">
                <strong>
                  {{ __('Name') }}
                </strong>
                <br />
                {{ $deletingGallery->name }}
              </div>
            </div>
          </div>

          <div class="mx-2 mb-3">
            <button wire:click="$dispatch('deleteGallery', {{ $deletingGallery }})" class="btn btn-sm btn-danger mr-3" data-dismiss="modal">{{ __('Delete') }}</button>
            <button wire:click="$dispatch('exitDelete')" class="btn btn-sm btn-secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script>
      /* Show the modal on load */
      $(document).ready(function () {
         $('#galleryDeleteConfirmModal').modal('show');
      });
  </script>

</div>
