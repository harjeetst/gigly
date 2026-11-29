<?php

declare(strict_types=1);

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

class Audit
{
    /** @param  array<string, mixed>  $properties */
    public static function log(string $action, ?Model $subject = null, array $properties = [], ?int $userId = null): void
    {
        $request = request();
        $id = auth()->id();

        AuditLog::create([
            'user_id' => $userId ?? ($id === null ? null : (int) $id),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'properties' => $properties,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'request_id' => Context::get('request_id'),
        ]);
    }
}
