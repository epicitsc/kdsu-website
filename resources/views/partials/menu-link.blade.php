{{-- A resolved menu item: ['label','href','new_tab','style','children'] --}}
@if ($item['href'])
<a href="{{ $item['href'] }}" @if ($item['new_tab']) target="_blank" rel="noopener noreferrer" @endif @isset($class) class="{{ $class }}" @endisset>{{ $item['label'] }}</a>
@else
<span @isset($class) class="{{ $class }}" @endisset>{{ $item['label'] }}</span>
@endif
