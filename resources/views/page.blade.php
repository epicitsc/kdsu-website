@extends('layouts.site')

@section('content')
  @unless (\App\Blocks\BlockRegistry::hasHero($page->blocks ?? []))
    {{-- Pages without a hero banner get a simple title header (keeps one h1 per page). --}}
    <header class="page-head">
      <div class="w"><h1>{{ \App\Support\Html::heading($page->title) }}</h1></div>
    </header>
  @endunless

  @include('blocks._list', ['blocks' => $page->blocks ?? []])

  @if (empty($page->blocks))
    <div class="w"><p class="empty">This page has no content yet.</p></div>
  @endif
@endsection
