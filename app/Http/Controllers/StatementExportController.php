<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Queries\Statement;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatementExportController extends Controller
{
    public function __invoke(Request $request, Statement $statement): StreamedResponse
    {
        $filters = $request->only(['type', 'account', 'currency', 'from', 'to']);
        $query = $statement->query((int) $request->user()?->id, array_filter($filters, 'is_string'));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            abort_if($out === false, 500);

            fputcsv($out, ['date_utc', 'transaction', 'type', 'account', 'amount', 'balance_after', 'currency'], escape: '');

            foreach ($query->lazyByIdDesc(500) as $entry) {
                fputcsv($out, [
                    $entry->created_at->toIso8601String(),
                    $entry->transaction->uuid,
                    $entry->transaction->type->value,
                    $entry->account->type->value,
                    $entry->money()->toDecimal(),
                    Money::of($entry->balance_after, $entry->currency)->toDecimal(),
                    $entry->currency,
                ], escape: '');
            }

            fclose($out);
        }, 'gigly-statement-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
