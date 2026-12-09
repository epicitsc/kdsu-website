{{-- Renders a list of blocks. Display options are whitelisted in BlockRegistry::renderables(). --}}
@foreach (\App\Blocks\BlockRegistry::renderables($blocks ?? [], $prefix ?? 'b') as $r)
  <div class="{{ $r['classes'] }}" @if ($r['anchor']) id="{{ $r['anchor'] }}" @endif>
    @include($r['view'], ['b' => $r['data'], 'uid' => $r['uid']])
  </div>
@endforeach
