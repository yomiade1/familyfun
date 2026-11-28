<?php

use App\Models\Device;
use App\Models\Person;
use App\Support\Devices;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->steward = completeSetup();
    $this->mum = Person::factory()->create(['name' => 'Mama Bisi', 'avatar' => 'elephant', 'pin_hash' => Hash::make('2580')]);
    $this->child = Person::factory()->child($this->mum)->create(['name' => 'Tobi', 'avatar' => 'rabbit']);
});

it('sends a signed-out visitor on a browser that remembers nobody to the landing page', function () {
    $this->get('/who')->assertRedirect('/');
    $this->get('/home')->assertRedirect('/');
    $this->get('/who/'.$this->mum->id)->assertNotFound();
});

it('shows "Who\'s playing?" with the grown-ups this browser remembers', function () {
    $token = rememberBrowser($this->mum, $this->steward);

    $this->withCookie(Devices::COOKIE, $token)->get('/home')->assertRedirect('/who');
    $this->withCookie(Devices::COOKIE, $token)->get('/who')->assertOk()
        ->assertSee('Who’s playing?')
        ->assertSee('Mama Bisi')
        ->assertSee('Auntie Ada')
        ->assertSee('href="/who/'.$this->mum->id.'"', false)
        // Children appear once their guardian has signed in.
        ->assertDontSee('Tobi');
});

it('signs a grown-up in with the right PIN', function () {
    $token = rememberBrowser($this->mum);

    $this->withCookie(Devices::COOKIE, $token)->get('/who/'.$this->mum->id)->assertOk()->assertSee('Hello, Mama Bisi')->assertSee('name="pin"', false);
    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$this->mum->id, ['pin' => '2580'])->assertRedirect('/home');

    $this->assertAuthenticatedAs($this->mum);
});

it('refuses a wrong PIN and says how many tries are left', function () {
    $token = rememberBrowser($this->mum);

    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$this->mum->id, ['pin' => '1111'])
        ->assertRedirect('/who/'.$this->mum->id)
        ->assertSessionHasErrors(['pin' => 'That PIN is not right. 4 tries left.']);
    $this->assertGuest();
});

it('only signs people in on a browser that remembers them', function () {
    $other = rememberBrowser($this->steward);

    $this->withCookie(Devices::COOKIE, $other)->get('/who/'.$this->mum->id)->assertNotFound();
    $this->withCookie(Devices::COOKIE, $other)->post('/who/'.$this->mum->id, ['pin' => '2580'])->assertNotFound();
    $this->post('/who/'.$this->mum->id, ['pin' => '2580'])->assertNotFound();
    $this->assertGuest();
});

it('locks a person for 15 minutes after five wrong PINs, on every browser', function () {
    $token = rememberBrowser($this->mum);
    $send = fn (string $pin, ?string $t = null) => $this->withCookie(Devices::COOKIE, $t ?? $token)->post('/who/'.$this->mum->id, ['pin' => $pin]);

    foreach ([4, 3, 2, 1] as $left) {
        $send('0000')->assertSessionHasErrors('pin');
    }
    $send('0000')->assertSessionHasErrors(['pin' => 'Too many wrong PINs. Mama Bisi can try again in 15 minutes.']);

    // Locked: even the right PIN is refused, here and on another browser.
    $send('2580')->assertSessionHasErrors(['pin' => 'Too many wrong PINs. Mama Bisi can try again in 15 minutes.']);
    $send('2580', rememberBrowser($this->mum))->assertSessionHasErrors('pin');
    $this->assertGuest();
    $this->withCookie(Devices::COOKIE, $token)->get('/who/'.$this->mum->id)->assertSee('Too many wrong PINs.');

    $this->travel(14)->minutes();
    $send('2580')->assertSessionHasErrors('pin');
    $this->assertGuest();

    $this->travel(2)->minutes();
    $send('2580')->assertRedirect('/home');
    $this->assertAuthenticatedAs($this->mum);
    expect($this->mum->refresh()->pin_failures)->toBe(0);
});

it('starts counting again after a right PIN', function () {
    $token = rememberBrowser($this->mum);
    foreach (range(1, 4) as $i) {
        $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$this->mum->id, ['pin' => '0000']);
    }
    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$this->mum->id, ['pin' => '2580'])->assertRedirect('/home');

    expect($this->mum->refresh()->pin_failures)->toBe(0)->and($this->mum->locked_until)->toBeNull();
});

it('stores PINs only as hashes', function () {
    expect($this->mum->pin_hash)->not->toBe('2580')
        ->and(Hash::info($this->mum->pin_hash)['algoName'])->not->toBe('unknown')
        ->and($this->mum->toArray())->not->toHaveKey('pin_hash');
});

it('limits PIN tries from one address across people', function () {
    $people = Person::factory()->count(5)->create();
    $token = rememberBrowser(...$people);
    $tries = 0;
    foreach ($people as $person) {
        foreach (range(1, 4) as $i) {
            $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$person->id, ['pin' => '0000'])->assertRedirect();
            $tries++;
        }
    }
    expect($tries)->toBe(20);
    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$people[0]->id, ['pin' => '0000'])->assertStatus(429);
});

it('lets a child be chosen with a tap while their guardian is signed in', function () {
    $token = rememberBrowser($this->mum);
    $this->actingAs($this->mum);

    $this->withCookie(Devices::COOKIE, $token)->get('/who')->assertOk()->assertSee('Tobi')->assertSee('action="/who/'.$this->child->id.'"', false);
    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$this->child->id)->assertRedirect('/home');

    $this->assertAuthenticatedAs($this->child);
    $this->get('/home')->assertOk()->assertSee('Tobi');
});

it('lets brothers and sisters hand over to each other, but not to a grown-up without a PIN', function () {
    $sister = Person::factory()->child($this->mum)->create(['name' => 'Ayo']);
    $token = rememberBrowser($this->mum);
    $this->actingAs($this->child);

    $this->withCookie(Devices::COOKIE, $token)->get('/who')->assertSee('Ayo')->assertSee('href="/who/'.$this->mum->id.'"', false);
    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$sister->id)->assertRedirect('/home');
    $this->assertAuthenticatedAs($sister);

    $this->withCookie(Devices::COOKIE, $token)->post('/who/'.$this->mum->id, ['pin' => ''])->assertSessionHasErrors('pin');
    $this->assertAuthenticatedAs($sister);
});

it('does not let anyone else choose a child with a tap', function (string $who) {
    $other = Person::factory()->create();
    $otherChild = Person::factory()->child($other)->create();
    $current = match ($who) {
        'nobody' => null,
        'another adult' => $other,
        'the steward' => $this->steward,
        'another family\'s child' => $otherChild,
    };
    if ($current) {
        $this->actingAs($current);
    }

    $this->post('/who/'.$this->child->id)->assertForbidden();
    if ($current) {
        $this->assertAuthenticatedAs($current);
    } else {
        $this->assertGuest();
    }
})->with(['nobody', 'another adult', 'the steward', 'another family\'s child']);

it('does not let a deactivated child be chosen', function () {
    $this->child->update(['active' => false]);
    $this->actingAs($this->mum);

    $this->post('/who/'.$this->child->id)->assertNotFound();
});

it('signs out on this browser only and goes back to "Who\'s playing?"', function () {
    $token = rememberBrowser($this->mum);
    $this->actingAs($this->mum);

    $this->withCookie(Devices::COOKIE, $token)->post('/sign-out')->assertRedirect('/who');
    $this->assertGuest();
    expect(Device::query()->where('person_id', $this->mum->id)->count())->toBe(1);
    $this->withCookie(Devices::COOKIE, $token)->get('/who')->assertOk()->assertSee('Mama Bisi');
});

it('signs out someone who has been deactivated', function () {
    $this->actingAs($this->mum)->get('/home')->assertOk();
    $this->mum->update(['active' => false]);

    $this->get('/home')->assertRedirect('/');
    $this->assertGuest();
});

it('remembers the browser of the steward who finished setup', function () {
    // Back to a fresh install.
    Person::query()->where('role', Person::CHILD)->delete();
    Person::query()->delete();
    app(Settings::class)->set(['setup_complete' => false]);

    $this->post('/setup', [
        'family_name' => 'The Adeyemi Family', 'accent' => 'sunrise', 'timezone' => 'UTC',
        'name' => 'Ada', 'avatar' => 'owl', 'pin' => '1234', 'pin_confirmation' => '1234',
    ])->assertCookie(Devices::COOKIE);

    expect(Device::query()->count())->toBe(1);
});

it('remembers the browser of someone signed in before Milestone 3 when they open "Who\'s playing?"', function () {
    $this->actingAs($this->steward)->get('/who')->assertOk()->assertSee('Auntie Ada')->assertCookie(Devices::COOKIE);
    expect(Device::query()->where('person_id', $this->steward->id)->count())->toBe(1);
});

it('makes the top-bar picture a way to change who is playing', function () {
    $this->actingAs($this->mum)->get('/home')
        ->assertSee('<a class="me" href="/who" aria-label="Playing as Mama Bisi. Change who’s playing">', false);
});
