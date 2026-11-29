<?php

namespace App\Http\Controllers;

use App\Support\Backups;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A steward downloads a backup kept on the server (Milestone 13). */
class BackupController extends Controller
{
    public function download(string $name, Backups $backups): BinaryFileResponse
    {
        $path = $backups->find($name);
        abort_unless($path !== null, 404);

        return response()->download($path, $name, ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store']);
    }
}
