<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use App\Domain\Shared\Enums\ScanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\URL;

class StoredFile extends Model
{
    protected $table = 'files';

    protected $fillable = ['uploader_id', 'attachable_type', 'attachable_id', 'disk', 'path', 'original_name', 'mime', 'size', 'scan_status'];

    protected function casts(): array
    {
        return ['scan_status' => ScanStatus::class, 'size' => 'integer'];
    }

    /** @return MorphTo<Model, $this> */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(): string
    {
        return URL::temporarySignedRoute('files.download', now()->addMinutes(30), ['file' => $this->id]);
    }
}
