<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Game;
use App\Models\Pack;
use App\Models\Person;
use App\Support\ArticleImages;
use App\Support\Articles;
use App\Support\Scripture;
use App\Support\SermonText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The article editor in the Studio (Milestone 10), for grown-ups: title,
 * topic, text with simple formatting, references (the same Scripture and
 * sermon pickers as quizzes), its quiz, when and where, and one picture.
 */
class ArticleStudioController
{
    private const FIELDS_OUT = ['_token', '_method', 'intent', 'image', 'remove_image'];

    public function __construct(private Articles $articles, private ArticleImages $images) {}

    public function create(Request $request): RedirectResponse
    {
        $article = $this->articles->newDraft($request->user());

        return redirect("/studio/articles/{$article->id}");
    }

    public function edit(Request $request, int $article): View
    {
        $me = $request->user();
        $article = $this->editable($request, $article);

        return view('studio.article', [
            'screen' => 'studio',
            'article' => $article,
            'data' => old() ? $this->articles->clean(old()) : $this->articles->editorData($article),
            'books' => Scripture::books(),
            'shelves' => Game::SHELVES,
            'topics' => config('familyfun.article_topics'),
            'packs' => $this->packsFor($me),
            'cities' => require resource_path('data/cities.php'),
            'textInstalled' => app(SermonText::class)->installed(),
            'studioData' => ['strings' => [
                'saving' => __('studio.autosaving'), 'saved' => __('studio.autosaved'), 'failed' => __('studio.autosave_failed'),
                'noneFound' => __('studio.sermon.none_found'), 'chosen' => __('studio.sermon.chosen', ['label' => ':label']),
                'noParagraph' => __('studio.sermon.no_paragraph'), 'searchNone' => __('studio.sermon.search_none'),
                'use' => __('studio.sermon.use', ['n' => ':n', 'code' => ':code']),
            ]],
            'saveLabel' => $article->status === Pack::DRAFT ? __('discover.editor.save') : __('studio.save_changes'),
        ]);
    }

    /** Publish, keep a draft, or (without the page script) add or remove a quote. */
    public function update(Request $request, int $article): RedirectResponse
    {
        $me = $request->user();
        $article = $this->editable($request, $article);
        $input = $request->except(self::FIELDS_OUT);
        $intent = (string) $request->input('intent', 'publish');
        $this->picture($request, $article);

        if ($intent === 'add' || str_starts_with($intent, 'remove-')) {
            $data = $this->articles->clean($input);
            if ($intent === 'add') {
                $data['passages'][] = $this->articles->blankPassage();
            } else {
                array_splice($data['passages'], (int) substr($intent, 7), 1);
            }
            $this->articles->saveDraft($article, $data);

            return redirect("/studio/articles/{$article->id}#passages");
        }
        if ($intent === 'draft') {
            $this->articles->saveDraft($article, $input);

            return redirect("/studio/articles/{$article->id}")->with('toast', __('studio.saved_draft'));
        }

        try {
            $article = $this->articles->publish($article, $input, $me);
        } catch (ValidationException $e) {
            try {
                $this->articles->saveDraft($article, $input);
            } catch (ValidationException) {
            }
            throw $e;
        }
        $key = $article->status === Pack::APPROVED ? 'discover.editor.published' : 'discover.editor.published_waiting';

        return redirect("/discover/{$article->id}")->with('toast', __($key, ['title' => $article->title]));
    }

    public function autosave(Request $request, int $article): JsonResponse
    {
        $article = $this->editable($request, $article);
        $this->articles->saveDraft($article, $request->except(self::FIELDS_OUT));

        return response()->json(['saved' => true, 'message' => __('studio.autosaved')]);
    }

    public function destroy(Request $request, int $article): RedirectResponse
    {
        $article = $this->editable($request, $article);
        abort_if($article->starter, 403);
        $title = $article->title ?: __('studio.untitled');
        $this->images->remove($article);
        $article->delete();

        return redirect('/studio')->with('toast', __('studio.deleted', ['title' => $title]));
    }

    /** A new picture replaces the old one at once; it is not part of the draft. */
    private function picture(Request $request, Article $article): void
    {
        if ($request->boolean('remove_image')) {
            $this->images->remove($article);
        }
        if ($request->hasFile('image')) {
            $request->validate(
                ['image' => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.config('familyfun.article_image_upload_max_kb')]],
                ['image.*' => __('discover.errors.image')],
            );
            $this->images->store($article, $request->file('image'));
        }
    }

    /** Quizzes an article may link to: those the family can see, and the author's own. */
    private function packsFor(Person $me)
    {
        return Pack::query()->where(fn ($q) => $q->visibleTo($me)->orWhere('author_id', $me->id))
            ->where('status', '!=', Pack::REJECTED)->orderBy('shelf')->orderBy('title')->get(['id', 'title', 'shelf', 'cover', 'status']);
    }

    private function editable(Request $request, int $id): Article
    {
        $article = Article::query()->findOrFail($id);
        abort_unless($article->isEditableBy($request->user()), 403);

        return $article;
    }
}
