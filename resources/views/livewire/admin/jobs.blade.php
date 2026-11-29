<div class="space-y-4">
    <x-layouts.admin-nav />
    <h1>{{ __('Job moderation') }}</h1>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Job') }}</th><th>{{ __('Client') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($jobs as $job)
                    <tr wire:key="j{{ $job->id }}">
                        <td><a class="link" href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></td><td>{{ $job->client?->name }}</td><td><x-ui.status :status="$job->status" /></td>
                        <td class="text-right">@if ($job->status->isEditable())<button class="btn-ghost btn-sm" wire:click="takeDown({{ $job->id }})" wire:confirm="{{ __('Take this job down?') }}">{{ __('Take down') }}</button>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $jobs->links() }}
</div>
