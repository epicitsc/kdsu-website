{{-- Standalone error layout: no database access (works even if the DB is down), no stack traces. --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('title') | Kesang Do-ngak ShedrupLing</title>
  <link rel="icon" href="{{ asset('images/emblem.png') }}">
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
</head>
<body>
<div class="lc pal-navy">
  <header class="hdr"><div class="w"><div class="main">
    <a class="lock" href="{{ url('/') }}" aria-label="Kesang Do-ngak ShedrupLing, home">
      <img src="{{ asset('images/emblem.png') }}" alt="" width="60" height="60">
      <span><span class="n">Kesang Do-ngak ShedrupLing</span><span class="d">Shechen International Buddhist University</span></span>
    </a>
  </div></div></header>
  <main id="main">
    <div class="w err-page">
      <p class="eyebrow">@yield('code')</p>
      <h1>@yield('title')</h1>
      <p>@yield('message')</p>
      <p><a class="btn btn-deep" href="{{ url('/') }}">Go to the home page</a></p>
    </div>
  </main>
</div>
</body>
</html>
