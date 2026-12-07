# Resolved decisions — What the Hell's for Dinner?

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
