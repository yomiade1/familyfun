<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A badge definition. The rule for earning it is in App\Support\Badges,
 * under the same key; its name and rule in words are in lang/en/league.php.
 *
 * @property int $id
 * @property string $key
 * @property string $icon
 * @property int $sort_order
 */
class Badge extends Model
{
    protected $fillable = ['key', 'icon', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return BelongsToMany<Person, $this> */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class)->withPivot('awarded_at')->withTimestamps();
    }

    public function name(): string
    {
        return __("league.badges.{$this->key}.name");
    }

    public function rule(): string
    {
        return __("league.badges.{$this->key}.rule");
    }
}
