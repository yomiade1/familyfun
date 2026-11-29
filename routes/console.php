<?php

use App\Live\LiveGames;
use App\Models\Person;
use App\Support\Invitations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

// The live quiz (Milestone 6). Players' own requests move a game on when
// something is due; this catches a game nobody is asking about (for example,
// when the host has gone and every player is on the socket).
Artisan::command('live:tick', function (LiveGames $live) {
    $live->tickAll();
})->purpose('Move live games on where time is up or the host is away');

// Finished live games, with their players and answers, are removed after 24 hours.
Artisan::command('live:prune', function (LiveGames $live) {
    $this->line(__('live.console.pruned', ['count' => $live->prune()]));
})->purpose('Remove live games that finished more than 24 hours ago');

// The live quiz's load test (docs/LOAD-TEST.md; never run in CI). Makes
// adults with personal links for scripts/live-load-test.mjs, and deactivates
// them again afterwards. Only for a test install.
Artisan::command('live:load-test-people {count=100} {--remove : Deactivate the load-test people}', function (string $count, Invitations $links) {
    $prefix = __('live.console.load_name', ['n' => '']);
    if ($this->option('remove')) {
        $n = Person::query()->where('name', 'like', $prefix.'%')->where('active', true)->update(['active' => false]);
        $this->line(trans_choice('live.console.load_removed', $n, ['count' => $n]));

        return 0;
    }
    $this->line(__('live.console.load_made', ['count' => (int) $count]));
    for ($i = 1; $i <= (int) $count; $i++) {
        $person = Person::query()->create(['name' => __('live.console.load_name', ['n' => str_pad((string) $i, 3, '0', STR_PAD_LEFT)]), 'avatar' => 'owl', 'role' => Person::ADULT, 'active' => true]);
        $this->line($links->create($person));
    }

    return 0;
})->purpose('Make (or remove) people for the live quiz load test');

Schedule::command('live:tick')->everyTenSeconds()->withoutOverlapping();
Schedule::command('live:prune')->hourly()->withoutOverlapping();
