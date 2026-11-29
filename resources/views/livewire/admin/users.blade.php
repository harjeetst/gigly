<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Users') }}</h1>
    <x-ui.field name="search" type="search" :label="__('Search name or email')" wire:model.live.debounce.400ms="search" />
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('User') }}</th><th>{{ __('Roles') }}</th><th>KYC</th><th>{{ __('Joined') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr wire:key="u{{ $u->id }}">
                        <td>{{ $u->name }}<br><span class="hint">{{ $u->email }}</span></td>
                        <td>@foreach ($u->roles as $role)<span class="badge-gray">{{ $role->name }}</span> @endforeach</td>
                        <td><x-ui.status :status="$u->kyc_status" /></td>
                        <td><x-ui.time :at="$u->created_at" format="M j, Y" /></td>
                        <td class="text-right">
                            @unless ($u->roles->contains('name', 'admin'))
                                <button class="{{ $u->suspended_at ? 'btn-secondary' : 'btn-ghost' }} btn-sm" wire:click="suspend({{ $u->id }}, {{ $u->suspended_at ? 'false' : 'true' }})" wire:confirm="{{ __('Are you sure?') }}">{{ $u->suspended_at ? __('Reinstate') : __('Suspend') }}</button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
