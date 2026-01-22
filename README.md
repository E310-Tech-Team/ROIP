# Light Bearers Hub - Ministry Outreach Tracking System

A comprehensive web application for tracking and managing ministry outreach efforts, built with Laravel, designed for mobile-first users.

## 🎯 Features

### Core Functionality
- ✅ User authentication & authorization (5 role types)
- ✅ Outreach session recording with geolocation
- ✅ Real-time analytics dashboard with interactive charts
- ✅ Advanced search & filtering with saved presets
- ✅ Comprehensive reporting (PDF/CSV exports)
- ✅ Initiative and location management
- ✅ State-level coordination tools

### Data Management
- ✅ Automated daily/weekly database backups
- ✅ Full data export (CSV bundle & raw database)
- ✅ Bulk data import from CSV files
- ✅ Backup download & management interface

### Mobile Experience
- ✅ Progressive Web App (PWA) - Installable on phones
- ✅ Offline functionality with service worker
- ✅ Fully responsive design (mobile-first)
- ✅ Touch-optimized UI
- ✅ Home screen installation

### Analytics & Insights
- ✅ Real-time metrics (souls saved, outreaches, conversion rate)
- ✅ Monthly trends visualization
- ✅ Initiative performance comparison
- ✅ Geographic distribution analysis
- ✅ Day-of-week performance insights
- ✅ Top performers leaderboard
- ✅  Custom date range filtering

### Security & Performance
- ✅ Role-based access control (RBAC)
- ✅ CSRF protection
- ✅ SQL injection prevention
- ✅ XSS protection
- ✅ Rate limiting
- ✅ Optimized asset loading
- ✅ Browser caching
- ✅ Service worker caching

---

## 🚀 Technology Stack

**Backend:**
- Laravel 11.x (PHP 8.2+)
- SQLite/MySQL database
- Eloquent ORM
- Blade templating

**Frontend:**
- Tailwind CSS 3.x
- Alpine.js
- Chart.js (analytics)
- Vanilla JavaScript
- Vite (asset bundling)

**PWA:**
- Service Worker (offline support)
- Web App Manifest
- Cache API
- Background Sync (planned)

**Tools:**
- Composer (PHP dependencies)
- NPM (JavaScript dependencies)
- Artisan CLI (Laravel commands)

---

## 📁 Project Structure

```
ROIP/
├── app/
│   ├── Console/Commands/       # Custom Artisan commands
│   │   └── BackupDatabase.php
│   ├── Http/Controllers/       # Request handlers
│   │   ├── AnalyticsController.php
│   │   ├── DataManagementController.php
│   │   ├── DataImportController.php
│   │   ├── FilterPresetController.php
│   │   ├── OutreachSessionController.php
│   │   └── ...
│   ├── Models/                 # Database models
│   │   ├── User.php
│   │   ├── OutreachSession.php
│   │   ├── Initiative.php
│   │   ├── SavedFilter.php
│   │   └── ...
│   └── Policies/               # Authorization logic
├── database/
│   ├── migrations/             # Database schema
│   ├── seeders/                # Sample data
│   └── database.sqlite         # SQLite database file
├── public/
│   ├── images/                 # App icons & images
│   ├── manifest.json           # PWA manifest
│   ├── sw.js                   # Service worker
│   ├── offline.html            # Offline fallback
│   └── build/                  # Compiled assets
├── resources/
│   ├── css/                    # Stylesheets
│   ├── js/                     # JavaScript
│   └── views/                  # Blade templates
│       ├── analytics/
│       ├── data-management/
│       ├── outreach/
│       ├── reports/
│       └── ...
├── routes/
│   ├── web.php                 # Web routes
│   └── console.php             # Scheduled tasks
├── storage/
│   ├── app/backups/            # Automated backups
│   └── logs/                   # Application logs
├── PRODUCTION_DEPLOYMENT.md    # Deployment guide
├── DEPLOYMENT_CHECKLIST.md     # Pre-launch checklist
├── QUICK_REFERENCE.md          # Command reference
└── README.md                   # This file
```

---

## 🏁 Quick Start (Local Development)

### Prerequisites
- PHP 8.2+
- Composer
- Node.js 18+
- SQLite

### Installation

```bash
# Clone repository
git clone https://github.com/yourusername/lbhub.git
cd lbhub

# Install PHP dependencies
composer install

# Install JavaScript dependencies
npm install

# Create environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Create database
touch database/database.sqlite

# Run migrations
php artisan migrate

# Seed sample data (optional)
php artisan db:seed

# Build assets
npm run dev
```

### Run Development Servers

```bash
# Terminal 1: PHP server
php artisan serve

# Terminal 2: Vite dev server (hot reload)
npm run dev
```

Visit: http://localhost:8000

### Default Login
After seeding:
- Email: `admin@example.com`
- Password: `password`

---

## 🌐 Production Deployment

See detailed guides:
- **[PRODUCTION_DEPLOYMENT.md](PRODUCTION_DEPLOYMENT.md)** - Complete deployment instructions
- **[DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md)** - Pre-launch checklist
- **[QUICK_REFERENCE.md](QUICK_REFERENCE.md)** - Common commands

### Quick Deploy (Summary)

1. **Prepare:**
   - Build assets: `npm run build`
   - Configure `.env.production.example`

2. **Upload:**
   - Upload files via FTP/Git
   - Set document root to `/public`

3. **Configure:**
   - Copy `.env.production.example`  to `.env`
   - Set database credentials
   - Configure email (SendGrid recommended)

4. **Initialize:**
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan optimize
   ```

5. **Secure:**
   - Enable SSL (Let's Encrypt)
   - Set file permissions (755/644)
   - Configure cron for backups

6. **Test:**
   - Run through deployment checklist
   - Test on mobile devices
   - Verify PWA installs correctly

---

## 📱 Progressive Web App (PWA)

The app can be installed on mobile devices like a native app:

### Features:
- **Installable:** Add to home screen
- **Offline Mode:** Works without internet
- **Fast Loading:** Cached assets
- **App-Like:** Full-screen experience
- **Auto-Updates:** Prompts for new versions

### Installation:
**Android:** Visit site → Tap "Install" banner
**iOS:** Visit site → Share → Add to Home Screen

---

## 🔧 Configuration

### Environment Variables

Key settings in `.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=sqlite

MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
# ... (see .env.production.example)
```

### Automated Backups

Configured in `routes/console.php`:
- **Daily:** 2:00 AM (keeps 30 days)
- **Weekly:** Sundays 3:00 AM (keeps 12 weeks)
- **Manual:** Via admin dashboard

### User Roles

1. **Super Admin** - Full system access
2. **Initiative Admin** - Manage specific initiatives
3. **State Coordinator** - Manage state-level data
4. **NGO Admin** - Partner organization access
5. **Light Bearer** - Record personal outreach

---

## 📊 Database

### Schema Overview

**Core Tables:**
- `users` - User accounts
- `outreach_sessions` - Recorded outreach data
- `initiatives` - Ministry initiatives
- `locations` - Geographic locations
- `states` - Nigerian states

**Supporting Tables:**
- `saved_filters` - User filter presets
- `roles` - User role definitions
- `sessions` - User sessions

### Backup Strategy

- **Automated:** Daily/weekly backups via Artisan command
- **Manual:** Dashboard "Create Backup" button
- **Export:** Full CSV export available
- **Storage:** `/storage/app/backups/`

---

## 🧪 Testing

```bash
# Run tests (when implemented)
php artisan test

# Manual testing checklist
# See DEPLOYMENT_CHECKLIST.md

# PWA testing
# Chrome DevTools → Lighthouse → Progressive Web App audit
```

---

## 🛠️ Maintenance

### Daily
- Monitor logs: `tail -f storage/logs/laravel.log`
- Check backups created: `ls storage/app/backups/`

### Weekly
- Review analytics
- Check email delivery
- Monitor disk space

### Monthly
- Test backup restore
- Security audit
- Performance review
- Update dependencies

---

## 📈 Metrics & Analytics

Track in admin dashboard:
- Total souls saved
- Total outreaches
- Active Light Bearers
- Conversion rate
- Geographic distribution
- Initiative performance
- Monthly trends

---

## 🔐 Security

### Implemented:
- CSRF protection
- SQL injection prevention
- XSS protection
- Rate limiting (60 requests/minute)
- Secure password hashing (bcrypt)
- Session encryption
- HTTPS enforcement
- File upload validation

### Best Practices:
- Regular security updates
- Strong password requirements
- Two-factor authentication (roadmap)
- Audit logging (roadmap)

---

## 🗺️ Roadmap

### Completed ✅
- Core outreach recording
- Analytics dashboard
- Data management
- Advanced search & filters
- PWA implementation
- Mobile optimization
- Automated backups

### Planned 📋
- Goals & target tracking
- Email notifications (milestones)
- Push notifications (PWA)
- Team collaboration features
- Photo/video attachments
- Multi-language support (Igbo, Yoruba, Hausa)
- Mobile app (React Native)

---

## 🤝 Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open Pull Request

---

## 📄 License

[Specify your license]

---

## 💬 Support

- **Documentation:** See `/docs` folder
- **Issues:** GitHub Issues
- **Email:** support@yourdomain.com

---

## 🙏 Acknowledgments

Built with:
- [Laravel](https://laravel.com)
- [Tailwind CSS](https://tailwindcss.com)
- [Chart.js](https://www.chartjs.org)
- [Alpine.js](https://alpinejs.dev)

---

## 📸 Screenshots

[Add screenshots of key features]

---

**Built with ❤️ for ministry outreach tracking**

**Ready to launch? See [PRODUCTION_DEPLOYMENT.md](PRODUCTION_DEPLOYMENT.md)!**
