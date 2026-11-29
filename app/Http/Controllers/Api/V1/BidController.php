<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Bidding\Actions\AcceptBid;
use App\Domain\Bidding\Actions\DecideBid;
use App\Domain\Bidding\Actions\SubmitBid;
use App\Domain\Bidding\Data\BidData;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Jobs\Models\JobPost;
use App\Http\Resources\Api\BidResource;
use App\Http\Resources\Api\ContractResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BidController extends ApiController
{
    /** Your own bids. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['filter.status' => ['nullable', 'string']]);

        return BidResource::collection(
            Bid::query()->where('freelancer_id', $this->user($request)->id)
                ->when($request->input('filter.status'), fn ($q, $status) => $q->where('status', (string) $status))
                ->orderByDesc('id')->cursorPaginate($this->perPage($request), cursorName: 'cursor')->withQueryString()
        );
    }

    /** Bids on a job you posted. */
    public function forJob(Request $request, int $job): AnonymousResourceCollection
    {
        $model = JobPost::query()->findOrFail($job);
        $this->authorize('update', $model);

        return BidResource::collection(
            Bid::query()->where('job_post_id', $model->id)->orderByDesc('id')->cursorPaginate($this->perPage($request))->withQueryString()
        );
    }

    public function store(Request $request, int $job, SubmitBid $submit): JsonResponse
    {
        $user = $this->user($request);
        abort_unless($user->isFreelancer(), 403);
        $model = JobPost::query()->findOrFail($job);
        $this->authorize('view', $model);

        $bid = $submit->handle($user, $model, BidData::fromValidated($request->validate(BidData::rules()), $model->currency));

        return (new BidResource($bid))->response()->setStatusCode(201);
    }

    public function destroy(int $bid, DecideBid $decide): Response
    {
        $model = Bid::query()->findOrFail($bid);
        $this->authorize('update', $model);
        $decide->withdraw($model);

        return response()->noContent();
    }

    public function accept(int $bid, AcceptBid $accept): JsonResponse
    {
        $model = Bid::query()->with('jobPost')->findOrFail($bid);
        $this->authorize('decide', $model);
        $contract = $accept->handle($model);

        return (new ContractResource($contract->load('milestones')))->response()->setStatusCode(201);
    }
}
