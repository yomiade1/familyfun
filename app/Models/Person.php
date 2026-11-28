<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Someone in the family. Signs in with a PIN (adults and stewards) or by
 * tapping their picture (children, from Milestone 3).
 *
 * @property int $id
 * @property string $name
 * @property string $avatar
 * @property string $role
 * @property bool $active
 */
class Person extends Authenticatable implements FilamentUser, HasAvatar, HasName
{
    use HasFactory;

    public const STEWARD = 'steward';

    public const ADULT = 'adult';

    public const CHILD = 'child';

    protected $table = 'people';

    protected $fillable = ['name', 'avatar', 'role', 'pin_hash', 'active'];

    protected $hidden = ['pin_hash', 'remember_token'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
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
