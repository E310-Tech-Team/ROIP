# Light Bearers Hub - Operations

This document consolidates deployment + operations docs:
- Production deployment (shared hosting or VPS)
- Pre-launch checklist
- Scheduled tasks (scheduler/cron) + queues
- Backups/export/import (data management)
- Google Drive link-based media approach
- Common production commands

## Contents
- Server Requirements
- Production Deployment
- Post-Deploy Setup (Scheduler/Queue)
- Data Management (Backups/Export/Import)
- Google Drive Integration (Link-Based Media)
- Pre-Launch Checklist
- Common Commands

## Server Requirements
Minimum:
- PHP 8.2+
- Composer 2.x
- Node 18+ (build assets)
- Web server: Nginx or Apache
- Database: SQLite or MySQL/MariaDB

Recommended:
- Redis for cache/queue/session (optional but improves performance)

## Production Deployment
High-level (any host):
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.production.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder --force
php artisan optimize
```

### VPS (Docker Compose + MySQL)
This is the recommended “fast deploy” approach for VPS hosts.

1. Copy `docker/.env.docker.example` to `.env` on the server and fill:
   - `APP_URL`, `APP_KEY`, mail settings
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `MYSQL_ROOT_PASSWORD`
   - If you need to generate an app key: `php artisan key:generate --show` and paste it into `APP_KEY`
2. Start the stack:
```bash
docker compose up -d --build
```
3. Run one-time setup (first deploy only):
```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder --force
docker compose exec app php artisan optimize
```

### Shared Hosting (cPanel-style)
1. Build locally:
   - `composer install --no-dev --optimize-autoloader`
   - `npm ci && npm run build`
2. Upload application files to the server.
3. Point the domain document root at `public/`.
4. Create `.env` from `.env.production.example` and set:
   - `APP_URL`
   - database connection
   - mail settings
   - social login settings (optional)
5. Ensure permissions:
   - `storage/` and `bootstrap/cache/` must be writable by the web server.

### VPS (Nginx + PHP-FPM)
Typical flow:
1. Configure Nginx/Apache vhost to serve `public/`.
2. Install PHP extensions required by Laravel and your dependencies.
3. Configure `.env`, run migrations, seed RCCG directory, warm caches.
4. Configure queue workers + scheduler.

## Post-Deploy Setup (Scheduler/Queue)
### Scheduler (cron)
To run scheduled tasks (including automated backups):
```bash
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

### Queue Worker
If you use queued jobs/notifications:
```bash
php artisan queue:work --tries=3
```
Use Supervisor/systemd to keep it running.

## Data Management (Backups/Export/Import)
Admin-only UI: `/data-management`

### Backups
- Command: `php artisan backup:database --type=[daily|weekly|manual]`
- Stored in: `storage/app/backups/` (ignored from git)
- Automated cleanup keeps recent daily/weekly backups.

### Export
The system supports:
- CSV bundle (ZIP) with outreach sessions, users, initiatives, locations, states
- Raw database download (SQLite)

### Import
Three-step flow:
1. Upload CSV
2. Preview + validation
3. Execute import (transactional batch)

## Google Drive Integration (Link-Based Media)
Instead of uploading media to your server, store Google Drive share links in form fields.

Recommended approach:
- Use `url` inputs for attachments (photo/document links)
- Validate with `url` and a `drive.google.com` regex
- Render links as clickable URLs in detail views

## Pre-Launch Checklist
Authentication:
- Register/login/logout works
- Email verification flow works
- Social login works (if enabled)

Core features:
- Record outreach session
- Search/filter/saved presets
- Analytics renders correctly
- Reports export PDF/CSV correctly

PWA:
- Manifest loads
- Service worker registers
- Install prompt works on mobile
- Offline fallback works

Ops:
- HTTPS enabled
- Backups schedule works
- Queue worker running (if used)
- Errors monitored in logs

## Common Commands
Deploy/Update:
```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

Debugging:
```bash
tail -f storage/logs/laravel.log
php artisan tinker
```
