@php($h = ($b['_h1'] ?? false) ? 'h1' : 'h2')
<section class="hero" aria-labelledby="{{ $uid }}-h">
  <div class="panel">
    <div class="inner">
      @if (filled($b['eyebrow'] ?? null))<p class="eyebrow">{{ $b['eyebrow'] }}</p>@endif
      <{{ $h }} id="{{ $uid }}-h">{{ \App\Support\Html::heading($b['heading'] ?? '') }}</{{ $h }}>
      <span class="rule" aria-hidden="true"></span>
      @if (filled($b['lead'] ?? null))<p class="lead">{{ $b['lead'] }}</p>@endif
      @if (! empty($b['buttons']))
        <div class="btn-row">
          @foreach ($b['buttons'] as $btn)
            @include('partials.button', ['btn' => $btn])
          @endforeach
        </div>
      @endif
    </div>
  </div>
  <div class="img">
    @if ($b['image_url'])
      <img src="{{ $b['image_url'] }}" alt="{{ $b['image_alt'] ?? '' }}" fetchpriority="high">
    @endif
    @if (filled($b['caption'] ?? null))<p class="lbl"><span>{{ $b['caption'] }}</span></p>@endif
  </div>
</section>
