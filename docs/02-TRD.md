# 02 — Technical Requirements Document

> Light Bearers Hub (repo: `ROIP`) · Reverse-documented from the codebase on 2026-09-23.
> For step-by-step deploy/ops procedures see [OPERATIONS.md](OPERATIONS.md) and [HOSTINGER_VPS_DOCKER.md](HOSTINGER_VPS_DOCKER.md). This doc covers the *what* and *why*, not the runbook.

## 1. Tech stack

| Layer | Choice | Notes |
|---|---|---|
| Language / framework | **PHP 8.2+ / Laravel 12** | Docker image runs PHP 8.4 FPM. Local dev tested on PHP 8.4 (Herd). |
| Templating | **Blade**, server-rendered | No SPA framework |
| Interactivity | **Alpine.js 3** | Plus plain browser APIs. Much of the JS is inline `<script>` in views. |
| Styling | **Tailwind CSS 3** + `@tailwindcss/forms` | Brand tokens in `tailwind.config.js` (see [04](04-UI-UX-Design-Brief.md)) |
| Charts | **Chart.js 4** | Loaded from the jsDelivr CDN in views (not bundled, no SRI). Also listed in `package.json`. |
| Build | **Vite 7** + `laravel-vite-plugin` | Entry points: `resources/css/app.css`, `resources/js/app.js` |
| Auth (web) | Breeze-style session auth | Custom 6-digit email OTP verification |
| Auth (social) | **Laravel Socialite** | Google and Facebook |
| Auth (API) | **Laravel Sanctum** | `auth:sanctum` on `/api/v1/*`. Cookie/SPA use only — no token-issuing endpoint exists. |
| PDF | `barryvdh/laravel-dompdf` | Report PDFs |
| Queue | Laravel queue, `database` driver | Report exports, backups |
| Cache | `database` locally. `.env.example` says `redis`. | ⚠️ The Docker image has no `redis` extension — set `CACHE_STORE` explicitly |
| Database | **MySQL 8.4** (Docker/prod) · **SQLite** (tests, local dev) | Analytics uses the query builder and portable SQL |
| Testing | **PHPUnit 11** (`php artisan test`) | 116 tests pass on SQLite in-memory (2026-09-23) |
| Code style | Laravel Pint | `./vendor/bin/pint` |
| PWA | `public/manifest.json`, `public/sw.js` (`lb-hub-v2`), `public/offline.html` | Offline queue in `resources/js/app.js` |

## 2. Hosting & deployment

**Primary target: a Docker Compose stack on a Hostinger VPS** (`compose.yml`, `Dockerfile`, `docker/`):

| Service | Image | Role |
|---|---|---|
| `app` | `roip-app:latest` (multi-stage: Node assets → PHP 8.4 FPM + Nginx under Supervisor) | Web |
| `queue` | same image | `php artisan queue:work --tries=3 --timeout=660` |
| `scheduler` | same image | `schedule:run` loop every 60 s |
| `db` | `mysql:8.4` | Primary database |

Shared hosting (cPanel) and bare VPS (Nginx + PHP-FPM) are also documented in [OPERATIONS.md](OPERATIONS.md). Whether they're still supported is an open question (assessment Q13).

**Not Vercel.** This is a stateful PHP app with a queue worker, a scheduler and local backup files. It doesn't fit Vercel's hosting model, so there's no reason to move it.

### Environments

| File | Purpose |
|---|---|
| `.env.example` | Production-flavoured template (MySQL, Redis cache, SMTP) |
| `.env.production.example` | Alternate prod template. ⚠️ Says `DB_CONNECTION=sqlite` and `SESSION_ENCRYPT=false`, which conflicts with the Docker/MySQL docs. |
| `docker/.env.docker.example` | Compose stack template |
| `.env` (local, git-ignored) | Local dev: SQLite, `CACHE_STORE=database`, `MAIL_MAILER=log`, `APP_ENV=local` |

### Local development
```bash
composer install && npm install
cp .env.example .env   # then switch to sqlite / log mailer for local
php artisan key:generate && php artisan migrate && php artisan db:seed
composer run dev       # Laravel :8002, queue listener, pail logs, Vite :5173
```
`db:seed` creates no users on purpose. Register through the UI; with `MAIL_MAILER=log` the verification code is written to `storage/logs/laravel.log`.

## 3. Integrations

| Integration | Used for | Config |
|---|---|---|
| Google OAuth | Social login | `GOOGLE_CLIENT_ID/SECRET/REDIRECT_URL` |
| Facebook OAuth | Social login | `FACEBOOK_CLIENT_ID/SECRET/REDIRECT_URL` |
| SMTP (Mailgun in example) | Verification codes, notifications, weekly reminder | `MAIL_*` |
| Google Analytics (gtag) | Page analytics on guest and app layouts | `partials/google-tag.blade.php` |
| AWS S3 (optional) | Report export disk (`EXPORT_DISK=s3`) and intended backup target | `AWS_*`. Blank by default. |
| Google Fonts / Bunny Fonts | Plus Jakarta Sans (app), Figtree (guest) | CDN |
| jsDelivr | Chart.js | CDN |
| Google Drive (convention only) | Media stored as share links in `url`-style fields instead of uploads | See [OPERATIONS.md](OPERATIONS.md#google-drive-integration-link-based-media) |

## 4. Scheduled jobs (`routes/console.php`)

| When | Command | Purpose |
|---|---|---|
| Daily 02:00 | `backup:database --type=daily` | Keeps 30 |
| Sunday 03:00 | `backup:database --type=weekly` | Keeps 12 |
| Monday 08:00 | `outreach:weekly-reminder` | Emails a nudge to report outreach |

Other artisan commands: `backup:database --type=manual`, `outreach:delete-user-reports`, and `db:migrate-to-mysql` (a one-off SQLite → MySQL migration helper).

## 5. Constraints

- **Server-rendered first.** Keep JS small and framework-light (Alpine + browser APIs). No SPA.
- **Portable SQL.** Analytics must run on both SQLite (tests) and MySQL (prod). Use the query builder and avoid MySQL-only functions.
- **Role slug quirk.** `Role::PARTNER_ADMIN` maps to the persisted name `ngo_admin`. Don't rename it without a data migration.
- **State scoping rule.** Outreach state = `COALESCE(report_state_id, locations.state_id)`. The legacy fallback matters for rows created before 2026-02-24.
- **Offline sync is JSON-only by contract.** The client refuses file fields. The server does not yet enforce this (see [06](06-Implementation-Plan.md)).
- **Idempotency.** Every outreach submission carries a UUID `idempotency_key`. Duplicates return the existing row. A key reused by a different user is rejected.
- **Seeders must stay production-safe.** `DatabaseSeeder` never creates users. `StateSeeder` is idempotent (`updateOrCreate`).

## 6. Non-functional requirements

### Security (current state)
- ✅ Hashed OTP email verification with expiry and attempts; `throttle:6,1` on verify and `throttle:2,1` on resend.
- ✅ Login rate-limited in `LoginRequest` (5 attempts per email+IP).
- ✅ Rate limits: outreach store `30/h`, offline sync `60/h`, exports `10/h`, API `120/min/user`.
- ✅ Social-link takeover defence: linking a provider to an existing email requires that account's password.
- ✅ Data management gated by the `manage-data` Gate, which checks the **actual** super-admin role (ignores View As).
- ✅ Role-escalation guard: actors can only assign or edit roles within `assignableRoleIds`.
- ✅ Backups pass MySQL credentials through a `--defaults-extra-file` (`App\Support\MysqlClientCredentials`), not on the command line.
- ⚠️ Open: export download not bound to the requester; `verified` only on `/dashboard`; `trustProxies('*')`; no Nginx security headers/HSTS; Chart.js from a CDN without SRI; password hashes captured in audit snapshots; default password `password` on imported users. Full list: [06 Part B — Roadmap](06-Implementation-Plan.md#part-b--roadmap-pending-work-in-priority-order).

### Performance
- Composite indexes on `outreach_sessions`: `(initiative_id, created_at)`, `(report_state_id, created_at)`, `(user_id, created_at)`.
- Dashboard stats cached for 5–10 minutes. The observer invalidates them on outreach changes.
- Analytics is uncached and runs about 12 aggregate queries per page. The time series is grouped in SQL by day. Caching is still needed at scale.
- PHP-FPM `pm.max_children` is not tuned (image default).

### Reliability & data
- Soft deletes on `initiatives` and `outreach_sessions`.
- The `Auditable` trait logs create/update/delete on `User`, `Initiative` and `OutreachSession` to `audit_logs`.
- Backups go to local disk only (`storage/app/backups/`). There is no off-host copy and no documented restore drill.
- Health endpoint: `/up` (Laravel default). It isn't wired into the Compose healthcheck.

### Privacy
- Stores PII: name, email, phone, address, state of residence and church affiliation.
- GA runs on authenticated pages with no consent flow.
- Exports include registrant PII for every role that can export.

### Accessibility / devices
- Mobile-first PWA with portrait orientation. Installable, with shortcuts to "Record Outreach" and "My History".
- See the accessibility notes in [04](04-UI-UX-Design-Brief.md#6-accessibility).

## 7. Testing

```bash
composer test                 # config:clear + full suite
php artisan test --filter=RbacBoundaryTest
```
Coverage areas: auth (login, register, OTP verification, password reset/confirm/update), RBAC boundaries, role escalation, data-management authorization, dashboard scoping (state/partner), offline sync API contract, web idempotency, location normalisation, analytics query and time series, report export, initiative report visibility, ZIP export, backup job dispatch, state seeder idempotency, SEO, and MySQL credential files. There are no JS tests, and factories exist only for `User`.
