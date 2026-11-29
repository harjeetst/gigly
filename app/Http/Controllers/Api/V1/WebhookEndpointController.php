<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Notifications\Support\Catalog;
use App\Domain\Webhooks\Models\WebhookEndpoint;
use App\Domain\Webhooks\Services\UrlGuard;
use App\Http\Resources\Api\WebhookDeliveryResource;
use App\Http\Resources\Api\WebhookEndpointResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Pennant\Feature;

class WebhookEndpointController extends ApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return WebhookEndpointResource::collection($this->mine($request)->orderByDesc('id')->cursorPaginate($this->perPage($request)));
    }

    public function store(Request $request, UrlGuard $guard): JsonResponse
    {
        abort_unless(Feature::for(null)->active('client-webhooks'), 404);
        $events = array_map(fn (string $class) => $class::name(), array_keys(Catalog::all()));
        $data = $request->validate([
            'url' => ['required', 'string', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => [Rule::in($events)],
        ]);

        if ($guard->inspect($data['url']) === null) {
            throw ValidationException::withMessages(['url' => 'Use a public https:// address.']);
        }

        abort_if($this->mine($request)->count() >= 10, 409, 'At most 10 endpoints are allowed.');

        $endpoint = WebhookEndpoint::create([
            'user_id' => $this->user($request)->id,
            'url' => $data['url'],
            'events' => array_values($data['events']),
            'secret' => 'whsec_'.Str::random(40),
        ]);

        return (new WebhookEndpointResource($endpoint))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, int $endpoint): Response
    {
        $this->mine($request)->findOrFail($endpoint)->delete();

        return response()->noContent();
    }

    public function deliveries(Request $request, int $endpoint): AnonymousResourceCollection
    {
        return WebhookDeliveryResource::collection(
            $this->mine($request)->findOrFail($endpoint)->deliveries()->orderByDesc('id')->cursorPaginate($this->perPage($request))
        );
    }

    /** @return Builder<WebhookEndpoint> */
    private function mine(Request $request): Builder
    {
        return WebhookEndpoint::query()->where('user_id', $this->user($request)->id);
    }
}
