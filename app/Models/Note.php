<?php

namespace App\Models;

use App\Support\Village;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A note left at a home's door in the Village, or the marker a knock leaves
 * for those who were away (Milestone 9).
 *
 * @property int $id
 * @property int|null $from_id
 * @property int $home_id
 * @property string $kind
 * @property string|null $text
 * @property string|null $phrase_key
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 * @property-read Person|null $from
 * @property-read Home $home
 */
class Note extends Model
{
    public const NOTE = 'note';

    public const KNOCK = 'knock';

    protected $fillable = ['from_id', 'home_id', 'kind', 'text', 'phrase_key', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** @return BelongsTo<Person, $this> */
    public function from(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'from_id');
    }

    /** @return BelongsTo<Home, $this> */
    public function home(): BelongsTo
    {
        return $this->belongsTo(Home::class);
    }

    /** @param  Builder<Note>  $query */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function isKnock(): bool
    {
        return $this->kind === self::KNOCK;
    }

    /** The words shown: the adult's own, the phrase's current wording, or a knock. */
    public function words(): string
    {
        if ($this->isKnock()) {
            return __('village.inbox.knocked');
        }
        if ($this->text !== null) {
            return $this->text;
        }

        return app(Village::class)->phrases()[$this->phrase_key] ?? __('village.inbox.phrase_gone');
    }
}
