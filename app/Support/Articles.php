<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Game;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;

/**
 * The rules for Discover articles, in one place for the article editor and
 * the starter seeder. They are the pack rules (App\Support\Packs):
 *
 * - A Bible article needs a Scripture reference. A Message article needs at
 *   least one quote, each with a sermon from the catalogue and a paragraph
 *   number; a quote is only ever an exact, continuous part of the paragraph
 *   it cites (checked against the installed text, or kept as stored).
 * - A grown-up's article publishes at once, "not yet reviewed"; with the
 *   steward setting on, family Bible and Message articles wait for a
 *   steward. Children read articles but do not write them.
 * - Review and flags work exactly as for packs.
 *
 * "Article data" is a plain array: title, shelf, topic, summary, body,
 * scripture (or book, chapter, verse and to from the picker), passages (each
 * sermon, paragraph and quote), pack (an id), year, era (ad or bc), about,
 * place, lat, lon and image_alt.
 */
class Articles
{
    public function __construct(private Packs $packs) {}

    /** @return list<string> */
    public static function topics(string $shelf): array
    {
        return config("familyfun.article_topics.$shelf", []);
    }

    public function newDraft(Person $author): Article
    {
        $data = $this->blankData();

        return Article::query()->create([
            'title' => '', 'shelf' => $data['shelf'], 'topic' => $data['topic'], 'author_id' => $author->id,
            'status' => Pack::DRAFT, 'origin' => 'family', 'review_state' => Article::UNREVIEWED, 'draft' => $data,
        ]);
    }

    /** @return array<string, mixed> */
    public function blankData(): array
    {
        return ['title' => '', 'shelf' => 'learning', 'topic' => self::topics('learning')[0], 'summary' => '', 'body' => '',
            'scripture' => null, 'passages' => [$this->blankPassage()], 'pack' => null, 'year' => null, 'era' => 'ad',
            'about' => false, 'place' => '', 'lat' => null, 'lon' => null, 'image_alt' => ''];
    }

    /** @return array{sermon: null, paragraph: null, quote: null} */
    public function blankPassage(): array
    {
        return ['sermon' => null, 'paragraph' => null, 'quote' => null];
    }

    /** The autosaved draft if there is one, otherwise the article as published. */
    public function editorData(Article $article): array
    {
        return is_array($article->draft) ? $this->clean($article->draft) : $this->dataOf($article);
    }

    /** @return array<string, mixed> */
    public function dataOf(Article $article): array
    {
        return [
            'title' => $article->title, 'shelf' => $article->shelf, 'topic' => $article->topic,
            'summary' => (string) $article->summary, 'body' => (string) $article->body, 'scripture' => $article->ref_scripture,
            'passages' => array_values(array_map(fn ($p) => ['sermon' => $p['sermon'] ?? null, 'paragraph' => $p['paragraph'] ?? null,
                'quote' => $p['quote'] ?? null], $article->passages ?? [])) ?: [$this->blankPassage()],
            'pack' => $article->pack_id, 'year' => $article->year === null ? null : abs($article->year),
            'era' => ($article->year ?? 0) < 0 ? 'bc' : 'ad', 'about' => $article->year_about,
            'place' => (string) $article->place, 'lat' => $article->lat, 'lon' => $article->lon, 'image_alt' => (string) $article->image_alt,
        ];
    }

    /**
     * Request or file input made into article data: known keys only,
     * trimmed and cut to length. Quotes are never trimmed or changed.
     *
     * @return array<string, mixed>
     */
    public function clean(array $input): array
    {
        $str = fn ($v, int $max) => is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';
        $int = fn ($v) => is_numeric($v) ? (int) $v : null;
        $num = fn ($v) => is_numeric($v) ? round((float) $v, 5) : null;
        $shelf = in_array($input['shelf'] ?? null, Game::SHELVES, true) ? $input['shelf'] : 'learning';
        $topic = in_array($input['topic'] ?? null, self::topics($shelf), true) ? $input['topic'] : self::topics($shelf)[0];

        $scripture = $str($input['scripture'] ?? '', 64);
        if (($input['book'] ?? '') !== '' && ($input['book'] ?? null) !== null) {
            $scripture = Scripture::make((string) $input['book'], $input['chapter'] ?? null, $input['verse'] ?? null, $input['to'] ?? null)
                ?? trim(implode(' ', [$str($input['book'], 30), $str($input['chapter'] ?? '', 4).':'.$str($input['verse'] ?? '', 4)]));
        }

        $passages = [];
        foreach (array_values(array_filter((array) ($input['passages'] ?? []), 'is_array')) as $p) {
            if (count($passages) >= config('familyfun.article_passages_max')) {
                break;
            }
            $quote = is_string($p['quote'] ?? null) ? $p['quote'] : null;
            $passages[] = [
                'sermon' => ($code = $str($p['sermon'] ?? '', 16)) !== '' ? $code : null,
                'paragraph' => $int($p['paragraph'] ?? null),
                'quote' => $quote !== null && $quote !== '' ? $quote : null,
            ];
        }
        $body = is_string($input['body'] ?? null) ? str_replace(["\r\n", "\r"], "\n", trim($input['body'])) : '';

        return [
            'title' => $str($input['title'] ?? '', config('familyfun.article_title_max')),
            'shelf' => $shelf,
            'topic' => $topic,
            'summary' => $str($input['summary'] ?? '', config('familyfun.article_summary_max')),
            'body' => mb_substr($body, 0, config('familyfun.article_body_max')),
            'scripture' => $scripture !== '' ? $scripture : null,
            'passages' => $passages ?: [$this->blankPassage()],
            'pack' => $int($input['pack'] ?? null) ?: null,
            'year' => $int($input['year'] ?? null),
            'era' => ($input['era'] ?? 'ad') === 'bc' ? 'bc' : 'ad',
            'about' => filter_var($input['about'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'place' => $str($input['place'] ?? '', config('familyfun.article_place_max')),
            'lat' => $num($input['lat'] ?? null),
            'lon' => $num($input['lon'] ?? null),
            'image_alt' => $str($input['image_alt'] ?? '', config('familyfun.article_image_alt_max')),
        ];
    }

    /** Passages with anything in them. */
    private function realPassages(array $data): array
    {
        return array_values(array_filter($data['passages'], fn ($p) => $p['sermon'] !== null || $p['paragraph'] !== null || $p['quote'] !== null));
    }

    /**
     * What stops the article being published, keyed like the form's fields.
     * Drafts ($publish false) are stopped only by a sermon not in the catalogue.
     *
     * @param  bool  $starter  starter content: quotes are required, and kept when the text is not installed
     */
    public function errors(array $data, bool $publish = true, ?Article $article = null, ?Person $editor = null, bool $starter = false, ?int $starterPack = null): MessageBag
    {
        $errors = new MessageBag;
        foreach ($data['passages'] as $i => $p) {
            if ($p['sermon'] !== null && ! Sermon::query()->where('code', $p['sermon'])->exists()) {
                $errors->add("passages.$i.sermon", __('discover.errors.sermon_unknown', ['n' => $i + 1, 'code' => $p['sermon']]));
            }
        }
        if (! $publish) {
            return $errors;
        }

        if ($data['title'] === '') {
            $errors->add('title', __('discover.errors.title'));
        }
        if ($data['shelf'] !== 'message' && $data['body'] === '') {
            $errors->add('body', __('discover.errors.body'));
        }
        if ($data['shelf'] === 'bible') {
            if ($data['scripture'] === null) {
                $errors->add('scripture', __('discover.errors.scripture_needed'));
            } elseif (Scripture::normalise($data['scripture']) === null) {
                $errors->add('scripture', __('discover.errors.scripture_invalid'));
            }
        }
        if ($data['shelf'] === 'message') {
            $real = $this->realPassages($data);
            if (! $real) {
                $errors->add('passages', __('discover.errors.passage_needed'));
            }
            $stored = collect($article?->passages ?? []);
            foreach ($data['passages'] as $i => $p) {
                if (! in_array($p, $real, true)) {
                    continue;
                }
                $n = $i + 1;
                if ($p['sermon'] === null) {
                    $errors->add("passages.$i.sermon", __('discover.errors.passage_sermon', ['n' => $n]));
                }
                if ($p['paragraph'] === null || $p['paragraph'] < 1) {
                    $errors->add("passages.$i.paragraph", __('discover.errors.passage_paragraph', ['n' => $n]));
                }
                if ($p['quote'] === null && ($starter || $data['body'] === '')) {
                    $errors->add("passages.$i.quote", __('discover.errors.passage_quote', ['n' => $n]));
                }
                if ($p['quote'] !== null && $p['sermon'] !== null && $p['paragraph'] !== null && ! $errors->has("passages.$i.sermon")) {
                    if (! $this->quoteIsExact($p, $stored, $starter)) {
                        $errors->add("passages.$i.quote", __($this->textInstalled($p['sermon']) ? 'discover.errors.quote_mismatch' : 'discover.errors.quote_unverified', ['n' => $n]));
                    }
                }
            }
        }
        if ($data['pack'] !== null && $data['pack'] !== $starterPack) {
            $pack = Pack::query()->find($data['pack']);
            if (! $pack || ($editor && ! $pack->isVisibleTo($editor) && $pack->author_id !== $editor->id)) {
                $errors->add('pack', __('discover.errors.pack'));
            }
        }
        if ($data['year'] !== null && ($data['year'] < 1 || $data['year'] > ($data['era'] === 'bc' ? 5000 : 2100))) {
            $errors->add('year', __('discover.errors.year'));
        }
        $hasLat = $data['lat'] !== null;
        $hasLon = $data['lon'] !== null;
        if ($hasLat !== $hasLon || ($hasLat && (abs($data['lat']) > 90 || abs($data['lon']) > 180))) {
            $errors->add('lat', __('discover.errors.position'));
        } elseif ($hasLat && $data['place'] === '') {
            $errors->add('place', __('discover.errors.place'));
        }

        return $errors;
    }

    private function textInstalled(string $code): bool
    {
        $sermon = Sermon::query()->where('code', $code)->first();

        return $sermon && SermonParagraph::query()->where('sermon_id', $sermon->id)->exists();
    }

    /**
     * The same rule as a question's quote: with the text installed, found word
     * for word in the paragraph; without it, kept only as already stored (or
     * as shipped with the platform, checked by scripts/verify-quotes).
     */
    private function quoteIsExact(array $p, $stored, bool $starter): bool
    {
        $sermon = Sermon::query()->where('code', $p['sermon'])->first();
        if ($sermon && SermonParagraph::query()->where('sermon_id', $sermon->id)->exists()) {
            $text = SermonParagraph::query()->where('sermon_id', $sermon->id)->where('number', $p['paragraph'])->value('text');

            return $text !== null && str_contains($text, $p['quote']);
        }
        if ($starter) {
            return true;
        }

        return $stored->contains(fn ($s) => ($s['sermon'] ?? null) === $p['sermon'] && (int) ($s['paragraph'] ?? 0) === $p['paragraph'] && ($s['quote'] ?? null) === $p['quote']);
    }

    public function saveDraft(Article $article, array $input): array
    {
        $data = $this->clean($input);
        $errors = $this->errors($data, false, $article);
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->toArray());
        }
        $article->update(['draft' => $data]);

        return $data;
    }

    /** @throws ValidationException */
    public function publish(Article $article, array $input, Person $editor): Article
    {
        $data = $this->clean($input);
        $errors = $this->errors($data, true, $article, $editor);
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->toArray());
        }

        return DB::transaction(fn () => $this->write($article, $data, $editor));
    }

    /** @return array<string, mixed> the article's columns for clean, valid data */
    private function columns(array $data): array
    {
        $passages = $data['shelf'] === 'message' ? array_map(fn ($p) => ['sermon' => $p['sermon'], 'paragraph' => $p['paragraph'],
            'quote' => $p['quote']], $this->realPassages($data)) : [];
        $first = $passages[0] ?? null;

        return [
            'title' => $data['title'], 'shelf' => $data['shelf'], 'topic' => $data['topic'],
            'summary' => $data['summary'] !== '' ? $data['summary'] : null, 'body' => $data['body'] !== '' ? $data['body'] : null,
            'ref_scripture' => $data['shelf'] === 'bible' ? Scripture::normalise($data['scripture']) : null,
            'sermon_id' => $first ? Sermon::query()->where('code', $first['sermon'])->value('id') : null,
            'ref_paragraph' => $first['paragraph'] ?? null, 'quote' => $first['quote'] ?? null,
            'passages' => $passages ?: null,
            'pack_id' => $data['pack'],
            'year' => $data['year'] === null ? null : ($data['era'] === 'bc' ? -$data['year'] : $data['year']),
            'year_about' => $data['year'] !== null && $data['about'],
            'place' => $data['lat'] !== null ? $data['place'] : null, 'lat' => $data['lat'], 'lon' => $data['lon'],
            'image_alt' => $data['image_alt'] !== '' ? $data['image_alt'] : null,
        ];
    }

    private function write(Article $article, array $data, Person $editor): Article
    {
        $steward = $editor->isSteward();
        $status = $this->statusFor($data['shelf'], $editor);
        $flagged = $article->isFlagged();
        $article->fill($this->columns($data) + ['status' => $status, 'draft' => null]);
        if ($status === Pack::APPROVED && $article->getOriginal('status') !== Pack::APPROVED) {
            $article->approved_at = now();
            $article->approved_by = null;
        }
        if ($steward) {
            $article->review_state = Article::REVIEWED;
            $article->reviewed_by = $editor->id;
            $article->reviewed_at = now();
            if ($flagged) {
                $article->flags()->open()->update(['resolution' => 'corrected', 'resolved_by' => $editor->id, 'resolved_at' => now()]);
            }
        } elseif (! $flagged) {
            $article->review_state = Article::UNREVIEWED;
            $article->reviewed_by = null;
            $article->reviewed_at = null;
        }
        $article->save();

        return $article;
    }

    public function statusFor(string $shelf, Person $editor): string
    {
        if ($editor->isSteward()) {
            return Pack::APPROVED;
        }

        return Article::needsSteward($shelf) ? Pack::PENDING : Pack::APPROVED;
    }

    public function approve(Article $article, Person $by): void
    {
        $article->update(['status' => Pack::APPROVED, 'approved_by' => $by->id, 'approved_at' => now()]);
    }

    public function reject(Article $article, Person $by): void
    {
        $article->update(['status' => Pack::REJECTED, 'approved_by' => $by->id, 'approved_at' => null]);
    }

    /** @return array{flagged: int, pending: int, unreviewed: int} */
    public function reviewCounts(): array
    {
        $live = Article::query()->whereIn('status', [Pack::APPROVED, Pack::PENDING]);

        return [
            'flagged' => (clone $live)->where('review_state', Article::FLAGGED)->count(),
            'pending' => Article::query()->where('status', Pack::PENDING)->count(),
            'unreviewed' => (clone $live)->where('review_state', Article::UNREVIEWED)->count(),
        ];
    }

    // Starter articles ------------------------------------------------------

    /**
     * Seeds a starter article once (a removed one stays removed): live from
     * the first day, not yet reviewed. It must keep every content rule, or
     * seeding stops; its quiz is a starter pack, named by its key.
     *
     * @param  array<string, mixed>  $starter  an entry of database/data/articles/*.php
     */
    public function seedStarter(array $starter, string $shelf): bool
    {
        if (Article::withTrashed()->where('starter_key', $starter['key'])->exists()) {
            return false;
        }
        $pack = isset($starter['pack']) ? Pack::withTrashed()->where('starter_key', $starter['pack'])->value('id') : null;
        if (isset($starter['pack']) && $pack === null) {
            throw new \RuntimeException("Starter article {$starter['key']} names a quiz that is not a starter pack: {$starter['pack']}.");
        }
        $input = ['shelf' => $shelf] + $starter;
        $input['pack'] = $pack;
        if (isset($input['year']) && $input['year'] < 0) {
            $input['year'] = -$input['year'];
            $input['era'] = 'bc';
        }
        $data = $this->clean($input);
        $errors = $this->errors($data, true, null, null, starter: true, starterPack: $pack);
        if ($shelf === 'message' && count($this->realPassages($data)) !== count($starter['passages'] ?? [])) {
            $errors->add('passages', 'every passage must be kept');
        }
        if ($data['topic'] !== ($starter['topic'] ?? null)) {
            $errors->add('topic', 'unknown topic');
        }
        if ($errors->isNotEmpty()) {
            throw new \RuntimeException("Starter article {$starter['key']} breaks the content rules: ".implode(' ', $errors->all()));
        }

        Article::query()->create($this->columns($data) + [
            'starter_key' => $starter['key'], 'status' => Pack::APPROVED, 'approved_at' => now(), 'starter' => true,
            'origin' => 'starter', 'review_state' => Article::UNREVIEWED,
        ]);

        return true;
    }
}
