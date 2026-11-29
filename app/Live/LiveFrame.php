<?php

namespace App\Live;

/**
 * How a live game's messages travel on the socket, and the 1 KB rule.
 *
 * Reverb puts each message into its frame with PHP's ordinary json_encode,
 * which writes every letter outside plain ASCII as six characters (é)
 * and every "/" as two. So the message goes as URL-safe base64 of its UTF-8
 * JSON: plain letters only, never escaped again, at most 4 bytes for every
 * 3 (an accented letter costs under 3 bytes instead of 6).
 *
 * The plan says a question's message must be under 1 KB. `questionFits()`
 * measures the frame exactly as Reverb sends it, with the largest numbers
 * any game could put beside the question; the Studio refuses a question
 * that does not fit, and a game leaves out an older one that does not.
 */
final class LiveFrame
{
    public const LIMIT = 1024;

    /** @param array<string, mixed> $payload */
    public static function encode(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /** @return array<string, mixed> */
    public static function decode(string $data): array
    {
        return json_decode(base64_decode(strtr($data, '-_', '+/')), true, 16, JSON_THROW_ON_ERROR);
    }

    /**
     * The frame's size in bytes, as Reverb writes it to each player.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function bytes(string $channel, string $event, array $payload): int
    {
        return strlen(json_encode(['event' => $event, 'data' => self::encode($payload), 'channel' => $channel]));
    }

    /**
     * True when a question with these words, in any game, makes a frame
     * under 1 KB.
     *
     * @param  list<string>  $answers  the answers as stored (blanks left out)
     */
    public static function questionFits(string $text, array $answers): bool
    {
        $worst = ['v' => 99_999_999, 's' => 'question', 'i' => 99, 'n' => 100, 'q' => $text,
            'a' => array_values($answers), 'ms' => 30_000, 'w' => -30_000];

        return self::bytes('presence-live.9999999999', 'state', $worst) < self::LIMIT;
    }
}
