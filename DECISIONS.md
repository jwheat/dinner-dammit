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

- Email: Laravel Mail with environment-based transport configuration; local testing via Mailpit or log mailer; production email provider selection deferred; no coupling of application logic to a specific provider.
- Starter menu: optional curated collection of approximately 40–60 common meal ideas during onboarding; stored in maintainable static JSON; users select individual items or groups to copy into their household Menu; imported items become ordinary household-owned menu items; respect known household dietary exclusions when suggesting starters; do not claim names/tags alone guarantee allergen safety; users may skip onboarding entirely; no public sharing, community or recipe management support.
- Dark mode: light mode is the only required MVP appearance; centralized design tokens retained for future support; no dark mode toggle during MVP.
- Meal types: all four (breakfast, brunch, lunch, dinner) supported during MVP; dinner enabled by default; others opt-in through Kitchen settings; only enabled types appear in ordinary planning; disabling a type does not delete existing records; generation operates on enabled and explicitly selected types.

## 11. Open items

- None genuine; see the complete phased implementation plan below for remaining approval-gated items.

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

