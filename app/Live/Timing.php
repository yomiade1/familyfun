<?php

namespace App\Live;

/**
 * The live quiz's fair-timing and scoring rules (docs/BUILD-PLAN.md,
 * section 4, "Live quiz protocol").
 *
 * - The client says how many milliseconds passed between showing the answers
 *   and the tap. The server takes that when it is plausible: not negative,
 *   not longer than the question, and the answer arrived within the question
 *   plus an eight-second grace. Otherwise it takes its own arrival time.
 * - An answer whose accepted time is longer than the question is too late.
 * - Points: 500 for a correct answer, up to 500 more for speed, and 100 per
 *   correct answer in a row after the first, at most 300.
 */
final class Timing
{
    public const CORRECT = 500;

    public const SPEED = 500;

    public const STREAK_STEP = 100;

    public const STREAK_MAX = 300;

    /**
     * The elapsed time the server accepts, or null when the answer is too late.
     *
     * @param  int|null  $clientMs  what the client measured (null if it sent nothing usable)
     * @param  int  $serverMs  the server's own time from the answers opening to the answer arriving
     */
    public static function accepted(?int $clientMs, int $serverMs, int $durationMs, int $graceMs): ?int
    {
        $plausible = $clientMs !== null
            && $clientMs >= 0
            && $clientMs <= $durationMs
            && $serverMs <= $durationMs + $graceMs;

        $elapsed = $plausible ? $clientMs : $serverMs;

        return $elapsed > $durationMs ? null : max(0, $elapsed);
    }

    /** Points for one answer. `$streak` counts this answer: 1 for the first correct answer in a row. */
    public static function points(bool $correct, int $elapsedMs, int $durationMs, int $streak): int
    {
        if (! $correct) {
            return 0;
        }
        $speed = (int) round(self::SPEED * (1 - min(max($elapsedMs, 0), $durationMs) / max($durationMs, 1)));
        $bonus = min(max($streak - 1, 0) * self::STREAK_STEP, self::STREAK_MAX);

        return self::CORRECT + $speed + $bonus;
    }
}
