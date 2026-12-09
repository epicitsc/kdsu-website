@php($cols = in_array((int) ($b['columns'] ?? 3), [2, 3, 4], true) ? (int) $b['columns'] : 3)
<section class="sec" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Photo gallery" @endif>
  <div class="w">
    @if (filled($b['eyebrow'] ?? null) || filled($b['heading'] ?? null))
      <div class="sec-head"><div class="t">
        @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
        @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
      </div></div>
    @endif
    <ul class="gallery cols-{{ $cols }}">
      @foreach ($b['images'] as $img)
        <li>
          <figure>
            <div class="img"><img loading="lazy" src="{{ $img['url'] }}" alt="{{ $img['alt'] ?? '' }}"></div>
            @if (filled($img['caption'] ?? null))<figcaption>{{ $img['caption'] }}</figcaption>@endif
          </figure>
        </li>
      @endforeach
    </ul>
  </div>
</section>
