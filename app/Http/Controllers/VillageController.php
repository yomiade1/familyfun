<?php

namespace App\Http\Controllers;

use App\Models\Home;
use App\Models\Note;
use App\Models\Person;
use App\Support\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The Village (Milestone 9). App\Support\Village keeps who is there and
 * passes steps, arrivals and waves on over the socket.
 *
 * - GET    /village              the picture, and the lists that do everything it does
 * - POST   /village/here         "I am still here" (with where I stand); answers who is here and any waves
 * - POST   /village/move         a step, at most four a second
 * - POST   /village/leave        leaving the page
 * - POST   /village/knock        knocking at a home
 * - GET    /village/note/{home}  the note form
 * - POST   /village/notes        leaving a note (children: ready-made phrases only)
 * - GET    /village/inbox        notes and knocks at my home's door
 * - DELETE /village/notes/{note} a steward removes a note
 */
class VillageController
{
    public function __construct(private Village $village) {}

    public function index(Request $request): View
    {
        $me = $request->user();
        $homes = Home::query()->active()->ordered()->get();
        $people = Person::query()->active()->with('home')->orderBy('name')->get();
        $byHome = $people->filter(fn (Person $p) => $p->home?->active)->groupBy('home_id');

        $places = $homes->map(function (Home $h) use ($byHome, $me) {
            $local = Carbon::now($h->timezone);

            return [
                'home' => $h,
                'residents' => ($byHome[$h->id] ?? collect())->values(),
                'mine' => $me->home_id === $h->id,
                'time' => $local->isoFormat(__('nights.format.time')),
                'night' => $local->hour < 6 || $local->hour >= 19,
            ];
        });
        $present = $this->village->presentIds();

        return view('village.index', [
            'screen' => 'village',
            'places' => $places,
            'others' => $people->whereNotIn('id', [$me->id])->values(),
            'present' => $present,
            'unread' => $this->village->unread($me),
            'boot' => [
                'me' => $me->id,
                'myHome' => $me->home?->active ? $me->home_id : null,
                'homes' => $places->map(fn ($p) => [
                    'id' => $p['home']->id, 'name' => $p['home']->name, 'tz' => $p['home']->timezone,
                    'roof' => Home::ROOFS[$p['home']->roof_colour] ?? $p['home']->roof_colour,
                    'people' => $p['residents']->pluck('name')->all(),
                ])->values(),
                'people' => $people->map(fn (Person $p) => [$p->id, $p->name, $p->avatarEmoji(), $p->home?->active ? $p->home_id : null])->values(),
                'here' => $this->village->present()->values(),
                'socket' => $this->socket(),
                'poll' => 3000,
                'keepalive' => 10000,
                'step' => Village::STEP_MS,
                'timeFormat' => ['hour' => 'numeric', 'minute' => '2-digit'],
                'unread' => $this->village->unread($me),
                'csrf' => csrf_token(),
                'strings' => collect(__('village'))->except(['steward', 'phrases', 'form', 'inbox', 'moment', 'unread'])->all(),
            ],
        ]);
    }

    public function here(Request $request): JsonResponse
    {
        $data = $request->validate($this->point() + ['w' => ['nullable', 'integer', 'min:0']]);
        $me = $request->user();
        $this->village->here($me, $data['x'] ?? null, $data['y'] ?? null);

        return response()->json([
            'here' => $this->village->present()->values(),
            'waves' => $this->village->wavesFor($me, (int) ($data['w'] ?? 0)),
        ]);
    }

    public function move(Request $request): JsonResponse
    {
        $data = $request->validate(['x' => ['required', ...$this->coordinate()], 'y' => ['required', ...$this->coordinate()]]);

        return response()->json(['sent' => $this->village->move($request->user(), (int) $data['x'], (int) $data['y'])]);
    }

    public function leave(Request $request): JsonResponse
    {
        $this->village->leave($request->user());

        return response()->json(['ok' => true]);
    }

    public function knock(Request $request): JsonResponse|RedirectResponse
    {
        $home = $this->home((int) $request->input('home'));
        $result = $this->village->knock($request->user(), $home);
        $names = implode(__('village.and'), $result['waved']);
        $message = match (true) {
            $result['residents'] === 0 => __('village.knocked.nobody', ['home' => $home->name]),
            $result['waved'] && $result['marker'] => __('village.knocked.waved_and_marker', ['names' => $names]),
            (bool) $result['waved'] => __('village.knocked.waved', ['names' => $names]),
            default => __('village.knocked.marker', ['home' => $home->name]),
        };

        if ($request->expectsJson()) {
            return response()->json(['message' => $message] + $result);
        }

        return redirect('/village')->with('toast', $message);
    }

    public function noteForm(Request $request, int $home): View
    {
        $home = $this->home($home);

        return view('village.note', [
            'screen' => 'village',
            'title' => __('village.form.eyebrow'),
            'home' => $home,
            'child' => $request->user()->isChild(),
            'phrases' => $this->village->phrases(),
        ]);
    }

    public function storeNote(Request $request): RedirectResponse
    {
        $me = $request->user();
        $phrases = array_keys($this->village->phrases());
        $rules = ['home' => ['required', 'integer']];
        if ($me->isChild()) {
            // Children never send their own words, by form or by any other request.
            $rules += ['text' => ['prohibited'], 'phrase' => ['required', 'string', Rule::in($phrases)]];
            $messages = ['text.prohibited' => __('village.form.child_text'), 'phrase.required' => __('village.form.child_text')];
        } else {
            $rules += ['text' => ['nullable', 'string', 'max:'.Village::NOTE_MAX], 'phrase' => ['nullable', 'string', Rule::in($phrases)]];
            $messages = [];
        }
        $data = $request->validate($rules, $messages);
        $home = $this->home((int) $data['home']);
        $text = $me->isChild() ? null : (trim((string) ($data['text'] ?? '')) ?: null);
        $phrase = $text === null ? ($data['phrase'] ?? null) : null;
        if ($text === null && $phrase === null) {
            throw ValidationException::withMessages(['text' => __('village.form.empty')]);
        }

        Note::query()->create(['from_id' => $me->id, 'home_id' => $home->id, 'kind' => Note::NOTE, 'text' => $text, 'phrase_key' => $phrase]);

        return redirect('/village')->with('toast', __('village.form.sent', ['home' => $home->name]));
    }

    public function inbox(Request $request): View
    {
        $me = $request->user();
        $home = $me->home?->active ? $me->home : null;
        $notes = collect();
        if ($home) {
            $notes = Note::query()->with('from')->where('home_id', $home->id)->latest('updated_at')->latest('id')->limit(100)->get();
            // Seen now: they stay marked "new" on this page only.
            Note::query()->where('home_id', $home->id)->unread()->update(['read_at' => now()]);
        }

        return view('village.inbox', ['screen' => 'village', 'title' => __('village.inbox.title'), 'home' => $home, 'notes' => $notes]);
    }

    public function destroyNote(Request $request, Note $note): RedirectResponse
    {
        $note->delete();

        return back()->with('toast', __('village.inbox.removed'));
    }

    private function home(int $id): Home
    {
        $home = Home::query()->active()->find($id);
        abort_if($home === null, 404);

        return $home;
    }

    /** @return array<string, list<mixed>> */
    private function point(): array
    {
        return ['x' => ['nullable', 'required_with:y', ...$this->coordinate()], 'y' => ['nullable', 'required_with:x', ...$this->coordinate()]];
    }

    /** @return list<string> */
    private function coordinate(): array
    {
        return ['integer', 'min:0', 'max:'.Village::SIZE];
    }

    /** Where the browser opens the socket, as for the live quiz; null without a socket server. */
    private function socket(): ?array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return null;
        }

        return ['url' => config('live.socket_url') ?: null, 'key' => config('broadcasting.connections.reverb.key')];
    }
}
