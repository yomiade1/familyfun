<?php

use App\Models\Person;
use App\Support\Invitations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recovery: if every steward has lost their devices, the server owner can make
// a personal link for one. Everything else about people is done on screens.
Artisan::command('familyfun:steward-link {id? : The steward\'s number from the list}', function (?string $id = null) {
    $stewards = Person::query()->active()->where('role', Person::STEWARD)->orderBy('id')->get();
    if ($stewards->isEmpty()) {
        $this->error(__('people.console.none'));

        return 1;
    }
    $steward = $id !== null ? $stewards->firstWhere('id', (int) $id) : ($stewards->count() === 1 ? $stewards->first() : null);
    if (! $steward) {
        $this->table([__('people.console.number'), __('people.name')], $stewards->map(fn ($s) => [$s->id, $s->name])->all());
        $this->line(__('people.console.choose'));

        return $id === null ? 0 : 1;
    }
    $this->line(__('people.console.link', ['name' => $steward->name, 'days' => Invitations::DAYS]));
    $this->line(app(Invitations::class)->create($steward));

    return 0;
})->purpose('Make a personal sign-in link for a steward who has lost their devices');
