# 01 — Product Requirements Document

> Light Bearers Hub (repo: `ROIP`) · Reverse-documented from the codebase on 2026-09-23.
> Items marked **(planned)** or **(TBD)** do not exist in code yet.

## 1. Overview

Light Bearers Hub is a ministry outreach tracking system for the **Reach4Christ** evangelism movement (RCCG-affiliated). Field workers ("Light Bearers") record each outreach session: where it happened, how many people attended, how many were saved and how many rededicated their lives. Coordinators and admins then see role-scoped dashboards, analytics and exportable reports across initiatives, Nigerian states and RCCG regions/provinces.

It is a server-rendered Laravel web app that installs as a **PWA**, so Light Bearers can record outreach from their phones — including offline, with submissions queued and synced when connectivity returns.

**Naming.** The product currently appears under several names. This needs a decision (see §8):
- "Light Bearers Hub" — README, PWA manifest (`LB Hub`)
- "Reach4Christ" / "Reach4Christ Hub" — `APP_NAME`, landing page, export filenames, email sender
- "Donezo" — sidebar logo text, left over from the June 2026 dashboard template refactor
- "ROIP" — repository name (expansion undocumented)

## 2. Goals

1. **Capture every outreach** with minimal friction in the field, including on poor or no connectivity.
2. **Measure impact** — souls saved, rededications and attendance — across initiatives, states, RCCG regions/provinces, partners and individuals.
3. **Give each leader a scoped view** of their own slice: their state, their initiatives, their partner organisation, or their personal record.
4. **Produce shareable reports** (PDF/CSV) for leadership and partners.
5. **Keep the data safe and recoverable** with scheduled backups, exports and controlled imports.

## 3. Target users & roles

Roles are stored in `roles` and seeded by `RoleSeeder`. Constants live in `App\Models\Role`.

| Role (label) | Persisted `name` | Who they are | Data scope |
|---|---|---|---|
| Super Admin | `super_admin` | Platform owners | Everything. Can "View As" other roles. |
| Initiative Admin | `initiative_admin` | Leads of specific outreach initiatives | Initiatives assigned via `initiative_user` |
| State Coordinator | `state_coordinator` | Oversees a Nigerian state | Outreach reported in their `state_id` |
| Partner Admin | `ngo_admin` ⚠️ | Leader of a partner org (church, NGO, fellowship) | Users with the same `partner_id` (dashboard only — see §8) |
| Light Bearer | `light_bearer` | Field evangelist. **Default role for every new sign-up.** | Their own submissions |

Registrants also declare an **account type**: `individual`, `group` or `church`. They also say whether they are an **RCCG member** (with region/province) or give their denomination.

## 4. Core features (built)

### 4.1 Accounts & onboarding
- Email/password registration with RCCG membership, account type, phone (country code + national), state of residence, address, and org details for groups/churches.
- **Email verification by 6-digit code** (hashed, 10-min expiry, attempt counter), required before `/dashboard`.
- Social login with **Google** and **Facebook**. Linking a provider to an existing email requires that account's password.
- Profile editing, password change and account deletion.

### 4.2 Initiatives
- Super Admins create initiatives with a name, description and status (`active` / `inactive` / `draft`).
- Each initiative defines **custom fields** (`text`, `textarea`, `number`, `boolean`, `date`, `date_range`, `select`, `file`) that appear on its outreach form.
- Initiative Admins are assigned to initiatives and can edit the ones they're assigned to.

### 4.3 Outreach recording
- Pick an active initiative → fill in location (existing, or new with type/state/address), attendance, souls saved, rededications, custom-field answers and notes.
- **Idempotency key** on every submission prevents duplicates from double-clicks and offline retries.
- **Offline queue** (PWA): submissions made offline are stored in `localStorage` and synced as JSON when back online. File fields cannot be queued.
- Outreach history with search/filters, detail view, and deletion (Super Admin only; soft delete).

### 4.4 Dashboards (one per role)
Headline totals (souls, outreaches, active Light Bearers/members, initiatives), recent outreach, leaderboards, and initiative performance — all scoped by role.

### 4.5 Analytics (`/analytics`)
Available to Super Admin, State Coordinator, Initiative Admin and Partner Admin. Includes KPI cards with period-over-period deltas, time series (day/week/month buckets), breakdowns by initiative, state, RCCG region/province, account type and RCCG vs non-RCCG, top performers, and data-quality stats (share of sessions with notes or custom answers). Filters: date range, initiatives, state, location, user, region/province.

### 4.6 Reports & exports (`/reports`)
Role-scoped report page with registration-based filters, a per-initiative report page, and **queued PDF and CSV exports**. Exports are generated by a job and downloaded via a tokenised link.

### 4.7 Saved filter presets
Users save named filter sets, mark one as default, and optionally share them.

### 4.8 User management (`/users`)
List/filter, create and edit users; assign role, state, partner and initiatives. Super Admins can assign any role. State Coordinators can only create and edit **Light Bearers in their own state**. Other roles have no access.

### 4.9 Notifications
In-app (database) and email: submission received, **soul-winner milestones** (100 / 500 / 1,000 / 5,000 / 10,000 cumulative souls), **big outreach alert** (attendance ≥ 1,000, to Super Admins), a weekly Monday reminder to report, and registration confirmation.

### 4.10 Data management (Super Admin only)
Manual and scheduled backups (daily 02:00 with 30 kept; weekly Sunday 03:00 with 12 kept), backup download, a full CSV ZIP export, and a 3-step CSV import (upload → preview/validate → execute) for outreach sessions, users and locations.

### 4.11 Admin tools
- **View As** — a Super Admin previews the UI as another role.
- **State diagnostics** — find users whose `state_id` doesn't match their state of residence, and backfill it.

### 4.12 Public surface
Landing page (`/`), the nomination form (`/nominate`, not indexed), `sitemap.xml`, and `robots.txt`, which disallows every app route.

### 4.13 Regional team nomination (added 30 Nov 2026)
The meeting decided that each RCCG region nominates a 7-person Reach4Christ team: Chairman (the Regional Coordinator, who also acts as the R4C Rep), Vice Chairman, Secretary and Members 1-4. A public page, `/nominate` (no login, but reached only through a **per-region signed link** sent to each region), lets one person per region submit the names, phone/WhatsApp numbers and optional emails, plus their own contact details. **One submission per region, ever** (DB unique constraint). The submitter gets a reference code (`NOM-XXXX`) and, if they gave an email and mail is configured, a receipt. The page shows a privacy notice (NDPA: purpose, admin-only access, kept until 31 Dec 2027, contact info@reach4christ.org) and requires a consent confirmation; it never reveals which other regions have submitted. Super Admins review submissions and copy/download the region links at `/admin/nominations`, see which regions haven't submitted, export CSV, and can reset one region so it can resubmit (audit-logged). The prayer-watch slot picker is a separate, later feature.

## 5. User stories

**Light Bearer**
- As a Light Bearer, I can record an outreach from my phone in under a minute, so reporting doesn't get in the way of ministry.
- As a Light Bearer with no signal, I can still submit, and the app syncs later without creating duplicates.
- As a Light Bearer, I can see my total souls saved and get celebrated when I reach a milestone.

**State Coordinator**
- As a State Coordinator, I can see every outreach reported in my state and who the top Light Bearers are.
- As a State Coordinator, I can manage the Light Bearers in my state.

**Initiative Admin**
- As an Initiative Admin, I can see performance and recent sessions for the initiatives I run, and edit their form fields.

**Partner Admin**
- As a Partner Admin, I can see how my organisation's members are doing, including their souls saved and leaderboard.

**Super Admin**
- As a Super Admin, I can create initiatives with custom questions, see national analytics, export reports for leadership, manage users and roles, and back up or restore data.
- As a Super Admin, I can "view as" another role to check what they see.

## 6. Success metrics (proposed — none are instrumented today)

The app computes impact totals, but no **product** metrics are defined or tracked. Proposed:

| Metric | Why | Source |
|---|---|---|
| Weekly active reporters (distinct `user_id` with ≥1 session per week) | Adoption among Light Bearers | `outreach_sessions` |
| Registration → verified → first outreach conversion | Onboarding health | `users`, `outreach_sessions` |
| Median time from outreach to report | Reporting friction | Needs an "outreach date" field (TBD — today only `created_at` exists) |
| Offline sync success rate | PWA reliability | Needs client telemetry (TBD) |
| Share of sessions with notes/custom answers | Data quality | Already on the Analytics page |
| Report exports per month | Leadership usage | Needs an audit event (TBD) |

Google Analytics is loaded on pages (`partials/google-tag`), but no events or goals are defined.

## 7. Out of scope (currently)

- A native mobile app. The PWA is the mobile channel. Sanctum API routes exist, but there is no token-issuing login endpoint.
- Donations or payments, event management, and content publishing.
- Multi-country geography. States are Nigerian states.

## 8. Open questions / product decisions needed

1. **Product name.** Pick one name ("Light Bearers Hub" vs "Reach4Christ Hub") and remove the "Donezo" template branding.
2. **Partner Admin boundary.** The dashboard is scoped to `partner_id`, but analytics, reports and the API stats endpoint are still unscoped. What exactly should a partner see?
3. **Dashboard template placeholders.** The June 2026 redesign introduced non-functional widgets: a Time Tracker, a hard-coded "41% Project Ended" gauge, fixed reminder times, "Search task", and "Tasks 12+" / "Calendar" / "Help" nav labels. Keep them (and wire them up) or remove them?
4. **Outreach date.** Sessions only have `created_at`. Should users enter the actual outreach date, so that offline or late reports land in the right period?
5. **Unverified users.** Only `/dashboard` requires a verified email. Should the rest of the app require it too?
6. **PII in exports.** Should exports for non-super roles include phone, email and address?
7. **ROIP.** What does it stand for? Should it appear anywhere user-facing?

Many more technical open questions are in [`../ASSESSMENT_2026-05-12.md`](../ASSESSMENT_2026-05-12.md), under "Questions for the project owner".

## Related docs
- [02-TRD](02-TRD.md) · [03-App-Flow](03-App-Flow.md) · [04-UI-UX-Design-Brief](04-UI-UX-Design-Brief.md) · [05-Backend-Schema](05-Backend-Schema.md) · [06-Implementation-Plan](06-Implementation-Plan.md)
- Existing: [GUIDE](GUIDE.md) · [OPERATIONS](OPERATIONS.md) · [HOSTINGER_VPS_DOCKER](HOSTINGER_VPS_DOCKER.md) · [PROJECT_PRESENTATION_PLAYBOOK](PROJECT_PRESENTATION_PLAYBOOK.md)
