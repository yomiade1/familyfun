<?php

namespace App\Models;

use App\Models\Concerns\Reviewable;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A quiz on one shelf. Written in the Studio, imported from a file, or
 * seeded as a starter pack.
 *
 * Status: `draft` (only its author sees it), `pending` (waiting for a
 * guardian or a steward), `approved` (published), `rejected`. A published
 * pack is shown to the family unless it is flagged. Removed packs are
 * soft-deleted, so a removed starter pack is not seeded again.
 *
 * @property int $id
 * @property string|null $starter_key
 * @property string $title
 * @property string $shelf
 * @property string $cover
 * @property int $seconds
 * @property string|null $description
 * @property int|null $author_id
 * @property string $status
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property bool $starter
 * @property array|null $draft
 * @property string $origin
 * @property string $review_state
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property-read Person|null $author
 * @property-read Collection<int, Question> $questions
 */
class Pack extends Model
{
    use Reviewable, SoftDeletes;

    public const DRAFT = 'draft';

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const STATUSES = [self::DRAFT, self::PENDING, self::APPROVED, self::REJECTED];

    protected $fillable = ['starter_key', 'title', 'shelf', 'cover', 'seconds', 'description', 'author_id', 'status',
        'approved_by', 'approved_at', 'starter', 'draft', 'origin', 'review_state', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return [
            'seconds' => 'integer',
            'starter' => 'boolean',
            'draft' => 'array',
            'approved_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Person, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'author_id');
    }

    /** @return BelongsTo<Person, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'approved_by');
    }

    /**
     * Published and not flagged: what the family sees.
     *
     * @param  Builder<Pack>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::APPROVED)->where('review_state', '!=', self::FLAGGED);
    }

    /**
     * The packs this person may find and play. Stewards also see flagged
     * packs and packs waiting for approval; nobody else does.
     *
     * @param  Builder<Pack>  $query
     */
    public function scopeVisibleTo(Builder $query, Person $person): void
    {
        if ($person->isSteward()) {
            $query->whereIn('status', [self::APPROVED, self::PENDING]);
        } else {
            $query->published();
        }
    }

    public function isVisibleTo(Person $person): bool
    {
        return static::query()->visibleTo($person)->whereKey($this->getKey())->exists();
    }

    public function isPublished(): bool
    {
        return $this->status === self::APPROVED && ! $this->isFlagged() && ! $this->trashed();
    }

    /** Who may change it in the Studio: its author, while it is not a starter pack, and stewards. */
    public function isEditableBy(Person $person): bool
    {
        return $person->isSteward() || (! $this->starter && $this->author_id === $person->id);
    }

    /** Who may approve it while it waits: a steward, or the guardian of the child who wrote it (unless a steward must). */
    public function isApprovableBy(Person $person): bool
    {
        if ($this->status !== self::PENDING) {
            return false;
        }
        if ($person->isSteward()) {
            return true;
        }
        $author = $this->author;

        return $author !== null && $author->isChild() && $author->guardian_id === $person->id
            && ! self::needsSteward($this->shelf);
    }

    /** With the steward setting on, Bible and Message packs wait for a steward. */
    public static function needsSteward(string $shelf): bool
    {
        return in_array($shelf, ['bible', 'message'], true) && app(Settings::class)->approvalRequired();
    }

    /** The questions this person may see: flagged questions are for stewards only. */
    public function questionsFor(Person $person): Collection
    {
        return $this->questions()->with('sermon')
            ->when(! $person->isSteward(), fn ($q) => $q->where('review_state', '!=', self::FLAGGED))
            ->get();
    }
}
