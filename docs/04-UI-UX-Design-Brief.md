# 04 — UI/UX Design Brief

> Light Bearers Hub · Documents the design system as implemented (`tailwind.config.js`, `resources/css/app.css`, `resources/views/**`) on 2026-09-23, plus known debt.

## 1. Design direction

**Hopeful, trustworthy, field-ready.** The brand is the Reach4Christ palette: deep green for growth/life with gold accents. The app shell (June 2026 refactor) is a modern "soft dashboard": light grey canvas, white rounded-3xl cards, subtle borders, generous whitespace, and a dark-green hero/tracker card for emphasis.

Primary users are Light Bearers on **phones in the field**. The most important interaction, recording an outreach, must be fast, thumb-friendly and forgiving of bad connectivity. Admin screens (analytics, reports, users) are desktop-first but must stay usable on mobile.

## 2. Color

Defined in `tailwind.config.js`:

| Token | Hex | Use |
|---|---|---|
| `brand-primary` / `primary-600` | `#006400` | Primary buttons, active nav, chart primary, PWA theme color |
| `brand-secondary` / `primary-300` | `#90EE90` | Highlights, tracker glow |
| `brand-accent` / `gold-500` | `#D4AF37` | Accents, milestones, badges |
| `brand-dark-green` / `primary-950` | `#1a4d2e` | Overlays, dark hero cards |
| `brand-dark-text` / `dark-gray` | `#2C3E50` | Headings on light backgrounds |
| `brand-medium-gray` / `medium-gray` | `#6B7280` | Secondary text |
| `brand-off-white` / `off-white` | `#F5F5F5` | Surfaces |
| App canvas (inline) | `#f4f6f8` | `body` background in `layouts/app` |
| Tracker gradient (CSS) | `#0f3d1f → #082210` | `.time-tracker-bg` |

The full `primary` (green) and `gold` scales are mapped, so `primary-600` means brand green. **Rule:** use `brand-*` or `primary-*` / `gold-*` tokens. Don't use raw hex or Tailwind `indigo-*`. Several views and components still hard-code `#006400` or use `indigo` focus rings (e.g. `components/text-input.blade.php`).

Status colours use Tailwind defaults: green for success, amber for View-As/warnings (e.g. `bg-amber-600` banner), and red for danger.

## 3. Typography

| Context | Font | Source |
|---|---|---|
| App (`layouts/app`) | **Plus Jakarta Sans** 300–800 | Google Fonts |
| Guest/auth (`layouts/guest`) | **Figtree** 400–600 | Bunny Fonts |
| Fallback stack | `Plus Jakarta Sans, Figtree, system sans` | `tailwind.config.js` |
| Timers / codes | Tailwind `font-mono` | — |

Patterns in use: page titles `text-2xl`/`3xl font-extrabold tracking-tight`, card eyebrow labels `text-xs font-semibold uppercase tracking-wider text-gray-400`, and big KPI numbers `text-3xl`/`4xl font-extrabold`.

**Recommendation:** load one font family on both layouts (Plus Jakarta Sans) so auth → app doesn't change typeface.

## 4. Layout conventions

- **App shell:** a fixed left `x-sidebar` on desktop, a slide-over plus floating button on mobile, and `x-top-nav` (search placeholder, View-As switcher, notifications, user). Content sits on the `#f4f6f8` canvas.
- **Cards:** `rounded-3xl bg-white border border-gray-100 p-6 shadow-sm`. KPI rows are a 4-up grid on desktop, 2-up or stacked on mobile.
- **Dashboards** follow one template per role: header + CTA → KPI cards → analytics chart + reminders → leaderboard/recent activity + progress gauge + tracker.
- **Forms:** Breeze components (`x-text-input`, `x-input-label`, `x-input-error`, `x-primary-button`, `x-secondary-button`, `x-danger-button`) plus `x-multi-select` for initiative pickers.
- **Flash & banners:** success/export-ready banners and the amber View-As banner in `layouts/app`. There's also a PWA install banner.
- **Motion:** `.btn-hover-effect` (lift + shadow), `animate-blob` background blobs on guest pages, and a thin custom scrollbar.

## 5. Components

| Component | File | Notes |
|---|---|---|
| Sidebar / sidebar link | `components/sidebar*.blade.php` | Desktop + mobile variants duplicated in one file |
| Top nav | `components/top-nav.blade.php` | Includes Admin View Switcher (Super Admin) |
| Buttons | `primary-button`, `secondary-button`, `danger-button` | |
| Inputs | `text-input`, `input-label`, `input-error` | Focus ring still indigo |
| Dropdown | `dropdown`, `dropdown-link` | Alpine |
| Modal | `modal` | Alpine |
| Multi-select | `multi-select` | No keyboard nav or ARIA; placeholder hard-coded to "Search initiatives..." |
| Footer, logo | `footer`, `application-logo` | |
| Charts | Inline Chart.js in `analytics/index`, `reports/*`, dashboards | Brand green primary series |

## 6. Accessibility

Target **WCAG 2.2 AA**. Current state:
- ✅ Semantic Blade forms with labels via `x-input-label`, and server-side error messages per field.
- ✅ The primary green `#006400` on white passes AA for text (~7.4:1).
- ⚠️ Gold `#D4AF37` on white fails for text (~2.1:1). Use it only for decoration, or on dark green.
- ⚠️ `text-gray-400` eyebrow labels on white are about 2.5:1, which fails AA for small text. Use `gray-500` or darker.
- ⚠️ `multi-select` lacks `role="listbox"`, `aria-expanded` and keyboard support.
- ⚠️ Icon-only buttons (tracker play/pause, mobile FAB) need `aria-label`s.
- ⚠️ The mobile sidebar FAB and PWA install banner both sit at `bottom-4 right-4` and overlap.
- ⚠️ Charts have no text/table alternative.
- ⚠️ There's a lot of inline `<script>`, which blocks a strict CSP (a security concern rather than an a11y one).

## Known UI debt

The **June 2026 dashboard refactor** (`803e930`) pulled in a project-management template ("Donezo") without fully adapting it:

| Placeholder | Where | Suggested fix |
|---|---|---|
| Brand text **"Donezo"** | `components/sidebar.blade.php` | Replace with the product name and logo |
| Nav labels **Tasks / Calendar / Team / Settings / Help** | sidebar | → Record Outreach / My History / Users / Profile / Reports |
| Static **"12+"** badge on "Tasks" | sidebar | Remove, or show the real pending-offline-queue count |
| **"Search task" ⌘F** box | top-nav | Wire it to outreach search, or remove it |
| **Time Tracker** widget (fake 01:24:08 timer) | all dashboards | Remove, or repurpose as "time since last report" |
| **"41% Project Ended"** gauge | all dashboards | Bind to a real metric (e.g. % of weekly goal) or remove |
| Hard-coded reminder times ("02.00 pm – 04.00 pm") | dashboards | Bind to real data or remove |
| KPI labels "Ended Projects", "Running Projects", "Pending Project" | super_admin dashboard | → Outreaches, Active Light Bearers, Active Initiatives |
| "Team" link visible to Light Bearers (403 on click) | sidebar | Gate it the same way as Analytics |
| Initiatives not in sidebar | sidebar | Add for Super and Initiative Admins |

Other debt: `layouts/navigation.blade.php` appears unused, `outreach/create` shows a duplicate error summary, there's no print stylesheet for the PDF view, and the PWA `start_url` is `/dashboard`, which sends logged-out users through redirects.
