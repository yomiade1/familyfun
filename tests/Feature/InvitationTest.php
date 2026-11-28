<?php

use App\Models\Device;
use App\Models\Invitation;
use App\Models\Person;
use App\Support\Devices;
use App\Support\Invitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->steward = completeSetup();
    $this->adult = Person::factory()->create(['name' => 'Uncle Tunde', 'avatar' => 'lion', 'pin_hash' => null]);
});

function tokenFrom(string $url): string
{
    return basename(parse_url($url, PHP_URL_PATH));
}

it('makes a single-use link that lasts 14 days and stores only its hash', function () {
    $url = app(Invitations::class)->create($this->adult, $this->steward);
    $token = tokenFrom($url);

    expect($url)->toStartWith(url('/invite/'));
    $invitation = Invitation::query()->sole();
    expect($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->token_hash)->not->toContain($token)
        ->and($invitation->expires_at->diffInDays(now()->addDays(14)) < 1)->toBeTrue()
        ->and($invitation->created_by)->toBe($this->steward->id);
});

it('lets the adult choose a picture and a PIN, then signs them in on Home and remembers the browser', function () {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));

    $this->get("/invite/$token")->assertOk()
        ->assertSee('Welcome, Uncle Tunde')
        ->assertSee('name="avatar"', false)
        ->assertSee('name="pin"', false);

    $response = $this->post("/invite/$token", ['avatar' => 'owl', 'pin' => '4321', 'pin_confirmation' => '4321']);
    $response->assertRedirect('/home')->assertCookie(Devices::COOKIE);

    $this->assertAuthenticatedAs($this->adult);
    $this->adult->refresh();
    expect($this->adult->avatar)->toBe('owl')
        ->and(Hash::check('4321', $this->adult->pin_hash))->toBeTrue()
        ->and(Device::query()->where('person_id', $this->adult->id)->count())->toBe(1)
        ->and(Invitation::query()->sole()->used_at)->not->toBeNull();

    $this->get('/home')->assertOk()->assertSee('Uncle Tunde')->assertSee('Welcome, Uncle Tunde! You are in.');
});

it('does not use up the link when it is only opened, for example by a chat app preview', function () {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));

    $this->get("/invite/$token")->assertOk();
    $this->get("/invite/$token")->assertOk();

    expect(Invitation::query()->sole()->used_at)->toBeNull();
    $this->assertGuest();
});

it('checks the PIN chosen with the link', function (array $data, string $error) {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));

    $this->from("/invite/$token")->post("/invite/$token", $data + ['avatar' => 'owl'])
        ->assertRedirect("/invite/$token")->assertSessionHasErrors($error);

    expect(Invitation::query()->sole()->used_at)->toBeNull();
    $this->assertGuest();
})->with([
    'too short' => [['pin' => '12', 'pin_confirmation' => '12'], 'pin'],
    'letters' => [['pin' => 'abcd', 'pin_confirmation' => 'abcd'], 'pin'],
    'not matching' => [['pin' => '1234', 'pin_confirmation' => '1235'], 'pin'],
    'bad picture' => [['pin' => '1234', 'pin_confirmation' => '1234', 'avatar' => 'dragon'], 'avatar'],
]);

it('shows a friendly page and gives no access for a used link', function () {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));
    $this->post("/invite/$token", ['avatar' => 'owl', 'pin' => '4321', 'pin_confirmation' => '4321']);
    $this->post('/sign-out');
    $this->assertGuest();

    $this->get("/invite/$token")->assertStatus(410)->assertSee('This link cannot be used')->assertDontSee('name="pin"', false);
    $this->post("/invite/$token", ['avatar' => 'fox', 'pin' => '9999', 'pin_confirmation' => '9999'])
        ->assertStatus(410)->assertSee('This link cannot be used');

    $this->assertGuest();
    expect(Hash::check('4321', $this->adult->refresh()->pin_hash))->toBeTrue();
});

it('shows a friendly page and gives no access for an expired link', function () {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));
    $this->travel(14)->days();
    $this->travel(1)->minutes();

    $this->get("/invite/$token")->assertStatus(410)->assertSee('This link cannot be used');
    $this->post("/invite/$token", ['avatar' => 'fox', 'pin' => '9999', 'pin_confirmation' => '9999'])->assertStatus(410);
    $this->assertGuest();
});

it('still works on the last day', function () {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));
    $this->travel(14)->days();
    $this->travel(-1)->minutes();

    $this->get("/invite/$token")->assertOk();
});

it('shows the same friendly page for an unknown link', function () {
    $this->get('/invite/'.str_repeat('a', 48))->assertNotFound()->assertSee('This link cannot be used');
    $this->get('/invite/short')->assertNotFound()->assertSee('This link cannot be used');
    $this->assertGuest();
});

it('stops an older link working when a new one is made', function () {
    $old = tokenFrom(app(Invitations::class)->create($this->adult));
    $new = tokenFrom(app(Invitations::class)->create($this->adult));

    $this->get("/invite/$old")->assertNotFound();
    $this->get("/invite/$new")->assertOk();
});

it('resets a forgotten PIN with a new link, and lifts a lockout', function () {
    $this->adult->forceFill(['pin_hash' => Hash::make('1111'), 'locked_until' => now()->addMinutes(10)])->save();
    $token = tokenFrom(app(Invitations::class)->create($this->adult, $this->steward));

    expect(Hash::check('1111', $this->adult->refresh()->pin_hash))->toBeTrue();

    $this->post("/invite/$token", ['avatar' => 'lion', 'pin' => '2222', 'pin_confirmation' => '2222'])->assertRedirect('/home');
    $this->adult->refresh();
    expect(Hash::check('2222', $this->adult->pin_hash))->toBeTrue()
        ->and($this->adult->locked_until)->toBeNull();
});

it('gives no access through a link for someone deactivated', function () {
    $token = tokenFrom(app(Invitations::class)->create($this->adult));
    $this->adult->update(['active' => false]);

    $this->get("/invite/$token")->assertStatus(410);
    $this->post("/invite/$token", ['avatar' => 'lion', 'pin' => '2222', 'pin_confirmation' => '2222'])->assertStatus(410);
    $this->assertGuest();
});

it('makes links for adults and stewards only', function () {
    $child = Person::factory()->child($this->adult)->create();

    expect(fn () => app(Invitations::class)->create($child))->toThrow(InvalidArgumentException::class);
    expect(app(Invitations::class)->create($this->steward))->toStartWith(url('/invite/'));
});

it('limits how often links can be tried from one address', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->get('/invite/'.str_repeat((string) ($i % 10), 48))->assertNotFound();
    }
    $this->get('/invite/'.str_repeat('z', 48))->assertStatus(429);
});
