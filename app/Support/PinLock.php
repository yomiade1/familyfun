<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Support\Facades\Hash;

/**
 * Checks PINs. Five wrong PINs in a row lock that person for 15 minutes,
 * whichever device they are tried on. A locked person's PIN is not checked.
 */
class PinLock
{
    public const TRIES = 5;

    public const MINUTES = 15;

    public const OK = 'ok';

    public const WRONG = 'wrong';

    public const LOCKED = 'locked';

    /** @return self::OK|self::WRONG|self::LOCKED */
    public function attempt(Person $person, string $pin): string
    {
        $person->refresh();

        if ($person->isLocked()) {
            return self::LOCKED;
        }

        if ($person->pin_hash !== null && preg_match('/^\d{4,6}$/', $pin) && Hash::check($pin, $person->pin_hash)) {
            $person->forceFill(['pin_failures' => 0, 'locked_until' => null])->save();

            return self::OK;
        }

        Person::query()->whereKey($person->id)->increment('pin_failures');
        $person->refresh();
        if ($person->pin_failures >= self::TRIES) {
            $person->forceFill(['pin_failures' => 0, 'locked_until' => now()->addMinutes(self::MINUTES)])->save();

            return self::LOCKED;
        }

        return self::WRONG;
    }

    /** Wrong PINs left before the lock. */
    public function triesLeft(Person $person): int
    {
        return max(0, self::TRIES - $person->pin_failures);
    }

    public function unlock(Person $person): void
    {
        $person->forceFill(['pin_failures' => 0, 'locked_until' => null])->save();
    }
}
