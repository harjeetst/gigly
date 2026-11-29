<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\TwoFactor;
use App\Domain\Shared\Services\Audit;
use App\Http\Support\TokenAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TokenController extends ApiController
{
    /** Exchange credentials for a token limited to the requested abilities. */
    public function store(Request $request, TwoFactor $twoFactor): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => [Rule::in(TokenAbilities::ALL)],
            'code' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::query()->where('email', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || $user->isSuspended()
            || ($user->hasTwoFactorEnabled() && ! $twoFactor->challenge($user, (string) ($data['code'] ?? '')))) {
            Audit::log('api.token_refused', $user, ['email' => $data['email']]);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $token = $user->createToken($data['device_name'], array_values($data['abilities']), now()->addDays(90));
        Audit::log('api.token_created', $user, ['abilities' => $data['abilities']], $user->id);

        return new JsonResponse(['token' => $token->plainTextToken, 'expires_at' => $token->accessToken->expires_at?->toIso8601String()], 201);
    }

    public function destroy(Request $request): Response
    {
        // The route is behind auth:sanctum with bearer tokens only, so there is a token to delete.
        $this->user($request)->currentAccessToken()->delete();

        return response()->noContent();
    }
}
