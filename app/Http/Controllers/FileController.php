<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\Contracts\GuardsFiles;
use App\Domain\Shared\Enums\ScanStatus;
use App\Domain\Shared\Models\StoredFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    /** The route is signed and requires auth; the owner of the file decides access. */
    public function __invoke(Request $request, StoredFile $file): StreamedResponse
    {
        $user = $request->user();
        $file->load('attachable');
        $owner = $file->attachable;

        abort_unless($user && $owner instanceof GuardsFiles && ($owner->allowsFileAccess($user) || $user->hasRole('admin')), 403);
        abort_unless($file->scan_status === ScanStatus::Clean, 423, __('This file has not passed the virus scan.'));

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }
}
