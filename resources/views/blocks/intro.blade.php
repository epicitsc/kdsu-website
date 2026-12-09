@php($href = \App\Support\LinkResolver::href($b['link'] ?? null))
<section class="w" aria-labelledby="{{ $uid }}-h">
  <div class="intro">
    <h2 id="{{ $uid }}-h">{{ \App\Support\Html::heading($b['heading'] ?? '') }}</h2>
    <div class="body">
      @if (filled($b['text'] ?? null))<p>{{ $b['text'] }}</p>@endif
      @if ($href && filled($b['link_label'] ?? null))
        <a class="arrow" href="{{ $href }}" @if (\App\Support\LinkResolver::opensNewTab($b['link'] ?? null)) target="_blank" rel="noopener noreferrer" @endif>{{ $b['link_label'] }} @include('partials.icons.arrow', ['s' => 18])</a>
      @endif
    </div>
  </div>
</section>
