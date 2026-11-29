<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * An article's simple formatting, written in a plain text box:
 *
 *   ## A heading        a line that starts with "## "
 *   - one, - two        lines that start with "- " make a list
 *   **bold**, _italic_
 *   a blank line        starts a new paragraph
 *
 * Everything is escaped first, so no HTML typed by anyone reaches a page.
 */
final class ArticleText
{
    public static function html(?string $text): HtmlString
    {
        $out = [];
        foreach (self::blocks($text) as $block) {
            $lines = preg_split('/\n/', $block);
            // A heading may sit on the line just above its paragraph.
            while ($lines && str_starts_with($lines[0], '## ')) {
                $out[] = '<h2>'.self::inline(substr(array_shift($lines), 3)).'</h2>';
            }
            if (! $lines) {
                continue;
            }
            if (array_filter($lines, fn ($l) => ! str_starts_with($l, '- ')) === []) {
                $out[] = '<ul>'.implode('', array_map(fn ($l) => '<li>'.self::inline(substr($l, 2)).'</li>', $lines)).'</ul>';
            } else {
                $out[] = '<p>'.implode('<br>', array_map(fn ($l) => self::inline($l), $lines)).'</p>';
            }
        }

        return new HtmlString(implode("\n", $out));
    }

    /** The words alone, for searching and for cards. */
    public static function plain(?string $text): string
    {
        $blocks = array_map(fn ($b) => preg_replace(['/^## /m', '/^- /m', '/\*\*(.+?)\*\*/s', '/(?<![\p{L}\p{N}])_(.+?)_(?![\p{L}\p{N}])/su'], ['', '', '$1', '$1'], $b), self::blocks($text));

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $blocks)));
    }

    /** @return list<string> */
    private static function blocks(?string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
        $blocks = preg_split('/\n\s*\n/', trim($text));

        return array_values(array_filter(array_map(fn ($b) => trim(preg_replace('/[ \t]+$/m', '', $b)), $blocks), fn ($b) => $b !== ''));
    }

    private static function inline(string $line): string
    {
        $html = e(trim($line));
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);

        return preg_replace('/(?<![\p{L}\p{N}])_(.+?)_(?![\p{L}\p{N}])/su', '<em>$1</em>', $html);
    }
}
