<div>

  <x-component-header>
    {{ __('Help') }}
  </x-component-header>

  {{-- Temporary message --}}
  <div class="mb-3 p-2 bg-white border">
    <h1 class="h5 pt-2 font-weight-bold">
      <i class="fas fa-exclamation-circle mr-1 text-danger"></i>
      {{ __('Help documentation is coming soon') }}
    </h1>
    <div class="text-muted">
      {{ __('We are creating help documentation for our users. We will soon update the help pages. Please check back in future.') }}
    </div>
  </div>

  {{-- Block --}}
  <div>
    <div>
      <div class="bg-light p-3 mb-0">
        <h2 class="h5 font-weight-bold mb-3-rm mb-0">
          {{ __('CMS') }}
        </h2>
      </div>
      <div class="mb-4">
        <div class="row-rm" style="margin: auto;">
          <div class="col-md-4-rm p-0 bg-warning">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                <span class="o-text-bigger-rm">
                </span>
                {{ __('Create webpages') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create posts') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card o-pulled-up">
              <div class="card-body p-2 bg-white-rm o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create post category') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card o-pulled-up">
              <div class="card-body p-2 bg-white-rm o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Edit navigation menu') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card o-pulled-up">
              <div class="card-body p-2 bg-white-rm o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create gallery') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card o-pulled-up">
              <div class="card-body p-2 bg-white-rm o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Theme settings') }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Block --}}
  <div>
    <div>
      <div class="bg-light p-3 mb-0">
        <h2 class="h5 font-weight-bold mb-3-rm mb-0">
          {{ __('Product') }}
        </h2>
      </div>
      <div class="mb-4">
        <div class="row-rm" style="margin: auto;">
          <div class="col-md-4-rm p-0 bg-warning">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create product category') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create product') }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Block --}}
  <div>
    <div>
      <div class="bg-light p-3 mb-0">
        <h2 class="h5 font-weight-bold mb-3-rm mb-0">
          {{ __('Shop') }}
        </h2>
      </div>
      <div class="mb-4">
        <div class="row-rm" style="margin: auto;">
          <div class="col-md-4-rm p-0 bg-warning">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create sale') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create purchase') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create expense') }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Block --}}
  <div>
    <div>
      <div class="bg-light p-3 mb-0">
        <h2 class="h5 font-weight-bold mb-3-rm mb-0">
          {{ __('Team') }}
        </h2>
      </div>
      <div class="mb-4">
        <div class="row-rm" style="margin: auto;">
          <div class="col-md-4-rm p-0 bg-warning">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Create team') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Add team member') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Team member appointment settings') }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Block --}}
  <div>
    <div>
      <div class="bg-light p-3 mb-0">
        <h2 class="h5 font-weight-bold mb-3-rm mb-0">
          {{ __('Appointment') }}
        </h2>
      </div>
      <div class="mb-4">
        <div class="row-rm" style="margin: auto;">
          <div class="col-md-4-rm p-0 bg-warning">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('List appointments') }}
              </div>
            </div>
          </div>
          <div class="col-md-4-rm p-0">
            <div class="card">
              <div class="card-body p-2 bg-white o-text-bigger-rm">
                <i class="fas fa-arrow-alt-circle-right mr-2"></i>
                {{ __('Change appointment status') }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Block --}}
  <div>
    <div class="bg-light p-2 mb-0">
      <h2 class="h5 font-weight-bold mb-3-rm mb-0">
        {{ __('Other resources') }}
      </h2>
    </div>
    <div>
      <div class="m-0">
        <div class="card">
          <div class="card-body p-2 bg-white">
            <i class="fab fa-github mr-2"></i>
            Github
          </div>
        </div>
      </div>
      <div class="m-0">
        <div class="card">
          <div class="card-body p-2 bg-white">
            <i class="fas fa-user mr-2"></i>
            {{ __('Contact support') }}
          </div>
        </div>
      </div>
    </div>
  </div>

</div>
