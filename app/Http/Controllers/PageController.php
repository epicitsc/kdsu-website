<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $page = Page::query()->where('is_home', true)->first();
        abort_unless($page && $this->canView($page), 404);

        return $this->render($page);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $page = Page::query()->where('slug', $slug)->first();
        abort_unless($page && $this->canView($page), 404);

        if ($page->is_home) {
            return redirect('/', 301);
        }

        return $this->render($page);
    }

    private function canView(Page $page): bool
    {
        // Drafts are visible only to signed-in admins/editors (preview).
        return $page->isPublished() || (bool) auth()->user()?->canAccessPanel(filament()->getPanel('admin'));
    }

    private function render(Page $page): View
    {
        return view('page', [
            'page' => $page,
            'title' => $page->is_home ? null : $page->title,
            'metaDescription' => $page->meta_description,
            'noindex' => $page->noindex,
            'isPreview' => ! $page->isPublished(),
        ]);
    }
}
