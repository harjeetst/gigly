<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Models\Setting;
use App\Domain\Shared\Services\Audit;
use Illuminate\Contracts\View\View;
use Laravel\Pennant\Feature;

class Settings extends AdminPage
{
    public const FLAGS = ['milestone-proposals', 'client-webhooks'];

    public string $feePercent = '';

    public int $autoReleaseDays = 7;

    public function mount(): void
    {
        $bps = Setting::int('platform_fee_bps', (int) config('gigly.platform_fee_bps'));
        $this->feePercent = sprintf('%d.%02d', intdiv($bps, 100), $bps % 100);
        $this->autoReleaseDays = Setting::int('auto_release_days', (int) config('gigly.auto_release_days'));
    }

    public function save(): void
    {
        $this->validate([
            'feePercent' => ['required', 'regex:/^\d{1,2}(\.\d{1,2})?$/'],
            'autoReleaseDays' => ['required', 'integer', 'between:1,60'],
        ]);

        [$whole, $fraction] = explode('.', $this->feePercent.'.');
        $bps = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        abort_if($bps > 5000, 422);

        Setting::put('platform_fee_bps', $bps);
        Setting::put('auto_release_days', $this->autoReleaseDays);
        Audit::log('settings.updated', null, ['platform_fee_bps' => $bps, 'auto_release_days' => $this->autoReleaseDays]);
        $this->toast(__('Saved. New contracts use these values.'));
    }

    public function toggle(string $flag): void
    {
        abort_unless(in_array($flag, self::FLAGS, true), 404);
        $next = Setting::int("feature:{$flag}", 1) === 1 ? 0 : 1;

        Setting::put("feature:{$flag}", $next);
        Feature::purge($flag);
        Audit::log('feature.toggled', null, ['flag' => $flag, 'enabled' => (bool) $next]);
    }

    public function render(): View
    {
        $flags = [];
        foreach (self::FLAGS as $flag) {
            $flags[$flag] = Setting::int("feature:{$flag}", 1) === 1;
        }

        return view('livewire.admin.settings', ['flags' => $flags])->title(__('Fees and flags'));
    }
}
