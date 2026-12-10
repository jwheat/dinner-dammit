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

### Mail

Local development uses the `log` mailer, so invitation emails are written to
`storage/logs/laravel.log` and never leave the machine. Production uses
**Resend** through the native `resend` transport: a real password-reset email
delivered from the live site confirms the transport, the domain and the sender
address all work.

| Variable | Local default | Purpose |
|---|---|---|
| `MAIL_MAILER` | `log` | Transport: `log` locally, `resend` in production |
| `RESEND_API_KEY` | empty | Resend API key; read by `config/services.php` for the `resend` transport |
| `MAIL_FROM_ADDRESS` | `hello@dinnerdammit.test` | Envelope sender; **must be on the domain verified in Resend** |
| `MAIL_FROM_NAME` | `${APP_NAME}` | Display name on outgoing mail |

`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_SCHEME` are
only used by the `smtp` transport and are ignored with `MAIL_MAILER=resend`.

`resend/resend-php` is a direct dependency in `composer.json`, so the native
transport works without any additional install. Vendor transports for other
providers would each need their SDK added.

The only outgoing mail in the MVP is the household invitation
(`app/Mail/HouseholdInvitationMail.php`), which is sent synchronously — it does
not implement `ShouldQueue`, so no queue worker is required for mail. Password
resets are sent by Fortify through the same transport. The `jobs`/`failed_jobs`
tables are unused but harmless.

Credentials belong in the environment only — the Forge environment panel in
production. Never commit them, and never write them into documentation.

## Deployment

Production runs on **Laravel Forge**, and **every push to `main` deploys** —
there is no staging environment and no approval gate. A commit merged to `main`
is live moments later, so anything pushed must already be tested locally.

The deployment pipeline lives in the Forge dashboard, not in this repository, so
confirm its steps there. A deploy for this application must perform, in order:

1. `git pull` of the pushed commit
2. `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`
3. `php artisan migrate --force`
4. `npm ci && npm run build`
5. `php artisan optimize` (config, route and view caches)

Two consequences worth remembering:

- **Migrations ship with the code.** A new migration is applied by the deploy,
  so a push that adds a table is also a push that depends on it existing. If the
  deploy script ever stops running `migrate --force`, the app will fail at
  runtime while the tests (which build their own SQLite schema) still pass.
- **Configuration is cached.** After changing an environment variable in the
  Forge panel, the cache must be rebuilt — trigger a deploy or run
  `php artisan optimize` in Forge's command runner — otherwise the old value
  keeps being used.

Environment variables are set in the Forge site's Environment panel. `.env` is
never committed and does not exist in the repository.

## Tests and checks

```bash
php artisan test       # PHPUnit feature and unit tests (SQLite in-memory)
npm run typecheck      # TypeScript
npm run build          # Production asset build
```

## Current status

All four MVP phases are implemented and deployed:

- **Phase 1** — foundation, authentication (Fortify), households, invitations,
  design system.
- **Phase 2** — the Menu: quick add, editing, filters, favorites, archiving,
  starter library, household meal-type settings.
- **Phase 3** — the Calendar and the History.
- **Phase 4** — the Planner: deterministic generation, read-only preview,
  transactional commit, locks and reroll, planning preferences and exclusions.

Remaining work is MVP hardening — a deployability review and a manual
responsive/accessibility pass — plus the outstanding operational items recorded
in `PROGRESS.md`.

### Error pages

`403`, `404`, `419`, `429`, `500` and `503` render branded pages with hand-drawn
line illustrations. They are self-contained Blade views with inline CSS and
inline SVG, so they still render when the asset build, the session store or the
database is unavailable — which is the only situation in which a 500 page
matters. The 404 additionally renders through Inertia for in-app navigation.

To review them without triggering a failure, start the app and open `/dev/errors`:
each page is rendered side by side at its real status code. Those routes are
registered only when `APP_ENV=local`, so they do not exist in production.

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
