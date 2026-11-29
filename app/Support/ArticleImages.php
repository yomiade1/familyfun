<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An article's one picture: made smaller on upload (at most 800 pixels a
 * side and about 40 KB, as WebP where the server can write it, else JPEG)
 * and kept on the install's own disk under articles/. Pages ask for it at
 * /discover/{id}/picture, so only the signed-in family can see it.
 */
class ArticleImages
{
    public const DIR = 'articles';

    /** @throws ValidationException */
    public function store(Article $article, UploadedFile $file): void
    {
        if (! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages(['image' => __('discover.errors.image_server')]);
        }
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw ValidationException::withMessages(['image' => __('discover.errors.image')]);
        }
        $source = $this->upright($source, $file->getRealPath());
        [$bytes, $ext, $w, $h] = $this->shrink($source);
        imagedestroy($source);

        $path = self::DIR.'/'.$article->id.'-'.Str::random(16).'.'.$ext;
        Storage::disk('local')->put($path, $bytes);
        $old = $article->image;
        $article->forceFill(['image' => $path, 'image_width' => $w, 'image_height' => $h])->save();
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }
    }

    public function remove(Article $article): void
    {
        if ($article->image) {
            Storage::disk('local')->delete($article->image);
        }
        $article->forceFill(['image' => null, 'image_width' => null, 'image_height' => null])->save();
    }

    /** Turns a phone photo the right way up, when the server can read its orientation. */
    private function upright(\GdImage $img, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
        if ($angle === 0) {
            return $img;
        }
        $turned = imagerotate($img, $angle, 0);

        return $turned === false ? $img : $turned;
    }

    /** @return array{0: string, 1: string, 2: int, 3: int} bytes, extension, width, height */
    private function shrink(\GdImage $source): array
    {
        $side = (int) config('familyfun.article_image_side');
        $target = (int) config('familyfun.article_image_bytes');
        $webp = function_exists('imagewebp');
        $sw = imagesx($source);
        $sh = imagesy($source);
        $scale = min(1, $side / max($sw, $sh));
        $bytes = '';
        $w = $h = 0;
        // Smaller and plainer until it is light enough.
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $w = max(1, (int) round($sw * $scale));
            $h = max(1, (int) round($sh * $scale));
            $img = imagecreatetruecolor($w, $h);
            imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255)); // transparent parts on white
            imagecopyresampled($img, $source, 0, 0, 0, 0, $w, $h, $sw, $sh);
            foreach ([72, 60, 48, 38] as $quality) {
                ob_start();
                $webp ? imagewebp($img, null, $quality) : imagejpeg($img, null, $quality);
                $bytes = (string) ob_get_clean();
                if (strlen($bytes) <= $target) {
                    break 2;
                }
            }
            imagedestroy($img);
            $scale *= 0.8;
        }

        return [$bytes, $webp ? 'webp' : 'jpg', $w, $h];
    }
}
