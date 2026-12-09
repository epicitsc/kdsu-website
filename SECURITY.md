# Security measures

This document lists the controls built into the KDSU website, mapped to the OWASP Top 10 (2021). For server set-up see [DEPLOY-HARDENING.md](DEPLOY-HARDENING.md).

To report a vulnerability, contact the site administrators privately. Do not open a public issue.

## Injection (A03)
- **SQL injection:** all queries use Eloquent / the query builder with bound parameters. No raw SQL is built from user input. Sort and filter columns are whitelisted by Filament.
- **XSS:**
  - All Blade output uses escaped `{{ }}`.
  - Rich text (fields ending in `_html`, news bodies) is sanitised with HTML Purifier using a strict allow-list. This runs **on save and again on render** (`App\Support\Html`, profile `kdsu` in `config/purifier.php`).
  - Heading emphasis (`*word*`) is applied only *after* escaping.
- **Links:** every link goes through `App\Support\LinkResolver`, which allows only `http(s)`, `mailto:`, `tel:`, internal paths and `#anchors`. `javascript:`, `data:` and `//host` are rejected on input (`App\Rules\SafeUrl`) and again on output. External new-tab links get `rel="noopener noreferrer"`.
- **Video embeds** are built from a parsed YouTube/Vimeo ID only. The iframe is sandboxed.
- **Spreadsheet formula injection:** exported cells starting with `= + - @` are prefixed with `'` (`RegistrationExporter::cell`).
- **Mail header injection:** emails go through Laravel's mailer with validated addresses only.

## Broken access control (A01)
- Two roles (Admin, Editor). Policies in `app/Policies` are enforced on the server for every resource, action, bulk action and export. Admin-only pages check `canAccess()`.
- `role` is not mass-assignable. It is set explicitly on the admin-only Users screen. The last Admin cannot be deleted or demoted, and admins cannot delete themselves.
- Drafts and trashed pages and posts return 404 to the public. Signed-in staff can preview drafts.
- The register form redirects only to a validated internal path (no open redirect).

## Cryptographic failures (A02)
- HTTPS is forced in production (`URL::forceScheme`), with an HSTS header.
- Passwords use bcrypt. Secrets in the database (SMTP password, Turnstile key) and 2FA secrets use Laravel's encrypted casts (APP_KEY).
- Sessions are encrypted (`SESSION_ENCRYPT=true`). Cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` in production.
- Visitor IPs are stored only as a keyed hash.

## Insecure design (A04)
- Safe defaults: new pages are drafts, email sending is off, Turnstile is off, and the site is hidden from search engines until launch.
- Destructive actions ask for confirmation. Pages and news go to a restorable trash.

## Security misconfiguration (A05)
- The web root is `public/`, so `.env`, `vendor`, `storage` and `.git` are not served.
- Custom 403/404/419/429/500/503 pages show no stack traces (`APP_DEBUG=false` in production).
- **Headers on every response** (`App\Http\Middleware\SecurityHeaders`):
  - Content-Security-Policy. The public site is strict: everything `'self'`, no inline scripts or styles, `object-src 'none'`, `frame-ancestors 'self'`. The admin panel allows the inline/eval scripts its framework needs.
  - `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`. `X-Powered-By` is removed.
  - `X-Robots-Tag` while pre-launch, and always on the admin.
- Fonts are self-hosted and there are no CDN scripts, so the site depends on no third-party assets.

## Vulnerable components (A06)
- Versions are locked in `composer.lock`. `composer audit` runs in `composer check`. The disposable-email list is refreshed weekly.

## Identification and authentication (A07)
- Admin login is rate-limited (5 attempts per minute), uses timing-safe checks and a generic error message, and has no "remember me".
- **2FA is mandatory for Admins** (authenticator app, with recovery codes). It is optional for Editors.
- Passwords must be 12+ characters with mixed case, numbers and symbols, and are checked against known breaches (Have I Been Pwned k-anonymity API).
- The session ID is regenerated on login. Admins are signed out after 60 minutes of inactivity (`ADMIN_IDLE_MINUTES`).
- There is no public registration for the admin panel. The admin URL can be changed (`ADMIN_PATH`).

## Integrity (A08)
- **Uploads:**
  - Only JPG, PNG, WebP and GIF are accepted, checked by real content type; SVG is refused.
  - Every image is **re-encoded by the server** (`ImageSanitizer`). This removes embedded payloads and EXIF/GPS data and resizes to 1600 px.
  - Files are stored under random names.
- Encrypted backups run daily (`spatie/laravel-backup`, `BACKUP_ARCHIVE_PASSWORD`).

## Logging and monitoring (A09)
- The activity log (Admin → Activity log) records content changes and security events:
  - sign-ins, failed sign-ins and lockouts;
  - permission denials;
  - blocked bot submissions;
  - exports, backups and settings changes.
- Logs never contain passwords, full IPs or full email addresses of failed logins. Daily log files are kept for 14 days.

## SSRF (A10)
- The server never fetches user-supplied URLs. The only outbound calls go to fixed hosts: Cloudflare Turnstile verification (when enabled), the breached-password check, and DNS lookups of an email's domain.

## Public form (bot protection)
Honeypot · signed time-trap token · JavaScript check · DNS/MX check · disposable-domain list · admin blocklist · heuristics (gibberish, same-IP velocity) · rate limits (5/min, 20/day per IP) · optional Cloudflare Turnstile. Certain bots are rejected; uncertain entries are kept as "Suspicious" for review.

## Tests
`tests/Feature/SecurityTest.php`, `RegistrationTest.php` and `AdminPanelTest.php` cover the controls above. They include:
- XSS payloads;
- dangerous URLs;
- disguised PHP uploads;
- formula injection;
- role access;
- 2FA enforcement;
- bot submissions;
- rate limiting.
