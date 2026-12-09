<section class="sec" @if (filled($b['heading'] ?? null)) aria-labelledby="{{ $uid }}-h" @else aria-label="Contact details" @endif>
  <div class="w">
    <div class="contact">
      <div class="sec-head"><div class="t">
        @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
        @if (filled($b['heading'] ?? null))<h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading']) }}</h2>@endif
        @if (filled($b['intro'] ?? null))<p>{{ $b['intro'] }}</p>@endif
      </div></div>
      <dl>
        @foreach ($b['items'] ?? [] as $item)
          <div>
            <dt>{{ $item['label'] ?? '' }}</dt>
            <dd>@if ($item['href'])<a href="{{ $item['href'] }}" @if ($item['new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['value'] ?? '' }}</a>@else{{ $item['value'] ?? '' }}@endif</dd>
          </div>
        @endforeach
      </dl>
    </div>
  </div>
</section>
