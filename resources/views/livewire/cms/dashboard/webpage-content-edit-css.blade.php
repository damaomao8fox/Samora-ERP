<div class="p-3 mb-4 border">

  {{-- Margin --}}
  <div class="cssOptions" id="editMargin">
    {{-- Margin top --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Margin top:') }}
      </div>
      <div>
        <input type="text" wire:model.live="margin_top">
      </div>
    </div>

    {{-- Margin bottom --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Margin bottom:') }}
      </div>
      <div>
        <input type="text" wire:model.live="margin_bottom">
      </div>
    </div>

    {{-- Margin left --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Margin left:') }}
      </div>
      <div>
        <input type="text" wire:model.live="margin_left">
      </div>
    </div>

    {{-- Margin right --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Margin right:') }}
      </div>
      <div>
        <input type="text" wire:model.live="margin_right">
      </div>
    </div>

    <hr />
  </div>

  {{-- Padding --}}
  <div class="cssOptions" id="editPadding">
    {{-- Padding top --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Padding top:') }}
      </div>
      <div>
        <input type="text" wire:model.live="padding_top">
      </div>
    </div>

    {{-- Padding bottom --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Padding bottom:') }}
      </div>
      <div>
        <input type="text" wire:model.live="padding_bottom">
      </div>
    </div>

    {{-- Padding left --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Padding left:') }}
      </div>
      <div>
        <input type="text" wire:model.live="padding_left">
      </div>
    </div>

    {{-- Padding right --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Padding right:') }}
      </div>
      <div>
        <input type="text" wire:model.live="padding_right">
      </div>
    </div>

    <hr />
  </div>

  {{-- Color --}}
  <div class="cssOptions" id="editColor">
    {{-- Background color --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Background color:') }}
      </div>
      <div>
        <input type="text" wire:model.live="bg_color">
      </div>
    </div>

    {{-- Text color --}}
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Text color:') }}
      </div>
      <div>
        <input type="text" wire:model.live="text_color">
      </div>
    </div>
    <hr />
  </div>

  {{-- Border --}}

  {{-- Animation --}}
  <div class="cssOptions" id="editAnimation">
    <div class="d-flex mb-3">
      <div class="font-weight-bold" style="min-width: 200px;">
        {{ __('Animation:') }}
      </div>
      <div>
        <select wire:model="animation">
          <option value="fade-in 2s">{{ __('Fade in') }}</option>
          <option value="fade-in 2s infinite">{{ __('Fade in continuous') }}</option>
          <option value="fade-out 2s">{{ __('Fade out') }}</option>
          <option value="fade-out 2s infinite">{{ __('Fade out continuous') }}</option>
        </select>
      </div>
    </div>
  </div>

  <div>
    @include ('partials.button-store')
    @include ('partials.button-cancel', ['clickEmitEventName' => 'webpageContentEditCssCancel',])
    @include ('partials.dashboard.spinner-button')
  </div>

</div>
