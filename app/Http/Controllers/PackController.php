<?php

namespace App\Http\Controllers;

use App\Live\LiveGames;
use App\Models\Article;
use App\Models\Pack;
use App\Models\Question;
use App\Support\Packs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * A quiz pack's page, solo practice, saving it as a file, and flags.
 *
 * Practice runs on the server, one question per page: the answer is sent
 * with an ordinary form, the score is kept in the session, and every answer
 * shows the question's reference (and quote). It works without the page
 * script and needs nothing from Milestone 6.
 */
class PackController
{
    public function __construct(private Packs $packs) {}

    public function show(Request $request, int $pack): View
    {
        $me = $request->user();
        $pack = $this->visible($request, $pack);
        $questions = $pack->questionsFor($me);

        return view('packs.show', [
            'screen' => 'play',
            'title' => $pack->title,
            'pack' => $pack->load('author'),
            'count' => $questions->count(),
            'hidden' => $me->isSteward() ? $questions->where('review_state', Pack::FLAGGED)->count() : 0,
            // The live quiz (Milestone 6): published, unflagged packs; a child hosts Learning packs only.
            'canHost' => app(LiveGames::class)->canHost($me, $pack),
        ]);
    }

    public function export(Request $request, int $pack): Response
    {
        $pack = $this->visible($request, $pack);
        $name = (Str::slug($pack->title) ?: 'quiz').'.familyfun.json';

        return response()->json($this->packs->export($pack, $request->user()), 200, [
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function practice(Request $request, int $pack): View|RedirectResponse
    {
        $me = $request->user();
        $pack = $this->visible($request, $pack);
        $questions = $pack->questionsFor($me)->values();
        $key = "practice.{$pack->id}";
        if ($request->boolean('again')) {
            $request->session()->forget($key);

            return redirect("/practice/{$pack->id}");
        }
        $answers = (array) $request->session()->get($key, []);
        $total = $questions->count();
        $n = max(1, min($total + 1, (int) $request->query('n', 1)));

        if ($total === 0 || $n > $total) {
            $score = $questions->filter(fn (Question $q) => isset($answers[$q->id]) && $answers[$q->id] === $q->correct)->count();

            return view('packs.done', ['screen' => 'play', 'title' => $pack->title, 'pack' => $pack, 'total' => $total, 'score' => $score]);
        }

        $question = $questions[$n - 1];

        // The whole quiz, so practice carries on with no connection once the
        // page has been opened (public/app/practice.js, Milestone 12).
        $offline = $questions->map(fn (Question $q) => [
            'text' => $q->text, 'answers' => array_values($q->answers), 'correct' => $q->correct,
            'ref' => trim(view('packs.reference', ['question' => $q])->render()),
        ])->all();

        return view('packs.practice', [
            'offlineQuiz' => $offline,
            'screen' => 'play',
            'title' => $pack->title,
            'pack' => $pack,
            'question' => $question,
            'n' => $n,
            'total' => $total,
            'chosen' => $answers[$question->id] ?? null,
        ]);
    }

    public function answer(Request $request, int $pack): RedirectResponse
    {
        $pack = $this->visible($request, $pack);
        $question = $pack->questionsFor($request->user())->firstWhere('id', (int) $request->input('question'));
        abort_if($question === null, 404);
        $choice = (int) $request->input('choice', -1);
        abort_unless($choice >= 0 && $choice < count($question->answers), 422);

        $key = "practice.{$pack->id}";
        $answers = (array) $request->session()->get($key, []);
        $answers[$question->id] ??= $choice; // the first answer counts
        $request->session()->put($key, $answers);

        return redirect("/practice/{$pack->id}?n=".(int) $request->input('n', 1).'#result');
    }

    /** Any grown-up flags a pack or one question: hidden from everyone but stewards at once. */
    public function flag(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:pack,question,article'],
            'id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:3', 'max:'.config('familyfun.flag_reason_max')],
        ], ['reason.*' => __('packs.flag.reason_needed')]);

        $me = $request->user();
        if ($data['type'] === 'pack') {
            $item = Pack::query()->findOrFail($data['id']);
            abort_unless($item->isVisibleTo($me), 404);
        } elseif ($data['type'] === 'article') {
            // Discover articles (Milestone 10) follow the same flag rules.
            $item = Article::query()->findOrFail($data['id']);
            abort_unless($item->isVisibleTo($me), 404);
        } else {
            $item = Question::query()->with('pack')->findOrFail($data['id']);
            abort_unless($item->pack && ! $item->pack->trashed() && $item->pack->isVisibleTo($me), 404);
        }
        $this->packs->flag($item, $me, $data['reason']);

        // A flagged pack is gone for the family, so they go back to Play;
        // after a question, practice carries on with the next one.
        $back = match (true) {
            $me->isSteward() => url()->previous(),
            $data['type'] === 'pack' => '/play',
            $data['type'] === 'article' => '/discover',
            default => url()->previous(),
        };

        return redirect($back)->with('toast', __('packs.flag.done'));
    }

    private function visible(Request $request, int $id): Pack
    {
        $pack = Pack::query()->findOrFail($id);
        abort_unless($pack->isVisibleTo($request->user()), 404);

        return $pack;
    }
}
