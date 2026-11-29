<?php

namespace App\Models;

use App\Models\Concerns\Reviewable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One question of a pack: two to four answers, one correct, and where it
 * comes from (a Scripture reference, or a sermon, paragraph and quote).
 *
 * @property int $id
 * @property int $pack_id
 * @property string $text
 * @property list<string> $answers
 * @property int $correct
 * @property string|null $ref_scripture
 * @property int|null $sermon_id
 * @property int|null $ref_paragraph
 * @property string|null $quote
 * @property int $sort_order
 * @property string $origin
 * @property string $review_state
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property-read Pack $pack
 * @property-read Sermon|null $sermon
 */
class Question extends Model
{
    use Reviewable, SoftDeletes;

    protected $fillable = ['pack_id', 'text', 'answers', 'correct', 'ref_scripture', 'sermon_id', 'ref_paragraph', 'quote',
        'sort_order', 'origin', 'review_state', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'correct' => 'integer',
            'ref_paragraph' => 'integer',
            'sort_order' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(Pack::class)->withTrashed();
    }

    /** @return BelongsTo<Sermon, $this> */
    public function sermon(): BelongsTo
    {
        return $this->belongsTo(Sermon::class);
    }

    public function hasReference(): bool
    {
        return $this->ref_scripture !== null || $this->sermon_id !== null;
    }
}
