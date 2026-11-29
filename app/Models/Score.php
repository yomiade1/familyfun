<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One finished game for one person, and the league points it earned
 * (App\Support\League).
 *
 * @property int $id
 * @property int $person_id
 * @property string $source
 * @property int|null $game_id
 * @property int|null $pack_id
 * @property int|null $live_game_id
 * @property int $points
 * @property int|null $quiz_score
 * @property Carbon $played_at
 * @property-read Person $person
 * @property-read Game|null $game
 * @property-read Pack|null $pack
 */
class Score extends Model
{
    public const LIVE = 'live';

    public const CLASSIC = 'classic';

    protected $fillable = ['person_id', 'source', 'game_id', 'pack_id', 'live_game_id', 'points', 'quiz_score', 'played_at'];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'quiz_score' => 'integer',
            'live_game_id' => 'integer',
            'played_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class)->withTrashed();
    }

    /**
     * Scores played from `$start` up to (not including) `$end`.
     *
     * @param  Builder<Score>  $query
     */
    public function scopeBetween(Builder $query, Carbon $start, Carbon $end): void
    {
        $query->where('played_at', '>=', $start)->where('played_at', '<', $end);
    }
}
