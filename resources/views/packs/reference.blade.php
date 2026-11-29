{{-- Where a question comes from: its Scripture, or its sermon, paragraph and quote. --}}
@if ($question->ref_scripture || $question->sermon)
  <section class="reference" aria-label="{{ __('packs.practice.reference') }}">
    @if ($question->ref_scripture)
      <p class="ref-line"><span aria-hidden="true">📖</span> {{ $question->ref_scripture }}</p>
    @elseif ($question->sermon)
      @if ($question->quote)
        <blockquote class="sermon-quote">{{ $question->quote }}</blockquote>
      @endif
      <p class="ref-line"><span aria-hidden="true">🕊️</span> <cite>{{ $question->sermon->title }}</cite> · {{ $question->sermon->code }} · {{ __('packs.practice.paragraph', ['n' => $question->ref_paragraph]) }}<span class="muted"> · {{ $question->sermon->date_text }}@if ($question->sermon->location) · {{ $question->sermon->location }}@endif</span></p>
    @endif
  </section>
@endif
