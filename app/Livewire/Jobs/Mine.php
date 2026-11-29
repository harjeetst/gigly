<?php

declare(strict_types=1);

namespace App\Livewire\Jobs;

use App\Domain\Jobs\Models\JobInvitation;
use App\Domain\Jobs\Models\JobPost;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Mine extends Component
{
    use Toasts;

    public function render(): View
    {
        $user = $this->currentUser();

        return view('livewire.jobs.mine', [
            'posted' => JobPost::query()->where('client_id', $user->id)->latest('id')->limit(50)->get(),
            'saved' => JobPost::query()->whereIn('id', DB::table('saved_jobs')->where('user_id', $user->id)->select('job_post_id'))->latest('id')->limit(50)->get(),
            'invitations' => JobInvitation::query()->with('jobPost')->where('freelancer_id', $user->id)->latest('id')->limit(20)->get(),
        ])->title(__('My jobs'));
    }
}
