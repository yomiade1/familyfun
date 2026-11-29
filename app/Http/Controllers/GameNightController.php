<?php

namespace App\Http\Controllers;

use App\Live\LiveGames;
use App\Models\GameNight;
use App\Models\Pack;
use App\Support\GameNights;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;

/**
 * Game nights (Milestone 7).
 *
 * - GET    /nights                    every night on now or to come (everyone)
 * - GET    /nights/new, POST /nights  plan one (grown-ups), in the creator's own time zone
 * - GET    /nights/{night}/edit, PUT, DELETE   its creator or a steward
 * - GET    /nights/times              the chosen time in every home, for the form's helper
 * - POST   /nights/{night}/remind     "Remind me": the banner from an hour before, and a calendar file
 * - DELETE /nights/{night}/remind     no more reminders
 * - GET    /nights/{night}/calendar   the calendar file again
 * - GET    /nights/{night}/lobby      the lobby's code once the host has opened it (the banner asks)
 * - POST   /nights/{night}/host       the host opens the lobby
 */
class GameNightController
{
    public function __construct(private GameNights $nights) {}

    public function index(Request $request): View
    {
        $me = $request->user();
        $homes = $this->nights->homes();
        $rows = $this->nights->upcoming()->map(fn (array $row) => $row + [
            'homes' => $this->nights->inHomes($row['start'], $homes),
            'mine' => $this->nights->format($row['start']->copy()->setTimezone($me->timezone()), 'date_time'),
            'reminded' => $this->nights->isReminded($row['night'], $me),
            'on' => $row['start']->lte(now()),
        ]);

        return view('nights.index', ['screen' => 'home', 'title' => __('nights.title'), 'rows' => $rows]);
    }

    public function create(Request $request): View
    {
        $me = $request->user();
        $start = Carbon::now($me->timezone())->addDay()->setTime(19, 0);

        return $this->form($request, new GameNight(['repeat' => GameNight::NONE]), [
            'title' => '', 'date' => $start->format('Y-m-d'), 'time' => $start->format('H:i'), 'weekly' => false, 'pack' => '',
        ]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        return $this->save($request, new GameNight);
    }

    public function edit(Request $request, GameNight $night): View
    {
        $me = $request->user();
        abort_unless($night->isEditableBy($me), 403);
        // A weekly night is changed from its next occurrence onwards.
        $start = ($night->occurrence() ?? $night->starts_at)->copy()->setTimezone($me->timezone());

        return $this->form($request, $night, [
            'title' => $night->title, 'date' => $start->format('Y-m-d'), 'time' => $start->format('H:i'),
            'weekly' => $night->isWeekly(), 'pack' => (string) ($night->pack_id ?? ''),
        ]);
    }

    public function update(Request $request, GameNight $night): View|RedirectResponse
    {
        abort_unless($night->isEditableBy($request->user()), 403);

        return $this->save($request, $night);
    }

    public function destroy(Request $request, GameNight $night): RedirectResponse
    {
        abort_unless($night->isEditableBy($request->user()), 403);
        $night->delete();

        return redirect('/nights')->with('toast', __('nights.removed'));
    }

    /** The helper beside the form: the chosen time in every home, with a warning for late hours. */
    public function times(Request $request): JsonResponse
    {
        $tz = $request->user()->timezone();
        $instant = $this->nights->instant((string) $request->query('date'), (string) $request->query('time'), $tz);

        return response()->json(['html' => view('nights.times', $this->timesData($instant))->render()]);
    }

    /** "Remind me": remembered for the banner, and the calendar file downloads. */
    public function remind(Request $request, GameNight $night): Response|JsonResponse
    {
        $night->reminded()->syncWithoutDetaching([$request->user()->id]);
        // The page script gets a small 200, never an empty 204: browsers have
        // aborted empty replies through a compressing proxy (see Milestone 6).
        if ($request->expectsJson()) {
            return response()->json(['reminded' => true, 'calendar' => "/nights/{$night->id}/calendar"]);
        }

        return $this->calendarFile($night);
    }

    public function forget(Request $request, GameNight $night): RedirectResponse
    {
        $night->reminded()->detach($request->user()->id);

        return back()->with('toast', __('nights.remind.off'));
    }

    public function calendar(GameNight $night): Response
    {
        return $this->calendarFile($night);
    }

    /** The lobby's code, once the host has opened it for the occurrence on now. */
    public function lobby(GameNight $night): JsonResponse
    {
        $start = $night->occurrence();
        $game = $start && $start->lte(now()) ? $this->nights->lobby($night, $start) : null;

        return response()->json(['code' => $game?->code]);
    }

    /** The host opens the lobby, with the night's quiz or one they choose. */
    public function host(Request $request, GameNight $night, LiveGames $live): RedirectResponse
    {
        $me = $request->user();
        abort_unless($night->isHostableBy($me), 403, __('nights.host.only_host'));
        $start = $night->occurrence();
        abort_unless($start !== null, 404);

        // A lobby already open for this night: the host goes back to it.
        if ($open = $this->nights->lobby($night, $start)) {
            return redirect("/live/{$open->code}");
        }

        $pack = Pack::query()->find((int) ($request->input('pack') ?: $night->pack_id));
        if (! $pack || ! $pack->isVisibleTo($me) || ! $live->canHost($me, $pack)) {
            return back()->with('toast', __('nights.host.cannot'));
        }
        $game = $live->host($me, $pack);
        $game->forceFill(['game_night_id' => $night->id])->save();

        return redirect("/live/{$game->code}");
    }

    // ---- The form ------------------------------------------------------------

    /** @param  array{title: string, date: string, time: string, weekly: bool, pack: string}  $values */
    private function form(Request $request, GameNight $night, array $values, ?MessageBag $errors = null): View
    {
        $tz = $request->user()->timezone();

        return view('nights.form', [
            'screen' => 'home',
            'title' => __($night->exists ? 'nights.form.edit_title' : 'nights.form.new_title'),
            'night' => $night,
            'values' => $values,
            'tz' => $tz,
            'packs' => $this->nights->packChoices(),
            'times' => $this->timesData($this->nights->instant($values['date'], $values['time'], $tz)),
            'formErrors' => $errors ?? new MessageBag,
        ]);
    }

    private function save(Request $request, GameNight $night): View|RedirectResponse
    {
        $me = $request->user();
        $tz = $me->timezone();
        $values = [
            'title' => trim((string) $request->input('title')),
            'date' => (string) $request->input('date'),
            'time' => (string) $request->input('time'),
            'weekly' => $request->boolean('weekly'),
            'pack' => (string) $request->input('pack', ''),
        ];
        $instant = $this->nights->instant($values['date'], $values['time'], $tz);

        // "Check the times": show the form again with the helper filled in.
        if ($request->has('check')) {
            return $this->form($request, $night, $values);
        }

        $errors = $this->errors($values, $instant);
        if ($errors->isNotEmpty()) {
            return $this->form($request, $night, $values, $errors);
        }

        $night->fill([
            'title' => $values['title'],
            'starts_at' => $instant,
            'timezone' => $tz,
            'repeat' => $values['weekly'] ? GameNight::WEEKLY : GameNight::NONE,
            'pack_id' => $values['pack'] !== '' ? (int) $values['pack'] : null,
        ]);
        if (! $night->exists) {
            $night->created_by = $me->id;
        }
        $night->save();

        return redirect('/home')->with('toast', __('nights.saved'));
    }

    /** @param  array{title: string, date: string, time: string, weekly: bool, pack: string}  $values */
    private function errors(array $values, ?Carbon $instant): MessageBag
    {
        $errors = new MessageBag;
        if ($values['title'] === '') {
            $errors->add('title', __('nights.form.title_required'));
        } elseif (mb_strlen($values['title']) > 80) {
            $errors->add('title', __('nights.form.title_long'));
        }
        if ($instant === null) {
            $errors->add('when', __('nights.form.invalid'));
        } elseif ($instant->lte(now())) {
            $errors->add('when', __('nights.form.past'));
        }
        if ($values['pack'] !== '' && ! $this->nights->packChoices()->contains('id', (int) $values['pack'])) {
            $errors->add('pack', __('nights.form.pack_invalid'));
        }

        return $errors;
    }

    /** @return array{times: list<array{home: string, city: string, tz: string, when: string, late: bool}>|null, late: list<string>} */
    private function timesData(?Carbon $instant): array
    {
        $times = $instant ? $this->nights->inHomes($instant) : null;

        return [
            'times' => $times,
            'late' => collect($times ?? [])->where('late', true)->pluck('home')->values()->all(),
        ];
    }

    private function calendarFile(GameNight $night): Response
    {
        $name = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $night->title), '-') ?: 'game-night';

        return response($this->nights->calendar($night, url('/home')), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.strtolower($name).'.ics"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
