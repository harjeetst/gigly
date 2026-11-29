<?php

declare(strict_types=1);

namespace App\Domain\Shared\Jobs;

use App\Domain\Shared\Contracts\VirusScanner;
use App\Domain\Shared\Enums\ScanStatus;
use App\Domain\Shared\Models\StoredFile;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ScanFile implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(public int $fileId)
    {
        $this->onQueue('critical');
    }

    public function uniqueId(): string
    {
        return (string) $this->fileId;
    }

    public function handle(VirusScanner $scanner): void
    {
        $file = StoredFile::find($this->fileId);
        $stream = $file ? Storage::disk($file->disk)->readStream($file->path) : null;

        if (! $file || ! $stream) {
            return;
        }

        $clean = $scanner->isClean($stream);
        fclose($stream);

        $file->update(['scan_status' => $clean ? ScanStatus::Clean : ScanStatus::Infected]);

        if (! $clean) {
            Storage::disk($file->disk)->delete($file->path);
        }
    }
}
