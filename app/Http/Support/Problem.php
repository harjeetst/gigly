<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Domain\Shared\Exceptions\DomainRuleException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Context;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** RFC 7807 problem documents for the API. */
class Problem
{
    /** @param  array<string, mixed>  $extra */
    public static function response(int $status, string $detail, array $extra = []): JsonResponse
    {
        return new JsonResponse([
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$status] ?? 'Error',
            'status' => $status,
            'detail' => $detail,
            'request_id' => Context::get('request_id'),
        ] + $extra, $status, ['Content-Type' => 'application/problem+json']);
    }

    public static function from(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => self::response(422, 'The request failed validation.', ['errors' => $e->errors()]),
            $e instanceof AuthenticationException => self::response(401, 'A valid access token is required.'),
            $e instanceof AuthorizationException => self::response(403, 'You may not perform this action.'),
            $e instanceof ModelNotFoundException => self::response(404, 'The resource was not found.'),
            $e instanceof DomainRuleException => self::response($e->status, $e->getMessage()),
            $e instanceof HttpExceptionInterface => self::response(
                $e->getStatusCode(),
                $e->getPrevious() instanceof ModelNotFoundException ? 'The resource was not found.' : ($e->getMessage() ?: 'Request failed.'),
            )->withHeaders($e->getHeaders()),
            // Internal details never leave the server.
            default => self::response(500, 'Something went wrong.'),
        };
    }
}
