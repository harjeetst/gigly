<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\Problem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires an Idempotency-Key on POSTs and replays the first response for repeats.
 */
class Idempotent
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $key = (string) $request->header('Idempotency-Key');

        if (preg_match('/^[A-Za-z0-9_\-:.]{8,100}$/', $key) !== 1) {
            return Problem::response(400, 'POST requests need an Idempotency-Key header of 8 to 100 characters.');
        }

        $identity = ['user_id' => $request->user()?->id, 'key' => $key];
        $files = array_map(fn ($f) => is_array($f) ? null : $f->hashName(), $request->allFiles());
        $hash = hash('sha256', $request->path()."\n".$request->getContent()."\n".json_encode($files));

        if (DB::table('idempotency_keys')->insertOrIgnore($identity + ['request_hash' => $hash]) === 0) {
            $stored = DB::table('idempotency_keys')->where($identity)->first();

            return match (true) {
                $stored === null, $stored->status === null => Problem::response(409, 'A request with this key is still being processed.'),
                ! hash_equals($stored->request_hash, $hash) => Problem::response(422, 'This Idempotency-Key was used for a different request.'),
                default => response($stored->response, $stored->status, ['Content-Type' => 'application/vnd.api+json', 'Idempotent-Replayed' => 'true']),
            };
        }

        $response = $next($request);

        // Failures that may succeed on retry release the key.
        if ($response->getStatusCode() >= 500 || $response->getStatusCode() === 429) {
            DB::table('idempotency_keys')->where($identity)->delete();
        } else {
            DB::table('idempotency_keys')->where($identity)->update(['status' => $response->getStatusCode(), 'response' => $response->getContent()]);
        }

        return $response;
    }
}
