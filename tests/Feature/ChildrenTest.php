<?php

use App\Models\Home;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->steward = completeSetup();
    $this->home = Home::factory()->create(['name' => 'Ibadan house', 'city' => 'Ibadan']);
    $this->mum = Person::factory()->create(['name' => 'Mama Bisi', 'home_id' => $this->home->id]);
});

it('lets an adult add a child of their own', function () {
    $this->actingAs($this->mum)->get('/children')->assertOk()->assertSee('Your children')->assertSee('No children yet');
    $this->get('/children/new')->assertOk()->assertSee('Add a child')
        ->assertSee('<option value="'.$this->home->id.'" selected>', false);

    $this->post('/children', ['name' => ' Tobi ', 'avatar' => 'rabbit', 'birth_year' => '2017', 'home_id' => $this->home->id])
        ->assertRedirect('/children');

    $child = Person::query()->where('name', 'Tobi')->sole();
    expect($child->role)->toBe(Person::CHILD)
        ->and($child->guardian_id)->toBe($this->mum->id)
        ->and($child->birth_year)->toBe(2017)
        ->and($child->home_id)->toBe($this->home->id)
        ->and($child->pin_hash)->toBeNull()
        ->and($child->active)->toBeTrue();
    $this->get('/children')->assertSee('Tobi')->assertSee('Born 2017');
});

it('lets an adult change their own child\'s profile', function () {
    $child = Person::factory()->child($this->mum)->create(['name' => 'Tobi']);

    $this->actingAs($this->mum)->get("/children/{$child->id}")->assertOk()->assertSee('value="Tobi"', false);
    $this->put("/children/{$child->id}", ['name' => 'Tobiloba', 'avatar' => 'fox', 'birth_year' => ''])->assertRedirect('/children');

    $child->refresh();
    expect($child->name)->toBe('Tobiloba')->and($child->avatar)->toBe('fox')->and($child->birth_year)->toBeNull()
        ->and($child->role)->toBe(Person::CHILD)->and($child->guardian_id)->toBe($this->mum->id);
});

it('does not let an adult see or change someone else\'s child', function () {
    $other = Person::factory()->create();
    $child = Person::factory()->child($other)->create();

    $this->actingAs($this->mum)->get("/children/{$child->id}")->assertForbidden();
    $this->put("/children/{$child->id}", ['name' => 'Taken', 'avatar' => 'fox'])->assertForbidden();
    $this->get('/children/'.$other->id)->assertNotFound();
    expect($child->refresh()->name)->not->toBe('Taken');
});

it('ignores attempts to set a role or guardian through the children form', function () {
    $this->actingAs($this->mum)->post('/children', [
        'name' => 'Sneaky', 'avatar' => 'fox', 'role' => 'steward', 'guardian_id' => $this->steward->id, 'pin_hash' => 'x',
    ])->assertRedirect('/children');

    $child = Person::query()->where('name', 'Sneaky')->sole();
    expect($child->role)->toBe(Person::CHILD)->and($child->guardian_id)->toBe($this->mum->id)->and($child->pin_hash)->toBeNull();
});

it('checks the child\'s details', function (array $data, string $field) {
    $this->actingAs($this->mum)->from('/children/new')->post('/children', $data + ['name' => 'Tobi', 'avatar' => 'fox'])
        ->assertRedirect('/children/new')->assertSessionHasErrors($field);
})->with([
    [['name' => ''], 'name'],
    [['name' => str_repeat('a', 41)], 'name'],
    [['avatar' => 'dragon'], 'avatar'],
    [['birth_year' => '1990'], 'birth_year'],
    [['birth_year' => (string) (now()->year + 1)], 'birth_year'],
    [['home_id' => 999], 'home_id'],
]);

it('keeps children away from every adult and steward screen', function () {
    $child = Person::factory()->child($this->mum)->create();
    $this->actingAs($child);

    foreach (['/children', '/children/new', "/children/{$child->id}", '/steward', '/steward/settings', '/steward/people', '/steward/homes', '/steward/people/create'] as $path) {
        $status = $this->get($path)->status();
        expect($status, $path)->toBeIn([403, 302]);
        if ($status === 302) {
            expect($this->get($path)->headers->get('Location'))->toEndWith('/steward/settings');
        }
    }
    $this->post('/children', ['name' => 'X', 'avatar' => 'fox'])->assertForbidden();
    $this->get('/steward/settings')->assertForbidden();

    // Children still have the family space.
    foreach (['/home', '/play', '/village', '/studio', '/league', '/who'] as $path) {
        $this->get($path)->assertOk();
    }
    $this->get('/home')->assertDontSee('href="/children"', false)->assertDontSee('href="/steward"', false);
});

it('shows grown-ups a way to their children from Home', function () {
    $this->actingAs($this->mum)->get('/home')->assertSee('href="/children"', false);
});
