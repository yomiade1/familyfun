<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One numbered paragraph of an installed sermon, stored exactly as the
 * library gives it.
 *
 * @property int $id
 * @property int $sermon_id
 * @property int $number
 * @property string $text
 * @property-read Sermon $sermon
 */
class SermonParagraph extends Model
{
    public $timestamps = false;

    protected $fillable = ['sermon_id', 'number', 'text'];

    protected function casts(): array
    {
        return ['number' => 'integer'];
    }

    /** @return BelongsTo<Sermon, $this> */
    public function sermon(): BelongsTo
    {
        return $this->belongsTo(Sermon::class);
    }
}
