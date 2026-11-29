<form wire:submit="save" class="card mx-auto max-w-2xl space-y-4">
    <h1>{{ __('Open a dispute') }}</h1>
    <p class="hint">{{ $milestone->title }} · {{ $milestone->money() }} — {{ __('The money stays frozen until an admin decides.') }}</p>
    <x-ui.field name="reason" type="textarea" :label="__('What went wrong?')" wire:model="reason" />
    <x-ui.field name="evidence" type="file" multiple :label="__('Evidence')" wire:model="evidence" />
    <button class="btn-danger" wire:loading.attr="disabled">{{ __('Open dispute') }}</button>
</form>
