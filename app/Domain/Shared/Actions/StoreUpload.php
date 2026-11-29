<?php

declare(strict_types=1);

namespace App\Domain\Shared\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Enums\ScanStatus;
use App\Domain\Shared\Jobs\ScanFile;
use App\Domain\Shared\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StoreUpload
{
    /** @return list<string> */
    public static function rules(): array
    {
        return ['file', 'max:'.config('gigly.uploads.max_kb'), 'mimes:'.implode(',', config('gigly.uploads.mimes'))];
    }

    public function handle(UploadedFile $upload, Model $attachable, User $uploader): StoredFile
    {
        Validator::validate(['file' => $upload], ['file' => self::rules()]);

        $disk = (string) config('filesystems.default');
        // The stored name is random; the client's name is only ever used as a download label.
        $path = $upload->store('uploads/'.now()->format('Y/m'), $disk);
        abort_if($path === false, 500, 'Upload failed.');

        $file = StoredFile::create([
            'uploader_id' => $uploader->id,
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit(basename($upload->getClientOriginalName()), 200, ''),
            'mime' => $upload->getMimeType() ?? 'application/octet-stream',
            'size' => $upload->getSize(),
            'scan_status' => ScanStatus::Pending,
        ]);

        ScanFile::dispatch($file->id)->afterCommit();

        return $file;
    }
}
