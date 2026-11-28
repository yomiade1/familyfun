<?php

namespace App\Support;

/**
 * Root-relative links to files in public/ with a content hash, so browsers
 * can keep them and they work behind any proxy.
 */
class Asset
{
    /** @var array<string, string> */
    private static array $hashes = [];

    public static function url(string $path): string
    {
        $file = public_path($path);
        $hash = self::$hashes[$path] ??= is_file($file) ? substr(md5_file($file), 0, 10) : '0';

        return '/'.ltrim($path, '/').'?v='.$hash;
    }
}
