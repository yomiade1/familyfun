{{-- Solo practice: one question, four coloured shaped answers; after answering, the reference. --}}
@extends('layouts.app')

@section('content')
  @php
      $me = auth()->user();
      $answered = $chosen !== null;
      $right = $question->answers[$question->correct] ?? '';
      $shapes = __('packs.practice.shapes');
  @endphp
  <section class="practice nightbox" aria-labelledby="qtext">
    <div class="g-top"><span>{{ __('packs.practice.progress', ['n' => $n, 'total' => $total]) }}</span><span class="muted">{{ $pack->title }}</span></div>
    <h1 class="qtext" id="qtext">{{ $question->text }}</h1>
    @if (! $answered && $question->quote)
      <details class="read-first"><summary>{{ __('packs.practice.read_first') }}</summary>@include('packs.reference')</details>
    @endif
    @if ($question->isFlagged())
      <p><span class="tag flagged">{{ __('packs.flagged') }}</span></p>
    @endif
    <form method="post" action="/practice/{{ $pack->id }}">
      @csrf
      <input type="hidden" name="question" value="{{ $question->id }}"/>
      <input type="hidden" name="n" value="{{ $n }}"/>
      <ul class="answers">
        @foreach ($question->answers as $k => $answer)
          @php
              $state = ! $answered ? '' : ($k === $question->correct ? 'right' : ($k === $chosen ? 'mine dim' : 'dim'));
              $label = __('packs.practice.answer_label', ['shape' => $shapes[$k], 'answer' => $answer])
                  .($answered && $k === $question->correct ? ', '.__('packs.practice.right_answer') : '')
                  .($answered && $k === $chosen ? ', '.__('packs.practice.your_answer') : '');
          @endphp
          <li><button class="b{{ $k }} {{ $state }}" type="submit" name="choice" value="{{ $k }}" @disabled($answered) aria-label="{{ $label }}">
            <svg class="ic fill" aria-hidden="true"><use href="#s{{ $k }}"/></svg><span>{{ $answer }}</span>@if ($answered && $k === $question->correct)<svg class="ic tick" aria-hidden="true"><use href="#i-check"/></svg>@endif
          </button></li>
        @endforeach
      </ul>
    </form>
    @if ($answered)
      <div id="result" class="result-box" tabindex="-1">
        <p class="result {{ $chosen === $question->correct ? 'ok' : 'no' }}" role="status">{{ $chosen === $question->correct ? __('packs.practice.correct') : __('packs.practice.wrong', ['answer' => $right]) }}</p>
        @include('packs.reference')
        <a class="btn gold big" id="next" href="/practice/{{ $pack->id }}?n={{ $n + 1 }}">{{ $n < $total ? __('packs.practice.next') : __('packs.practice.finish') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></a>
      </div>
    @else
      <p class="note">{{ __('packs.practice.choose') }}</p>
    @endif
  </section>
  @if ($answered && $me->isGrownUp() && ! $question->isFlagged())
    <div class="card">@include('packs.flag', ['type' => 'question', 'id' => $question->id])</div>
  @endif
  <script>(function(){var r=document.getElementById('result');if(r&&location.hash==='#result')r.focus();})()</script>
  @php $practiceData = ['pack' => $pack->id, 'title' => $pack->title, 'questions' => $offlineQuiz, 'strings' => __('packs.practice') + ['offline' => __('offline.practice_offline')]]; @endphp
  <script type="application/json" id="practice-data">@json($practiceData)</script>
  <script src="{{ \App\Support\Asset::url('app/practice.js') }}" defer></script>
@endsection
