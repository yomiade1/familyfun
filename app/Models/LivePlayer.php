<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Someone in a live game. Their score stays with them if they drop out and
 * come back: there is one row per person per game.
 *
 * @property int $id
 * @property int $live_game_id
 * @property int $person_id
 * @property int $score
 * @property int $streak
 * @property bool $connected
 * @property int $seen_ms
 * @property-read LiveGame $game
 * @property-read Person $person
 */
class LivePlayer extends Model
{
    protected $fillable = ['live_game_id', 'person_id', 'score', 'streak', 'connected', 'seen_ms'];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'streak' => 'integer',
            'connected' => 'boolean',
            'seen_ms' => 'integer',
        ];
    }

    /** @return BelongsTo<LiveGame, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(LiveGame::class, 'live_game_id');
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return HasMany<LiveAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(LiveAnswer::class);
    }
}
