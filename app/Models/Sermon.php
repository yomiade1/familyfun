<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A sermon in the catalogue, seeded from database/data/sermon-library/. Its
 * paragraphs are there only when a steward has installed the library text.
 *
 * @property int $id
 * @property string $code
 * @property string $title
 * @property string|null $date_text
 * @property Carbon|null $date
 * @property string|null $location
 * @property string|null $building
 * @property string|null $file
 */
class Sermon extends Model
{
    protected $fillable = ['code', 'title', 'date_text', 'date', 'location', 'building', 'file'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /** @return HasMany<SermonParagraph, $this> */
    public function paragraphs(): HasMany
    {
        return $this->hasMany(SermonParagraph::class)->orderBy('number');
    }

    /** "65-1127B · Title · date · place", as the pickers and practice mode show it. */
    public function label(): string
    {
        return implode(' · ', array_filter([$this->code, $this->title, $this->date_text, $this->location]));
    }

    /**
     * Searches the catalogue by title, year or code: every word must match
     * the title or the code, and a four-digit word may also be the year.
     *
     * @param  Builder<Sermon>  $query
     */
    public function scopeSearch(Builder $query, string $text): void
    {
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], mb_strtolower($word)).'%';
            $query->where(function (Builder $q) use ($word, $like) {
                $q->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(code) LIKE ?', [$like]);
                if (preg_match('/^(19)?(\d\d)$/', $word, $m)) {
                    $q->orWhere('code', 'like', $m[2].'-%');
                }
            });
        }
    }

    /** The code's own date (YY-MMDD), when it is a real day. */
    public static function dateFromCode(string $code): ?string
    {
        if (! preg_match('/^(\d\d)-(\d\d)(\d\d)/', $code, $m)) {
            return null;
        }
        [$y, $mo, $d] = [1900 + (int) $m[1], (int) $m[2], (int) $m[3]];

        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }
}
