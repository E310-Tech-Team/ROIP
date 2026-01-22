# Production Deployment Guide - Light Bearers Hub

## 🚀 Quick Start Deployment

This guide will help you deploy Light Bearers Hub to production in ~2-3 hours.

---

## 📋 Pre-Deployment Checklist

### Required:
- [ ] Domain name purchased (e.g., lightbearershub.com)
- [ ] Hosting account set up (Shared hosting, VPS, or Cloud)
- [ ] Email service configured (SendGrid, Mailgun, or similar)
- [ ] Database backed up locally

### Recommended:
- [ ] Test all features on local environment
- [ ] Export sample data for testing
- [ ] Prepare user documentation
- [ ] Plan launch communication

---

## 🖥️ Server Requirements

### Minimum:
- **PHP:** 8.2 or higher
- **Database:** SQLite 3.x (or MySQL 5.7+)
- **Web Server:** Apache 2.4+ or Nginx 1.18+
- **Composer:** 2.x
- **Node.js:** 18.x or higher (for building assets)
- **Storage:** 1GB minimum
- **Memory:** 512MB+ RAM

### PHP Extensions Required:
```
- BCMath
- Ctype
- Fileinfo
- JSON
- Mbstring
- OpenSSL
- PDO (SQLite or MySQL)
- Tokenizer
- XML
- cURL
- GD or Imagick (for image processing)
```

---

## 🏗️ OPTION 1: Shared Hosting (Easiest)

**Best for:** Small teams (<50 users), limited budget  
**Examples:** Hostinger, Namecheap, Bluehost  
**Cost:** $5-15/month

### Step-by-Step:

#### 1. **Upload Files via cPanel File Manager or FTP**

```bash
# Locally, create deployment package
composer install --optimize-autoloader --no-dev
npm run build

# Create ZIP of these folders:
- app/
- bootstrap/
- config/
- database/
- public/
- resources/
- routes/
- storage/
- vendor/ (after composer install)
- .env.example
- artisan
- composer.json
- composer.lock
- package.json
```

#### 2. **Extract to public_html or subdirectory**

```
/home/username/public_html/
├── public/          ← Point domain here!
├── app/
├── bootstrap/
└── ... (other Laravel folders)
```

#### 3. **Point domain to `/public` folder**

In cPanel → Domains → Add Domain → Document Root: `/public_html/public`

#### 4. **Create `.env` file**

Copy `.env.example` and update:

```env
APP_NAME="Light Bearers Hub"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=sqlite
DB_DATABASE=/home/username/public_html/database/database.sqlite

MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your_sendgrid_api_key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"

SESSION_DRIVER=file
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

#### 5. **Set Permissions**

Via cPanel Terminal or SSH:

```bash
chmod -R 755 storage bootstrap/cache
chmod 664 database/database.sqlite
```

#### 6. **Run Initial Setup**

```bash
cd /home/username/public_html
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### 7. **Set Up Cron Job**

cPanel → Cron Jobs → Add:

```
* * * * * cd /home/username/public_html && php artisan schedule:run >> /dev/null 2>&1
```

This enables:
- Daily backups at 2 AM
- Weekly backups on Sundays
- Email notifications

#### 8. **Force HTTPS** (SSL)

Create/edit `public/.htaccess`:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Force HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    
    # Laravel public folder
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ /public/$1 [L]
    
    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
    
    # Redirect Trailing Slashes
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]
    
    # Handle Front Controller
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

#### 9. **Get Free SSL Certificate**

cPanel → SSL/TLS → AutoSSL (Let's Encrypt) → Enable

---

## 🖥️ OPTION 2: VPS (Recommended for Growth)

**Best for:** Growing teams (50-500 users), full control  
**Examples:** DigitalOcean, Linode, Vultr  
**Cost:** $5-20/month

### Quick Setup (Ubuntu 22.04):

#### 1. **Connect to Server**

```bash
ssh root@your_server_ip
```

#### 2. **Install Required Software**

```bash
# Update system
apt update && apt upgrade -y

# Install PHP 8.2
apt install software-properties-common -y
add-apt-repository ppa:ondrej/php -y
apt update
apt install php8.2 php8.2-fpm php8.2-cli php8.2-common php8.2-mysql php8.2-zip php8.2-gd php8.2-mbstring php8.2-curl php8.2-xml php8.2-bcmath php8.2-sqlite3 -y

# Install Nginx
apt install nginx -y

# Install Composer
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | bash -
apt install nodejs -y

# Install Certbot (for SSL)
apt install certbot python3-certbot-nginx -y
```

#### 3. **Create Application User**

```bash
adduser lbhub
usermod -aG www-data lbhub
```

#### 4. **Upload Application**

```bash
# On your local machine:
rsync -avz --exclude 'node_modules' --exclude '.git' ./ lbhub@your_server_ip:/var/www/lbhub/

# Or use Git:
ssh lbhub@your_server_ip
cd /var/www
git clone https://github.com/yourusername/lbhub.git
cd lbhub
```

#### 5. **Install Dependencies**

```bash
composer install --optimize-autoloader --no-dev
npm install
npm run build
```

#### 6. **Configure Environment**

```bash
cp .env.example .env
nano .env  # Edit with production settings
php artisan key:generate
```

#### 7. **Set Permissions**

```bash
chown -R lbhub:www-data /var/www/lbhub
chmod -R 755 /var/www/lbhub/storage
chmod -R 755 /var/www/lbhub/bootstrap/cache
chmod 664 /var/www/lbhub/database/database.sqlite
```

#### 8. **Configure Nginx**

Create `/etc/nginx/sites-available/lbhub`:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/lbhub/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site:

```bash
ln -s /etc/nginx/sites-available/lbhub /etc/nginx/sites-enabled/
nginx -t
systemctl restart nginx
```

#### 9. **Get SSL Certificate**

```bash
certbot --nginx -d yourdomain.com -d www.yourdomain.com
```

#### 10. **Set Up Cron**

```bash
crontab -e -u lbhub

# Add:
* * * * * cd /var/www/lbhub && php artisan schedule:run >> /dev/null 2>&1
```

#### 11. **Optimize Laravel**

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

---

## 📧 Email Configuration

### SendGrid (Recommended - Free 100 emails/day):

1. Sign up: https://sendgrid.com
2. Create API Key
3. Update `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=SG.your_api_key_here
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
```

### Test Email:

```bash
php artisan tinker
Mail::raw('Test email', function($msg) { $msg->to('test@example.com')->subject('Test'); });
```

---

## 🔒 Security Hardening

### 1. **Hide Laravel Version**

Remove `X-Powered-By` header in `.env`:

```env
APP_DEBUG=false
```

### 2. **Disable Directory Listing**

Apache `.htaccess`:
```apache
Options -Indexes
```

Nginx:
```nginx
autoindex off;
```

### 3. **Protect Sensitive Files**

```apache
# .htaccess
<FilesMatch "^\.env">
    Order allow,deny
    Deny from all
</FilesMatch>
```

### 4. **Enable Rate Limiting**

Already configured in `routes/web.php` with Laravel's middleware.

### 5. **Set Strong Session Security**

`.env`:
```env
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

---

## ⚡ Performance Optimization

### 1. **Enable Caching**

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

### 2. **Use OPcache**

`/etc/php/8.2/fpm/php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
```

### 3. **Enable Gzip Compression**

Nginx:
```nginx
gzip on;
gzip_types text/plain text/css application/json application/javascript text/xml application/xml+rss text/javascript;
```

### 4. **Browser Caching**

`.htaccess`:
```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/pdf "access plus 1 month"
    ExpiresByType text/javascript "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</IfModule>
```

---

## 📊 Monitoring & Maintenance

### 1. **Monitor Disk Space**

```bash
df -h
# Watch database size growth
```

### 2. **Check Logs**

```bash
tail -f storage/logs/laravel.log
```

### 3. **Automated Backups**

Already configured! Check backup files:

```bash
ls -lh storage/app/backups/
```

### 4. **Weekly Maintenance**

```bash
# Clear old logs
php artisan log:clear

# Clear cache if needed
php artisan cache:clear
php artisan view:clear

# Re-optimize
php artisan optimize
```

---

## 🧪 Post-Deployment Testing

### Checklist:

- [ ] Visit homepage (HTTPS working?)
- [ ] Register new user
- [ ] Record test outreach
- [ ] View analytics
- [ ] Generate report
- [ ] Export data
- [ ] Create manual backup
- [ ] Test on mobile phone
- [ ] Install PWA on phone
- [ ] Test offline mode
- [ ] Verify email sending

---

## 🚨 Troubleshooting

### "500 Internal Server Error"

```bash
# Check permissions
chmod -R 755 storage bootstrap/cache

# Check logs
tail -f storage/logs/laravel.log

# Clear cache
php artisan cache:clear
php artisan config:clear
```

### "Database not found"

```bash
# Create empty database
touch database/database.sqlite
chmod 664 database/database.sqlite

# Run migrations
php artisan migrate --force
```

### "Mix manifest not found"

```bash
# Rebuild assets
npm run build
```

### PWA not installing

- Ensure HTTPS is active
- Check manifest.json loads
- Verify service worker registered (Dev Tools → Application)
- Icons must be accessible

---

## 📱 Mobile Testing

1. Open site on phone
2. Install app to home screen
3. Test all features
4. Turn off WiFi, test offline mode
5. Verify push notifications (if enabled)

---

## 🎉 Launch Checklist

### Pre-Launch:
- [ ] All features tested
- [ ] Production `.env` configured
- [ ] SSL certificate active
- [ ] Backups automated
- [ ] Email working
- [ ] Error pages customized
- [ ] Analytics tracking (optional)

### Launch Day:
- [ ] Deploy code
- [ ] Run migrations
- [ ] Seed initial data
- [ ] Test login/register
- [ ] Monitor logs for first hour
- [ ] Send test notifications
- [ ] Share URL with first users

### Post-Launch:
- [ ] Monitor server resources
- [ ] Check backup files daily
- [ ] Review error logs weekly
- [ ] Get user feedback
- [ ] Plan feature updates

---

## 🆘 Need Help?

Common commands:

```bash
# View logs
tail -f storage/logs/laravel.log

# Clear all caches
php artisan optimize:clear

# Restart everything
sudo systemctl restart nginx
sudo systemctl restart php8.2-fpm

# Check database
php artisan tinker
DB::connection()->getPdo();

# Test email
php artisan tinker
Mail::raw('Test', fn($m) => $m->to('test@test.com'));
```

---

## 🔄 Updating the Application

```bash
# Pull new code
git pull origin main

# Install dependencies
composer install --no-dev
npm install && npm run build

# Run migrations
php artisan migrate --force

# Clear and cache
php artisan optimize:clear
php artisan optimize

# Restart services
sudo systemctl restart php8.2-fpm nginx
```

---

**You're ready to deploy! 🚀**

Choose your hosting option above and follow the steps. Deployment takes 2-3 hours for first time.
