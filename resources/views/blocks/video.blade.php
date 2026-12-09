@if ($b['embed'])
<section class="sec" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Video" @endif>
  <div class="w">
    <div class="video narrow">
      @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
      <div class="frame">
        <iframe src="{{ $b['embed'] }}" title="{{ filled($b['heading'] ?? null) ? \App\Support\Html::plain($b['heading']) : 'Video' }}" loading="lazy"
                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin"
                sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"></iframe>
      </div>
      @if (filled($b['caption'] ?? null))<p>{{ $b['caption'] }}</p>@endif
    </div>
  </div>
</section>
@endif
