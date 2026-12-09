@extends('layouts.site')

@section('content')
  <header class="page-head">
    <div class="w">
      <p class="eyebrow">News</p>
      <h1>Progress and news</h1>
    </div>
  </header>

  <section class="sec" aria-label="All news">
    <div class="w">
      @if ($posts->count())
        <div class="news cols-{{ $posts->count() % 3 === 0 ? 3 : 2 }}">
          @foreach ($posts as $post)
            <article>
              @if ($post->coverUrl())
                <div class="img"><img loading="lazy" src="{{ $post->coverUrl() }}" alt="{{ $post->cover_alt ?? '' }}"></div>
              @else
                <div class="noimg" aria-hidden="true"></div>
              @endif
              <time datetime="{{ $post->machineDate() }}">{{ $post->displayDate() }}</time>
              <h3><a href="{{ $post->url() }}">{{ $post->title }}</a></h3>
              @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
            </article>
          @endforeach
        </div>

        @if ($posts->hasPages())
          <nav class="pager" aria-label="More news">
            @if ($posts->previousPageUrl())<a class="arrow" href="{{ $posts->previousPageUrl() }}">← Newer</a>@else<span></span>@endif
            @if ($posts->nextPageUrl())<a class="arrow" href="{{ $posts->nextPageUrl() }}">Older →</a>@endif
          </nav>
        @endif
      @else
        <p class="empty">News will appear here soon.</p>
      @endif
    </div>
  </section>
@endsection
