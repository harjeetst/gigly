<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Models\User;
use App\Domain\Reviews\Models\Review;
use Illuminate\View\View;

class FreelancerController extends Controller
{
    public function show(User $user): View
    {
        $user->load('freelancerProfile', 'skills', 'portfolioItems', 'workExperiences', 'roles');
        abort_unless($user->freelancerProfile !== null && ! $user->isSuspended(), 404);

        $reviews = Review::query()->published()->with('reviewer')->where('reviewee_id', $user->id)->latest('published_at')->limit(10)->get();

        return view('freelancers.show', ['user' => $user, 'profile' => $user->freelancerProfile, 'reviews' => $reviews]);
    }
}
