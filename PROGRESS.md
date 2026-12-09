# Project Progress — Dinner, Dammit

> Session continuity file. Read alongside `AGENTS.md`, `DECISIONS.md` and the specification documents. See AGENTS.md "Session Continuity and Model Handoffs" for required handoff practices.

## Current project state

- **Phase:** Phase 3 — Calendar & History ("Know what you ate") is complete (backend, Planner and History screens shipped; automatic generation remains Phase 4).
- **Next milestone:** Phase 4 — Planner: "Dinner. Figured out."
- **Planner Schedule button:** Fixed (see "Defect fixes" below). The previous entry claiming a `useForm()` rewrite had fixed this was incorrect — that change made the form unreachable.
- **Stack:** Laravel 13.46 / PHP 8.4, Inertia.js 3 + React 19 + TypeScript, Tailwind CSS 4, MySQL 8.4, Laravel Fortify.
- **Git state:** Phase 1 and Phase 2 are committed as milestone commits (see `git log`). Phase 3 changes plus the Planner submit-button fix are currently uncommitted on top.
- **Database:** Local MySQL database `dinner_dammit`; tests run on SQLite `:memory:` via `phpunit.xml`.

## Phase 3 — completed ("The Calendar and the History")

### Schema and domain

- Enums `MealPlanKind` (home, leftovers, eating_out, no_meal) and `MealPlanStatus` (planned, eaten, skipped).
- Migrations: `meal_plans` (unique household + meal date + meal type, index on household/status/meal date) and `meal_plan_items` (unique meal plan + position, dish snapshots, household scoping).
- Models `MealPlan`, `MealPlanItem`; `Household` gained the `mealPlans` relation; factories for both.
- Slot semantics: one slot is one meal occasion, not one dish; multiple dishes per slot allowed, ordered by role (main/complete, side, dessert, appetizer, salad, soup, other).
- No meal slots can be marked eaten; eaten meals require a planned predecessor and a non-future date; marking eaten stamps `eaten_at`; restoring eaten to planned clears it; skipped meals retain their slot without feeding history.

### Planning service and API

- `MealPlanService`: create, update (move/swap/assign dishes transactionally), setStatus, remove, haveItAgain, derived history.
- Occupied-slot conflicts surface as `MealPlanConflictException` ("That slot is already taken. Swap or cancel instead."); stale versions and completed meals return null so controllers answer with a reload prompt instead of overwriting.
- `MealPlanPolicy` guards create/update within the household; all lookups are household-scoped.
- Routes: `GET/POST /calendar/plans`, `PATCH/DELETE /calendar/plans/{mealPlan}`, `PATCH /calendar/plans/{mealPlan}/status`, `GET /history`, `POST /history/have-it-again`.

### History

- Derived history reads eaten meal plans joined with their dish snapshots, searchable by dish name, paginated 24 per page; last-eaten and eaten counts are derived for the UI.
- "Have it again" creates a fresh planned occurrence from an eaten meal's snapshots and requires explicit replacement when the destination slot is occupied.

### Screens

- `/planner` renders the week from `calendarDays` (start, days, mealTypeOptions, enabledMealTypes, menuItems) with add/edit actions, status transitions and week navigation.
- `/history` renders `meals`, `filters`, `lastEaten`, `counts` (plus `mealTypeOptions`) with search, last-eaten summary and "have it again".

### Tests and checks

- New `tests/Feature/CalendarTest` covering slot creation with ordered dishes, occupied-slot rejection, stale-version protection, completed-meal immutability, status integrity, future-dated eating, skip/restore behaviour, history derivation and "have it again".
- `php artisan test`: **100 tests, 877 assertions passing** (was 87 tests / 764 assertions at the end of Phase 2).
- `npm run typecheck` and `npm run build`: passing.
- `php artisan migrate:fresh --seed` verified against a scratch SQLite database (Phase 2 + Phase 3 migrations run cleanly).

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

## Defect fixes

### Planner "Schedule" did nothing (no request, no console error)

- **Symptom:** On `/planner`, opening "Plan a meal", ticking a Menu idea and clicking **Schedule** produced no navigation, no console error and no Network activity.
- **Root cause:** The `Schedule` button (`type="submit"`) was rendered as a sibling *after* the closing `</form>` tag, with no `form` attribute. A submit button that is not associated with a form has no default action, so the browser did nothing and `onSubmit` never fired. Nothing reached Inertia, which is why no request appeared.
- **Compounding factor:** An uncommitted refactor had converted the form to a shared `useForm()` instance without wiring it to the existing `addDate` / `addMealType` / `addKind` / `addNotes` state, so even a successful submit would have posted empty defaults. It also routed the per-plan **Mark eaten** / **Skip** / **Cancel plan** actions through `useForm().post()` / `.delete()`, sending `POST` to a `PATCH` route with no `status` or `version` payload, and dropped the optimistic-concurrency `version` from the delete call.
- **Fix (`resources/js/pages/Planner.tsx`):**
  - The action row now lives *inside* the `<form>`, so the native submit path is restored.
  - Reverted the shared `useForm()`; the add-meal form keeps its controlled local state and posts via `router.post`.
  - Restored `router.patch` with `status` + `version` for mark-eaten/skip and `router.delete` with `data: { version }` for cancel.
  - The panel now closes and clears dish/notes selections on success, so an immediate second click cannot raise a false "slot is already taken".
  - Field-level validation errors (`meal_date`, `meal_type`, `kind`, `notes`, `dishes`) are now surfaced instead of failing silently.
- **Verification:** `npm run typecheck` and `npm run build` pass; `php artisan test` remains 100 tests / 877 assertions passing. The bug was client-side only and no browser automation suite exists, so confirmation is by source inspection plus build — see the note below.
- **Related pattern check:** `Menu/Starters.tsx` and `components/menu/MenuItemFormDialog.tsx` also render submit buttons outside their `<form>`, but both correctly associate them with the `form` attribute, so they are unaffected.

## Known limitations and notes

- Automatic meal-planner generation remains Phase 4; the Planner screen is manual-planning complete.
- Menu "last eaten" ordering and the never-eaten display are now fed by the Phase 3 history derivation and are live; the fallback copy remains only until real history exists.
- Account deletion is not part of the MVP deliverables. If it is added later, the owner guard from `MVP.md`/`DECISIONS.md` must be enforced (owners may not delete their account while owning a household).
- Email verification is required only for invitation acceptance, matching `MVP.md`. Other app routes do not currently use the `verified` middleware.
- Dark mode is deferred; the token structure supports adding it later.
- Production email transport remains an open operational decision; local development uses the log mailer.
- Frontend verification is TypeScript/build plus server-rendered Inertia tests; no browser automation suite is configured yet. Responsive checks are manual. This gap is why the Planner submit-button defect reached a "fixed" status in this file without actually being fixed — client-side interaction bugs are currently only catchable by hand.
- The specified `border` token (#9B9589) does not reach the 3:1 WCAG non-text contrast requirement against the cream/surface backgrounds. Essential control outlines therefore use a slightly darker derived token `control` (#8A8478); decorative borders still use `border`. Recorded in `DECISIONS.md`.

## Outstanding decisions / open items

- Production email provider selection pending deployment.
- Dark mode deferred; light mode is the only required MVP appearance.
- Final visual branding and hosting arrangements remain open per MVP.

## Next actionable task

- **Phase 4 — Planner: "Dinner. Figured out."** (`IMPLEMENTATION_PLAN.md`): deterministic automatic meal planning with weighted selection, repeat-window semantics, preview generation and commit, per-entry lock/reroll actions, preferences and exclusions.

## Handoff notes

- At the start of each session, review the project specifications, read this file and `DECISIONS.md`, inspect git status and recent commits, and verify actual implementation before assuming documented tasks are complete.
- Update this file after completing meaningful tasks or milestones.
- Keep documentation synchronized with the actual implementation.
- Never record credentials, secrets or sensitive configuration values.
