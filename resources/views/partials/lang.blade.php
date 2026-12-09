<span class="lang">
  <a href="{{ url('/') }}" aria-current="true" class="cur" lang="en">EN</a>
  <span aria-hidden="true" class="sep">|</span>
  @if ($langHref)
    <a href="{{ $langHref }}" lang="dz" class="dz">{{ $langLabel }}</a>
  @else
    <span lang="dz" class="dz" title="Coming soon">{{ $langLabel }}</span>
  @endif
</span>
