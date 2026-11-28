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
use Illuminate\Support\Facades\Gate;

/**
 * Shows a personal link right after it is made, with a copy button and a
 * WhatsApp share link. Only a hash of the link is stored, so this is the only
 * time it can be shown.
 */
class InvitationLink extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PersonResource::class;

    protected string $view = 'filament.invitation-link';

    public ?string $link = null;

    public ?string $expires = null;

    public static function sessionKey(Person $person): string
    {
        return 'ff.invitation.'.$person->id;
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('invite', $this->record);

        // Taken out of the session, so a reload no longer shows it.
        $this->link = session()->pull(self::sessionKey($this->record));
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
