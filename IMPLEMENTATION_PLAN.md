# Implementation Plan — What the Hell's for Dinner?

> **Status: Approved.** This document consolidates the approved implementation phases, dependencies, deliverables, acceptance criteria and testing requirements for the MVP. The specification documents remain authoritative: `PRODUCT.md`, `MVP.md`, `DATA_MODEL.md`, `DESIGN.md`, `RECIPE_ENGINE.md`, and `DECISIONS.md`.

## Plan approval record

- Approved through the product-owner decisions recorded in `DECISIONS.md` (terminology and history, repeat-window semantics, household ownership, locked preview selections, "Have it again" history rescheduling, meal status terminology, manual overrides, optimistic concurrency, timezone fallback, and operational decisions).
- No application code has been written during planning.

## Phase overview

### Phase 1 — Foundation: "The Kitchen works"

- **Requirements addressed:** MVP §1 (Kitchen and access), design system, authentication.
- **Deliverables:**
  - Laravel + Inertia.js + React + TypeScript + Tailwind CSS + MySQL scaffold on current stable, mutually compatible versions; Laravel Fortify for authentication.
  - Design tokens centralized as CSS custom properties mapped to Tailwind; light mode; Fraunces headings / DM Sans interface typography; base spacing/type scale; button, card and form primitives.
  - Auth: register, sign in, sign out, reset password.
  - Households: create with name and timezone; membership model; owner/member roles; ownership rules; destructive household deletion flow.
  - Invitations: hash-only tokens, single-use, expiration (default 7 days, configurable), transactional acceptance, verified email match, rate limiting, revocable, duplicate-membership protection.
  - Timezone: browser-detected IANA default, server-side validation, UTC configurable fallback, household timezone changes do not shift scheduled meal dates.
- **Dependencies:** None.
- **Acceptance criteria:**
  - Auth flows complete; password reset works.
  - Household creation works; exactly one owner enforced; owner cannot leave or delete account while owning; owner may delete household via clearly labeled destructive action with confirmation; ownerless household never allowed.
  - Invitation lifecycle satisfies resolved security requirements.
  - Guessed-ID and cross-household access isolation tests pass.
- **Testing requirements:** Auth feature tests; household and ownership tests; invitation lifecycle tests; isolation baseline tests.

### Phase 2 — The Menu: "Ideas worth eating"

- **Requirements addressed:** MVP §2 (The Menu).
- **Deliverables:** Quick add (name-only saves with dinner/main default; optional description, category, meal types, estimated minutes, tags, favorite); anytime maps to all meal types; archive preserves history; search/filter/favorites/archive/sort; starter onboarding (optional curated ~40–60 ideas in static JSON; user selects items or groups; imported items become ordinary household-owned items; exclusions respected; no allergen-safety guarantee from names/tags; onboarding skippable).
- **Depends on:** Phase 1.
- **Acceptance criteria:** Name-only idea saves; side and dessert ideas reusable independently; archiving preserves prior meals; starter import does not duplicate on repeated submission; starter onboarding skippable.
- **Testing requirements:** Menu feature tests (quick add validation, anytime mapping, archive, starter dedupe).

### Phase 3 — Calendar & History: "Know what you ate"

- **Requirements addressed:** MVP §3 (Calendar and manual planning), §5 (History and preferences), resolved status and history decisions.
- **Deliverables:** Meal plan slots (kinds: home/leftovers/eating_out/no_meal; statuses: planned/eaten/skipped; notes; lock; eaten_at; version), multiple dishes per slot with snapshots, ordered by role; transactional move/swap; status integrity; derived history view; "Have it again" action.
- **Depends on:** Phase 2.
- **Acceptance criteria:** Calendar conflicts handled transactionally; status integrity holds (eaten_at iff eaten; no-meal not eatable; retrospective marking; future-date guard; restore clears eaten_at); history derived correctly; "Have it again" creates new planned occurrence from snapshot without mutating original; occupied destination requires explicit confirmation; completed destinations protected.
- **Testing requirements:** Calendar conflict, status integrity, history correctness, correction workflow tests.

### Phase 4 — Planner: "Dinner. Figured out."

- **Requirements addressed:** MVP §4 (Plan It for Me), resolved repeat-window, locked-preview, concurrency and manual-override decisions.
- **Deliverables:** Inputs (start date, duration, meal type, repeat window, preferences, exclusions, locked previews); deterministic candidate ranking; preview generation (read-only, no persisted writes) with locked entries; preview commit (transactional revalidation of authorization, versions, protected entries, constraints); preferences persistence; exclusions.
- **Depends on:** Phase 3 (history data feeds repeat avoidance).
- **Acceptance criteria:** Repeat window semantics (≥ minimum gap eligible; zero disables); mains/complete meals only; skipped plans excluded; insufficient candidates → gaps explained, no silent relaxation; no writes before confirmation; locked entries preserved; deterministic seed; manual overrides never bypass authorization/isolation/integrity/completed protections; stale versions → friendly conflict + reload.
- **Testing requirements:** Planner edge-case tests, deterministic seed tests, concurrency/version tests, manual override tests.

### Phase 5 — Polish & Release Readiness

- **Requirements addressed:** MVP UX/nonfunctional requirements, Definition of Done.
- **Deliverables:** Mobile-first agenda with desktop week grid optional; keyboard-accessible move/swap (no drag-only); visible focus, labels, readable contrast, no color-only status, reduced motion support; loading/empty/success/error states; destructive action confirmations; pagination for history/menu; accessibility verification at 320/375/768/1280px; keyboard-only, screen reader, zoom, long meal names, text-only menus; final feature tests and deployment documentation.
- **Depends on:** Phases 1–4.

## Dependencies and ordering

1. Phase 1 → Phase 2 → Phase 3 → Phase 4 → Phase 5 (sequential).
2. Phase 4 (Planner) depends on Phase 3 (History/meal data).
3. Design tokens established in Phase 1 enable subsequent UI phases.

## Cross-cutting technical requirements (all phases)

- Household-level data isolation enforced server-side via policies, Eloquent relationships, middleware and scoped route model binding; no client-supplied household ID trust; no cross-household association; guessed IDs and cross-household access must not disclose existence; automated tests required.
- Optimistic version checks for shared editable aggregates; previews read-only and hold no DB locks; commit revalidates within transaction; selective row locks; uniqueness constraints for concurrent inserts; stale → friendly conflict response with reload path; no WebSockets/real-time infrastructure.
- UTC timestamps; meal dates as household-local DATE values; IANA timezone handling; household-local calculations; timezone changes do not shift existing dates.

## Testing strategy

- Backend: Pest/PHPUnit feature tests per phase plus cross-cutting suites (tenant isolation, invitations, menu, calendar, history, planner, concurrency, timezone, status).
- Planner: deterministic random seed injection.
- Frontend: Inertia state handling for loading/empty/error/success states.

## Acceptance criteria summary (MVP Definition of Done)

- Fresh install documented; migrations and seeders run; automated tests cover tenant isolation, invitation lifecycle, menu archival, calendar conflicts, history correctness and planner edge cases.
- Mobile and desktop layouts tested.
- No future-only features required.
- Hosting, email provider and final visual branding remain open per MVP.

## Out of scope for MVP

Full recipe management, grocery lists, community sharing, public discovery, AI integrations, subscription billing, recipe engine, dark mode toggle, native apps.
