<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Jobs\Data\JobData;
use App\Domain\Jobs\Models\JobPost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateJob
{
    public function handle(User $client, JobData $data): JobPost
    {
        return DB::transaction(function () use ($client, $data) {
            $job = new JobPost($data->attributes());
            $job->client_id = $client->id;
            $job->slug = Str::slug(Str::limit($data->title, 140, '')).'-'.Str::lower(Str::random(8));
            $job->save();
            $job->skills()->sync($data->skillIds);

            return $job;
        });
    }
}
