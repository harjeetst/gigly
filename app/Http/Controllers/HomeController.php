<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // Stale-while-revalidate: one request refreshes while the rest are served the cached copy.
        // Only scalars and arrays are cached; Laravel 13 refuses to unserialize objects by default.
        $data = Cache::tags(['landing'])->flexible('landing', [60, 600], fn () => [
            'openJobs' => JobPost::query()->open()->count(),
            'freelancers' => User::role('freelancer')->count(),
            'paidOut' => (int) DB::table('milestones')->where('status', 'released')->where('currency', 'USD')->sum('amount_minor'),
            'latest' => JobPost::query()->open()->latest('published_at')->limit(6)->get()
                ->map(fn (JobPost $j) => ['slug' => $j->slug, 'title' => $j->title, 'budget' => $j->budgetLabel()])->all(),
        ]);

        return view('welcome', ['stats' => $data, 'paidOut' => Money::of($data['paidOut'], 'USD')]);
    }
}
