<section class="w sec-routes" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Links" @endif>
  @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
  @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec routes-h">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
  <ul class="routes">
    @foreach ($b['items'] ?? [] as $item)
      @php($href = \App\Support\LinkResolver::href($item['link'] ?? null))
      <li>
        @if ($href)
          <a href="{{ $href }}" @if (\App\Support\LinkResolver::opensNewTab($item['link'] ?? null)) target="_blank" rel="noopener noreferrer" @endif>
            <h3>{{ $item['title'] ?? '' }}</h3><p>{{ $item['text'] ?? '' }}</p>@include('partials.icons.arrow', ['s' => 28])
          </a>
        @else
          <div class="nolink"><h3>{{ $item['title'] ?? '' }}</h3><p>{{ $item['text'] ?? '' }}</p><span></span></div>
        @endif
      </li>
    @endforeach
  </ul>
</section>
