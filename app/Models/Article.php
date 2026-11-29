<?php

namespace App\Models;

use App\Models\Concerns\Reviewable;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A Discover entry (Milestone 10): a short article on one shelf, with its
 * references, an optional picture, an optional time and place, and a linked
 * quiz. Same statuses, review and flags as a pack: `draft` (its author's
 * own), `pending` (waiting for a steward), `approved` (published),
 * `rejected`. Removed articles are soft-deleted, so a removed starter
 * article is not seeded again.
 *
 * @property int $id
 * @property string|null $starter_key
 * @property string $title
 * @property string $shelf
 * @property string $topic
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $ref_scripture
 * @property int|null $sermon_id
 * @property int|null $ref_paragraph
 * @property string|null $quote
 * @property list<array{sermon: string, paragraph: int, quote: string}>|null $passages
 * @property int|null $pack_id
 * @property string|null $image
 * @property int|null $image_width
 * @property int|null $image_height
 * @property string|null $image_alt
 * @property int|null $year
 * @property bool $year_about
 * @property string|null $place
 * @property float|null $lat
 * @property float|null $lon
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
 * @property-read Pack|null $pack
 * @property-read Sermon|null $sermon
 */
class Article extends Model
{
    use Reviewable, SoftDeletes;

    protected $fillable = ['starter_key', 'title', 'shelf', 'topic', 'summary', 'body', 'ref_scripture', 'sermon_id', 'ref_paragraph',
        'quote', 'passages', 'pack_id', 'image', 'image_width', 'image_height', 'image_alt', 'year', 'year_about', 'place', 'lat', 'lon',
        'author_id', 'status', 'approved_by', 'approved_at', 'starter', 'draft', 'origin', 'review_state', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return [
            'passages' => 'array',
            'draft' => 'array',
            'ref_paragraph' => 'integer',
            'year' => 'integer',
            'year_about' => 'boolean',
            'lat' => 'float',
            'lon' => 'float',
            'image_width' => 'integer',
            'image_height' => 'integer',
            'starter' => 'boolean',
            'approved_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Person, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'author_id');
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class);
    }

    /** @return BelongsTo<Sermon, $this> */
    public function sermon(): BelongsTo
    {
        return $this->belongsTo(Sermon::class);
    }

    /**
     * Published and not flagged: what the family sees.
     *
     * @param  Builder<Article>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', Pack::APPROVED)->where('review_state', '!=', self::FLAGGED);
    }

    /**
     * Stewards also see flagged articles and articles waiting for approval.
     *
     * @param  Builder<Article>  $query
     */
    public function scopeVisibleTo(Builder $query, Person $person): void
    {
        if ($person->isSteward()) {
            $query->whereIn('status', [Pack::APPROVED, Pack::PENDING]);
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
        return $this->status === Pack::APPROVED && ! $this->isFlagged() && ! $this->trashed();
    }

    /** Its author, while it is not a starter article, and stewards. */
    public function isEditableBy(Person $person): bool
    {
        return $person->isSteward() || ($person->isGrownUp() && ! $this->starter && $this->author_id === $person->id);
    }

    /** With the steward setting on, family Bible and Message articles wait for a steward. */
    public static function needsSteward(string $shelf): bool
    {
        return in_array($shelf, ['bible', 'message'], true) && app(Settings::class)->approvalRequired();
    }

    /** The year as people read it: "1969", "about 2560 BC". */
    public function when(): ?string
    {
        if ($this->year === null) {
            return null;
        }
        $text = $this->year < 0 ? __('discover.year_bc', ['year' => -$this->year]) : (string) $this->year;

        return $this->year_about ? __('discover.year_about', ['year' => $text]) : $text;
    }

    public function hasPlace(): bool
    {
        return $this->lat !== null && $this->lon !== null && $this->place;
    }
}
