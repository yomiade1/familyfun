<?php

use App\Models\Home;
use App\Models\Note;
use App\Models\Person;
use App\Support\Moments;
use App\Support\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/*
 * Milestone 9: the Village. Houses from homes, who is there and where they
 * walk (steps at most four a second), knocks, notes (children only choose
 * ready-made phrases), each home's inbox, the unread mark on Home, and a
 * steward removing notes.
 */

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-29 12:00:00', 'UTC'));
    $this->steward = completeSetup();
    $this->lagos = Home::factory()->create(['name' => 'Lagos house', 'city' => 'Lagos', 'timezone' => 'Africa/Lagos', 'sort_order' => 1]);
    $this->london = Home::factory()->create(['name' => 'London house', 'city' => 'London', 'timezone' => 'Europe/London', 'sort_order' => 2]);
    $this->bola = Person::factory()->create(['name' => 'Bola', 'home_id' => $this->lagos->id]);
    $this->chidi = Person::factory()->create(['name' => 'Chidi', 'home_id' => $this->london->id]);
    $this->dayo = Person::factory()->create(['name' => 'Dayo', 'home_id' => $this->london->id]);
    $this->kid = Person::factory()->child($this->bola)->create(['name' => 'Tobi', 'home_id' => $this->lagos->id]);
});

afterEach(fn () => Carbon::setTestNow());

function villageBoot(string $html): array
{
    preg_match('#<script type="application/json" id="ff-village">(.*?)</script>#s', $html, $m);

    return json_decode($m[1], true);
}

it('draws a house for every active home, with its people, and lists every place', function () {
    Home::factory()->create(['name' => 'Closed house', 'active' => false]);
    $res = $this->actingAs($this->bola)->get('/village')->assertOk()
        ->assertSee('Walk over and say hello')
        ->assertSee('Game Hall')
        ->assertSee('Lagos house')->assertSee('London house')
        ->assertDontSee('Closed house')
        ->assertDontSee('Coming soon')
        ->assertSee('aria-label="Knock at London house"', false)
        ->assertSee('href="/village/note/'.$this->london->id.'"', false);
    $boot = villageBoot($res->getContent());
    expect(collect($boot['homes'])->pluck('name')->all())->toBe(['Lagos house', 'London house'])
        ->and($boot['homes'][1]['people'])->toBe(['Chidi', 'Dayo'])
        ->and($boot['me'])->toBe($this->bola->id)
        ->and($boot['myHome'])->toBe($this->lagos->id)
        ->and(collect($boot['people'])->pluck(1)->all())->toContain('Tobi', 'Auntie Ada');
});

it('works with no homes at all', function () {
    Home::query()->update(['active' => false]);
    $this->actingAs($this->steward)->get('/village')->assertOk()->assertSee('the Game Hall stands on its own');
});

it('is for the signed-in family only', function () {
    $this->get('/village')->assertRedirect();
    $this->get('/village/inbox')->assertRedirect();
    $this->postJson('/village/here')->assertUnauthorized();
    $this->postJson('/village/notes', ['home' => $this->lagos->id, 'text' => 'Hi'])->assertUnauthorized();
    expect(Note::query()->count())->toBe(0);
});

it('knows who is in the Village and forgets them after 25 seconds or when they leave', function () {
    $this->actingAs($this->bola)->postJson('/village/here', ['x' => 300, 'y' => 200])->assertOk()
        ->assertJson(['here' => [[$this->bola->id, 300, 200]]]);
    $this->actingAs($this->chidi)->postJson('/village/here')->assertOk()
        ->assertJson(['here' => [[$this->bola->id, 300, 200], [$this->chidi->id, null, null]]]);

    Carbon::setTestNow(now()->addSeconds(26));
    $this->actingAs($this->chidi)->postJson('/village/here')->assertJson(['here' => [[$this->chidi->id, null, null]]]);

    $this->actingAs($this->chidi)->postJson('/village/leave')->assertOk();
    expect(app(Village::class)->presentIds())->toBe([]);
});

it('passes steps on at most four times a second for each person', function () {
    $village = app(Village::class);
    $sent = 0;
    // Ten steps over one second, one every 100 ms.
    for ($i = 0; $i < 10; $i++) {
        $res = $this->actingAs($this->bola)->postJson('/village/move', ['x' => 100 + $i, 'y' => 100])->assertOk();
        $sent += $res->json('sent') ? 1 : 0;
        Carbon::setTestNow(now()->addMilliseconds(100));
    }
    expect($sent)->toBeLessThanOrEqual(4)->toBeGreaterThanOrEqual(3);
    // Someone else's steps are counted on their own.
    expect($village->move($this->chidi, 10, 10))->toBeTrue();
    // Where they stand is kept, and they count as here.
    expect($village->present()->firstWhere(0, $this->chidi->id))->toBe([$this->chidi->id, 10, 10]);
});

it('refuses steps outside the picture', function (array $step) {
    $this->actingAs($this->bola)->postJson('/village/move', $step)->assertUnprocessable();
})->with([[['x' => -1, 'y' => 5]], [['x' => 5, 'y' => 1001]], [['x' => 'left', 'y' => 5]], [['x' => 5]]]);

it('waves to those of a home in the Village and leaves a marker for the rest', function () {
    $this->actingAs($this->chidi)->postJson('/village/here')->assertOk();   // Chidi is in the Village; Dayo is not

    $this->actingAs($this->bola)->postJson('/village/knock', ['home' => $this->london->id])->assertOk()
        ->assertJson(['residents' => 2, 'waved' => ['Chidi'], 'marker' => true, 'message' => 'Chidi saw your wave 👋 Your knock is waiting for the others.']);

    // The wave reaches Chidi with his next "still here", once.
    $waves = $this->actingAs($this->chidi)->postJson('/village/here')->json('waves');
    expect($waves)->toHaveCount(1)->and($waves[0]['f'])->toBe($this->bola->id)->and($waves[0]['h'])->toBe($this->london->id);
    $this->actingAs($this->chidi)->postJson('/village/here', ['w' => $waves[0]['n']])->assertJson(['waves' => []]);
    // Dayo is not waved to.
    $this->actingAs($this->dayo)->postJson('/village/here')->assertJson(['waves' => []]);

    // The marker: one knock note at the London house, freshened by a second knock.
    $this->actingAs($this->bola)->postJson('/village/knock', ['home' => $this->london->id])->assertOk();
    $knocks = Note::query()->where('kind', Note::KNOCK)->get();
    expect($knocks)->toHaveCount(1)->and($knocks[0]->home_id)->toBe($this->london->id)->and($knocks[0]->from_id)->toBe($this->bola->id);
});

it('says so when nobody is in, or nobody else lives there', function () {
    $this->actingAs($this->bola)->postJson('/village/knock', ['home' => $this->london->id])
        ->assertJson(['waved' => [], 'marker' => true, 'message' => 'Nobody from London house is in the Village just now. Your knock will be waiting for them.']);

    $alone = Home::factory()->create(['name' => 'Empty house']);
    $this->actingAs($this->bola)->postJson('/village/knock', ['home' => $alone->id])
        ->assertJson(['residents' => 0, 'marker' => false, 'message' => 'Nobody else lives at Empty house.']);
    $this->actingAs($this->bola)->postJson('/village/knock', ['home' => 9999])->assertNotFound();
});

it('knocks without the page script too, and says how it went', function () {
    $this->actingAs($this->bola)->from('/village')->post('/village/knock', ['home' => $this->london->id])
        ->assertRedirect('/village')->assertSessionHas('toast');
});

it('lets an adult leave a note of up to 280 characters', function () {
    $this->actingAs($this->bola)->get("/village/note/{$this->london->id}")->assertOk()
        ->assertSee('A note for London house')->assertSee('name="text"', false);

    $this->actingAs($this->bola)->post('/village/notes', ['home' => $this->london->id, 'text' => str_repeat('a', 280)])
        ->assertRedirect('/village')->assertSessionHas('toast', 'Your note is on the door at London house.');
    $this->actingAs($this->bola)->post('/village/notes', ['home' => $this->london->id, 'text' => str_repeat('a', 281)])
        ->assertSessionHasErrors('text');
    $this->actingAs($this->bola)->post('/village/notes', ['home' => $this->london->id, 'text' => '  '])
        ->assertSessionHasErrors('text');
    // An adult may also choose a ready-made phrase.
    $this->actingAs($this->bola)->post('/village/notes', ['home' => $this->london->id, 'phrase' => 'hello'])->assertRedirect('/village');

    $notes = Note::query()->orderBy('id')->get();
    expect($notes)->toHaveCount(2)
        ->and($notes[0]->text)->toBe(str_repeat('a', 280))->and($notes[0]->phrase_key)->toBeNull()
        ->and($notes[1]->text)->toBeNull()->and($notes[1]->phrase_key)->toBe('hello');
});

it('never lets a child send their own words, by form or by any other request', function () {
    $this->actingAs($this->kid)->get("/village/note/{$this->london->id}")->assertOk()
        ->assertDontSee('name="text"', false)->assertSee('Hello! 👋')->assertSee('name="phrase"', false);

    $this->actingAs($this->kid)->post('/village/notes', ['home' => $this->london->id, 'text' => 'my own words'])
        ->assertSessionHasErrors('text');
    $this->actingAs($this->kid)->postJson('/village/notes', ['home' => $this->london->id, 'text' => 'my own words', 'phrase' => 'hello'])
        ->assertUnprocessable()->assertJsonValidationErrors('text');
    $this->actingAs($this->kid)->postJson('/village/notes', ['home' => $this->london->id, 'phrase' => 'Something I typed'])
        ->assertUnprocessable()->assertJsonValidationErrors('phrase');
    $this->actingAs($this->kid)->postJson('/village/notes', ['home' => $this->london->id])
        ->assertUnprocessable()->assertJsonValidationErrors('phrase');
    expect(Note::query()->count())->toBe(0);

    $this->actingAs($this->kid)->post('/village/notes', ['home' => $this->london->id, 'phrase' => 'miss'])->assertRedirect('/village');
    $note = Note::query()->sole();
    expect($note->text)->toBeNull()->and($note->phrase_key)->toBe('miss')->and($note->words())->toBe('I miss you 💛');
});

it('lets a steward change the ready-made phrases', function () {
    $village = app(Village::class);
    $village->savePhrases([['key' => 'hello', 'text' => 'Hi there!'], ['key' => null, 'text' => 'Pray for me 🙏'], ['text' => '   ']]);
    $phrases = $village->phrases();
    expect($phrases)->toHaveCount(2)->and($phrases['hello'])->toBe('Hi there!')->and(array_values($phrases)[1])->toBe('Pray for me 🙏');

    $this->actingAs($this->kid)->get("/village/note/{$this->london->id}")->assertSee('Pray for me 🙏')->assertDontSee('I miss you');
    // A phrase no longer on the list cannot be sent; a note that used one still shows something.
    $this->actingAs($this->kid)->postJson('/village/notes', ['home' => $this->london->id, 'phrase' => 'miss'])->assertUnprocessable();
    $old = Note::query()->create(['from_id' => $this->kid->id, 'home_id' => $this->london->id, 'phrase_key' => 'gone']);
    expect($old->words())->toBe('Left a ready-made note');
});

it('shows a home its notes and knocks, marks them read, and Home shows what is unread', function () {
    Note::query()->create(['from_id' => $this->bola->id, 'home_id' => $this->london->id, 'text' => 'See you on Sunday']);
    Note::query()->create(['from_id' => $this->kid->id, 'home_id' => $this->london->id, 'phrase_key' => 'hello']);
    Note::query()->create(['from_id' => $this->bola->id, 'home_id' => $this->london->id, 'kind' => Note::KNOCK]);
    Note::query()->create(['from_id' => $this->chidi->id, 'home_id' => $this->lagos->id, 'text' => 'For Lagos only']);

    $this->actingAs($this->chidi)->get('/home')->assertSee('3 new notes and knocks at your door')->assertSee('href="/village/inbox"', false);
    $this->actingAs($this->chidi)->get('/village')->assertSee('3 new notes and knocks at your door');
    $this->actingAs($this->bola)->get('/home')->assertSee('One new note or knock at your door');

    $this->actingAs($this->chidi)->get('/village/inbox')->assertOk()
        ->assertSee('Notes for London house')
        ->assertSee('See you on Sunday')->assertSee('Hello! 👋')->assertSee('Knocked on your door')
        ->assertSee('From Tobi')
        ->assertDontSee('For Lagos only')
        ->assertDontSee('>Remove<', false);

    // Read by the house: the mark goes for Dayo too.
    $this->actingAs($this->dayo)->get('/home')->assertDontSee('at your door');
    $this->actingAs($this->chidi)->get('/village/inbox')->assertDontSee('>New<', false);
});

it('tells someone with no home that nothing can be left at their door', function () {
    $this->actingAs($this->steward)->get('/village/inbox')->assertOk()->assertSee('You do not have a home yet');
});

it('lets a steward, and only a steward, remove any note', function () {
    $note = Note::query()->create(['from_id' => $this->bola->id, 'home_id' => $this->london->id, 'text' => 'Oops']);
    $this->actingAs($this->chidi)->delete("/village/notes/{$note->id}")->assertForbidden();
    $this->actingAs($this->kid)->delete("/village/notes/{$note->id}")->assertForbidden();
    expect(Note::query()->count())->toBe(1);

    $this->steward->update(['home_id' => $this->london->id]);
    $this->actingAs($this->steward)->get('/village/inbox')->assertSee('aria-label="Remove the note from Bola"', false);
    $this->actingAs($this->steward)->from('/village/inbox')->delete("/village/notes/{$note->id}")->assertRedirect('/village/inbox');
    expect(Note::query()->count())->toBe(0);
});

it('lists every note for stewards on the steward screens', function () {
    Note::query()->create(['from_id' => $this->bola->id, 'home_id' => $this->london->id, 'text' => 'On the steward list']);
    $this->actingAs($this->steward)->get('/steward/notes')->assertOk()->assertSee('On the steward list')->assertSee('London house');
    $this->actingAs($this->bola)->get('/steward/notes')->assertForbidden();
});

it('puts notes in Family moments without their words', function () {
    Note::query()->create(['from_id' => $this->bola->id, 'home_id' => $this->london->id, 'text' => 'A private word']);
    Note::query()->create(['from_id' => $this->bola->id, 'home_id' => $this->london->id, 'kind' => Note::KNOCK]);
    $texts = app(Moments::class)->recent()->pluck('text')->all();
    expect($texts)->toContain('Bola left a note at London house')
        ->and(implode(' ', $texts))->not->toContain('A private word')
        ->and(collect($texts)->filter(fn ($t) => str_contains($t, 'left a note'))->count())->toBe(1);
});

it('keeps where people stand off their record of changes', function () {
    $before = $this->bola->fresh()->updated_at;
    Carbon::setTestNow(now()->addMinute());
    app(Village::class)->move($this->bola, 50, 60);
    expect($this->bola->fresh()->updated_at->equalTo($before))->toBeTrue()
        ->and(DB::table('people')->where('id', $this->bola->id)->value('village_x'))->toBe(50);
});
