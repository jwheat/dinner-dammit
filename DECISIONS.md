# Resolved decisions — Dinner, Dammit

Status: resolved during planning review. These decisions consolidate the product and technical decisions made by the product owner and are authoritative source-of-truth documents for implementation until challenged otherwise.

## 1. Terminology and history

- Resolved branded-to-persistence mapping: The Kitchen = household and membership; The Menu = reusable private meal and dish ideas (`menu_items`); The Calendar = upcoming plans and past meals (`meal_plans` + `meal_plan_items`); History = derived view of meal plans marked as eaten; The Cookbook = future detailed recipes.
- No separate history table is created. History reads from meal plans marked eaten, preserving historical meal snapshots via plan-item snapshots.

## 2. Repeat-window semantics

- The configured repeat window is the minimum permitted calendar-day difference between occurrences of the same main course or complete meal.
- A meal is eligible when the difference between occurrence dates is greater than or equal to the repeat window.
- A zero-day repeat window disables repeat avoidance.
- Applies to main courses and complete meals, not individual sides or desserts.
- Uses completed meal history and scheduled/proposed occurrences; skipped plans are excluded from consumption history.
- Manual scheduling may override repeat-window and variety preferences, but never bypasses authorization, household isolation, database integrity or completed-meal protections.

## 3. Household ownership

- Ownership transfer is deferred beyond the MVP.
- MVP rules: every household has exactly one owner; regular members may leave; the owner cannot leave and cannot delete their account while owning; the owner may explicitly delete the household through a clearly labeled destructive action with confirmation; ownerless households are never allowed.

## 4. Locked preview selections

- Each generated preview entry has a lock/unlock toggle and individual reroll action; entries unlocked by default; locked entries preserved during regeneration; reroll disabled for locked entries; locked entries participate in repeat-window and variety calculations; locks are temporary frontend state with no database column; saved calendar entries protected from replacement by default; previews read-only until explicit confirmation; commit revalidates constraints; friendly conflict response with reload path.

## 5. History rescheduling

- User-facing action: "Have it again".
- Action opens a date and meal-slot selector, prepopulated with the historical meal's dishes; user may modify the proposed selection before saving.
- Saving creates a new planned occurrence using the historical snapshot; the original completed meal is not modified.
- Occupied destination requires explicit confirmation before replacing contents; completed destination slots remain protected.

## 6. Meal status terminology

- Persisted statuses: Planned, Eaten, Skipped. No separate Canceled status.
- Canceling or removing a planned meal is a scheduling action that removes the planned entry.
- Skipping retains the entry but records that it was not eaten.
- Only eaten meals contribute to consumption history.
- Meal status is separate from slot dispositions (home, leftovers, eating out, no meal).

## 7. Manual overrides

- Manual scheduling may override repeat-window and variety preferences.
- Manual overrides must never bypass authorization, household isolation, database integrity constraints or completed-meal protections.
- Historical corrections occur through an explicit correction workflow rather than ordinary scheduling operations.

## 8. Optimistic concurrency

- Explicit integer version fields for shared editable resources or their owning aggregates: meal plans, menu items, household settings, planning preferences, dietary exclusions.
- Related child records use the parent aggregate's version rather than independent versions.
- Modifying meal plan items increments the parent meal plan version within the same transaction.
- Same aggregate-version approach applied to dietary exclusions and their owning aggregate.
- No unnecessary version columns on independently non-editable child records.
- All mutation paths consistently enforce version checks; stale resources return a friendly conflict response allowing reload.

## 9. Timezone fallback

- Household timezone defaults to the creating user's browser-detected IANA identifier, validated server-side, with UTC as the configurable application fallback when detection fails or the value is invalid.
- Changing the household timezone does not shift existing scheduled meal dates.

## 10. Operational decisions

- Email: Laravel Mail with environment-based transport configuration; local testing via Mailpit or log mailer; no coupling of application logic to a specific provider. See §17 for the chosen provider and transport.
- Deployment: Laravel Forge, auto-deploying every push to `main`. See §17.
- Starter menu: optional curated collection of approximately 40–60 common meal ideas during onboarding; stored in maintainable static JSON; users select individual items or groups to copy into their household Menu; imported items become ordinary household-owned menu items; respect known household dietary exclusions when suggesting starters; do not claim names/tags alone guarantee allergen safety; users may skip onboarding entirely; no public sharing, community or recipe management support.
- Dark mode: light mode is the only required MVP appearance; centralized design tokens retained for future support; no dark mode toggle during MVP.
- Meal types: all four (breakfast, brunch, lunch, dinner) supported during MVP; dinner enabled by default; others opt-in through Kitchen settings; only enabled types appear in ordinary planning; disabling a type does not delete existing records; generation operates on enabled and explicitly selected types.

## 11. Open items

- No blocking open items. Deployment and transactional email are resolved (§17); see the phased implementation plan for completed phases.

## 12. Phase 1 implementation decisions

These are implementation-level decisions made while building Phase 1 within the approved specifications. They do not expand product scope.

- **Stack versions:** Laravel 13.46 (skeleton 13.11), PHP 8.4, Inertia.js 3, React 19, TypeScript 7, Tailwind CSS 4, Vite 8, MySQL 8.4. These are the current stable, mutually compatible versions at implementation time.
- **Tailwind v4 CSS-first tokens:** design tokens live in `resources/css/app.css` under `@theme`; no `tailwind.config.js`. This keeps DESIGN.md tokens in one place and exposes semantic utilities (`bg-background`, `text-ink`, `bg-primary`, etc.).
- **Fonts:** self-hosted through `@fontsource-variable/fraunces` and `@fontsource-variable/dm-sans`; no external font CDN.
- **Current household resolution:** stored in the session (`current_household_id`), always re-verified against the user's memberships by `EnsureHouseholdMember`, and never trusted from client input. Users with no membership are routed to onboarding.
- **Household settings concurrency:** households carry an integer `version` (initial value 1). Settings updates compare the submitted version and write atomically; stale submissions are rejected with a reload prompt rather than overwriting another tab. This satisfies the approved optimistic-concurrency decision for household settings; menu, plan and preference versions arrive with those phases.
- **Public invitation view:** the invitation page is public so guests can identify the Kitchen and invited email; acceptance still requires authentication, a verified matching email, a pending unexpired token and a transactional membership write.
- **Email verification scope:** verification is required only for invitation acceptance, matching `MVP.md`; the rest of the application does not apply the `verified` middleware. Users can resend verification from the verification page.
- **Account deletion scope:** no account-deletion flow is included in Phase 1 (or the MVP deliverables). If account deletion is added later, the approved rule must be enforced: an owner cannot delete their account while owning a household. Ownership transfer remains deferred.
- **Invitation expiry floor:** the configured expiry is clamped to at least one day (`max(1, INVITATION_EXPIRY_DAYS)`) so a misconfigured value cannot produce instantly expired links.
- **Local invitation visibility:** with the local log mailer, the inviter is shown the generated invitation link once on the Kitchen page so the flow is testable without a real mail provider. Only the inviter (owner) sees it; raw tokens are never persisted.
- **Control border contrast:** the DESIGN.md `border` token (#9B9589) is 2.7:1–3.0:1 against the cream/surface backgrounds, below WCAG 2.2 AA's 3:1 requirement for essential non-text controls. Essential control outlines therefore use a slightly darker derived neutral, `control` (#8A8478, ≥3.4:1). Decorative separators continue to use `border`. This is an accessibility correction within the approved palette, not a new visual direction.
- **Test database:** PHPUnit runs against SQLite `:memory:` with the array mailer; local development runs MySQL. Tests use `withoutVite()` so they do not depend on built assets.

## 13. Product name rebrand

- The product name changed from "What the Hell's for Dinner?" to **Dinner, Dammit** because the domains for the original name were taken. The tagline remains **Dinner. Figured out.**; Green Mohawk Labs remains the label.
- The rename covers every actual reference to the product name: documentation titles, the UI wordmark, page metadata, invitation email header, favicon and manifest labels, ARIA labels, `APP_NAME`/`VITE_APP_NAME`, the transaction mail-from domain and the Composer/npm package metadata.
- Persistence and environment identifiers follow the new name: local MySQL database `dinner_dammit` and dev mail-from `hello@dinnerdammit.test`. The old local database was empty and was dropped after the new database was migrated.
- Thematic copy that plays on the original phrasing is not the product name and was deliberately left unchanged: the `PRODUCT.md` future-feature titles ("What the Hell Do We Need?", "What the Hell Is Everyone Else Eating?") and the closing line of `AGENTS.md`. These are flagged for product-owner review rather than silently rewritten.
- The repository itself is renamed separately by the product owner; no code depends on the repository directory name.

## 14. Phase 2 implementation decisions

These are implementation-level decisions made while building Phase 2 within the approved specifications. They do not expand product scope.

- **Starter menu size conflict resolved:** `MVP.md` §2 said "target 30" while `IMPLEMENTATION_PLAN.md` (Phase 2 deliverables) and §10 above said "approximately 40–60". The product owner resolved this in favour of **40–60**; the shipped library contains **56** ideas across seven groups. `MVP.md`'s "target 30" is treated as a soft minimum rather than a hard count.
- **Household meal-type persistence:** enabled types are stored in a new normalized `household_meal_types` table (household_id + meal_type primary key) instead of a JSON column. Dinner is inserted when a Kitchen is created and backfilled for existing households by migration. The setting is part of the version-protected household aggregate: saving compares the submitted `households.version` atomically and increments it. Disabling a type removes only the setting; per-item meal types, scheduled meals and history are preserved. This resolves the missing persistence noted between `MVP.md` §2 and `DATA_MODEL.md`.
- **Onboarding destination:** creating a Kitchen now redirects to `/menu/starters` so the optional starter library is offered immediately. The page is fully skippable and no completion flag is stored; the Menu works with zero ideas.
- **Menu item concurrency:** `menu_items` carry an integer `version`. Edits, favorite toggles and archive/restore all compare the submitted version with a row lock inside a transaction. Stale submissions are rejected with a `version` validation error and an explicit reload prompt; nothing is silently overwritten. Meal-type and tag assignments are synced in the same transaction and bump the owning item's version rather than having their own.
- **Duplicate names warn, never block:** matching is case-insensitive after trimming and collapsing whitespace. A match adds a `duplicate` validation error that the UI presents as a warning with an explicit "add/save it anyway" action (`allow_duplicate=true`). There is no database uniqueness constraint on names.
- **Tags:** entered as one comma-separated field, trimmed, limited to eight tags of 40 characters each. Tags are household-scoped with a unique `normalized_name`; existing tags are reused case-insensitively. Tag syncing replaces the item's set. Tags are labels, not dietary or allergen guarantees.
- **Menu query scope and filters:** every query starts from the current household. Search matches name or description with escaped LIKE wildcards; filters cover category, meal type, tag, favorites, and active/archived/all; results paginate 24 per page with query strings preserved. Cross-household item IDs resolve through the household relation and return 404.
- **Archiving:** archive is a timestamp, not a delete. Archived ideas are excluded from ordinary lists and future suggestions but remain available under the archived filter so later meal history keeps its references.
- **"Last eaten" ordering:** `MVP.md` §2 asks for sorting by name or last eaten and a distinct "never eaten" state. Meal history does not exist until Phase 3, so the API returns `last_eaten_at: null`, cards display "Never eaten", and the last-eaten sort option currently falls back to name order with an in-UI explanation. No placeholder history is fabricated.
- **Starter import behaviour:** imported ideas are ordinary household-owned records with editable metadata. Selection is explicit (individual items or groups). Unknown starter IDs are rejected. Repeated submissions skip names already on the Menu, compared with the same normalized-name rule as the duplicate warning, including archived ideas, so imports are idempotent. No starter content is seeded into the database.
- **Shared editing:** any member of a Kitchen can add, edit, favorite, archive and import Menu ideas; ownership is required only for Kitchen settings, invitations and deletion. Authorization is enforced server-side through `MenuItemPolicy` and household-scoped lookups, not hidden UI alone.
- **Meal types per item:** every item must have at least one type (validated). The "Anytime" control maps to all four types (breakfast, brunch, lunch, dinner), matching `MVP.md`. Item meal types may include types the household has not enabled; planning interfaces only use enabled types.
- **Menu page structure:** `/menu` is now a real Inertia page with quick add, an optional detail dialog, filters, pagination and empty states; `/menu/starters` is the starter library. Both were added to the page-rendering tests alongside the new shared props.

## 15. Phase 3 implementation decisions

These are implementation-level decisions made while building Phase 3 within the approved specifications. They do not expand product scope.

- **Meal status transitions:** `MealPlanStatus` allows `planned`, `eaten` and `skipped`. Transitions are strict: planned → eaten or skipped only; no-meal slots are never eatable; only planned meals can be skipped; only eaten meals can be restored to planned (which clears `eaten_at`); a second eaten transition is invalid. Future-dated meals cannot be marked eaten, which keeps the derived history honest while allowing retrospective marking of real meals.
- **History is derived, not stored:** history reads eaten meal plans joined with their dish snapshots; no separate history table exists in the MVP. Search matches dish names through snapshots; the last-eaten and eaten-count values are derived queries.
- **Slot conflicts and concurrency:** `meal_plans` carry an integer `version` and a unique `(household_id, meal_date, meal_type)` constraint. Creates and moves compare occupied slots before writing; conflicts surface as `MealPlanConflictException` with a session error ("That slot is already taken. Swap or cancel instead."). Stale versions and completed (eaten) meals return null from the service so controllers respond with a reload prompt instead of overwriting.
- **Completed slots immutable:** eaten slots are completed for ordinary move/generate operations; "have it again" copies from the eaten snapshot into a new planned slot instead of mutating the original.
- **"Have it again" replacement policy:** copying an eaten meal into an occupied destination requires an explicit `replace` confirmation; without it the request is rejected with the occupied-slot conflict. Replaced destinations must not be completed.

## 16. Phase 4 implementation decisions

These are implementation-level decisions made while building Phase 4 within the approved specifications. They do not expand product scope.

- **Preference aggregate shape:** planning preferences live in `household_preferences`, keyed by `household_id` (no surrogate key) with an integer `version`. `household_excluded_menu_items` and `household_excluded_tags` carry **no independent version**; saving either surface compares and increments the parent preference version inside a transaction. This follows `DECISIONS.md` §8 (child tables are part of the version-protected aggregate) and means a stale exclusion write cannot clobber a newer preference save. The row is created with the Kitchen inside `HouseholdService::create` and backfilled for existing households by migration; `PlanningSettingsService::preferences()` also self-heals a missing row so tests and legacy data cannot break a page load.
- **Who may edit planning settings:** preferences and exclusions are editable by **any Kitchen member** (`HouseholdPolicy::updatePlanning`), because they are shared planning settings and `MVP.md` §1 states that members edit the shared menu and plans. Kitchen identity, timezone, meal types, invitations, member removal and deletion remain owner-only. Justification: exclusions are a shared household decision about what to cook, not an access-control setting.
- **Preview transport:** `POST /planner/preview` returns JSON via `fetch` rather than an Inertia response. A preview must persist nothing — not the proposal, not a flash, not a lock — and a JSON endpoint makes that guarantee structural. `POST /planner/commit` uses Inertia so validation errors and flash messages behave like every other form in the app. Request headers: `X-XSRF-TOKEN` read from the `XSRF-TOKEN` cookie and `decodeURIComponent`-ed, because Laravel URL-encodes cookie values and the value must be sent back verbatim for decryption.
- **Reroll semantics:** rerolling one day sends that day's current idea back as `avoid` alongside pins for the rest of the week. The avoided idea is penalised (−5000) for that date only rather than filtered out, so the slot is never emptied when nothing else fits; the response is unchanged in that case and the UI says so explicitly. Rerolling a leftover night is interpreted as "give me a real meal here" and avoids a leftover night on that date. Pins carry a `kind` so leftover nights — which have no menu idea to identify them — are preserved too.
- **Deterministic seeding:** selection order is fully deterministic for a given seed. Jitter is `crc32(seed|date|itemId) % 13`, bounded so ranking dominates luck. The default seed is derived from household, start date, duration, meal type and repeat window, so identical requests reproduce identical proposals and tests are stable. Reroll explicitly sends a fresh client seed; the server never invents randomness on its own. Note that a fresh seed alone is **not** sufficient for reroll — the jitter range is deliberately smaller than the recency signal, which is why reroll must state what it is rejecting.
- **Repeat-window semantics in generation:** `abs(day gap) >= repeat_days` is the eligibility test, exactly as `DECISIONS.md` §2 states. `0` disables avoidance entirely. Occurrences are read from plans *outside* the planned range as well (a padded window) so a meal just before the range still constrains the first generated day, and `skipped` plans plus `no_meal` slots are excluded from occurrence history because they represent decisions rather than meals. Commit re-checks the same rule against existing plans *and* the proposal itself, so a hand-edited payload cannot smuggle in a violation.
- **Soft no-repeat inside a preview:** repeating the same idea within one proposal is penalised by a large negative score (`-1000`) rather than blocked. A hard block would produce gaps on a thin Menu where a repeat is genuinely the only sensible answer; the penalty makes repeats a last resort instead of a policy.
- **Leftover nights:** at most one per ISO week (`format('oW')`), placed only in a free, unpinned slot, written as `kind = leftovers` with **no dishes**. The generator never assumes that food was actually left over, and a leftover night still counts as a filled slot.
- **Locks are client state:** locked preview entries have no database column. Locking is per-preview UI state; regeneration sends the locked entries back as `pinned` and the server honours a pin only for a slot it is allowed to fill. Pinned entries still participate in repeat-window and variety maths (so locking a day can legitimately push later days elsewhere), and reroll is disabled for a locked day to avoid a confusing no-op.
- **Preserved slots:** eaten, skipped, locked, eating-out and no-meal slots are reported under `preserved` with a reason and are never rewritten. Unlocked planned home/leftover meals are also preserved by default; `replace_unlocked` opts into replacing them, and the proposal then carries `replaces_meal_plan_id` + `replaces_version` so commit can detect drift.
- **Gaps are explained, never filled by relaxing rules:** insufficient candidates produce `no_candidates`, `all_excluded` or `repeat_window` with human-readable copy. A "ignore the repeat window this time" action is offered only when the repeat window is the actual cause and only as an explicit user choice; exclusions and locks are never relaxed by the generator.
- **`CreateMealPlanRequest` dish scope corrected:** the pre-existing validation required dishes for every plan kind. It now requires at least one dish for `home`, prohibits dishes for `no_meal`, and allows them to be optional for `leftovers` and `eating_out`, matching `MVP.md` §3. This was a Phase 3 specification violation found while Phase 4 began writing leftover nights.
- **Conflict handling:** commit raises `PlannerConflictException` for every drift condition (disabled meal type, range/meal-type mismatch, duplicate slot, idea archived/removed, category change, new exclusion, stale replacement version, protected entry, repeat-window violation) and the controller flashes a friendly message with a reload path. A simultaneous double commit is caught by the unique `(household_id, meal_date, meal_type)` constraint and translated into the same conflict rather than a 500.
- **Operational note:** `php artisan serve` does not forward exported shell environment variables to its PHP child process on this machine — it passes only keys present in `$_ENV`, which is empty here. Local servers pointed at a different database therefore need `APP_ENV=<name>` plus a `.env.<name>` file, or a directly launched `php -S`. Recorded so the next session does not repeat the detour.

## 17. Deployment and email

### Deployment

- **Laravel Forge, auto-deploying every push to `main`.** There is no staging environment and no manual release step. This is an accepted risk for a small MVP: the trade for a simple pipeline is that an untested push reaches production immediately, so `php artisan test`, `npm run typecheck`, `npm run build` and `./vendor/bin/pint --test` must be run before pushing to `main`.
- **The deploy script runs `php artisan migrate --force`.** Migrations ship with the code, so the deploy both delivers and depends on them. Because the test suite builds its own SQLite schema, a missing `migrate --force` would fail in production while every test still passed — the deploy script is therefore load-bearing configuration, not a convenience.
- **Configuration is cached in production.** Changing an environment variable in Forge requires `php artisan optimize` (or a redeploy) before it takes effect. This is the most common "I changed `.env` and nothing happened" trap.
- **No queue worker is required.** `QUEUE_CONNECTION=database` is configured, but nothing dispatches a job and `HouseholdInvitationMail` does not implement `ShouldQueue`. If queued mail is adopted later, a Forge queue worker becomes a hard requirement, since nothing else would drain the `jobs` table.
- **Environment values are never committed or documented.** `.env` exists only on the server; the repository and all documentation record variable *names* only.

### Email

- **Provider: Resend.** Free tier covers 3,000 emails/month and 100/day, roughly two orders of magnitude above this application's needs (invitations and password resets only). **Brevo** (free tier 300/day) was the runner-up and remains the natural choice if marketing or bulk email is ever added. Amazon SES is cheaper per message at volume but requires IAM and a sandbox exit for no benefit at this scale; Postmark has no free tier.
- **Transport: the native `resend` transport.** `MAIL_MAILER=resend` with `RESEND_API_KEY`, read through the `resend.key` entry in `config/services.php`. `resend/resend-php` is already a direct dependency in `composer.json` (it ships with the Laravel skeleton), so the dedicated transport was available with no added package. This was preferred over SMTP because it avoids a per-send SMTP handshake and produces clearer API-level errors. SMTP remains a zero-code fallback: the `MAIL_HOST`/`MAIL_PORT`/`MAIL_USERNAME`/`MAIL_PASSWORD`/`MAIL_SCHEME` variables stay in `.env.example` precisely so that switching providers requires no code change. The other vendor transports (`postmark`, `ses`, `mailgun`) would each require their SDK to be installed and are not used.
- **A verified domain is mandatory.** `MAIL_FROM_ADDRESS` must be on the domain verified in Resend, with its SPF and DKIM records published. The `hello@dinnerdammit.test` value in `.env.example` is a local placeholder and will not deliver. Verification is a prerequisite for the transport choice to matter at all.
- **Verified by a real password reset.** A reset requested from the live site was delivered, which exercises the transport, the verified domain, the DNS authentication records and the sender address together. Invitations use the same path. This is recorded because "configured" and "working" are different states, and only the second one is worth documenting as done.
- **Mail is synchronous.** `HouseholdInvitationMail` does not implement `ShouldQueue`, so injecting an invitation into a request blocks on the provider call for a moment and requires no queue worker. This is acceptable at current volume and is the reason `QUEUE_CONNECTION=database` remains set but unused.

## 18. Error pages

- **Blade, not Inertia, for 4xx/5xx.** A 500 can be caused by the asset build, the database or a broken bundle; an error page that needs any of those is useless exactly when it is needed. The error views therefore carry inline CSS, hand-copied token values and inline SVG art, and are rendered by Laravel directly. The cost is a duplicated palette in `resources/views/errors/layout.blade.php` that must be updated alongside `resources/css/app.css` — accepted deliberately in exchange for a page that always renders.
- **404 remains an Inertia page.** `NotFoundHttpException` is mapped in `bootstrap/app.php` to `Errors/NotFound`, so an unknown URL during in-app navigation behaves like any other page. The Blade `404` exists as the fallback when Inertia or the build is unavailable, which is why the fridge illustration is duplicated between the two files.
- **Inline line art rather than photography or raster images.** It matches the provisional utensil wordmark and the lucide icon set (2.4px strokes on a 160-unit canvas), needs no image pipeline or build step, stays crisp at any size and adds no network request. Food photography remains optional per `DESIGN.md` and is not used for error states.
- **One illustration per status.** Reusing art across statuses reads as a copy-paste defect and tells the user nothing about what went wrong, which is why 429 got its own stack-of-plates drawing instead of sharing the 419 mug.
- **Humour is bounded by `DESIGN.md`.** The 404 line is the approved one, reproduced verbatim. 419, 429, 500 and 503 lead with the plain cause and the action; the imagery carries the personality. No copy blames the user, and nothing jokes about the error itself.
- **`APP_DEBUG` must be `false` in production.** With debug enabled Laravel renders its own trace page instead of `errors/500`, and that page can disclose environment values and stack traces. Verified `false` on Forge, so the branded 500 page appearing at all is also a signal that production is configured correctly.
- **Inertia XHR failures are out of scope.** They still surface through Inertia's own error modal. Returning an Inertia response for an arbitrary 500 would risk masking the original failure and looping, so this is documented rather than worked around.
