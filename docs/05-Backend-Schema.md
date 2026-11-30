# 05 — Backend Schema & API

> Light Bearers Hub · Derived from the 27 migrations in `database/migrations/`, models in `app/Models/` and `routes/*.php` on 2026-09-23.
> Production DB: MySQL 8.4. Tests and local dev: SQLite. Change the schema **only via new migrations**, and update this doc in the same change.

## 1. Entity-relationship diagram (domain tables)

```mermaid
erDiagram
    roles ||--o{ users : "role_id"
    roles }o--o{ permissions : "permission_role"
    partners ||--o{ users : "partner_id"
    states ||--o{ users : "state_id (no FK)"
    rccg_regions ||--o{ rccg_provinces : "rccg_region_id"
    rccg_regions ||--o{ users : "rccg_region_id"
    rccg_regions ||--o| region_nominations : "rccg_region_id (unique)"
    region_nominations ||--|{ region_nominees : "region_nomination_id"
    rccg_provinces ||--o{ users : "rccg_province_id"
    users }o--o{ initiatives : "initiative_user (admins)"
    users ||--o{ outreach_sessions : "user_id (submitter)"
    initiatives ||--o{ outreach_sessions : "initiative_id"
    locations ||--o{ outreach_sessions : "location_id"
    states ||--o{ locations : "state_id (no FK)"
    states ||--o{ outreach_sessions : "report_state_id"
    states ||--o{ state_aliases : "state_id"
    users ||--o{ saved_filters : "user_id"
    users ||--o{ email_verification_codes : "user_id"
    users ||--o{ audit_logs : "user_id (actor)"
    users ||--o{ notifications : "notifiable (morph)"
```

## 2. Domain tables

### `users` — Model `User` (Auditable, HasApiTokens, Notifiable)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | Full name, or contact person for group/church |
| email | string unique | |
| google_id, facebook_id | string nullable unique | Social login |
| avatar | string nullable | |
| email_verified_at | timestamp nullable | Required for `/dashboard` |
| password | string **nullable** | Null for social-only users |
| role_id | FK → roles, nullOnDelete, indexed | New sign-ups get `light_bearer` |
| state_id | bigint nullable | ⚠️ No FK or index. Resolved from `state_of_residence` via `StateResolver` on save |
| partner_id | FK → partners nullable, nullOnDelete | Partner Admin scoping |
| phone | string nullable | |
| state_of_residence | string nullable | Free text from registration |
| address | text nullable | |
| is_rccg_member | boolean default true | |
| account_type | string nullable | `individual` \| `group` \| `church` |
| rccg_region_id | FK → rccg_regions nullable | Required if RCCG member |
| rccg_province_id | FK → rccg_provinces nullable | Must belong to the region |
| denomination | string nullable | Required for `individual` |
| organization_name / _website / _social | string nullable | Required name for group/church |
| region, parish_name | string nullable | **Legacy**, superseded by the RCCG FKs |
| profile_photo_path | string(2048) nullable | |
| remember_token, timestamps | | |

### `roles` — Model `Role`
`id`, `name` (unique slug), `label`, timestamps. Seeded names: `super_admin`, `initiative_admin`, `state_coordinator`, `light_bearer`, `ngo_admin` (label "Partner Admin").

### `permissions` + `permission_role` — Model `Permission`
`permissions`: `id`, `name`, `slug` (unique), timestamps. The `permission_role` pivot has a composite PK and cascades on delete.
Seeded slugs: `initiatives.create`, `initiatives.view_all`, `outreach.submit`, `outreach.view_own`, `outreach.view_state`, `outreach.view_all`, `users.manage`. ⚠️ **Nothing in the app checks these.** Authorization uses `hasRole()`, policies and Gates. `ngo_admin` has no permissions assigned.

### `partners` — Model `Partner`
`id`, `name`, `type` (Church / NGO / Student Fellowship, free text), timestamps. There is no CRUD UI; partners are created via DB or import.

### `initiatives` — Model `Initiative` (SoftDeletes, Auditable)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string | |
| description | text nullable | |
| status | string default `active` | `active` \| `inactive` \| `draft`. No DB constraint. |
| custom_fields | json nullable | Array of `{label, description?, type, required?, options?}`. Types: `text`, `textarea`, `number`, `boolean` (Yes/No), `date`, `date_range`, `select` (comma-separated `options`), `file`. Answers are not validated against this schema |
| deleted_at, timestamps | | |

### `initiative_user` (pivot)
`initiative_id` FK cascade, `user_id` FK cascade, composite PK. Assigns Initiative Admins.

### `locations` — Model `Location`
`id`, `name`, `state_id` (⚠️ no FK, indexed), `lga_id` (nullable, unused — there's no LGA table), `type` (School, Campus, Crusade Ground, Street…), `address` text, timestamps. Created on the fly from the outreach form, with normalisation to avoid duplicates.

### `outreach_sessions` — Model `OutreachSession` (SoftDeletes, Auditable, Observer)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| initiative_id | FK → initiatives | indexed |
| location_id | FK → locations | indexed |
| report_state_id | FK → states nullable, nullOnDelete | Snapshot of the state at submission time. Legacy rows fall back to `locations.state_id` |
| user_id | FK → users | Submitter (Light Bearer). Indexed |
| attendance | int default 0 | 0–100,000 |
| souls_saved | int default 0 | 0–100,000 |
| rededications | int default 0 | 0–100,000 |
| session_data | json nullable | Answers to the initiative's custom fields. File answers are stored as `public` disk paths |
| notes | text nullable | ≤ 5,000 chars |
| idempotency_key | string(64) nullable **unique (global)** | UUID from the client. Dedup is per user in the service; the DB constraint is global |
| deleted_at, timestamps | | `created_at` is the only date. There's no separate "outreach date" |

Indexes: `(initiative_id, created_at)`, `(report_state_id, created_at)`, `(user_id, created_at)`, plus single-column FKs.

### `states` — Model `State`
`id`, `name`, `code` (≤10, nullable), timestamps. Seeded with Nigerian states + FCT by the idempotent `StateSeeder` (`updateOrCreate` on name). There's no unique index on `name`.

### `state_aliases` (no model; accessed by `StateResolver`)
`id`, `state_id` FK cascade, `alias` unique (lowercase), timestamps. Seeded with FCT/Abuja variants. Resolver cache: 24 h, global key.

### `rccg_regions` / `rccg_provinces` — Models `RccgRegion`, `RccgProvince`
Regions: `id`, `name` unique. Provinces: `id`, `rccg_region_id` FK cascade, `name` unique, index `(rccg_region_id, name)`. Seeded from `database/seeders/data/rccg_directories.csv`, plus an "R4C Team" region/province added by migration.

### `region_nominations` / `region_nominees` — Models `RegionNomination`, `RegionNominee` (added 30 Nov 2026)
`region_nominations`: `id`, `rccg_region_id` FK cascade **unique** (one submission per region), `reference` unique (`NOM-XXXX`), `submitter_name`, `submitter_phone`, `submitter_email` null, `submitter_role` null, `ip_address` null, timestamps. `region_nominees`: `id`, `region_nomination_id` FK cascade, `position` (`chairman`, `vice_chairman`, `secretary`, `member_1`..`member_4`), `position_order` 1-7, `full_name`, `phone` (`+<cc><number>`, built by `App\Support\PhoneNumber::normalize`: trunk zero dropped, a full international number typed in the national box is not double-prefixed), `email` null, timestamps; unique `(region_nomination_id, position)`. The "R4C Team" pseudo-region is excluded from nominations (`RccgRegion::nominatable()`). Migration `2026_11_30_000000_create_region_nominations_tables`. Resets write `audit_logs.action = nomination_reset` with region, reference, submitted_at and nominee count only (no contact details). CSV exports write `nomination_export` / `nomination_links_export`. Retention: nominations are to be deleted after 31 Dec 2027 (manual until a scheduled job exists). Env: `NOMINATION_LINK_SECRET` (falls back to `APP_KEY`).

### `saved_filters` — Model `SavedFilter`
`id`, `user_id` FK cascade, `name`, `filters` json (unvalidated), `is_default` bool, `is_shared` bool, timestamps.

### `email_verification_codes` — Model `EmailVerificationCode`
`id`, `user_id` FK cascade, `code_hash`, `expires_at`, `attempts` smallint, timestamps. Index `(user_id, expires_at)`.

### `audit_logs` — Model `AuditLog`
`id`, `user_id` FK set-null (actor), `action`, `auditable_type`, `auditable_id`, `old_values` json, `new_values` json, `ip_address`, `user_agent`, timestamps. Index `(auditable_type, auditable_id)`. Written by the `App\Traits\Auditable` trait on created/updated/deleted. ⚠️ User snapshots include the password hash. There is no retention policy.

## 3. Framework tables
`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications` (uuid PK, morph `notifiable`, `data` text, `read_at`), `personal_access_tokens` (Sanctum; no tokens are issued anywhere).

## 4. Derived rules the schema relies on

- **Outreach state** = `COALESCE(outreach_sessions.report_state_id, locations.state_id)`. Where it's used today:
  - Consistent: `OutreachAnalyticsQuery`, `OutreachSessionPolicy::view`, the API state stats.
  - ⚠️ Still `report_state_id` only: `ReportController::buildQuery`, `OutreachSessionController::index`, `Api/V1/OutreachController`.
- **User state** is resolved from `state_of_residence` through `state_aliases` on save. Super Admins can bulk-fix mismatches in `/admin/state-diagnostics`.
- **Idempotency:** the same user + same key returns the existing row. A different user with the same key gets a validation error.

---

## 5. API surface

### 5.1 JSON API — `routes/api.php` (prefix `/api/v1`, `auth:sanctum` + `throttle:api` = 120/min/user)
| Method | Path | Controller | Notes |
|---|---|---|---|
| GET | `/api/v1/user` | closure → `UserResource` | Current user |
| GET | `/api/v1/initiatives` | `Api\V1\InitiativeController@index` | |
| GET | `/api/v1/initiatives/{id}` | `@show` | |
| GET | `/api/v1/outreach` | `Api\V1\OutreachController@index` | Cursor-paginated, role-scoped. ⚠️ A State Coordinator with no `state_id` falls through unfiltered and sees all rows |
| POST | `/api/v1/outreach` | `@store` | Same validation as web |
| GET | `/api/v1/outreach/{id}` | `@show` | Policy-checked |
| POST | `/api/v1/outreach/sync` | `SyncOutreachController` | Offline submission with `idempotency_key`, throttle 60/h |
| GET | `/api/v1/stats/dashboard` | `StatsController@dashboard` | Light Bearer / State Coord / Super. ⚠️ Partner Admin gets global stats |

Auth is the Sanctum SPA cookie (same-origin). There's no `/api/v1/login` and no token issuance.

### 5.1b Public endpoints (no auth) — nominations
| Method | Path | Purpose | Guard |
|---|---|---|---|
| GET | `/nominate?region=<slug>&k=<key>` | Nomination form for one region. `k` = first 16 hex of `HMAC-SHA256('nominate:'.region_id, NOMINATION_LINK_SECRET or APP_KEY)`, compared with `hash_equals`. Rotating the secret invalidates every link | signed link |
| POST | `/nominate` | Store nomination (hidden `region_id` + `k` re-validated) | CSRF, throttle 30/10 min/IP, honeypot `website`, DB unique `rccg_region_id` |
| GET | `/nominate/received` | Reference page | session |

### 5.2 Web endpoints with side effects — `routes/web.php` (session + CSRF, `auth`)
| Method | Path | Purpose | Guard |
|---|---|---|---|
| POST | `/outreach/store/{initiative}` | Create outreach | throttle 30/h |
| POST | `/outreach/offline-sync` | Drain offline queue (JSON) | throttle 60/h |
| DELETE | `/outreach/{id}` | Soft delete | Super Admin |
| resource | `/initiatives` | index/create/store/edit/update | Policy. ⚠️ `show`/`destroy` routes exist but aren't implemented (500) |
| resource | `/users` | index/create/store/edit/update | Policy + assignable roles. ⚠️ `show`/`destroy` not implemented |
| GET | `/reports/export/{pdf,csv}` | Queue export job | throttle 10/h |
| GET | `/reports/export/download/{uuid}/{format}` | Fetch export (202 until ready) | ⚠️ Not bound to the requester |
| POST | `/data-management/backup/manual` | Queue backup | `manage-data` |
| GET | `/data-management/backup/download/{filename}` | Download backup | `manage-data` |
| GET | `/data-management/export/all` | ZIP of CSVs | `manage-data` |
| POST | `/data-management/import/{upload,execute}` | CSV import | `manage-data` |
| POST/DELETE/GET | `/filter-presets[/{id}[/default\|/load]]` | Saved filters | Owner (shared presets readable by all) |
| POST/DELETE | `/impersonation` | Start/stop View As | Actual Super Admin |
| POST | `/admin/state-diagnostics/backfill` | Fix user state_ids | Super Admin |
| GET | `/admin/nominations`, `/admin/nominations/export`, `/admin/nominations/links` | List + per-region links + pending regions; nominations CSV (audit `nomination_export`); links CSV (audit `nomination_links_export`) | Super Admin |
| DELETE | `/admin/nominations/{id}` | Reset (delete) one region's nomination, audit-logged | Super Admin |
| POST | `/notifications/{id}/read`, `/notifications/read-all` | Mark read | Owner |
| PATCH/DELETE | `/profile` | Update / delete account | Self |
| POST | `/verify-email` | Submit OTP | throttle 6/min |
| POST | `/email/verification-notification` | Resend OTP | throttle 2/min |

### 5.3 Authorization matrix (summary)
| Ability | Super | Initiative Admin | State Coord | Partner Admin | Light Bearer |
|---|---|---|---|---|---|
| Record outreach | ✅ | ✅ | ✅ | ✅ | ✅ |
| View outreach | all | assigned initiatives | own state | own partner's users | own |
| Delete/update outreach | ✅ | — | — | — | — |
| Create initiative | ✅ | — | — | — | — |
| Edit initiative | ✅ | assigned | — | — | — |
| Analytics | ✅ | scoped | scoped | ⚠️ unscoped | — |
| Reports | ✅ | scoped | scoped | ⚠️ unscoped | own |
| Manage users | ✅ (any role) | — | Light Bearers in own state (can only assign `light_bearer`) | — | — |
| Data management | ✅ (actual role) | — | — | — | — |
| View As | ✅ (actual role) | — | — | — | — |

Sources: `app/Policies/*`, the Gates in `AppServiceProvider`, and `UserController::assignableRoleIds`.
