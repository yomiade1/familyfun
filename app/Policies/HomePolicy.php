<?php

namespace App\Policies;

use App\Models\Home;
use App\Models\Person;

/** Homes are looked after by stewards. They are deactivated, never deleted. */
class HomePolicy
{
    public function viewAny(Person $me): bool
    {
        return $me->isSteward();
    }

    public function view(Person $me, Home $home): bool
    {
        return $me->isSteward();
    }

    public function create(Person $me): bool
    {
        return $me->isSteward();
    }

    public function update(Person $me, Home $home): bool
    {
        return $me->isSteward();
    }

    public function reorder(Person $me): bool
    {
        return $me->isSteward();
    }

    public function delete(Person $me, Home $home): bool
    {
        return false;
    }

    public function deleteAny(Person $me): bool
    {
        return false;
    }
}
