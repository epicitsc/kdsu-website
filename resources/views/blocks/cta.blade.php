@php
    $errs = $errors->getBag('register');
    $source = request()->path() === '/' ? '/' : '/'.request()->path();
@endphp
<section class="cta" aria-labelledby="{{ $uid }}-h">
  <div class="w">
    <div class="copy">
      <span class="rule" aria-hidden="true"></span>
      <h2 id="{{ $uid }}-h">{{ \App\Support\Html::heading($b['heading'] ?? '') }}</h2>
      @if (filled($b['text'] ?? null))<p>{{ $b['text'] }}</p>@endif
    </div>

    @if (session('register_status') === 'success')
      <div class="ok" role="status" tabindex="-1">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        <p>{{ $b['success_message'] ?? 'Thank you.' }}</p>
      </div>
    @else
      <form method="POST" action="{{ route('register-interest') }}" data-register>
        @csrf
        <input type="hidden" name="source" value="{{ $source }}">
        <input type="hidden" name="_t" value="{{ $b['form_token'] }}">
        <input type="hidden" name="_js" value="">
        <div class="hp" aria-hidden="true">
          <label for="{{ $uid }}-website">Leave this field empty</label>
          <input id="{{ $uid }}-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        @if ($errs->any())
          <p class="err" role="alert" id="{{ $uid }}-err">{{ $errs->first() }}</p>
        @endif

        <div class="f">
          <label for="{{ $uid }}-email">{{ $b['email_label'] ?? 'Email address' }}</label>
          <input id="{{ $uid }}-email" name="email" type="email" autocomplete="email" required maxlength="254"
                 value="{{ old('email') }}" @if ($errs->has('email')) aria-invalid="true" aria-describedby="{{ $uid }}-err" @endif>
        </div>
        <div class="f f-country">
          <label for="{{ $uid }}-country">{{ $b['country_label'] ?? 'Country' }}</label>
          <select id="{{ $uid }}-country" name="country" required autocomplete="country-name"
                  @if ($errs->has('country')) aria-invalid="true" aria-describedby="{{ $uid }}-err" @endif>
            <option value="">Choose…</option>
            @foreach ($b['countries'] as $country)
              <option value="{{ $country }}" @selected(old('country') === $country)>{{ $country }}</option>
            @endforeach
          </select>
        </div>
        @if ($b['turnstile_site_key'])
          <div class="cf-turnstile" data-sitekey="{{ $b['turnstile_site_key'] }}" data-theme="light"></div>
        @endif
        <button type="submit" class="btn btn-white">{{ $b['button_label'] ?? 'Register interest' }}</button>
        @if (filled($b['consent'] ?? null))
          <p class="consent">{{ $b['consent'] }} @if ($b['privacy_href'])<a href="{{ $b['privacy_href'] }}">Privacy notice</a>@endif</p>
        @endif
      </form>
    @endif
  </div>
</section>
