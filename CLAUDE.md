# Workout Tracker

A personal workout tracker: Laravel 13 + Inertia + React (TypeScript), SQLite, installed on a phone as a PWA and hosted on a home mini PC behind a Cloudflare Tunnel.

- Design: `docs/superpowers/specs/2026-12-13-workout-tracker-design.md`
- Food tracking: `docs/superpowers/specs/2026-12-20-food-tracking-design.md`
- Plan: `docs/superpowers/plans/2026-12-13-workout-tracker.md`

## Running things

PHP runs only in Docker (the development PC has PHP 8.2; Laravel 13 needs 8.3+). Docker Desktop must be running. The project lives in WSL (Ubuntu) at `~/code/workoutTracker`, not on a Windows drive: Docker reads files from a Windows drive about 20 times slower. Run git, npm and `bin/dev` from an Ubuntu terminal; Node is installed there with nvm.

| What | Command |
|---|---|
| Any PHP command | `bin/dev <command>`, e.g. `bin/dev composer install` |
| PHP tests | `bin/dev php artisan test` |
| Code style | `bin/dev vendor/bin/pint` |
| Start the app | `docker compose -f compose.dev.yaml up` and `npm run dev`, then http://localhost:8000 |
| JavaScript tests | `npm test` |
| Type check | `npm run types` |

The dev database is `/data/dev.sqlite` in a Docker volume. Its path is set in `.env`; never set `DB_DATABASE` in a Compose file, or tests will run against it.

## Rules

- One user, no registration, no email. Everything except login needs a login.
- Weights in kg with up to two decimals, `null` for bodyweight. Times stored in UTC, shown in the phone's timezone.
- No offline caching or service worker.
- Colours only through the theme variables in `resources/css/app.css`.
- Controllers only handle HTTP: validation in a Form Request (`app/Http/Requests`), logic and page data in a service (`app/Services`), then return the response.
- Name variables after what they hold, e.g. `incompleteProduct` or `setCountByHevyName`, not `known`, `data`, `row` or single letters.
- Saving a set uses `resources/js/lib/api.ts`, not Inertia visits, because overlapping visits cancel each other.
