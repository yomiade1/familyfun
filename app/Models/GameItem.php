<?php

namespace App\Models;

use App\Models\Concerns\Reviewable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One item a Bible or Message game is played from (Milestone 11): a quote, a
 * sermon from the catalogue, a verse or a stop on a journey. What each game
 * keeps in `data` is described in App\Support\GameItems.
 *
 * @property int $id
 * @property int $game_id
 * @property string|null $starter_key
 * @property array<string, mixed> $data
 * @property string|null $ref_scripture
 * @property int|null $sermon_id
 * @property int|null $ref_paragraph
 * @property string|null $quote
 * @property int $sort_order
 * @property int|null $author_id
 * @property string $origin
 * @property string $review_state
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property-read Game $game
 * @property-read Sermon|null $sermon
 */
class GameItem extends Model
{
    use Reviewable, SoftDeletes;

    protected $fillable = ['game_id', 'starter_key', 'data', 'ref_scripture', 'sermon_id', 'ref_paragraph', 'quote', 'sort_order',
        'author_id', 'origin', 'review_state', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'ref_paragraph' => 'integer',
            'sort_order' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** @return BelongsTo<Sermon, $this> */
    public function sermon(): BelongsTo
    {
        return $this->belongsTo(Sermon::class);
    }

    /** @return BelongsTo<Person, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'author_id');
    }

    /**
     * The items a game is played with: a flagged item is out of its game for
     * everyone at once, until a steward restores it.
     *
     * @param  Builder<GameItem>  $query
     */
    public function scopePlayable(Builder $query): void
    {
        $query->where('review_state', '!=', self::FLAGGED);
    }

    /** The game's slug: which game this item belongs to. */
    public function kind(): string
    {
        return (string) $this->game?->slug;
    }
}
