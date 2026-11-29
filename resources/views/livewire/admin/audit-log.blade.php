<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Audit log') }}</h1>
    <x-ui.field name="action" type="search" :label="__('Action starts with')" wire:model.live.debounce.400ms="action" />
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('Action') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Details') }}</th><th>IP</th></tr></thead>
            <tbody>
                @foreach ($entries as $e)
                    <tr wire:key="a{{ $e->id }}"><td><x-ui.time :at="$e->created_at" /></td><td>{{ $e->user?->name ?? __('System') }}</td><td><code>{{ $e->action }}</code></td>
                        <td>{{ $e->auditable_type }} {{ $e->auditable_id }}</td><td class="max-w-xs break-words text-xs">{{ $e->properties ? json_encode($e->properties) : '' }}</td><td>{{ $e->ip }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $entries->links() }}
</div>
