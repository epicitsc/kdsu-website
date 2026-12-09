<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\User;
use App\Support\SiteData;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);
    }

    public function test_home_page_renders_all_original_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Read closely. Reason clearly.', false)
            ->assertSee('<em>Translate faithfully.</em>', false)
            ->assertSee('Not open yet')
            ->assertSee('Five fields, one tradition of learning')
            ->assertSee('Shechen Rabjam Rinpoche')
            ->assertSee('Groundbreaking ceremony held at Pelrithang')
            ->assertSee('Hear first when applications open')
            ->assertSee('id="register"', false);
    }

    public function test_public_pages_have_no_inline_styles_or_scripts(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString(' style="', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html);
    }

    public function test_published_page_renders_by_slug(): void
    {
        $this->get('/about')->assertOk()->assertSee('<h1>About</h1>', false);
    }

    public function test_draft_page_is_hidden_from_guests_but_previewable_by_staff(): void
    {
        Page::query()->create(['title' => 'Secret plan', 'slug' => 'secret-plan', 'status' => 'draft', 'blocks' => []]);

        $this->get('/secret-plan')->assertNotFound();

        $editor = User::factory()->create();
        $editor->forceFill(['role' => User::ROLE_EDITOR])->save();
        $this->actingAs($editor)->get('/secret-plan')->assertOk()->assertSee('Draft preview');
    }

    public function test_trashed_page_is_not_reachable(): void
    {
        Page::query()->where('slug', 'about')->first()->delete();

        $this->get('/about')->assertNotFound();
    }

    public function test_menu_links_to_unpublished_pages_disappear(): void
    {
        $this->get('/')->assertSee('>Admissions</a>', false);

        Page::query()->where('slug', 'admissions')->update(['status' => 'draft']);
        SiteData::flush();

        $this->get('/')->assertDontSee('>Admissions</a>', false);
    }

    public function test_hidden_menu_items_are_not_rendered_and_new_items_appear(): void
    {
        $main = Menu::query()->where('placement', 'main')->first();
        MenuItem::query()->where('menu_id', $main->id)->where('label', 'Support')->update(['is_visible' => false]);
        MenuItem::query()->create(['menu_id' => $main->id, 'label' => 'Library', 'link' => ['type' => 'url', 'url' => 'https://example.org'], 'sort' => 9]);
        SiteData::flush();

        $html = $this->get('/')->getContent();
        $nav = substr($html, strpos($html, '<nav aria-label="Main">'), 2000);
        $nav = substr($nav, 0, strpos($nav, '</nav>'));
        $this->assertStringContainsString('>Library</a>', $nav);
        $this->assertStringNotContainsString('>Support</a>', $nav);
    }

    public function test_news_pages_render_and_drafts_are_hidden(): void
    {
        $this->get('/news')->assertOk()->assertSee('Royal Kasho granted');
        $this->get('/news/groundbreaking-ceremony-held-at-pelrithang')->assertOk()->assertSee('8 November 2025');

        NewsPost::query()->create(['title' => 'Draft news', 'slug' => 'draft-news', 'published_on' => now(), 'status' => 'draft']);
        $this->get('/news/draft-news')->assertNotFound();
    }

    public function test_latest_news_block_shows_newest_first_and_respects_count(): void
    {
        NewsPost::query()->create(['title' => 'Brand new update', 'slug' => 'brand-new', 'published_on' => now(), 'status' => 'published']);
        SiteData::flush();

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('Brand new update', $html);
        // count = 2 → the oldest of the three posts is not shown on the home page
        $this->assertStringNotContainsString('Royal Kasho granted to the first eight', $html);
    }

    public function test_areas_block_supports_any_number_of_boxes_and_links(): void
    {
        $home = Page::query()->where('is_home', true)->first();
        $blocks = $home->blocks;
        foreach ($blocks as &$block) {
            if ($block['type'] === 'areas') {
                $block['data']['items'][] = ['title' => 'Meditation studies', 'tag' => 'Planned', 'size' => 'auto',
                    'link' => ['type' => 'page', 'page_id' => Page::query()->where('slug', 'study')->value('id')]];
            }
        }
        $home->update(['blocks' => $blocks]);

        $this->get('/')
            ->assertSee('vi.</span>', false)
            ->assertSee('Meditation studies</a>', false)
            ->assertSee('class="linked"', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    public function test_custom_404_page_has_no_debug_output(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found')->assertDontSee('Stack trace');
    }

    public function test_reserved_paths_are_not_captured_by_pages(): void
    {
        $this->get('/admin')->assertRedirect();
    }
}
