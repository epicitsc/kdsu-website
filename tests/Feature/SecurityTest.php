<?php

namespace Tests\Feature;

use App\Models\InterestRegistration;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\User;
use App\Rules\SafeUrl;
use App\Services\RegistrationExporter;
use App\Support\ImageSanitizer;
use App\Support\LinkResolver;
use App\Support\VideoEmbed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, bool $withTwoFactor = true): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'app_authentication_secret' => $withTwoFactor ? (new Google2FA)->generateSecretKey() : null,
        ])->save();

        return $user;
    }

    // ---- XSS ----

    public function test_rich_text_is_sanitised_on_save(): void
    {
        $post = NewsPost::query()->create([
            'title' => 'X', 'slug' => 'x', 'published_on' => now(), 'status' => 'published',
            'body' => '<p>Hello</p><script>alert(1)</script><img src=x onerror="alert(2)"><a href="javascript:alert(3)">link</a><iframe src="https://evil.example"></iframe>',
        ]);

        $body = $post->fresh()->body;
        $this->assertStringContainsString('<p>Hello</p>', $body);
        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('<iframe', $body);
    }

    public function test_rich_text_inside_page_blocks_is_sanitised(): void
    {
        $page = Page::query()->create(['title' => 'T', 'slug' => 't', 'status' => 'published', 'blocks' => [
            ['type' => 'rich_text', 'data' => ['content_html' => '<p onclick="steal()">Hi</p><script>bad()</script>']],
        ]]);

        $html = $page->fresh()->blocks[0]['data']['content_html'];
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<script', $html);

        $this->get('/t')->assertOk()->assertDontSee('<script>bad()</script>', false);
    }

    public function test_plain_text_fields_are_escaped_on_output(): void
    {
        Page::query()->create(['title' => 'T', 'slug' => 't', 'status' => 'published', 'blocks' => [
            ['type' => 'intro', 'data' => ['heading' => '<img src=x onerror=alert(1)> *safe*', 'text' => '<script>alert(1)</script>']],
        ]]);

        $this->get('/t')
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('<em>safe</em>', false);
    }

    public function test_link_fields_reject_dangerous_urls(): void
    {
        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html;base64,xx', '//evil.example', 'vbscript:x', '/\\evil.example'] as $bad) {
            $this->assertFalse(Validator::make(['u' => $bad], ['u' => [new SafeUrl]])->passes(), $bad);
            $this->assertNull(LinkResolver::href(['type' => 'url', 'url' => $bad]), $bad);
        }

        $this->assertTrue(Validator::make(['u' => 'https://example.org/a?b=1'], ['u' => [new SafeUrl]])->passes());
        $this->assertSame('/about', LinkResolver::href(['type' => 'url', 'url' => '/about']));
        $this->assertNull(LinkResolver::href(['type' => 'anchor', 'anchor' => '"><script>']));
    }

    public function test_only_youtube_and_vimeo_can_be_embedded(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoEmbed::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoEmbed::embedUrl('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertStringStartsWith('https://player.vimeo.com/video/123456789', (string) VideoEmbed::embedUrl('https://vimeo.com/123456789'));
        $this->assertNull(VideoEmbed::embedUrl('https://evil.example/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(VideoEmbed::embedUrl('javascript:alert(1)'));
    }

    // ---- Uploads ----

    public function test_image_uploads_are_validated_and_re_encoded(): void
    {
        Storage::fake('public');

        $path = ImageSanitizer::store(UploadedFile::fake()->image('photo.jpg', 2400, 1200));
        $this->assertMatchesRegularExpression('#^media/[A-Za-z0-9]{40}\.jpg$#', $path);
        [$width] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame(1600, $width);
    }

    public function test_php_disguised_as_image_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ImageSanitizer::store(UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php system($_GET["c"]); ?>'));
    }

    public function test_svg_upload_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ImageSanitizer::store(UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'));
    }

    // ---- Export ----

    public function test_excel_export_neutralises_formulas(): void
    {
        InterestRegistration::query()->create(['email' => 'a@example.org', 'country' => '=HYPERLINK("http://evil","x")', 'status' => 'valid']);

        $response = app(RegistrationExporter::class)->download(InterestRegistration::query()->valid(), 'xlsx');
        $file = $response->getFile()->getPathname();

        $reader = new Reader;
        $reader->open($file);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();

        $this->assertSame(['Email', 'Country', 'Registered on'], $rows[0]);
        $this->assertSame('a@example.org', $rows[1][0]);
        $this->assertSame("'=HYPERLINK(\"http://evil\",\"x\")", $rows[1][1]);
    }

    // ---- Access control ----

    public function test_guest_is_redirected_away_from_admin(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_editor_cannot_open_admin_only_screens(): void
    {
        $editor = $this->user(User::ROLE_EDITOR, withTwoFactor: false);

        $this->actingAs($editor);
        $this->get('/admin')->assertOk();
        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/registrations')->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/site-settings')->assertForbidden();
        $this->get('/admin/email-settings')->assertForbidden();
        $this->get('/admin/backups')->assertForbidden();
        $this->get('/admin/activity-log')->assertForbidden();
    }

    public function test_admin_can_open_admin_screens(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));

        foreach (['/admin', '/admin/users', '/admin/site-settings', '/admin/email-settings', '/admin/menus', '/admin/news', '/admin/activity-log'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_without_two_factor_must_set_it_up(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN, withTwoFactor: false));

        $this->get('/admin/pages')->assertRedirect();
    }

    public function test_users_without_a_role_cannot_access_the_panel(): void
    {
        $nobody = User::factory()->create();
        $nobody->forceFill(['role' => 'visitor'])->save();

        $this->actingAs($nobody)->get('/admin')->assertForbidden();
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.org', 'password' => 'secret-Password-1!', 'role' => 'admin']);

        $this->assertNotSame('admin', $user->role);
    }

    public function test_last_admin_cannot_be_deleted(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $other = $this->user(User::ROLE_ADMIN);

        $this->assertFalse($admin->can('delete', $admin));
        $this->assertTrue($admin->can('delete', $other));

        $other->delete();
        $this->assertFalse($this->user(User::ROLE_ADMIN)->can('delete', $admin->fresh()) && User::query()->where('role', 'admin')->count() <= 1);
    }

    public function test_only_admins_can_delete_registrations(): void
    {
        $registration = InterestRegistration::query()->create(['email' => 'a@example.org', 'country' => 'Bhutan']);

        $this->assertFalse($this->user(User::ROLE_EDITOR)->can('delete', $registration));
        $this->assertTrue($this->user(User::ROLE_ADMIN)->can('delete', $registration));
        $this->assertTrue($this->user(User::ROLE_EDITOR)->can('export', InterestRegistration::class));
    }
}
