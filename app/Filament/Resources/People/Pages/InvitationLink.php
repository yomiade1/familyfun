<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\People\PersonResource;
use App\Models\Invitation;
use App\Models\Person;
use App\Support\Invitations;
use App\Support\Settings;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Shows a personal link right after it is made, with a copy button and a
 * WhatsApp share link. Only a hash of the link is stored, so this is the only
 * time it can be shown.
 *
 * The link waits in the cache under a random one-time key, for the steward
 * who made it, for at most ten minutes; the key is in the page's address
 * (`?show=`) and the page takes the link out when it shows it. Not the
 * session: other requests from the same browser could overwrite or age it
 * before this page opens.
 */
class InvitationLink extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PersonResource::class;

    protected string $view = 'filament.invitation-link';

    public ?string $link = null;

    public ?string $expires = null;

    /** Keeps a new link for this page and returns the one-time key for its address. */
    public static function hold(Person $person, Person $steward, string $url): string
    {
        $key = Str::random(40);
        Cache::put(self::cacheKey($key), ['person' => $person->id, 'steward' => $steward->id, 'url' => $url], now()->addMinutes(10));

        return $key;
    }

    public static function cacheKey(string $key): string
    {
        return 'ff.invitation-link.'.$key;
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('invite', $this->record);

        // Taken out of the cache, so a reload no longer shows it.
        $key = (string) request()->query('show', '');
        $held = preg_match('/^[A-Za-z0-9]{40}$/', $key) ? Cache::pull(self::cacheKey($key)) : null;
        $this->link = is_array($held) && $held['person'] === $this->record->getKey() && $held['steward'] === auth()->id()
            ? $held['url']
            : null;

        $open = Invitation::query()->open()->where('person_id', $this->record->id)->latest('id')->first();
        $this->expires = $this->link && $open ? $open->expires_at->toFormattedDateString() : null;
        if (! $this->expires) {
            $this->link = null;
        }
    }

    public function getTitle(): string|Htmlable
    {
        return __('people.link.title', ['name' => $this->record->name]);
    }

    protected function getHeaderActions(): array
    {
        return $this->link ? [] : [PersonResource::inviteAction()->label(__('people.link.make'))->record($this->record)];
    }

    public function whatsappUrl(): string
    {
        $text = __('invite.share_text', [
            'family' => app(Settings::class)->familyName(),
            'days' => Invitations::DAYS,
            'url' => $this->link,
        ]);

        return 'https://wa.me/?text='.rawurlencode($text);
    }
}
