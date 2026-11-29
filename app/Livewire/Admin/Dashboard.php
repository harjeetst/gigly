<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Contracts\Models\Contract;
use App\Domain\Disputes\Enums\DisputeStatus;
use App\Domain\Disputes\Models\Dispute;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Payments\Models\DeadLetter;
use App\Domain\Wallet\Enums\PayoutStatus;
use App\Domain\Wallet\Models\PayoutRequest;
use App\Domain\Wallet\Services\Reconciler;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class Dashboard extends AdminPage
{
    /** @var list<string>|null */
    public ?array $reconciliation = null;

    public function reconcile(Reconciler $reconciler): void
    {
        $this->reconciliation = $reconciler->check();
    }

    public function render(): View
    {
        $currency = (string) config('gigly.default_currency');
        $since = now()->startOfMonth()->subMonths(5);

        $monthly = DB::table('ledger_entries as e')
            ->join('ledger_accounts as a', 'a.id', '=', 'e.ledger_account_id')
            ->where('a.type', 'platform_fees')->where('e.currency', $currency)->where('e.created_at', '>=', $since)
            ->selectRaw("DATE_FORMAT(e.created_at, '%Y-%m') AS month, SUM(e.amount) AS total")
            ->groupByRaw("DATE_FORMAT(e.created_at, '%Y-%m')")->pluck('total', 'month');

        $flow = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $since->addMonths($i)->format('Y-m');
            $flow[] = ['month' => $month, 'in' => (int) ($monthly[$month] ?? 0), 'out' => 0];
        }

        return view('livewire.admin.dashboard', [
            'currency' => $currency,
            'revenue' => (int) DB::table('ledger_accounts')->where('type', 'platform_fees')->where('currency', $currency)->value('balance'),
            'escrow' => (int) DB::table('ledger_accounts')->where('type', 'escrow')->where('currency', $currency)->sum('balance'),
            'flow' => $flow,
            'counts' => [
                __('Users') => User::query()->count(),
                __('Open jobs') => JobPost::query()->open()->count(),
                __('Contracts') => Contract::query()->count(),
                __('Open disputes') => Dispute::query()->where('status', '!=', DisputeStatus::Resolved)->count(),
                __('Payouts to review') => PayoutRequest::query()->where('status', PayoutStatus::Requested)->count(),
                __('Webhook dead letters') => DeadLetter::query()->whereNull('resolved_at')->count(),
            ],
        ])->title(__('Admin'));
    }
}
