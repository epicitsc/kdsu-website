<section class="sec-news" aria-labelledby="{{ $uid }}-h">
  <div class="w">
    <div class="sec-head">
      <h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading(filled($b['heading'] ?? null) ? $b['heading'] : 'News') }}</h2>
      @if (filled($b['all_label'] ?? null))<a class="arrow" href="{{ route('news.index') }}">{{ $b['all_label'] }}</a>@endif
    </div>
    @if ($b['items']->isNotEmpty())
      <div class="news cols-{{ $b['cols'] }}">
        @foreach ($b['items'] as $post)
          <article>
            @if ($post->coverUrl())
              <div class="img"><img loading="lazy" src="{{ $post->coverUrl() }}" alt="{{ $post->cover_alt ?? '' }}"></div>
            @else
              <div class="noimg" aria-hidden="true"></div>
            @endif
            <time datetime="{{ $post->machineDate() }}">{{ $post->displayDate() }}</time>
            <h3><a href="{{ $post->url() }}">{{ $post->title }}</a></h3>
          </article>
        @endforeach
      </div>
    @else
      <p class="empty">News will appear here soon.</p>
    @endif
  </div>
</section>
