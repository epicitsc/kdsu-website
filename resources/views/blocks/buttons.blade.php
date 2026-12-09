<div class="sec">
  <div class="w">
    <div @class(['btn-row', 'center' => ($b['align'] ?? 'left') === 'center'])>
      @foreach ($b['buttons'] ?? [] as $btn)
        @include('partials.button', ['btn' => $btn])
      @endforeach
    </div>
  </div>
</div>
