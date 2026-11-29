<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Someone in the family said an item looks wrong or unsuitable, and why;
 * and how a steward resolved it.
 *
 * @property int $id
 * @property string $flaggable_type
 * @property int $flaggable_id
 * @property int|null $person_id
 * @property string $reason
 * @property string|null $resolution
 * @property int|null $resolved_by
 * @property Carbon|null $resolved_at
 * @property-read Person|null $person
 * @property-read Pack|Question|null $flaggable
 */
class Flag extends Model
{
    public const RESOLUTIONS = ['restored', 'corrected', 'removed'];

    protected $fillable = ['person_id', 'reason', 'resolution', 'resolved_by', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /** @return MorphTo<Model, $this> */
    public function flaggable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @param  Builder<Flag>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }
}
