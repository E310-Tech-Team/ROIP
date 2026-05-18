# Claude Project Guide

## Project Overview

This repository is **Light Bearers Hub (ROIP)**, a ministry outreach tracking system for recording, syncing, analyzing, and reporting outreach activity.

Core product areas:

- Authenticated dashboards for different user roles.
- Outreach session creation, history, deletion, offline queueing, and API sync.
- Initiative management with assignable users and custom outreach fields.
- RBAC for super admins, initiative admins, state coordinators, light bearers, and partner admins.
- Analytics and reports for attendance, souls saved, rededications, states, RCCG metadata, users, initiatives, and exports.
- Data management for backups, imports, exports, and diagnostics.
- PWA support through `public/manifest.json`, `public/sw.js`, and offline queue logic in `resources/js/app.js`.

## Stack

- **Backend:** Laravel 12, PHP 8.2+
- **Auth:** Laravel Breeze-style auth, email verification, social login via Laravel Socialite
- **API Auth:** Laravel Sanctum
- **Frontend:** Blade, Tailwind CSS 3, Alpine.js, Chart.js
- **Build Tooling:** Vite 7, PostCSS, npm
- **PDF:** `barryvdh/laravel-dompdf`
- **Queue / Jobs:** Laravel queue tables and workers
- **Database:** MySQL in Docker/production, Laravel migrations and seeders
- **Testing:** PHPUnit 11 through `php artisan test`
- **Deployment:** Docker, Nginx, PHP-FPM, Supervisor, MySQL 8.4

## Important Commands

Use these from the project root.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

Development:

```bash
composer run dev
```

This starts Laravel on port `8002`, a queue listener, Laravel Pail logs, and Vite on port `5173`.

Build frontend assets:

```bash
npm run build
```

Run tests:

```bash
composer test
php artisan test
php artisan test --filter=ReportExportTest
```

Format PHP:

```bash
./vendor/bin/pint
```

Local network/PWA testing without Vite:

```bash
rm -f public/hot
npm run build
php artisan serve --host 0.0.0.0 --port 8002
```

## Code Map

- `routes/web.php` defines Blade web routes for dashboards, initiatives, outreach, analytics, reports, users, data management, profile, notifications, impersonation, SEO, and auth.
- `routes/api.php` defines `/api/v1` Sanctum-protected endpoints for the user profile, initiatives, outreach, offline sync, and dashboard stats.
- `app/Http/Controllers` contains web controllers.
- `app/Http/Controllers/Api/V1` contains API controllers.
- `app/Http/Requests` contains validation rules for forms and API sync payloads.
- `app/Models` contains Eloquent models for users, roles, initiatives, outreach sessions, locations, states, RCCG directory data, partners, permissions, saved filters, audit logs, and verification codes.
- `app/Policies` contains authorization rules. Check these before changing access behavior.
- `app/Services` contains business logic, especially outreach creation, state resolution, email verification codes, and analytics queries.
- `app/Services/Analytics/OutreachAnalyticsQuery.php` centralizes analytics filtering and role-aware query scoping.
- `resources/views` contains Blade pages, layouts, components, auth views, dashboards, reports, analytics, outreach, users, initiatives, and data management screens.
- `resources/js/app.js` initializes Alpine and implements offline outreach queue/sync behavior.
- `resources/css/app.css` imports Tailwind and small shared component/animation styles.
- `database/migrations` defines schema.
- `database/seeders` defines baseline roles, permissions, states, RCCG directory data, and app seed data.
- `tests/Feature` and `tests/Unit` cover auth, RBAC, analytics, reports, offline API sync, SEO, admin actions, and user management.
- `docs/GUIDE.md`, `docs/OPERATIONS.md`, and `docs/HOSTINGER_VPS_DOCKER.md` contain project documentation and ops notes.

## Domain Rules To Preserve

- Users must verify email before accessing `/dashboard`.
- Role constants live in `App\Models\Role`.
- `Role::PARTNER_ADMIN` currently maps to the persisted role name `ngo_admin`; do not rename casually.
- Super admins can use `view_as_role` session behavior through `User::hasRole()`.
- State coordinator scope should use `report_state_id` when available and fall back to `locations.state_id` for legacy outreach rows.
- Initiative admins are scoped to their assigned initiatives.
- Light bearers generally see and manage their own outreach submissions.
- Outreach submissions support idempotency keys; duplicate keys must not create duplicate records.
- File custom fields are stored through the public disk in `OutreachSessionService`.
- Offline sync intentionally rejects file uploads and retries queued JSON submissions only.
- Analytics uses the query builder, not Eloquent, for predictable joins and aggregation.
- Public SEO routes exist for `/sitemap.xml` and `/robots.txt`; authenticated app routes should remain disallowed in robots output.

## Editing Guidelines

- Follow Laravel conventions already present in the codebase: controllers stay thin when a service already owns the business logic.
- Put validation in `FormRequest` classes when the payload is non-trivial.
- Use policies and role-scoped queries for authorization; do not rely only on hidden UI elements.
- Keep analytics/report filtering consistent with `OutreachAnalyticsQuery`.
- When changing outreach creation or sync behavior, update both web and API/offline paths if the behavior should match.
- When changing role behavior, inspect `User::hasRole()`, policies, controllers, seeders, and tests together.
- Keep Blade UI changes consistent with existing Tailwind utility patterns and shared components in `resources/views/components`.
- Keep JavaScript small and framework-light; this app uses Alpine and plain browser APIs, not a SPA framework.
- Prefer migrations over direct schema assumptions.
- Do not modify generated/vendor directories: `vendor`, `node_modules`, `storage/framework/views`, build output, or logs.
- Avoid unrelated refactors while fixing a focused issue.

## Testing Expectations

Run the smallest useful test first, then broaden when the change touches shared behavior.

- Auth or verification changes: `php artisan test --filter=Auth`
- RBAC/policy changes: `php artisan test --filter=RbacBoundaryTest` and relevant feature tests
- Outreach creation/admin changes: `php artisan test --filter=OutreachAdminActionsTest`
- Offline/API sync changes: `php artisan test --filter=OfflineSyncApiContractTest`
- Reports/export changes: `php artisan test --filter=ReportExportTest`
- Analytics changes: `php artisan test --filter=OutreachAnalyticsQueryTest`
- User filters/management: `php artisan test --filter=UserManagementFiltersTest`
- SEO changes: `php artisan test --filter=SeoInfrastructureTest`
- Before handoff on broad changes: `composer test` and `npm run build`

## Suggested Claude Skills For This Project

Use these skill modes when editing this repo:

- **Laravel backend engineer:** For controllers, routes, services, requests, policies, models, migrations, queues, notifications, and jobs.
- **Laravel testing specialist:** For PHPUnit feature/unit tests, factories, database assertions, auth flows, Sanctum API tests, and regression coverage.
- **RBAC/security reviewer:** For role checks, policies, impersonation, data scoping, exports, API access, rate limits, and email verification boundaries.
- **Blade/Tailwind UI editor:** For dashboard, report, form, and layout changes in `resources/views` using existing components and brand colors.
- **PWA/offline sync engineer:** For `resources/js/app.js`, `public/sw.js`, manifest behavior, queued outreach sync, retry/idempotency behavior, and mobile testing.
- **Analytics/reporting engineer:** For `OutreachAnalyticsQuery`, `ReportController`, exports, charts, saved filters, and aggregate query changes.
- **Database migration specialist:** For schema changes, indexes, seeders, state/RCCG directory data, and safe backfills.
- **Docker/ops engineer:** For `Dockerfile`, `compose.yml`, Nginx/PHP config, scheduler, queue workers, backups, and deployment docs.

When a task is unclear, inspect the relevant routes, controller, request, service, policy, model, view, and test before editing. Prefer a small, verified patch over broad restructuring.
