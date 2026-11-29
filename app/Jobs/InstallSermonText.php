<?php

namespace App\Jobs;

use App\Support\SermonText;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Installs the sermon text in the background: from an uploaded archive, or by downloading the pinned commit. */
class InstallSermonText implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public string $source, public ?string $path = null) {}

    public function handle(SermonText $text): void
    {
        try {
            $this->source === 'download' ? $text->download() : $text->install($this->path, 'upload');
        } finally {
            if ($this->path) {
                @unlink($this->path);
            }
        }
    }
}
