<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A household: a display name, a city label, a place on the globe and the
 * time zone its clock keeps.
 *
 * @property int $id
 * @property string $name
 * @property string $city
 * @property float $latitude
 * @property float $longitude
 * @property string $timezone
 * @property string $roof_colour
 * @property int $sort_order
 * @property bool $active
 */
class Home extends Model
{
    use HasFactory;

    /** Roof colours offered on the steward screens (from the prototype). Names are in lang/en/homes.php. */
    public const ROOFS = [
        'red' => '#d8432a', 'green' => '#17803f', 'plum' => '#a42a86', 'blue' => '#2261c9',
        'violet' => '#7a4bc2', 'brick' => '#c93a22', 'amber' => '#e08a00', 'teal' => '#19a08f',
        'brown' => '#b5651d', 'sea' => '#2f8f9d',
    ];

    protected $fillable = ['name', 'city', 'latitude', 'longitude', 'timezone', 'roof_colour', 'sort_order', 'active'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'sort_order' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** @return HasMany<Person, $this> */
    public function people(): HasMany
    {
        return $this->hasMany(Person::class);
    }

    /** @param  Builder<Home>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /** @param  Builder<Home>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The active homes as places for the globe and clocks: city label, position
     * and time zone. Home names stay private; the landing page is public.
     *
     * @return list<array{name: string, lat: float, lon: float, tz: string}>
     */
    public static function places(): array
    {
        return self::query()->active()->ordered()->get()
            ->map(fn (Home $h) => ['name' => $h->city, 'lat' => $h->latitude, 'lon' => $h->longitude, 'tz' => $h->timezone])
            ->values()->all();
    }
}
