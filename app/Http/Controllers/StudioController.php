<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Game;
use App\Models\Pack;
use App\Models\Person;
use App\Support\Packs;
use App\Support\Scripture;
use App\Support\SermonText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The Studio: a person's own quizzes, the quiz editor with its Scripture and
 * sermon pickers, autosaved drafts, approval of children's quizzes, and
 * loading a quiz from a file.
 */
class StudioController
{
    public function __construct(private Packs $packs) {}

    public function index(Request $request): View
    {
        $me = $request->user();

        return view('studio.index', [
            'screen' => 'studio',
            'mine' => Pack::query()->where('author_id', $me->id)->withCount('questions')->latest('updated_at')->get(),
            'waiting' => $this->waitingFor($me),
            // Discover articles (Milestone 10), written by grown-ups.
            'articles' => $me->isGrownUp() ? Article::query()->where('author_id', $me->id)->latest('updated_at')->get() : collect(),
        ]);
    }

    /** Pending packs this person may approve. */
    private function waitingFor(Person $me)
    {
        if ($me->isChild()) {
            return collect();
        }

        return Pack::query()->where('status', Pack::PENDING)->with('author')->withCount('questions')->oldest()->get()
            ->filter(fn (Pack $p) => $p->isApprovableBy($me))->values();
    }

    public function create(Request $request): RedirectResponse
    {
        $pack = $this->packs->newDraft($request->user());

        return redirect("/studio/{$pack->id}");
    }

    public function edit(Request $request, int $pack): View
    {
        $pack = $this->editable($request, $pack);

        return view('studio.edit', [
            'screen' => 'studio',
            'pack' => $pack,
            'data' => old() ? $this->packs->clean(old()) : $this->packs->editorData($pack),
            'books' => Scripture::books(),
            'shelves' => Game::SHELVES,
            'textInstalled' => app(SermonText::class)->installed(),
            'studioData' => ['strings' => [
                'saving' => __('studio.autosaving'), 'saved' => __('studio.autosaved'), 'failed' => __('studio.autosave_failed'),
                'noneFound' => __('studio.sermon.none_found'), 'chosen' => __('studio.sermon.chosen', ['label' => ':label']),
                'noParagraph' => __('studio.sermon.no_paragraph'), 'searchNone' => __('studio.sermon.search_none'),
                'use' => __('studio.sermon.use', ['n' => ':n', 'code' => ':code']),
            ]],
            'saveLabel' => $request->user()->isChild() ? __('studio.save_child') : ($pack->status === Pack::DRAFT ? __('studio.save') : __('studio.save_changes')),
        ]);
    }

    /** The form: publish, keep a draft, or (without the page script) add or remove a question. */
    public function update(Request $request, int $pack): RedirectResponse
    {
        $pack = $this->editable($request, $pack);
        $input = $request->except(['_token', '_method', 'intent']);
        $intent = (string) $request->input('intent', 'publish');

        if ($intent === 'add' || str_starts_with($intent, 'remove-')) {
            $data = $this->packs->clean($input);
            if ($intent === 'add') {
                $data['questions'][] = $this->packs->blankQuestion();
            } else {
                array_splice($data['questions'], (int) substr($intent, 7), 1);
            }
            $this->packs->saveDraft($pack, $data);

            return redirect("/studio/{$pack->id}");
        }
        if ($intent === 'draft') {
            $this->packs->saveDraft($pack, $input);

            return redirect("/studio/{$pack->id}")->with('toast', __('studio.saved_draft'));
        }

        try {
            $pack = $this->packs->publish($pack, $input, $request->user());
        } catch (ValidationException $e) {
            // Keep what was typed as the draft, so nothing is lost.
            try {
                $this->packs->saveDraft($pack, $input);
            } catch (ValidationException) {
            }
            throw $e;
        }

        $key = $pack->status === Pack::APPROVED ? 'studio.published' : 'studio.published_waiting';

        return redirect('/studio')->with('toast', __($key, ['title' => $pack->title]));
    }

    /** Autosave from the page script: keeps the draft, publishes nothing. */
    public function autosave(Request $request, int $pack): JsonResponse
    {
        $pack = $this->editable($request, $pack);
        $this->packs->saveDraft($pack, $request->except(['_token', '_method', 'intent']));

        return response()->json(['saved' => true, 'message' => __('studio.autosaved')]);
    }

    /** An author deletes their own quiz (a steward can delete any but starter packs here). */
    public function destroy(Request $request, int $pack): RedirectResponse
    {
        $pack = $this->editable($request, $pack);
        abort_if($pack->starter, 403);
        $title = $pack->title ?: __('studio.untitled');
        $pack->delete();

        return redirect('/studio')->with('toast', __('studio.deleted', ['title' => $title]));
    }

    public function approve(Request $request, int $pack): RedirectResponse
    {
        $pack = Pack::query()->findOrFail($pack);
        abort_unless($pack->isApprovableBy($request->user()), 403);
        $this->packs->approve($pack, $request->user());

        return back()->with('toast', __('studio.approved', ['title' => $pack->title]));
    }

    public function reject(Request $request, int $pack): RedirectResponse
    {
        $pack = Pack::query()->with('author')->findOrFail($pack);
        abort_unless($pack->isApprovableBy($request->user()), 403);
        $this->packs->reject($pack, $request->user());

        return back()->with('toast', __('studio.rejected', ['title' => $pack->title, 'name' => $pack->author?->name]));
    }

    /** Loads a quiz file (grown-ups only). */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:512']], ['file.*' => __('studio.errors.file')]);
        $json = json_decode((string) file_get_contents($request->file('file')->getRealPath()), true);
        $pack = $this->packs->import($json, $request->user());
        $key = $pack->status === Pack::APPROVED ? 'studio.imported' : 'studio.imported_waiting';

        return redirect('/studio')->with('toast', __($key, ['title' => $pack->title]));
    }

    private function editable(Request $request, int $id): Pack
    {
        $pack = Pack::query()->findOrFail($id);
        abort_unless($pack->isEditableBy($request->user()), 403);

        return $pack;
    }
}
