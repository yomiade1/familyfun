<?php

namespace App\Support;

/**
 * Scripture references in the King James Version: "Daniel 6:16" or
 * "Genesis 6:13-14". The book must be one of the 66 (resources/data/
 * bible-books.php), the chapter must exist, and verses run 1 to 176.
 */
final class Scripture
{
    public const MAX_VERSE = 176;

    /** @return array<string, int> book => number of chapters */
    public static function books(): array
    {
        static $books = null;

        return $books ??= require resource_path('data/bible-books.php');
    }

    /**
     * Splits a reference into its parts, or null when it is not a valid
     * reference.
     *
     * @return array{book: string, chapter: int, verse: int, to: int|null}|null
     */
    public static function parse(?string $ref): ?array
    {
        if (! is_string($ref) || ! preg_match('/^\s*(.+?)\s+(\d{1,3}):(\d{1,3})(?:\s*-\s*(\d{1,3}))?\s*$/u', $ref, $m)) {
            return null;
        }
        $book = self::book($m[1]);

        return $book === null ? null : self::check($book, (int) $m[2], (int) $m[3], isset($m[4]) ? (int) $m[4] : null);
    }

    /** Builds a reference from the picker's fields, or null when they do not make one. */
    public static function make(?string $book, mixed $chapter, mixed $verse, mixed $to = null): ?string
    {
        $book = self::book((string) $book);
        if ($book === null || ! is_numeric($chapter) || ! is_numeric($verse) || ($to !== null && $to !== '' && ! is_numeric($to))) {
            return null;
        }
        $parts = self::check($book, (int) $chapter, (int) $verse, ($to === null || $to === '') ? null : (int) $to);

        return $parts === null ? null : self::format($parts);
    }

    /** @param  array{book: string, chapter: int, verse: int, to: int|null}  $parts */
    public static function format(array $parts): string
    {
        return "{$parts['book']} {$parts['chapter']}:{$parts['verse']}".($parts['to'] ? "-{$parts['to']}" : '');
    }

    /** Normalises a reference ("daniel 6:16" becomes "Daniel 6:16"), or null when it is not valid. */
    public static function normalise(?string $ref): ?string
    {
        $parts = self::parse($ref);

        return $parts === null ? null : self::format($parts);
    }

    private static function book(string $name): ?string
    {
        $name = preg_replace('/\s+/', ' ', trim($name));
        if (strcasecmp($name, 'Psalm') === 0) {
            $name = 'Psalms';
        }
        foreach (array_keys(self::books()) as $book) {
            if (strcasecmp($book, $name) === 0) {
                return $book;
            }
        }

        return null;
    }

    /** @return array{book: string, chapter: int, verse: int, to: int|null}|null */
    private static function check(string $book, int $chapter, int $verse, ?int $to): ?array
    {
        if ($chapter < 1 || $chapter > self::books()[$book] || $verse < 1 || $verse > self::MAX_VERSE) {
            return null;
        }
        if ($to !== null && ($to <= $verse || $to > self::MAX_VERSE)) {
            return null;
        }

        return ['book' => $book, 'chapter' => $chapter, 'verse' => $verse, 'to' => $to];
    }
}
