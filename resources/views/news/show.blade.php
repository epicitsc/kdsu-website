@extends('layouts.site')

@section('content')
  <header class="page-head">
    <div class="w">
      <a class="back" href="{{ route('news.index') }}">← All news</a>
      <h1>{{ $post->title }}</h1>
      <p class="meta"><time datetime="{{ $post->machineDate() }}">{{ $post->displayDate() }}</time></p>
    </div>
  </header>

  <article class="article">
    <div class="w">
      @if ($post->coverUrl())
        <div class="img cover"><img src="{{ $post->coverUrl() }}" alt="{{ $post->cover_alt ?? '' }}"></div>
      @endif
      <div class="narrow">
        @if ($post->excerpt)<p class="excerpt">{{ $post->excerpt }}</p>@endif
        @if ($post->body)<div class="prose">{{ \App\Support\Html::rich($post->body) }}</div>@endif
      </div>

      @php($gallery = collect($post->gallery ?? [])->map(fn ($g) => [...$g, 'url' => media_url($g['image'] ?? null)])->filter(fn ($g) => $g['url']))
      @if ($gallery->isNotEmpty())
        <ul class="gallery cols-3" aria-label="Photos">
          @foreach ($gallery as $img)
            <li><figure>
              <div class="img"><img loading="lazy" src="{{ $img['url'] }}" alt="{{ $img['alt'] ?? '' }}"></div>
              @if (filled($img['caption'] ?? null))<figcaption>{{ $img['caption'] }}</figcaption>@endif
            </figure></li>
          @endforeach
        </ul>
      @endif
    </div>
  </article>

  @if ($more->isNotEmpty())
    <section class="sec-news" aria-labelledby="more-h">
      <div class="w">
        <div class="sec-head"><h2 id="more-h" class="h-sec">More news</h2><a class="arrow" href="{{ route('news.index') }}">All news</a></div>
        <div class="news cols-2">
          @foreach ($more as $item)
            <article>
              @if ($item->coverUrl())<div class="img"><img loading="lazy" src="{{ $item->coverUrl() }}" alt="{{ $item->cover_alt ?? '' }}"></div>@else<div class="noimg" aria-hidden="true"></div>@endif
              <time datetime="{{ $item->machineDate() }}">{{ $item->displayDate() }}</time>
              <h3><a href="{{ $item->url() }}">{{ $item->title }}</a></h3>
            </article>
          @endforeach
        </div>
      </div>
    </section>
  @endif
@endsection
