@extends('layouts.app', ['title' => __('children.title')])

@section('content')
  <header class="page-h">
    <h1>{{ __('children.title') }}</h1>
    <p class="muted">{{ __('children.intro') }}</p>
  </header>

  @if ($children->isEmpty())
    <p class="card muted">{{ __('children.none') }}</p>
  @else
    <ul class="people">
      @foreach ($children as $child)
        <li class="card">
          <span class="av lg" aria-hidden="true">{{ $child->avatarEmoji() }}</span>
          <div>
            <h2>{{ $child->name }}</h2>
            <p class="muted">@if ($child->birth_year){{ __('children.age', ['year' => $child->birth_year]) }} · @endif{{ $child->home?->city ?? __('children.no_home') }}</p>
          </div>
          <a class="btn plain sm" href="/children/{{ $child->id }}" aria-label="{{ __('children.edit_label', ['name' => $child->name]) }}">{{ __('children.edit') }}</a>
        </li>
      @endforeach
    </ul>
  @endif

  <p><a class="btn" href="/children/new">{{ __('children.add') }}</a></p>
@endsection
