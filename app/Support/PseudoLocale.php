<?php

namespace App\Support;

/**
 * The pseudo-locale (Milestone 12): English made strange on purpose. Every
 * string is accented, wrapped in ⟦ ⟧ and made 40% longer. Placeholders
 * (:name), plural choices ({1} ... |[2,*] ...), HTML tags, entities and web
 * addresses are kept as they are, and date formats (any list under a key
 * named "format") are left alone, so pages still work.
 */
class PseudoLocale
{
    public const OPEN = '⟦';

    public const CLOSE = '⟧';

    private const ACCENTS = [
        'a' => 'á', 'b' => 'ƀ', 'c' => 'ç', 'd' => 'ð', 'e' => 'é', 'f' => 'ƒ', 'g' => 'ĝ', 'h' => 'ĥ', 'i' => 'í',
        'j' => 'ĵ', 'k' => 'ķ', 'l' => 'ļ', 'm' => 'ɱ', 'n' => 'ñ', 'o' => 'ö', 'p' => 'þ', 'q' => 'ǫ', 'r' => 'ŕ',
        's' => 'š', 't' => 'ţ', 'u' => 'û', 'v' => 'ṽ', 'w' => 'ŵ', 'x' => 'ẋ', 'y' => 'ý', 'z' => 'ž',
        'A' => 'Å', 'B' => 'Ɓ', 'C' => 'Ç', 'D' => 'Ð', 'E' => 'É', 'F' => 'Ƒ', 'G' => 'Ĝ', 'H' => 'Ĥ', 'I' => 'Î',
        'J' => 'Ĵ', 'K' => 'Ķ', 'L' => 'Ļ', 'M' => 'Ṁ', 'N' => 'Ñ', 'O' => 'Ö', 'P' => 'Þ', 'Q' => 'Ǫ', 'R' => 'Ŕ',
        'S' => 'Š', 'T' => 'Ţ', 'U' => 'Û', 'V' => 'Ṽ', 'W' => 'Ŵ', 'X' => 'Ẋ', 'Y' => 'Ý', 'Z' => 'Ž',
    ];

    /** Kept exactly: placeholders, HTML tags and entities, and web addresses. */
    private const KEEP = '/(:[A-Za-z_][A-Za-z0-9_]*|<[^>]*>|&[#a-zA-Z0-9]+;|https?:\/\/\S+)/';

    /**
     * @param  array<array-key, mixed>  $lines
     * @return array<array-key, mixed>
     */
    public static function lines(array $lines): array
    {
        foreach ($lines as $key => $value) {
            if (is_array($value)) {
                $lines[$key] = $key === 'format' ? $value : self::lines($value);
            } elseif (is_string($value)) {
                $lines[$key] = self::string($value);
            }
        }

        return $lines;
    }

    public static function string(string $line): string
    {
        if (trim($line) === '') {
            return $line;
        }
        // Plural choices: each part is its own string, behind its own selector.
        $parts = explode('|', $line);
        foreach ($parts as $i => $part) {
            $parts[$i] = preg_match('/^(\s*(?:\{-?\d+\}|\[[^\]]*\])\s*)(.*)$/s', $part, $m)
                ? $m[1].self::one($m[2])
                : self::one($part);
        }

        return implode('|', $parts);
    }

    private static function one(string $text): string
    {
        if (trim($text) === '') {
            return $text;
        }
        $pieces = preg_split(self::KEEP, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $out = '';
        $letters = 0;
        foreach ($pieces as $i => $piece) {
            if ($i % 2 === 1) {
                $out .= $piece;

                continue;
            }
            $letters += mb_strlen($piece);
            $out .= strtr($piece, self::ACCENTS);
        }
        // 40% longer, counting the two marks, in short "words" so lines can still wrap.
        $extra = max(0, (int) ceil($letters * 0.4) - 2);
        $pad = $extra > 0 ? ' '.implode(' ', str_split(str_repeat('~', $extra), 6)) : '';

        return self::OPEN.$out.$pad.self::CLOSE;
    }
}
