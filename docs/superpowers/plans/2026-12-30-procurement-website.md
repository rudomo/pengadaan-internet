# Ponorogo Procurement Website Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A public information site for the Kominfo Ponorogo internet procurement, with email-link participant sign-in, market sounding upload and a Keycloak-protected admin.

**Architecture:** One Laravel app. Public and participant pages are Inertia + Svelte; admin is a Filament panel. Two separate guards (`participant`, `admin`), no password column anywhere.

**Tech Stack:** PHP 8.3+, Laravel (latest stable), MySQL, Inertia + Svelte 5, Tailwind, Filament (latest stable), `socialiteproviders/keycloak`, Leaflet, `@fontsource/bricolage-grotesque`, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-30-procurement-website-design.md`

## Global Constraints

- PHP floor 8.3 (`"php": "^8.3"` and `config.platform.php = 8.3.0` in `composer.json`, so the lock file installs on the server).
- UI text in Indonesian. `APP_TIMEZONE=Asia/Jakarta`.
- Colours: black `#120A0A`, red `#E5231B`, gold `#F2B705`, cream `#FFF4E0`, green `#0E8F6E`. Font Bricolage Grotesque, self-hosted.
- Phone-width layouts, keyboard usable, visible focus, readable contrast.
- No passwords stored. No Node or SSR on the server. Secrets only in `.env`.
- Submission: one package, one PDF, max 10 MB, private disk. Never public.
- Every public page footer and the home page state that the site does not replace Inaproc.
- Tests run with `php artisan test` on in-memory SQLite. Mail, storage, queue and Socialite are faked.
- No starter kit (they ship password auth).

## Review Focus

1. Form opened before the deadline, sent after it (or at the exact second): refused, no file kept. (Task 7)
2. Mail scanner opens the sign-in link first: link still works; a second real use or an expired link shows a clear message. (Task 5)
3. Email typed as ` Vendor@Contoh.co.id `: same account as `vendor@contoh.co.id`. (Task 5)
4. A non-PDF renamed `.pdf`, or a file over the limit (including over PHP's own limit): clear error, nothing stored. (Tasks 7, 9)
5. Package with no offices or documents, or coordinates typed wrongly: page still renders; admin rejects out-of-range values. (Tasks 3, 4)

## File Structure

```
app/Models/            Admin, Participant, LoginToken, Package, Office, PackageDocument, TimelineItem, Submission, Setting
app/Http/Controllers/  PageController, MagicLinkController, AdminSsoController, SubmissionController
app/Filament/          Resources/{Package,TimelineItem,Submission}Resource, Pages/ManageSettings, AdminAuthenticate
app/Mail/              MagicLinkMail, SubmissionReceivedMail
resources/js/          app.js, Layouts/Site.svelte, Pages/{Home,Package,Timeline,Login,Confirm,Submit}.svelte, Components/OfficeMap.svelte
tests/Feature/         one file per task
docs/DEPLOY.md
```

## Before Task 1

Create the project in a permanent folder chosen by the user (suggested `C:\laragon\www\pengadaan-internet`), not the scratch workspace, and copy `docs/` there. Check `composer --version` works.

---

### Task 1: Skeleton and Reog shell

**Files:** Laravel project; `resources/js/app.js`, `Layouts/Site.svelte`, `Pages/Home.svelte`, `resources/css/app.css`, `routes/web.php`; test `tests/Feature/HomeTest.php`

**Produces:** `Site.svelte` layout with header, nav (Beranda, Paket pengadaan, Jadwal kegiatan, Market sounding), footer notice; Tailwind tokens `ink`, `reog-red`, `gold`, `cream`, `done`; route name `home`.

- [ ] `composer create-project laravel/laravel`, `git init`, add Inertia (Laravel + Svelte adapters), Tailwind, the font; delete the default `users` migration, `User` model and factory.
- [ ] Write the failing test:
```php
public function test_home_renders(): void
{
    $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Home'));
}
```
- [ ] Run `php artisan test --filter=HomeTest`; expect FAIL.
- [ ] Add the route, layout and `Home.svelte` with the Inaproc notice and the fan motif (inline SVG, `aria-hidden`), as in the approved sketch.
- [ ] Run the test (PASS) and `npm run build` (no errors). Commit `feat: skeleton and Reog layout`.

### Task 2: Data model

**Files:** migrations, `app/Models/*`, `database/seeders/DatabaseSeeder.php`; test `tests/Feature/ModelTest.php`

**Produces:**
- `admins(keycloak_id unique, name, email)`; `participants(email unique)`
- `login_tokens(email, token_hash unique, expires_at, used_at?)`
- `packages(slug unique, name, description?)`; seeded `paket-1`, `paket-2`
- `offices(package_id, name, address?, latitude decimal(10,7), longitude decimal(10,7))`
- `package_documents(package_id, title, path, size, published_at)`
- `timeline_items(title, start_date, end_date?, url?)`
- `submissions(participant_id, package_id, company_name, contact_name, phone, file_path, file_name, created_at)`
- `settings(home_intro, closes_at?)`, one row
- `Setting::current(): Setting`; `Setting::isOpen(): bool` (true when `closes_at` is null or `now() < closes_at`)
- `TimelineItem::withStatuses(): Collection` ordered by `start_date`, each with `status` of `done|next|later`; done when `(end_date ?? start_date) < today`; `next` is the first not done

- [ ] Write failing tests: `test_seeds_two_packages` (count 2, slugs above); `test_open_until_closing_second` (with `travelTo`: one second before `closes_at` true, at `closes_at` false, null true); `test_timeline_statuses` (an item dated yesterday, a range ending today and an item next week give `done, next, later`).
- [ ] Run; expect FAIL. Implement migrations, models, seeder. Run; expect PASS.
- [ ] Commit `feat: data model`.

### Task 3: Admin sign-in and content screens

**Files:** `AdminSsoController`, `Filament/AdminAuthenticate.php`, panel provider, resources, `config/services.php`, `config/auth.php`, `.env.example`; test `tests/Feature/AdminTest.php`

**Consumes:** Task 2 models.
**Produces:** guard `admin`; routes `admin.sso` (`/admin/sso`), `admin.callback` (`/admin/sso/callback`); Filament panel at `/admin`. Env: `KEYCLOAK_BASE_URL, KEYCLOAK_REALM, KEYCLOAK_CLIENT_ID, KEYCLOAK_CLIENT_SECRET, KEYCLOAK_REDIRECT_URI, KEYCLOAK_ADMIN_ROLE=procurement-admin, KEYCLOAK_ROLE_CLIENT=` (empty means realm role).

- [ ] Write failing tests (Socialite faked, access token built as an unsigned JWT): `test_guest_is_sent_to_sso` (`/admin` redirects to `admin.sso`); `test_realm_role_signs_in`; `test_client_role_signs_in`; `test_missing_role_gets_403` (no `admins` row); `test_participant_cannot_open_admin`; `test_office_latitude_out_of_range_is_rejected` (Livewire form test, latitude `91`).
- [ ] Run; expect FAIL.
- [ ] Implement. Roles come from the access token payload: `realm_access.roles` or `resource_access.{client}.roles` (token arrives directly from Keycloak over TLS). Panel has no login page; `AdminAuthenticate::redirectTo` returns `route('admin.sso')`. Logout also ends the Keycloak session.
- [ ] Filament screens: Package (edit only, no create/delete) with Office and Document relation managers (documents: PDF, `public` disk); TimelineItem CRUD; Settings page (`home_intro`, `closes_at`). Latitude -90..90, longitude -180..180, `url` must be http(s). Panel primary colour `#E5231B`.
- [ ] Run; expect PASS. Commit `feat: Keycloak admin and content management`.

### Task 4: Public pages

**Files:** `PageController`, `Pages/{Home,Package,Timeline}.svelte`, `Components/OfficeMap.svelte`; test `tests/Feature/PublicPagesTest.php`

**Produces:** routes `home`, `packages.show` (`/paket/{package:slug}`, `/paket` redirects to `paket-1`), `timeline` (`/jadwal`).

- [ ] Write failing tests: package page props hold its own `offices` and `documents` only; a package with neither returns 200; unknown slug 404; timeline props carry `status`; home props hold `home_intro`, both packages and at most 3 not-done items.
- [ ] Run; FAIL. Implement. Tabs are Inertia links. Map: Leaflet + OpenStreetMap tiles, numbered pins matching the table, loaded on mount, the table is the text alternative. Empty lists say "Belum ada data". External timeline links use `target="_blank" rel="noopener"`.
- [ ] Run; PASS. `npm run build`. Commit `feat: public pages`.

### Task 5: Email sign-in

**Files:** `MagicLinkController`, `MagicLinkMail`, `Pages/{Login,Confirm}.svelte`; test `tests/Feature/MagicLinkTest.php`

**Produces:** guard `participant`; routes `login` (GET `/masuk`), `login.send` (POST `/masuk`), `login.confirm` (GET `/masuk/{token}`), `login.consume` (POST `/masuk/{token}`), `logout`.

- [ ] Write failing tests: only `hash('sha256', $token)` is stored; GET confirm twice leaves `used_at` null; POST signs in and creates the participant; second POST and a POST after 15 minutes fail with a message and no session; ` Vendor@Contoh.co.id ` and `vendor@contoh.co.id` give one participant; 4th request for one email within 10 minutes is throttled.
- [ ] Run; FAIL. Implement: trim and lowercase the email; `Str::random(64)`; consume with a single conditional `update` (`used_at` null and not expired); account created on consume; queued mail; limits 3 per email and 10 per IP per 10 minutes; regenerate the session on sign-in.
- [ ] Run; PASS. Commit `feat: email link sign-in`.

### Task 6: Market sounding access

**Files:** `SubmissionController`, `Pages/Submit.svelte`; test `tests/Feature/SubmissionViewTest.php`

**Produces:** routes `submissions.create` (GET `/market-sounding`, auth:participant), `submissions.file` (GET `/market-sounding/{submission}/file`, owner or admin). Props: `open: bool`, `closesAt: ?string`, `packages`, `mine`.

- [ ] Write failing tests: guest redirected to `login`; `open` is false after `closes_at`; owner and admin download (200), other participant 403, guest redirected.
- [ ] Run; FAIL. Implement: page shows the deadline, "Pendaftaran ditutup" when closed, and the participant's own sent files.
- [ ] Run; PASS. Commit `feat: market sounding page`.

### Task 7: Three-step upload

**Files:** `SubmissionController::store`, `Pages/Submit.svelte`, `SubmissionReceivedMail`; test `tests/Feature/SubmissionStoreTest.php`

**Consumes:** Task 6 route and props, `Setting::isOpen()`.
**Produces:** route `submissions.store` (POST `/market-sounding`). Fields `company_name, contact_name, phone, package_id, file, declaration`.

- [ ] Write failing tests: a valid PDF creates one row and one file on the private disk, and queues the confirmation; after `closes_at` returns 403 with no row and no file; an HTML file named `a.pdf` fails validation; 10241 KB fails; missing `declaration` fails; a second send for the same package is accepted.
- [ ] Run; FAIL. Implement: rules `mimetypes:application/pdf`, `extensions:pdf`, `max:10240`, `accepted`; check `isOpen()` before storing.
- [ ] Svelte: steps 1 company data, 2 package and file, 3 review, declaration, send; Back keeps values. Everything stays in the browser until the final POST, so there are no server drafts to delete. Declaration and privacy text (draft, for Kominfo to review): "Saya menyatakan data dan dokumen yang saya kirim benar." / "Data Anda hanya digunakan Dinas Kominfo Kabupaten Ponorogo untuk market sounding ini, tidak dipublikasikan, dan disimpan tanpa batas waktu."
- [ ] Run; PASS. Commit `feat: three-step submission`.

### Task 8: Admin submissions

**Files:** `Filament/Resources/SubmissionResource.php`; test `tests/Feature/AdminSubmissionTest.php`

- [ ] Write failing tests: list shows sent rows with company, package, time, email; only the newest row per participant and package is marked "Terbaru"; no create, edit or delete actions exist.
- [ ] Run; FAIL. Implement the read-only resource with a download action to `submissions.file` and a package filter. Run; PASS. Commit `feat: admin submissions`.

### Task 9: Deployment and final check

**Files:** `routes/console.php`, `docs/DEPLOY.md`, `.env.example`, `bootstrap/app.php`; test `tests/Feature/DeployTest.php`

- [ ] Write failing tests: the scheduler lists `queue:work --stop-when-empty`; a `PostTooLargeException` on upload redirects back with the message "Berkas terlalu besar (maksimal 10 MB)".
- [ ] Run; FAIL. Implement: schedule every minute, `withoutOverlapping`; handle the exception. Run; PASS.
- [ ] Write `docs/DEPLOY.md`: run as the cPanel user, never root; PHP 8.3+ with `intl`, `pdo_mysql`; `upload_max_filesize=12M`, `post_max_size=14M`; document root `public/`; `composer install --no-dev`, assets built locally and copied to `public/build`; `php artisan migrate --force --seed`, `storage:link`, `optimize`; cron `* * * * * cd <path> && php artisan schedule:run`; `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`; database and uploaded files backup; Keycloak client redirect URI.
- [ ] Run all of `php artisan test` and `npm run build`; click through every page at phone and desktop width. Commit `docs: deployment`.

Real Keycloak and SMTP can only be checked with real `.env` values; do that before launch.
