# 06 — Implementation Plan & Status

> Light Bearers Hub · Status as of **2026-09-23** (`main` @ `803e930`, 116/116 tests passing).
> Built from git history, the code, and [`ASSESSMENT_2026-05-12.md`](../ASSESSMENT_2026-05-12.md). Each open assessment item was re-checked against the current code. Many were fixed in `c82d0d6` (2026-05-18).
> **Keep this current:** tick items off and move phases to ✅ in the same PR that lands them.

Legend: ✅ done · 🟡 partial · ⬜ not started

## Part A — What's been built (history)

| Phase | When | Scope | Status |
|---|---|---|---|
| 0. Foundation | Jan 2026 | Laravel 12 skeleton, Breeze auth, initiatives/locations/outreach schema, Tailwind + Vite | ✅ |
| 1. RBAC & scoping | Jan 2026 | Roles, permissions tables, partners, `initiative_user`, states, role dashboards, policies | ✅ (permissions tables unused) |
| 2. Auth extensions | Jan–Feb 2026 | Google/Facebook login, social-link password gate, 6-digit OTP email verification | ✅ |
| 3. Registration profile | Feb 2026 | RCCG membership, account type, org fields, RCCG region/province directory (CSV seed) | ✅ |
| 4. Analytics & reports | Jan–Mar 2026 | `OutreachAnalyticsQuery`, `/analytics`, `/reports`, queued PDF/CSV exports, saved filter presets | ✅ |
| 5. Data management | Jan–May 2026 | Backups (scheduled + manual job), ZIP export, 3-step CSV import | ✅ |
| 6. PWA & offline | Feb 2026 | Manifest, service worker, offline queue + JSON sync, idempotency keys | 🟡 (see B2) |
| 7. Reporting-state accuracy | Feb–Mar 2026 | `report_state_id` snapshot, state aliases, state diagnostics + backfill, composite indexes | 🟡 (scoping not unified — B1) |
| 8. Ops | Feb 2026 | Dockerfile, Compose (app/queue/scheduler/MySQL), Hostinger VPS guide | 🟡 (see B4) |
| 9. Hardening pass #1 | May 2026 (`c82d0d6`) | Data mgmt → super-admin only (`manage-data` gate); partner-admin dashboard scoped; role-escalation guard; idempotent `StateSeeder`; `fputcsv` exports; MySQL creds via defaults file; manual backups queued; +11 test files | ✅ |
| 10. Dashboard redesign | Jun 2026 (`803e930`) | New sidebar/top-nav/dashboards, Plus Jakarta Sans | 🟡 (template placeholders left in — B3) |
| 11. Six core docs | Sep 2026 | `docs/01`–`06` | ✅ |
| 12. Regional team nominations | 30 Nov 2026 | Public `/nominate`, `region_nominations`/`region_nominees`, per-region signed links (`NOMINATION_LINK_SECRET`), privacy notice + consent, Super Admin list + links CSV + CSV + reset, GitHub Actions test workflow | ✅ (PR `feat/region-nominations`; needs `php artisan migrate` in production) |
| 13. Prayer-watch slot picker | Dec 2026 | Separate PR | ⬜ |

## Part B — Roadmap (pending work, in priority order)

Dependencies are noted. The IDs refer to assessment findings (e.g. `A#3`).

### B1. Authorization & scoping correctness — **do first**
| # | Task | Ref | Status |
|---|---|---|---|
| 1 | Bind export downloads to the requester (store `user_id` with the token, or use `URL::signedRoute`) | A#3 | ⬜ |
| 2 | Partner Admin scoping in `OutreachAnalyticsQuery::base()`, `ReportController::buildQuery`, `Api/V1/StatsController` (+ tests) | A#2 | 🟡 dashboard + outreach history done |
| 3 | One shared state-coordinator scope (`COALESCE(report_state_id, locations.state_id)`) used by `ReportController`, `OutreachSessionController`, `Api/V1/OutreachController` | A#9 | 🟡 analytics/policy/API stats done |
| 4 | Fix: in `Api/V1/OutreachController@index`, a State Coordinator with no `state_id` sees **all** rows (the web controller correctly returns none) | new | ⬜ |
| 5 | Add `verified` middleware to the whole `auth` app group (except verify-email/logout) | A#17 | ⬜ |
| 6 | Implement or exclude `show`/`destroy` on the `users` and `initiatives` resources (currently 500) | A#13 | ⬜ |
| 7 | Replace default password `password` on imported users with an invite/reset flow | A#12 | ⬜ |
| 8 | Throttle `/login`, `/register`, `/forgot-password`, `/auth/{provider}` | A#20 | ⬜ |
| 9 | Decide on the Partner Admin data boundary (product question — PRD §8.2) | Q1 | ⬜ **blocks #2** |

### B2. Offline / outreach integrity
| # | Task | Ref | Status |
|---|---|---|---|
| 1 | Server rejects non-JSON on `/outreach/offline-sync` and `/api/v1/outreach/sync` (415) | A#10 | ⬜ |
| 2 | Send `new_location_state_id` in the offline payload (`resources/js/app.js`) | A#42 | ⬜ |
| 3 | Per-user idempotency unique index `(user_id, idempotency_key)` replacing the global one | A#6 | 🟡 service handles it; DB still global |
| 4 | Validate `answers.*` against the initiative's `custom_fields` (types, select options, file mime/size) and move uploads to a private disk | A#43 | ⬜ |
| 5 | Add an "outreach date" field so late or offline reports land in the right period (product decision — PRD §8.4) | new | ⬜ |

### B3. UI cleanup after the template refactor (see [04 — Known UI debt](04-UI-UX-Design-Brief.md#known-ui-debt))
| # | Task | Status |
|---|---|---|
| 1 | Replace "Donezo" branding; settle on one product name (PRD §8.1) | ⬜ |
| 2 | Rename nav: Tasks→Record Outreach, Calendar→My History, Team→Users, Settings→Profile, Help→Reports; remove the "12+" badge; gate "Team" by role; add Initiatives | ⬜ |
| 3 | Remove or wire up the Time Tracker, the "41%" gauge, the fixed reminder times and "Search task" | ⬜ |
| 4 | Fix the super-admin KPI labels ("Ended/Running/Pending Projects") | ⬜ |
| 5 | Accessibility: `multi-select` ARIA/keyboard support, `aria-label`s on icon buttons, raise `gray-400` label contrast, fix FAB/install-banner overlap | ⬜ |
| 6 | Use one font across the guest and app layouts; swap indigo focus rings for brand tokens | ⬜ |

### B4. Security & ops hardening
| # | Task | Ref | Status |
|---|---|---|---|
| 1 | Restrict `trustProxies` to known proxy IPs | A#19 | ⬜ |
| 2 | Nginx security headers + HSTS; `server_tokens off` | A#32 | ⬜ |
| 3 | Bundle Chart.js via Vite (it's already in `package.json`) instead of the CDN | A#31 | ⬜ |
| 4 | Strip `password`/`remember_token` from `Auditable` snapshots; add audit rows for impersonation, exports, imports and backups; add `restored` events | A#15, A#18, A#46 | ⬜ |
| 5 | Off-host, encrypted backups + a documented restore drill | A#14 | ⬜ |
| 6 | Tune PHP-FPM `pm.*`; add a Compose healthcheck on `/up`; resolve the Redis-vs-no-extension mismatch | A#29, A#30, A#35 | ⬜ |
| 7 | Reconcile `.env.production.example` (sqlite, `SESSION_ENCRYPT=false`) with the MySQL docs | A#33, A#34 | ⬜ |
| 8 | Retention: `queue:prune-failed`, audit log and notification pruning | A#41 | ⬜ |
| 9 | CSV formula-injection neutralisation (prefix `=+-@` cells) in both exports | A#7 | 🟡 `fputcsv` done; neutralisation not |
| 10 | Repo hygiene: fix the out-of-sync `package-lock.json` so `npm ci` works (Docker build uses it); triage `npm audit` (10 vulns) | new (2026-09-23) | ⬜ |

### B5. Performance & scale
| # | Task | Ref | Status |
|---|---|---|---|
| 1 | Cache analytics aggregates per user and filter hash; invalidate from the observer | A#21 | ⬜ |
| 2 | Do the time-series bucketing in SQL instead of PHP | A#21 | ✅ `GROUP BY DATE()` then week/month rollup in PHP (`c82d0d6`) |
| 3 | Backfill `report_state_id`, make it NOT NULL, and drop `COALESCE` from the queries | A#50 | ⬜ depends on B1.3 |
| 4 | Queue the `BigOutreachAlert` / milestone notifications | A#40 | ⬜ |

### B6. Architecture (longer-term)
| # | Task | Status |
|---|---|---|
| 1 | Either use the `permissions` tables for authorization or drop them | ⬜ |
| 2 | Rename the `ngo_admin` slug to `partner_admin` with a data migration | ⬜ |
| 3 | Decide on Sanctum tokens: add `/api/v1/login` with abilities and expiry, or remove `HasApiTokens` and the migration | ⬜ |
| 4 | Make View As real impersonation, or document it as UI-only | ⬜ |
| 5 | Versioned, typed initiative custom-field schema | ⬜ |
| 6 | Service-worker background sync + an IndexedDB queue | ⬜ |
| 7 | Factories for every model; JS tests for the offline queue | ⬜ |
| 8 | Instrument the product metrics from [PRD §6](01-PRD.md#6-success-metrics-proposed--none-are-instrumented-today) | ⬜ |

## Part C — Suggested sequencing

```mermaid
flowchart LR
    Q[Product decisions<br/>PRD §8] --> B1
    B1[B1 Auth & scoping] --> B5[B5 Perf]
    B1 --> B2[B2 Offline integrity]
    B3[B3 UI cleanup] -.parallel.-> B1
    B4[B4 Security & ops] -.parallel.-> B2
    B2 --> B6[B6 Architecture]
    B5 --> B6
```

B3 (UI cleanup) is independent and low-risk, and can run alongside B1. B4 items are mostly independent of each other.

## Part D — Definition of done (every change)
1. The smallest relevant test passes, then `composer test` and `npm run build` pass.
2. Role and scoping changes have a test in `RbacBoundaryTest` or a dedicated scoping test.
3. Web and API/offline paths stay in parity for outreach changes.
4. Update `05-Backend-Schema.md` for schema or API changes, and update this file's status.
