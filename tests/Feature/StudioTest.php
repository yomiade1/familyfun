<?php

use App\Filament\Pages\SermonLibrary;
use App\Filament\Resources\Packs\Pages\ListPacks;
use App\Jobs\InstallSermonText;
use App\Models\Flag;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Question;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use App\Support\Packs;
use App\Support\Scripture;
use App\Support\SermonText;
use App\Support\Settings;
use Database\Seeders\SermonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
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
    $this->seed(SermonSeeder::class);
    $this->adult = Person::factory()->create(['name' => 'Uncle Tobi']);
    $this->other = Person::factory()->create(['name' => 'Auntie Ngozi']);
});

/** A small copy of the sermon library, laid out as GitHub's archive of it is. */
function fixtureArchive(string $type = 'zip'): string
{
    $dir = 'bro-william-branham-sermon-library-'.config('familyfun.sermon_library.commit');
    $files = [
        "$dir/output/47-0412 Faith Is the Substance.json" => json_encode(['id' => '47-0412', 'title' => 'Faith Is the Substance', 'meta' => [], 'paragraphs' => [
            ['number' => 1, 'text' => 'We’re getting some new gadgets for recording.'],
            ['number' => 2, 'text' => "We hardly know each night where we’re going to be at. That’s just, I think the, about the third move…\u{00a0}Café — ok."],
        ]]),
        "$dir/output/50-0820A My Life Story.json" => json_encode(['id' => '50-0820A', 'title' => 'My Life Story', 'meta' => [], 'paragraphs' => [
            ['number' => 26, 'text' => 'When I was borned, I weighed five pounds, little bitty boy. And I haven’t growed very much since.'],
        ]]),
        "$dir/output/99-9999 Not in the catalogue.json" => json_encode(['id' => '99-9999', 'title' => 'X', 'paragraphs' => [['number' => 1, 'text' => 'x']]]),
        "$dir/README.md" => '# library',
    ];
    $path = sys_get_temp_dir().'/ff-library-'.uniqid().'.'.($type === 'zip' ? 'zip' : 'tar');
    if ($type === 'zip') {
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $zip->close();

        return $path;
    }
    $tar = new PharData($path);
    foreach ($files as $name => $body) {
        $tar->addFromString($name, $body);
    }
    $tar->compress(Phar::GZ);
    unset($tar);
    @unlink($path);

    return $path.'.gz';
}

/** Form fields for one question. */
function q(array $over = []): array
{
    return $over + ['text' => 'Who built the ark?', 'answers' => ['Moses', 'Noah', '', ''], 'correct' => 1];
}

function publish($test, Person $as, Pack $pack, array $fields)
{
    return $test->actingAs($as)->put("/studio/{$pack->id}", $fields + ['intent' => 'publish']);
}

// Writing a quiz --------------------------------------------------------------

it('lets an adult write a Bible pack that others can practise at once and that joins the review list', function () {
    $this->actingAs($this->adult)->post('/studio')->assertRedirect();
    $pack = Pack::query()->latest('id')->sole();
    expect($pack->status)->toBe('draft')->and($pack->author_id)->toBe($this->adult->id);
    $this->actingAs($this->adult)->get("/studio/{$pack->id}")->assertOk()->assertSee('Make a quiz')->assertSee('Genesis');
    // Drafts are their author's alone.
    $this->actingAs($this->other)->get("/packs/{$pack->id}")->assertNotFound();

    publish($this, $this->adult, $pack, ['title' => 'Noah', 'shelf' => 'bible', 'cover' => '📖', 'seconds' => 15,
        'questions' => [q(['book' => 'Genesis', 'chapter' => 6, 'verse' => 13, 'to' => 14])]])
        ->assertRedirect('/studio')->assertSessionHas('toast', '“Noah” is live for the family.');

    $pack->refresh();
    expect($pack->status)->toBe('approved')->and($pack->origin)->toBe('family')->and($pack->review_state)->toBe('unreviewed')
        ->and($pack->draft)->toBeNull();
    $question = $pack->questions()->sole();
    expect($question->ref_scripture)->toBe('Genesis 6:13-14')->and($question->answers)->toBe(['Moses', 'Noah'])->and($question->correct)->toBe(1);

    $this->actingAs($this->other)->get('/play')->assertSee('href="/packs/'.$pack->id.'"', false);
    $this->actingAs($this->other)->get("/practice/{$pack->id}")->assertOk()->assertSee('Who built the ark?');
    Livewire::actingAs($this->steward)->test(ListPacks::class)->assertCanSeeTableRecords([$pack]);
});

it('keeps a Bible pack hidden until a steward approves it when the approval setting is on', function () {
    app(Settings::class)->set(['approval_required' => true]);
    $pack = app(Packs::class)->newDraft($this->adult);

    publish($this, $this->adult, $pack, ['title' => 'Daniel', 'shelf' => 'bible',
        'questions' => [q(['text' => 'Who was in the den?', 'answers' => ['Daniel', 'Jonah'], 'correct' => 0, 'scripture' => 'Daniel 6:16'])]])
        ->assertSessionHas('toast', '“Daniel” is saved and waiting for approval.');

    expect($pack->refresh()->status)->toBe('pending');
    $this->actingAs($this->other)->get("/packs/{$pack->id}")->assertNotFound();
    $this->actingAs($this->other)->get('/play')->assertDontSee('href="/packs/'.$pack->id.'"', false);
    $this->actingAs($this->steward)->get('/home')->assertSee('1</b> quiz waiting for approval', false);

    Livewire::actingAs($this->steward)->test(ListPacks::class)->callTableAction('approve', $pack);
    expect($pack->refresh()->status)->toBe('approved')->and($pack->approved_by)->toBe($this->steward->id);
    $this->actingAs($this->other)->get("/practice/{$pack->id}")->assertOk()->assertSee('Who was in the den?');

    // Learning packs are not held back by the setting.
    $learning = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $learning, ['title' => 'Sums', 'shelf' => 'learning', 'questions' => [q(['text' => '2 + 2?', 'answers' => ['4', '5'], 'correct' => 0])]]);
    expect($learning->refresh()->status)->toBe('approved');
});

it('makes a child\'s pack on any shelf wait for their guardian or a steward, and an adult\'s not', function () {
    $child = Person::factory()->child($this->adult)->create(['name' => 'Zara']);
    foreach (['learning', 'bible', 'message'] as $shelf) {
        $pack = app(Packs::class)->newDraft($child);
        $refs = ['bible' => ['scripture' => 'Genesis 6:14'], 'message' => ['sermon' => '47-0412', 'paragraph' => 1], 'learning' => []][$shelf];
        publish($this, $child, $pack, ['title' => "Zara’s $shelf", 'shelf' => $shelf, 'questions' => [q($refs)]])->assertRedirect('/studio');
        expect($pack->refresh()->status, $shelf)->toBe('pending');
        $this->actingAs($this->other)->get("/packs/{$pack->id}")->assertNotFound();
    }
    // The guardian sees them waiting, and lets one through; another adult cannot.
    $this->actingAs($this->adult)->get('/studio')->assertSee('Waiting for you')->assertSee('Zara’s learning');
    $this->actingAs($this->other)->post("/studio/{$pack->id}/approve")->assertForbidden();
    $this->actingAs($this->adult)->post("/studio/{$pack->id}/approve")->assertRedirect();
    expect($pack->refresh()->status)->toBe('approved')->and($pack->approved_by)->toBe($this->adult->id);
    $this->actingAs($this->other)->get("/packs/{$pack->id}")->assertOk();
    // A steward can approve or send back any of them.
    $bible = Pack::query()->where('title', 'Zara’s bible')->sole();
    $this->actingAs($this->steward)->post("/studio/{$bible->id}/reject")->assertRedirect();
    expect($bible->refresh()->status)->toBe('rejected');
    // A child cannot approve.
    $this->actingAs($child)->post("/studio/{$bible->id}/approve")->assertForbidden();

    // An adult's own pack does not wait.
    $mine = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $mine, ['title' => 'Mine', 'shelf' => 'learning', 'questions' => [q()]]);
    expect($mine->refresh()->status)->toBe('approved');
});

it('cannot publish a Bible or Message question without its reference, by form or by direct request', function () {
    $pack = app(Packs::class)->newDraft($this->adult);

    // Bible: no reference, then one that is not in the KJV.
    publish($this, $this->adult, $pack, ['title' => 'B', 'shelf' => 'bible', 'questions' => [q()]])
        ->assertSessionHasErrors(['questions.0.scripture' => 'Question 1 needs its Scripture: book, chapter and verse.']);
    publish($this, $this->adult, $pack, ['title' => 'B', 'shelf' => 'bible', 'questions' => [q(['scripture' => 'Hezekiah 1:1'])]])
        ->assertSessionHasErrors('questions.0.scripture');
    publish($this, $this->adult, $pack, ['title' => 'B', 'shelf' => 'bible', 'questions' => [q(['book' => 'Jude', 'chapter' => 2, 'verse' => 1])]])
        ->assertSessionHasErrors('questions.0.scripture');
    // Message: no sermon and no paragraph.
    publish($this, $this->adult, $pack, ['title' => 'M', 'shelf' => 'message', 'questions' => [q()]])
        ->assertSessionHasErrors(['questions.0.sermon', 'questions.0.paragraph']);
    publish($this, $this->adult, $pack, ['title' => 'M', 'shelf' => 'message', 'questions' => [q(['sermon' => '47-0412'])]])
        ->assertSessionHasErrors(['questions.0.paragraph']);
    // As JSON too.
    $this->actingAs($this->adult)->putJson("/studio/{$pack->id}", ['intent' => 'publish', 'title' => 'M', 'shelf' => 'message', 'questions' => [q()]])
        ->assertStatus(422)->assertJsonValidationErrors(['questions.0.sermon']);

    expect($pack->refresh()->status)->toBe('draft')->and($pack->questions()->count())->toBe(0);
    // What was typed is kept as the draft.
    expect($pack->draft['title'])->toBe('M');
    // The form says so on the page.
    $this->actingAs($this->adult)->from("/studio/{$pack->id}")->put("/studio/{$pack->id}", ['intent' => 'publish', 'title' => 'B', 'shelf' => 'bible', 'questions' => [q()]]);
    $this->actingAs($this->adult)->get("/studio/{$pack->id}")->assertSee('Question 1 needs its Scripture: book, chapter and verse.');
});

it('cannot save a Message question with a sermon that is not in the catalogue, even as a draft', function () {
    $pack = app(Packs::class)->newDraft($this->adult);
    $fields = ['title' => 'M', 'shelf' => 'message', 'questions' => [q(['sermon' => '99-0101Z', 'paragraph' => 3])]];

    publish($this, $this->adult, $pack, $fields)->assertSessionHasErrors(['questions.0.sermon' => 'Question 1: there is no sermon 99-0101Z in the catalogue.']);
    $this->actingAs($this->adult)->postJson("/studio/{$pack->id}/draft", $fields)->assertStatus(422)->assertJsonValidationErrors('questions.0.sermon');
    expect($pack->refresh()->questions()->count())->toBe(0);
    expect(Question::query()->whereNotNull('sermon_id')->whereNotIn('sermon_id', Sermon::query()->select('id'))->exists())->toBeFalse();
});

it('checks the other rules of a question on the server', function () {
    $pack = app(Packs::class)->newDraft($this->adult);
    $send = fn (array $question) => publish($this, $this->adult, $pack, ['title' => 'L', 'shelf' => 'learning', 'questions' => [$question]]);

    $send(q(['answers' => ['Only one', '', '', '']]))->assertSessionHasErrors('questions.0.answers');
    $send(q(['answers' => ['A', 'a', '', '']]))->assertSessionHasErrors('questions.0.answers');
    $send(q(['answers' => ['A', 'B', '', ''], 'correct' => 3]))->assertSessionHasErrors('questions.0.correct');
    $send(q(['text' => '']))->assertSessionHasErrors('questions.0.text');
    publish($this, $this->adult, $pack, ['title' => '', 'shelf' => 'learning', 'questions' => [q()]])->assertSessionHasErrors('title');
    // Four answers, the correct one last, empty answers in between dropped.
    $send(q(['answers' => ['A', '', 'C', 'D'], 'correct' => 3]))->assertSessionHasNoErrors();
    expect($pack->questions()->sole()->only(['answers', 'correct']))->toBe(['answers' => ['A', 'C', 'D'], 'correct' => 2]);
});

it('autosaves a draft without publishing it, and the editor shows the draft', function () {
    $pack = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $pack, ['title' => 'Live title', 'shelf' => 'learning', 'questions' => [q()]]);

    $this->actingAs($this->adult)->postJson("/studio/{$pack->id}/draft", ['title' => 'Draft title', 'shelf' => 'learning', 'questions' => [q(['text' => 'Half written'])]])
        ->assertOk()->assertJson(['saved' => true]);

    expect($pack->refresh()->title)->toBe('Live title')->and($pack->draft['title'])->toBe('Draft title');
    $this->actingAs($this->other)->get("/packs/{$pack->id}")->assertSee('Live title')->assertDontSee('Draft title');
    $this->actingAs($this->adult)->get("/studio/{$pack->id}")->assertSee('value="Draft title"', false)->assertSee('value="Half written"', false);

    // Without the page script: add and remove questions with the form's own buttons.
    $this->actingAs($this->adult)->put("/studio/{$pack->id}", ['intent' => 'add', 'title' => 'Draft title', 'shelf' => 'learning', 'questions' => [q()]])->assertRedirect("/studio/{$pack->id}");
    expect(count($pack->refresh()->draft['questions']))->toBe(2);
    $this->actingAs($this->adult)->put("/studio/{$pack->id}", ['intent' => 'remove-0', 'title' => 'Draft title', 'shelf' => 'learning', 'questions' => [q(['text' => 'First']), q(['text' => 'Second'])]]);
    expect(array_column($pack->refresh()->draft['questions'], 'text'))->toBe(['Second']);
});

it('lets only the author, or a steward, change a pack; starter packs only by a steward', function () {
    $pack = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $pack, ['title' => 'Mine', 'shelf' => 'learning', 'questions' => [q()]]);

    $this->actingAs($this->other)->get("/studio/{$pack->id}")->assertForbidden();
    publish($this, $this->other, $pack, ['title' => 'Hijacked', 'shelf' => 'learning', 'questions' => [q()]])->assertForbidden();
    $this->actingAs($this->other)->delete("/studio/{$pack->id}")->assertForbidden();
    expect($pack->refresh()->title)->toBe('Mine');

    $starter = Pack::query()->create(['title' => 'Starter', 'shelf' => 'learning', 'status' => 'approved', 'starter' => true, 'origin' => 'starter']);
    $this->actingAs($this->adult)->get("/studio/{$starter->id}")->assertForbidden();
    $this->actingAs($this->steward)->get("/studio/{$starter->id}")->assertOk();
    $this->actingAs($this->steward)->delete("/studio/{$starter->id}")->assertForbidden();

    $this->actingAs($this->adult)->delete("/studio/{$pack->id}")->assertRedirect('/studio');
    expect(Pack::query()->find($pack->id))->toBeNull();
});

it('lets a steward correct a flagged question, which resolves its flag and shows it again', function () {
    $pack = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $pack, ['title' => 'Mine', 'shelf' => 'learning', 'questions' => [q(['text' => 'Wrong one'])]]);
    $question = $pack->questions()->sole();
    $this->actingAs($this->other)->post('/flags', ['type' => 'question', 'id' => $question->id, 'reason' => 'Typo']);
    expect($question->refresh()->review_state)->toBe('flagged');

    // The author editing it does not clear the flag.
    publish($this, $this->adult, $pack->refresh(), ['title' => 'Mine', 'shelf' => 'learning', 'questions' => [q(['id' => $question->id, 'text' => 'Still wrong'])]]);
    expect($question->refresh()->review_state)->toBe('flagged');

    publish($this, $this->steward, $pack->refresh(), ['title' => 'Mine', 'shelf' => 'learning', 'questions' => [q(['id' => $question->id, 'text' => 'Right one'])]]);
    expect($question->refresh()->text)->toBe('Right one')->and($question->review_state)->toBe('reviewed')
        ->and(Flag::query()->sole()->resolution)->toBe('corrected');
    $this->actingAs($this->other)->get("/practice/{$pack->id}")->assertSee('Right one');
});

// The sermon picker and the library text ----------------------------------

it('searches the catalogue by title, year or code', function () {
    $this->actingAs($this->adult);
    $codes = fn (string $q) => collect($this->getJson('/studio/sermons?q='.urlencode($q))->assertOk()->json('sermons'))->pluck('code');

    expect($codes('Faith Is the Substance'))->toContain('47-0412')
        ->and($codes('65-1127B'))->toContain('65-1127B')
        ->and($codes('1947'))->each->toStartWith('47-')
        ->and($codes('1947 faith'))->toContain('47-0412')
        ->and($codes('zzzz nothing'))->toBeEmpty();
    expect($this->getJson('/studio/sermons?q=47-0412')->json('sermons.0.label'))->toBe('47-0412 · Faith Is the Substance · April 12th, 1947 · Oakland, CA');
});

it('installs the library text from an archive, makes it searchable, and attaches exact quotes', function (string $type) {
    $result = app(SermonText::class)->install(fixtureArchive($type));
    expect($result)->toBe(['sermons' => 2, 'paragraphs' => 3])
        ->and(app(SermonText::class)->installed())->toBeTrue()
        ->and(Sermon::query()->where('code', '99-9999')->exists())->toBeFalse();

    // Stored byte for byte.
    $text = "We hardly know each night where we’re going to be at. That’s just, I think the, about the third move…\u{00a0}Café — ok.";
    $sermon = Sermon::query()->where('code', '47-0412')->sole();
    expect(SermonParagraph::query()->where('sermon_id', $sermon->id)->where('number', 2)->value('text'))->toBe($text);

    $this->actingAs($this->adult);
    $this->getJson('/studio/sermons/47-0412/2')->assertOk()->assertJson(['text' => $text, 'number' => 2]);
    $this->getJson('/studio/sermons/47-0412/99')->assertNotFound();
    expect($this->getJson('/studio/text?q=gadgets+recording')->json('results'))->toHaveCount(1)
        ->and($this->getJson('/studio/text?q=gadgets')->json('results.0'))->toMatchArray(['code' => '47-0412', 'number' => 1])
        ->and($this->getJson('/studio/text?q=borned&code=47-0412')->json('results'))->toBe([]);

    // "Quote this": a continuous part of the paragraph is attached exactly.
    $quote = 'where we’re going to be at. That’s just, I think the, about the third move…';
    $pack = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $pack, ['title' => 'M', 'shelf' => 'message', 'questions' => [q(['sermon' => '47-0412', 'paragraph' => 2, 'quote' => $quote])]])
        ->assertSessionHasNoErrors();
    $question = $pack->questions()->sole();
    expect($question->quote)->toBe($quote)->and(strlen($question->quote))->toBe(strlen($quote));

    // Practice shows it with its title, code and paragraph number.
    $this->post("/practice/{$pack->id}", ['question' => $question->id, 'n' => 1, 'choice' => 1]);
    $this->get("/practice/{$pack->id}?n=1")->assertSee(e($quote), false)->assertSee('Faith Is the Substance')->assertSee('47-0412')->assertSee('paragraph 2');

    // Words that are not word for word in that paragraph are refused.
    foreach (['where we are going to be at', 'gadgets for recording.', $quote.' extra', 'x'.$quote] as $wrong) {
        publish($this, $this->adult, $pack->refresh(), ['title' => 'M', 'shelf' => 'message', 'questions' => [q(['id' => $question->id, 'sermon' => '47-0412', 'paragraph' => 2, 'quote' => $wrong])]])
            ->assertSessionHasErrors(['questions.0.quote' => 'Question 1: the quote is not word for word in that paragraph.']);
    }
    expect($question->refresh()->quote)->toBe($quote);
})->with(['zip', 'tar.gz']);

it('attaches no quote without the library text, and keeps one already stored', function () {
    $pack = app(Packs::class)->newDraft($this->adult);
    publish($this, $this->adult, $pack, ['title' => 'M', 'shelf' => 'message', 'questions' => [q(['sermon' => '47-0412', 'paragraph' => 1, 'quote' => 'Anything I like'])]])
        ->assertSessionHasErrors(['questions.0.quote' => 'Question 1: a quote can only be attached from the installed sermon text.']);

    // A starter quote stays as it is when a steward corrects the question's wording.
    $starter = ['key' => 'test-starter', 'title' => 'S', 'cover' => '🕊️', 'seconds' => 15, 'description' => '',
        'questions' => [['text' => 'How much?', 'answers' => ['Five pounds', 'Ten pounds'], 'correct' => 0, 'sermon' => '50-0820A', 'paragraph' => 26,
            'quote' => 'When I was borned, I weighed five pounds, little bitty boy.']]];
    app(Packs::class)->seedStarter($starter, 'message');
    $s = Pack::query()->where('starter_key', 'test-starter')->sole();
    $sq = $s->questions()->sole();
    publish($this, $this->steward, $s, ['title' => 'S', 'shelf' => 'message', 'questions' => [q(['id' => $sq->id, 'text' => 'How much did he weigh?', 'answers' => ['Five pounds', 'Ten pounds'], 'correct' => 0,
        'sermon' => '50-0820A', 'paragraph' => 26, 'quote' => $sq->quote])]])->assertSessionHasNoErrors();
    expect($sq->refresh()->text)->toBe('How much did he weigh?')->and($sq->quote)->toBe('When I was borned, I weighed five pounds, little bitty boy.');
    // But it cannot be changed.
    publish($this, $this->steward, $s, ['title' => 'S', 'shelf' => 'message', 'questions' => [q(['id' => $sq->id, 'sermon' => '50-0820A', 'paragraph' => 26, 'quote' => 'When I was born, I weighed five pounds.'])]])
        ->assertSessionHasErrors('questions.0.quote');
});

it('removes the library text, leaving stored quotes alone', function () {
    app(SermonText::class)->install(fixtureArchive());
    $this->actingAs($this->steward)->get('/steward/sermon-library')->assertOk()->assertSee('Installed: 2 sermons, 3 paragraphs');

    Livewire::actingAs($this->steward)->test(SermonLibrary::class)->callAction('remove');
    expect(SermonParagraph::query()->count())->toBe(0)->and(app(SermonText::class)->installed())->toBeFalse();
    $this->actingAs($this->steward)->get('/steward/sermon-library')->assertSee('Not installed.')->assertSee('1,206 sermons');
    expect($this->actingAs($this->adult)->getJson('/studio/text?q=gadgets')->json('results'))->toBe([]);
});

it('installs from the steward screen in the background: by download, or from an uploaded archive', function () {
    Queue::fake();
    Livewire::actingAs($this->steward)->test(SermonLibrary::class)->callAction('download');
    Queue::assertPushed(InstallSermonText::class, fn ($job) => $job->source === 'download');

    $this->actingAs($this->adult)->get('/steward/sermon-library')->assertForbidden();
});

it('downloads only the pinned commit', function () {
    Http::fake(['*' => Http::response(file_get_contents(fixtureArchive()))]);
    expect(app(SermonText::class)->download())->toBe(['sermons' => 2, 'paragraphs' => 3]);
    Http::assertSent(fn ($request) => $request->url() === 'https://codeload.github.com/philipatosam/bro-william-branham-sermon-library/zip/'.config('familyfun.sermon_library.commit'));
});

it('records a failed install and keeps the platform working', function () {
    $bad = sys_get_temp_dir().'/ff-bad-'.uniqid().'.zip';
    file_put_contents($bad, 'not an archive');
    expect(fn () => app(SermonText::class)->install($bad))->toThrow(RuntimeException::class);
    expect(app(Settings::class)->sermonText()['state'])->toBe('failed');
    $this->actingAs($this->steward)->get('/steward/sermon-library')->assertOk()->assertSee('The last install did not finish');
});

// Scripture references ----------------------------------------------------------

it('reads and checks King James references', function () {
    expect(Scripture::normalise('Daniel 6:16'))->toBe('Daniel 6:16')
        ->and(Scripture::normalise('daniel 6:16'))->toBe('Daniel 6:16')
        ->and(Scripture::normalise('Genesis 6:13-14'))->toBe('Genesis 6:13-14')
        ->and(Scripture::normalise('Psalm 23:1'))->toBe('Psalms 23:1')
        ->and(Scripture::normalise('1 Samuel 17:49 - 50'))->toBe('1 Samuel 17:49-50')
        ->and(Scripture::normalise('Song of Solomon 2:1'))->toBe('Song of Solomon 2:1')
        ->and(Scripture::normalise('Jude 2:1'))->toBeNull()
        ->and(Scripture::normalise('Genesis 51:1'))->toBeNull()
        ->and(Scripture::normalise('Genesis 1:14-12'))->toBeNull()
        ->and(Scripture::normalise('Genesis 1:177'))->toBeNull()
        ->and(Scripture::normalise('Maccabees 1:1'))->toBeNull()
        ->and(Scripture::normalise('Genesis'))->toBeNull()
        ->and(Scripture::make('Exodus', '14', '21', '22'))->toBe('Exodus 14:21-22')
        ->and(Scripture::make('Exodus', '14', '', ''))->toBeNull()
        ->and(count(Scripture::books()))->toBe(66);
});
