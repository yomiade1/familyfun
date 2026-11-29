<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A live quiz: one host, a six-digit code, the questions it plays (fixed when
 * it was made) and where it has got to. The server owns the game: see
 * App\Live\LiveGames.
 *
 * @property int $id
 * @property string $code
 * @property int $pack_id
 * @property int $host_id
 * @property string $state
 * @property list<int> $question_ids
 * @property int $question_index
 * @property int $seconds
 * @property int|null $started_at_ms
 * @property int $state_at_ms
 * @property int $host_seen_ms
 * @property int $version
 * @property Carbon $expires_at
 * @property Carbon|null $finished_at
 * @property-read Pack $pack
 * @property-read Person $host
 */
class LiveGame extends Model
{
    public const LOBBY = 'lobby';

    public const QUESTION = 'question';

    public const REVEAL = 'reveal';

    public const BOARD = 'board';

    public const FINISHED = 'finished';

    public const STATES = [self::LOBBY, self::QUESTION, self::REVEAL, self::BOARD, self::FINISHED];

    protected $fillable = ['code', 'pack_id', 'host_id', 'state', 'question_ids', 'question_index', 'seconds',
        'started_at_ms', 'state_at_ms', 'host_seen_ms', 'version', 'expires_at', 'finished_at', 'game_night_id'];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array',
            'question_index' => 'integer',
            'seconds' => 'integer',
            'started_at_ms' => 'integer',
            'state_at_ms' => 'integer',
            'host_seen_ms' => 'integer',
            'version' => 'integer',
            'expires_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class)->withTrashed();
    }

    /** @return BelongsTo<Person, $this> */
    public function host(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'host_id');
    }

    /** @return HasMany<LivePlayer, $this> */
    public function players(): HasMany
    {
        return $this->hasMany(LivePlayer::class);
    }

    /**
     * Games that can still be joined or played: not finished, not expired.
     *
     * @param  Builder<LiveGame>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('finished_at')->where('expires_at', '>', now());
    }

    public function isFinished(): bool
    {
        return $this->state === self::FINISHED;
    }

    /** The question being played (or just played), when there is one. */
    public function questionId(): ?int
    {
        return $this->question_ids[$this->question_index] ?? null;
    }

    public function durationMs(): int
    {
        return $this->seconds * 1000;
    }

    /** The presence channel the game's state changes go out on. */
    public function channel(): string
    {
        return 'presence-live.'.$this->id;
    }
}
