<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Data;

use App\Domain\Jobs\Models\JobPost;
use Illuminate\Database\Eloquent\Collection;

final readonly class JobSearchPage
{
    /** @param  Collection<int, JobPost>  $items */
    public function __construct(public Collection $items, public ?string $nextCursor) {}
}
