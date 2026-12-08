# Dinner, Dammit

**Dinner. Figured out.**

A Green Mohawk Labs project. A household meal planner that remembers what you eat, helps you decide what's next, and doesn't demand a recipe first.

- [PRODUCT.md](PRODUCT.md) — product vision and principles
- [MVP.md](MVP.md) — authoritative functional requirements
- [DATA_MODEL.md](DATA_MODEL.md) — persistence design
- [DESIGN.md](DESIGN.md) — visual identity and design system
- [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) — phased plan
- [PROGRESS.md](PROGRESS.md) — current state and next milestone
- [DECISIONS.md](DECISIONS.md) — approved decisions and rationale
- [RECIPE_ENGINE.md](RECIPE_ENGINE.md) — future-only recipe architecture

## Stack

- Laravel 13 (PHP 8.4), Laravel Fortify
- Inertia.js 3 with React 19 and TypeScript
- Tailwind CSS 4 (CSS-first tokens)
- MySQL 8.4
- Vite 8

## Local setup

Requirements: PHP 8.3+ (tested on 8.4), Composer, Node 22.12+, MySQL 8.4 (or Laravel Herd).

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
```

Set the database credentials in `.env` (the example uses `dinner_dammit`), create the database, then run:

```bash
php artisan migrate
npm run build
php artisan serve
```

Visit `http://localhost:8000`. Registration sends a verification email; the local
`MAIL_MAILER=log` writes it to `storage/logs/laravel.log`. Invitation links are
also surfaced on the Kitchen page after sending an invitation for local testing.

For frontend development:

```bash
npm run dev
```

## Configuration

| Variable | Default | Purpose |
|---|---|---|
| `INVITATION_EXPIRY_DAYS` | `7` | Lifetime of a household invitation link |
| `HOUSEHOLD_FALLBACK_TIMEZONE` | `UTC` | Used when browser timezone detection fails or is invalid |

Household timezones are detected in the browser, validated server-side against
IANA identifiers, and stored per household. Timestamps remain UTC.

## Tests and checks

```bash
php artisan test       # PHPUnit feature and unit tests (SQLite in-memory)
npm run typecheck      # TypeScript
npm run build          # Production asset build
```

## Current status

Phase 1 (foundation, authentication, households, invitations, design system)
and Phase 2 (the Menu: quick add, editing, filters, favorites, archiving,
starter library, household meal-type settings) are complete. Phase 3 (Calendar
and History) is complete (backend + Planner + History screens shipped).

### Development accounts

The seed data creates the following default users:

| Name | Email | Role | Household |
|------|-------|------|-----------|
| Test Owner | owner@example.com | Owner | Test Kitchen |
| Test Member | member@example.com | Member | Test Kitchen |
| Other Owner | other-owner@example.com | Owner | Other Kitchen |
| Other Member | other-member@example.com | Member | Other Kitchen |

To log in, use the Inertia-authenticated routes `/login` or `/register`.
The owner can invite members via `/invitations/{token}`.

### Phase 3

Planner (`/planner`) and History (`/history`) screens are live. The Planner
shows a weekly calendar with add/edit actions, status transitions (planned/eaten/skipped),
and week navigation. The History lists eaten meals with dish snapshots, search,
last-eaten summary, and the "Have it again" action.
