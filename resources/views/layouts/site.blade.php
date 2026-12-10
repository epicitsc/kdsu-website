@php
    use App\Support\SiteData;
    $siteName = SiteData::setting('site_name', 'Kesang Do-ngak ShedrupLing');
    $pageTitle = isset($title) && $title ? $title.' | '.$siteName : $siteName.' | '.SiteData::setting('site_tagline', 'Shechen International Buddhist University');
    $description = ($metaDescription ?? null) ?: SiteData::setting('default_meta_description');
    $hideFromSearch = SiteData::setting('hide_from_search', true) || ($noindex ?? false);
    $turnstile = SiteData::setting('turnstile_enabled') && SiteData::setting('turnstile_site_key');
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $pageTitle }}</title>
  @if ($description)
  <meta name="description" content="{{ $description }}">
  @endif
  @if ($hideFromSearch)
  <meta name="robots" content="noindex, nofollow">
  @endif
  <meta name="theme-color" content="#1C2E4A">
  <meta property="og:title" content="{{ $pageTitle }}">
  @if ($description)<meta property="og:description" content="{{ $description }}">@endif
  <link rel="icon" href="{{ asset('images/emblem.png') }}">
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ filemtime(public_path('css/fonts.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}?v={{ filemtime(public_path('css/styles.css')) }}">
  @if ($typographyCss = \App\Support\Typography::stylesheetUrl())
  <link rel="stylesheet" href="{{ $typographyCss }}">
  @endif
  <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
  @if ($turnstile)
  <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endif
</head>
<body>
<div class="lc pal-navy">
  <a class="skip" href="#main">Skip to main content</a>

  @if ($isPreview ?? false)
    <p class="preview-bar" role="status">Draft preview – only signed-in admins can see this page. Publish it in the admin to make it public.</p>
  @endif

  @include('partials.header')

  <main id="main">
    @yield('content')
  </main>

  @include('partials.footer')
</div>
</body>
</html>
