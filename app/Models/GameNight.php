<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A family game night: everyone, everywhere, at the same instant.
 *
 * The start is stored in UTC together with the time zone it was entered in.
 * A weekly night keeps its wall-clock time in that zone, so after a
 * daylight-saving change it moves by an hour in UTC (and in homes whose
 * clocks did not change), exactly as a meeting in a calendar does.
 *
 * @property int $id
 * @property string $title
 * @property Carbon $starts_at
 * @property string $timezone
 * @property string $repeat
 * @property int|null $pack_id
 * @property int $created_by
 * @property-read Pack|null $pack
 * @property-read Person $creator
 */
class GameNight extends Model
{
    public const NONE = 'none';

    public const WEEKLY = 'weekly';

    /** How long after its start a game night still counts as "on now", in minutes (a live game's code lasts two hours). */
    public const ON_FOR_MINUTES = 120;

    protected $fillable = ['title', 'starts_at', 'timezone', 'repeat', 'pack_id', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // live_games.game_night_id is a plain column (see its migration).
        static::deleting(fn (GameNight $night) => LiveGame::query()->where('game_night_id', $night->id)->update(['game_night_id' => null]));
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class)->withTrashed();
    }

    /** @return BelongsTo<Person, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'created_by');
    }

    /** @return BelongsToMany<Person, $this> */
    public function reminded(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'game_night_person')->withTimestamps();
    }

    public function isWeekly(): bool
    {
        return $this->repeat === self::WEEKLY;
    }

    /**
     * The start (UTC) of the occurrence that is on now or comes next: the
     * first whose start is less than ON_FOR_MINUTES ago. Null when a one-off
     * night is over.
     */
    public function occurrence(?Carbon $now = null): ?Carbon
    {
        $now = ($now ?? Carbon::now())->copy()->utc();
        $first = $this->starts_at->copy()->utc();
        $over = fn (Carbon $start) => $start->copy()->addMinutes(self::ON_FOR_MINUTES)->lte($now);

        if (! $over($first)) {
            return $first;
        }
        if (! $this->isWeekly()) {
            return null;
        }
        // Step whole weeks in the night's own time zone, so the wall-clock
        // time stays put across daylight-saving changes. Skip close to now
        // first; then step at most a couple of weeks.
        $local = $first->copy()->setTimezone($this->timezone);
        $weeks = max(0, intdiv($now->getTimestamp() - $first->getTimestamp(), 7 * 86400) - 1);
        $start = $local->copy()->addWeeks($weeks)->utc();
        while ($over($start)) {
            $weeks++;
            $start = $local->copy()->addWeeks($weeks)->utc();
        }

        return $start;
    }

    /** May this person change or remove it? Its creator, and stewards. */
    public function isEditableBy(Person $person): bool
    {
        return $person->isSteward() || $this->created_by === $person->id;
    }

    /** May this person open its lobby? Its creator (the host), and stewards. */
    public function isHostableBy(Person $person): bool
    {
        return $person->isGrownUp() && $this->isEditableBy($person);
    }
}
