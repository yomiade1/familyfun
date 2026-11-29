<?php

use App\Models\LiveGame;
use App\Models\Person;
use Illuminate\Support\Facades\Broadcast;

// A live game's presence channel carries its state changes (Milestone 6).
// Only the game's players may listen; what they are told is their name.
Broadcast::channel('live.{game}', function (Person $person, int $game) {
    $live = LiveGame::query()->find($game);
    if (! $live || ! $person->active || ! $live->players()->where('person_id', $person->id)->exists()) {
        return false;
    }

    return ['id' => $person->id, 'name' => $person->name];
});

// The Village's presence channel (Milestone 9): everyone in the family may
// listen. Steps, arrivals and waves are sent by the server; browsers only listen.
Broadcast::channel('village', function (Person $person) {
    return $person->active ? ['id' => $person->id, 'name' => $person->name] : false;
});
