# Project Progress — Dinner, Dammit

> Session continuity file. Read alongside `AGENTS.md`, `DECISIONS.md` and the specification documents. See AGENTS.md "Session Continuity and Model Handoffs" for required handoff practices.

## Current project state

- **Phase:** Phase 1 — Foundation ("The Kitchen works") is complete.
- **Next milestone:** Phase 2 — The Menu ("Ideas worth eating").
- **Stack:** Laravel 13.46 / PHP 8.4, Inertia.js 3 + React 19 + TypeScript, Tailwind CSS 4, MySQL 8.4, Laravel Fortify.
- **Git state:** Application scaffold, Phase 1 features, tests and documentation are committed as the Phase 1 milestone (see `git log`).
- **Database:** Local MySQL database `dinner_dammit`; tests run on SQLite `:memory:` via `phpunit.xml`.

## Phase 1 — completed

### Foundation and design system

- Laravel 13 skeleton merged into the existing documentation repository; `AGENTS.md` and `CLAUDE.md` preserved.
- Inertia 3, React 19, TypeScript, Vite 8 and Tailwind CSS 4 configured (`vite.config.ts`, `tsconfig.json`, `resources/js/app.tsx`, `resources/views/app.blade.php`).
- Design tokens centralized in `resources/css/app.css` as Tailwind v4 `@theme` variables. Light mode only.
- Fraunces headings and DM Sans interface text self-hosted through `@fontsource-variable/*`.
- Reusable primitives: `Button`/`LinkButton`, `Field`/inputs/select/textarea/checkbox, `Card`, `Badge`, `Alert`, `Dialog`, `EmptyState`, `PageHeader`, `Wordmark`, `Avatar`, `FlashMessages`.
- Layouts: responsive app shell (desktop header, mobile bottom navigation with safe-area spacing) and centered auth layout.
- Screens delivered: Login, Register, Forgot Password, Reset Password, Verify Email, Onboarding, Today, Kitchen, invitation page, branded 404, plus placeholder Planner/Menu/History screens for Phase 2/3.
- Favicon and web app manifest added.

### Authentication (Fortify)

- Features: registration, password reset, email verification. Two-factor, passkeys and profile-update features removed.
- Registration sends a verification email automatically (`User implements MustVerifyEmail`).
- Inertia bindings for all Fortify views; login rate limiting (5/minute).
- Home redirect: `/today`; root `/` redirects to `/today`.

### Households, ownership and isolation

- `households`, `household_user` and `household_invitations` migrations.
- `HouseholdRole` enum (`owner`, `member`); `Household` and `HouseholdInvitation` models with typed relations and factories.
- Household creation is transactional and attaches the creator as sole owner (`HouseholdService`).
- `HouseholdPolicy`: owners manage settings, invitations, member removal and deletion; members may view and leave.
- Household settings are version-protected (integer `version`): updates use an atomic conditional write and stale versions are rejected with a reload prompt instead of overwriting another tab's changes.
- All household route actions resolve records through `$user->households()->findOrFail(...)`, so guessed IDs return 404 without disclosing existence.
- `EnsureHouseholdMember` middleware resolves the current household from the session, verifies membership and redirects users without a household to onboarding.
- Shared Inertia props: authenticated user, current household, household list, flash messages, status and validation errors.
- Multiple memberships supported; header household switcher plus "Your Kitchens" list on the Kitchen page.
- Owner cannot leave; owners delete the household through a typed-name confirmation dialog. Members can leave or be removed.

### Invitations

- 48-byte cryptographically random tokens; only SHA-256 hashes stored.
- Configurable expiry (`INVITATION_EXPIRY_DAYS`, default 7 days).
- Single-use acceptance in a transaction with `lockForUpdate`, duplicate-membership protection and verified-email matching.
- Creating an invitation revokes an earlier pending invitation for the same email; invitations are revocable.
- Rate limits: invitation creation 10/min, acceptance 10/min, public invitation page 30/min.
- Invitation page is public (guests can see the Kitchen name and invited email); acceptance requires authentication and a verified matching email.
- Invitation email is a styled Blade mailable; for local log-mailer development the raw invitation link is shown once on the Kitchen page to the inviter.

### Timezone

- Browser-detected IANA timezone on onboarding; server-side validation via `DateTimeZone` identifiers.
- Configurable fallback (`HOUSEHOLD_FALLBACK_TIMEZONE`, default `UTC`), also used when the submitted value is invalid.
- Household timezone editable by the owner; no scheduled meal dates exist yet, so no date-shifting behavior is exercised until Phase 3.

### Product rebrand

- Product renamed from "What the Hell's for Dinner?" to **Dinner, Dammit**; tagline unchanged ("Dinner. Figured out.").
- Updated documentation titles, UI wordmark, page metadata, invitation email, favicon/manifest labels, ARIA labels, `APP_NAME`, mail-from domain, Composer/npm metadata and the local database name (`dinner_dammit`).
- Re-verified after the rename: `php artisan test` (53 tests, 371 assertions), `npm run typecheck`, `npm run build`, Pint.

### Tests and checks

- `php artisan test`: **53 tests, 371 assertions passing** (auth flows, household/ownership, invitation lifecycle, cross-household isolation, optimistic concurrency, timezone, page rendering).
- `npm run typecheck`: passing.
- `npm run build`: passing.
- Manual smoke check of `/login`, `/register`, `/forgot-password`, invitation page, authenticated redirects and branded 404.

## Known limitations and notes

- Planner, Menu and History are intentional placeholder screens until Phases 2–3.
- Account deletion is not part of the Phase 1 deliverable. If it is added later, the owner guard from `MVP.md`/`DECISIONS.md` must be enforced (owners may not delete their account while owning a household).
- Email verification is required only for invitation acceptance, matching `MVP.md`. Other app routes do not currently use the `verified` middleware.
- Dark mode is deferred; the token structure supports adding it later.
- Starter menu content (~40–60 ideas) is still pending for Phase 2.
- Production email transport remains an open operational decision; local development uses the log mailer.
- Frontend verification is TypeScript/build plus server-rendered Inertia tests; no browser automation suite is configured yet.
- The specified `border` token (#9B9589) does not reach the 3:1 WCAG non-text contrast requirement against the cream/surface backgrounds. Essential control outlines therefore use a slightly darker derived token `control` (#8A8478); decorative borders still use `border`. Recorded in `DECISIONS.md`.

## Outstanding decisions / open items

- Starter menu curation content (approximately 40–60 curated meal ideas) pending final selection.
- Production email provider selection pending deployment.
- Dark mode deferred; light mode is the only required MVP appearance.
- Final visual branding and hosting arrangements remain open per MVP.

## Next actionable task

- **Phase 2 — The Menu (`IMPLEMENTATION_PLAN.md`):** menu item schema and model, name-only quick add with dinner/main defaults, optional metadata, search/filter/favorite/archive, starter menu import (skippable, deduplicated), and Phase 2 feature tests.

## Handoff notes

- At the start of each session, review the project specifications, read this file and `DECISIONS.md`, inspect git status and recent commits, and verify actual implementation before assuming documented tasks are complete.
- Update this file after completing meaningful tasks or milestones.
- Keep documentation synchronized with the actual implementation.
- Never record credentials, secrets or sensitive configuration values.
