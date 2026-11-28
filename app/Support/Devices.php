<?php

namespace App\Support;

use App\Models\Device;
use App\Models\Person;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Remembered browsers. A browser keeps one random token in a cookie; each
 * adult who signs in on it gets a row in `devices` holding the token's hash.
 * The "Who's playing?" screen lists the adults remembered on the browser.
 */
class Devices
{
    public const COOKIE = 'ff_device';

    /** Browsers keep a cookie for at most 400 days; it is renewed on every sign-in. */
    public const DAYS = 400;

    public function token(Request $request): ?string
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) && strlen($token) === 40 ? $token : null;
    }

    /** Remembers this browser for the person, and renews the cookie. */
    public function remember(Request $request, Person $person): void
    {
        $token = $this->token($request) ?? Str::random(40);

        Device::query()->updateOrCreate(
            ['token_hash' => self::hash($token), 'person_id' => $person->id],
            ['last_seen_at' => now()],
        );

        Cookie::queue(Cookie::make(self::COOKIE, $token, self::DAYS * 24 * 60, httpOnly: true, sameSite: 'lax'));
    }

    /**
     * Active adults and stewards remembered on this browser, in the order
     * they were first remembered.
     *
     * @return Collection<int, Person>
     */
    public function people(Request $request): Collection
    {
        $token = $this->token($request);
        if ($token === null) {
            return new Collection;
        }

        return Person::query()->active()->grownUps()
            ->whereIn('id', Device::query()->where('token_hash', self::hash($token))->select('person_id'))
            ->orderBy('id')
            ->get();
    }

    public function remembers(Request $request, Person $person): bool
    {
        $token = $this->token($request);

        return $token !== null && Device::query()
            ->where('token_hash', self::hash($token))
            ->where('person_id', $person->id)
            ->exists();
    }

    /** Notes that the person used this browser. */
    public function touch(Request $request, Person $person): void
    {
        $token = $this->token($request);
        if ($token !== null) {
            Device::query()->where('token_hash', self::hash($token))->where('person_id', $person->id)
                ->update(['last_seen_at' => now()]);
        }
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
