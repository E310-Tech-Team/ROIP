# 03 — App Flow

> Light Bearers Hub · Reverse-documented from `routes/*.php`, controllers and views on 2026-09-23.

## 1. Screen inventory

### Public / guest (`layouts/guest`)
| Route | View | Purpose |
|---|---|---|
| `GET /` | `welcome` | Landing page ("Reach4Christ Hub"): Log in / Join the Movement, or Go to Dashboard |
| `GET /register` | `auth/register` | Multi-field registration (RCCG membership, account type, contact, org details) |
| `GET /login` | `auth/login` | Email/password and Google/Facebook buttons |
| `GET /forgot-password`, `GET /reset-password/{token}` | `auth/forgot-password`, `auth/reset-password` | Password reset |
| `GET /auth/{provider}` → `/auth/{provider}/callback` | — | Socialite OAuth round-trip |
| `GET /auth/link/confirm` | `auth/social-link-confirm` | Password gate before linking a social account to an existing email |
| `GET /nominate?region=<slug>&k=<key>` | `nominate/create` | Reach4Christ Regional Team Nomination form (public, noindex). Each region has its own signed link; the region is fixed. No/wrong key shows "Please use the nomination link sent to your region"; an already-submitted region shows the received date only |
| `POST /nominate` | — | Validate and store the nomination (throttle 30 per 10 min per IP, honeypot) |
| `GET /nominate/received` | `nominate/received` | Confirmation with the `NOM-XXXX` reference and a masked email; shown once (the session value is pulled), redirects to `/nominate` otherwise |
| `GET /sitemap.xml`, `GET /robots.txt` | `sitemap` / text | SEO |
| `/offline.html` (static) | — | Service-worker fallback when navigating offline |

### Authenticated (`layouts/app`: sidebar + top-nav)
| Route | View | Who | Sidebar label (current) |
|---|---|---|---|
| `GET /verify-email` | `auth/verify-email` | Unverified users | — |
| `GET /dashboard` *(verified)* | `dashboard/{role}` | All | Dashboard |
| `GET /outreach/start` | `outreach/select-initiative` | All | **"Tasks"** (+ static "12+" badge) |
| `GET /outreach/create/{initiative}` | `outreach/create` | All | — |
| `GET /outreach/history` | `outreach/index` | All (role-scoped) | **"Calendar"** |
| `GET /outreach/{id}` | `outreach/show` | Per `OutreachSessionPolicy::view` | — |
| `GET /analytics` | `analytics/index` | Super, State Coord, Initiative Admin, Partner Admin | Analytics |
| `GET /users`, `/users/create`, `/users/{id}/edit` | `users/*` | Super Admin, State Coordinator (own-state Light Bearers) | **"Team"** (shown to everyone) |
| `GET /initiatives`, `/create`, `/{id}/edit` | `initiatives/*` | List: all · Create: Super · Edit: Super + assigned Initiative Admin | *(not in sidebar)* |
| `GET /reports` | `reports/index` | All roles (`view-reports`) | **"Help"** |
| `GET /reports/initiative/{id}` | `reports/initiative` | Per `canViewInitiative` | — |
| `GET /data-management`, `/import`, `/import/preview` | `data-management/*` | Super Admin only | Data Management |
| `GET /admin/state-diagnostics` | `admin/state-diagnostics` | Super Admin | *(linked from Super Admin dashboard)* |
| `GET /notifications` | `notifications/index` | All | *(top-nav bell)* |
| `GET /profile` | `profile/edit` | All | **"Settings"** |

> ⚠️ The **bold** sidebar labels ("Tasks", "Calendar", "Team", "Help", "Settings") and the "Donezo" brand came from the June 2026 dashboard template. They don't describe what the pages actually are. See [04](04-UI-UX-Design-Brief.md#known-ui-debt).

## 2. Navigation map

```mermaid
flowchart LR
    Landing["/ Landing"] --> Login["/login"]
    Landing --> Register["/register"]
    Login -->|email+password| Gate{Verified?}
    Login -->|Google / Facebook| OAuth["/auth/{provider}/callback"]
    OAuth -->|email exists, not linked| LinkConfirm["/auth/link/confirm"]
    OAuth -->|new or linked| Dash
    LinkConfirm --> Dash
    Register --> Verify["/verify-email (6-digit code)"]
    Gate -->|no| Verify
    Gate -->|yes| Dash["/dashboard (role view)"]
    Verify --> Dash

    subgraph App["Authenticated app (sidebar)"]
      Dash
      Start["/outreach/start"] --> Create["/outreach/create/{initiative}"]
      Create -->|submit| Show["/outreach/{id}"]
      History["/outreach/history"] --> Show
      Analytics["/analytics"]
      Reports["/reports"] --> InitReport["/reports/initiative/{id}"]
      Users["/users"] --> UserEdit["/users/{id}/edit"]
      Inits["/initiatives"] --> InitEdit["/initiatives/{id}/edit"]
      DM["/data-management"] --> Import["/data-management/import"] --> Preview["/import/preview"]
      Profile["/profile"]
      Notifs["/notifications"]
    end
    Dash --> Start & History & Analytics & Reports & Users & DM & Profile & Notifs
```

## 3. Key user flows

### 3.1 Registration & verification
```mermaid
sequenceDiagram
    actor U as User
    participant R as RegisteredUserController
    participant V as EmailVerificationCodeService
    U->>R: POST /register (RCCG? account type, contact, org…)
    R->>R: validate · resolve state_id from state_of_residence
    R->>R: create user (role = light_bearer) · Auth::login
    R->>V: issue 6-digit code (hashed, 10 min)
    V-->>U: email VerifyEmailWithCode
    R-->>U: redirect /dashboard → bounced to /verify-email
    U->>V: POST /verify-email (code)
    V-->>U: email_verified_at set → /dashboard
```
Rules: RCCG members must choose a region and a province **within that region**. `individual` accounts need a denomination; `group` and `church` accounts need an organisation name. Social sign-ups are created already verified with the `light_bearer` role.

### 3.2 Record an outreach (online)
1. `/outreach/start`: choose an **active** initiative.
2. `/outreach/create/{initiative}`: choose an existing location or `__new__` (then name, type, state and optional address). Enter attendance, souls saved and rededications, answer the initiative's custom fields, and add notes.
3. `POST /outreach/store/{initiative}` (throttle 30/h). `OutreachSessionService` normalises the location, stores any file answers on the `public` disk, snapshots `report_state_id`, and dedupes on `idempotency_key`.
4. Side effects: the `OutreachSessionSubmitted` event emails the submitter. The observer sends a milestone notification (100/500/1k/5k/10k souls), a Big Outreach alert to Super Admins (attendance ≥ 1,000), and invalidates the dashboard cache.

### 3.3 Record an outreach (offline / PWA)
```mermaid
flowchart TD
    A[Submit form] --> B{navigator.onLine?}
    B -->|yes| C[Normal POST]
    B -->|no| D{Any file inputs filled?}
    D -->|yes| E[Refuse: files can't be queued]
    D -->|no| F["Queue JSON + UUID in localStorage"]
    F --> G[online event / page load]
    G --> H["POST /outreach/offline-sync (JSON)"]
    H -->|2xx or duplicate key| I[Remove from queue]
    H -->|error| J[Retry later — capped retries]
```
The API equivalent is `POST /api/v1/outreach/sync`. Known gap: the client doesn't send `new_location_state_id`, so offline submissions that create a new location fail validation.

### 3.4 Reports & export
`/reports` → set filters (date, initiative, registrant state, account type, denomination, RCCG membership/region/province…) → **Export PDF** or **Export CSV** (throttle 10/h). The `GenerateReportExport` job is queued, and the page flashes a link to `/reports/export/download/{uuid}/{format}`. That link returns `202 Processing` until the file exists.

### 3.5 Data management (Super Admin)
- **Backup:** "Manual backup" dispatches `RunDatabaseBackup`. Backups are listed and downloadable.
- **Export all:** a ZIP of CSVs (outreach sessions, users, initiatives, locations, states).
- **Import:** upload a CSV and choose its type (`outreach_sessions` / `users` / `locations`). It's parsed into the session, previewed with validation, then executed. Row-level failures are counted, and successful rows are committed.

### 3.6 View As (Super Admin)
Top-nav "Admin View Switcher" → `POST /impersonation {role}` sets `session.view_as_role`, and a banner appears. `User::hasRole()` answers as that role for the actor's own requests, but data scoping still uses the super admin's own `state_id`, `partner_id` and initiatives. `DELETE /impersonation` ends it. Destructive gates (`manage-data`) check the **actual** role.

### 3.7 State diagnostics (Super Admin)
`/admin/state-diagnostics` lists users whose `state_id` doesn't resolve from `state_of_residence` (via `StateResolver` and `state_aliases`). The **Backfill** button fixes them in bulk.

### 3.8 Regional team nomination
Public: open the region's own link `/nominate?region=<slug>&k=<key>` → region heading (no dropdown) → 7 nominee cards (Chairman = Regional Coordinator / R4C Rep) → submitter card → confirm checkboxes (agreed by region; nominees consented) + privacy notice → Submit → confirmation with reference. The public page never reveals which regions have submitted. Google Analytics is not loaded on these pages.
Super Admin: `/admin/nominations` lists all regions with their link (Copy button) and status, the submissions, and the regions not yet submitted; `/admin/nominations/links` downloads the links CSV (region, link);  `/admin/nominations/export` downloads CSV; **Reset** (confirm prompt) deletes one submission, writes an `audit_logs` row (`nomination_reset`) and frees the region.

## 4. Role → landing dashboard

| Role | Dashboard view | Scoping source |
|---|---|---|
| Super Admin | `dashboard/super_admin` | Global (cached 10 min) |
| Partner Admin | `dashboard/ngo_admin` | `users.partner_id` |
| State Coordinator | `dashboard/state_coordinator` | `users.state_id` vs outreach state |
| Initiative Admin | `dashboard/initiative_admin` | `initiative_user` pivot |
| Light Bearer | `dashboard/light_bearer` | Own sessions |
