{{-- One quote of a Message article in the editor. $i is its index, or "#" in the template the page script copies. --}}
@php
    $n = is_int($i) ? $i + 1 : '#';
    $nm = fn (string $f) => is_int($i) ? "passages[$i][$f]" : "passages[#][$f]";
    $id = fn (string $f) => 'p'.(is_int($i) ? $i : '#').'-'.$f;
    $pErrors = is_int($i) ? collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, "passages.$i."))->flatten() : collect();
@endphp
<fieldset class="card q passage" data-q>
  <legend class="sr-only" data-tpl="{{ __('discover.editor.passage_n', ['n' => ':n']) }}">{{ __('discover.editor.passage_n', ['n' => $n]) }}</legend>
  <div class="q-top">
    <b aria-hidden="true" data-tpl="{{ __('discover.editor.passage_n', ['n' => ':n']) }}">{{ __('discover.editor.passage_n', ['n' => $n]) }}</b>
    <button type="submit" name="intent" value="remove-{{ is_int($i) ? $i : '#' }}" class="btn sm plain q-del" data-act="q-del" data-value-tpl="remove-:i" aria-label="{{ __('discover.editor.remove_passage', ['n' => $n]) }}" data-aria-tpl="{{ __('discover.editor.remove_passage', ['n' => ':n']) }}"><svg class="ic" aria-hidden="true"><use href="#i-bin"/></svg></button>
  </div>
  @if ($pErrors->isNotEmpty())
    <ul class="err q-errors">@foreach ($pErrors as $m)<li>{{ $m }}</li>@endforeach</ul>
  @endif
  @include('studio.sermon-ref', ['nm' => $nm, 'id' => $id, 'dn' => fn (string $f) => "passages[#][$f]", 'di' => fn (string $f) => "p#-$f",
      'ref' => $p, 'attrs' => '', 'hide' => false, 'legend' => __('studio.sermon.legend')])
</fieldset>
