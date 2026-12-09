<section class="w" aria-label="{{ filled($b['aria_label'] ?? null) ? $b['aria_label'] : 'Key facts' }}">
  <div class="facts">
    @foreach ($b['items'] ?? [] as $item)
      @php($href = \App\Support\LinkResolver::href($item['note_link'] ?? null))
      <div>
        <p class="k">{{ $item['label'] ?? '' }}</p>
        <p class="v">{{ $item['value'] ?? '' }}</p>
        @if (filled($item['note'] ?? null) || filled($item['note_link_label'] ?? null))
          <p class="s">@if (filled($item['note_link_label'] ?? null))@if ($href)<a href="{{ $href }}">{{ $item['note_link_label'] }}</a>@else{{ $item['note_link_label'] }}@endif {{-- --}}@endif{{ $item['note'] ?? '' }}</p>
        @endif
      </div>
    @endforeach
  </div>
</section>
