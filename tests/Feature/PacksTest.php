<?php

use App\Filament\Resources\Packs\Pages\ListPacks;
use App\Filament\Resources\Packs\Pages\ViewPack;
use App\Filament\Resources\Packs\RelationManagers\QuestionsRelationManager;
use App\Models\Flag;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Question;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use App\Support\Packs;
use App\Support\Scripture;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StarterPackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;
use Livewire\Livewire;

uses(RefreshDatabase::class);

// Livewire remembers in a static that a component was rendered, and only
// forgets it at the start of its next request; reset it so later tests'
// plain pages are not given Livewire's scripts (in production every request
// is a fresh PHP process).
afterEach(fn () => SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false);

beforeEach(function () {
    $this->steward = completeSetup();
    $this->seed(DatabaseSeeder::class);
    $this->adult = Person::factory()->create(['name' => 'Uncle Tobi']);
});

// Starter content and the catalogue -------------------------------------

it('seeds the sermon catalogue with every sermon and no paragraph text', function () {
    $catalogue = json_decode(file_get_contents(database_path('data/sermon-library/catalogue.json')), true);

    expect(Sermon::query()->count())->toBe(count($catalogue))->toBe(1206)
        ->and(SermonParagraph::query()->count())->toBe(0);
    $first = Sermon::query()->where('code', '47-0412')->sole();
    expect($first->title)->toBe('Faith Is the Substance')
        ->and($first->date_text)->toBe('April 12th, 1947')
        ->and($first->date->toDateString())->toBe('1947-04-12')
        ->and($first->location)->toBe('Oakland, CA');
    // A code with no real day keeps its written date and no parsed one.
    expect(Sermon::query()->where('code', '47-1100X')->value('date'))->toBeNull();
    // The licence and credits sit beside the catalogue.
    expect(file_get_contents(database_path('data/sermon-library/LICENSE')))->toContain('CC BY-NC 4.0');
});

it('seeds at least six Bible, six Learning and eight Message packs, live and not yet reviewed', function () {
    $packs = Pack::query()->withCount('questions')->get()->groupBy('shelf');

    expect(count($packs['bible']))->toBeGreaterThanOrEqual(6)
        ->and(count($packs['learning']))->toBeGreaterThanOrEqual(6)
        ->and(count($packs['message']))->toBeGreaterThanOrEqual(8);
    foreach (['bible', 'message'] as $shelf) {
        foreach ($packs[$shelf] as $pack) {
            expect($pack->questions_count)->toBeGreaterThanOrEqual(6)->toBeLessThanOrEqual(10);
        }
    }
    // Each keeps its own picture from the content file.
    $covers = collect(['bible', 'learning', 'message'])->flatMap(fn ($f) => require database_path("data/packs/$f.php"))->pluck('cover', 'key');
    expect(Pack::query()->pluck('cover', 'starter_key')->sortKeys()->all())->toBe($covers->sortKeys()->all());
    foreach (Pack::query()->get() as $pack) {
        expect($pack->status)->toBe('approved')->and($pack->origin)->toBe('starter')
            ->and($pack->review_state)->toBe('unreviewed')->and($pack->starter)->toBeTrue();
    }
});

it('gives every seeded Message question a sermon, a paragraph number and its quote, across sermons and years', function () {
    $questions = Question::query()->whereHas('pack', fn ($q) => $q->where('shelf', 'message'))->with('sermon')->get();
    expect($questions->count())->toBeGreaterThanOrEqual(48);

    foreach ($questions as $q) {
        expect($q->sermon)->not->toBeNull()
            ->and($q->ref_paragraph)->toBeGreaterThan(0)
            ->and($q->quote)->toBeString()->not->toBe('')
            ->and($q->ref_scripture)->toBeNull();
    }
    expect($questions->pluck('sermon.code')->unique()->count())->toBeGreaterThanOrEqual(8)
        ->and($questions->map(fn ($q) => substr($q->sermon->code, 0, 2))->unique()->count())->toBeGreaterThanOrEqual(6);

    // The stored quotes are exactly the content file's.
    $file = collect(require database_path('data/packs/message.php'))->flatMap(fn ($p) => $p['questions']);
    expect($questions->pluck('quote')->sort()->values()->all())->toBe($file->pluck('quote')->sort()->values()->all());
});

it('gives every seeded Bible question a valid King James reference', function () {
    $questions = Question::query()->whereHas('pack', fn ($q) => $q->where('shelf', 'bible'))->get();
    expect($questions)->not->toBeEmpty();
    foreach ($questions as $q) {
        expect(Scripture::normalise($q->ref_scripture))->toBe($q->ref_scripture);
    }
});

it('lists every seeded Message question in docs/CONTENT-REVIEW.md with its sermon, paragraph and answer', function () {
    $doc = file_get_contents(base_path('docs/CONTENT-REVIEW.md'));
    foreach (Question::query()->whereHas('pack', fn ($q) => $q->where('shelf', 'message'))->with('sermon')->get() as $q) {
        $line = '| '.$q->sermon->code.' | '.$q->ref_paragraph.' | '.str_replace('|', '\|', $q->text).' | '.str_replace('|', '\|', $q->answers[$q->correct]).' |';
        expect($doc)->toContain($line);
    }
});

it('seeds safely on every start: nothing doubled, a steward\'s changes kept, removed packs stay removed', function () {
    $count = Pack::query()->count();
    $pack = Pack::query()->where('starter_key', 'message-africa')->sole();
    $pack->update(['title' => 'Changed']);
    Pack::query()->where('starter_key', 'bible-noah')->sole()->delete();

    $this->seed(DatabaseSeeder::class);

    expect(Pack::query()->count())->toBe($count - 1)
        ->and($pack->refresh()->title)->toBe('Changed')
        ->and(Sermon::query()->count())->toBe(1206);
});

it('spreads the correct answer across positions in every starter pack, with no simple pattern', function () {
    foreach (['bible', 'learning', 'message'] as $file) {
        foreach (require database_path("data/packs/$file.php") as $pack) {
            $positions = array_column($pack['questions'], 'correct');
            $n = count($positions);
            // No position holds more than 60% of a pack's right answers.
            expect(max(array_count_values($positions)) / $n, $pack['key'])->toBeLessThanOrEqual(0.6);
            // Not a cycle (0,1,2,3,0,... or 3,2,1,0,3,...), and never three in a row in one place.
            foreach ([1, 3] as $step) {
                $cycle = true;
                for ($i = 1; $i < $n; $i++) {
                    $cycle = $cycle && $positions[$i] === ($positions[$i - 1] + $step) % 4;
                }
                expect($cycle, "{$pack['key']} cycles")->toBeFalse();
            }
            for ($i = 2; $i < $n; $i++) {
                expect($positions[$i] === $positions[$i - 1] && $positions[$i] === $positions[$i - 2], "{$pack['key']} three in a row")->toBeFalse();
            }
        }
    }
});

it('brings untouched starter questions on a seeded install up to the content file\'s answer order', function () {
    $file = collect(require database_path('data/packs/bible.php'))->firstWhere('key', 'bible-noah');
    $pack = Pack::query()->where('starter_key', 'bible-noah')->sole();
    [$first, $second, $third] = $pack->questions->take(3)->all();
    // As an earlier seed left them: the same answers in another order.
    foreach ([$first, $second, $third] as $q) {
        $q->timestamps = false;
        $q->forceFill(['answers' => array_reverse($q->answers), 'correct' => count($q->answers) - 1 - $q->correct])->save();
    }
    // A steward has reviewed the second, and edited the third.
    $second->timestamps = false;
    $second->forceFill(['review_state' => 'reviewed', 'reviewed_by' => $this->steward->id])->save();
    $third->forceFill(['updated_at' => now()->addMinute()])->save();
    $before = [$second->fresh()->answers, $third->fresh()->answers];

    $this->seed(StarterPackSeeder::class);

    $first = $first->fresh();
    expect($first->answers)->toBe($file['questions'][0]['answers'])
        ->and($first->correct)->toBe($file['questions'][0]['correct'])
        ->and($first->updated_at->equalTo($first->created_at))->toBeTrue()
        ->and([$second->fresh()->answers, $third->fresh()->answers])->toBe($before);
});

it('refuses to seed a Message pack without its quote', function () {
    $packs = app(Packs::class);
    $starter = ['key' => 'test-no-quote', 'title' => 'No quote', 'cover' => '🕊️', 'seconds' => 15, 'description' => '',
        'questions' => [['text' => 'Where?', 'answers' => ['A', 'B'], 'correct' => 0, 'sermon' => '47-0412', 'paragraph' => 1]]];

    expect(fn () => $packs->seedStarter($starter, 'message'))->toThrow(RuntimeException::class);
    expect(Pack::query()->where('starter_key', 'test-no-quote')->exists())->toBeFalse();
});

// A fresh install ----------------------------------------------------------

it('shows the Message shelf populated and playable on a fresh install, with no steward action', function () {
    $html = $this->actingAs($this->adult)->get('/play')->assertOk()->getContent();
    $message = substr($html, strpos($html, 'id="shelf-message"'), strpos($html, 'id="shelf-learning"') - strpos($html, 'id="shelf-message"'));
    expect($message)->not->toContain('This shelf is being filled')
        ->and(substr_count($message, 'href="/packs/'))->toBeGreaterThanOrEqual(8);

    $pack = Pack::query()->where('shelf', 'message')->first();
    $q = $pack->questions()->first();
    $this->get("/packs/{$pack->id}")->assertOk()->assertSee($pack->title);
    $this->get("/practice/{$pack->id}")->assertOk()->assertSee($q->text)->assertSee('Question 1 of');
    $this->post("/practice/{$pack->id}", ['question' => $q->id, 'n' => 1, 'choice' => $q->correct])->assertRedirect("/practice/{$pack->id}?n=1#result");
    $this->get("/practice/{$pack->id}?n=1")->assertOk()
        ->assertSee('Correct!')
        ->assertSee($q->quote)
        ->assertSee($q->sermon->title)
        ->assertSee($q->sermon->code)
        ->assertSee('paragraph '.$q->ref_paragraph);
});

it('shows the Scripture reference with every Bible answer in practice, and counts the score', function () {
    $pack = Pack::query()->where('shelf', 'bible')->first();
    $questions = $pack->questions;
    $this->actingAs($this->adult);
    foreach ($questions as $i => $q) {
        $this->post("/practice/{$pack->id}", ['question' => $q->id, 'n' => $i + 1, 'choice' => $i === 0 ? ($q->correct + 1) % count($q->answers) : $q->correct]);
        $this->get('/practice/'.$pack->id.'?n='.($i + 1))->assertSee($q->ref_scripture);
    }
    $this->get('/practice/'.$pack->id.'?n='.($questions->count() + 1))->assertOk()
        ->assertSee('You got '.($questions->count() - 1).' out of '.$questions->count().'.');
});

// Flags and review ------------------------------------------------------------

it('hides a flagged starter Message question from the family at once, and brings it back when a steward restores it', function () {
    $pack = Pack::query()->where('shelf', 'message')->first();
    $question = $pack->questions()->first();
    $other = Person::factory()->create();

    $this->actingAs($this->adult)->post('/flags', ['type' => 'question', 'id' => $question->id, 'reason' => 'The answer looks wrong'])
        ->assertRedirect()->assertSessionHas('toast');

    expect($question->refresh()->review_state)->toBe('flagged')
        ->and(Flag::query()->sole()->reason)->toBe('The answer looks wrong');
    // Hidden for the family, everywhere...
    $this->actingAs($other)->get("/practice/{$pack->id}")->assertDontSee($question->text);
    expect($pack->questionsFor($other)->pluck('id'))->not->toContain($question->id);
    // ...but not for stewards, who see it on Home.
    expect($pack->questionsFor($this->steward)->pluck('id'))->toContain($question->id);
    $this->actingAs($this->steward)->get('/home')->assertSee('flagged item, hidden from the family');

    Livewire::actingAs($this->steward)->test(QuestionsRelationManager::class, ['ownerRecord' => $pack, 'pageClass' => ViewPack::class])
        ->callTableAction('restore', $question);

    expect($question->refresh()->review_state)->toBe('reviewed')
        ->and(Flag::query()->sole()->resolution)->toBe('restored');
    $this->actingAs($other)->get("/practice/{$pack->id}")->assertSee($question->text);
});

it('hides a flagged pack from everyone but stewards, and a steward can remove it for good', function () {
    $pack = Pack::query()->where('shelf', 'learning')->first();
    $this->actingAs($this->adult)->post('/flags', ['type' => 'pack', 'id' => $pack->id, 'reason' => 'Not right'])->assertRedirect('/play');

    $this->actingAs($this->adult)->get("/packs/{$pack->id}")->assertNotFound();
    $this->actingAs($this->adult)->get('/play')->assertDontSee('href="/packs/'.$pack->id.'"', false);
    $this->actingAs($this->steward)->get("/packs/{$pack->id}")->assertOk()->assertSee('Flagged');

    Livewire::actingAs($this->steward)->test(ListPacks::class)->callTableAction('remove', $pack);
    expect(Pack::withTrashed()->find($pack->id)->trashed())->toBeTrue()
        ->and(Flag::query()->sole()->resolution)->toBe('removed');
    $this->seed(StarterPackSeeder::class);
    expect(Pack::query()->where('starter_key', $pack->starter_key)->exists())->toBeFalse();
});

it('lets only grown-ups flag, with a short reason', function () {
    $child = Person::factory()->child($this->adult)->create();
    $q = Question::query()->first();

    $this->actingAs($child)->post('/flags', ['type' => 'question', 'id' => $q->id, 'reason' => 'Wrong'])->assertForbidden();
    $this->actingAs($this->adult)->post('/flags', ['type' => 'question', 'id' => $q->id, 'reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($this->adult)->post('/flags', ['type' => 'question', 'id' => $q->id, 'reason' => str_repeat('a', 201)])->assertSessionHasErrors('reason');
    expect($q->refresh()->review_state)->toBe('unreviewed');
});

it('lists quizzes on the steward review list, and marks them reviewed', function () {
    $pack = Pack::query()->where('shelf', 'bible')->first();

    $this->actingAs($this->steward)->get('/steward/packs')->assertOk()->assertSee('Quizzes to review');
    $this->actingAs($this->steward)->get("/steward/packs/{$pack->id}")->assertOk()->assertSee($pack->title);
    Livewire::actingAs($this->steward)->test(ListPacks::class)
        ->assertCanSeeTableRecords([$pack])
        ->callTableAction('reviewed', $pack);
    expect($pack->refresh()->review_state)->toBe('reviewed')->and($pack->reviewed_by)->toBe($this->steward->id);

    $this->actingAs($this->adult)->get('/steward/packs')->assertForbidden();
});

it('counts what needs a steward on their Home, and shows it to nobody else', function () {
    $this->actingAs($this->steward)->get('/home')->assertOk()->assertSee('To review')
        ->assertSee(Pack::query()->count().'</b> quizzes not yet reviewed', false);
    $this->actingAs($this->adult)->get('/home')->assertOk()->assertDontSee('To review');
});

// Export and import ------------------------------------------------------------

it('exports a pack to a file and imports it again as it was, not yet reviewed', function () {
    foreach (['bible', 'message', 'learning'] as $shelf) {
        $pack = Pack::query()->where('shelf', $shelf)->first();
        $response = $this->actingAs($this->adult)->get("/packs/{$pack->id}/export")->assertOk()
            ->assertHeader('Content-Disposition');
        $file = UploadedFile::fake()->createWithContent('quiz.json', $response->getContent());

        $this->actingAs($this->steward)->post('/studio/import', ['file' => $file])->assertRedirect('/studio');
        $copy = Pack::query()->latest('id')->first();

        expect($copy->id)->not->toBe($pack->id)
            ->and($copy->author_id)->toBe($this->steward->id)
            ->and($copy->origin)->toBe('family')
            ->and($copy->review_state)->toBe('unreviewed')
            ->and($copy->status)->toBe('approved');
        $keys = ['text', 'answers', 'correct', 'ref_scripture', 'sermon_id', 'ref_paragraph', 'quote'];
        expect($copy->questions->map->only($keys)->all())->toBe($pack->questions->map->only($keys)->all())
            ->and($copy->only(['title', 'shelf', 'cover', 'seconds', 'description']))->toBe($pack->only(['title', 'shelf', 'cover', 'seconds', 'description']));
        foreach ($copy->questions as $q) {
            expect($q->review_state)->toBe('unreviewed');
        }
    }
});

it('refuses an import that is not a quiz, or breaks the reference rules', function () {
    $send = fn (array $json) => $this->actingAs($this->adult)->post('/studio/import',
        ['file' => UploadedFile::fake()->createWithContent('q.json', json_encode($json))]);

    $send(['hello' => 'world'])->assertSessionHasErrors('file');
    $base = ['app' => 'family-fun', 'kind' => 'quiz-pack', 'version' => 1];
    $send($base + ['pack' => ['title' => 'T', 'shelf' => 'bible', 'questions' => [['text' => 'Q?', 'answers' => ['a', 'b'], 'correct' => 0]]]])
        ->assertSessionHasErrors('file');
    $send($base + ['pack' => ['title' => 'T', 'shelf' => 'message', 'questions' => [['text' => 'Q?', 'answers' => ['a', 'b'], 'correct' => 0, 'sermon' => ['code' => '99-9999'], 'paragraph' => 1]]]])
        ->assertSessionHasErrors('file');
    expect(Pack::query()->where('title', 'T')->exists())->toBeFalse();

    // Children cannot load files.
    $child = Person::factory()->child($this->adult)->create();
    $this->actingAs($child)->post('/studio/import', [])->assertForbidden();
    $this->actingAs($child)->get('/packs/'.Pack::query()->first()->id.'/export')->assertForbidden();
});

// Credits --------------------------------------------------------------------

it('has a Credits page, linked from every page footer, naming the sources and the licence', function () {
    $this->actingAs($this->adult)->get('/credits')->assertOk()
        ->assertSee('Voice of God Recordings')
        ->assertSee('Bro. William Branham Sermon Library')
        ->assertSee('CC BY-NC 4.0')
        ->assertSee('branham-player golden dataset')
        ->assertSee('King James Version')
        ->assertSee(config('familyfun.sermon_library.commit'));
    foreach (['/home', '/play', '/studio', '/children'] as $path) {
        $this->actingAs($this->adult)->get($path)->assertSee('<a href="/credits">Credits</a>', false);
    }
    $this->actingAs($this->steward)->get('/steward/settings')->assertSee('<a href="/credits">Credits</a>', false);
    app('auth')->forgetGuards();
    $this->get('/')->assertOk()->assertSee('id="credits"', false)->assertSee('CC BY-NC 4.0')->assertSee('href="#credits"', false);
    $this->get('/credits')->assertRedirect('/');
});
