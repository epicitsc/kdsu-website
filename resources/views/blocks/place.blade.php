<section class="place" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Place" @endif>
  <div class="img">
    @if ($b['image_url'])<img loading="lazy" src="{{ $b['image_url'] }}" alt="{{ $b['image_alt'] ?? '' }}">@endif
    @if (filled($b['caption'] ?? null))<p class="lbl"><span>{{ $b['caption'] }}</span></p>@endif
  </div>
  <div class="card">
    @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
    @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
    @if (filled($b['text'] ?? null))<p>{{ $b['text'] }}</p>@endif
    @if (! empty($b['rows']))
      <ul>
        @foreach ($b['rows'] as $row)
          <li><span>{{ $row['label'] ?? '' }}</span><span>{{ $row['value'] ?? '' }}</span></li>
        @endforeach
      </ul>
    @endif
  </div>
</section>
