<section class="sec" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @endif>
  <div class="w">
    <div @class(['itext', 'img-right' => ($b['image_position'] ?? 'left') === 'right'])>
      <div class="itext-img">
        @if ($b['image_url'])<img loading="lazy" src="{{ $b['image_url'] }}" alt="{{ $b['image_alt'] ?? '' }}">@endif
      </div>
      <div class="itext-body">
        @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
        @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
        @if (filled($b['text_html'] ?? null))<div class="prose">{{ \App\Support\Html::rich($b['text_html']) }}</div>@endif
        @if (! empty($b['buttons']))
          <div class="btn-row">@foreach ($b['buttons'] as $btn) @include('partials.button', ['btn' => $btn]) @endforeach</div>
        @endif
      </div>
    </div>
  </div>
</section>
