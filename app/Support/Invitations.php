<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Personal invitation links for adults. A link is single-use and lasts 14
 * days. Making a new link for someone withdraws their earlier unused ones; it
 * is also how a steward resets a forgotten PIN.
 */
class Invitations
{
    public const DAYS = 14;

    /** Makes a link for the person and returns its full address. */
    public function create(Person $person, ?Person $by = null): string
    {
        if (! $person->isGrownUp() || ! $person->active) {
            throw new InvalidArgumentException('Invitations are for active adults and stewards.');
        }

        $token = Str::random(48);

        DB::transaction(function () use ($person, $by, $token) {
            Invitation::query()->where('person_id', $person->id)->whereNull('used_at')->delete();
            Invitation::query()->create([
                'person_id' => $person->id,
                'token_hash' => self::hash($token),
                'expires_at' => now()->addDays(self::DAYS),
                'created_by' => $by?->id,
            ]);
        });

        return self::url($token);
    }

    /** The invitation for a token from a link, used or not, or null. */
    public function find(string $token): ?Invitation
    {
        if (strlen($token) !== 48) {
            return null;
        }

        return Invitation::query()->with('person')->where('token_hash', self::hash($token))->first();
    }

    public static function url(string $token): string
    {
        return url('/invite/'.$token);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
