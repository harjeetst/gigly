<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Command;
use Throwable;

class InitStorageCommand extends Command
{
    protected $signature = 'gigly:storage-init';

    protected $description = 'Create the S3 bucket if it does not exist';

    public function handle(): int
    {
        if (config('filesystems.default') !== 's3') {
            $this->info('Default disk is not s3; nothing to do.');

            return self::SUCCESS;
        }

        $config = config('filesystems.disks.s3');
        $client = new S3Client([
            'version' => 'latest',
            'region' => $config['region'],
            'endpoint' => $config['endpoint'],
            'use_path_style_endpoint' => $config['use_path_style_endpoint'],
            'credentials' => ['key' => $config['key'], 'secret' => $config['secret']],
        ]);

        for ($attempt = 1; ; $attempt++) {
            try {
                if (! $client->doesBucketExistV2($config['bucket'])) {
                    $client->createBucket(['Bucket' => $config['bucket']]);
                }

                $this->info("Bucket {$config['bucket']} is ready.");

                return self::SUCCESS;
            } catch (Throwable $e) {
                if ($attempt >= 15) {
                    $this->error($e->getMessage());

                    return self::FAILURE;
                }
                sleep(2);
            }
        }
    }
}
