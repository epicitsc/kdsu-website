<section class="w sec-areas" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Cards" @endif>
  @if (filled($b['eyebrow'] ?? null) || filled($b['heading'] ?? null))
    <div class="sec-head">
      <div class="t">
        @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
        @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
      </div>
    </div>
  @endif
  <div class="areas">
    @foreach ($b['items'] as $item)
      <article @class([$item['class'] => $item['class'] !== '', 'linked' => (bool) $item['href']])>
        <span class="num">{{ $item['num'] }}</span>
        <h3>
          @if ($item['href'])
            <a href="{{ $item['href'] }}" @if ($item['new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['title'] ?? '' }}</a>
          @else
            {{ $item['title'] ?? '' }}
          @endif
        </h3>
        @if (filled($item['description'] ?? null))<p>{{ $item['description'] }}</p>@endif
        @if (filled($item['tag'] ?? null) || $item['href'])
          <span class="t"><span>{{ $item['tag'] ?? '' }}</span>@if ($item['href'])<span class="go">@include('partials.icons.arrow', ['s' => 22])</span>@endif</span>
        @endif
      </article>
    @endforeach
  </div>
</section>
