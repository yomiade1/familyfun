<?php

use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use App\Models\Flag;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use App\Support\Articles;
use App\Support\ArticleText;
use App\Support\Scripture;
use App\Support\Settings;
use Database\Seeders\ArticleSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;
use Livewire\Livewire;

// Milestone 10: Discover, the family encyclopedia.

uses(RefreshDatabase::class);

afterEach(fn () => SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false);

beforeEach(function () {
    $this->steward = completeSetup();
    $this->seed(DatabaseSeeder::class);
    $this->adult = Person::factory()->create(['name' => 'Uncle Tobi']);
    $this->other = Person::factory()->create(['name' => 'Auntie Ngozi']);
    $this->child = Person::factory()->child($this->adult)->create(['name' => 'Little Femi']);
});

/** A Learning article as the editor's form sends it. */
function learningArticle(array $overrides = []): array
{
    return $overrides + [
        'title' => 'The Niger River', 'shelf' => 'learning', 'topic' => 'geography',
        'summary' => 'West Africa’s great river.', 'body' => "The Niger is the main river of West Africa.\n\nIt flows into the Gulf of Guinea.",
        'passages' => [['sermon' => '', 'paragraph' => '', 'quote' => '']],
    ];
}

/** A grown-up's new draft, then the form sent to publish it. */
function publishArticle($test, Person $by, array $form)
{
    $test->actingAs($by)->post('/studio/articles')->assertRedirect();
    $article = Article::query()->where('author_id', $by->id)->latest('id')->first();

    return [$article, $test->actingAs($by)->put("/studio/articles/{$article->id}", $form + ['intent' => 'publish'])];
}

// Starter content -----------------------------------------------------------

it('seeds at least twenty Learning articles across five subjects, each with its own quiz, live and not yet reviewed', function () {
    $learning = Article::query()->where('shelf', 'learning')->with('pack.questions')->get();

    expect($learning->count())->toBeGreaterThanOrEqual(20)
        ->and($learning->pluck('topic')->unique()->sort()->values()->all())->toBe(['geography', 'history', 'language', 'numbers', 'science']);
    foreach (Article::query()->with('pack')->get() as $article) {
        expect($article->status)->toBe('approved')->and($article->origin)->toBe('starter')->and($article->starter)->toBeTrue()
            ->and($article->review_state)->toBe('unreviewed')
            ->and($article->pack)->not->toBeNull()
            ->and($article->pack->shelf)->toBe($article->shelf)
            ->and($article->pack->questions()->count())->toBeGreaterThanOrEqual(5);
    }
    // Each Learning quiz is the article's own.
    expect($learning->pluck('pack_id')->unique()->count())->toBe($learning->count());
});

it('seeds at least ten Message articles built from quotes with their sermon, paragraph and words, and the sermon facts', function () {
    $message = Article::query()->where('shelf', 'message')->with('sermon')->get();
    expect($message->count())->toBeGreaterThanOrEqual(10)
        ->and($message->pluck('sermon.code')->unique()->count())->toBeGreaterThanOrEqual(10);

    $file = collect(require database_path('data/articles/message.php'))->keyBy('key');
    foreach ($message as $article) {
        expect($article->sermon)->not->toBeNull()
            ->and($article->ref_paragraph)->toBeGreaterThan(0)
            ->and($article->quote)->toBe($article->passages[0]['quote'])
            ->and($article->passages)->toBe($file[$article->starter_key]['passages'])
            // No words of our own: the summary only names the sermon from the catalogue.
            ->and($article->body)->toBeNull()
            ->and($article->summary)->toContain($article->sermon->title)->toContain($article->sermon->location)
            ->and($article->year)->toBe((int) substr($article->sermon->date_text, -4));
        foreach ($article->passages as $p) {
            expect(Sermon::query()->where('code', $p['sermon'])->exists())->toBeTrue()
                ->and($p['paragraph'])->toBeGreaterThan(0)->and($p['quote'])->not->toBe('');
        }
        // Every question of its quiz quotes one of the article's passages.
        foreach ($article->pack->questions as $q) {
            $inArticle = collect($article->passages)->contains(fn ($p) => $p['paragraph'] === $q->ref_paragraph && str_contains($p['quote'], $q->quote));
            expect($inArticle, "{$article->starter_key}: {$q->text}")->toBeTrue();
        }
    }
});

it('seeds Bible articles whose every sentence cites a King James verse', function () {
    $bible = Article::query()->where('shelf', 'bible')->get();
    expect($bible)->not->toBeEmpty();
    foreach ($bible as $article) {
        expect(Scripture::normalise($article->ref_scripture))->toBe($article->ref_scripture)
            ->and($article->year)->toBeNull();
        foreach (preg_split('/(?<=\)\.)\s+/', ArticleText::plain($article->body)) as $sentence) {
            expect(preg_match('/\(([^()]+)\)\.$/', $sentence, $m), "{$article->title}: $sentence")->toBe(1)
                ->and(Scripture::normalise($m[1]), $m[1])->toBe($m[1]);
        }
    }
});

it('lists every seeded Message article quote and new Message question in docs/CONTENT-REVIEW.md', function () {
    $doc = file_get_contents(base_path('docs/CONTENT-REVIEW.md'));
    foreach (Article::query()->where('shelf', 'message')->get() as $article) {
        foreach ($article->passages as $p) {
            expect($doc)->toContain('| '.$article->starter_key.' | '.$p['sermon'].' | '.$p['paragraph'].' | '.str_replace('|', '\|', $p['quote']).' |');
        }
    }
    foreach (Article::query()->whereIn('shelf', ['bible', 'learning'])->get() as $article) {
        expect($doc)->toContain('`'.$article->starter_key.'`');
    }
});

it('seeds safely on every start: nothing doubled, a steward’s changes kept, removed articles stay removed', function () {
    $count = Article::query()->count();
    Article::query()->where('starter_key', 'article-learning-nile')->sole()->update(['title' => 'Changed']);
    Article::query()->where('starter_key', 'article-bible-noah')->sole()->delete();

    $this->seed(ArticleSeeder::class);

    expect(Article::query()->count())->toBe($count - 1)
        ->and(Article::query()->where('starter_key', 'article-learning-nile')->value('title'))->toBe('Changed');
});

it('refuses starter content that breaks the rules', function () {
    $articles = app(Articles::class);
    expect(fn () => $articles->seedStarter(['key' => 'x-bible', 'title' => 'X', 'topic' => 'stories', 'body' => 'Text.'], 'bible'))
        ->toThrow(RuntimeException::class, 'needs its place in Scripture')
        ->and(fn () => $articles->seedStarter(['key' => 'x-message', 'title' => 'X', 'topic' => 'sermons',
            'passages' => [['sermon' => '48-0302', 'paragraph' => 20]]], 'message'))
        ->toThrow(RuntimeException::class, 'needs the words themselves')
        ->and(fn () => $articles->seedStarter(['key' => 'x-pack', 'title' => 'X', 'topic' => 'science', 'body' => 'x', 'pack' => 'nope'], 'learning'))
        ->toThrow(RuntimeException::class, 'not a starter pack');
});

// Browsing and reading --------------------------------------------------------

it('shows Discover with its three shelves to everyone signed in, and nobody else', function () {
    $this->get('/discover')->assertRedirect('/');
    foreach ([$this->steward, $this->adult, $this->child] as $person) {
        $this->actingAs($person)->get('/discover')->assertOk()
            ->assertSee('The family encyclopedia')->assertSee('The River Nile')->assertSee('Noah and the Ark')->assertSee('Experiences, 1948')
            ->assertSee('<a href="/discover"  aria-current="page" >', false);
    }
});

it('searches, and browses by shelf and topic', function () {
    $this->actingAs($this->child)->get('/discover?q=pyramid')->assertOk()
        ->assertSee('The Pyramids of Giza')->assertDontSee('Noah and the Ark')->assertSee('1 article matches.');
    $this->actingAs($this->child)->get('/discover?q=KHUFU')->assertSee('The Pyramids of Giza');
    $this->actingAs($this->child)->get('/discover?shelf=learning&topic=numbers')->assertOk()
        ->assertSee('Roman Numerals')->assertDontSee('Mount Everest')->assertDontSee('Noah and the Ark');
    $this->actingAs($this->child)->get('/discover?shelf=bible')->assertSee('Noah and the Ark')->assertDontSee('Roman Numerals');
    $this->actingAs($this->child)->get('/discover?q=zzzzzz')->assertSee('No articles match.');
});

it('shows an article in large type with its references and its quiz, which a child can play', function () {
    $nile = Article::query()->where('starter_key', 'article-learning-nile')->sole();
    $this->actingAs($this->child)->get("/discover/{$nile->id}")->assertOk()
        ->assertSee('<h2>Flowing north</h2>', false)->assertSee('class="art-text"', false)
        ->assertSee('id="read-aloud"', false)
        ->assertSee('/practice/'.$nile->pack_id.'?again=1', false)
        ->assertDontSee('Flag this article');
    $this->actingAs($this->child)->get("/practice/{$nile->pack_id}")->assertOk()->assertSee('Question 1 of 5');

    $message = Article::query()->where('starter_key', 'article-message-experiences-1948')->sole();
    $this->actingAs($this->adult)->get("/discover/{$message->id}")->assertOk()
        ->assertSee('48-0302')->assertSee('paragraph 38')->assertSee('March 2nd, 1948')->assertSee('Phoenix, AZ')
        ->assertSee(e('Out of the store stepped a man with the blue overalls on, yellow corduroy cap, and a white mustache.'), false)
        ->assertSee('Flag this article');

    $bible = Article::query()->where('starter_key', 'article-bible-noah')->sole();
    $this->actingAs($this->adult)->get("/discover/{$bible->id}")->assertSee('Read it in the Bible: Genesis 6:14');
});

it('formats simple text safely', function () {
    $html = (string) ArticleText::html("## A heading\nA **bold** and _slanted_ line\nnext line\n\n- one\n- two\n\n<script>alert(1)</script>");
    expect($html)->toBe("<h2>A heading</h2>\n<p>A <strong>bold</strong> and <em>slanted</em> line<br>next line</p>\n<ul><li>one</li><li>two</li></ul>\n<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>")
        ->and(ArticleText::plain("## Head\n- **one**"))->toBe('Head one');
});

it('places dated articles on the timeline in order, and the Bible’s own articles in the order of its books', function () {
    $html = $this->actingAs($this->child)->get('/discover/timeline')->assertOk()->getContent();
    $order = ['The Pyramids of Giza', 'The Story of Zero', 'The Printing Press', 'The First Aeroplane Flight', 'Experiences, 1948', 'Mount Everest', 'People on the Moon'];
    $positions = array_map(fn ($t) => strpos($html, e($t)), $order);
    expect($positions)->not->toContain(false)->and($positions)->toBe(collect($positions)->sort()->values()->all());
    expect($html)->toContain('about 2560 BC')->toContain('In the order of the Bible');
    $bible = array_map(fn ($t) => strpos($html, e($t)), ['In the Beginning', 'Noah and the Ark', 'Moses and the Exodus', 'The Birth of Jesus', 'The Acts of the Apostles']);
    expect($bible)->toBe(collect($bible)->sort()->values()->all());

    $this->actingAs($this->child)->get('/discover/timeline?shelf=message')->assertOk()
        ->assertSee('Experiences, 1948')->assertDontSee('Mount Everest')->assertDontSee('In the order of the Bible');
});

it('puts articles with a place on the atlas, with a list that does everything the globe does', function () {
    $everest = Article::query()->where('starter_key', 'article-learning-everest')->sole();
    $this->actingAs($this->child)->get('/discover/atlas')->assertOk()
        ->assertSee('id="atlas-globe"', false)->assertSee('Every place')
        ->assertSee('href="/discover/'.$everest->id.'"', false)->assertSee('Bethlehem')->assertSee('Zurich, Switzerland')
        ->assertSee('"name":"Mount Everest","lat":27.99,"lon":86.93', false);
});

// Writing -----------------------------------------------------------------

it('lets an adult write a Learning article with a quiz: it is in Discover at once, not yet reviewed, and on the review list', function () {
    $quiz = Pack::query()->where('starter_key', 'learning-africa')->sole();
    [$article, $response] = publishArticle($this, $this->adult, learningArticle(['pack' => $quiz->id, 'year' => '1830', 'place' => 'Lokoja', 'lat' => '7.80', 'lon' => '6.74']));
    $response->assertRedirect("/discover/{$article->id}");

    $article->refresh();
    expect($article->status)->toBe('approved')->and($article->review_state)->toBe('unreviewed')
        ->and($article->pack_id)->toBe($quiz->id)->and($article->year)->toBe(1830)->and($article->lat)->toBe(7.8);
    $this->actingAs($this->child)->get('/discover')->assertSee('The Niger River');
    $this->actingAs($this->child)->get("/discover/{$article->id}")->assertOk()->assertSee('/practice/'.$quiz->id, false)->assertSee('Written by Uncle Tobi');
    $this->actingAs($this->steward)->get('/home')->assertSee('Discover articles not yet reviewed');
    Livewire::actingAs($this->steward)->test(ListArticles::class)->searchTable('The Niger River')->assertCanSeeTableRecords([$article]);
    // Its author sees it in the Studio.
    $this->actingAs($this->adult)->get('/studio')->assertSee('My articles')->assertSee('The Niger River');
});

it('keeps a draft as the author types, shown to nobody else', function () {
    $this->actingAs($this->adult)->post('/studio/articles');
    $article = Article::query()->where('author_id', $this->adult->id)->sole();
    $this->actingAs($this->adult)->postJson("/studio/articles/{$article->id}/draft", learningArticle())->assertOk();
    expect($article->refresh()->draft['title'])->toBe('The Niger River')->and($article->status)->toBe('draft');
    $this->actingAs($this->adult)->get("/studio/articles/{$article->id}")->assertOk()->assertSee('value="The Niger River"', false);
    $this->actingAs($this->other)->get("/discover/{$article->id}")->assertNotFound();
    $this->actingAs($this->other)->get("/studio/articles/{$article->id}")->assertForbidden();
});

it('does not let a child open the article editor or write an article', function () {
    $this->actingAs($this->child)->post('/studio/articles')->assertForbidden();
    $this->actingAs($this->child)->get('/studio')->assertOk()->assertDontSee('My articles');
    expect(Article::query()->whereNotNull('author_id')->count())->toBe(0);
});

it('refuses a Bible article without its Scripture reference, by form or by direct request', function () {
    [$article, $response] = publishArticle($this, $this->adult, learningArticle(['shelf' => 'bible', 'topic' => 'stories']));
    $response->assertSessionHasErrors('scripture');
    expect($article->refresh()->status)->toBe('draft');

    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle(['shelf' => 'bible', 'topic' => 'stories', 'scripture' => 'Hezekiah 3:4']))
        ->assertSessionHasErrors('scripture');
    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle(['shelf' => 'bible', 'topic' => 'stories', 'book' => 'Genesis', 'chapter' => '6', 'verse' => '14']))
        ->assertRedirect("/discover/{$article->id}");
    expect($article->refresh()->ref_scripture)->toBe('Genesis 6:14')->and($article->status)->toBe('approved');
});

it('refuses a Message article without a quote from a catalogued sermon and paragraph', function () {
    $message = ['shelf' => 'message', 'topic' => 'sermons', 'body' => ''];
    [$article, $response] = publishArticle($this, $this->adult, learningArticle($message));
    $response->assertSessionHasErrors('passages');

    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle($message + ['passages' => [['sermon' => '99-9999', 'paragraph' => '1', 'quote' => 'x']]]))
        ->assertSessionHasErrors('passages.0.sermon');
    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle($message + ['passages' => [['sermon' => '48-0302', 'paragraph' => '']]]))
        ->assertSessionHasErrors(['passages.0.paragraph', 'passages.0.quote']);
    // Without the library text installed, a quote cannot be typed in.
    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle($message + ['passages' => [['sermon' => '48-0302', 'paragraph' => '38', 'quote' => 'A man.']]]))
        ->assertSessionHasErrors('passages.0.quote');
    expect($article->refresh()->status)->toBe('draft');
});

it('keeps a Message article’s quotes exact, byte for byte, against the installed text', function () {
    $sermon = Sermon::query()->where('code', '48-0302')->sole();
    $text = 'Out of the store stepped a man with the blue overalls on, yellow corduroy cap, and a white mustache. Mrs. Brace…';
    SermonParagraph::query()->insert(['sermon_id' => $sermon->id, 'number' => 38, 'text' => $text]);
    app(Settings::class)->set(['sermon_text' => ['state' => 'installed']]);
    $exact = 'yellow corduroy cap, and a white mustache.';
    $message = ['shelf' => 'message', 'topic' => 'sermons', 'body' => ''];

    [$article, $response] = publishArticle($this, $this->adult, learningArticle($message + ['passages' => [['sermon' => '48-0302', 'paragraph' => '38', 'quote' => 'yellow corduroy hat']]]));
    $response->assertSessionHasErrors('passages.0.quote');
    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle($message + ['passages' => [['sermon' => '48-0302', 'paragraph' => '38', 'quote' => $exact]]]))
        ->assertRedirect("/discover/{$article->id}");
    $article->refresh();
    expect($article->quote)->toBe($exact)->and($article->sermon_id)->toBe($sermon->id)->and($article->ref_paragraph)->toBe(38)
        ->and($article->passages)->toBe([['sermon' => '48-0302', 'paragraph' => 38, 'quote' => $exact]]);
    $this->actingAs($this->child)->get("/discover/{$article->id}")->assertSee(e($exact), false)->assertSee('Experiences')->assertSee('paragraph 38');
});

it('makes family Bible and Message articles wait for a steward when the approval setting is on', function () {
    app(Settings::class)->set(['approval_required' => true]);
    [$article] = publishArticle($this, $this->adult, learningArticle(['shelf' => 'bible', 'topic' => 'stories', 'scripture' => 'Genesis 6:14', 'title' => 'The Ark']));
    expect($article->refresh()->status)->toBe('pending');
    $this->actingAs($this->other)->get("/discover/{$article->id}")->assertNotFound();
    $this->actingAs($this->other)->get('/discover')->assertDontSee('The Ark<', false);
    $this->actingAs($this->steward)->get("/discover/{$article->id}")->assertOk()->assertSee('Waiting for approval');
    $this->actingAs($this->steward)->get('/home')->assertSee('article waiting for approval');

    Livewire::actingAs($this->steward)->test(ListArticles::class)->callTableAction('approve', $article);
    expect($article->refresh()->status)->toBe('approved');
    $this->actingAs($this->other)->get("/discover/{$article->id}")->assertOk();

    // A Learning article does not wait.
    [$learning] = publishArticle($this, $this->adult, learningArticle());
    expect($learning->refresh()->status)->toBe('approved');
});

it('hides a flagged article from the family at once, until a steward restores it', function () {
    $article = Article::query()->where('starter_key', 'article-message-finland')->sole();
    $this->actingAs($this->adult)->from("/discover/{$article->id}")
        ->post('/flags', ['type' => 'article', 'id' => $article->id, 'reason' => 'Please check this one'])->assertRedirect('/discover');

    expect($article->refresh()->review_state)->toBe('flagged')
        ->and(Flag::query()->where('flaggable_type', Article::class)->sole()->reason)->toBe('Please check this one');
    $this->actingAs($this->child)->get("/discover/{$article->id}")->assertNotFound();
    $this->actingAs($this->child)->get('/discover')->assertDontSee('A Meeting in Finland');
    $this->actingAs($this->child)->get('/discover/timeline')->assertDontSee('A Meeting in Finland');
    $this->actingAs($this->steward)->get("/discover/{$article->id}")->assertOk()->assertSee('Flagged: hidden from the family');
    $this->actingAs($this->steward)->get('/home')->assertSee('<b>1</b> flagged item', false);

    Livewire::actingAs($this->steward)->test(ListArticles::class)->callTableAction('restore', $article);
    expect($article->refresh()->review_state)->toBe('reviewed')
        ->and(Flag::query()->sole()->resolution)->toBe('restored');
    $this->actingAs($this->child)->get("/discover/{$article->id}")->assertOk();
});

it('does not let a child flag an article', function () {
    $article = Article::query()->first();
    $this->actingAs($this->child)->post('/flags', ['type' => 'article', 'id' => $article->id, 'reason' => 'no'])->assertForbidden();
    expect($article->refresh()->review_state)->toBe('unreviewed');
});

it('lets a steward mark an article reviewed and remove one for good', function () {
    $nile = Article::query()->where('starter_key', 'article-learning-nile')->sole();
    $zero = Article::query()->where('starter_key', 'article-learning-zero')->sole();
    Livewire::actingAs($this->steward)->test(ListArticles::class)->callTableAction('reviewed', $nile)->callTableAction('remove', $zero);
    expect($nile->refresh()->review_state)->toBe('reviewed')->and($zero->refresh()->trashed())->toBeTrue();
    $this->actingAs($this->child)->get("/discover/{$zero->id}")->assertNotFound();
    $this->seed(ArticleSeeder::class);
    expect(Article::query()->where('starter_key', 'article-learning-zero')->exists())->toBeFalse();
});

// Pictures ------------------------------------------------------------------

it('makes an uploaded picture small, keeps it on the install, and shows it only to the family', function () {
    Storage::fake('local');
    $big = UploadedFile::fake()->image('photo.jpg', 3000, 2000);
    [$article, $response] = publishArticle($this, $this->adult, learningArticle(['image' => $big, 'image_alt' => 'The river at sunset']));
    $response->assertRedirect("/discover/{$article->id}");
    $article->refresh();

    expect($article->image)->toStartWith('articles/')->and(max($article->image_width, $article->image_height))->toBeLessThanOrEqual(800)
        ->and($article->image_width)->toBe(800)->and($article->image_height)->toBe(533);
    Storage::disk('local')->assertExists($article->image);
    expect(strlen(Storage::disk('local')->get($article->image)))->toBeLessThanOrEqual(config('familyfun.article_image_bytes'));

    // Lazy, and not fetched until the page script asks (data saver waits for a tap).
    $html = $this->actingAs($this->child)->get("/discover/{$article->id}")->assertOk()->getContent();
    expect($html)->toContain('data-src="/discover/'.$article->id.'/picture?v=')
        ->toMatch('#<img alt="The river at sunset" width="800" height="533" loading="lazy" decoding="async" hidden/>#')
        ->toContain('Show the picture')->toContain('<noscript><img src="/discover/'.$article->id.'/picture');
    $this->actingAs($this->child)->get("/discover/{$article->id}/picture")->assertOk()->assertHeader('Cache-Control', 'immutable, max-age=604800, private');
    auth()->logout();
    $this->get("/discover/{$article->id}/picture")->assertRedirect('/');

    // Removing it deletes the file.
    $path = $article->image;
    $this->actingAs($this->adult)->put("/studio/articles/{$article->id}", learningArticle(['remove_image' => '1', 'intent' => 'publish']));
    expect($article->refresh()->image)->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

it('refuses a file that is not a picture', function () {
    Storage::fake('local');
    [$article, $response] = publishArticle($this, $this->adult, learningArticle(['image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]));
    $response->assertSessionHasErrors('image');
    expect($article->refresh()->image)->toBeNull();
});
