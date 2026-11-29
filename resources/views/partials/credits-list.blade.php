<ul class="credits">
  @foreach (['vgr', 'library', 'golden', 'kjv'] as $key)
    <li><b>{{ __("credits.$key.name") }}</b> <span>{{ __("credits.$key.body") }}</span></li>
  @endforeach
</ul>
