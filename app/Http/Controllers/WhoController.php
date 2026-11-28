<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Support\Devices;
use App\Support\PinLock;
use App\Support\SignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "Who's playing?": the people this browser remembers, and the children who
 * can be handed the browser now. Grown-ups enter their PIN; children tap.
 */
class WhoController
{
    public function __construct(private Devices $devices, private SignIn $signIn, private PinLock $pins) {}

    public function index(Request $request): View|RedirectResponse
    {
        $me = $this->current($request);
        if ($me?->isGrownUp() && ! $this->devices->remembers($request, $me)) {
            // Someone signed in before this browser was remembered (for example, by setup in Milestone 2).
            $this->devices->remember($request, $me);
        }

        $grownUps = $this->devices->people($request);
        if ($me?->isGrownUp() && ! $grownUps->contains('id', $me->id)) {
            $grownUps->push($me);
        }
        if (! $me && $grownUps->isEmpty()) {
            return redirect('/');
        }

        return view('who.index', [
            'me' => $me,
            'grownUps' => $grownUps,
            'children' => $this->tappableChildren($me),
        ]);
    }

    public function pin(Request $request, int $person): View|RedirectResponse
    {
        $person = $this->rememberedGrownUp($request, $person);
        if ($this->current($request)?->id === $person->id) {
            return redirect()->route('home');
        }

        return view('who.pin', [
            'person' => $person,
            'locked' => $person->isLocked(),
            'me' => $this->current($request),
        ]);
    }

    public function choose(Request $request, int $person): RedirectResponse
    {
        $chosen = Person::query()->find($person);
        abort_unless($chosen && $chosen->active, 404);

        if ($chosen->isChild()) {
            abort_unless(SignIn::canTapChild($this->current($request), $chosen), 403);
            $this->signIn->child($request, $chosen);

            return redirect()->route('home')->with('toast', __('who.hello_toast', ['name' => $chosen->name]));
        }

        $chosen = $this->rememberedGrownUp($request, $chosen->id);
        $result = $this->pins->attempt($chosen, (string) $request->input('pin', ''));

        if ($result === PinLock::OK) {
            $this->signIn->grownUp($request, $chosen);

            return redirect()->intended(route('home'))->with('toast', __('who.hello_toast', ['name' => $chosen->name]));
        }

        $message = $result === PinLock::LOCKED
            ? __('who.locked', ['name' => $chosen->name, 'minutes' => PinLock::MINUTES])
            : trans_choice('who.wrong', $this->pins->triesLeft($chosen), ['count' => $this->pins->triesLeft($chosen)]);

        return redirect()->route('who.pin', $chosen->id)->withErrors(['pin' => $message]);
    }

    public function signOut(Request $request): RedirectResponse
    {
        $this->signIn->out($request);

        return redirect($this->signIn->guestUrl($request));
    }

    private function current(Request $request): ?Person
    {
        $me = $request->user();

        return $me instanceof Person && $me->active ? $me : null;
    }

    /** An active grown-up this browser remembers, or 404. */
    private function rememberedGrownUp(Request $request, int $id): Person
    {
        $person = Person::query()->active()->grownUps()->find($id);
        abort_unless($person && $this->devices->remembers($request, $person), 404);

        return $person;
    }

    /** @return Collection<int, Person> */
    private function tappableChildren(?Person $me): Collection
    {
        if (! $me) {
            return collect();
        }
        $guardianId = $me->isChild() ? $me->guardian_id : $me->id;

        return Person::query()->active()->where('role', Person::CHILD)->where('guardian_id', $guardianId)
            ->with(['guardian', 'home'])->orderBy('name')->get()
            ->filter(fn (Person $child) => SignIn::canTapChild($me, $child))
            ->values();
    }
}
