@php($size = in_array($b['size'] ?? 'm', ['s', 'm', 'l'], true) ? $b['size'] : 'm')
<div class="divider {{ $size }}" aria-hidden="true">
  <div class="w">
    @if (($b['style'] ?? 'line') === 'line')<hr>@elseif (($b['style'] ?? '') === 'brass')<span class="rule"></span>@endif
  </div>
</div>
