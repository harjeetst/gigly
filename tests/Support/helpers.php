<?php

declare(strict_types=1);

use App\Domain\Bidding\Actions\AcceptBid;
use App\Domain\Bidding\Models\Bid;
use App\Domain\Contracts\Models\Contract;
use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Models\JobPost;
use App\Domain\Shared\ValueObjects\Money;
use App\Domain\Wallet\Contracts\ExternalTotals;
use App\Domain\Wallet\Data\AccountRef;
use App\Domain\Wallet\Enums\AccountType;
use App\Domain\Wallet\Services\Ledger;
use App\Domain\Wallet\Services\Movements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function usd(int $minor): Money
{
    return Money::of($minor, 'USD');
}

function fund(User $user, int $minor): void
{
    app(Movements::class)->topUp($user->id, usd($minor), 'test-topup:'.Str::uuid());
}

function balanceOf(User|int|null $user, AccountType $type, string $currency = 'USD'): int
{
    $ref = $type->isSystem() ? AccountRef::system($type) : AccountRef::user($user instanceof User ? $user->id : (int) $user, $type);

    return app(Ledger::class)->balance($ref, $currency);
}

/**
 * Runs the closure in $count forked processes, each with its own database connection,
 * and returns what each one reported: "ok" or the exception class.
 *
 * @return list<string>
 */
function inParallel(int $count, Closure $work): array
{
    DB::disconnect();
    $dir = sys_get_temp_dir().'/gigly-par-'.Str::random(8);
    mkdir($dir);
    $startAt = microtime(true) + 0.2;
    $pids = [];

    for ($i = 0; $i < $count; $i++) {
        $pid = pcntl_fork();

        if ($pid === -1) {
            throw new RuntimeException('Could not fork.');
        }

        if ($pid === 0) {
            DB::purge();
            // Line the workers up so they really do collide.
            usleep((int) max(0, ($startAt - microtime(true)) * 1_000_000));

            try {
                $work($i);
                $result = 'ok';
            } catch (Throwable $e) {
                $result = $e::class;
            }

            file_put_contents("{$dir}/{$i}", $result);
            // Skip PHPUnit's shutdown handlers in the child.
            posix_kill((int) getmypid(), SIGKILL);
        }

        $pids[] = $pid;
    }

    foreach ($pids as $pid) {
        pcntl_waitpid($pid, $status);
    }

    DB::purge();
    $results = [];

    for ($i = 0; $i < $count; $i++) {
        $results[] = is_file("{$dir}/{$i}") ? (string) file_get_contents("{$dir}/{$i}") : 'crashed';
        @unlink("{$dir}/{$i}");
    }

    rmdir($dir);

    return $results;
}

/** Gateway totals for ledger tests that create money without a payment record. */
function externalTotals(array $held): void
{
    app()->instance(ExternalTotals::class, new class($held) implements ExternalTotals
    {
        /** @param array<string, int> $held */
        public function __construct(private array $held) {}

        public function netHeld(): array
        {
            return $this->held;
        }
    });
}

/** A funded-ready marketplace scenario: published job, one bid, accepted. */
function contractFor(int $amount = 50_000, array $milestones = []): Contract
{
    $job = JobPost::factory()->published()->create();
    $bid = Bid::factory()->create([
        'job_post_id' => $job->id, 'amount_minor' => $amount, 'milestones' => $milestones ?: null,
    ]);

    return app(AcceptBid::class)->handle($bid)->load('client', 'freelancer', 'milestones');
}
