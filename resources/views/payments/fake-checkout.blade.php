<x-layouts.auth :title="__('Test checkout')">
    <p class="hint mb-4">{{ __('This is the local fake payment gateway. No real money moves.') }}</p>
    <p class="mb-6 text-center text-3xl font-semibold">{{ $payment->money() }}</p>
    <form method="POST" action="{{ route('fake-checkout.complete', $payment) }}" class="grid gap-3">
        @csrf
        <button class="btn-primary" name="outcome" value="success">{{ __('Pay now') }}</button>
        <button class="btn-secondary" name="outcome" value="failure">{{ __('Simulate a declined card') }}</button>
    </form>
</x-layouts.auth>
