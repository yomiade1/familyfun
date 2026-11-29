<?php

namespace App\Support;

use App\Live\LiveFrame;
use App\Models\Article;
use App\Models\Flag;
use App\Models\Game;
use App\Models\GameItem;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Question;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;

/**
 * The rules for quiz packs, in one place for the Studio, imports and the
 * starter seeder:
 *
 * - A Bible question needs a Scripture reference; a Message question needs a
 *   sermon from the catalogue and a paragraph number. Checked on the server
 *   whenever a pack is published (saved for review), however it arrives.
 * - A quote is only ever an exact, continuous part of the paragraph it
 *   cites. It can be attached only when the library text is installed and
 *   the words are found there; a quote already stored is kept as it is.
 * - An adult's pack publishes at once, "not yet reviewed". A child's pack
 *   waits for their guardian or a steward. With the steward setting on,
 *   family Bible and Message packs wait for a steward.
 *
 * "Pack data" is a plain array: title, shelf, cover, seconds, description,
 * and questions, each with id (optional), text, answers (up to four), correct,
 * scripture (or book, chapter, verse and to from the picker), sermon (a
 * code), paragraph and quote.
 */
class Packs
{
    public const EXPORT_APP = 'family-fun';

    public const EXPORT_KIND = 'quiz-pack';

    public const EXPORT_VERSION = 1;

    public function __construct(private Settings $settings) {}

    /** A new, empty draft for this person. */
    public function newDraft(Person $author): Pack
    {
        return Pack::query()->create([
            'title' => '',
            'shelf' => 'bible',
            'cover' => config('familyfun.covers')[0],
            'seconds' => 15,
            'author_id' => $author->id,
            'status' => Pack::DRAFT,
            'origin' => 'family',
            'review_state' => Pack::UNREVIEWED,
            'draft' => $this->blankData(),
        ]);
    }

    /** @return array<string, mixed> */
    public function blankData(): array
    {
        return ['title' => '', 'shelf' => 'bible', 'cover' => config('familyfun.covers')[0], 'seconds' => 15, 'description' => '',
            'questions' => [$this->blankQuestion()]];
    }

    /** @return array<string, mixed> */
    public function blankQuestion(): array
    {
        return ['id' => null, 'text' => '', 'answers' => ['', '', '', ''], 'correct' => 0, 'scripture' => null,
            'sermon' => null, 'paragraph' => null, 'quote' => null];
    }

    /**
     * What the Studio's form shows: the autosaved draft if there is one,
     * otherwise the pack as published.
     *
     * @return array<string, mixed>
     */
    public function editorData(Pack $pack): array
    {
        if (is_array($pack->draft)) {
            return $this->clean($pack->draft);
        }

        return $this->dataOf($pack);
    }

    /**
     * The pack as stored, in pack-data form.
     *
     * @return array<string, mixed>
     */
    public function dataOf(Pack $pack): array
    {
        $pack->loadMissing('questions.sermon');

        return [
            'title' => $pack->title, 'shelf' => $pack->shelf, 'cover' => $pack->cover, 'seconds' => $pack->seconds,
            'description' => (string) $pack->description,
            'questions' => $pack->questions->map(fn (Question $q) => [
                'id' => $q->id, 'text' => $q->text, 'answers' => array_pad($q->answers, 4, ''), 'correct' => $q->correct,
                'scripture' => $q->ref_scripture, 'sermon' => $q->sermon?->code, 'paragraph' => $q->ref_paragraph, 'quote' => $q->quote,
            ])->all() ?: [$this->blankQuestion()],
        ];
    }

    /**
     * Makes request or file input into pack data: known keys only, strings
     * trimmed and cut to length. Nothing here decides whether it is valid.
     *
     * @return array<string, mixed>
     */
    public function clean(array $input): array
    {
        $str = fn ($v, int $max) => is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';
        $int = fn ($v) => is_numeric($v) ? (int) $v : null;
        $questions = [];
        foreach (array_values(array_filter((array) ($input['questions'] ?? []), 'is_array')) as $q) {
            if (count($questions) >= config('familyfun.questions_max')) {
                break;
            }
            $answers = array_slice(array_map(fn ($a) => $str($a, config('familyfun.answer_max')), array_values((array) ($q['answers'] ?? []))), 0, 4);
            $scripture = $str($q['scripture'] ?? '', 64);
            // The picker's fields win over a typed reference.
            if (($q['book'] ?? '') !== '' && ($q['book'] ?? null) !== null) {
                $scripture = Scripture::make((string) $q['book'], $q['chapter'] ?? null, $q['verse'] ?? null, $q['to'] ?? null)
                    ?? trim(implode(' ', [$str($q['book'], 30), $str($q['chapter'] ?? '', 4).':'.$str($q['verse'] ?? '', 4)]));
            }
            $quote = is_string($q['quote'] ?? null) ? $q['quote'] : null; // never trimmed or changed
            $questions[] = [
                'id' => $int($q['id'] ?? null),
                'text' => $str($q['text'] ?? '', config('familyfun.question_max')),
                'answers' => array_pad($answers, 4, ''),
                'correct' => max(0, min(3, $int($q['correct'] ?? 0) ?? 0)),
                'scripture' => $scripture !== '' ? $scripture : null,
                'sermon' => ($code = $str($q['sermon'] ?? '', 16)) !== '' ? $code : null,
                'paragraph' => $int($q['paragraph'] ?? null),
                'quote' => $quote !== null && $quote !== '' ? $quote : null,
            ];
        }

        return [
            'title' => $str($input['title'] ?? '', config('familyfun.pack_title_max')),
            'shelf' => in_array($input['shelf'] ?? null, Game::SHELVES, true) ? $input['shelf'] : 'bible',
            'cover' => in_array($input['cover'] ?? null, config('familyfun.covers'), true) ? $input['cover'] : config('familyfun.covers')[0],
            'seconds' => in_array((int) ($input['seconds'] ?? 0), config('familyfun.seconds'), true) ? (int) $input['seconds'] : 15,
            'description' => $str($input['description'] ?? '', config('familyfun.pack_description_max')),
            'questions' => $questions ?: [$this->blankQuestion()],
        ];
    }

    /**
     * Problems that stop a pack being published, keyed like the form's
     * fields ("title", "questions.2.scripture"). Drafts are checked with
     * $publish false: only a sermon that is not in the catalogue stops them.
     *
     * @param  array<string, mixed>  $data  clean pack data
     * @param  bool  $import  quotes in an imported file are kept when the library text is not installed
     */
    public function errors(array $data, bool $publish = true, ?Pack $pack = null, bool $import = false, bool $requireQuote = false): MessageBag
    {
        $errors = new MessageBag;
        $existing = $pack ? $pack->questions()->get()->keyBy('id') : collect();

        if ($publish && $data['title'] === '') {
            $errors->add('title', __('studio.errors.title'));
        }
        $real = array_filter($data['questions'], fn ($q) => $q['text'] !== '' || array_filter($q['answers'], fn ($a) => $a !== ''));
        if ($publish && ! $real) {
            $errors->add('questions', __('studio.errors.no_questions'));
        }

        foreach ($data['questions'] as $i => $q) {
            $key = "questions.$i";
            $n = $i + 1;
            if ($q['sermon'] !== null && ! Sermon::query()->where('code', $q['sermon'])->exists()) {
                $errors->add("$key.sermon", __('studio.errors.sermon_unknown', ['n' => $n, 'code' => $q['sermon']]));
            }
            if (! $publish || ! in_array($q, $real, true)) {
                continue;
            }
            if ($q['text'] === '') {
                $errors->add("$key.text", __('studio.errors.text', ['n' => $n]));
            } elseif (! LiveFrame::questionFits($q['text'], array_values(array_filter($q['answers'], fn ($a) => $a !== '')))) {
                // Every question can be played live, where its message must stay under 1 KB (Milestone 6).
                $errors->add("$key.text", __('studio.errors.too_long_live', ['n' => $n]));
            }
            $filled = array_filter($q['answers'], fn ($a) => $a !== '');
            if (count($filled) < 2) {
                $errors->add("$key.answers", __('studio.errors.answers', ['n' => $n]));
            } elseif (($q['answers'][$q['correct']] ?? '') === '') {
                $errors->add("$key.correct", __('studio.errors.correct', ['n' => $n]));
            } elseif (count(array_unique(array_map('mb_strtolower', $filled))) < count($filled)) {
                $errors->add("$key.answers", __('studio.errors.duplicate', ['n' => $n]));
            }

            if ($data['shelf'] === 'bible') {
                if ($q['scripture'] === null) {
                    $errors->add("$key.scripture", __('studio.errors.scripture_needed', ['n' => $n]));
                } elseif (Scripture::normalise($q['scripture']) === null) {
                    $errors->add("$key.scripture", __('studio.errors.scripture_invalid', ['n' => $n]));
                }
            }
            if ($data['shelf'] === 'message') {
                if ($q['sermon'] === null) {
                    $errors->add("$key.sermon", __('studio.errors.sermon_needed', ['n' => $n]));
                }
                if ($q['paragraph'] === null || $q['paragraph'] < 1) {
                    $errors->add("$key.paragraph", __('studio.errors.paragraph_needed', ['n' => $n]));
                }
                if ($requireQuote && $q['quote'] === null) {
                    $errors->add("$key.quote", __('studio.errors.quote_needed', ['n' => $n]));
                }
                if ($q['quote'] !== null && $q['sermon'] !== null && $q['paragraph'] !== null && ! $errors->has("$key.sermon")) {
                    $problem = $this->quoteProblem($q, $existing->get($q['id']), $import);
                    if ($problem !== null) {
                        $errors->add("$key.quote", __($problem, ['n' => $n]));
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Why a quote cannot be attached, or null when it can. With the library
     * text installed, the quote must be found word for word in the paragraph.
     * Without it, a quote is kept only if it is already stored on the same
     * question for the same paragraph (or arrives in an imported file).
     *
     * @param  array<string, mixed>  $q
     */
    public function quoteProblem(array $q, ?Question $stored, bool $import = false): ?string
    {
        $sermon = Sermon::query()->where('code', $q['sermon'])->first();
        $paragraph = $sermon ? SermonParagraph::query()->where('sermon_id', $sermon->id)->where('number', $q['paragraph'])->value('text') : null;
        $installed = $sermon && SermonParagraph::query()->where('sermon_id', $sermon->id)->exists();

        if ($installed) {
            return $paragraph !== null && str_contains($paragraph, $q['quote']) ? null : 'studio.errors.quote_mismatch';
        }
        if ($stored && $stored->sermon_id === $sermon?->id && $stored->ref_paragraph === $q['paragraph'] && $stored->quote === $q['quote']) {
            return null;
        }

        return $import ? null : 'studio.errors.quote_unverified';
    }

    /** Keeps the Studio's unpublished changes on the pack. */
    public function saveDraft(Pack $pack, array $input): array
    {
        $data = $this->clean($input);
        $errors = $this->errors($data, false, $pack);
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->toArray());
        }
        $pack->update(['draft' => $data]);

        return $data;
    }

    /**
     * Publishes the pack: checks every rule, then writes it and its
     * questions and decides whether it is live or waiting.
     *
     * @throws ValidationException
     */
    public function publish(Pack $pack, array $input, Person $editor): Pack
    {
        $data = $this->clean($input);
        $errors = $this->errors($data, true, $pack);
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->toArray());
        }

        return DB::transaction(fn () => $this->write($pack, $data, $editor));
    }

    /** @param  array<string, mixed>  $data  clean and valid pack data */
    private function write(Pack $pack, array $data, Person $editor, bool $import = false): Pack
    {
        $steward = $editor->isSteward();
        $status = $this->statusFor($data['shelf'], $editor, $pack);
        $flagged = $pack->exists && $pack->isFlagged();

        $pack->fill([
            'title' => $data['title'], 'shelf' => $data['shelf'], 'cover' => $data['cover'], 'seconds' => $data['seconds'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'status' => $status, 'draft' => null,
        ]);
        if ($status === Pack::APPROVED && $pack->getOriginal('status') !== Pack::APPROVED) {
            $pack->approved_at = now();
            $pack->approved_by = null;
        }
        $this->review($pack, $steward, $flagged);
        $pack->save();

        $existing = $pack->questions()->get()->keyBy('id');
        $kept = [];
        $order = 0;
        foreach ($data['questions'] as $q) {
            if ($q['text'] === '' && ! array_filter($q['answers'], fn ($a) => $a !== '')) {
                continue; // an empty question is left out
            }
            // Empty answer slots are dropped and the correct index follows.
            $answers = [];
            $correct = 0;
            foreach ($q['answers'] as $i => $a) {
                if ($a !== '') {
                    if ($i === $q['correct']) {
                        $correct = count($answers);
                    }
                    $answers[] = $a;
                }
            }
            $refs = ['ref_scripture' => null, 'sermon_id' => null, 'ref_paragraph' => null, 'quote' => null];
            if ($data['shelf'] === 'bible') {
                $refs['ref_scripture'] = Scripture::normalise($q['scripture']);
            } elseif ($data['shelf'] === 'message') {
                $refs['sermon_id'] = Sermon::query()->where('code', $q['sermon'])->value('id');
                $refs['ref_paragraph'] = $q['paragraph'];
                $refs['quote'] = $q['quote'];
            }
            $values = ['text' => $q['text'], 'answers' => $answers, 'correct' => $correct] + $refs + ['sort_order' => $order++];

            $question = ($q['id'] && $existing->has($q['id'])) ? $existing->get($q['id']) : new Question(['pack_id' => $pack->id, 'origin' => $pack->origin]);
            $changed = ! $question->exists || $this->differs($question, $values);
            $question->fill($values);
            if ($changed || ! $question->exists) {
                $this->review($question, $steward, $question->exists && $question->isFlagged());
            }
            $question->pack_id = $pack->id;
            $question->save();
            $kept[] = $question->id;
        }
        foreach ($existing as $id => $question) {
            if (! in_array($id, $kept, true)) {
                $question->delete();
            }
        }
        // Milestone 8: publishing a family quiz earns its author the Maker badge.
        app(Badges::class)->afterPack($pack->refresh());

        return $pack;
    }

    /**
     * After a change: a steward's change counts as reviewed (and resolves
     * open flags as corrected); anyone else's is "not yet reviewed", and a
     * flagged item stays flagged until a steward has looked.
     */
    private function review(Pack|Question $item, bool $steward, bool $flagged): void
    {
        if ($steward) {
            $item->review_state = Pack::REVIEWED;
            $item->reviewed_by = auth()->id();
            $item->reviewed_at = now();
            if ($flagged && $item->exists) {
                $item->flags()->open()->update(['resolution' => 'corrected', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
            }
        } elseif (! $flagged) {
            $item->review_state = Pack::UNREVIEWED;
            $item->reviewed_by = null;
            $item->reviewed_at = null;
        }
    }

    private function differs(Question $question, array $values): bool
    {
        foreach (Arr::except($values, ['sort_order']) as $key => $value) {
            if ($question->getAttribute($key) !== $value) {
                return true;
            }
        }

        return false;
    }

    /** Live at once, or waiting for approval. */
    public function statusFor(string $shelf, Person $editor, ?Pack $pack = null): string
    {
        if ($editor->isSteward()) {
            return Pack::APPROVED;
        }
        if ($editor->isChild() || ($pack?->author?->isChild() ?? false)) {
            return Pack::PENDING;
        }

        return Pack::needsSteward($shelf) ? Pack::PENDING : Pack::APPROVED;
    }

    public function approve(Pack $pack, Person $by): void
    {
        $pack->update(['status' => Pack::APPROVED, 'approved_by' => $by->id, 'approved_at' => now()]);
        app(Badges::class)->afterPack($pack);
    }

    public function reject(Pack $pack, Person $by): void
    {
        $pack->update(['status' => Pack::REJECTED, 'approved_by' => $by->id, 'approved_at' => null]);
    }

    // Flags and review ------------------------------------------------------

    /** Anyone grown-up flags an item: it is hidden from everyone but stewards at once. */
    public function flag(Pack|Question|Article|GameItem $item, Person $by, string $reason): Flag
    {
        return DB::transaction(function () use ($item, $by, $reason) {
            $item->update(['review_state' => Pack::FLAGGED]);

            return $item->flags()->create(['person_id' => $by->id, 'reason' => mb_substr(trim($reason), 0, config('familyfun.flag_reason_max'))]);
        });
    }

    /** A steward looked and found it fine: shown again, and open flags resolved as restored. */
    public function restore(Pack|Question|Article|GameItem $item, Person $by): void
    {
        DB::transaction(function () use ($item, $by) {
            $item->flags()->open()->update(['resolution' => 'restored', 'resolved_by' => $by->id, 'resolved_at' => now()]);
            $this->markReviewed($item, $by);
        });
    }

    public function markReviewed(Pack|Question|Article|GameItem $item, Person $by): void
    {
        $item->update(['review_state' => Pack::REVIEWED, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
    }

    /** Removed for good (kept in the database, so a removed starter item is not seeded again). */
    public function remove(Pack|Question|Article|GameItem $item, Person $by): void
    {
        DB::transaction(function () use ($item, $by) {
            $item->flags()->open()->update(['resolution' => 'removed', 'resolved_by' => $by->id, 'resolved_at' => now()]);
            $item->delete();
        });
    }

    /**
     * What a steward's Home counts: open flags, and packs waiting.
     *
     * @return array{flagged: int, pending: int, unreviewed: int}
     */
    public function reviewCounts(): array
    {
        $packs = Pack::query()->whereIn('status', [Pack::APPROVED, Pack::PENDING]);

        return [
            'flagged' => (clone $packs)->where('review_state', Pack::FLAGGED)->count()
                + Question::query()->where('review_state', Pack::FLAGGED)->whereHas('pack')->count(),
            'pending' => Pack::query()->where('status', Pack::PENDING)->count(),
            'unreviewed' => (clone $packs)->where('review_state', Pack::UNREVIEWED)->count(),
        ];
    }

    // Files -----------------------------------------------------------------

    /**
     * The pack as a file another family can import.
     *
     * @return array<string, mixed>
     */
    public function export(Pack $pack, Person $for): array
    {
        $questions = $pack->questionsFor($for)->map(fn (Question $q) => array_filter([
            'text' => $q->text, 'answers' => $q->answers, 'correct' => $q->correct,
            'scripture' => $q->ref_scripture,
            'sermon' => $q->sermon ? ['code' => $q->sermon->code, 'title' => $q->sermon->title] : null,
            'paragraph' => $q->ref_paragraph, 'quote' => $q->quote,
        ], fn ($v) => $v !== null))->values()->all();

        return [
            'app' => self::EXPORT_APP, 'kind' => self::EXPORT_KIND, 'version' => self::EXPORT_VERSION,
            'pack' => array_filter(['title' => $pack->title, 'shelf' => $pack->shelf, 'cover' => $pack->cover,
                'seconds' => $pack->seconds, 'description' => $pack->description, 'questions' => $questions], fn ($v) => $v !== null),
        ];
    }

    /**
     * Imports a pack file: the same rules as writing one, and it arrives as
     * the importer's own family pack, "not yet reviewed".
     *
     * @throws ValidationException
     */
    public function import(mixed $file, Person $importer): Pack
    {
        if (! is_array($file) || ($file['app'] ?? null) !== self::EXPORT_APP || ($file['kind'] ?? null) !== self::EXPORT_KIND
            || (int) ($file['version'] ?? 0) !== self::EXPORT_VERSION || ! is_array($file['pack'] ?? null)) {
            throw ValidationException::withMessages(['file' => __('studio.errors.file')]);
        }
        $input = $file['pack'];
        foreach ((array) ($input['questions'] ?? []) as $i => $q) {
            if (is_array($q) && is_array($q['sermon'] ?? null)) {
                $input['questions'][$i]['sermon'] = $q['sermon']['code'] ?? null;
            }
        }
        $data = $this->clean($input);
        if (! in_array($input['shelf'] ?? null, Game::SHELVES, true)) {
            throw ValidationException::withMessages(['file' => __('studio.errors.file')]);
        }
        $errors = $this->errors($data, true, null, import: true);
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages(['file' => [__('studio.errors.file_rules'), ...$errors->all()]]);
        }

        return DB::transaction(function () use ($data, $importer) {
            $pack = new Pack(['author_id' => $importer->id, 'origin' => 'family', 'status' => Pack::DRAFT, 'review_state' => Pack::UNREVIEWED]);
            $pack = $this->write($pack, $data, $importer, true);
            // Imported packs always arrive not yet reviewed, even for a steward.
            $pack->update(['review_state' => Pack::UNREVIEWED, 'reviewed_by' => null, 'reviewed_at' => null]);
            $pack->questions()->update(['review_state' => Pack::UNREVIEWED, 'reviewed_by' => null, 'reviewed_at' => null]);

            return $pack->refresh();
        });
    }

    // Starter packs ---------------------------------------------------------

    /**
     * Seeds a starter pack if it has never been seeded (a removed one stays
     * removed). Starter packs are live from the first day, not yet reviewed.
     * Bible and Message items must carry their references, and Message items
     * their quotes, or seeding stops.
     *
     * @param  array<string, mixed>  $starter  an entry of database/data/packs/*.php
     */
    /**
     * Brings a seeded starter pack's answer order up to date with the content
     * file. Only the order of the options and the correct index change, and
     * only on questions nobody has touched: same text, same answers and the
     * same right answer, never edited, never reviewed and not flagged. Their
     * timestamps are kept, so they still count as untouched.
     *
     * @param  array<string, mixed>  $starter
     */
    public function syncStarterOrder(Pack $pack, array $starter): int
    {
        if ($pack->trashed() || ! $pack->starter || $pack->origin !== 'starter') {
            return 0;
        }
        $changed = 0;
        foreach ($pack->questions()->get()->values() as $i => $question) {
            $want = $starter['questions'][$i] ?? null;
            if ($want === null || $question->text !== $want['text'] || $question->review_state !== Pack::UNREVIEWED
                || $question->reviewed_by !== null || ! $question->updated_at?->equalTo($question->created_at)) {
                continue;
            }
            $have = $question->answers;
            $answers = array_values($want['answers']);
            $sortedHave = $have;
            $sortedWant = $answers;
            sort($sortedHave);
            sort($sortedWant);
            if ($sortedHave !== $sortedWant || ($have[$question->correct] ?? null) !== $answers[$want['correct']]
                || ($have === $answers && $question->correct === $want['correct'])) {
                continue;
            }
            $question->timestamps = false;
            $question->forceFill(['answers' => $answers, 'correct' => $want['correct']])->save();
            $changed++;
        }

        return $changed;
    }

    public function seedStarter(array $starter, string $shelf): bool
    {
        $existing = Pack::withTrashed()->where('starter_key', $starter['key'])->first();
        if ($existing) {
            $this->syncStarterOrder($existing, $starter);

            return false;
        }
        if (! in_array($starter['cover'] ?? null, config('familyfun.covers'), true)) {
            throw new \RuntimeException("Starter pack {$starter['key']} has a picture that is not in config/familyfun.php covers.");
        }
        $data = $this->clean(['shelf' => $shelf] + $starter);
        $errors = $this->errors($data, true, null, import: true, requireQuote: true);
        if ($errors->isNotEmpty() || count($data['questions']) !== count($starter['questions'])) {
            throw new \RuntimeException("Starter pack {$starter['key']} breaks the content rules: ".implode(' ', $errors->all()));
        }

        DB::transaction(function () use ($data, $starter) {
            $pack = Pack::query()->create([
                'starter_key' => $starter['key'], 'title' => $data['title'], 'shelf' => $data['shelf'], 'cover' => $data['cover'],
                'seconds' => $data['seconds'], 'description' => $data['description'] ?: null, 'status' => Pack::APPROVED,
                'approved_at' => now(), 'starter' => true, 'origin' => 'starter', 'review_state' => Pack::UNREVIEWED,
            ]);
            foreach ($data['questions'] as $i => $q) {
                $pack->questions()->create([
                    'text' => $q['text'], 'answers' => array_values(array_filter($q['answers'], fn ($a) => $a !== '')),
                    'correct' => $q['correct'],
                    'ref_scripture' => $data['shelf'] === 'bible' ? Scripture::normalise($q['scripture']) : null,
                    'sermon_id' => $data['shelf'] === 'message' ? Sermon::query()->where('code', $q['sermon'])->value('id') : null,
                    'ref_paragraph' => $data['shelf'] === 'message' ? $q['paragraph'] : null,
                    'quote' => $data['shelf'] === 'message' ? $q['quote'] : null,
                    'sort_order' => $i, 'origin' => 'starter', 'review_state' => Pack::UNREVIEWED,
                ]);
            }
        });

        return true;
    }
}
