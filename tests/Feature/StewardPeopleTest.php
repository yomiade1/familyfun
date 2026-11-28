<?php

use App\Filament\Resources\Homes\Pages\CreateHome;
use App\Filament\Resources\Homes\Pages\EditHome;
use App\Filament\Resources\Homes\Pages\ListHomes;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Models\Device;
use App\Models\Home;
use App\Models\Invitation;
use App\Models\Person;
use App\Support\Invitations;
use App\Support\People;
use App\Support\Places;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->steward = completeSetup();
    $this->actingAs($this->steward);
});

it('shows people and homes only to stewards', function () {
    $this->get('/steward/people')->assertOk()->assertSee('Auntie Ada');
    $this->get('/steward/homes')->assertOk();

    $adult = Person::factory()->create();
    $this->actingAs($adult)->get('/steward/people')->assertForbidden();
    $this->actingAs($adult)->get('/steward/homes')->assertForbidden();
});

it('loads nothing from other hosts on the new steward screens', function () {
    $home = Home::factory()->create();
    $adult = Person::factory()->create();
    foreach (['/steward/people', '/steward/people/create', "/steward/people/{$adult->id}/edit", '/steward/homes', '/steward/homes/create', "/steward/homes/{$home->id}/edit"] as $path) {
        $html = $this->get($path)->assertOk()->getContent();
        preg_match_all('/(?:src)\s*=\s*["\']([^"\']+)["\']/i', $html, $refs);
        foreach ($refs[1] as $ref) {
            expect($ref, $path)->toMatch('#^(/|\#|data:|https?://localhost(:\d+)?/)#i');
        }
        preg_match_all('/<link[^>]+href\s*=\s*["\']([^"\']+)["\']/i', $html, $links);
        foreach ($links[1] as $ref) {
            expect($ref, $path)->toMatch('#^(/|data:|https?://localhost(:\d+)?/)#i');
        }
    }
});

it('adds a home by filling it in from the bundled city list', function () {
    $city = Places::city('vancouver-canada');

    Livewire::test(CreateHome::class)
        ->set('data.fill', 'vancouver-canada')
        ->assertSet('data.city', 'Vancouver')
        ->assertSet('data.latitude', $city['lat'])
        ->assertSet('data.longitude', $city['lon'])
        ->assertSet('data.timezone', 'America/Vancouver')
        ->set('data.name', 'The Okafors in Canada')
        ->set('data.roof_colour', Home::ROOFS['teal'])
        ->call('create')
        ->assertHasNoErrors();

    $home = Home::query()->sole();
    expect($home->name)->toBe('The Okafors in Canada')
        ->and($home->city)->toBe('Vancouver')
        ->and($home->latitude)->toBe(49.28)
        ->and($home->longitude)->toBe(-123.12)
        ->and($home->timezone)->toBe('America/Vancouver')
        ->and($home->active)->toBeTrue();
});

it('adds a home from typed coordinates, after the others', function () {
    Home::factory()->create(['sort_order' => 4]);

    Livewire::test(CreateHome::class)
        ->fillForm([
            'name' => 'Grandma’s house', 'city' => 'Epe', 'latitude' => '6.58', 'longitude' => '3.98',
            'timezone' => 'Africa/Lagos', 'roof_colour' => Home::ROOFS['sea'],
        ])
        ->call('create')
        ->assertHasNoErrors();

    $home = Home::query()->where('city', 'Epe')->sole();
    expect($home->sort_order)->toBe(5)->and($home->latitude)->toBe(6.58);
});

it('rejects a home with a bad position, time zone or colour', function (string $field, mixed $value) {
    Livewire::test(CreateHome::class)
        ->fillForm(['name' => 'Home', 'city' => 'Lagos', 'latitude' => 6, 'longitude' => 3, 'timezone' => 'Africa/Lagos', 'roof_colour' => Home::ROOFS['red']])
        ->set("data.$field", $value)
        ->call('create')
        ->assertHasErrors("data.$field");

    expect(Home::query()->count())->toBe(0);
})->with([
    ['latitude', 91], ['latitude', 'north'], ['longitude', -181], ['timezone', 'Mars/Olympus'],
    ['roof_colour', '#000000'], ['name', ''], ['city', ''],
]);

it('edits and deactivates a home, which then leaves the globe', function () {
    $home = Home::factory()->create(['name' => 'Old', 'city' => 'Lagos']);

    Livewire::test(EditHome::class, ['record' => $home->getRouteKey()])
        ->set('data.name', 'New name')
        ->call('save')
        ->assertHasNoErrors();
    expect($home->refresh()->name)->toBe('New name');
    $this->get('/')->assertSee('"name":"Lagos"', false);

    Livewire::test(ListHomes::class)->callTableAction('toggleActive', $home);
    expect($home->refresh()->active)->toBeFalse();
    $this->get('/')->assertSee('"places":[]', false);

    Livewire::test(ListHomes::class)->callTableAction('toggleActive', $home);
    expect($home->refresh()->active)->toBeTrue();
});

it('shows a map of the whole world on the home form', function () {
    $this->get('/steward/homes/create')->assertOk()
        ->assertSee('viewBox="0 0 360 180"', false)
        ->assertSee(Places::landPath(), false)
        ->assertSee('Tap to set the home’s position');

    $lons = collect(Places::land())->flatMap(fn ($s) => collect($s)->filter(fn ($v, $i) => $i % 2 === 0));
    $lats = collect(Places::land())->flatMap(fn ($s) => collect($s)->filter(fn ($v, $i) => $i % 2 === 1));
    expect($lons->min())->toBe(-180.0)->and($lons->max())->toBe(180.0)
        ->and($lats->min())->toBeLessThan(-46.0)->and($lats->max())->toBeGreaterThan(70.0);
});

it('draws land under every bundled city, so a tap near a city finds it', function () {
    foreach (Places::cities() as $c) {
        expect(Places::onLand($c['lat'], $c['lon'], 1.5), "{$c['name']}, {$c['country']}")->toBeTrue();
    }
    // And the oceans are water.
    foreach ([[0, -150], [-30, -20], [-20, 80], [35, -40], [-50, 170]] as [$lat, $lon]) {
        expect(Places::onLand($lat, $lon), "$lat,$lon")->toBeFalse();
    }
});

it('bundles a list of major cities with real time zones and positions', function () {
    $cities = Places::cities();
    expect(count($cities))->toBeGreaterThan(100);
    foreach ($cities as $c) {
        expect($c['tz'], $c['name'])->toBeIn(timezone_identifiers_list())
            ->and($c['lat'])->toBeGreaterThanOrEqual(-90)->toBeLessThanOrEqual(90)
            ->and($c['lon'])->toBeGreaterThanOrEqual(-180)->toBeLessThanOrEqual(180);
    }
    expect(array_unique(array_column($cities, 'key')))->toHaveCount(count($cities));
    foreach (['Lagos', 'London', 'Vancouver', 'New York', 'Accra', 'Ibadan'] as $name) {
        expect(array_column($cities, 'name'))->toContain($name);
    }
});

it('adds an adult and then makes their personal link, shown once with copy and WhatsApp', function () {
    $home = Home::factory()->create();

    Livewire::test(CreatePerson::class)
        ->fillForm(['name' => 'Uncle Tunde', 'avatar' => 'lion', 'role' => Person::ADULT, 'home_id' => $home->id])
        ->call('create')
        ->assertHasNoErrors();
    $adult = Person::query()->where('name', 'Uncle Tunde')->sole();
    expect($adult->role)->toBe(Person::ADULT)->and($adult->home_id)->toBe($home->id)->and($adult->pin_hash)->toBeNull();

    $page = linkPageFrom(Livewire::test(ListPeople::class)->assertSee('Needs a personal link')->callTableAction('invite', $adult), $adult);

    $html = $this->get($page)->assertOk()
        ->assertSee('Personal link for Uncle Tunde')
        ->assertSee('Copy the link')
        ->assertSee('Share by WhatsApp')
        ->getContent();
    preg_match('#'.preg_quote(url('/invite'), '#').'/[A-Za-z0-9]{48}#', $html, $m);
    $link = $m[0] ?? '';
    expect(Invitation::query()->where('person_id', $adult->id)->sole()->token_hash)->toBe(hash('sha256', basename($link)))
        ->and($html)->toContain('https://wa.me/?text='.rawurlencode('Here is your personal link to The Adeyemi Family.'));

    // Shown only once.
    $this->get($page)->assertOk()->assertDontSee($link)->assertSee('The link is shown only once');
    Livewire::test(ListPeople::class)->assertSee('Invited, link open until');
});

it('still shows a new link when other requests come first, even in the same session', function () {
    $adult = Person::factory()->create(['name' => 'Uncle Tunde']);
    $page = linkPageFrom(Livewire::test(ListPeople::class)->callTableAction('invite', $adult), $adult);

    // For example, Filament refreshing the table, or another tab writing the session.
    $this->get('/steward/people')->assertOk();
    session()->flush();
    $this->actingAs($this->steward)->get('/steward/people')->assertOk();

    $this->get($page)->assertOk()->assertSee(url('/invite/'))->assertSee('Copy the link');
    $this->get($page)->assertDontSee('Copy the link');
});

it('shows a held link only to the steward who made it, for that person', function () {
    $adult = Person::factory()->create();
    $other = Person::factory()->create();
    $page = linkPageFrom(Livewire::test(ListPeople::class)->callTableAction('invite', $adult), $adult);
    $key = parse_url($page, PHP_URL_QUERY);

    $this->get("/steward/people/{$other->id}/invitation?$key")->assertOk()->assertDontSee('Copy the link');
    $page = linkPageFrom(Livewire::test(ListPeople::class)->callTableAction('invite', $adult), $adult);
    $this->actingAs(Person::factory()->steward()->create())->get($page)->assertOk()->assertDontSee('Copy the link');
    $this->get("/steward/people/{$adult->id}/invitation?show=".str_repeat('a', 40))->assertOk()->assertDontSee('Copy the link');
});

/** The address the invite action sent the steward to, with its one-time key. */
function linkPageFrom($component, Person $adult): string
{
    $location = $component->effects['redirect'] ?? '';
    expect($location)->toMatch('#/steward/people/'.$adult->id.'/invitation\?show=[A-Za-z0-9]{40}$#');

    return parse_url($location, PHP_URL_PATH).'?'.parse_url($location, PHP_URL_QUERY);
}

it('does not make links for children', function () {
    $child = Person::factory()->child($this->steward)->create();

    Livewire::test(ListPeople::class)->assertTableActionHidden('invite', $child);
    $this->get("/steward/people/{$child->id}/invitation")->assertForbidden();
});

it('adds a child, who needs an adult to look after them', function () {
    Livewire::test(CreatePerson::class)
        ->fillForm(['name' => 'Tobi', 'avatar' => 'rabbit', 'role' => Person::CHILD])
        ->call('create')
        ->assertHasErrors('data.guardian_id');

    $mum = Person::factory()->create(['name' => 'Mama Bisi']);
    Livewire::test(CreatePerson::class)
        ->fillForm(['name' => 'Tobi', 'avatar' => 'rabbit', 'role' => Person::CHILD, 'guardian_id' => $mum->id, 'birth_year' => 2018])
        ->call('create')
        ->assertHasNoErrors();

    $child = Person::query()->where('name', 'Tobi')->sole();
    expect($child->guardian_id)->toBe($mum->id)->and($child->birth_year)->toBe(2018);
});

it('does not let a child look after a child', function () {
    $mum = Person::factory()->create();
    $kid = Person::factory()->child($mum)->create();

    Livewire::test(CreatePerson::class)
        ->fillForm(['name' => 'Tobi', 'avatar' => 'rabbit', 'role' => Person::CHILD, 'guardian_id' => $kid->id])
        ->call('create')
        ->assertHasErrors('data.guardian_id');
});

it('edits a person, and a child who becomes an adult loses their guardian', function () {
    $mum = Person::factory()->create();
    $kid = Person::factory()->child($mum)->create(['name' => 'Tobi']);

    Livewire::test(EditPerson::class, ['record' => $kid->getRouteKey()])
        ->set('data.name', 'Tobiloba')
        ->set('data.role', Person::ADULT)
        ->call('save')
        ->assertHasNoErrors();

    $kid->refresh();
    expect($kid->name)->toBe('Tobiloba')->and($kid->role)->toBe(Person::ADULT)->and($kid->guardian_id)->toBeNull();
});

it('deactivates a person: they are signed out, forgotten by their devices and their link stops working', function () {
    $adult = Person::factory()->create();
    rememberBrowser($adult);
    $url = app(Invitations::class)->create($adult);

    Livewire::test(ListPeople::class)->callTableAction('toggleActive', $adult);

    expect($adult->refresh()->active)->toBeFalse()
        ->and(Device::query()->where('person_id', $adult->id)->count())->toBe(0)
        ->and(Invitation::query()->where('person_id', $adult->id)->count())->toBe(0);
    $this->get(parse_url($url, PHP_URL_PATH))->assertNotFound();
    $this->actingAs($adult)->get('/home')->assertRedirect('/');

    $this->actingAs($this->steward);
    Livewire::test(ListPeople::class)->filterTable('active', null)->callTableAction('toggleActive', $adult);
    expect($adult->refresh()->active)->toBeTrue();
});

it('keeps at least one active steward, and a steward cannot demote or deactivate themselves', function () {
    Livewire::test(ListPeople::class)->assertTableActionHidden('toggleActive', $this->steward);

    Livewire::test(EditPerson::class, ['record' => $this->steward->getRouteKey()])
        ->assertFormFieldIsDisabled('role')
        ->assertFormFieldIsDisabled('active')
        ->set('data.role', Person::ADULT)
        ->set('data.active', false)
        ->call('save');
    expect($this->steward->refresh()->role)->toBe(Person::STEWARD)->and($this->steward->active)->toBeTrue();

    // Another steward may not demote the last other one either.
    $second = Person::factory()->steward()->create();
    $this->actingAs($second);
    Livewire::test(EditPerson::class, ['record' => $this->steward->getRouteKey()])
        ->set('data.role', Person::ADULT)->call('save')->assertHasNoErrors();
    expect($this->steward->refresh()->role)->toBe(Person::ADULT);

    $this->actingAs($second);
    $third = Person::factory()->steward()->create();
    Livewire::test(ListPeople::class)->callTableAction('toggleActive', $third);
    expect($third->refresh()->active)->toBeFalse();
});

it('refuses to remove the last active steward', function () {
    $other = Person::factory()->steward()->create(['active' => false]);
    $adult = Person::factory()->create();

    expect(fn () => People::prepare(['role' => Person::ADULT, 'active' => true], $this->steward, $adult))
        ->toThrow(ValidationException::class, 'The family needs at least one active steward.');
    expect(fn () => People::setActive($this->steward, false, $adult))
        ->toThrow(ValidationException::class);
    expect($other->active)->toBeFalse();
});

it('forgets the PIN and devices of an adult who is made a child', function () {
    $mum = Person::factory()->create();
    $adult = Person::factory()->create();
    rememberBrowser($adult);

    Livewire::test(EditPerson::class, ['record' => $adult->getRouteKey()])
        ->set('data.role', Person::CHILD)
        ->set('data.guardian_id', $mum->id)
        ->call('save')
        ->assertHasNoErrors();

    $adult->refresh();
    expect($adult->pin_hash)->toBeNull()->and(Device::query()->where('person_id', $adult->id)->count())->toBe(0);
});

it('makes a recovery link for a steward from the command line', function () {
    $this->artisan('familyfun:steward-link')
        ->expectsOutputToContain('Personal link for Auntie Ada')
        ->expectsOutputToContain(url('/invite/'))
        ->assertSuccessful();

    expect(Invitation::query()->where('person_id', $this->steward->id)->count())->toBe(1);
});

it('lists the stewards when there are several and none is named', function () {
    $second = Person::factory()->steward()->create(['name' => 'Grandpa Sam']);

    $this->artisan('familyfun:steward-link')->expectsOutputToContain('Grandpa Sam')->assertSuccessful();
    expect(Invitation::query()->count())->toBe(0);
    $this->artisan('familyfun:steward-link', ['id' => $second->id])->expectsOutputToContain('Personal link for Grandpa Sam')->assertSuccessful();
});
