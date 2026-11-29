<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Messaging\Actions\SendMessage;
use App\Domain\Messaging\Models\Conversation;
use App\Http\Resources\Api\MessageResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MessageController extends ApiController
{
    public function index(Request $request, int $conversation): AnonymousResourceCollection
    {
        $model = Conversation::query()->findOrFail($conversation);
        $this->authorize('view', $model);

        return MessageResource::collection($model->messages()->orderByDesc('id')->cursorPaginate($this->perPage($request))->withQueryString());
    }

    public function store(Request $request, int $conversation, SendMessage $send): JsonResponse
    {
        $model = Conversation::query()->findOrFail($conversation);
        $this->authorize('send', $model);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        return (new MessageResource($send->handle($model, $this->user($request), $data['body'])))->response()->setStatusCode(201);
    }
}
