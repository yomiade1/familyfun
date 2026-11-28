<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\Person;

/**
 * The game library's steward screens. Stewards publish and unpublish games and
 * change their shelf, description and minimum age; games are registered by
 * the platform, never created or deleted on screen.
 */
class GamePolicy
{
    public function viewAny(Person $me): bool
    {
        return $me->isSteward();
    }

    public function view(Person $me, Game $game): bool
    {
        return $me->isSteward();
    }

    public function create(Person $me): bool
    {
        return false;
    }

    public function update(Person $me, Game $game): bool
    {
        return $me->isSteward();
    }

    public function delete(Person $me, Game $game): bool
    {
        return false;
    }

    public function deleteAny(Person $me): bool
    {
        return false;
    }
}
