<section class="sec" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Questions and answers" @endif>
  <div class="w">
    @if (filled($b['eyebrow'] ?? null) || filled($b['heading'] ?? null))
      <div class="sec-head"><div class="t">
        @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
        @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
      </div></div>
    @endif
    <div class="faq">
      @foreach ($b['items'] ?? [] as $item)
        <details>
          <summary>{{ $item['question'] ?? '' }}</summary>
          <div class="prose">{{ \App\Support\Html::rich($item['answer_html'] ?? '') }}</div>
        </details>
      @endforeach
    </div>
  </div>
</section>
