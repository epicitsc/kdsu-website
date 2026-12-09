<?php

namespace App\Services;

use App\Models\BlockedEmail;
use App\Models\InterestRegistration;
use App\Models\Setting;
use App\Support\Countries;
use App\Support\MailConfigurator;
use App\Support\SecurityLog;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Propaganistas\LaravelDisposableEmail\Facades\DisposableDomains;
use Throwable;

/**
 * Handles "Register interest" submissions with layered bot protection:
 *
 *  REJECT (certain bots / bad addresses)        FLAG as "suspicious" (uncertain)
 *  - honeypot filled (silent)                   - JavaScript check missing
 *  - submitted < 3 s after render (silent)      - gibberish-looking address
 *  - missing/tampered form token                - many emails from the same IP
 *  - blocklisted email or domain                - DNS could not be checked
 *  - disposable / temporary email domain
 *  - domain cannot receive mail (DNS/MX)
 *  - Turnstile failed (when enabled)
 *
 * Silent rejections pretend to succeed so bots learn nothing.
 */
class InterestRegistrationService
{
    public const MIN_SECONDS = 3;

    public const MAX_FORM_AGE = 60 * 60 * 24; // a form left open for a day is still fine

    /** @return 'stored'|'discarded' */
    public function handle(Request $request): string
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:254', 'email:rfc,strict'],
            'country' => ['required', 'string', Rule::in(Countries::all())],
            'source' => ['nullable', 'string', 'max:200'],
            'website' => ['nullable', 'string', 'max:200'], // honeypot
            '_t' => ['nullable', 'string', 'max:1000'],
            '_js' => ['nullable', 'string', 'max:1000'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address, like name@example.com.',
            'country.required' => 'Please choose your country.',
            'country.in' => 'Please choose your country from the list.',
        ]);

        // 1. Honeypot: humans never see or fill this field.
        if (filled($data['website'] ?? null)) {
            SecurityLog::record('registration.rejected.honeypot');

            return 'discarded';
        }

        // 2. Time trap: signed render timestamp.
        $renderedAt = $this->renderedAt($data['_t'] ?? null);
        if ($renderedAt === null) {
            SecurityLog::record('registration.rejected.token');
            throw ValidationException::withMessages(['email' => 'This form has expired. Please reload the page and try again.']);
        }
        if (time() - $renderedAt < self::MIN_SECONDS) {
            SecurityLog::record('registration.rejected.too_fast');

            return 'discarded';
        }

        // 3. Optional Cloudflare Turnstile.
        $this->verifyTurnstile($request);

        $email = $this->normalizeEmail($data['email']);
        $domain = Str::after($email, '@');

        // 4. Admin blocklist.
        if (BlockedEmail::isBlocked($email)) {
            SecurityLog::record('registration.rejected.blocklist', ['domain' => '@'.$domain]);
            throw ValidationException::withMessages(['email' => 'This email address cannot be registered.']);
        }

        // 5. Disposable / temporary email services.
        if (DisposableDomains::isDisposable($email)) {
            SecurityLog::record('registration.rejected.disposable', ['domain' => '@'.$domain]);
            throw ValidationException::withMessages(['email' => 'Please use a permanent email address. Temporary email services are not accepted.']);
        }

        $flags = [];

        // 6. The domain must be able to receive mail.
        $dns = $this->domainReceivesMail($domain);
        if ($dns === false) {
            SecurityLog::record('registration.rejected.dns', ['domain' => '@'.$domain]);
            throw ValidationException::withMessages(['email' => 'This email domain does not seem to receive email. Please check it for typos.']);
        }
        if ($dns === null) {
            $flags[] = 'DNS could not be checked';
        }

        // 7. Heuristics (flag, never reject).
        if (($data['_js'] ?? '') !== strrev((string) ($data['_t'] ?? ''))) {
            $flags[] = 'Browser JavaScript check missing';
        }
        if ($this->looksGibberish(Str::before($email, '@'))) {
            $flags[] = 'Address looks randomly generated';
        }
        $ipHash = SecurityLog::hashIp($request->ip());
        if ($ipHash && InterestRegistration::query()->where('ip_hash', $ipHash)
            ->where('created_at', '>=', now()->subDay())->where('email', '!=', $email)->count() >= 3) {
            $flags[] = 'Many different emails from the same connection';
        }

        $existing = InterestRegistration::query()->where('email', $email)->first();
        if ($existing?->status === 'blocked') {
            return 'discarded';
        }

        $status = $flags === [] || $existing?->status === 'valid' ? 'valid' : 'suspicious';

        $registration = InterestRegistration::query()->updateOrCreate(
            ['email' => $email],
            [
                'country' => $data['country'],
                'source' => $this->safeSource($data['source'] ?? null),
                'status' => $status,
                'flag_reason' => $status === 'suspicious' ? implode('; ', $flags) : null,
                'ip_hash' => $ipHash,
            ],
        );

        if ($status === 'suspicious') {
            SecurityLog::record('registration.flagged', ['domain' => '@'.$domain, 'reasons' => $flags]);
        }

        if ($registration->wasRecentlyCreated) {
            $this->sendEmails($registration);
        }

        return 'stored';
    }

    public function safeSource(?string $source): string
    {
        $source = (string) $source;

        return preg_match('#^/[a-z0-9\-/]*$#', $source) && ! str_contains($source, '//') ? $source : '/';
    }

    private function renderedAt(?string $token): ?int
    {
        if (! $token) {
            return null;
        }

        try {
            $time = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return ($time > 0 && $time <= time() + 5 && time() - $time <= self::MAX_FORM_AGE) ? $time : null;
    }

    private function normalizeEmail(string $email): string
    {
        $email = trim($email);
        if (class_exists(\Normalizer::class)) {
            $email = (string) \Normalizer::normalize($email, \Normalizer::FORM_C);
        }

        return Str::lower($email);
    }

    /** true = receives mail, false = definitely not, null = DNS unavailable. */
    private function domainReceivesMail(string $domain): ?bool
    {
        if (app()->runningUnitTests() && ! config('kdsu.dns_checks_in_tests', false)) {
            return true;
        }

        if (@checkdnsrr($domain.'.', 'MX') || @checkdnsrr($domain.'.', 'A') || @checkdnsrr($domain.'.', 'AAAA')) {
            return true;
        }

        // Only reject if DNS itself works (probe a domain that certainly has MX).
        $dnsWorks = Cache::remember('dns.probe', 600, fn () => @checkdnsrr('gmail.com.', 'MX'));

        return $dnsWorks ? false : null;
    }

    private function looksGibberish(string $local): bool
    {
        $local = Str::before($local, '+');
        $letters = preg_replace('/[^a-z]/', '', $local) ?? '';
        $digits = preg_match_all('/[0-9]/', $local);

        return strlen($local) > 30
            || preg_match('/[bcdfghjklmnpqrstvwxz]{6,}/', $letters) === 1
            || ($digits >= 6 && $digits / max(1, strlen($local)) > 0.5);
    }

    private function verifyTurnstile(Request $request): void
    {
        if (! Setting::get('turnstile_enabled') || ! Setting::get('turnstile_secret_key')) {
            return;
        }

        try {
            $ok = (bool) Http::asForm()->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => Setting::get('turnstile_secret_key'),
                    'response' => (string) $request->input('cf-turnstile-response'),
                    'remoteip' => $request->ip(),
                ])->json('success', false);
        } catch (Throwable) {
            $ok = false;
        }

        if (! $ok) {
            SecurityLog::record('registration.rejected.turnstile');
            throw ValidationException::withMessages(['email' => 'Please complete the security check and try again.']);
        }
    }

    private function sendEmails(InterestRegistration $registration): void
    {
        if (! MailConfigurator::apply()) {
            return;
        }

        $site = (string) Setting::get('site_name', config('app.name'));

        try {
            if (Setting::get('mail_send_confirmation')) {
                Mail::raw(
                    "Thank you for registering your interest in {$site}.\n\nWe will write to you when applications open and with important news only.\n\nIf you did not register, you can ignore this email.",
                    fn ($m) => $m->to($registration->email)->subject("Thank you for your interest – {$site}")
                );
            }

            $notify = Setting::get('mail_notify_address');
            if (Setting::get('mail_send_notification') && filter_var($notify, FILTER_VALIDATE_EMAIL)) {
                Mail::raw(
                    "New interest registration\n\nEmail: {$registration->email}\nCountry: {$registration->country}\nStatus: {$registration->status}",
                    fn ($m) => $m->to($notify)->subject("New interest registration – {$site}")
                );
            }
        } catch (Throwable $e) {
            Log::warning('Registration email could not be sent: '.$e->getMessage());
        }
    }
}
