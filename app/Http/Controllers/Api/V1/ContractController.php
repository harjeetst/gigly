<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Contracts\Actions\ReleaseMilestone;
use App\Domain\Contracts\Actions\SubmitWork;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Contracts\Models\Milestone;
use App\Domain\Contracts\Sagas\MilestoneFundingSaga;
use App\Http\Resources\Api\ContractResource;
use App\Http\Resources\Api\MilestoneResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContractController extends ApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['filter.status' => ['nullable', 'string']]);

        return ContractResource::collection(
            Contract::query()->forUser($this->user($request)->id)->with('milestones')
                ->when($request->input('filter.status'), fn ($q, $status) => $q->where('status', (string) $status))
                ->orderByDesc('id')->cursorPaginate($this->perPage($request))->withQueryString()
        );
    }

    public function show(int $contract): ContractResource
    {
        $model = Contract::query()->with('milestones')->findOrFail($contract);
        $this->authorize('view', $model);

        return new ContractResource($model);
    }

    /** Funds from the wallet, or returns `checkout_url` when a payment is needed first. */
    public function fund(int $milestone, MilestoneFundingSaga $saga): MilestoneResource|JsonResponse
    {
        $model = $this->milestone($milestone, 'pay');
        $checkout = $saga->start($model);

        return $checkout === null
            ? new MilestoneResource($model->refresh())
            : new JsonResponse(['meta' => ['checkout_url' => $checkout]], 202);
    }

    public function submit(Request $request, int $milestone, SubmitWork $submit): MilestoneResource
    {
        $model = $this->milestone($milestone, 'deliver');
        $data = $request->validate(['note' => ['required', 'string', 'max:5000']]);
        $submit->handle($model, $this->user($request), $data['note']);

        return new MilestoneResource($model->refresh());
    }

    public function approve(int $milestone, ReleaseMilestone $release): MilestoneResource
    {
        $model = $this->milestone($milestone, 'pay');
        $release->handle($model);

        return new MilestoneResource($model->refresh());
    }

    private function milestone(int $id, string $ability): Milestone
    {
        $milestone = Milestone::query()->with('contract')->findOrFail($id);
        $this->authorize($ability, $milestone->contract);

        return $milestone;
    }
}
