<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Payout approvals') }}</h1>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('User') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Destination') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($payouts as $p)
                    <tr wire:key="p{{ $p->id }}">
                        <td>{{ $p->user?->name }}</td><td class="tabular-nums">{{ $p->money() }}</td><td>{{ $p->destination }}</td><td><x-ui.status :status="$p->status" /></td>
                        <td class="text-right whitespace-nowrap">
                            @if ($p->status->value === 'requested')
                                <button class="btn-primary btn-sm" wire:click="approve({{ $p->id }})" wire:confirm="{{ __('Pay this out?') }}">{{ __('Approve') }}</button>
                                <button class="btn-ghost btn-sm" wire:click="reject({{ $p->id }})">{{ __('Reject') }}</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ __('No withdrawal requests.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payouts->links() }}
</div>
