<?php

namespace Tests\Feature;

use App\Filament\Pages\TextAndFonts;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\Typography;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TypographyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_ADMIN, 'app_authentication_secret' => (new Google2FA)->generateSecretKey()])->save();

        return $user;
    }

    public function test_original_design_needs_no_extra_stylesheet(): void
    {
        $this->assertTrue(Typography::isDefault());
        $this->assertSame('', Typography::css());
        $this->get('/')->assertOk()->assertDontSee('typography-', false);
    }

    public function test_choices_generate_a_stylesheet_linked_from_every_page(): void
    {
        Setting::putMany(['type_heading_font' => 'eb-garamond', 'type_body_font' => 'inter', 'type_body_size' => 20, 'type_heading_scale' => 110, 'type_heading_weight' => '500', 'type_line_height' => '1.75']);
        Typography::publish();

        $css = Typography::css();
        $this->assertStringContainsString('--font-heading: "EB Garamond", Georgia, serif;', $css);
        $this->assertStringContainsString('--font-body: "Inter", system-ui, sans-serif;', $css);
        $this->assertStringContainsString('--ts: 1.1111;', $css);
        $this->assertStringContainsString('--hs: 1.1;', $css);
        $this->assertStringContainsString('--fw-heading: 500;', $css);
        $this->assertStringContainsString('--lh: 1.75;', $css);

        $url = Typography::stylesheetUrl();
        $this->assertNotNull($url);
        $this->get('/')->assertSee($url, false);
        $this->get('/about')->assertSee($url, false);
        $this->assertCount(1, Storage::disk('public')->files('theme'));
    }

    public function test_tampered_values_can_never_reach_the_css(): void
    {
        Setting::putMany([
            'type_heading_font' => '"x";}body{display:none}/*',
            'type_body_font' => 'url(javascript:alert(1))',
            'type_body_size' => '18px;}*{color:red',
            'type_heading_scale' => 999,
            'type_heading_weight' => 'bold;}',
            'type_line_height' => '1;}',
        ]);

        $this->assertSame(Typography::DEFAULTS, Typography::current());
        $this->assertSame('', Typography::css());
    }

    public function test_site_name_font_is_independent_of_headings(): void
    {
        Setting::putMany(['type_brand_font' => 'playfair', 'type_brand_scale' => 120, 'type_brand_weight' => '600']);

        $css = Typography::css();
        $this->assertStringContainsString('--font-brand: "Playfair Display", Georgia, serif;', $css);
        $this->assertStringContainsString('--brs: 1.2;', $css);
        $this->assertStringContainsString('--fw-brand: 600;', $css);
        // Headings and text keep the original design.
        $this->assertStringContainsString('--font-heading: "Newsreader", Georgia, serif;', $css);
        $this->assertStringContainsString('--font-body: "Instrument Sans", system-ui, sans-serif;', $css);
        $this->assertStringContainsString('--hs: 1;', $css);

        Setting::putMany(['type_brand_font' => '"x";}*{x', 'type_brand_scale' => 500, 'type_brand_weight' => '900;}']);
        $this->assertSame('', Typography::css());
    }

    public function test_old_stylesheets_are_removed_when_settings_change(): void
    {
        Setting::put('type_body_size', 20);
        Typography::publish();
        Setting::put('type_body_size', 16);
        Typography::publish();

        $this->assertCount(1, Storage::disk('public')->files('theme'));

        Setting::putMany(Typography::DEFAULTS);
        Typography::publish();
        $this->assertCount(0, Storage::disk('public')->files('theme'));
    }

    public function test_admin_can_change_fonts_from_the_dashboard(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/text-and-fonts')->assertOk()->assertSee('Read closely. Reason clearly.');

        Livewire::test(TextAndFonts::class)
            ->fillForm(['type_heading_font' => 'lora', 'type_body_size' => 19])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('lora', Setting::get('type_heading_font'));
        $this->assertNotNull(Typography::stylesheetUrl());
        $this->get('/')->assertSee(Typography::stylesheetUrl(), false);
    }

    public function test_form_rejects_values_outside_the_lists(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(TextAndFonts::class)
            ->fillForm(['type_heading_font' => 'comic-sans', 'type_body_size' => 99])
            ->call('save')
            ->assertHasFormErrors(['type_heading_font', 'type_body_size']);
    }

    public function test_editors_cannot_open_text_and_fonts(): void
    {
        $editor = User::factory()->create();
        $editor->forceFill(['role' => User::ROLE_EDITOR])->save();

        $this->actingAs($editor)->get('/admin/text-and-fonts')->assertForbidden();
    }

    public function test_block_text_size_option_adds_a_whitelisted_class(): void
    {
        $page = Page::query()->where('slug', 'about')->first();
        $blocks = $page->blocks;
        $blocks[0]['data']['text_size'] = 'l';
        $page->update(['blocks' => $blocks]);
        $this->get('/about')->assertSee('ts-l', false);

        $blocks[0]['data']['text_size'] = 'xl" onclick="alert(1)';
        $page->update(['blocks' => $blocks]);
        $this->get('/about')->assertDontSee('onclick', false)->assertDontSee('ts-xl"', false);
    }
}
