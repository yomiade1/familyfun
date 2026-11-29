<?php

namespace App\Support;

use App\Models\Game;
use App\Models\GameItem;
use App\Models\Person;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;

/**
 * The rules for the Bible and Message games' items (Milestone 11), in one
 * place for the steward screen and the starter seeder, and what each game's
 * page is given to play with.
 *
 * What an item holds, by game (its references are in the plan's fields):
 *
 * - finish-the-quote: sermon, paragraph and quote; `answer`, a word found
 *   once in the quote, and `wrong`, three other words.
 * - which-sermon: sermon, paragraph and quote; `others`, three other
 *   sermons (codes) whose titles are offered beside its own.
 * - where-preached: sermon; `others`, three sermons preached somewhere
 *   else, whose places are offered beside its own.
 * - sermon-timeline: sermon (with a real date). Nothing else.
 * - verse-builder: Scripture; `text`, the verse word for word.
 * - bible-journeys: Scripture; `journey`, `stop` (its number on the
 *   journey), `place`, `lat` and `lon` for the map, `question`, `answers`
 *   (two to four) and `correct`.
 *
 * Message items are grounded as quiz questions are (content rule 1): the
 * sermon must be in the catalogue, and a quote can only be attached from the
 * installed library text, word for word, or kept as it is already stored.
 * Titles, dates and places always come from the sermon record when played.
 */
class GameItems
{
    /** Each game, and the shelf whose reference rules its items follow. */
    public const KINDS = [
        'finish-the-quote' => 'message',
        'which-sermon' => 'message',
        'where-preached' => 'message',
        'sermon-timeline' => 'message',
        'verse-builder' => 'bible',
        'bible-journeys' => 'bible',
    ];

    /** The games whose items quote a sermon. */
    public const QUOTED = ['finish-the-quote', 'which-sermon'];

    public const WORD_MAX = 40;

    public const TEXT_MAX = 600;

    public const SHORT_MAX = 120;

    public static function isKind(?string $slug): bool
    {
        return is_string($slug) && array_key_exists($slug, self::KINDS);
    }

    // Item data --------------------------------------------------------------

    /**
     * Request or file input made into item data for this game: known keys
     * only, strings trimmed and cut to length (a quote is never changed).
     *
     * @return array<string, mixed>
     */
    public function clean(string $kind, array $input): array
    {
        $str = fn ($v, int $max) => is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';
        $int = fn ($v) => is_numeric($v) ? (int) $v : null;
        $list = fn ($v, int $n, int $max) => array_pad(array_slice(array_map(fn ($x) => $str($x, $max), array_values((array) ($v ?? []))), 0, $n), $n, '');

        $data = [];
        if (self::KINDS[$kind] === 'message') {
            $data['sermon'] = ($code = $str($input['sermon'] ?? '', 16)) !== '' ? $code : null;
        }
        if (in_array($kind, self::QUOTED, true)) {
            $data['paragraph'] = $int($input['paragraph'] ?? null);
            $quote = is_string($input['quote'] ?? null) ? $input['quote'] : null;
            $data['quote'] = $quote !== null && $quote !== '' ? $quote : null;
        }
        if (self::KINDS[$kind] === 'bible') {
            $scripture = $str($input['scripture'] ?? '', 64);
            if (($input['book'] ?? '') !== '' && ($input['book'] ?? null) !== null) {
                $scripture = Scripture::make((string) $input['book'], $input['chapter'] ?? null, $input['verse'] ?? null, $input['to'] ?? null)
                    ?? trim(implode(' ', [$str($input['book'], 30), $str($input['chapter'] ?? '', 4).':'.$str($input['verse'] ?? '', 4)]));
            }
            $data['scripture'] = $scripture !== '' ? $scripture : null;
        }

        return $data + match ($kind) {
            'finish-the-quote' => ['answer' => $str($input['answer'] ?? '', self::WORD_MAX), 'wrong' => $list($input['wrong'] ?? [], 3, self::WORD_MAX)],
            'which-sermon', 'where-preached' => ['others' => $list($input['others'] ?? [], 3, 16)],
            'verse-builder' => ['text' => preg_replace('/\s+/u', ' ', $str($input['text'] ?? '', self::TEXT_MAX))],
            'bible-journeys' => [
                'journey' => $str($input['journey'] ?? '', 60),
                'stop' => $int($input['stop'] ?? null),
                'place' => $str($input['place'] ?? '', 60),
                'lat' => is_numeric($input['lat'] ?? null) ? round((float) $input['lat'], 4) : null,
                'lon' => is_numeric($input['lon'] ?? null) ? round((float) $input['lon'], 4) : null,
                'question' => $str($input['question'] ?? '', self::SHORT_MAX * 2),
                'answers' => $list($input['answers'] ?? [], 4, self::SHORT_MAX),
                'correct' => max(0, min(3, $int($input['correct'] ?? 0) ?? 0)),
            ],
            default => [],
        };
    }

    /** @return array<string, mixed> An empty item for the steward's form. */
    public function blank(string $kind): array
    {
        return $this->clean($kind, []);
    }

    /**
     * The item as stored, in item-data form (what the steward's form shows).
     *
     * @return array<string, mixed>
     */
    public function dataOf(GameItem $item): array
    {
        $kind = $item->kind();
        $input = ($item->data ?? []) + [
            'sermon' => $item->sermon?->code, 'paragraph' => $item->ref_paragraph, 'quote' => $item->quote, 'scripture' => $item->ref_scripture,
        ];

        return $this->clean($kind, $input);
    }

    /**
     * Problems that stop an item being saved, keyed like the form's fields.
     *
     * @param  array<string, mixed>  $data  clean item data
     * @param  bool  $starter  starter content carries its own checked quotes
     */
    public function errors(string $kind, array $data, ?GameItem $stored = null, bool $starter = false): MessageBag
    {
        $errors = new MessageBag;
        $sermon = null;
        $e = fn (string $key, string $message, array $replace = []) => $errors->add($key, __("made_games.errors.$message", $replace));

        if (self::KINDS[$kind] === 'message') {
            if ($data['sermon'] === null) {
                $e('sermon', 'sermon_needed');
            } elseif (! ($sermon = Sermon::query()->where('code', $data['sermon'])->first())) {
                $e('sermon', 'sermon_unknown', ['code' => $data['sermon']]);
            }
        }
        if (in_array($kind, self::QUOTED, true)) {
            if ($data['paragraph'] === null || $data['paragraph'] < 1) {
                $e('paragraph', 'paragraph_needed');
            }
            if ($data['quote'] === null) {
                $e('quote', 'quote_needed');
            } elseif ($sermon && ! $errors->has('paragraph') && ($problem = $this->quoteProblem($sermon, $data, $stored, $starter))) {
                $e('quote', $problem);
            }
        }
        if (self::KINDS[$kind] === 'bible') {
            if ($data['scripture'] === null) {
                $e('scripture', 'scripture_needed');
            } elseif (Scripture::normalise($data['scripture']) === null) {
                $e('scripture', 'scripture_invalid');
            }
        }

        $distinct = fn (array $values) => count(array_unique(array_map('mb_strtolower', $values))) === count($values);
        switch ($kind) {
            case 'finish-the-quote':
                if ($data['answer'] === '' || preg_match('/\s/u', $data['answer'])) {
                    $e('answer', 'answer_word');
                } elseif ($data['quote'] !== null && self::wordCount($data['quote'], $data['answer']) !== 1) {
                    $e('answer', 'answer_once');
                }
                if (in_array('', $data['wrong'], true) || ! $distinct([$data['answer'], ...$data['wrong']])) {
                    $e('wrong', 'wrong_words');
                } elseif (array_filter($data['wrong'], fn ($w) => preg_match('/\s/u', $w))) {
                    $e('wrong', 'wrong_words');
                }
                break;
            case 'which-sermon':
            case 'where-preached':
                $this->checkOthers($kind, $data, $sermon, $e);
                break;
            case 'sermon-timeline':
                if ($sermon && $sermon->date === null) {
                    $e('sermon', 'sermon_undated', ['code' => $sermon->code]);
                }
                break;
            case 'verse-builder':
                $words = preg_split('/\s+/u', $data['text'], -1, PREG_SPLIT_NO_EMPTY);
                if (count($words) < 3) {
                    $e('text', 'verse_text');
                } elseif (count($words) > 60) {
                    $e('text', 'verse_long');
                }
                break;
            case 'bible-journeys':
                foreach (['journey', 'place', 'question'] as $field) {
                    if ($data[$field] === '') {
                        $e($field, "{$field}_needed");
                    }
                }
                if ($data['stop'] === null || $data['stop'] < 1 || $data['stop'] > 99) {
                    $e('stop', 'stop_needed');
                }
                if ($data['lat'] === null || $data['lon'] === null || abs($data['lat']) > 90 || abs($data['lon']) > 180) {
                    $e('lat', 'position_needed');
                }
                $filled = array_values(array_filter($data['answers'], fn ($a) => $a !== ''));
                if (count($filled) < 2) {
                    $e('answers', 'answers');
                } elseif (($data['answers'][$data['correct']] ?? '') === '') {
                    $e('correct', 'correct');
                } elseif (! $distinct($filled)) {
                    $e('answers', 'duplicate');
                }
                break;
        }

        return $errors;
    }

    /** How many times a word stands on its own in a text (not inside a longer word). */
    public static function wordCount(string $text, string $word): int
    {
        return preg_match_all('/(?<![\p{L}\p{N}’\'-])'.preg_quote($word, '/').'(?![\p{L}\p{N}’\'-])/u', $text);
    }

    /** The three other sermons offered beside an item's own: in the catalogue, and not to be mistaken for it. */
    private function checkOthers(string $kind, array $data, ?Sermon $sermon, callable $e): void
    {
        $codes = array_values(array_filter($data['others'], fn ($c) => $c !== ''));
        $others = Sermon::query()->whereIn('code', $codes)->get()->keyBy('code');
        if (count($codes) !== 3 || count(array_unique($codes)) !== 3 || $others->count() !== 3) {
            $e('others', 'others_needed');

            return;
        }
        if (! $sermon) {
            return;
        }
        $seen = $kind === 'which-sermon' ? [mb_strtolower($sermon->title)] : [mb_strtolower((string) $sermon->location)];
        foreach ($codes as $code) {
            $value = mb_strtolower((string) ($kind === 'which-sermon' ? $others[$code]->title : $others[$code]->location));
            if ($value === '' || in_array($value, $seen, true)) {
                $e('others', $kind === 'which-sermon' ? 'others_titles' : 'others_places');

                return;
            }
            $seen[] = $value;
        }
        if ($kind === 'where-preached' && ! $sermon->location) {
            $e('sermon', 'sermon_placeless', ['code' => $sermon->code]);
        }
    }

    /**
     * Why a quote cannot be attached, or null when it can: as for quiz
     * questions, with the library text installed the quote must be word for
     * word in the paragraph; without it, only a quote already stored on this
     * item for the same paragraph is kept (and starter content, which
     * scripts/verify-quotes checks).
     */
    private function quoteProblem(Sermon $sermon, array $data, ?GameItem $stored, bool $starter): ?string
    {
        $installed = SermonParagraph::query()->where('sermon_id', $sermon->id)->exists();
        if ($installed) {
            $text = SermonParagraph::query()->where('sermon_id', $sermon->id)->where('number', $data['paragraph'])->value('text');

            return $text !== null && str_contains($text, $data['quote']) ? null : 'quote_mismatch';
        }
        if ($starter || ($stored && $stored->sermon_id === $sermon->id && $stored->ref_paragraph === $data['paragraph'] && $stored->quote === $data['quote'])) {
            return null;
        }

        return 'quote_unverified';
    }

    /**
     * The plan's reference fields for clean, valid item data, and what goes
     * in `data`.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function columns(string $kind, array $data): array
    {
        $refs = ['ref_scripture' => null, 'sermon_id' => null, 'ref_paragraph' => null, 'quote' => null];
        if (self::KINDS[$kind] === 'message') {
            $refs['sermon_id'] = Sermon::query()->where('code', $data['sermon'])->value('id');
        }
        if (in_array($kind, self::QUOTED, true)) {
            $refs['ref_paragraph'] = $data['paragraph'];
            $refs['quote'] = $data['quote'];
        }
        if (self::KINDS[$kind] === 'bible') {
            $refs['ref_scripture'] = Scripture::normalise($data['scripture']);
        }
        $rest = array_diff_key($data, array_flip(['sermon', 'paragraph', 'quote', 'scripture']));
        if ($kind === 'bible-journeys') {
            // Empty answer slots are dropped and the right answer follows.
            $answers = [];
            $correct = 0;
            foreach ($rest['answers'] as $i => $a) {
                if ($a !== '') {
                    if ($i === $rest['correct']) {
                        $correct = count($answers);
                    }
                    $answers[] = $a;
                }
            }
            $rest['answers'] = $answers;
            $rest['correct'] = $correct;
        }

        return [$refs, $rest];
    }

    /**
     * A steward adds or corrects an item: every rule is checked; a steward's
     * change counts as reviewed and resolves open flags as corrected.
     *
     * @throws ValidationException
     */
    public function save(Game $game, array $input, Person $editor, ?GameItem $item = null): GameItem
    {
        $kind = $game->slug;
        abort_unless(self::isKind($kind), 404);
        $data = $this->clean($kind, $input);
        $errors = $this->errors($kind, $data, $item);
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->toArray());
        }
        [$refs, $rest] = $this->columns($kind, $data);

        return DB::transaction(function () use ($game, $item, $refs, $rest, $editor) {
            $item ??= new GameItem([
                'game_id' => $game->id, 'origin' => 'family', 'author_id' => $editor->id,
                'sort_order' => (int) GameItem::withTrashed()->where('game_id', $game->id)->max('sort_order') + 1,
            ]);
            $flagged = $item->exists && $item->isFlagged();
            $item->fill($refs + ['data' => $rest, 'review_state' => GameItem::REVIEWED, 'reviewed_by' => $editor->id, 'reviewed_at' => now()]);
            $item->save();
            if ($flagged) {
                $item->flags()->open()->update(['resolution' => 'corrected', 'resolved_by' => $editor->id, 'resolved_at' => now()]);
            }

            return $item;
        });
    }

    // Starter items -----------------------------------------------------------

    /**
     * Seeds a starter item once (a removed one stays removed): live from the
     * first day, not yet reviewed. An item that breaks the rules stops seeding.
     *
     * @param  array<string, mixed>  $starter  an entry of database/data/game-items/{slug}.php
     */
    public function seedStarter(Game $game, array $starter, int $order): bool
    {
        if (GameItem::withTrashed()->where('starter_key', $starter['key'])->exists()) {
            return false;
        }
        $kind = $game->slug;
        $data = $this->clean($kind, $starter);
        $errors = $this->errors($kind, $data, null, starter: true);
        if ($errors->isNotEmpty()) {
            throw new \RuntimeException("Starter item {$starter['key']} breaks the content rules: ".implode(' ', $errors->all()));
        }
        [$refs, $rest] = $this->columns($kind, $data);
        GameItem::query()->create($refs + [
            'game_id' => $game->id, 'starter_key' => $starter['key'], 'data' => $rest, 'sort_order' => $order,
            'origin' => 'starter', 'review_state' => GameItem::UNREVIEWED,
        ]);

        return true;
    }

    // Playing ------------------------------------------------------------------

    /**
     * Everything a game's page plays with: its unflagged items, with the
     * catalogue's own titles, dates and places for every sermon shown.
     *
     * @return list<array<string, mixed>>
     */
    public function forPlay(Game $game): array
    {
        $items = GameItem::query()->where('game_id', $game->id)->playable()->with('sermon')->orderBy('sort_order')->orderBy('id')->get();
        $codes = $items->flatMap(fn (GameItem $i) => (array) ($i->data['others'] ?? []))->unique()->values();
        $others = Sermon::query()->whereIn('code', $codes)->get()->keyBy('code');

        return $items->map(fn (GameItem $item) => $this->playable($game->slug, $item, $others))->filter()->values()->all();
    }

    /** The facts of a sermon as the catalogue gives them. */
    public static function sermonFacts(Sermon $sermon): array
    {
        return ['code' => $sermon->code, 'title' => $sermon->title, 'date' => $sermon->date_text, 'place' => $sermon->location,
            'building' => $sermon->building, 'day' => $sermon->date?->format('Y-m-d')];
    }

    /**
     * @param  Collection<string, Sermon>  $others
     * @return array<string, mixed>|null
     */
    private function playable(string $kind, GameItem $item, Collection $others): ?array
    {
        $d = $item->data ?? [];
        $sermon = $item->sermon;
        $base = ['id' => $item->id];
        $other = fn () => collect((array) ($d['others'] ?? []))->map(fn ($c) => $others->get($c))->filter()->values();

        return match ($kind) {
            'finish-the-quote' => $sermon ? $base + [
                'quote' => $item->quote, 'answer' => $d['answer'], 'choices' => [$d['answer'], ...$d['wrong']],
                'sermon' => self::sermonFacts($sermon), 'paragraph' => $item->ref_paragraph,
            ] : null,
            'which-sermon' => $sermon && $other()->count() === 3 ? $base + [
                'quote' => $item->quote, 'paragraph' => $item->ref_paragraph, 'sermon' => self::sermonFacts($sermon),
                'choices' => [self::sermonFacts($sermon), ...$other()->map(fn (Sermon $s) => self::sermonFacts($s))->all()],
            ] : null,
            'where-preached' => $sermon && $sermon->location && $other()->count() === 3 ? $base + [
                'sermon' => self::sermonFacts($sermon),
                'choices' => [$sermon->location, ...$other()->map(fn (Sermon $s) => $s->location)->all()],
            ] : null,
            'sermon-timeline' => $sermon && $sermon->date ? $base + ['sermon' => self::sermonFacts($sermon)] : null,
            'verse-builder' => $base + ['ref' => $item->ref_scripture, 'text' => $d['text']],
            'bible-journeys' => $base + ['ref' => $item->ref_scripture] + array_intersect_key($d, array_flip(['journey', 'stop', 'place', 'lat', 'lon', 'question', 'answers', 'correct'])),
            default => null,
        };
    }

    // Review -------------------------------------------------------------------

    /** @return array{flagged: int, unreviewed: int} */
    public function reviewCounts(): array
    {
        return [
            'flagged' => GameItem::query()->where('review_state', GameItem::FLAGGED)->count(),
            'unreviewed' => GameItem::query()->where('review_state', GameItem::UNREVIEWED)->count(),
        ];
    }
}
