@php
    $href = \App\Support\LinkResolver::href($btn['link'] ?? null);
    $newTab = \App\Support\LinkResolver::opensNewTab($btn['link'] ?? null);
    $style = in_array($btn['style'] ?? '', ['deep', 'white', 'ghost', 'arrow'], true) ? $btn['style'] : 'deep';
@endphp
@if ($href && filled($btn['label'] ?? null))
  @if ($style === 'arrow')
    <a class="arrow" href="{{ $href }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif>{{ $btn['label'] }} @include('partials.icons.arrow', ['s' => 18])</a>
  @else
    <a class="btn btn-{{ $style }}" href="{{ $href }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif>{{ $btn['label'] }}</a>
  @endif
@endif
