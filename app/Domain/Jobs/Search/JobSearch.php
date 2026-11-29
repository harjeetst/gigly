<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Search;

use App\Domain\Jobs\Data\JobSearchCriteria;
use App\Domain\Jobs\Data\JobSearchPage;

interface JobSearch
{
    public function search(JobSearchCriteria $criteria): JobSearchPage;
}
