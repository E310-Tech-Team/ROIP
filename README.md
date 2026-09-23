# Light Bearers Hub (ROIP)

Ministry outreach tracking system built with Laravel.

- Backend: Laravel 12 / PHP 8.2+
- Frontend: Vite + Tailwind + Alpine + Chart.js
- Mobile: PWA (manifest + service worker)

## Documentation
Core docs (keep these current with every feature/schema change):
- `docs/01-PRD.md` — product requirements, roles, features, open product questions
- `docs/02-TRD.md` — stack, hosting, integrations, constraints, NFRs
- `docs/03-App-Flow.md` — screens, navigation map, key user flows
- `docs/04-UI-UX-Design-Brief.md` — brand tokens, typography, components, a11y, UI debt
- `docs/05-Backend-Schema.md` — tables, ER diagram, API surface, authorization matrix
- `docs/06-Implementation-Plan.md` — build history, status, prioritised roadmap

Reference guides:
- `docs/GUIDE.md` (development + features)
- `docs/OPERATIONS.md` (deployment + backups + ops)
- `docs/HOSTINGER_VPS_DOCKER.md` (VPS Docker deploy)

## Quick Start (Local)
Prereqs: PHP 8.2+, Composer, Node 18+

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
composer run dev
```

## Local Network Testing
Recommended (no Vite dev server needed on phones):

```bash
rm -f public/hot
npm run build
php artisan serve --host 0.0.0.0 --port 8002
```

Set `.env`:
```env
APP_URL=http://YOUR_LAN_IP:8002
```

## Auth / Registration Notes
- Email/password users must verify email before accessing `/dashboard`.
- Registration captures RCCG membership + account type (individual/group/church) and related fields.
- RCCG Region/Province list is seeded from `database/seeders/data/rccg_directories.csv`.
