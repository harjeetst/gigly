<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Messaging\Actions\StartConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __invoke(Request $request, JobPost $job, User $freelancer, StartConversation $start): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return redirect()->route('messages.index', ['c' => $start->handle($actor, $job, $freelancer)->id]);
    }
}
