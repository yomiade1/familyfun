<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChildRequest;
use App\Models\Home;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** An adult's own children: add them and change their profiles. */
class ChildrenController
{
    public function index(Request $request): View
    {
        return view('children.index', [
            'screen' => 'children',
            'children' => $request->user()->children()->with('home')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('addChild', Person::class);

        return $this->form(new Person(['avatar' => 'rabbit', 'home_id' => $request->user()->home_id]));
    }

    public function store(ChildRequest $request): RedirectResponse
    {
        Gate::authorize('addChild', Person::class);
        $me = $request->user();

        $child = Person::query()->create($request->validated() + [
            'role' => Person::CHILD,
            'guardian_id' => $me->id,
            'active' => true,
        ]);

        return redirect()->route('children')->with('toast', __('children.added', ['name' => $child->name]));
    }

    public function edit(int $child): View
    {
        $child = $this->child($child);

        return $this->form($child);
    }

    public function update(ChildRequest $request, int $child): RedirectResponse
    {
        $child = $this->child($child);
        $child->update($request->validated());

        return redirect()->route('children')->with('toast', __('children.saved', ['name' => $child->name]));
    }

    private function child(int $id): Person
    {
        $child = Person::query()->where('role', Person::CHILD)->find($id);
        abort_unless($child, 404);
        Gate::authorize('update', $child);

        return $child;
    }

    private function form(Person $child): View
    {
        return view('children.form', [
            'screen' => 'children',
            'child' => $child,
            'homes' => Home::query()->active()->ordered()->get(),
        ]);
    }
}
