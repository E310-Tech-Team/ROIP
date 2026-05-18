# Light Bearers Hub (ROIP) — Project Assessment

Date: 2026-05-12
Scope: read-only inspection. No source files modified.
Citation style: `path/to/file:LINE` relative to the project root.

---

## Executive summary

Light Bearers Hub (ROIP) is a Laravel 12 / PHP 8.2+ ministry outreach tracking app with PWA support, role-based dashboards, offline submission queueing, a Sanctum-backed API surface, analytics/reporting with PDF/CSV exports, and an admin data-management workflow. The codebase is reasonably small, well-organized, and reflects mature Laravel conventions: services own creation logic, a dedicated `OutreachAnalyticsQuery` centralizes analytics scoping, FormRequests drive validation, soft deletes are used for the two most-mutating entities, an `Auditable` trait records create/update/delete on key models, and the schema picked up sensible composite indexes for analytics queries (`2026_03_15_000003_create_state_aliases_and_add_composite_indexes.php`). Test coverage is broad across auth, RBAC boundaries, offline-sync contract, reports, and analytics scoping.

That said, several production-grade gaps exist in **authorization breadth, data scoping for the `partner_admin` (a.k.a. `ngo_admin`) role, audit trail completeness, secret handling in backups, idempotency uniqueness, and seed determinism**. The `partner_admin` role currently sees global analytics and reports (no partner-scoped filter), the dashboard for partner-admin is dispatched to the unscoped super-admin view (`app/Http/Controllers/DashboardController.php:21-22`), and the report-export download is keyed only by an unbound UUID token (`app/Http/Controllers/ReportController.php:62-84`). `DataManagementController` and `DataImportController` gate on `UserPolicy::viewAny`, which permits `state_coordinator` — so coordinators can trigger full-DB backups, exports, and pre-verified user imports with a default password `password` (`app/Http/Controllers/DataImportController.php:287-294`). Several routes that should require `verified` only have `auth`, and a `verified` super-admin viewing-as a sub-role inherits scoping bugs because `User::hasRole()` is shadowed only for the actor's own id (`app/Models/User.php:118-139`).

The offline submission flow is functional and well-aligned with CLAUDE.md's stated contract (file uploads rejected client-side, retries capped, queue persisted in `localStorage`), but the **server does not enforce JSON-only on the sync routes** (`resources/js/app.js:51-64` vs `routes/web.php:70-72`), and the `idempotency_key` column has a **global** unique constraint rather than `(user_id, idempotency_key)` (`2026_03_15_000002_add_idempotency_key_to_outreach_sessions.php:15`).

The deployment stack is functional but ships with a few hazards: backups put the MySQL password on the command line (`app/Console/Commands/BackupDatabase.php:48-50` and `DataManagementController.php:241-244`), there is no `redis` PHP extension in the Docker image despite `.env.example:48` defaulting `CACHE_STORE=redis`, `pm.max_children` is unset (PHP-FPM ships at ~5 workers), no HTTPS / security headers are configured at the Nginx layer, and Chart.js is loaded from jsDelivr without SRI on the authenticated analytics page.

The top three priorities I would recommend tackling first:

1. Tighten authorization on `partner_admin`, `state_coordinator`, and the report-download endpoint; rationalize `User::hasRole()` and the three different state-scoping queries.
2. Make the offline sync server-side as strict as the documentation claims (reject non-JSON, per-user idempotency uniqueness, file-field validation).
3. Lock down the data-management surface (super-admin only; redact backup secrets; encrypt or off-site copy backups; audit-log every backup/export/import/impersonation).

The rest of this document maps these and other findings to concrete files and lines, separates severity, and ranks remediation by impact and effort.

---

## Project map

### Top-level layout

- `app/Http/Controllers/` — 15 web controllers (Dashboard, Outreach, Initiative, Analytics, Report, FilterPreset, DataManagement, DataImport, Profile, User, Notification, Impersonation, AdminStateDiagnostic, plus the `Auth/*` group) and 4 API V1 controllers (Initiative, Outreach, Stats, SyncOutreach).
- `app/Http/Requests/` — `StoreOutreachSessionRequest`, `SyncOfflineOutreachRequest`, `ProfileUpdateRequest`, `Auth/LoginRequest`. Registration does inline validation in `RegisteredUserController.php:41-122` rather than a FormRequest.
- `app/Http/Middleware/` — `ForceJsonResponse`, `NoCacheHtmlResponse`.
- `app/Models/` — `User`, `Role`, `Permission`, `Partner`, `Initiative`, `Location`, `OutreachSession`, `State`, `RccgRegion`, `RccgProvince`, `AuditLog`, `SavedFilter`, `EmailVerificationCode`. No model for `state_aliases` (raw DB access via `StateResolver` only).
- `app/Policies/` — `OutreachSessionPolicy`, `InitiativePolicy`, `UserPolicy`. Auto-discovered (no manual registration in `AppServiceProvider`).
- `app/Services/` — `OutreachSessionService`, `StateResolver`, `EmailVerificationCodeService`, `Analytics/OutreachAnalyticsQuery`.
- `app/Traits/Auditable.php` — wires create/update/delete events on the models that include it (`User`, `Initiative`, `OutreachSession`).
- `app/Observers/OutreachSessionObserver.php` — cache invalidation + milestone/notification side effects on create/update/delete/restore/forceDelete.
- `app/Console/Commands/` — `BackupDatabase`, `DeleteUserOutreachReports`, plus the scheduler in `routes/console.php`.
- `app/Jobs/GenerateReportExport.php` — queued PDF/CSV generation.
- `routes/web.php`, `routes/api.php`, `routes/auth.php`, `routes/console.php`.
- `database/migrations/` — 27 migrations covering users, RBAC, initiatives, locations, outreach, RCCG directory, social fields, idempotency key, report_state_id, soft deletes, composite indexes, audit logs, saved filters, sessions, password tokens, personal access tokens, notifications, jobs/cache.
- `database/seeders/` — `RoleSeeder`, `PermissionSeeder`, `RccgDirectorySeeder`, `StateSeeder`, plus the CSV `database/seeders/data/rccg_directories.csv` (~471 rows).
- `database/factories/` — only `UserFactory.php`. No factories for any other model.
- `resources/views/` — Blade for auth, dashboards-per-role, outreach, initiatives, analytics, reports, users, data-management, notifications, profile, sitemap, welcome. Components: `sidebar`, `top-nav`, `multi-select`, the standard Breeze inputs.
- `resources/js/app.js` — Alpine init + offline queue. `resources/js/bootstrap.js` — axios bootstrap.
- `resources/css/app.css` — Tailwind layers + small animation styles.
- `public/sw.js` — service worker (`lb-hub-v2`).
- `public/manifest.json` — PWA manifest (`start_url: /dashboard`).
- `tests/Feature/` — Auth (login/register/email-verification/password-update/reset/confirm), AdminAuthorization, RbacBoundary, OutreachAdminActions, OfflineSyncApiContract, ReportExport, UserManagementFilters, Profile, SeoInfrastructure, plus `DeleteUserOutreachReportsCommandTest`.
- `tests/Unit/` — only `OutreachAnalyticsQueryTest.php` plus the stock Example.
- `docker/` — `entrypoint.sh`, `nginx/*`, `php/*`, `supervisor/supervisord.conf`. `Dockerfile` is multi-stage (node assets + PHP 8.4 FPM).
- `docs/` — `GUIDE.md`, `OPERATIONS.md`, `HOSTINGER_VPS_DOCKER.md`, `PROJECT_PRESENTATION_PLAYBOOK.md`.

### Route map (highlights)

Public (`routes/web.php`):
- `GET /` `home`, `GET /sitemap.xml` `sitemap`, `GET /robots.txt` `robots`.
- `GET /auth/{provider}`, `GET /auth/{provider}/callback` — `SocialAuthController` (Google, Facebook). No throttle middleware.
- `GET|POST /auth/link/confirm` — `SocialLinkConfirmController`.

Authenticated (`routes/web.php`, `auth` group):
- `/dashboard` — **the only route with `verified`** (`web.php:56-58`).
- `/initiatives` (resource), `/outreach/{start,create,store,history,offline-sync,{outreach},destroy}`, `/analytics`, `/users` (resource), `/admin/state-diagnostics{,/backfill}`, `/impersonation` start/stop, `/reports{,/export/pdf,/export/csv,/export/download/{token}/{format},/initiative/{id}}`, `/data-management/*`, `/data-management/import/*`, `/filter-presets`, `/profile`, `/notifications`.

Auth (`routes/auth.php`):
- `guest` group: `register`, `login` (POST has no `throttle:` on the route — rate-limiting is via `LoginRequest::ensureIsNotRateLimited` 5 attempts keyed `lower(email)|ip`), `forgot-password`, `reset-password`.
- `auth` group: `verify-email` GET, POST (`throttle:6,1`), `email/verification-notification` (`throttle:2,1`), `confirm-password`, `password.update`, `logout`.

API (`routes/api.php`, `auth:sanctum + throttle:api`):
- `GET /api/v1/user`, `GET|POST|GET-by-id /api/v1/initiatives` (only `index,show`), `GET|POST|GET-by-id /api/v1/outreach` (only `index,store,show`), `POST /api/v1/outreach/sync` (`throttle:60,60`), `GET /api/v1/stats/dashboard`.
- No `/api/v1/login` / token-issue endpoint exists. `createToken` is not invoked anywhere in `app/`.

---

## Strengths

- **Clear domain boundaries.** Controllers stay thin and delegate to `OutreachSessionService` and `OutreachAnalyticsQuery`. Form validation lives in FormRequest classes for non-trivial inputs.
- **Centralized analytics scoping.** `OutreachAnalyticsQuery::base()` (`app/Services/Analytics/OutreachAnalyticsQuery.php:34-46`) implements role-aware scoping in one place with parameter-bound `whereRaw` clauses and the `COALESCE(report_state_id, locations.state_id)` legacy-fallback rule. Filter inputs are whitelisted via `filtersFromRequest` (`:120-175`).
- **Solid composite indexes.** `outreach_sessions` has `(initiative_id, created_at)`, `(report_state_id, created_at)`, and `(user_id, created_at)` — all the right shapes for analytics and dashboards (`2026_01_16_234940_*` and `2026_03_15_000003_*`).
- **Soft deletes on the right tables.** `OutreachSession` and `Initiative` are soft-deletable; the analytics query and the report job both exclude `deleted_at IS NULL` rows.
- **Idempotent submissions at the service layer.** `OutreachSessionService::create` checks for an existing row keyed by `idempotency_key` before insert (`app/Services/OutreachSessionService.php:25-36`).
- **Layered rate limiting.** `LoginRequest::ensureIsNotRateLimited`, `throttle:api` (`AppServiceProvider.php:22-24`), `throttle:30,60` on outreach store, `throttle:60,60` on offline sync, `throttle:6,1` on verification submit. Reasonable defaults.
- **PWA hygiene.** `public/sw.js` is conservative: navigations are network-only with `/offline.html` fallback, non-GET requests bypass the cache entirely, dynamic cache only stores `status === 200 && type === 'basic'` static-asset responses. No risk of caching cross-user HTML.
- **Email verification via 6-digit OTP** with hashed code, 10-minute expiry, per-record attempts counter (`app/Services/EmailVerificationCodeService.php:18-69`).
- **State-coordinator scope can survive legacy outreach** via `COALESCE(report_state_id, locations.state_id)` everywhere `OutreachAnalyticsQuery` and `OutreachSessionPolicy::view` are used (`app/Policies/OutreachSessionPolicy.php:38`).
- **Social-login takeover defense** when an email already exists without a linked provider id: `SocialAuthController.php:55-74` punts to `social.confirm-link` which requires the user's password.
- **Robots/sitemap are correctly partitioned.** Authenticated paths are explicitly disallowed in `routes/web.php:26-54`; only `/` is sitemapped. `SeoInfrastructureTest.php` asserts this.
- **Audit trail wired into the three most-mutating models.** `User`, `Initiative`, `OutreachSession` use `Auditable` (each model line 11 or 17), capturing IP and User-Agent and writing JSON old/new values.
- **Tests assert the things that matter most operationally.** `RbacBoundaryTest`, `OfflineSyncApiContractTest`, `OutreachAnalyticsQueryTest`, `ReportExportTest` cover role boundaries and the contract.

---

## Risks and issues, grouped by severity

### Critical

1. **`DataManagementController` and `DataImportController` are gated by `UserPolicy::viewAny`, which permits `state_coordinator`.** Coordinators can trigger global DB backups (`DataManagementController.php:269-271`), download backup files (`:256`), export the entire database as CSV (`:39, 51-79`) or `mysqldump` (`:218-252`), and run imports. Worst case: a coordinator imports a CSV that creates pre-verified users with a fixed default password `password` (`DataImportController.php:287-294`). Gate path is `UserPolicy.php:14-18` (returns true for SUPER_ADMIN OR STATE_COORDINATOR).
2. **`partner_admin` (`ngo_admin`) is shown unscoped analytics, reports, and dashboard.** `OutreachAnalyticsQuery::base()` lacks any partner filter (`app/Services/Analytics/OutreachAnalyticsQuery.php:34-46` only handles state_coordinator and initiative_admin). `ReportController::buildQuery` likewise (`ReportController.php:135-204`). `DashboardController.php:21-22` dispatches partner_admin to `superAdminDashboard()`, which returns global sums and caches them under the shared key `dashboard_stats_super_admin`. `Api/V1/StatsController.php:24-25, 55-65` does the same for the API. The dashboard view `dashboard.ngo_admin` is dead code.
3. **Report-export download IDOR.** `ReportController::downloadExport($token, $format)` (`ReportController.php:62-84`) validates only that `Str::isUuid($token)` and the format is whitelisted. There is no binding to `Auth::id()` — any authenticated user who knows or guesses a UUID can fetch any export. UUID v4 is hard to guess, but logs / referrer headers / inadvertent sharing will leak it.
4. **MySQL password on the command line in `mysqldump` invocations.** `BackupDatabase.php:48-50` and `DataManagementController.php:241-244` build `"-p" . escapeshellarg($password)`. Visible in `/proc/*/cmdline` / `ps -ef` to any local user on the host. Standard mitigation is `MYSQL_PWD` env var or `--defaults-extra-file`.
5. **`StateSeeder` is not idempotent.** Uses `State::create(...)` (`database/seeders/StateSeeder.php:54`), and the `states` table has no unique constraint on `name` or `code` (`2026_01_10_065117_create_states_table.php:11-16`). Re-running the seeder against a populated DB will silently duplicate every state row. Production re-seed hazard.
6. **`OutreachSession` `idempotency_key` is GLOBAL unique** (`2026_03_15_000002_add_idempotency_key_to_outreach_sessions.php:15`). A second user's client (intentionally or by accident) generating the same UUID will collide. The service's pre-check (`OutreachSessionService.php:25-36`) treats cross-user reuse as a validation error rather than acknowledging it as a different user's record. Recommended: `unique(user_id, idempotency_key)`.
7. **CSV injection in the data-management "Export All Data" CSVs.** `DataManagementController::exportAllCSV` (`:51-79`) builds rows with manual `implode(',', [...])` plus `str_replace('"','""', ...)` instead of `fputcsv`, and never neutralizes cells starting with `=+-@`. Excel will execute them as formulas. Newlines inside notes will also break CSV row structure. (The queued `GenerateReportExport` job uses `fputcsv`, so it is not affected — but it still does not neutralize leading meta-characters.)

### High

8. **Privilege escalation via `UserController::update`.** Self-edit is permitted by `UserPolicy::update` (`app/Policies/UserPolicy.php:54-68`). The controller validates `role_id` against `exists:roles,id` (`UserController.php:130`) but does **not** prevent a non-super user from changing their own `role_id`. A `state_coordinator` who can edit themselves can promote to `super_admin`. The intended self-edit path is `ProfileController`.
9. **Inconsistent state-coordinator scoping across the codebase.**
   - Policy: `COALESCE(report_state_id, locations.state_id)` (`OutreachSessionPolicy.php:38`).
   - Outreach index controllers: `report_state_id == $user->state_id` only (`OutreachSessionController.php:39`, `Api/V1/OutreachController.php:30`).
   - Dashboard: `whereHas('location', state_id == ...)` (`DashboardController.php:62-67`).
   - Analytics: `COALESCE(report_state_id, locations.state_id)`.
   - Report builder: `report_state_id == user->state_id` only (`ReportController.php:139-144`).
   Result: coordinators see different row counts on each page for the same underlying data; legacy rows with NULL `report_state_id` show in some views and not others.
10. **Offline sync server contract weaker than documented.** CLAUDE.md says "Offline sync intentionally rejects file uploads…". The client refuses (`resources/js/app.js:51-64`), but the server endpoints accept multipart and would happily store files via `OutreachSessionService::resolveAnswers` (`app/Services/OutreachSessionService.php:104-122`). Recommend `abort_if(!$request->isJson(), 415)` on `SyncOutreachController` and the web `outreach.sync-offline` handler.
11. **`User::role_id` is in `$fillable`** (`app/Models/User.php:24-48`). Any `User::create($request->all())` / `$user->fill($request->all())` would let the client set any role. Today nothing exposes that directly, but combined with finding #8 above it's a near miss.
12. **Default password `password` on imported users** (`DataImportController.php:287-294`). Combined with #1, this enables silent account provisioning. Even with super-admin-only gating, the password should be a random secret with a forced reset on first login (or invitation token).
13. **`UserController` and `InitiativeController` register resource routes but don't implement `show`/`destroy`.** Hitting `DELETE /users/{user}` or `DELETE /initiatives/{init}` throws `BadMethodCallException` → 500. Use `Route::resource(..., ['except' => ['show','destroy']])` or implement.
14. **Backups stored only on local disk, unencrypted, no off-host copy** (`storage/app/backups/`). `AWS_BUCKET` is blank in env examples. A host compromise hands over hashed passwords, emails, phone numbers, PII for all users. Restore procedure is undocumented.
15. **Audit log gaps.** Impersonation start/stop only `Log::info(...)` (`ImpersonationController.php:29-32, 48-51`). Exports, imports, backup downloads, saved-filter changes, state backfills (`AdminStateDiagnosticController::backfill` uses `saveQuietly` → no model events), and `Auditable::restored`/`forceDeleted` are not captured.
16. **`SavedFilter::filters` is unvalidated JSON.** `FilterPresetController::store` (`:11-36`) does not validate keys/values or cap size. `load($id)` (`:72-83`) allows any auth user to fetch `is_shared = true` rows. No CSRF concern (web group), but a malicious filter blob could be a stored-XSS sink if any front-end ever interpolates the JSON unsafely.
17. **`Auth::login` happens before email verification** (`RegisteredUserController.php:119`). The only gate is `verified` middleware on `/dashboard`. Unverified users can still hit `outreach/*`, `analytics`, `users`, `reports`, `data-management`, `filter-presets`, `notifications`, `profile` — none of those have `verified`. They can change email, phone, address, etc. The intent (gate only `/dashboard`) is unusual for a production app where data integrity matters.
18. **`Auditable` trait persists hashed-password snapshots.** On `User` `created`/`updated`, the trait writes `getAttributes()` / `getChanges()` JSON which includes the hash and the `remember_token`. A leak of `audit_logs` (which lacks retention) reveals bcrypt hashes.
19. **`trustProxies(at: '*')`** in `bootstrap/app.php:18-24`. Any upstream can spoof `X-Forwarded-For`. Restrict to your known Nginx/Caddy IPs in production.

### Medium

20. **No throttle on `/login`, `/register`, `/forgot-password`, `/auth/{provider}` routes.** `LoginRequest` enforces 5 attempts keyed on `lower(email)|ip`; an attacker varying email per request is not slowed by per-IP throttling. Add explicit `throttle:` middleware on these routes.
21. **`AnalyticsController` is uncached and synchronous.** `timeSeries` (`AnalyticsController.php:178-226`) pulls every row in the date range into PHP for bucketing rather than `GROUP BY` at SQL. About a dozen aggregate queries per page load. Will OOM at scale. No `Cache::remember`.
22. **`DataManagementController::exportAllCSV` loads everything into memory.** `OutreachSession::with([5 relations])->get()` (`:83-89`) plus the other tables — single shot, no chunking, no streaming.
23. **`DataImportController::execute` is partially transactional.** Outer fatal triggers rollback, but inner row exceptions are caught and counted, so a partial import always commits (`:80-103`). No idempotency, no undo. Inserts `State` and `Location` rows with placeholder `name => 'Unknown'` when fields are missing (`:247-260`), polluting reference tables.
24. **Import session storage** stores the parsed CSV in the session (`DataImportController.php:44`). Up to ~10MB can land in a DB-backed session row.
25. **`canViewInitiative` defaults to true for non-super, non-initiative-admin roles** (`ReportController.php:126-133`). Light bearers and partner admins can open any initiative's report aggregate page.
26. **Filter inputs to `AnalyticsController` and `ReportController` are partially un-scoped against role.** Coordinator-supplied `user_id` filter isn't intersected with the coordinator's scope; rows are constrained by the role scope so leakage is bounded, but the filter still allows enumeration.
27. **Analytics `base()` does not enforce light-bearer self-scope.** Controller-level abort handles today's surface (`AnalyticsController.php:24-29`), but adding a route that admits light bearers would expose all data.
28. **`personal_access_tokens` migration exists but no path issues tokens.** Either ship a `/api/v1/login` (with throttling and abilities/scopes) or remove the migration + `HasApiTokens` to reduce attack surface. `sanctum.php:50 'expiration' => null` means tokens never expire if/when issued.
29. **PHP-FPM `pm.max_children`** is unset (Docker uses image default ~5). A slow analytics/export will saturate FPM and stall the site.
30. **No `redis` PHP extension** in `Dockerfile:37-47` despite `.env.example:48` defaulting `CACHE_STORE=redis`. Operators must override env in compose `.env`.
31. **Chart.js from jsDelivr without SRI** on the authenticated analytics page (`resources/views/analytics/index.blade.php:554`). Supply-chain risk.
32. **No HSTS or security headers** at the Nginx layer (`docker/nginx/site.conf:1-25`). Add `X-Frame-Options`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, ideally a baseline CSP (will be intrusive given existing inline scripts).
33. **`SESSION_ENCRYPT=true` in `.env.example:37` but `=false` in `.env.production.example:32`.** Inconsistent.
34. **`.env.production.example:20`** sets `DB_CONNECTION=sqlite`, inconsistent with the MySQL-centric production docs and Docker compose stack.
35. **No healthcheck for the `app` service** in `compose.yml`. The Laravel `/up` health endpoint exists (`bootstrap/app.php:15`) but isn't wired into Docker's healthcheck.
36. **PWA `start_url: /dashboard`** (`public/manifest.json:5`). Installed app launches into a redirect chain for logged-out users.
37. **Mobile sidebar FAB and PWA install banner overlap** (both at `bottom-4 right-4`, `resources/views/components/sidebar.blade.php:136` and the inline banner in `resources/views/layouts/app.blade.php:141-204`).
38. **Inline `<script>` everywhere** (layouts, analytics, outreach index, register, offline.html). Hard to migrate to a strict CSP without nonces.
39. **Google Analytics on authenticated pages** (`resources/views/partials/google-tag.blade.php:2-9` referenced in `layouts/app.blade.php:41` and the guest layout). PII-bearing URLs are sent to GA; no consent flow.
40. **`OutreachSessionObserver` sends notifications synchronously** when a `BigOutreachAlert` is triggered (`app/Observers/OutreachSessionObserver.php`). If many super-admins exist and the notification class is not `ShouldQueue`, the create request lags.
41. **No retention/pruning of `audit_logs`, `failed_jobs`, `notifications`, `personal_access_tokens`.** No scheduled `queue:prune-failed` or audit purge job in `routes/console.php`.
42. **`new_location_state_id` not in the offline payload.** The web form requires it (`resources/views/outreach/create.blade.php:76`, `StoreOutreachSessionRequest.php` `required_with new_location_name`), but `resources/js/app.js:85-96` does not collect it. Offline submissions for a new location will fail validation server-side.
43. **`StoreOutreachSessionRequest` doesn't validate `answers.*` against the initiative's declared custom-field schema.** `answers: nullable|array` only (`app/Http/Requests/StoreOutreachSessionRequest.php:14-30`). File-type fields lack size/mime validation. Combined with files stored on the `public` disk (directly served via `/storage/...`), arbitrary file types reach the disk.
44. **State backfills are silent.** `AdminStateDiagnosticController::backfill` uses `saveQuietly` (`User.php:180`), so Auditable model events do not fire. Changes are visible only in app log.
45. **`PermissionSeeder` does not assign any permissions to `ngo_admin`.** If the codebase ever migrates from string `hasRole(...)` checks to `hasPermissionTo(...)`, partner admins will be permissionless.
46. **The `Auditable` trait does not listen on `restored` / `forceDeleted`.** Restore-after-soft-delete is invisible. Force-delete (e.g., `DeleteUserOutreachReports` artisan command) fires `deleted`, but `restored` events are dropped.
47. **The `users.state_id` column has no FK** to `states` and **no index** (`0001_01_01_000000_create_users_table.php:28`). `locations.state_id` likewise lacks a FK constraint (`2025_01_10_000002_create_locations_table.php:14`).
48. **`User::sendEmailVerificationNotification` resets the per-record attempts counter on each issuance**, because `EmailVerificationCodeService::createForUser` deletes prior records (`:20`). If "Resend code" route has no per-user throttle, brute-force resilience drops. The route `verification.send` has `throttle:2,1` (`routes/auth.php:48`), so the practical brute-force rate is bounded — but worth verifying.
49. **`StateResolver` cache key is global** and uses a 24h cache. After alias edits, `flushCache()` must be manual (`app/Services/StateResolver.php:56-59`).
50. **`OutreachAnalyticsQuery` joins use `COALESCE(...)` in WHERE clauses**, which prevents the `outreach_sessions.report_state_id` index from being used. Consider a generated column or one-time backfill of `report_state_id` from `locations.state_id` followed by `NOT NULL` enforcement.

### Low / quality / UX

51. Several Tailwind brand inconsistencies (e.g., `resources/views/components/text-input.blade.php` uses `focus:border-indigo-500` instead of `brand-primary`).
52. `multi-select.blade.php:1-108` lacks keyboard navigation, `aria-expanded`, `role="listbox"`. Hard-coded "Search initiatives..." placeholder even when reused for non-initiative selects.
53. The dashboard partner-admin view `dashboard.ngo_admin.blade.php` is dead code (`DashboardController.php:120-148` referenced but never called).
54. `resources/views/layouts/navigation.blade.php` appears unreferenced (the app uses sidebar+top-nav).
55. `resources/views/outreach/create.blade.php:27-34` shows a duplicate top-of-form error summary in addition to per-field errors.
56. No print stylesheet for `reports/pdf.blade.php`.
57. No `verified` middleware on `/profile` — debatable (lets users fix email typos pre-verify) but should be conscious.
58. `state_aliases` has no Eloquent model; only `StateResolver` touches it.
59. `entrypoint.sh` does not run `storage:link`, `config:cache`, `route:cache`, `view:cache`, or `optimize`. Operators must remember (`docs/HOSTINGER_VPS_DOCKER.md:91, 107`).
60. Supervisor logs supervisord itself to `/dev/null` (`docker/supervisor/supervisord.conf:3`). Nginx logs to its own files inside the container rather than `/dev/stdout` — container restarts lose them.
61. No factories beyond `UserFactory`. Tests must hand-construct `Initiative`, `Location`, `State`, etc.
62. `Initiative.status` is a string with no DB-level CHECK and no model enum cast.
63. `users.region` and `users.parish_name` (string) are legacy duplicates of the `rccg_region_id` / `rccg_province_id` FKs. No DB-level coupling.
64. CDN Chart.js, GA tag, inline scripts — collectively make introducing a strict CSP a multi-week project.
65. `phpunit.xml` has no coverage report block configured (running `--coverage` will work but produces no on-disk artifact).

---

## Missing tests

The current test suite is solid for happy-path role boundaries and the offline-sync contract. The most consequential gaps:

- **Social login flow** — `SocialAuthController::handleProviderCallback`, account-creation defaults, password-gated link confirmation (`SocialLinkConfirmController`). No assertion that an attacker registering an account with a victim's email cannot squat without verification, or that the social-link flow requires correct password.
- **Impersonation / view-as** — start/stop, role-allowlist enforcement (`super_admin` cannot view-as `super_admin`), session regeneration, and the actor's actual-role gating in `hasActualRole`.
- **`UserController::update` privilege escalation** — assert that a non-super user editing themselves cannot change `role_id`, `state_id`, or `partner_id`.
- **`partner_admin` data scoping** — once fixed: assert dashboard, analytics, reports, exports, and the API stats endpoint are scoped to `users.partner_id`.
- **`UserController::show` and `destroy`** — assert routes are either implemented or excluded (currently 500).
- **`InitiativeController::show` and `destroy`** — same.
- **Data management surface** — assert that `state_coordinator` is forbidden from `/data-management/*` and `/data-management/import/*`. Today the test suite asserts the inverse via `RbacBoundaryTest::test_light_bearer_cannot_access_user_management_or_data_management` but does not test coordinator.
- **Data import semantics** — preview/execute, FK creation behavior, duplicate-email skipping, default-password user creation (should be rejected once fixed), partial-success rollback semantics.
- **Data export semantics** — CSV escaping (special characters, leading `=+-@`, embedded newlines), ZIP composition, role gating.
- **Backup command** — `backup:database --type=manual` writes a file, retention drops oldest, secret not on command-line.
- **PDF generation** — `GenerateReportExport::handle` actually produces a valid PDF (currently only the queue dispatch is tested).
- **Idempotency edge cases** — per-user uniqueness (once fixed), concurrent submission race, key reuse across users.
- **Offline-sync server hardening** — assert non-JSON content types are rejected, assert file fields in `answers` are validated.
- **Custom field validation** — `select` whitelisting, `date_range` shape, `number` ranges, file size/mime.
- **Saved filters** — `FilterPresetController::store/load/setDefault/destroy`, IDOR on `is_shared` rows, blob-size limits.
- **State resolver edge cases** — unicode normalization, NBSP, "Lagos State" vs "Lagos", non-existent alias fallback.
- **Email verification brute force** — repeated `verification.send` does not silently reset the per-record attempts in a way that allows infinite retries.
- **Password reset & confirm-password** — existing coverage is good; add a test that confirms `email_verified_at` is reset when email changes (the controller does this; need a regression test).
- **`Auditable` trait** — model `restored` and `forceDeleted` events. (Currently no audit row for these.)
- **RCCG region/province consistency** — registration with `province` from a different `region` is rejected.
- **PWA service worker contract** — at minimum a unit test on `app.js`'s `buildOfflinePayload` shape (Jest/Vitest) and an assertion that file inputs cause the queue refuser to fire.
- **Health endpoint** — assert `/up` returns 200 (Laravel default).
- **Sanctum token issuance** — if added: scope check, expiration check, throttle on the issue endpoint.

---

## Improvement roadmap

### Quick wins (≤1 day each)

1. **Restrict data management to super-admin.** In `DataManagementController` and `DataImportController`, replace `authorize('viewAny', User::class)` with `abort_unless($request->user()->hasRole(Role::SUPER_ADMIN), 403)` (or a new policy method). Cite: `DataManagementController.php:20,39,256,269` and `DataImportController.php:19,26,51,68`.
2. **Bind report-export downloads to the requester.** Persist `user_id` alongside the token (or sign the URL using `URL::signedRoute`) and reject mismatches in `ReportController::downloadExport` (`:62-84`).
3. **Reject non-JSON on offline-sync endpoints.** Add `abort_unless($request->isJson(), 415)` at the top of `OutreachSessionController::syncOffline` (`:155-168`) and `SyncOutreachController::__invoke` (`:20-32`).
4. **Block role/state/partner mutations on self-edit in `UserController::update`** (`UserController.php:127-145`). Force self-edits through `ProfileController` only.
5. **Add `verified` middleware** to the `auth` group route closures for `outreach.*`, `analytics`, `users`, `reports`, `data-management`, `filter-presets`, `notifications`, and `profile`. Keep `verify-email` / `verification.send` outside.
6. **Throttle public endpoints.** Add `throttle:5,1` on `/login`, `throttle:5,1` on `/register`, `throttle:3,1` on `/forgot-password`, `throttle:10,1` on `/auth/{provider}` and `/auth/{provider}/callback`.
7. **Implement or exclude missing resource methods.**
   - `UserController`: `Route::resource('users', ..., ['except' => ['show','destroy']])` or implement both.
   - `InitiativeController`: same.
8. **Replace command-line MySQL password with `--defaults-extra-file` or `MYSQL_PWD` env var** in `BackupDatabase.php:48-50` and `DataManagementController.php:241-244`.
9. **Make `StateSeeder` idempotent.** Either add a `unique('name')` migration on `states` and switch the seeder to `firstOrCreate`, or change the seeder to `updateOrCreate` keyed on `name`.
10. **Persist impersonation start/stop to `audit_logs`** (action keys e.g. `impersonation.start`, `impersonation.stop`, with target role). Cite: `ImpersonationController.php:29-32, 48-51`.
11. **CSV-injection neutralization.** Prefix any cell starting with `=+-@` with `'` in `DataManagementController::exportAllCSV` (`:51-79`) and `GenerateReportExport::generateCsv` (`:80-161`).
12. **`SESSION_ENCRYPT=true` everywhere.** Align `.env.production.example:32` with `.env.example:37`. Likewise resolve the SQLite/MySQL conflict in `.env.production.example:20`.
13. **Add `pm.max_children`, `pm.start_servers`, `pm.min_spare_servers`, `pm.max_spare_servers`** in a `docker/php/fpm-pool.conf` and `COPY` it in the `Dockerfile`. Start with `pm = dynamic`, `pm.max_children = 30` and tune from there.
14. **Add Nginx security headers** in `docker/nginx/site.conf` (`X-Frame-Options DENY`, `X-Content-Type-Options nosniff`, `Referrer-Policy strict-origin-when-cross-origin`, `Permissions-Policy ...`, `server_tokens off`).
15. **Wire `app` healthcheck** in `compose.yml` to curl `http://127.0.0.1/up`.
16. **Add SRI to Chart.js** (`resources/views/analytics/index.blade.php:554`) or bundle it via Vite.
17. **Restrict trusted proxies** in `bootstrap/app.php:18-24` to your known Nginx/Caddy IPs.
18. **Add `unique('outreach_sessions', ['user_id','idempotency_key'])`** (after dropping the global unique). Migration: `Schema::table('outreach_sessions', fn($t) => $t->unique(['user_id','idempotency_key'], 'outreach_user_idem_unique'))` and adjust `OutreachSessionService::create`.
19. **Replace inline `Auth::login($user)` in `RegisteredUserController::store`** with `Auth::login(... )` only after the OTP gate, OR keep but add `verified` to the broader route set (item 5) so unverified users can't reach business pages.
20. **Add `new_location_state_id` to the offline JS payload** (`resources/js/app.js:85-96`).
21. **Add `verified` middleware to `/profile`** OR explicitly document the carve-out.
22. **Capture `idempotency_key` in `resources/js/app.js`** before queueing (`crypto.randomUUID()`), passing it in the POST body so server-side dedup is meaningful even for online resubmits.
23. **Centralize state-coordinator scope.** Add a `forStateCoordinator($query, User $user)` helper or scope on the `OutreachSession` model that always uses `COALESCE(report_state_id, locations.state_id)`, and call it from `OutreachSessionController`, `Api/V1/OutreachController`, `DashboardController`, and `ReportController`.
24. **Wire missing `Auditable` events.** Add `restored` and `forceDeleted` listeners to `app/Traits/Auditable.php`.
25. **Add scheduled `queue:prune-failed` and `audit_logs` retention** in `routes/console.php`.
26. **Add `auditable_user_id_index` and `auditable_created_at_index`** on `audit_logs`.

### Medium fixes (2-7 days)

1. **`partner_admin` scoping end-to-end.** Add a `partner_id` constraint to `OutreachAnalyticsQuery::base()` (`:34-46`), `ReportController::buildQuery` (`:135-204`), `DashboardController` (and its cache keys), and `Api/V1/StatsController`. Route partner_admin to a dedicated dashboard view (revive `dashboard.ngo_admin.blade.php` or create `dashboard.partner_admin.blade.php`) and add tests in `RbacBoundaryTest`.
2. **Treat `personal_access_tokens` deliberately.** Either add `/api/v1/login` returning a scoped token with `--expiration`, ability scopes, and rate limiting; or remove `HasApiTokens` from `User` and drop the migration to avoid carrying dead infrastructure. Document the SPA-cookie-only contract if you choose the latter.
3. **Custom-field validation pipeline.** Build out an `Initiative::custom_fields` schema validator and apply it via `StoreOutreachSessionRequest` / `SyncOfflineOutreachRequest`. Enforce `mimes`, `max` size, allowed extensions for file fields. Move uploaded files off the `public` disk to a `private` disk with signed-URL access.
4. **Offline submission UX hardening.** Wrap `submitQueuedItem` in `app.js` in `try/catch`, persist retry counts on each transient error, add exponential backoff (e.g. `min(2^retries * 30s, 1h)`), and add a per-item permanent-failure UI list (lets users export and retry manually). Add an in-app "retry now" button.
5. **Audit & lock down `data-management/import`.** Make execution super-admin only, replace default-password user creation with an invitation token sent by email, return import results JSON with per-row diagnostics, persist an `AuditLog` row for each import event capturing the upload filename, size, hash, and row count.
6. **Backups to off-host storage with restore docs.** Add S3 or rsync target, encryption at rest, and a documented restore runbook in `docs/OPERATIONS.md`. Schedule a weekly restore test against a staging DB.
7. **Bundle Chart.js + add CSP.** Move Chart.js into Vite bundling, eliminate inline `<script>` blocks (move them to component files or Vite-built entrypoints), and add a baseline CSP via a middleware with nonces.
8. **Cache analytics responses.** Wrap each aggregate query in `Cache::remember($key, 60, fn() => $query->get())` keyed on user id + filter hash. Invalidate from `OutreachSessionObserver`.
9. **PDF & CSV PII review.** Decide which fields are appropriate per audience; gate the export of email/phone/address by role. Mask or redact for non-super exports.
10. **`SavedFilter` schema validation.** Constrain `filters` to an allow-list of keys and value types in `FilterPresetController::store` (`:11-36`); cap size; reject anything that looks like HTML.
11. **Drop dual region/parish columns** (`users.region`, `users.parish_name`) or wire them via accessors to the FK pair. Add a deprecation note.
12. **Eloquent factories** for `Initiative`, `OutreachSession`, `Location`, `State`, `Partner`, `Role`, `Permission`, `SavedFilter`, `RccgRegion`, `RccgProvince`. Will speed up writing the missing tests above.

### Larger architectural improvements

1. **Unify role/permission semantics.** Replace inline `hasRole(...)` checks with a single permission abstraction (e.g., `hasPermissionTo('outreach.delete')`). Today, the `permissions`/`permission_role` tables exist but nothing authoritative consults them; `RoleSeeder` / `PermissionSeeder` populate rows that controllers ignore. Either commit to the permission table (best) or remove it.
2. **Rationalize the `Role::PARTNER_ADMIN ↔ ngo_admin` slug.** Add a migration to rename the persisted slug to `partner_admin`, update `Role::PARTNER_ADMIN`, run a one-shot data migration for any in-flight records. CLAUDE.md flags this as a known hazard; eliminate it.
3. **Make `view_as_role` real impersonation OR remove it.** Today it only shadows `User::hasRole()` for the actor's own id (`User.php:118-139`) and does not change data-scoping inputs (`state_id`, `partner_id`, `accessibleInitiatives`). The simulation is misleading for super-admins debugging permissions. Two options: (a) implement true impersonation that swaps `Auth::user()` to a target user (with audit) or (b) document that view-as is a UI-only filter and remove the lights-and-mirrors in `hasRole`.
4. **Background-sync the offline queue from the service worker.** Move the drain loop into a SW `sync` event listener so the OS can wake the page when connectivity returns. Pair with an IndexedDB queue to remove localStorage size limits.
5. **Schema-first custom fields.** Today `Initiative.custom_fields` is free-form JSON. Define a typed schema (TypeScript-style) and generate both the validation rules and the render layer in `outreach/create.blade.php` from a single source. Add a versioning column on `custom_fields` so historical sessions can be re-rendered correctly even if the schema changes.
6. **Backfill `report_state_id` and enforce NOT NULL.** Remove the `COALESCE` from every query and rely on a single indexed column. Run a one-time migration that derives `report_state_id` from `locations.state_id` for legacy rows.
7. **Replace single-container Nginx+FPM with separate services and add HTTPS termination** (Caddy / Traefik) at the edge.
8. **Move secrets out of `.env` for production** (Docker secrets, Vault, or systemd `LoadCredential`). Today `compose.yml` reads them from `.env`, which is fine for solo deploys but a footgun for VPS hand-offs.
9. **Adopt Laravel Horizon (or similar)** for visible queue management, retries, throughput, and alerting. The current single `queue:work` container with `restart: unless-stopped` is invisible to operators.
10. **Introduce a single `OutreachQuery` scope helper** that all controllers, services, and analytics queries route through. Today there are five different state-scoping expressions across the codebase; consolidating them is the only durable way to fix finding #9 in the High section.

---

## Questions for the project owner

1. **`partner_admin` data boundary.** What exactly should a partner admin see — only outreach by users with their `partner_id`, or outreach by any user that ran the initiative on behalf of the partner? The current code shows global data; the docs say partner-scoped. Need a precise rule before fixing.
2. **`state_coordinator` and data management.** Should coordinators truly be allowed to run backups and exports of their state's data, or is the current `UserPolicy::viewAny` permission a bug? If allowed, should those backups be scoped (state-only) or refused entirely?
3. **`view_as_role` intent.** Is this strictly a UI debug helper for super admins, or a full simulation? If simulation, what data should the super admin see while viewing as (their own scope, or no scope)?
4. **Default password on imported users.** Why does `DataImportController` create users with `password => bcrypt('password')` and `email_verified_at => now()`? Should this become an invitation-token email instead?
5. **Idempotency key uniqueness.** Should `idempotency_key` be globally unique (current schema) or per-user? Real-world clients typically use UUIDv4, but server-side defense should expect collisions; per-user `unique(user_id, idempotency_key)` is safer.
6. **Sanctum tokens.** Is there a planned native/mobile client that needs personal access tokens, or is the API exclusively SPA-cookie based? If the latter, removing `HasApiTokens` reduces attack surface; if the former, we need a token issuance route with abilities/scopes/throttle.
7. **PII in exports.** PDFs and CSVs currently include user phone, email, address, denomination, organization details for every outreach row. Is this intended for all roles, or should it be redacted for non-super-admin exports?
8. **Backup off-site target.** Is there an existing S3/rsync target available, or should we provision one? The repo only stores backups on the host filesystem.
9. **Email verification of social-login users.** `SocialAuthController` marks new users `email_verified_at = now()` (`:81-93`). For Facebook accounts (which can be created without verifying the email), is this acceptable, or should we treat social-created accounts as unverified and demand the OTP step?
10. **Audit log retention.** How long should we keep `audit_logs`? Current behavior is unbounded growth and stores hashed-password snapshots on user updates.
11. **`Initiative.custom_fields` versioning.** Is it acceptable for a schema change to retroactively affect how historical outreach is rendered? Or do we need per-session schema snapshots?
12. **`/profile` and `/notifications` for unverified users.** Should unverified users be able to access these, or should `verified` middleware cover them too?
13. **Hosting model.** Are we strictly Docker/Hostinger VPS as `docs/HOSTINGER_VPS_DOCKER.md` suggests, or do we still support shared cPanel hosting? The two have different ops profiles (queue worker availability, backup retention, etc.).
14. **GA tag and consent.** Do we collect user consent before loading `googletagmanager.com` on authenticated pages? If not, this is a privacy posture decision rather than a bug.
15. **`region` / `parish_name` columns.** Are these still actively used in the UI, or are they leftover from the pre-RCCG-directory era and safe to deprecate?

---

*End of assessment. Prepared as a read-only inspection on 2026-05-12.*
