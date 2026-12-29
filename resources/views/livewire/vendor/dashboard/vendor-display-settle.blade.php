<div>

  <x-create-box-component title="{{ __('Create settlement payment') }}">
    <div class="my-3 font-weight-bold">
      <div class="text-secondary">
        {{ __('Payment date') }}
      </div>
      <span class="badge badge-pill badge-secondary">
        {{ date('Y-m-d') }}
      </span>
    </div>
  
    <div class="form-group">
      <label>{{ __('Deposited by') }}</label>
      <input type="text" class="form-control" wire:model="deposited_by">
      @error('deposited_by') <span class="text-danger">{{ $message }}</span> @enderror
    </div>
  
    <div class="form-group">
      <label>
        {{ __('Amount') }}
        (
        {{ config('app.transaction_currency_symbol') }}
        )
      </label>
      <input type="text" class="form-control" wire:model="pay_amount">
      @error('pay_amount') <span class="text-danger">{{ $message }}</span> @enderror
    </div>
  
    <div class="form-group">
      <label>{{ __('Payment type') }}</label>
      <select class="w-100 h-100 custom-control"
          wire:model="purchase_payment_type_id">
        <option>---</option>
        @foreach ($purchasePaymentTypes as $purchasePaymentType)
          <option value="{{ $purchasePaymentType->purchase_payment_type_id }}">
            {{ \App\Support\UiLabels::display($purchasePaymentType->name) }}
          </option>
        @endforeach
      </select>
      @error('purchase_payment_type_id') <span class="text-danger">{{ $message }}</span> @enderror
    </div>
  
    <div>
      @include ('partials.button-store')
      @include ('partials.button-cancel', ['clickEmitEventName' => 'exitSettlement',])
      @include ('partials.dashboard.spinner-button')
    </div>
  </x-create-box-component>

</div>
