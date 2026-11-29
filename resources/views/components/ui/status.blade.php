@props(['status'])
@php
    $value = $status instanceof BackedEnum ? $status->value : (string) $status;
    $tone = match ($value) {
        'active', 'published', 'verified', 'succeeded', 'released', 'completed', 'accepted', 'paid', 'delivered', 'resolved' => 'badge-green',
        'pending', 'pending_funding', 'in_review', 'submitted', 'shortlisted', 'paused', 'revision_requested', 'requested', 'under_review', 'processing' => 'badge-amber',
        'rejected', 'cancelled', 'failed', 'disputed', 'withdrawn' => 'badge-red',
        'funded', 'filled', 'open' => 'badge-blue',
        default => 'badge-gray',
    };
@endphp
<span {{ $attributes->class($tone) }}>{{ __(Str::headline($value)) }}</span>
