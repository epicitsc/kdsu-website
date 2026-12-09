# Kesang Do-ngak ShedrupLing – website and admin dashboard

The public website of **Kesang Do-ngak ShedrupLing** (Shechen International Buddhist University) with a built-in admin dashboard, so designated admins can change pages, photos, menus, news and the register-interest list without touching code.

Built with Laravel 13 and Filament 5. The design is the approved "Sample C – Navy and brass" (the original static version is kept in `../kds-website`).

---

## For admins and editors

Sign in at **`/admin`** (locally: http://kdsu-shechen.org.test/admin).

| I want to… | Go to |
|---|---|
| Change text or photos on the home page | Dashboard → **Edit the home page** |
| Add a new page | **Pages → New page**, then add blocks |
| Add, remove or reorder menu / footer links | **Menus & links** |
| Publish news | **News → New news post** |
| Reuse a section on many pages | **Global sections** |
| See who registered interest / download Excel | **Interest registrations → Download Excel** |
| Block a spammer | **Interest registrations → Block**, or **Blocklist** |
| Change site name, logo, address, footer text | **Site settings** (Admins) |
| Add a colleague | **Users → Add user** (Admins) |

### Pages are built from blocks
Every page is a stack of blocks: Hero, Key facts, Intro, Cards grid, Photo with info card, Link list, News, Register interest form, Text, Image + text, Photo gallery, Buttons, Quote, Video, Questions & answers, Divider and Contact details.

- **Add block** (or **Insert block here** between two blocks) to add one.
- Drag the handle to **reorder**. Use the icons to **duplicate**, **collapse** or **delete**.
- Every block has **Display options**: hide it without deleting it, hide it on phones, set the background and spacing, or give it an **anchor ID** so a menu can link straight to it (e.g. `#register`).
- Lists inside blocks (facts, cards, links, photos, questions) can grow or shrink: **Add …** / trash icon.
- In headings, wrap words in `*asterisks*` to show them in italics, as in the design.
- New pages start as **Draft**. Use **Preview draft**, then switch to **Published**.
- Deleting a page moves it to the trash. Restore it from the **Deleted pages** filter.

### Cards grid ("Five fields")
Add or remove boxes freely; the layout rearranges itself so rows stay neat. Each box can link to its own page. **Create a page for this box** makes a draft page and links it in one click.

### Register-interest list
Entries are sorted into **Valid**, **Suspicious** and **Blocked**. Bots are filtered automatically: hidden trap field, speed check, temporary-email blocking, and a check that the email domain exists. Look at the **Suspicious** tab now and then and click **Mark valid** for real people. **Download Excel** gives the valid list by default.

### Roles
- **Editors** manage pages, news, menus, global sections and registrations.
- **Admins** can also manage users, site and email settings, backups and the activity log, and can delete registrations. Admins must use **two-factor authentication** (an authenticator app such as Google or Microsoft Authenticator).

---

## For developers

### Run locally (Laravel Herd)

```bash
composer install
cp .env.example .env && php artisan key:generate   # first time only
# Local defaults: APP_ENV=local, APP_DEBUG=true, APP_URL=http://kdsu-shechen.org.test
php artisan migrate --seed          # imports the original landing-page content
php artisan storage:link
php artisan kdsu:create-admin you@example.org --name="Your Name"   # prints a one-time password
herd link kdsu-shechen.org          # → http://kdsu-shechen.org.test
```

The database is SQLite (`database/database.sqlite`) locally. To use MySQL, set `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env` (use a dedicated user with rights on that database only), then run `php artisan migrate --seed`.

### Quality checks

```bash
composer check   # Pint (style) + Larastan level 6 + test suite + composer audit
php artisan test
```

### Where things are

| Path | What |
|---|---|
| `app/Blocks/` | One class per page block (admin form fields + data preparation). Auto-discovered. |
| `resources/views/blocks/` | One Blade view per block. |
| `app/Filament/` | Admin dashboard: resources, settings pages, widgets, shared form pieces (`Forms/LinkPicker`, `Forms/ImageField`). |
| `app/Support/` | `LinkResolver` (safe links), `Html` (escaping/sanitising), `ImageSanitizer`, `SiteData` (cached menus/settings). |
| `app/Services/` | `InterestRegistrationService` (bot protection), `RegistrationExporter` (Excel/CSV). |
| `public/css/styles.css` | All public styles. Colours are CSS variables on `.lc`. |

Adding a new block type is described in [docs/BLOCKS.md](docs/BLOCKS.md).

### Before launch
1. **Site settings** → switch off **Hide the whole site from search engines**.
2. Replace the placeholder text on the generated pages (About, Study, …).
3. Deploy to a PHP + database server. Follow [DEPLOY-HARDENING.md](DEPLOY-HARDENING.md).
4. Optional: fill in **Email settings** to send thank-you / notification emails.

Security measures are listed in [SECURITY.md](SECURITY.md).
