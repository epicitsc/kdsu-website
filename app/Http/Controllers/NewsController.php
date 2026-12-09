<?php

namespace App\Http\Controllers;

use App\Models\NewsPost;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(): View
    {
        return view('news.index', [
            'posts' => NewsPost::query()->published()->orderByDesc('published_on')->orderByDesc('id')->paginate(12),
            'title' => 'Progress and news',
        ]);
    }

    public function show(string $slug): View
    {
        $post = NewsPost::query()->where('slug', $slug)->first();
        $canPreview = (bool) auth()->user()?->canAccessPanel(filament()->getPanel('admin'));
        abort_unless($post && ($post->isPublished() || $canPreview), 404);

        return view('news.show', [
            'post' => $post,
            'title' => $post->title,
            'metaDescription' => $post->excerpt ? Str::limit($post->excerpt, 160) : null,
            'isPreview' => ! $post->isPublished(),
            'more' => NewsPost::query()->published()->whereKeyNot($post->id)->orderByDesc('published_on')->limit(2)->get(),
        ]);
    }
}
