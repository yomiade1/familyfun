<?php

namespace App\Models\Concerns;

use App\Models\Flag;
use App\Models\Person;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Review fields (content rule 3): origin (starter or family), review_state
 * (unreviewed, reviewed or flagged), reviewed_by, reviewed_at; and flags.
 */
trait Reviewable
{
    public const UNREVIEWED = 'unreviewed';

    public const REVIEWED = 'reviewed';

    public const FLAGGED = 'flagged';

    /** @return MorphMany<Flag, $this> */
    public function flags(): MorphMany
    {
        return $this->morphMany(Flag::class, 'flaggable')->latest();
    }

    /** @return BelongsTo<Person, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'reviewed_by');
    }

    public function isFlagged(): bool
    {
        return $this->review_state === self::FLAGGED;
    }
}
