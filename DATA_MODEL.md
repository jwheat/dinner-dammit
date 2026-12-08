# Data model

Proposed MySQL relational schema for Laravel. Use bigint primary keys, foreign keys, UTC timestamps and application enums backed by validated strings. All household-owned queries must be scoped and authorized. Names below are implementation proposals.

## Tables

### users
Standard Laravel identity fields: id, name, email (unique), email_verified_at, password, remember_token, timestamps.

### households
id, name, timezone (IANA identifier), version integer default 1, timestamps. Membership defines ownership. Household settings are a version-protected shared aggregate; updates compare the expected version atomically. Scheduled meal dates are stored as DATE values representing the household-local calendar date; timestamps are stored in UTC; changing the household timezone must not shift existing scheduled meal dates. The household timezone defaults to the creating user's browser-detected IANA identifier, is validated server-side, and falls back to a configurable UTC default when browser detection fails or supplies an invalid value.

### household_user
household_id FK, user_id FK, role (owner/member), timestamps. Unique household_id + user_id. Enforce exactly one owner transactionally; index user_id. Ownership transfer is deferred beyond the MVP; during the MVP the owner cannot leave without deleting the household or transferring ownership, the owner cannot delete their account while owning an existing household, and the owner may explicitly delete the household through a clearly labeled destructive action with confirmation. Never allow an ownerless household.

### household_meal_types
household_id FK, meal_type (breakfast/brunch/lunch/dinner), primary key household_id + meal_type. Dinner is inserted by default when a household is created and backfilled for pre-existing households by migration. Only enabled types appear in ordinary planning interfaces. Disabling a type deletes only this setting row: scheduled meals, history and per-item meal-type assignments are left untouched.

### household_invitations
id, household_id FK, invited_by FK nullable, email_normalized, token_hash unique, expires_at, accepted_at nullable, revoked_at nullable, timestamps. Index household_id/email_normalized. Store hash only; verify email, expiry and unused state on acceptance; transactionally create membership and mark accepted. Tokens are single-use; invitations are revocable; duplicate household memberships are prevented; default expiration is seven days and is configurable at application level; invitations are rate limited.

### menu_items
id, household_id FK, created_by FK nullable, name varchar(160), description text nullable, category (main/side/dessert/appetizer/soup/salad/complete/other), estimated_minutes nullable positive integer, is_favorite boolean default false, archived_at nullable, version integer default 1, timestamps. Index household_id/category/archived_at; name search scoped to household. Unique household_id + id so household-owned child tables can use composite foreign keys. Default category main. No mandatory recipe relationship. Version-protected shared editable aggregate with an integer version default of 1; related meal-type and tag assignments increment the owning menu item version within the same transaction rather than carrying independent versions.

### menu_item_meal_types
menu_item_id FK, meal_type (dinner/breakfast/brunch/lunch), unique pair. At least one type per item enforced by validation and the service layer; default dinner; anytime maps to all four. Deliberately has no timestamps.

### tags
id, household_id FK, name, normalized_name, timestamps. Unique household_id + normalized_name. Tags are household-defined, not authoritative dietary classifications.

### menu_item_tag
menu_item_id FK, tag_id FK, unique pair. No timestamps. Enforce matching household in service/policy and preferably composite foreign keys with household_id. Tag syncing replaces the item's tag set atomically with the item update.

### starter library
Starter ideas are static content in `resources/data/starter-menu.json`, not a database table. Importing selected ideas copies them into `menu_items` (and related meal-type/tag rows) as ordinary household-owned records; repeated imports skip case-insensitively matching names.

### meal_plans
id, household_id FK, meal_date DATE, meal_type enum, kind (home/leftovers/eating_out/no_meal), status (planned/eaten/skipped), notes nullable, is_locked boolean, eaten_at nullable UTC timestamp, version integer default 1, created_by FK nullable, timestamps. Unique household_id + meal_date + meal_type. Index household_id/status/meal_date. A slot represents a single meal occasion, not a dish. No meal can be marked eaten. Eaten_at is required if and only if status is eaten; restoring an eaten meal to planned status clears it, and skipped meals do not contribute to consumption history. History uses meal_date, not timestamp conversion. Increment version on changes; compare expected versions when saving previews or swaps; completed slots remain immutable to ordinary move/generate operations. Meal plan items use the parent meal plan version as their aggregate version; modifying items increments the parent plan version within the same transaction, and items carry no independent version.

### meal_plan_items
id, household_id FK, meal_plan_id FK, menu_item_id FK, role (main/side/dessert/appetizer/other), position unsigned integer, name_snapshot, description_snapshot nullable, timestamps. Unique meal_plan_id + position. Index household_id/menu_item_id/meal_plan_id. Allow multiple mains and sides; no unique constraint on role. Enforce same household via composite foreign keys (unique household_id/id on referenced tables). Capture snapshots on assignment; refresh only on explicit replacement, not on menu edit. Confirm actual dishes before marking eaten. Archive referenced menu items rather than hard-delete.

### household_preferences
household_id PK/FK, default_duration (7/14/30), repeat_days (0/7/14/30), prefer_quick_weekdays boolean, prefer_variety boolean, prefer_favorites boolean, include_leftovers boolean, timestamps. Proposed defaults: 7 days, 14-day repeat interval, quick/variety/favorites true, leftovers false. Version-protected aggregate (version integer default 1).

### household_excluded_menu_items / household_excluded_tags
household_id FK plus menu_item_id or tag_id FK, unique pair; enforce matching household. Explicit planner exclusions, not medical allergy guarantees. Version-protected aggregate (version integer default 1); exclusions use the documented aggregate-version approach.

## Relationships
```mermaid
erDiagram
 USERS ||--o{ HOUSEHOLD_USER : joins
 HOUSEHOLDS ||--o{ HOUSEHOLD_USER : contains
 HOUSEHOLDS ||--o{ HOUSEHOLD_INVITATIONS : invites
 HOUSEHOLDS ||--o{ HOUSEHOLD_MEAL_TYPES : enables
 HOUSEHOLDS ||--o{ MENU_ITEMS : owns
 MENU_ITEMS ||--o{ MENU_ITEM_MEAL_TYPES : supports
 HOUSEHOLDS ||--o{ TAGS : defines
 MENU_ITEMS ||--o{ MENU_ITEM_TAG : classified
 TAGS ||--o{ MENU_ITEM_TAG : assigned
 HOUSEHOLDS ||--o{ MEAL_PLANS : schedules
 MEAL_PLANS ||--o{ MEAL_PLAN_ITEMS : contains
 MENU_ITEMS ||--o{ MEAL_PLAN_ITEMS : referenced
 HOUSEHOLDS ||--o| HOUSEHOLD_PREFERENCES : configures
```

## History and integrity
No separate history table in MVP. Query meal_plan_items joined to eaten meal_plans; count distinct meal_plan IDs for a dish; max meal_date gives last eaten. Use snapshots for display and stable menu_item_id for statistics. Corrections update status/dishes explicitly; audit log is future work. Keep completed slots immutable to ordinary move/generate operations. Copy creates a new planned slot and fresh snapshots; archived dishes require explicit restoration or replacement before new scheduling.

## Deletion and concurrency
Household deletion is owner-only, confirmed and transactional, cascading private household data. Menu archive is default; restrict hard deletion when referenced. User removal must not delete shared records; nullable creator fields may be cleared. Increment meal_plan version on changes; compare expected versions when saving previews or swaps. Use row locks/unique constraints to resolve races, including concurrent creation of previously empty slots. Reject stale previews with a refresh prompt. Scope all IDs on server, not only UI.

## Planner service contract
Input: household, date range, meal type, preference overrides, replacement policy, locked preview selections, optional test seed. Output: proposed slots, unfilled reasons, expected versions/absence markers, effective constraints. Preview is ephemeral; server revalidates on commit. No recipe data or external AI needed.

## Future extension
Recipe versions link to menu items; ingredient and operation graph tables are described in RECIPE_ENGINE.md. Grocery lists derive from selected recipe versions and serving counts. Community imports copy public ideas into household ownership with provenance; never expose private household rows by default. Do not migrate these future tables in MVP.
