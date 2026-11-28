<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser remembered for an adult. Read and write these through
 * App\Support\Devices.
 *
 * @property int $id
 * @property int $person_id
 * @property string $token_hash
 */
class Device extends Model
{
    protected $fillable = ['person_id', 'token_hash', 'last_seen_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
