<section class="sec" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @endif>
  <div class="w">
    <div @class(['narrow' => ($b['width'] ?? 'narrow') === 'narrow'])>
      @if (filled($b['eyebrow'] ?? null) || filled($b['heading'] ?? null))
        <div class="sec-head"><div class="t">
          @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
          @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
        </div></div>
      @endif
      <div class="prose">{{ \App\Support\Html::rich($b['content_html'] ?? '') }}</div>
    </div>
  </div>
</section>
