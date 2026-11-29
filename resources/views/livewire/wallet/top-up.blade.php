<form class="card space-y-3" wire:submit="pay">
    <h2>{{ __('Add funds') }}</h2>
    <x-ui.field name="amount" :label="__('Amount (:currency)', ['currency' => $currency])" inputmode="decimal" wire:model="amount" />
    <button class="btn-primary w-full" wire:loading.attr="disabled">{{ __('Continue to payment') }}</button>
    @foreach ($payments as $payment)
        <div class="flex items-center justify-between text-sm">
            <span>{{ $payment->money() }} · <x-ui.time :at="$payment->created_at" format="M j" /></span>
            @if ($payment->refundableMinor() > 0)
                <button type="button" class="link" wire:click="refund({{ $payment->id }})" wire:confirm="{{ __('Refund this top-up to your card?') }}">{{ __('Refund') }}</button>
            @else
                <span class="badge-gray">{{ __('Refunded') }}</span>
            @endif
        </div>
    @endforeach
</form>
