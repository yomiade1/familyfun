<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A catalogue entry in the game library: a classic game page, and from later
 * milestones quizzes and articles. Every game sits on exactly one shelf.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $shelf
 * @property string $type
 * @property int|null $min_age
 * @property string|null $players
 * @property string|null $picture
 * @property string|null $path
 * @property bool $published
 * @property int $sort_order
 */
class Game extends Model
{
    public const SHELVES = ['bible', 'message', 'learning'];

    public const TYPES = ['classic', 'quiz', 'article'];

    /** The ages offered by the Play screen's filter: "the youngest player is at least this old". */
    public const AGE_STEPS = [3, 5, 8, 12];

    protected $fillable = ['slug', 'title', 'description', 'shelf', 'type', 'min_age', 'players', 'picture', 'path', 'published', 'sort_order'];

    protected function casts(): array
    {
        return [
            'min_age' => 'integer',
            'published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The games this person may see: stewards see every game, published or
     * not; everyone else sees published games only; a child with a birth
     * year sees only games at or below their age.
     *
     * @param  Builder<Game>  $query
     */
    public function scopeVisibleTo(Builder $query, Person $person): void
    {
        if (! $person->isSteward()) {
            $query->where('published', true);
        }

        $age = $person->isChild() ? $person->age() : null;
        if ($age !== null) {
            $query->where(fn (Builder $q) => $q->whereNull('min_age')->orWhere('min_age', '<=', $age));
        }
    }

    public function isVisibleTo(Person $person): bool
    {
        return static::query()->visibleTo($person)->whereKey($this->getKey())->exists();
    }

    /** True when the game suits a player of this age (no age given means any age). */
    public function suitsAge(int $age): bool
    {
        return $this->min_age === null || $this->min_age <= $age;
    }

    /** The page the platform's frame shows, for classic games. */
    public function pageUrl(): ?string
    {
        return $this->path ? '/'.ltrim($this->path, '/') : null;
    }
}
