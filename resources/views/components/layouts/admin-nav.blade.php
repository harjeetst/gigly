<nav class="mb-6 flex flex-wrap gap-1" aria-label="{{ __('Admin') }}">
    @foreach (['dashboard' => __('Overview'), 'users' => __('Users'), 'kyc' => __('KYC'), 'jobs' => __('Jobs'), 'disputes' => __('Disputes'), 'payouts' => __('Payouts'), 'webhooks' => __('Dead letters'), 'settings' => __('Fees and flags'), 'audit' => __('Audit log')] as $key => $label)
        <a class="nav-link" href="{{ route('admin.'.$key) }}" @if (request()->routeIs('admin.'.$key)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
    <a class="nav-link" href="/horizon">Horizon ↗</a>
    <a class="nav-link" href="/pulse">Pulse ↗</a>
</nav>
