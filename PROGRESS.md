# Project Progress — Dinner, Dammit

> Session continuity file. Read alongside `AGENTS.md`, `DECISIONS.md` and the specification documents. See AGENTS.md "Session Continuity and Model Handoffs" for required handoff practices.

## Current project state

- **Phase:** Phase 2 — The Menu ("Ideas worth eating") is complete.
- **Next milestone:** Phase 3 — Calendar & History ("Know what you ate").
- **Stack:** Laravel 13.46 / PHP 8.4, Inertia.js 3 + React 19 + TypeScript, Tailwind CSS 4, MySQL 8.4, Laravel Fortify.
- **Git state:** Phase 1 and Phase 2 are committed as milestone commits (see `git log`).
- **Database:** Local MySQL database `dinner_dammit`; tests run on SQLite `:memory:` via `phpunit.xml`.

## Phase 2 — completed ("The Menu")

### Schema and domain

- Enums `MealType` (breakfast, brunch, lunch, dinner) and `MenuItemCategory` (main, side, dessert, appetizer, soup, salad, complete, other).
- Migrations: `menu_items` (with `version` and a `household_id,id` unique index), `menu_item_meal_types`, `tags`, `menu_item_tag`, `household_meal_types`.
- Models `MenuItem`, `MenuItemMealType`, `Tag`, `HouseholdMealType`; `Household` gained menu/tag/meal-type relations and `enabledMealTypeValues()` (dinner fallback, canonical order).
- `MenuItemPolicy` (members may create/update/archive within their Kitchen), `MenuItemService` (transactional create/update/favorite/archive/starter import, atomic version checks, tag and meal-type syncing).

### Quick add and editing

- Name-only quick add saves with category `main` and meal type `dinner`; everything else is optional.
- Detail dialog supports description, category, meal types (at least one; "Anytime" maps to all four), estimated minutes, comma-separated tags and favorite.
- Duplicate names produce a warning with an explicit "save it anyway" path; names are never forced to be unique.
- Edits, favorites and archive/restore are optimistic-version checked (integer `version`); stale writes are rejected with a reload prompt instead of overwriting.

### Finding ideas

- Search matches name or description; filters cover category, meal type, tag, favorites and active/archived/all; results paginate 24 per page.
- Cards show category, meal types, tags, estimated time, favorite state and "Never eaten" (meal history arrives in Phase 3).
- "Last eaten" sorting is available but currently falls back to name order, with an in-UI explanation; no placeholder history is fabricated.
- Archive is a timestamp that hides an idea from ordinary lists while preserving it for later history; archived ideas remain viewable and restorable.
- Empty states distinguish "no ideas yet" from "nothing matches these filters".

### Starter library

- Static curated library in `resources/data/starter-menu.json`: **56** ideas in seven groups, loaded and validated by `App\Support\StarterMenu`.
- `/menu/starters` (also the post-onboarding destination) lets a household select individual ideas or whole groups; the page is skippable and stores no completion flag.
- Imported ideas become ordinary household-owned, editable Menu records. Repeated imports skip normalized name matches (including archived ideas), so submission is idempotent. Unknown starter IDs are rejected.
- Copy states plainly that names/tags are not allergen guarantees.

### Kitchen settings

- Owners can enable breakfast/brunch/lunch in addition to dinner through a new "Meal types" card; at least one type must stay enabled.
- The setting lives in `household_meal_types`, is part of the version-protected household aggregate, and is shared with Menu and Today through the `enabledMealTypes` Inertia prop.
- Disabling a type never deletes scheduled meals, history or per-item meal types.

### Tests and checks

- `php artisan test`: **87 tests, 764 assertions passing** (Menu CRUD/filters/isolation/concurrency, starter library/import/dedupe, meal-type settings, page rendering).
- `npm run typecheck`: passing.
- `npm run build`: passing.
- `php artisan migrate:fresh --seed` verified against a scratch SQLite database (all migrations and seeders run cleanly).

## Phase 1 — completed

### Foundation and design system

- Laravel 13 skeleton merged into the existing documentation repository; `AGENTS.md` and `CLAUDE.md` preserved.
- Inertia 3, React 19, TypeScript, Vite 8 and Tailwind CSS 4 configured (`vite.config.ts`, `tsconfig.json`, `resources/js/app.tsx`, `resources/views/app.blade.php`).
- Design tokens centralized in `resources/css/app.css` as Tailwind v4 `@theme` variables. Light mode only.
- Fraunces headings and DM Sans interface text self-hosted through `@fontsource-variable/*`.
- Reusable primitives: `Button`/`LinkButton`, `Field`/inputs/select/textarea/checkbox, `Card`, `Badge`, `Alert`, `Dialog`, `EmptyState`, `PageHeader`, `Wordmark`, `Avatar`, `FlashMessages`.
- Layouts: responsive app shell (desktop header, mobile bottom navigation with safe-area spacing) and centered auth layout.
- Screens delivered: Login, Register, Forgot Password, Reset Password, Verify Email, Onboarding, Today, Kitchen, invitation page, branded 404, plus placeholder Planner/History screens for Phase 3 (Menu became a real screen in Phase 2).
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

- Planner and History are intentional placeholder screens until Phase 3.
- Menu "last eaten" ordering and the never-eaten display are wired for Phase 3 but currently have no meal history to read; the sort falls back to name order and the UI says so.
- Account deletion is not part of the MVP deliverables. If it is added later, the owner guard from `MVP.md`/`DECISIONS.md` must be enforced (owners may not delete their account while owning a household).
- Email verification is required only for invitation acceptance, matching `MVP.md`. Other app routes do not currently use the `verified` middleware.
- Dark mode is deferred; the token structure supports adding it later.
- Production email transport remains an open operational decision; local development uses the log mailer.
- Frontend verification is TypeScript/build plus server-rendered Inertia tests; no browser automation suite is configured yet. Responsive checks are manual.
- The specified `border` token (#9B9589) does not reach the 3:1 WCAG non-text contrast requirement against the cream/surface backgrounds. Essential control outlines therefore use a slightly darker derived token `control` (#8A8478); decorative borders still use `border`. Recorded in `DECISIONS.md`.

## Outstanding decisions / open items

- Production email provider selection pending deployment.
- Dark mode deferred; light mode is the only required MVP appearance.
- Final visual branding and hosting arrangements remain open per MVP.

## Next actionable task

- **Phase 3 — Calendar & History (`IMPLEMENTATION_PLAN.md`):** meal plan/slot schema, 7/14/30-day views, manual scheduling with multiple dishes, status handling (planned/eaten/skipped) and derived history. Phase 3 also supplies the meal-history data that activates the Menu's "last eaten" ordering.

## Handoff notes

- At the start of each session, review the project specifications, read this file and `DECISIONS.md`, inspect git status and recent commits, and verify actual implementation before assuming documented tasks are complete.
- Update this file after completing meaningful tasks or milestones.
- Keep documentation synchronized with the actual implementation.
- Never record credentials, secrets or sensitive configuration values.
