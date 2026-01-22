# Deployment Guide for Reach4Christ Hub

This application is built with Laravel 11. It requires PHP 8.2+, Redis, and a SQL database (MySQL/PostgreSQL/SQLite).

## 1. Server Requirements
- PHP >= 8.2
- Composer
- Node.js & NPM
- Redis (for Caching & Queues)
- Database Server (MySQL 8+ or MariaDB 10+)
- Nginx or Apache

## 2. Installation Steps
1. **Clone the Repository**
   ```bash
   git clone <repo_url>
   cd roip
   ```

2. **Install Dependencies**
   ```bash
   composer install --optimize-autoloader --no-dev
   npm install && npm run build
   ```

3. **Environment Setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Edit `.env` to configure your Database, Redis, Mail, and Social Login credentials.*

4. **Database & Migrations**
   ```bash
   php artisan migrate --force
   # Optional: Seed initial roles/permissions if starting fresh
   # php artisan db:seed 
   ```

5. **Permissions**
   ```bash
   chmod -R 775 storage bootstrap/cache
   chown -R www-data:www-data storage bootstrap/cache
   ```

## 3. Configuration Notes

### Caching & Queues
This application uses **Redis** extensively for performance (Dashboard stats) and Notifications (Queued).
Ensure your `.env` has:
```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
```
*Note: If you cannot use Redis, change these to `database` or `file`, but performance will degrade.*

### Queue Workers
You must run a queue worker to process notifications (emails/database alerts):
```bash
php artisan queue:work --tries=3
```
*Use Supervisor or Systemd to keep this running in background.*

### Scheduler
Add the following cron entry to run scheduled tasks (cleanup, digest emails, etc.):
```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Troubleshooting
- **Images/Assets not loading**: Run `php artisan storage:link`.
- **Login fails**: Ensure `SESSION_DOMAIN` in `.env` matches your domain (or is null).
- **PDF Export fails**: Ensure `php-gd` or `php-imagick` is installed.
