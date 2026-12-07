# MVP specification

Status: proposed implementation baseline. PRODUCT.md defines intent; DATA_MODEL.md defines persistence. RECIPE_ENGINE.md is future-only.

## Scope
Deliver a responsive, authenticated household meal planner with private reusable ideas, manual scheduling, automatic suggestions and actual meal history. Dinner is the default. Do not implement recipes, grocery lists, community publishing, nutrition calculations, AI or native apps.

## 1. Kitchen and access
- Register, sign in, sign out, reset password; create a household with name and timezone.
- Invite another user by email using an expiring, single-use token; accept only with matching verified email. Existing users can join. Owner can revoke invitations and remove members. Members can edit shared menu and plans. Owner cannot leave without transferring ownership or deleting the household; ownership transfer may be deferred with leaving blocked.
- Support multiple memberships in schema and a household selector when needed.
- Acceptance: two accounts see the same saved changes after refresh; unrelated users cannot read or mutate any household record, including guessed IDs. Expired or revoked invitations fail.

## 2. The Menu
- Quick add requires only name. Optional description, dish category, applicable meal types, estimated total minutes, tags and household favorite flag.
- Categories: main, side, dessert, appetizer, soup, salad, complete meal, other. Meal types: dinner, breakfast, brunch, lunch; any means all four.
- Search name/description; filter category, type, tags, favorites, archived state; sort by name or last eaten. Display never eaten distinctly.
- Edit and archive; archived items remain in history but are excluded from new suggestions. Offer duplicate warning, not a hard name uniqueness rule.
- Starter menu: offer a small curated set of editable ideas (target 30); user explicitly selects what to import; do not assume dietary suitability.
- Acceptance: a name-only idea saves with dinner/main defaults; side and dessert ideas can be reused independently; archiving preserves prior meals; starter import does not duplicate items on repeated submission.

## 3. Calendar and manual planning
- Default to current local week and today's dinner. Provide 7-day, 14-day and 30-day views, previous/next navigation and date jump. Optional meal-type filter.
- Each date/type slot supports multiple dishes, ordered by role. Add existing idea or create inline. No recipe required. Optional notes.
- Move/swap planned slots transactionally; if target occupied, ask whether to swap or cancel. Copy a previous meal including sides. Lock/unlock slots for generation.
- Slot kinds: home meal, leftovers, eating out, no meal. Empty slots are not records until saved. Non-home slots can have notes and optional dishes (except no meal).
- Status: planned, eaten, skipped. Mark eaten explicitly, with ability to correct actual dishes before confirmation. Past planned slots remain unconfirmed, not automatically eaten. Undo/correct completion explicitly.
- Acceptance: two mains plus sides and dessert fit one dinner; moving a plan does not create duplicate slots; completed slots cannot be moved by ordinary scheduling; changing a menu name does not rewrite historical snapshots; archived items can appear in history.

## 4. Plan It for Me
- Inputs: start date, duration (7/14/30 days), meal type (default dinner), repeat avoidance (0/7/14/30 days), weekday quick-meal preference, variety, favorites, optional weekly leftover night.
- Generate a preview only. Fill empty slots by default; optional replacement of unlocked planned slots requires explicit selection. Never change locked, eaten, skipped, eating-out or no-meal slots automatically.
- Candidate pool: active household main/complete meal ideas matching meal type. Apply explicit excluded items/tags first. Unknown metadata is not proof of dietary suitability. No automatic dietary or allergy safety claims.
- Enforce repeat window using actual eaten history and scheduled/proposed occurrences; use local calendar dates, including adjacent existing plans. A 14-day interval permits a repeat at a gap of 14 days or more. Avoid using skipped plans as eaten history.
- Rank eligible ideas by recency, favorite, preparation time, variety and bounded randomness. Unknown prep time remains eligible but receives no quick-meal bonus. Variety can use protein/cuisine tags when available. Optional leftovers occupy a designated free slot; no assumption of available food.
- If insufficient candidates, leave gaps and explain why; offer explicit relaxation of repeat window or manual selection. Never relax exclusions silently. Side/dessert suggestions deferred; manually add or copy combinations.
- Allow per-day reroll with the same constraints and locked preview selections. Save accepted preview in a transaction; revalidate constraints and detect stale calendar changes before writing.
- Acceptance: no writes until confirmation; exclusions and locked slots respected; insufficient menus produce clear gaps; tests can inject deterministic random seed; 30-day generation completes without external services.

## 5. History and preferences
- Show eaten meals by date and type; search by dish; show last eaten and count derived from eaten records. Offer copy-to-calendar and never-eaten/long-unseen filters.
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
