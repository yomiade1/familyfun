<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One player's answer to one question of a live game: the choice, the time
 * the server accepted for it, and the points it earned.
 *
 * @property int $id
 * @property int $live_player_id
 * @property int $question_id
 * @property int $question_index
 * @property int $choice
 * @property int $elapsed_ms
 * @property bool $correct
 * @property int $points
 * @property-read LivePlayer $player
 */
class LiveAnswer extends Model
{
    protected $fillable = ['live_player_id', 'question_id', 'question_index', 'choice', 'elapsed_ms', 'correct', 'points'];

    protected function casts(): array
    {
        return [
            'question_index' => 'integer',
            'choice' => 'integer',
            'elapsed_ms' => 'integer',
            'correct' => 'boolean',
            'points' => 'integer',
        ];
    }

    /** @return BelongsTo<LivePlayer, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(LivePlayer::class, 'live_player_id');
    }
}
