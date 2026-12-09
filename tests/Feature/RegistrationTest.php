<?php

namespace Tests\Feature;

use App\Models\BlockedEmail;
use App\Models\InterestRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $overrides */
    private function submit(array $overrides = [], int $secondsAgo = 10): TestResponse
    {
        $token = Crypt::encryptString((string) (time() - $secondsAgo));

        return $this->post('/register-interest', array_merge([
            'email' => 'Tashi.Dorji@Example.org',
            'country' => 'Bhutan',
            'source' => '/',
            'website' => '',
            '_t' => $token,
            '_js' => strrev($token),
        ], $overrides));
    }

    public function test_valid_submission_is_stored_normalised_and_redirects_back(): void
    {
        $this->submit()
            ->assertRedirect(url('/').'#register')
            ->assertSessionHas('register_status', 'success');

        $this->assertDatabaseHas('interest_registrations', [
            'email' => 'tashi.dorji@example.org',
            'country' => 'Bhutan',
            'status' => 'valid',
        ]);
        $this->assertNotNull(InterestRegistration::query()->first()->ip_hash);
        $this->assertNotEquals('127.0.0.1', InterestRegistration::query()->first()->ip_hash);
    }

    public function test_same_email_twice_updates_instead_of_duplicating(): void
    {
        $this->submit();
        $this->submit(['country' => 'India']);

        $this->assertSame(1, InterestRegistration::query()->count());
        $this->assertSame('India', InterestRegistration::query()->first()->country);
    }

    public function test_invalid_email_shows_error(): void
    {
        $this->submit(['email' => 'not-an-email'])->assertSessionHasErrors('email', null, 'register');
        $this->assertSame(0, InterestRegistration::query()->count());
    }

    public function test_country_must_come_from_the_list(): void
    {
        $this->submit(['country' => 'Atlantis'])->assertSessionHasErrors('country', null, 'register');
    }

    public function test_honeypot_submission_is_silently_discarded(): void
    {
        $this->submit(['website' => 'http://spam.example'])->assertSessionHas('register_status', 'success');
        $this->assertSame(0, InterestRegistration::query()->count());
    }

    public function test_too_fast_submission_is_silently_discarded(): void
    {
        $this->submit([], secondsAgo: 0)->assertSessionHas('register_status', 'success');
        $this->assertSame(0, InterestRegistration::query()->count());
    }

    public function test_missing_or_tampered_token_is_rejected(): void
    {
        $this->submit(['_t' => 'tampered'])->assertSessionHasErrors('email', null, 'register');
        $this->submit(['_t' => ''])->assertSessionHasErrors('email', null, 'register');
        $this->assertSame(0, InterestRegistration::query()->count());
    }

    public function test_disposable_email_is_rejected(): void
    {
        $this->submit(['email' => 'someone@mailinator.com'])->assertSessionHasErrors('email', null, 'register');
        $this->assertSame(0, InterestRegistration::query()->count());
    }

    public function test_blocklisted_email_and_domain_are_rejected(): void
    {
        BlockedEmail::query()->create(['pattern' => 'spam-domain.org']);
        BlockedEmail::query()->create(['pattern' => 'bad@example.org']);

        $this->submit(['email' => 'anyone@spam-domain.org'])->assertSessionHasErrors('email', null, 'register');
        $this->submit(['email' => 'bad@example.org'])->assertSessionHasErrors('email', null, 'register');
        $this->assertSame(0, InterestRegistration::query()->count());
    }

    public function test_gibberish_address_is_flagged_suspicious(): void
    {
        $this->submit(['email' => 'xkqzvbrtplm8834@example.org'])->assertSessionHas('register_status', 'success');

        $this->assertDatabaseHas('interest_registrations', ['status' => 'suspicious']);
        $this->assertStringContainsString('randomly generated', InterestRegistration::query()->first()->flag_reason);
    }

    public function test_missing_javascript_check_is_flagged(): void
    {
        $this->submit(['_js' => ''])->assertSessionHas('register_status', 'success');
        $this->assertDatabaseHas('interest_registrations', ['status' => 'suspicious']);
    }

    public function test_sql_like_input_is_stored_as_plain_text(): void
    {
        $this->submit(['email' => "o'brien+test@example.org"]);
        $this->submit(['email' => "x' OR 1=1 --@example.org"])->assertSessionHasErrors('email', null, 'register');

        $this->assertDatabaseHas('interest_registrations', ['email' => "o'brien+test@example.org"]);
        $this->assertSame(1, InterestRegistration::query()->count());
    }

    public function test_redirect_never_goes_to_an_external_site(): void
    {
        $this->submit(['source' => 'https://evil.example/phish'])->assertRedirect(url('/').'#register');
        $this->submit(['email' => 'b@example.org', 'source' => '//evil.example'])->assertRedirect(url('/').'#register');
    }

    public function test_rate_limit_blocks_floods(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->submit(['email' => "person{$i}@example.org"]);
        }

        $this->submit(['email' => 'person6@example.org'])->assertStatus(429);
    }
}
