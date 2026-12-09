@php
    use App\Support\LinkResolver;
    use App\Support\SiteData;
    $siteName = SiteData::setting('site_name', 'Kesang Do-ngak ShedrupLing');
    $tagline = SiteData::setting('site_tagline', 'Shechen International Buddhist University');
    $topItems = SiteData::menus('top')[0]['items'] ?? [];
    $mainItems = SiteData::menus('main')[0]['items'] ?? [];
    $showTop = SiteData::setting('show_top_bar', true);
    $showLang = SiteData::setting('show_language_switch', true);
    $langLabel = SiteData::setting('language_alt_label', 'རྫོང་ཁ');
    $langHref = LinkResolver::href(SiteData::setting('language_alt_link'));
    $buttons = array_values(array_filter($mainItems, fn ($i) => $i['style'] === 'button' && $i['href']));
@endphp
<header class="hdr">
  <div class="w">
    @if ($showTop && (count($topItems) || $showLang))
    <div class="top">
      @foreach ($topItems as $item)
        @if ($showLang && $loop->last && $loop->count > 1)
          @include('partials.lang')
        @endif
        @if (count($item['children']))
          <details class="dd-wrap">
            <summary>{{ $item['label'] }} @include('partials.icons.chevron')</summary>
            <div class="dd">
              @foreach ($item['children'] as $child)
                @include('partials.menu-link', ['item' => $child])
              @endforeach
            </div>
          </details>
        @else
          @include('partials.menu-link', ['item' => $item])
        @endif
      @endforeach
      @if ($showLang && count($topItems) <= 1)
        @include('partials.lang')
      @endif
    </div>
    @endif

    <div class="main">
      <a class="lock" href="{{ url('/') }}" aria-label="{{ $siteName }}, home">
        <img src="{{ SiteData::logoUrl() }}" alt="" width="60" height="60">
        <span><span class="n">{{ $siteName }}</span>@if ($tagline)<span class="d">{{ $tagline }}</span>@endif</span>
      </a>

      <div class="actions">
        @if (count($mainItems))
        <nav aria-label="Main">
          <ul class="nav">
            @foreach ($mainItems as $item)
              <li @class(['is-button' => $item['style'] === 'button'])>
                @if (count($item['children']))
                  <details class="dd-wrap nav-dd">
                    <summary>{{ $item['label'] }} @include('partials.icons.chevron')</summary>
                    <div class="dd">
                      @foreach ($item['children'] as $child)
                        @include('partials.menu-link', ['item' => $child])
                      @endforeach
                    </div>
                  </details>
                @else
                  @include('partials.menu-link', ['item' => $item, 'class' => $item['style'] === 'button' ? 'btn btn-deep' : null])
                @endif
              </li>
            @endforeach
          </ul>
        </nav>
        @endif

        {{-- Mobile / tablet menu: works without JavaScript (<details>). --}}
        <details class="mnav">
          <summary aria-label="Open menu">
            <svg class="i-open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg class="i-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            <span>Menu</span>
          </summary>
          <nav class="mnav-panel" aria-label="Menu">
            <ul>
              @foreach ($mainItems as $item)
                @continue($item['style'] === 'button')
                <li>
                  @include('partials.menu-link', ['item' => $item, 'class' => $item['href'] ? null : 'lbl'])
                  @if (count($item['children']))
                    <ul class="sub">
                      @foreach ($item['children'] as $child)
                        <li>@include('partials.menu-link', ['item' => $child])</li>
                      @endforeach
                    </ul>
                  @endif
                </li>
              @endforeach
            </ul>

            @foreach ($topItems as $item)
              @if (count($item['children']))
                <p class="group-h">{{ $item['label'] }}</p>
                <ul class="small">
                  @foreach ($item['children'] as $child)
                    <li>@include('partials.menu-link', ['item' => $child])</li>
                  @endforeach
                </ul>
              @endif
            @endforeach

            @php($plainTop = array_filter($topItems, fn ($i) => ! count($i['children']) && $i['href']))
            @if (count($plainTop))
              <ul class="small">
                @foreach ($plainTop as $item)
                  <li>@include('partials.menu-link', ['item' => $item])</li>
                @endforeach
              </ul>
            @endif

            @if ($showLang)
              @include('partials.lang')
            @endif

            @foreach ($buttons as $item)
              @include('partials.menu-link', ['item' => $item, 'class' => 'btn btn-deep'])
            @endforeach
          </nav>
        </details>
      </div>
    </div>
  </div>
</header>
