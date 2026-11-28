<?php

namespace App\Support;

use App\Models\Device;
use App\Models\Invitation;
use App\Models\Person;
use Illuminate\Validation\ValidationException;

/**
 * The rules for a person's role, guardian and active flag, applied on the
 * server whichever screen saves them:
 *
 * - a child has an active adult or steward who looks after them; nobody else
 *   has a guardian;
 * - the family always keeps at least one active steward;
 * - a steward cannot change their own role or deactivate themselves.
 *
 * When someone becomes a child or is deactivated, their PIN (for children),
 * remembered devices and open invitation links go.
 */
class People
{
    /**
     * Checks and tidies form data for a new or changed person.
     *
     * @param  array<string, mixed>  $data
     * @param  string  $prefix  Where the form's errors are shown (Filament forms use "data.").
     * @return array<string, mixed>
     */
    public static function prepare(array $data, ?Person $record, Person $me, string $prefix = ''): array
    {
        if ($record && $record->id === $me->id) {
            $data['role'] = $record->role;
            $data['active'] = $record->active;
        }

        $role = $data['role'] ?? $record?->role;
        $active = (bool) ($data['active'] ?? $record?->active ?? true);

        if ($role === Person::CHILD) {
            $guardian = Person::query()->active()->grownUps()->find($data['guardian_id'] ?? null);
            if (! $guardian || $guardian->id === $record?->id) {
                throw ValidationException::withMessages([$prefix.'guardian_id' => __('validation_custom.guardian')]);
            }
        } else {
            $data['guardian_id'] = null;
        }

        if ($record && $record->role === Person::STEWARD && $record->active && ($role !== Person::STEWARD || ! $active)) {
            $others = Person::query()->active()->where('role', Person::STEWARD)->whereKeyNot($record->id)->exists();
            if (! $others) {
                throw ValidationException::withMessages([$prefix.'role' => __('validation_custom.last_steward')]);
            }
        }

        $data['birth_year'] = filled($data['birth_year'] ?? null) ? (int) $data['birth_year'] : null;
        $data['home_id'] = filled($data['home_id'] ?? null) ? (int) $data['home_id'] : null;

        return $data;
    }

    /** After a save: what a child or an inactive person must not keep. */
    public static function tidy(Person $person): void
    {
        if ($person->isChild()) {
            $person->forceFill(['pin_hash' => null, 'pin_failures' => 0, 'locked_until' => null])->save();
            // Their own children (if they were an adult) lose this guardian.
            Person::query()->where('guardian_id', $person->id)->update(['guardian_id' => null]);
        }

        if ($person->isChild() || ! $person->active) {
            Device::query()->where('person_id', $person->id)->delete();
            Invitation::query()->where('person_id', $person->id)->whereNull('used_at')->delete();
        }
    }

    /** Deactivates or reactivates someone, with the same rules as the form. */
    public static function setActive(Person $person, bool $active, Person $me): void
    {
        $data = self::prepare(['active' => $active, 'role' => $person->role, 'guardian_id' => $person->guardian_id], $person, $me);
        if ($person->id === $me->id) {
            throw ValidationException::withMessages(['active' => __('people.errors.own_role')]);
        }
        $person->forceFill(['active' => $data['active']])->save();
        self::tidy($person);
    }
}
