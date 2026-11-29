<?php

namespace App\Support;

use App\Models\Sermon;
use App\Models\SermonParagraph;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * The full sermon text: installed by a steward from the library archive
 * (a .zip or .tar.gz of the library, as GitHub gives it) or by one download
 * of the pinned commit, kept in `sermon_paragraphs` with a full-text index,
 * and removed again. The platform works without it.
 */
class SermonText
{
    public function __construct(private Settings $settings) {}

    public function installed(): bool
    {
        return ($this->settings->sermonText()['state'] ?? null) === 'installed';
    }

    /** Downloads the pinned commit's archive to a temporary file and installs it. */
    public function download(): array
    {
        $path = storage_path('app/sermon-library-'.config('familyfun.sermon_library.commit').'.zip');
        @mkdir(dirname($path), 0775, true);
        $response = Http::timeout(600)->sink($path)->get(config('familyfun.sermon_library.download'));
        if (! $response->successful()) {
            @unlink($path);
            throw new RuntimeException(__('sermons.errors.download', ['status' => $response->status()]));
        }
        try {
            return $this->install($path, 'download');
        } finally {
            @unlink($path);
        }
    }

    /**
     * Installs the text from an archive. Every sermon file in the archive's
     * output/ folder whose code is in the catalogue replaces that sermon's
     * paragraphs; the text is stored exactly as the file gives it.
     *
     * @return array{sermons: int, paragraphs: int}
     */
    public function install(string $archive, string $source = 'upload'): array
    {
        @set_time_limit(0);
        $this->settings->set(['sermon_text' => ['state' => 'installing', 'source' => $source, 'at' => now()->toIso8601String()]]);
        try {
            $codes = Sermon::query()->pluck('id', 'code');
            $sermons = 0;
            $paragraphs = 0;
            DB::transaction(function () use ($archive, $codes, &$sermons, &$paragraphs) {
                foreach ($this->files($archive) as $json) {
                    $file = json_decode($json, true);
                    $id = is_array($file) ? ($codes[$file['id'] ?? ''] ?? null) : null;
                    if ($id === null || ! is_array($file['paragraphs'] ?? null)) {
                        continue;
                    }
                    SermonParagraph::query()->where('sermon_id', $id)->delete();
                    $rows = [];
                    foreach ($file['paragraphs'] as $p) {
                        if (is_array($p) && is_int($p['number'] ?? null) && is_string($p['text'] ?? null)) {
                            $rows[$p['number']] = ['sermon_id' => $id, 'number' => $p['number'], 'text' => $p['text']];
                        }
                    }
                    foreach (array_chunk(array_values($rows), 300) as $chunk) {
                        SermonParagraph::query()->insert($chunk);
                    }
                    $sermons++;
                    $paragraphs += count($rows);
                }
            });
            if ($sermons === 0) {
                throw new RuntimeException(__('sermons.errors.empty'));
            }
            $this->reindex();
            $this->settings->set(['sermon_text' => ['state' => 'installed', 'source' => $source, 'sermons' => $sermons,
                'paragraphs' => $paragraphs, 'at' => now()->toIso8601String()]]);

            return ['sermons' => $sermons, 'paragraphs' => $paragraphs];
        } catch (\Throwable $e) {
            $this->settings->set(['sermon_text' => ['state' => 'failed', 'source' => $source, 'error' => mb_substr($e->getMessage(), 0, 300),
                'at' => now()->toIso8601String()] + (SermonParagraph::query()->exists() ? ['kept' => true] : [])]);
            throw $e;
        }
    }

    /** Removes every paragraph. Stored quotes are not touched. */
    public function remove(): void
    {
        DB::transaction(fn () => SermonParagraph::query()->delete());
        $this->reindex();
        $this->settings->set(['sermon_text' => null]);
    }

    /**
     * The JSON text of every sermon file in the archive.
     *
     * @return \Generator<int, string>
     */
    private function files(string $archive): \Generator
    {
        $pattern = '#(^|/)output/[^/]+\.json$#';
        $zip = new ZipArchive;
        if ($zip->open($archive, ZipArchive::RDONLY) === true) {
            try {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = (string) $zip->getNameIndex($i);
                    if (preg_match($pattern, $name)) {
                        yield (string) $zip->getFromIndex($i);
                    }
                }
            } finally {
                $zip->close();
            }

            return;
        }
        yield from $this->tarFiles($archive, $pattern);
    }

    /**
     * Reads a .tar or .tar.gz stream entry by entry (ustar, with the pax and
     * GNU long-name headers GitHub's archives use). PHP's own PharData was
     * found to return empty files for .tar.gz archives, so it is not used.
     *
     * @return \Generator<int, string>
     */
    private function tarFiles(string $archive, string $pattern): \Generator
    {
        $gz = @gzopen($archive, 'rb');
        if ($gz === false) {
            throw new RuntimeException(__('sermons.errors.archive'));
        }
        try {
            $longName = null;
            $seen = false;
            while (! gzeof($gz)) {
                $header = gzread($gz, 512);
                if ($header === false || strlen($header) < 512) {
                    break;
                }
                if (trim($header, "\0") === '') {
                    continue; // the end-of-archive blocks
                }
                if (substr($header, 257, 5) !== 'ustar') {
                    throw new RuntimeException(__('sermons.errors.archive'));
                }
                $seen = true;
                $size = octdec(trim(substr($header, 124, 12), "\0 "));
                $type = $header[156];
                $name = rtrim(substr($header, 0, 100), "\0");
                $prefix = rtrim(substr($header, 345, 155), "\0");
                $name = $prefix !== '' ? "$prefix/$name" : $name;
                $body = '';
                $left = $size;
                while ($left > 0) {
                    $chunk = gzread($gz, min($left, 1 << 20));
                    if ($chunk === false || $chunk === '') {
                        break 2;
                    }
                    $body .= $chunk;
                    $left -= strlen($chunk);
                }
                if ($size % 512) {
                    gzread($gz, 512 - $size % 512);
                }
                if ($type === 'x' && preg_match('/\d+ path=([^\n]*)\n/', $body, $m)) {
                    $longName = $m[1];

                    continue;
                }
                if ($type === 'L') {
                    $longName = rtrim($body, "\0");

                    continue;
                }
                if ($type === 'g') {
                    continue;
                }
                $name = $longName ?? $name;
                $longName = null;
                if (($type === '0' || $type === "\0") && preg_match($pattern, $name)) {
                    yield $body;
                }
            }
            if (! $seen) {
                throw new RuntimeException(__('sermons.errors.archive'));
            }
        } finally {
            gzclose($gz);
        }
    }

    /** Rebuilds the full-text index (SQLite keeps it in its own table). */
    private function reindex(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("INSERT INTO sermon_paragraphs_fts(sermon_paragraphs_fts) VALUES('rebuild')");
        }
    }

    /**
     * Searches the installed text, optionally in one sermon.
     *
     * @return Collection<int, SermonParagraph>
     */
    public function search(string $text, ?Sermon $in = null, int $limit = 20): Collection
    {
        $words = array_slice(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY), 0, 8);
        if (! $words) {
            return collect();
        }
        $query = SermonParagraph::query()->with('sermon')->limit($limit);
        if ($in) {
            $query->where('sermon_id', $in->id);
        }
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            $match = implode(' ', array_map(fn ($w) => '"'.str_replace('"', '', $w).'"', $words));
            $query->whereIn('id', fn ($q) => $q->select('rowid')->from('sermon_paragraphs_fts')->whereRaw('sermon_paragraphs_fts MATCH ?', [$match]));
        } elseif ($driver === 'pgsql') {
            $query->whereRaw("to_tsvector('english', text) @@ plainto_tsquery('english', ?)", [implode(' ', $words)]);
        } else {
            foreach ($words as $w) {
                $query->where('text', 'like', '%'.$w.'%');
            }
        }

        return $query->orderBy('sermon_id')->orderBy('number')->get();
    }
}
