# Project Progress — Dinner, Dammit

> Session continuity file. Read alongside `AGENTS.md`, `DECISIONS.md` and the specification documents. See AGENTS.md "Session Continuity and Model Handoffs" for required handoff practices.

## Current project state

- **Phase:** Phase 4 — Planner: "Dinner. Figured out." is complete (deterministic generation, read-only preview, transactional commit, locks/reroll, planning preferences and exclusions). **All four MVP phases are now implemented and deployed.**
- **Next milestone:** MVP hardening — deployability review and a manual responsive/accessibility pass. All operational items are now closed: deployment (Forge) and transactional email (Resend) are both configured and verified in production.
- **Planner Schedule button:** Fixed (see "Defect fixes" below). The previous entry claiming a `useForm()` rewrite had fixed this was incorrect — that change made the form unreachable. The reroll ("Nah, something else") defect is also fixed.
- **Stack:** Laravel 13.46 / PHP 8.4, Inertia.js 3 + React 19 + TypeScript, Tailwind CSS 4, MySQL 8.4, Laravel Fortify.
- **Git state:** Everything through Phase 4, both Planner defect fixes, the deployment/email documentation and the branded error pages is committed **and deployed** to production via Forge; the working tree is clean.
- **Production configuration:** `APP_DEBUG=false` confirmed on Forge, so production errors render the branded pages rather than a stack trace. Email runs on Resend via the native transport; the sending domain is verified (proved by a delivered password reset).
- **Database:** Local MySQL database `dinner_dammit`; tests run on SQLite `:memory:` via `phpunit.xml`. The Phase 4 migrations have been run locally and the existing Kitchens backfilled (see "Phase 4 — completed").

## Phase 4 — completed ("Dinner. Figured out.")

### Schema and domain

- Migration `household_preferences` (primary key `household_id`, `version`, default duration, repeat window, four preference flags, leftovers flag) with a backfill for existing Kitchens.
- Migration `household_excluded_menu_items` and `household_excluded_tags` (unique household + idea/tag, cascade on delete).
- `HouseholdPreference` model + factory; `Household` gained `preferences()`, `excludedMenuItems()`, `excludedTags()`.
- `HouseholdService::create` now writes the preference row inside the same transaction, so the aggregate always exists.
- Per `DECISIONS.md` §8, the preference row is the single version-protected aggregate; exclusion rows are children and bump the parent version rather than carrying their own.

### Generation engine (`MealPlannerService`)

- **Candidates:** active household Menu ideas in category `main` or `complete` assigned to the selected meal type. Archived ideas, other meal types and other Kitchens are never considered.
- **Exclusions** (ideas and tags) are removed before selection and are never relaxed automatically.
- **Repeat window:** applied with `>=` semantics — an idea is eligible when the absolute day gap to every existing occurrence is at least `repeat_days`; `0` disables avoidance. Occurrences are read from plans just outside the range too (padded lookup), so the window is respected at range edges. `skipped` plans and `no_meal` slots do not count as occurrences. Last-eaten dates are merged in so history constrains generation.
- **Ranking:** recency (up to 60 points, unseen ideas highest), favorite bonus (25), quick-weekday bonus (20 for ≤30 minutes), tag-overlap variety penalty (up to −30 across the last two picks), a strong −1000 penalty for repeating an idea inside one preview (a soft block, so a thin Menu still produces plausible plans), plus seed-derived jitter of 0–12.
- **Determinism:** scoring is stable and seeded by `crc32(seed|date|itemId) % 13`. The default seed derives from household + start date + days + meal type + repeat window, so the same request reproduces the same proposal. Reroll sends a fresh client seed.
- **Protected slots:** eaten, skipped, locked, eating-out and no-meal entries are reported under `preserved` and never touched. Already-planned unlocked home meals are also preserved unless `replace_unlocked` is requested, in which case the proposal carries `replaces_meal_plan_id` + `replaces_version`.
- **Gaps:** when a slot cannot be filled the response explains why (`no_candidates`, `all_excluded`, `repeat_window`) instead of quietly loosening a rule. A `relaxation` hint (ignore the repeat window for this run) is only offered when the repeat window is the actual cause.
- **Leftovers:** at most one leftover night per ISO week, chosen only from free, unpinned slots, stored as `kind = leftovers` with no dishes — the generator never assumes food exists.
- **Preview is strictly read-only:** no writes, no locks, no flashes.

### Commit (`PlannerController::commit`)

- Accepts the accepted preview and revalidates everything inside one transaction: meal type still enabled, dates inside the submitted range, no duplicate slots, ideas still exist and are unarchived, categories still `main`/`complete`, current exclusions, replacement version match, protected-entry checks, and the repeat window against both existing plans and the proposal itself.
- Drift raises `PlannerConflictException` and writes nothing; a friendly message with a reload path is flashed. Simultaneous double commits are caught by the unique `(household, meal_date, meal_type)` constraint and translated to the same conflict.
- Home meals are written with the idea's name/description snapshots; leftover nights are written with no dishes.

### HTTP surface

- `POST /planner/preview` (`planner.preview`) returns JSON — the proposal stays ephemeral rather than being flashed or stored.
- `POST /planner/commit` (`planner.commit`) uses Inertia so flash and validation errors flow normally.
- `PATCH /kitchen/planning` (`kitchen.planning.update`) and `PATCH /kitchen/planning/exclusions` (`kitchen.planning.exclusions.update`) save the version-protected aggregate.
- `HouseholdPolicy::updatePlanning` allows any member (MVP §1: members edit shared menu and plans); Kitchen identity, invitations and member management stay owner-only.
- `PlanningSettingsService` owns defaults, duration/repeat-window option lists and the atomic version-checked writes.

### Screens

- `/planner` gained a "Figure it out for me" generator (start date, duration, meal type, repeat window, preference toggles, leftovers, replace-unlocked), a proposal panel with per-day lock/unlock, per-day reroll, gap explanations, a repeat-window relaxation action, and save/cancel.
- Locks are temporary client state (no database column). Locked entries are sent back as pins on regeneration, still participate in repeat-window and variety maths, and disable that day's reroll.
- `/kitchen` gained a **Planning** card (duration, repeat window, preference toggles) and an **Excluded from suggestions** card (ideas and tags), both shared by all members and both version-protected with a reload prompt on stale writes.

### Defect fixed during Phase 4

- `CreateMealPlanRequest` had required dishes for every kind. It now requires at least one dish for `home`, prohibits dishes for `no_meal`, and treats them as optional for `leftovers` and `eating_out`, per `MVP.md` §3.

### Tests and checks

- New `tests/Feature/PlannerTest` (30 tests) covering: preview writes nothing, determinism for a fixed seed, repeat-window boundary (`>=`) and zero-window behaviour, category/meal-type/archive filtering, idea and tag exclusions, explained gaps, pinned entries, preserved protected slots, replace-unlocked behaviour, optimizer of leftover nights, commit success, stale version, completed-meal protection, exclusions added post-preview, repeat-window violation post-preview, cross-Kitchen isolation, version-protected preferences and shared exclusion version, member permissions, and page props.
- `php artisan test`: **134 tests, 1042 assertions passing** (was 100 tests / 877 assertions at the end of Phase 3). `./vendor/bin/pint --test` is clean.
- `npm run typecheck` and `npm run build`: passing.
- `php artisan migrate:fresh --seed` verified against a scratch SQLite database.
- Real-HTTP smoke test against a throwaway SQLite database: a preview without `X-XSRF-TOKEN` is rejected with 419; with the header it returns 200 and writes nothing; commit then writes the seven proposed slots with correct dish snapshots and a dish-less leftover night; `/planner`, `/kitchen`, `/today`, `/menu` and `/history` all return 200.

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

### "Nah, something else" (reroll) returned the same idea

- **Symptom:** On `/planner`, clicking **Nah, something else** on a proposed day sent a request and returned a full week, but the chosen day came back with the same idea. No console error.
- **Root cause:** Reroll only sent a fresh seed. A seed only moves the bounded jitter (0–12 points), while recency alone is worth up to 60, so the incumbent idea won again almost every time. Nothing in the payload told the server *which* idea was being rejected. The response genuinely was "the same list for the week" — every other day was pinned by design.
- **Fix (server):** `POST /planner/preview` accepts an `avoid` list of `{meal_date, menu_item_id}` entries. The named idea is scored with a −5000 penalty for that date only, so any other eligible idea wins, while a Menu with no alternative still fills the slot instead of creating a hole. Pins still win over avoid. `avoid` is also validated (`PreviewPlanRequest`).
- **Fix (client):** `reroll()` sends the day's current idea as `avoid` and pins the rest of the week, which is what was already intended.
- **Honest feedback:** when the day genuinely cannot change, the panel now says so ("Nothing else fits Thursday right now, so it is still Chilli") and suggests adding an idea, locking it, or widening the repeat window — instead of appearing broken.
- **Related defect found and fixed:** a leftover night has no `menu_item_id`, and the old `pinList()` filtered those out, so leftover nights could not be pinned at all and a locked leftover night was not honoured. Pins now carry `kind`, so leftover nights are pinned and preserved. Rerolling a leftover night now means "give me a real meal here" (it avoids a leftover night for that date) rather than a silent no-op.
- **Verification:** four new tests — replacing the shown idea, keeping the only eligible idea instead of emptying the day, turning a rerolled leftover night into a real meal, and reproducing a fully pinned week (including its leftover night) exactly. `php artisan test` is 134 tests / 1042 assertions passing; `npm run typecheck`, `npm run build` and `./vendor/bin/pint --test` are clean.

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

## Error pages

- **Why this exists:** during setup, a 500 and an SMTP timeout both surfaced Laravel's stock error page — unstyled, unbranded, and (with `APP_DEBUG` on) capable of exposing internals.
- **What ships:** `resources/views/errors/layout.blade.php` plus `403`, `404`, `419`, `429`, `500` and `503` views. They are deliberately self-contained: inline CSS using hand-copied token values, inline SVG art, no `@vite`, no Inertia, no database. A 500 means the application is already broken, so the error page must not depend on the asset build, the session store or the schema.
- **Illustrations:** line art matching the provisional utensil wordmark and the lucide icon set. Empty fridge (404), padlocked fridge (403), cold tea and a clock (419), a stack of plates (429), a pot boiled over (500), a plated cloche (503). All decorative (`aria-hidden`), no photography, no external image files.
- **404 stays an Inertia page.** `bootstrap/app.php` maps `NotFoundHttpException` to `Errors/NotFound`, so an unknown URL behaves like a normal in-app page for a signed-in user. The Blade 404 is the fallback for when Inertia or the asset build is unavailable. The fridge illustration is duplicated between the two files on purpose; keep them in step.
- **Copy:** the approved 404 line from `DESIGN.md` is reproduced verbatim. 419/429/500/503 state the cause and the next action plainly first and let the imagery carry the personality. Nothing blames the user or jokes about the error itself.
- **Production requirement:** `APP_DEBUG` must be `false`. With debug on, Laravel renders its own trace page instead of `errors/500` and can disclose configuration and stack traces, so the branded page would never appear. This has been confirmed `false` on Forge, so production 500s now render the branded page. See `DECISIONS.md` §18.
- **Known gap:** an Inertia XHR request that fails with a 4xx/5xx still shows Inertia's own error modal, not these pages. Only full page loads and the mapped 404 use the branded screens.
- **Preview without breaking anything:** `/dev/errors` renders all six pages side by side, each served at its real status code through `ErrorPreviewController`. The routes are registered only when `app()->isLocal()`, so they do not exist in production, and `tests/Feature/ErrorPageTest.php` asserts they are absent outside `local`. This is design tooling, not application functionality.
- **Verified:** `tests/Feature/ErrorPageTest.php` renders every view standalone, asserts the 500 view carries its own `<style>` and references no compiled assets, asserts that a genuinely thrown exception renders the page in production mode without leaking its message, pins the `DESIGN.md` 404 copy, and confirms the preview routes are not registered outside `local`. The pages were also inspected visually through `/dev/errors` at mobile and desktop widths.

## Deployment

Production is hosted and deployed with **Laravel Forge**. Every push to `main`
auto-deploys: there is no staging environment, no approval gate and no manual
release step, so a merge is live within moments. Anything pushed must already
have passed locally (`php artisan test`, `npm run typecheck`, `npm run build`,
`./vendor/bin/pint --test`).

The deployment pipeline is Forge's, configured in the Forge dashboard rather
than version-controlled here, so its exact steps should be confirmed there. A
deploy for this application must perform, in order: `git pull`,
`composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`,
`npm ci && npm run build`, and `php artisan optimize`. Three properties of that
pipeline matter for future work:

- **Migrations ship with the code**, so a deploy both delivers and requires a new
  migration. If `migrate --force` is ever removed from the deploy script, the app
  fails at runtime while the test suite — which builds its own SQLite schema —
  still passes. This is exactly the class of failure the tests cannot catch.
- **Configuration is cached.** Editing an environment variable in Forge does not
  take effect until `php artisan optimize` runs again (or the site is redeployed).
- `.env` lives only on the server, is never committed, and its values must never
  be recorded in documentation.

No queue worker is required. `QUEUE_CONNECTION=database` is present in
`.env.example`, but nothing in the application dispatches a job:
`HouseholdInvitationMail` extends `Mailable` without `ShouldQueue` and is sent
synchronously from `InvitationController`. The `jobs`/`failed_jobs` tables are
unused but harmless.

## Email transport (configured)

The application has exactly two outgoing mails: household invitations
(`app/Mail/HouseholdInvitationMail.php`) and Fortify's password reset. Local
development uses `MAIL_MAILER=log`, so nothing leaves the machine and messages
must be read from `storage/logs/laravel.log`.

Production uses **Resend** via the framework's native `resend` transport
(`MAIL_MAILER=resend`, `RESEND_API_KEY` set in the Forge environment panel, and
`config/services.php`'s existing `resend.key` entry pointing at that variable).
`resend/resend-php` is already a direct dependency in `composer.json`, so no
additional package was needed.

**Verified in production:** a password reset requested from the live site was
delivered, which exercises the transport, the verified sending domain, the SPF
and DKIM records, and `MAIL_FROM_ADDRESS` in one go. Household invitations use
the same transport and mailable path, so they are covered by the same setup.

Notes for future work:

- **`MAIL_FROM_ADDRESS` must stay on the domain verified in Resend.** The
  `hello@dinnerdammit.test` value in `.env.example` is a local placeholder and
  will not deliver.
- **Changing any `MAIL_*` value in Forge requires `php artisan optimize` or a
  redeploy**, because production configuration is cached.
- **The free tier is far larger than the need.** Resend's free plan covers 3,000
  emails/month and 100/day, against a handful of invitations per week. If volume
  ever exceeds that, the decision and its alternatives are recorded in
  `DECISIONS.md` §17.
- The SMTP variables (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
  `MAIL_PASSWORD`, `MAIL_SCHEME`) are inert while `MAIL_MAILER=resend`. They
  remain in `.env.example` because switching to any SMTP provider requires only
  those variables, no code change.

## Local database migration

- **Completed locally.** The Phase 4 migrations (`2026_12_09_130001_create_household_preferences_table`, `2026_12_09_130002_create_household_planner_exclusions_tables`) have been run against the local MySQL database `dinner_dammit`, creating three tables and backfilling a preference row (`duration = 7`, `repeat_days = 14`, `version = 1`) for each existing Kitchen. Migration to production is handled by the Forge deploy script (`php artisan migrate --force`).
- Before the backfill ran, `/planner` and `/kitchen` returned 500 against that database because the preference row could not be read. The test suite was green throughout, because it builds its own SQLite schema — a reminder that schema state is a deployment concern the tests do not cover.

## Known limitations and notes

- Automatic generation schedules one main/complete idea per slot; sides, desserts and accompaniments are not assembled, which matches the MVP's "reduce decision fatigue" scope.
- Generation deliberately does not relax exclusions or locks. A thin Menu produces explained gaps rather than an invented meal.
- Exclusions are household preferences, not medical allergy guarantees; the UI says so explicitly and the data model makes no dietary claims.
- Menu "last eaten" ordering and the never-eaten display are fed by the Phase 3 history derivation and are live.

- Account deletion is not part of the MVP deliverables. If it is added later, the owner guard from `MVP.md`/`DECISIONS.md` must be enforced (owners may not delete their account while owning a household).
- Email verification is required only for invitation acceptance, matching `MVP.md`. Other app routes do not currently use the `verified` middleware.
- Dark mode is deferred; the token structure supports adding it later.
- Production transactional email is live: Resend via the native `resend` transport, verified by a delivered password reset. See "Email transport (configured)" above.
- Frontend verification is TypeScript/build plus server-rendered Inertia tests; no browser automation suite is configured yet. Responsive checks are manual. This gap is why the Planner submit-button defect reached a "fixed" status in this file without actually being fixed — client-side interaction bugs are currently only catchable by hand. Note also that `php artisan serve` does not forward exported shell environment variables to its PHP child on this machine (it only passes `$_ENV` keys, which are empty here), so local database/environment overrides for a manual server need an env file (`APP_ENV=<name>` plus `.env.<name>`) or a directly launched `php -S`.
- The specified `border` token (#9B9589) does not reach the 3:1 WCAG non-text contrast requirement against the cream/surface backgrounds. Essential control outlines therefore use a slightly darker derived token `control` (#8A8478); decorative borders still use `border`. Recorded in `DECISIONS.md`.

## Outstanding decisions / open items

- **No blocking operational items.** Deployment (Laravel Forge, auto-deploy on push to `main`) and transactional email (Resend, native transport) are both done and verified in production.
- **`APP_DEBUG=false` confirmed on Forge** (owner-verified). With debug on, a 500 renders Laravel's trace page instead of `errors/500` and can disclose configuration values, so this matters beyond aesthetics.
- The branded error pages are deployed. `21929cd` shipped the local-only preview tooling with them; `/dev/errors` exists locally and is not registered in production by design.
- Dark mode deferred; light mode is the only required MVP appearance.
- Final visual branding remains open per MVP.

## Next actionable task

- **MVP hardening pass:** a deployability review, and a manual responsive and keyboard/accessibility walkthrough of the Planner, Kitchen, Menu and History screens.
- Spot-check the live 404 by visiting a nonsense URL. The 500, 419 and 503 pages cannot be reached without a real failure; use `/dev/errors` locally to review those instead.
- Consider a first-run check that the planning preference row exists for Kitchens created outside `HouseholdService` (`PlanningSettingsService::preferences()` already self-heals by creating defaults).
- Note that client-side interaction defects cannot be caught by the current suite. The last two Planner bugs both shipped green; the browser automation gap remains open by design.

## Handoff notes

- At the start of each session, review the project specifications, read this file and `DECISIONS.md`, inspect git status and recent commits, and verify actual implementation before assuming documented tasks are complete.
- Update this file after completing meaningful tasks or milestones.
- Keep documentation synchronized with the actual implementation.
- Never record credentials, secrets or sensitive configuration values.
