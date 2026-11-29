<?php

namespace App\Models;

use App\Support\Settings;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Someone in the family. Adults and stewards sign in with a PIN on a
 * remembered device; children tap their picture on a device where their
 * guardian is signed in.
 *
 * @property int $id
 * @property string $name
 * @property string $avatar
 * @property string $role
 * @property bool $active
 * @property int|null $home_id
 * @property int|null $guardian_id
 * @property int|null $birth_year
 * @property int $pin_failures
 * @property Carbon|null $locked_until
 * @property-read Home|null $home
 * @property-read Person|null $guardian
 */
class Person extends Authenticatable implements FilamentUser, HasAvatar, HasName
{
    use HasFactory;

    public const STEWARD = 'steward';

    public const ADULT = 'adult';

    public const CHILD = 'child';

    protected $table = 'people';

    public const ROLES = [self::STEWARD, self::ADULT, self::CHILD];

    protected $fillable = ['name', 'avatar', 'role', 'pin_hash', 'active', 'home_id', 'guardian_id', 'birth_year'];

    protected $hidden = ['pin_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'birth_year' => 'integer',
            'pin_failures' => 'integer',
            'locked_until' => 'datetime',
            'data_saver' => 'boolean',
        ];
    }

    /** @return BelongsTo<Home, $this> */
    public function home(): BelongsTo
    {
        return $this->belongsTo(Home::class);
    }

    /** @return BelongsTo<Person, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'guardian_id');
    }

    /** @return HasMany<Person, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Person::class, 'guardian_id')->where('role', self::CHILD);
    }

    /** @return BelongsToMany<Badge, $this> */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class)->withPivot('awarded_at')->withTimestamps();
    }

    /** @return HasMany<Score, $this> */
    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    /** @param  Builder<Person>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /** @param  Builder<Person>  $query */
    public function scopeGrownUps(Builder $query): void
    {
        $query->whereIn('role', [self::STEWARD, self::ADULT]);
    }

    /** Adults and stewards: they sign in with a PIN and can look after children. */
    public function isGrownUp(): bool
    {
        return in_array($this->role, [self::STEWARD, self::ADULT], true);
    }

    public function isChild(): bool
    {
        return $this->role === self::CHILD;
    }

    /**
     * The age this person turns this year, in the family's time zone, when a
     * birth year is set. Only the year is known, so this is the older of the
     * two ages they can be.
     */
    public function age(): ?int
    {
        if (! $this->birth_year) {
            return null;
        }

        return max(0, Carbon::now(app(Settings::class)->timezone())->year - $this->birth_year);
    }

    /** The time zone this person's clock keeps: their home's, or the family's when they have no (active) home. */
    public function timezone(): string
    {
        $home = $this->home;

        return $home && $home->active && Settings::isTimezone($home->timezone) ? $home->timezone : app(Settings::class)->timezone();
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function getAuthPassword(): string
    {
        return (string) $this->pin_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'pin_hash';
    }

    public function isSteward(): bool
    {
        return $this->role === self::STEWARD && $this->active;
    }

    /** The emoji for this person's avatar. */
    public function avatarEmoji(): string
    {
        return config('familyfun.avatars.'.$this->avatar, '🙂');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isSteward();
    }

    /** The avatar as a small inline picture, so nothing is fetched from elsewhere. */
    public function getFilamentAvatarUrl(): ?string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="20" fill="#f3ebdf"/>'
            .'<text x="20" y="27" font-size="22" text-anchor="middle">'.e($this->avatarEmoji()).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }
}
