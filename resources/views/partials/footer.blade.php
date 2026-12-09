@php
    use App\Support\SiteData;
    $siteName = SiteData::setting('site_name', 'Kesang Do-ngak ShedrupLing');
    $tagline = SiteData::setting('site_tagline', 'Shechen International Buddhist University');
    $columns = SiteData::menus('footer');
    $legal = SiteData::menus('legal')[0]['items'] ?? [];
    $copyright = str_replace('{year}', date('Y'), (string) SiteData::setting('copyright', '© {year} '.$siteName));
    $address = SiteData::setting('footer_address');
@endphp
<footer class="foot">
  <div class="w">
    <div class="cols n-{{ min(count($columns), 5) }}">
      <div class="brand">
        <a class="lock" href="{{ url('/') }}" aria-label="{{ $siteName }}, home">
          <img loading="lazy" src="{{ SiteData::logoUrl() }}" alt="" width="60" height="60">
          <span><span class="n">{{ $siteName }}</span>@if ($tagline)<span class="d">{{ $tagline }}</span>@endif</span>
        </a>
        @if ($address)
          <p class="addr">{{ $address }}</p>
        @endif
      </div>
      @foreach ($columns as $column)
        <nav aria-label="{{ $column['heading'] ?: $column['name'] }}">
          @if ($column['heading'])<h2>{{ $column['heading'] }}</h2>@endif
          <ul>
            @foreach ($column['items'] as $item)
              <li>@include('partials.menu-link', ['item' => $item])</li>
            @endforeach
          </ul>
        </nav>
      @endforeach
    </div>
    <div class="legal">
      <p>{{ $copyright }}</p>
      @if (count($legal))
        <p class="links">
          @foreach ($legal as $item)
            @include('partials.menu-link', ['item' => $item])
          @endforeach
        </p>
      @endif
    </div>
  </div>
</footer>
