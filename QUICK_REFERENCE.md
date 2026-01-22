# Quick Reference - Production Commands

## 🚀 Initial Deployment

```bash
# 1. Upload files to server
# 2. Install dependencies
composer install --optimize-autoloader --no-dev
npm install && npm run build

# 3. Set up environment
cp .env.production.example .env
nano .env  # Edit with your settings

# 4. Generate app key
php artisan key:generate

# 5. Set permissions
chmod -R 755 storage bootstrap/cache
chmod 664 database/database.sqlite

# 6. Run migrations
php artisan migrate --force

# 7. Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

---

## 🔄 Updating Application

```bash
# Pull new code
git pull origin main

# Install dependencies
composer install --no-dev
npm install && npm run build

# Run migrations
php artisan migrate --force

# Clear and rebuild caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart services (VPS only)
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx
```

---

## 🧹 Maintenance

```bash
# Clear all caches
php artisan optimize:clear

# Clear specific caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Clear old logs
php artisan log:clear

# Create manual backup
php artisan backup:database --type=manual
```

---

## 🔍 Debugging

```bash
# View recent logs
tail -f storage/logs/laravel.log

# View last 50 lines
tail -n 50 storage/logs/laravel.log

# Search logs for errors
grep "ERROR" storage/logs/laravel.log

# Check PHP errors (shared hosting)
tail -f ~/logs/error_log

# Test database connection
php artisan tinker
DB::connection()->getPdo();
exit

# Test email
php artisan tinker
Mail::raw('Test', function($m) { 
    $m->to('your@email.com')->subject('Test'); 
});
exit
```

---

## 📊 Monitoring

```bash
# Check disk space
df -h

# Check database size
ls -lh database/database.sqlite

# Check backup files
ls -lh storage/app/backups/

# Count users
php artisan tinker
User::count();
exit

# Count outreach sessions
php artisan tinker
OutreachSession::count();
exit

# Total souls saved
php artisan tinker
OutreachSession::sum('souls_saved');
exit
```

---

## 🔒 Security

```bash
# Ensure .env is not web-accessible
# Check: https://yourdomain.com/.env (should give 404/403)

# Verify permissions
ls -la storage/
ls -la bootstrap/cache/

# Check SSL certificate
openssl s_client -connect yourdomain.com:443 -servername yourdomain.com

# Force HTTPS in .htaccess (already configured)
```

---

## 💾 Backup & Restore

```bash
# Create manual backup
php artisan backup:database --type=manual

# Download backup (VPS)
scp user@server:/path/to/storage/app/backups/backup_*.sqlite ./

# Restore from backup
cp backup_manual_2026-01-20.sqlite database/database.sqlite
chmod 664 database/database.sqlite

# Export all data as CSV
# Visit: https://yourdomain.com/data-management
# Click "Export as CSV"
```

---

## 🛠️ Troubleshooting

### "500 Internal Server Error"
```bash
chmod -R 755 storage bootstrap/cache
php artisan cache:clear
tail -f storage/logs/laravel.log
```

### "CSRF token mismatch"
```bash
php artisan config:clear
php artisan cache:clear
# Clear browser cookies
```

### "Mix manifest not found"
```bash
npm run build
```

### "Storage not writable"
```bash
chmod -R 755 storage
chown -R www-data:www-data storage  # VPS only
```

### "Database locked" (SQLite)
```bash
# Check permissions
chmod 664 database/database.sqlite
chmod 775 database/

# Check for long-running processes
php artisan tinker
DB::table('sessions')->count();  # Should be low
exit
```

### PWA not updating
```bash
# Increment cache version in public/sw.js
# Change: const CACHE_NAME = 'lb-hub-v1';
# To: const CACHE_NAME = 'lb-hub-v2';

# Browser: Unregister service worker
# DevTools → Application → Service Workers → Unregister
# Then refresh page
```

---

## 📱 PWA Management

```bash
# Verify manifest
curl https://yourdomain.com/manifest.json

# Verify service worker
curl https://yourdomain.com/sw.js

# Check icons exist
ls -lh public/images/icon-*.png

# Update cache version (after changes)
# Edit public/sw.js: CACHE_NAME = 'lb-hub-v2'
```

---

## 🔐 User Management

```bash
php artisan tinker

# Create super admin
$user = User::create([
    'name' => 'Admin User',
    'email' => 'admin@example.com',
    'password' => Hash::make('password'),
    'role_id' => 1  // Super Admin
]);
$user->markEmailAsVerified();

# List all admins
User::where('role_id', 1)->get(['name', 'email']);

# Change user role
$user = User::where('email', 'user@example.com')->first();
$user->role_id = 1;  // 1=Super Admin, 2=Initiative Admin, etc.
$user->save();

# Delete user
User::where('email', 'spam@example.com')->delete();

exit
```

---

## 📧 Email Testing

```bash
php artisan tinker

# Send test email
Mail::raw('This is a test email from Light Bearers Hub', function($message) {
    $message->to('test@example.com')
            ->subject('Test Email');
});

# Check mail config
config('mail.mailers.smtp');

# Test SMTP connection
$transport = new Swift_SmtpTransport(
    config('mail.mailers.smtp.host'),
    config('mail.mailers.smtp.port')
);
$transport->setUsername(config('mail.mailers.smtp.username'));
$transport->setPassword(config('mail.mailers.smtp.password'));
$mailer = new Swift_Mailer($transport);
// If no error, SMTP works

exit
```

---

## 🎯 Performance Check

```bash
# Check Laravel optimization
php artisan optimize:status

# Benchmark page load
curl -w "@-" -o /dev/null -s https://yourdomain.com << 'EOF'
    time_namelookup:  %{time_namelookup}\n
       time_connect:  %{time_connect}\n
    time_appconnect:  %{time_appconnect}\n
      time_redirect:  %{time_redirect}\n
   time_pretransfer:  %{time_pretransfer}\n
 time_starttransfer:  %{time_starttransfer}\n
                    ----------\n
         time_total:  %{time_total}\n
EOF

# Check database size
du -sh database/database.sqlite

# Count cache files
find storage/framework/cache -type f | wc -l

# Clear session files (if file-based)
find storage/framework/sessions -type f -delete
```

---

## 🔗 Useful URLs

**Production:**
- App: https://yourdomain.com
- Manifest: https://yourdomain.com/manifest.json
- Service Worker: https://yourdomain.com/sw.js
- Offline Page: https://yourdomain.com/offline.html

**Admin Pages:**
- Data Management: https://yourdomain.com/data-management
- User Management: https://yourdomain.com/users
- Analytics: https://yourdomain.com/analytics

**Testing:**
- SSL Test: https://www.ssllabs.com/ssltest/analyze.html?d=yourdomain.com
- PWA Test: https://www.pwabuilder.com
- Mobile Test: https://search.google.com/test/mobile-friendly
- Lighthouse: Chrome DevTools → Lighthouse tab

---

## 🆘 Emergency Recovery

```bash
# If site is completely broken:

# 1. Put in maintenance mode
php artisan down

# 2. Restore from last backup
cp storage/app/backups/backup_daily_latest.sqlite database/database.sqlite

# 3. Clear all caches
php artisan optimize:clear

# 4. Rebuild caches
php artisan optimize

# 5. Take site out of maintenance
php artisan up

# 6. Monitor logs
tail -f storage/logs/laravel.log
```

---

**Keep this file handy for quick reference during deployment and maintenance!**
