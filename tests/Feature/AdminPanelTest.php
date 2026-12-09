<?php

namespace Tests\Feature;

use App\Filament\Pages\EmailSettings;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\News\Pages\CreateNewsPost;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Registrations\Pages\ListInterestRegistrations;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\InterestRegistration;
use App\Models\Menu;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => User::ROLE_ADMIN, 'app_authentication_secret' => (new Google2FA)->generateSecretKey()])->save();
        $this->actingAs($this->admin);
    }

    public function test_all_edit_screens_render(): void
    {
        $home = Page::query()->where('is_home', true)->first();
        $menu = Menu::query()->where('placement', 'main')->first();
        $post = NewsPost::query()->first();

        foreach ([
            "/admin/pages/{$home->id}/edit", '/admin/pages/create', "/admin/menus/{$menu->id}/edit", '/admin/menus/create',
            "/admin/news/{$post->id}/edit", '/admin/news/create', '/admin/global-sections', '/admin/global-sections/1/edit',
            '/admin/users/create', '/admin/registrations', '/admin/blocklist', '/admin/backups', '/admin/profile',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_home_page_can_be_edited_and_saved_through_the_form(): void
    {
        $home = Page::query()->where('is_home', true)->first();

        Livewire::test(EditPage::class, ['record' => $home->getKey()])
            ->assertSchemaStateSet(['title' => 'Home'])
            ->fillForm(['title' => 'Welcome'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Welcome', $home->fresh()->title);
        $this->assertCount(8, $home->fresh()->blocks);
    }

    public function test_a_new_page_can_be_created_with_blocks(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Our vision',
                'slug' => 'our-vision',
                'status' => 'published',
                'blocks' => [
                    ['type' => 'rich_text', 'data' => ['content_html' => '<p>Vision text <script>x()</script></p>', 'width' => 'narrow', 'visible' => true]],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'our-vision')->firstOrFail();
        $this->assertStringNotContainsString('<script', json_encode($page->blocks));
        $this->get('/our-vision')->assertOk()->assertSee('Vision text');
    }

    public function test_reserved_or_invalid_slugs_are_rejected(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Admin', 'slug' => 'admin', 'status' => 'draft'])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Bad', 'slug' => '../etc/passwd', 'status' => 'draft'])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_menu_with_items_saves(): void
    {
        $menu = Menu::query()->where('placement', 'main')->first();

        Livewire::test(EditMenu::class, ['record' => $menu->getKey()])
            ->fillForm(['name' => 'Main navigation'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Main navigation', $menu->fresh()->name);
        $this->assertSame(6, $menu->fresh()->items()->count());
    }

    public function test_news_post_can_be_created(): void
    {
        Livewire::test(CreateNewsPost::class)
            ->fillForm([
                'title' => 'Construction update',
                'slug' => 'construction-update',
                'published_on' => now()->toDateString(),
                'status' => 'published',
                'excerpt' => 'Foundations poured.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get('/')->assertSee('Construction update');
    }

    public function test_admin_creates_editor_with_strong_password_only(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Ed', 'email' => 'ed@example.org', 'role' => 'editor', 'password' => 'weak'])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Ed', 'email' => 'ed@example.org', 'role' => 'editor', 'password' => 'Str0ng-Passw0rd!x'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('editor', User::query()->where('email', 'ed@example.org')->value('role'));
    }

    public function test_settings_save_and_secrets_are_encrypted(): void
    {
        Livewire::test(SiteSettings::class)
            ->fillForm(['site_name' => 'KDSU', 'hide_from_search' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('KDSU', Setting::get('site_name'));

        Livewire::test(EmailSettings::class)
            ->fillForm(['mail_enabled' => false, 'smtp_host' => 'smtp.example.org', 'smtp_password' => 'p@ss-secret'])
            ->call('save')
            ->assertHasNoFormErrors();

        $raw = Setting::query()->where('key', 'smtp_password')->value('value');
        $this->assertStringNotContainsString('p@ss-secret', (string) $raw);
        $this->assertSame('p@ss-secret', Setting::get('smtp_password'));
    }

    public function test_registrations_can_be_downloaded_as_excel(): void
    {
        InterestRegistration::query()->create(['email' => 'a@example.org', 'country' => 'Bhutan', 'status' => 'valid']);
        InterestRegistration::query()->create(['email' => 'b@example.org', 'country' => 'India', 'status' => 'suspicious']);

        Livewire::test(ListInterestRegistrations::class)
            ->callAction(TestAction::make('download'), data: ['scope' => 'valid', 'format' => 'xlsx'])
            ->assertFileDownloaded('kdsu-interest-registrations-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_editor_cannot_delete_registrations(): void
    {
        $editor = User::factory()->create();
        $editor->forceFill(['role' => User::ROLE_EDITOR])->save();
        $this->actingAs($editor);

        $registration = InterestRegistration::query()->create(['email' => 'a@example.org', 'country' => 'Bhutan']);

        Livewire::test(ListInterestRegistrations::class)
            ->assertActionHidden(TestAction::make('delete')->table($registration));
    }
}
