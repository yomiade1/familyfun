<?php

namespace App\Policies;

use App\Models\Person;

/**
 * Who may see and change a person's profile. Stewards look after everyone on
 * the steward screens; adults look after their own children.
 */
class PersonPolicy
{
    public function viewAny(Person $me): bool
    {
        return $me->isSteward();
    }

    public function view(Person $me, Person $person): bool
    {
        return $me->isSteward() || $this->isGuardianOf($me, $person);
    }

    public function create(Person $me): bool
    {
        return $me->isSteward();
    }

    public function update(Person $me, Person $person): bool
    {
        return $me->isSteward() || $this->isGuardianOf($me, $person);
    }

    /** People are deactivated, never deleted, so their history stays. */
    public function delete(Person $me, Person $person): bool
    {
        return false;
    }

    public function deleteAny(Person $me): bool
    {
        return false;
    }

    /** Adults and stewards can add children of their own. */
    public function addChild(Person $me): bool
    {
        return $me->active && $me->isGrownUp();
    }

    /** Stewards make invitation links for active adults and stewards. */
    public function invite(Person $me, Person $person): bool
    {
        return $me->isSteward() && $person->active && $person->isGrownUp();
    }

    private function isGuardianOf(Person $me, Person $person): bool
    {
        return $me->active && $me->isGrownUp() && $person->isChild() && $person->guardian_id === $me->id;
    }
}
