# Light Bearers Hub - Guide

This document consolidates the project docs into a single reference for:
- Local development + network testing
- Authentication/registration rules (including RCCG directory)
- Core features (outreach, analytics, search, reports)
- Data management (backups/export/import)
- Production deployment + operations

## Contents
- Project Overview
- Roles & Access
- Local Setup
- Running On Your Local Network
- Authentication & Registration
- Core Features
- Data Management (Backups/Export/Import)
- Reports & Exports
- Production Deployment
- Troubleshooting
- Command Reference

## Project Overview
- Backend: Laravel 12 / PHP 8.2+
- Frontend: Vite + Tailwind + Alpine + Chart.js
- PWA: manifest + service worker in `public/`

Primary routes:
- `/dashboard` (requires auth + verified email)
- `/outreach/*` (record + history)
- `/analytics` (role-scoped)
- `/reports` (role-scoped + export)
- `/data-management` (admin-only; backups/export/import)

## Roles & Access
Roles are stored in the `roles` table and seeded by `database/seeders/RoleSeeder.php`.

High-level scoping behavior:
- Super Admin: full access
- State Coordinator: scoped to their state (via locations/state)
- Initiative Admin: scoped to initiatives assigned via pivot
- NGO Admin: scoped to partner org
- Light Bearer: scoped to their own sessions

## Local Setup
Prereqs:
- PHP 8.2+ (project uses Laravel 12)
- Composer
- Node 18+

Typical setup:
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

Dev servers:
```bash
composer run dev
```
This runs Laravel + queue listener + logs + Vite.

## Running On Your Local Network
If testing on phones/other devices:

Option A (recommended for LAN): build assets once and serve via PHP only
```bash
rm -f public/hot
npm run build
php artisan serve --host 0.0.0.0 --port 8002
```

Option B (hot reload on LAN): run Vite and ensure `public/hot` points to a real IP (not `0.0.0.0`)
```bash
composer run dev
cat public/hot
```

Also update `.env`:
```env
APP_URL=http://YOUR_LAN_IP:8002
```

## Authentication & Registration
Auth routes are defined in `routes/auth.php` (Breeze-style).

Important behaviors:
- New email/password users must verify email before they can access `/dashboard`.
- Social login users are typically marked verified (email must be provided by provider).

### Registration Data Model
User registration captures:
- `is_rccg_member` (Yes/No)
- `account_type` (`individual` | `group` | `church`)
- Common contact details (stored on `users`):
  - `name` (full name or contact person name)
  - `email`
  - `phone`
  - `address`
  - `state_of_residence`

Conditional details:
- If `account_type=individual`: `denomination` is required.
- If `account_type=group|church`: `organization_name` is required and optional `organization_website`, `organization_social`.

### RCCG Directory (Region/Province)
If `is_rccg_member=1`, users must also select:
- RCCG Region (`users.rccg_region_id`)
- RCCG Province (`users.rccg_province_id`, constrained to the selected region)

Directory tables:
- `rccg_regions`
- `rccg_provinces` (belongs to region)

Seed source:
- `database/seeders/data/rccg_directories.csv`
- Seeder: `database/seeders/RccgDirectorySeeder.php`

To seed just RCCG directories:
```bash
php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder
```

### Profile Updates
Profile edit screen supports updating the same registration fields.
Validation is enforced by `app/Http/Requests/ProfileUpdateRequest.php`.

## Core Features
### Outreach Sessions
- Record outreach sessions and view history.
- Sessions are role-scoped across dashboards/reports/analytics.

### Analytics
- `/analytics` shows role-scoped charts and summary metrics.
- Super Admin: global metrics; coordinators/admins see scoped views.

### Advanced Search & Saved Presets
Search/filtering supports:
- Global search across multiple fields
- Date ranges + quick presets
- Initiative/state/location filters
- Numeric ranges (souls/attendance)
- Saved filter presets (including default preset behavior)

## Data Management (Backups/Export/Import)
Admin-only page: `/data-management`

Backups:
- Command: `php artisan backup:database --type=[daily|weekly|manual]`
- Storage: `storage/app/backups/` (ignored from git)
- Scheduler setup: `routes/console.php` + server cron `php artisan schedule:run`

Exports:
- CSV bundle ZIP (outreach sessions, users, initiatives, locations, states)
- Raw SQLite database export

Imports:
- CSV upload -> preview/validation -> execute import

## Reports & Exports
Reports page: `/reports` (scoped by role)

Exports:
- PDF export: includes summary and recent sessions
- CSV export: includes outreach session data plus user registration fields (RCCG, account type, org details, etc.)

## Production Deployment
High-level checklist:
1. Build assets: `npm ci && npm run build`
2. Install PHP deps: `composer install --no-dev --optimize-autoloader`
3. Configure `.env` (never commit real secrets)
4. `php artisan key:generate`
5. `php artisan migrate --force`
6. Optional: seed RCCG directory:
   - `php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder --force`
7. Configure queue + scheduler (recommended)
8. Configure HTTPS + caching

Scheduler (cron):
```bash
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

## Troubleshooting
### "CSS is missing"
Common causes:
- `public/hot` exists but contains an unusable URL (e.g. `http://0.0.0.0:5173`).
  - Fix: stop dev servers, `rm -f public/hot`, run `npm run build` and serve, or run Vite with a proper origin.
- You are serving the app on your LAN but Vite dev server is not reachable from the device.
  - Fix: use `npm run build` for LAN testing.

### "no such table: rccg_regions"
Run migrations + seed:
```bash
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder
```

## Command Reference
Local dev:
```bash
composer run dev
php artisan test
```

Production:
```bash
php artisan migrate --force
php artisan optimize
php artisan optimize:clear
```

