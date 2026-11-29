<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Game;
use App\Models\Person;
use App\Models\Sermon;
use App\Support\Articles;
use App\Support\Scripture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Discover, the family encyclopedia (Milestone 10): browse by shelf and
 * topic, search, read an article (with its quiz), the timeline and the atlas.
 */
class DiscoverController
{
    public function index(Request $request): View
    {
        $me = $request->user();
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $shelf = in_array($request->query('shelf'), Game::SHELVES, true) ? $request->query('shelf') : null;
        $topic = $shelf && in_array($request->query('topic'), Articles::topics($shelf), true) ? $request->query('topic') : null;

        $articles = $this->visible($me)
            ->when($shelf, fn ($b) => $b->where('shelf', $shelf))
            ->when($topic, fn ($b) => $b->where('topic', $topic))
            ->when($q !== '', function (Builder $b) use ($q) {
                foreach (preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], mb_strtolower($word)).'%';
                    $b->where(fn ($w) => $w->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(summary) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(body) LIKE ?', [$like])->orWhereRaw('LOWER(place) LIKE ?', [$like]));
                }
            })
            ->orderByDesc('starter')->orderBy('title')->get();

        return view('discover.index', [
            'screen' => 'discover',
            'articles' => $articles,
            'byShelf' => collect(Game::SHELVES)->mapWithKeys(fn ($s) => [$s => $articles->where('shelf', $s)->values()]),
            'q' => $q, 'shelf' => $shelf, 'topic' => $topic,
            'filtered' => $q !== '' || $shelf !== null,
            'topics' => $shelf ? Articles::topics($shelf) : [],
        ]);
    }

    public function show(Request $request, int $article): View
    {
        $me = $request->user();
        $article = Article::query()->with(['author', 'pack', 'sermon'])->findOrFail($article);
        abort_unless($article->isVisibleTo($me), 404);
        $codes = collect($article->passages ?? [])->pluck('sermon')->unique()->all();
        $pack = $article->pack && $article->pack->isVisibleTo($me) ? $article->pack->loadCount('questions') : null;

        return view('discover.show', [
            'screen' => 'discover',
            'title' => $article->title,
            'article' => $article,
            'sermons' => Sermon::query()->whereIn('code', $codes)->get()->keyBy('code'),
            'pack' => $pack,
            'readAloud' => ['read' => __('discover.read_aloud'), 'stop' => __('discover.stop_reading'), 'lang' => str_replace('_', '-', app()->getLocale())],
        ]);
    }

    /** The timeline: dated articles in order; the Bible's undated articles in the order of its books. */
    public function timeline(Request $request): View
    {
        $me = $request->user();
        $shelf = in_array($request->query('shelf'), Game::SHELVES, true) ? $request->query('shelf') : null;
        $all = $this->visible($me)->when($shelf, fn ($b) => $b->where('shelf', $shelf))->get();
        $dated = $all->whereNotNull('year')->sortBy([['year', 'asc'], ['title', 'asc']])->values();
        $undated = $shelf === 'bible' || $shelf === null
            ? $this->inBibleOrder($all->whereNull('year')->where('shelf', 'bible'))
            : collect();

        return view('discover.timeline', ['screen' => 'discover', 'title' => __('discover.timeline.title'),
            'shelf' => $shelf, 'dated' => $dated, 'undated' => $undated]);
    }

    public function atlas(Request $request): View
    {
        $placed = $this->visible($request->user())->whereNotNull('lat')->whereNotNull('lon')->whereNotNull('place')
            ->orderBy('place')->orderBy('title')->get();

        return view('discover.atlas', [
            'screen' => 'discover', 'title' => __('discover.atlas.title'), 'placed' => $placed,
            'byShelf' => collect(Game::SHELVES)->mapWithKeys(fn ($s) => [$s => $placed->where('shelf', $s)->values()])->filter->isNotEmpty(),
            'places' => $placed->map(fn (Article $a) => ['name' => $a->place, 'lat' => $a->lat, 'lon' => $a->lon])->unique('name')->values(),
        ]);
    }

    /** The article's picture, for the signed-in family only. */
    public function picture(Request $request, int $article): Response
    {
        $article = Article::query()->findOrFail($article);
        $me = $request->user();
        abort_unless($article->image && ($article->isVisibleTo($me) || $article->isEditableBy($me)), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($article->image), 404);

        return response($disk->get($article->image), 200, [
            'Content-Type' => str_ends_with($article->image, '.webp') ? 'image/webp' : 'image/jpeg',
            'Cache-Control' => 'private, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return Builder<Article> */
    private function visible(Person $me): Builder
    {
        return Article::query()->visibleTo($me);
    }

    /** @param  Collection<int, Article>  $articles */
    private function inBibleOrder(Collection $articles): Collection
    {
        $books = array_flip(array_keys(Scripture::books()));

        return $articles->sortBy(function (Article $a) use ($books) {
            $p = Scripture::parse($a->ref_scripture);

            return $p ? sprintf('%02d-%03d-%03d', $books[$p['book']], $p['chapter'], $p['verse']) : '99';
        })->values();
    }
}
