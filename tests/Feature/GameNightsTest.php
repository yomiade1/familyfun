<?php

use App\Live\LiveGames;
use App\Models\GameNight;
use App\Models\Home;
use App\Models\LiveGame;
use App\Models\Pack;
use App\Models\Person;
use App\Support\GameNights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/*
 * Milestone 7: game nights across time zones. The clock is fixed in these
 * tests; homes are in Lagos, London, New York and Vancouver.
 */

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-03-20 12:00:00', 'UTC'));
    $this->steward = completeSetup(['timezone' => 'Africa/Lagos']);
    $this->homes = [];
    foreach ([
        ['Lagos home', 'Lagos', 'Africa/Lagos', 6.45, 3.4],
        ['London home', 'London', 'Europe/London', 51.51, -0.13],
        ['New York home', 'New York', 'America/New_York', 40.71, -74.01],
        ['Vancouver home', 'Vancouver', 'America/Vancouver', 49.28, -123.12],
    ] as $i => [$name, $city, $tz, $lat, $lon]) {
        $this->homes[$city] = Home::factory()->create(['name' => $name, 'city' => $city, 'timezone' => $tz, 'latitude' => $lat, 'longitude' => $lon, 'sort_order' => $i]);
    }
    $this->london = Person::factory()->create(['name' => 'Bola', 'home_id' => $this->homes['London']->id]);
    $this->newYork = Person::factory()->create(['name' => 'Chidi', 'home_id' => $this->homes['New York']->id]);
    $this->nights = app(GameNights::class);
});

afterEach(fn () => Carbon::setTestNow());

/** A published Learning pack of three questions. */
function nightPack(string $title = 'Capitals'): Pack
{
    $pack = Pack::query()->create([
        'title' => $title, 'shelf' => 'learning', 'cover' => '🌍', 'seconds' => 15, 'status' => Pack::APPROVED,
        'origin' => 'family', 'review_state' => 'unreviewed', 'approved_at' => now(),
    ]);
    foreach (range(1, 3) as $i) {
        $pack->questions()->create(['text' => "Question $i?", 'answers' => ['A', 'B'], 'correct' => 1, 'sort_order' => $i]);
    }

    return $pack;
}

/** The times the Home card shows, home by home: ["London home" => "Sat 6:00 PM", ...]. */
function homeTimes(string $html): array
{
    preg_match('#<ul class="zones" id="night-zones">(.*?)</ul>#s', $html, $m);
    preg_match_all('#<li><b>(.*?)</b>\s*(.*?)</li>#s', $m[1] ?? '', $rows, PREG_SET_ORDER);

    return collect($rows)->mapWithKeys(fn ($r) => [html_entity_decode($r[1]) => trim($r[2])])->all();
}

// ---- Time zones ------------------------------------------------------------------

it('turns the creator’s own local time into one instant, shown in every home', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Quiz night', 'date' => '2026-03-21', 'time' => '18:00'])->assertRedirect('/home');

    $night = GameNight::query()->sole();
    expect($night->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-03-21 18:00')
        ->and($night->timezone)->toBe('Europe/London')
        ->and($night->created_by)->toBe($this->london->id);

    // Another person, in New York, sees it in their own time.
    $html = $this->actingAs($this->newYork)->get('/home')->assertOk()->getContent();
    expect(homeTimes($html))->toBe([
        'Lagos home' => 'Sat 7:00 PM', 'London home' => 'Sat 6:00 PM', 'New York home' => 'Sat 2:00 PM', 'Vancouver home' => 'Sat 11:00 AM',
    ]);
    expect($html)->toContain('Your time: Saturday 21 March, 2:00 PM')->toContain('Quiz night');
});

it('keeps a weekly night at its local time across the spring daylight-saving change', function () {
    // Saturday 28 March 2026, 6 pm in London (still GMT); Britain moves to BST the next morning.
    $this->actingAs($this->london)->post('/nights', ['title' => 'Weekly quiz', 'date' => '2026-03-28', 'time' => '18:00', 'weekly' => '1'])->assertRedirect();

    Carbon::setTestNow(Carbon::parse('2026-03-27 12:00', 'UTC'));
    expect(homeTimes($this->actingAs($this->newYork)->get('/home')->getContent()))->toBe([
        'Lagos home' => 'Sat 7:00 PM', 'London home' => 'Sat 6:00 PM', 'New York home' => 'Sat 2:00 PM', 'Vancouver home' => 'Sat 11:00 AM',
    ]);

    // The week after: still 6 pm in London, which is now an hour earlier everywhere else.
    Carbon::setTestNow(Carbon::parse('2026-03-29 12:00', 'UTC'));
    $night = GameNight::query()->sole();
    expect($night->occurrence()->format('Y-m-d H:i'))->toBe('2026-04-04 17:00');
    expect(homeTimes($this->actingAs($this->newYork)->get('/home')->getContent()))->toBe([
        'Lagos home' => 'Sat 6:00 PM', 'London home' => 'Sat 6:00 PM', 'New York home' => 'Sat 1:00 PM', 'Vancouver home' => 'Sat 10:00 AM',
    ]);
});

it('keeps a weekly night at its local time across the autumn changes, which differ by a week', function () {
    // 1 pm in New York on Saturday 25 October 2025. Britain left BST on 26 October, America left EDT on 2 November.
    // (2025, not 2026: from November 2026 the time zone database keeps British Columbia on UTC-7 all year.)
    Carbon::setTestNow(Carbon::parse('2025-10-20 12:00', 'UTC'));
    $this->actingAs($this->newYork)->post('/nights', ['title' => 'Autumn quiz', 'date' => '2025-10-25', 'time' => '13:00', 'weekly' => '1'])->assertRedirect();
    $night = GameNight::query()->sole();

    $expect = [
        '2025-10-22 12:00' => ['2025-10-25 17:00', ['Lagos home' => 'Sat 6:00 PM', 'London home' => 'Sat 6:00 PM', 'New York home' => 'Sat 1:00 PM', 'Vancouver home' => 'Sat 10:00 AM']],
        '2025-10-27 12:00' => ['2025-11-01 17:00', ['Lagos home' => 'Sat 6:00 PM', 'London home' => 'Sat 5:00 PM', 'New York home' => 'Sat 1:00 PM', 'Vancouver home' => 'Sat 10:00 AM']],
        '2025-11-03 12:00' => ['2025-11-08 18:00', ['Lagos home' => 'Sat 7:00 PM', 'London home' => 'Sat 6:00 PM', 'New York home' => 'Sat 1:00 PM', 'Vancouver home' => 'Sat 10:00 AM']],
    ];
    foreach ($expect as $now => [$utc, $times]) {
        Carbon::setTestNow(Carbon::parse($now, 'UTC'));
        expect($night->fresh()->occurrence()->format('Y-m-d H:i'))->toBe($utc);
        expect(homeTimes($this->actingAs($this->london)->get('/home')->getContent()))->toBe($times);
    }
});

it('moves a time skipped by the clocks going forward, as clocks do', function () {
    // 1:30 am on 29 March 2026 does not exist in London; it is 2:30 am BST, 1:30 UTC.
    expect($this->nights->instant('2026-03-29', '01:30', 'Europe/London')->format('Y-m-d H:i'))->toBe('2026-03-29 01:30')
        ->and($this->nights->instant('2026-03-29', '03:30', 'Europe/London')->format('Y-m-d H:i'))->toBe('2026-03-29 02:30')
        ->and($this->nights->instant('2026-02-30', '18:00', 'Europe/London'))->toBeNull()
        ->and($this->nights->instant('2026-03-29', '25:00', 'Europe/London'))->toBeNull()
        ->and($this->nights->instant('2026-03-29', '18:00', 'Mars/Olympus'))->toBeNull();
});

it('counts down to the next night from a fixed clock', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Soon', 'date' => '2026-03-22', 'time' => '15:30']);
    // From 12:00 UTC on 20 March to 15:30 UTC on 22 March: 2 days, 3 hours, 30 minutes.
    $html = $this->actingAs($this->newYork)->get('/home')->getContent();
    expect($html)->toMatch('#data-cd="0">02</b>#')->toMatch('#data-cd="1">03</b>#')->toMatch('#data-cd="2">30</b>#')->toMatch('#data-cd="3">00</b>#')
        ->toContain('data-to="'.(Carbon::parse('2026-03-22 15:30', 'UTC')->getTimestamp() * 1000).'"');
});

it('shows each home’s time before saving, and warns when it is between 10 pm and 7 am anywhere', function () {
    // 9 pm in London is 10 pm in Lagos: late there.
    $json = $this->actingAs($this->london)->getJson('/nights/times?date=2026-03-21&time=21:00')->assertOk()->json('html');
    expect($json)->toContain('Lagos home')->toContain('Sat 10:00 PM')->toContain('This is between 10 pm and 7 am in Lagos home.')
        ->and(substr_count($json, 'class="late"'))->toBe(1);

    // 6 pm in London is a good hour everywhere.
    $json = $this->actingAs($this->london)->getJson('/nights/times?date=2026-03-21&time=18:00')->json('html');
    expect($json)->toContain('A good hour in every home.')->not->toContain('class="late"');

    // 6 am in London is late in New York and Vancouver.
    $json = $this->actingAs($this->london)->getJson('/nights/times?date=2026-03-21&time=06:00')->json('html');
    expect($json)->toContain('This is between 10 pm and 7 am in London home, New York home, Vancouver home.');

    // Without the page script: "Check the times" shows them on the form, and saves nothing.
    $this->actingAs($this->london)->post('/nights', ['title' => 'Late', 'date' => '2026-03-21', 'time' => '21:00', 'check' => '1'])
        ->assertOk()->assertSee('This is between 10 pm and 7 am in Lagos home.')->assertSee('value="Late"', false);
    expect(GameNight::query()->count())->toBe(0);

    // A warning does not stop saving.
    $this->actingAs($this->london)->post('/nights', ['title' => 'Late', 'date' => '2026-03-21', 'time' => '21:00'])->assertRedirect('/home');
    expect(GameNight::query()->count())->toBe(1);
});

it('uses the family time zone for someone with no home', function () {
    $this->actingAs($this->steward)->get('/nights/new')->assertOk()->assertSee('Africa/Lagos');
    $this->actingAs($this->steward)->post('/nights', ['title' => 'Lagos time', 'date' => '2026-03-21', 'time' => '18:00']);
    expect(GameNight::query()->sole()->starts_at->utc()->format('H:i'))->toBe('17:00');
});

// ---- Planning --------------------------------------------------------------------

it('lets grown-ups plan a game night, and not children', function () {
    $child = Person::factory()->child($this->london)->create();
    $this->actingAs($child)->get('/nights/new')->assertForbidden();
    $this->actingAs($child)->post('/nights', ['title' => 'Mine', 'date' => '2026-03-21', 'time' => '18:00'])->assertForbidden();
    expect(GameNight::query()->count())->toBe(0);

    // Children still see the plan, in their own time.
    $this->actingAs($this->london)->post('/nights', ['title' => 'For everyone', 'date' => '2026-03-21', 'time' => '18:00']);
    $this->actingAs($child)->get('/home')->assertOk()->assertSee('For everyone');
    $this->actingAs($child)->get('/nights')->assertOk()->assertSee('For everyone');
});

it('checks the name, a real time still to come, and the quiz', function () {
    $flagged = nightPack('Flagged');
    $flagged->update(['review_state' => Pack::FLAGGED]);

    $this->actingAs($this->london)->post('/nights', ['title' => '', 'date' => '2026-03-21', 'time' => '18:00'])->assertOk()->assertSee('Please give the game night a name.');
    $this->actingAs($this->london)->post('/nights', ['title' => str_repeat('a', 81), 'date' => '2026-03-21', 'time' => '18:00'])->assertSee('Please keep the name to 80 characters.');
    $this->actingAs($this->london)->post('/nights', ['title' => 'Past', 'date' => '2026-03-19', 'time' => '18:00'])->assertSee('Please choose a time that is still to come.');
    $this->actingAs($this->london)->post('/nights', ['title' => 'Bad', 'date' => '2026-13-01', 'time' => '18:00'])->assertSee('Please choose a real date and time.');
    $this->actingAs($this->london)->post('/nights', ['title' => 'Flagged quiz', 'date' => '2026-03-21', 'time' => '18:00', 'pack' => $flagged->id])->assertSee('Please choose a quiz from the list.');
    expect(GameNight::query()->count())->toBe(0);

    $pack = nightPack();
    $this->actingAs($this->london)->post('/nights', ['title' => 'With a quiz', 'date' => '2026-03-21', 'time' => '18:00', 'pack' => $pack->id])->assertRedirect('/home');
    expect(GameNight::query()->sole()->pack_id)->toBe($pack->id);
    $this->actingAs($this->newYork)->get('/home')->assertSee('Quiz: 🌍 Capitals');
});

it('lets its creator and stewards change or remove a night, and nobody else', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Mine', 'date' => '2026-03-21', 'time' => '18:00']);
    $night = GameNight::query()->sole();

    $this->actingAs($this->newYork)->get("/nights/{$night->id}/edit")->assertForbidden();
    $this->actingAs($this->newYork)->put("/nights/{$night->id}", ['title' => 'Theirs', 'date' => '2026-03-21', 'time' => '18:00'])->assertForbidden();
    $this->actingAs($this->newYork)->delete("/nights/{$night->id}")->assertForbidden();

    // The form is filled in the editor's own time zone.
    $this->actingAs($this->london)->get("/nights/{$night->id}/edit")->assertOk()->assertSee('value="18:00"', false)->assertSee('value="2026-03-21"', false);
    $this->actingAs($this->steward)->get("/nights/{$night->id}/edit")->assertOk()->assertSee('value="19:00"', false);

    $this->actingAs($this->london)->put("/nights/{$night->id}", ['title' => 'Moved', 'date' => '2026-03-22', 'time' => '17:00'])->assertRedirect('/home');
    expect($night->fresh()->title)->toBe('Moved')->and($night->fresh()->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-03-22 17:00');

    $this->actingAs($this->steward)->delete("/nights/{$night->id}")->assertRedirect('/nights');
    expect(GameNight::query()->count())->toBe(0);
});

it('stops showing a one-off night two hours after it starts', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Once only', 'date' => '2026-03-21', 'time' => '18:00']);
    Carbon::setTestNow(Carbon::parse('2026-03-21 19:00', 'UTC'));
    $this->actingAs($this->newYork)->get('/home')->assertSee('Once only')->assertSee('On now');
    Carbon::setTestNow(Carbon::parse('2026-03-21 20:00', 'UTC'));
    $this->actingAs($this->newYork)->get('/home')->assertDontSee('Once only');
});

// ---- Remind me, the banner and the lobby -------------------------------------------

it('downloads a calendar file and remembers the reminder', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Quiz, night; fun', 'date' => '2026-03-21', 'time' => '18:00']);
    $night = GameNight::query()->sole();

    $response = $this->actingAs($this->newYork)->post("/nights/{$night->id}/remind")->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
    expect($response->headers->get('Content-Disposition'))->toContain('attachment; filename="quiz-night-fun.ics"');
    $ics = $response->getContent();
    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\n")->toContain("DTSTART:20260321T180000Z\r\n")
        ->toContain('SUMMARY:Quiz\, night\; fun')->toContain("TRIGGER:-PT1H\r\n")->toContain("END:VCALENDAR\r\n")
        ->not->toContain('RRULE');
    foreach (explode("\r\n", rtrim($ics)) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75);
    }
    expect($night->reminded()->pluck('people.id')->all())->toBe([$this->newYork->id]);

    // Asked again: still one reminder. From the page script, no file comes back.
    $this->actingAs($this->newYork)->postJson("/nights/{$night->id}/remind")->assertOk()
        ->assertExactJson(['reminded' => true, 'calendar' => "/nights/{$night->id}/calendar"]);
    expect($night->reminded()->count())->toBe(1);
    $this->actingAs($this->newYork)->get('/home')->assertSee('Stop reminding me');

    $this->actingAs($this->newYork)->delete("/nights/{$night->id}/remind")->assertRedirect();
    expect($night->reminded()->count())->toBe(0);
});

it('writes a weekly night’s calendar file in its own time zone, with the zone’s changes', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Weekly', 'date' => '2026-03-28', 'time' => '18:00', 'weekly' => '1']);
    $night = GameNight::query()->sole();
    $ics = $this->actingAs($this->london)->get("/nights/{$night->id}/calendar")->assertOk()->getContent();

    expect($ics)->toContain("RRULE:FREQ=WEEKLY\r\n")->toContain("DTSTART;TZID=Europe/London:20260328T180000\r\n")
        ->toContain("BEGIN:VTIMEZONE\r\nTZID:Europe/London\r\n")
        // Britain's clocks go forward at 1 am GMT on 29 March 2026 and back at 2 am BST on 25 October 2026.
        ->toContain("BEGIN:DAYLIGHT\r\nDTSTART:20260329T010000\r\nTZOFFSETFROM:+0000\r\nTZOFFSETTO:+0100\r\n")
        ->toContain("BEGIN:STANDARD\r\nDTSTART:20261025T020000\r\nTZOFFSETFROM:+0100\r\nTZOFFSETTO:+0000\r\n");
});

it('shows the banner from an hour before to those who asked, and a join button once the host opens the lobby', function () {
    $pack = nightPack();
    $this->actingAs($this->london)->post('/nights', ['title' => 'Big night', 'date' => '2026-03-21', 'time' => '18:00', 'pack' => $pack->id]);
    $night = GameNight::query()->sole();
    $this->actingAs($this->newYork)->post("/nights/{$night->id}/remind");
    $someoneElse = Person::factory()->create();

    // More than an hour before: no banner.
    Carbon::setTestNow(Carbon::parse('2026-03-21 16:59', 'UTC'));
    $this->actingAs($this->newYork)->get('/play')->assertOk()->assertDontSee('id="night-banner"', false);

    // From an hour before: on every family page, counting down; not for someone who did not ask.
    Carbon::setTestNow(Carbon::parse('2026-03-21 17:15', 'UTC'));
    $this->actingAs($this->newYork)->get('/play')->assertSee('id="night-banner"', false)->assertSee('Big night starts in 45 minutes.');
    $this->actingAs($someoneElse)->get('/play')->assertDontSee('id="night-banner"', false);
    // The host has it too, with a way to open the lobby.
    $this->actingAs($this->london)->get('/studio')->assertSee('id="night-banner"', false)->assertSee('action="/nights/'.$night->id.'/host"', false);

    // At the start, before the host opens the lobby: waiting, no code.
    Carbon::setTestNow(Carbon::parse('2026-03-21 18:00', 'UTC'));
    $this->actingAs($this->newYork)->get('/home')->assertSee('Big night has started.')->assertSee('Waiting for the host to open the lobby.');
    $this->actingAs($this->newYork)->getJson("/nights/{$night->id}/lobby")->assertExactJson(['code' => null]);

    // Only the host (or a steward) can open it.
    $this->actingAs($this->newYork)->post("/nights/{$night->id}/host")->assertForbidden();
    $this->actingAs($this->london)->post("/nights/{$night->id}/host")->assertRedirect();
    $game = LiveGame::query()->sole();
    expect($game->game_night_id)->toBe($night->id)->and($game->pack_id)->toBe($pack->id)->and($game->host_id)->toBe($this->london->id);
    // Asked again, the host goes back to the same lobby.
    $this->actingAs($this->london)->post("/nights/{$night->id}/host")->assertRedirect("/live/{$game->code}");
    expect(LiveGame::query()->count())->toBe(1);

    $this->actingAs($this->newYork)->getJson("/nights/{$night->id}/lobby")->assertExactJson(['code' => $game->code]);
    $html = $this->actingAs($this->newYork)->get('/home')->getContent();
    expect($html)->toContain('<input type="hidden" name="code" value="'.$game->code.'"/>')->not->toContain('Waiting for the host');
    $this->actingAs($this->newYork)->post('/live/join', ['code' => $game->code])->assertRedirect("/live/{$game->code}");
});

it('lets the host choose the quiz on the night when none was set', function () {
    $pack = nightPack('Rivers');
    $this->actingAs($this->london)->post('/nights', ['title' => 'Choose later', 'date' => '2026-03-21', 'time' => '18:00']);
    $night = GameNight::query()->sole();

    Carbon::setTestNow(Carbon::parse('2026-03-21 17:30', 'UTC'));
    $this->actingAs($this->london)->get('/home')->assertSee('Choose a quiz')->assertSee('Rivers');
    $this->actingAs($this->london)->post("/nights/{$night->id}/host")->assertRedirect()->assertSessionHas('toast', 'That quiz cannot be played live.');
    $this->actingAs($this->london)->post("/nights/{$night->id}/host", ['pack' => $pack->id])->assertRedirect();
    expect(LiveGame::query()->sole()->pack_id)->toBe($pack->id);
});

it('keeps live games pointing nowhere when their night is removed', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Gone', 'date' => '2026-03-21', 'time' => '18:00', 'pack' => nightPack()->id]);
    $night = GameNight::query()->sole();
    Carbon::setTestNow(Carbon::parse('2026-03-21 18:00', 'UTC'));
    $this->actingAs($this->london)->post("/nights/{$night->id}/host");
    $this->actingAs($this->london)->delete("/nights/{$night->id}");
    expect(LiveGame::query()->sole()->game_night_id)->toBeNull();
});

it('lists the nights on now and to come, soonest first', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Second', 'date' => '2026-03-28', 'time' => '18:00']);
    $this->actingAs($this->london)->post('/nights', ['title' => 'First', 'date' => '2026-03-21', 'time' => '18:00']);
    $html = $this->actingAs($this->newYork)->get('/nights')->assertOk()->getContent();
    expect(strpos($html, 'First'))->toBeLessThan(strpos($html, 'Second'));
    expect($html)->toContain('Hosted by Bola');
});

it('lets anyone who can host a lobby reach it with the live quiz rules', function () {
    // A child cannot open a night's lobby, even one they somehow made.
    $child = Person::factory()->child($this->london)->create();
    $night = GameNight::query()->create(['title' => 'x', 'starts_at' => now()->addMinutes(10), 'timezone' => 'UTC', 'created_by' => $child->id]);
    expect($night->isHostableBy($child))->toBeFalse()->and($night->isHostableBy($this->steward))->toBeTrue();
    expect(app(LiveGames::class)->canHost($this->london, nightPack()))->toBeTrue();
});

it('lists every game night for stewards in the steward screens', function () {
    $this->actingAs($this->london)->post('/nights', ['title' => 'Listed night', 'date' => '2026-03-21', 'time' => '18:00', 'weekly' => '1']);

    $this->actingAs($this->steward)->get('/steward/game-nights')->assertOk()
        ->assertSee('Listed night')->assertSee('Every week')->assertSee('Bola')
        // The next start, in the family's time zone (Lagos).
        ->assertSee('Saturday 21 March, 7:00 PM')
        ->assertSee('/nights/new', false);
    $this->actingAs($this->london)->get('/steward/game-nights')->assertForbidden();
});
