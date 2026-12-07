# MVP specification

Status: proposed implementation baseline. PRODUCT.md defines intent; DATA_MODEL.md defines persistence. RECIPE_ENGINE.md is future-only.

## Scope
Deliver a responsive, authenticated household meal planner with private reusable ideas, manual scheduling, automatic suggestions and actual meal history. Dinner is the default. Do not implement recipes, grocery lists, community publishing, nutrition calculations, AI or native apps.

## 1. Kitchen and access
- Register, sign in, sign out, reset password; create a household with name and timezone.
- Invite another user by email using an expiring, single-use token; accept only with matching verified email. Existing users can join. Owner can revoke invitations and remove members. Members can edit shared menu and plans. Ownership transfer is deferred beyond the MVP.
- Ownership (MVP rules): every household has exactly one owner. Regular members may leave a household. The owner cannot leave their household and cannot delete their account while owning an existing household. The owner may explicitly delete their household through a clearly labeled destructive action with confirmation; household deletion must follow the documented data deletion and authorization requirements. Never allow an ownerless household.
- Invitations (resolved requirements): cryptographically secure tokens with hash-only storage; single-use tokens; expiration (default seven days, configurable at application level); transactional acceptance that creates the membership and marks acceptance atomically; verified email address matching; rate limiting; no raw tokens in logs or analytics; revocable invitations; protection against duplicate household memberships.
- Support multiple memberships in schema and a household selector when needed.
- Acceptance: two accounts see the same saved changes after refresh; unrelated users cannot read or mutate any household record, including guessed IDs. Expired or revoked invitations fail. Cross-household access attempts must not disclose another household's data or resource existence.

## 2. The Menu
- Quick add requires only name. Optional description, dish category, applicable meal types, estimated total minutes, tags and household favorite flag.
- Categories: main, side, dessert, appetizer, soup, salad, complete meal, other. Meal types: dinner, breakfast, brunch, lunch; any means all four. During the MVP all four meal types are supported; dinner is enabled by default and the others are opt-in through Kitchen settings. Only enabled meal types appear in ordinary planning interfaces; disabling a meal type does not delete existing scheduled meals or historical records; automated meal generation operates only on enabled and explicitly selected meal types.
- Search name/description; filter category, type, tags, favorites, archived state; sort by name or last eaten. Display never eaten distinctly.
- Edit and archive; archived items remain in history but are excluded from new suggestions. Offer duplicate warning, not a hard name uniqueness rule.
- Starter menu: offer a small curated set of editable ideas (target 30); user explicitly selects what to import; do not assume dietary suitability.
- Acceptance: a name-only idea saves with dinner/main defaults; side and dessert ideas can be reused independently; archiving preserves prior meals; starter import does not duplicate items on repeated submission.

## 3. Calendar and manual planning
- Default to current local week and today's dinner. Provide 7-day, 14-day and 30-day views, previous/next navigation and date jump. Optional meal-type filter.
- Each date/type slot supports multiple dishes, ordered by role. Add existing idea or create inline. No recipe required. Optional notes.
- Move/swap planned slots transactionally; if target occupied, ask whether to swap or cancel. Copy a previous meal including sides. Lock/unlock slots for generation.
- Slot kinds: home meal, leftovers, eating out, no meal. Empty slots are not records until saved. Non-home slots can have notes and optional dishes (except no meal).
- Status: planned, eaten, skipped. Canceling or removing a planned meal is a scheduling action that removes the planned entry; skipping retains the entry but records that it was not eaten. Meal status is separate from slot dispositions such as eating out, leftovers and no meal.
- Status integrity: meals marked as eaten must have an `eaten_at` timestamp; meals not marked as eaten must not retain one. No-meal slots cannot be marked eaten. Users may retrospectively mark past meals as eaten; future meal dates cannot be marked eaten. Provide an explicit correction mechanism for incorrect meal history; restoring an eaten meal to planned status must clear `eaten_at`. Only eaten meals contribute to consumption history. Completed meals cannot be moved, replaced or regenerated through ordinary scheduling operations; manual scheduling may override repeat-window and variety preferences without rewriting historical consumption records; manual overrides must never bypass authorization, household isolation, database integrity constraints or completed-meal protections. Historical corrections must occur through an explicit correction workflow rather than ordinary scheduling operations.
- Acceptance: two mains plus sides and dessert fit one dinner; moving a plan does not create duplicate slots; completed slots cannot be moved by ordinary scheduling; changing a menu name does not rewrite historical snapshots; archived items can appear in history.

## 4. Plan It for Me
- Inputs: start date, duration (7/14/30 days), meal type (default dinner), repeat avoidance (0/7/14/30 days), weekday quick-meal preference, variety, favorites, optional weekly leftover night.
- Generate a preview only. Fill empty slots by default; optional replacement of unlocked planned slots requires explicit selection. Never change locked, eaten, skipped, eating-out or no-meal slots automatically; generating or regenerating a preview must not modify persisted meal plans, and committing an accepted preview must revalidate authorization, relevant versions, protected entries and scheduling constraints within a transaction.
- Candidate pool: active household main/complete meal ideas matching meal type. Apply explicit excluded items/tags first. Unknown metadata is not proof of dietary suitability. No automatic dietary or allergy safety claims.
- Enforce repeat window using actual eaten history and scheduled/proposed occurrences; use household-local calendar dates, including adjacent existing plans. The configured repeat window is the minimum permitted calendar-day difference between occurrences of the same main course or complete meal; a meal is eligible when the difference between occurrence dates is greater than or equal to the repeat window. A zero-day repeat window disables repeat avoidance. Avoid using skipped plans as eaten history.
- When filling gaps between existing scheduled meals, check relevant occurrences both before and after the candidate date. Apply repeat avoidance to main courses and complete meals, not individual sides or desserts.
- Rank eligible ideas by recency, favorite, preparation time, variety and bounded randomness. Unknown prep time remains eligible but receives no quick-meal bonus. Variety can use protein/cuisine tags when available. Optional leftovers occupy a designated free slot; no assumption of available food.
- If insufficient candidates, leave gaps and explain why; offer explicit relaxation of repeat window or manual selection. Never relax exclusions or locked restrictions silently. Side/dessert suggestions deferred; manually add or copy combinations.
- Locked preview entries: each generated preview entry has a lock/unlock toggle and an individual reroll action. Entries are unlocked by default; locked entries are preserved during full-plan regeneration; individual reroll is disabled for locked entries; locked entries participate in repeat-window and variety calculations; locks are temporary frontend state and do not require a database column; existing saved calendar entries are protected from replacement by default; users must explicitly confirm a preview before it is saved.
- Save accepted preview in a transaction; revalidate constraints and detect stale calendar changes before writing; return a friendly conflict response allowing the user to reload current data.
- Acceptance: no writes until confirmation; exclusions and locked slots respected; insufficient menus produce clear gaps; tests can inject deterministic random seed; 30-day generation completes without external services.

## 5. History and preferences
- History is a derived view of meal plans marked as eaten; no separate history table is created. It must preserve historical meal snapshots and support chronological browsing, date filtering, searching by meal name, and rescheduling previously eaten meals, including their associated dishes.

- Resolved action: "Have it again". The action opens a date and meal-slot selector, prepopulated with the historical meal's dishes; users may modify the proposed selection before saving. Saving creates a new planned occurrence using the historical snapshot; the original completed meal is not modified. If the destination slot is occupied, explicit confirmation is required before replacing its contents; completed destination slots remain protected.

- Show eaten meals by date and type; show last eaten and count derived from eaten records. Offer never-eaten/long-unseen filters.
- Save household defaults for duration, repeat window and preference toggles; allow per-generation overrides. Explicit item/tag exclusions are shared settings.
- Acceptance: skipped and unconfirmed meals do not affect last eaten; changes propagate across household members after refresh.

## UX and nonfunctional requirements
Mobile-first calendar agenda, desktop grid optional; keyboard-accessible controls, visible focus, labels, readable contrast, no drag-only interaction. Clear loading, empty, validation and error states. Confirm destructive actions. Server-side authorization and validation on every mutation; CSRF protection, rate limits for auth/invites, no sensitive tokens in logs. Store timestamps in UTC and meal dates in household timezone. Paginate history/menu. Use database transactions for multi-record changes and optimistic version checks for shared edits.

## Build order
1. Scaffold app/auth, migrations, policies and household invitations.
2. Menu CRUD, filters, starter ideas.
3. Calendar, dish assignments, status/history, copy/swap.
4. Planner service, preview, confirmation and preferences.
5. Responsive/accessibility polish, feature tests and deployment documentation.

## Definition of done
Fresh install documented; migrations and seeders run; automated tests cover tenant isolation, invitation lifecycle, menu archival, calendar conflicts, history correctness and planner edge cases. Test mobile and desktop layouts. No future-only features required. Hosting, email provider and final visual branding remain open.
