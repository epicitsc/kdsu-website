<section class="sec" aria-label="Quote">
  <div class="w">
    <figure class="quote">
      <blockquote>{{ $b['quote'] ?? '' }}</blockquote>
      @if (filled($b['attribution'] ?? null) || filled($b['role'] ?? null))
        <figcaption>@if (filled($b['attribution'] ?? null))<strong>{{ $b['attribution'] }}</strong>@endif @if (filled($b['role'] ?? null))<br>{{ $b['role'] }}@endif</figcaption>
      @endif
    </figure>
  </div>
</section>
