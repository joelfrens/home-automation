# Instructions for AI coding assistants

Home automation platform: ESP32 sensors and a household web app (school reminders, shopping list,
AI features), running in Docker on a laptop or a Raspberry Pi 5 with a touch screen.

@docs/packages.md

Setup, commands and the full contributor guide: [CONTRIBUTING.md](CONTRIBUTING.md).
Feature specs (what each feature must do): [specs/](specs/README.md). Read a feature's spec before
changing it, and update it in the same change; a new feature starts as a Draft spec, and its
`[NEEDS CLARIFICATION]` points are asked before building.

## Design rules (summary)

Full rules with example classes: [docs/architecture.md](docs/architecture.md). Read it before
adding a new kind of class (service, contract, event, adapter, agent); the `pattern-reviewer`
agent checks branches against it.

- Thin controllers: validate (FormRequest, or inline for ≤3 fields), call a package service,
  return. Rules, multi-model writes and transactions go in the package (`EventPlanner`).
- No repository layer and no DTO classes: package services use Eloquent directly and take typed
  arrays (`@phpstan-type`); small concepts are `final readonly` value objects or enums.
- Inject our services (no `new`/`app()` for them); packages talk only through contracts with a
  `bindIf` null default and a host adapter (`Contracts\Weather` → `ForecastWeather`).
- Broadcasts: private channel, after the write, wrapped in try/catch + log. Phone pushes queued.
- Third-party calls only in one boundary class, with a config timeout and explicit failure
  (null for nice-to-haves, typed exception for user actions). AI and MQTT output is validated like
  user input; the AI only proposes.
- Pages: Wayfinder URLs, shared UI components, touch rules in [docs/touch.md](docs/touch.md)
  (read it before building a page).

## Architecture

- Sensors: ESP32 ATOM Lite + BME280 → MQTT (Mosquitto) → `ingestion/` (Node.js + TypeScript, Zod)
  → PostgreSQL → Grafana and the Laravel app. Hardware details: [docs/hardware.md](docs/hardware.md).
- Live path: Mosquitto → `mqtt-listener` container (`php artisan mqtt:listen`, `packages/mqtt`) →
  `BroadcastSensorReading` → `ReadingReceived` on the **private** channel `readings` → Reverb →
  `hooks/use-live-readings.ts`. Ingestion stores; Laravel only broadcasts. The database is the source
  of truth.
- `web/`: Laravel 13, React 19 starter kit (Inertia 3, Tailwind 4, Wayfinder, Pest), FrankenPHP in
  Docker (not Sail, not Herd). Containers: web :8000, vite :5173, reverb :8080, mqtt-listener,
  queue (`queue:work`), scheduler (`schedule:work`). Shared env in the `x-laravel-env` anchor of
  `docker-compose.yml`.
- MQTT requires a login (no anonymous access): users admin/sensor/ingestion/laravel, passwords in
  the git-ignored repo-root `.env` (template `.env.example`), permissions in `mosquitto/acl`,
  users created at start by `mosquitto/entrypoint.sh`. New device kind = new user in all four places.
- Postgres 17: host port **5433** (container 5432). One database `home` holds sensor and app tables;
  all schema comes from Laravel migrations (app + packages).
- AI: `laravel/ai` (`web/config/ai.php`: anthropic + ollama). Each agent's model comes from config.
  Every call is logged to `ai_usage` by `App\Listeners\RecordAiUsage` (prices in
  `config/household-ai.php`).
- Accounts: registration disabled; admins add family members (Settings → Family, Gate `admin`). The
  last admin can't be removed or demoted.
- Daily routines (packages/reminders `RoutineBoard`): dashboard "Now" widget, switches by time only; ticks broadcast
  `App\Events\RoutineChecked` on private channel `household`. Weather reaches routines through
  `Reminders\Contracts\Weather`, bound to `App\Support\ForecastWeather` (packages/weather) in AppServiceProvider.
- Outdoor weather: `packages/weather` (Open-Meteo, no key; `WEATHER_LATITUDE/LONGITUDE` in web/.env), cached
  30 min, null on failure. Web tests block all unfaked HTTP (`Http::preventStrayRequests()` in
  tests/TestCase.php) and run with Inertia SSR off (phpunit.xml).
- Times are stored in UTC; household-local times use `HOUSEHOLD_TIMEZONE` (default `Europe/London`).

## Hard rules

- **Never weaken the test-database guard** (`phpunit.xml` forcing in-memory SQLite, the
  `setUpTraits()` check in each `TestCase`). Tests use `RefreshDatabase`; a test run once wiped the
  real database.
- **Ask before anything that could drop or rewrite data** in the real database, and take a `pg_dump`
  first.
- **No real AI calls or pushes in tests**: fake agents (`Agent::fake`) and HTTP (`Http::fake`).
- **No secrets in git**: API keys only in `web/.env`, WiFi only in `firmware/…/secrets.h`.
- **`env()` only inside `config/`**; read settings with `config()` (PHPStan enforces it).
- **Commits:** short lowercase messages; **no Co-Authored-By or other AI attribution lines** in
  commits or pull requests. Commit only when asked.
- Don't run `npm audit fix --force` in `ingestion/` (it downgrades vitest).
- Ingestion lockfile: macOS npm omits Linux-only optional deps that CI's `npm ci` needs. After
  changing deps, check with `docker run --rm --platform linux/arm64 -v "$PWD":/repo -w /repo/ingestion node:22 npm ci`.

## Checks (what CI runs; run before saying a change is done)

```bash
docker compose exec vite npm run check          # lint + format (check:fix to fix)
docker compose exec vite npm run types:check
docker compose exec web vendor/bin/pint --test   # and: vendor/bin/pint /packages/<name> --test
docker compose exec web vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec web php artisan test
docker compose exec -w /packages/<name> web sh -c "composer install && vendor/bin/phpunit"
cd ingestion && npm run typecheck && npm test   # only if ingestion changed
```

## Conventions

- One feature per branch, merged by pull request. Update the README and docs when behaviour changes.
- Room and sensor names: lowercase letters, numbers and dashes (`living-room`).
- Keep `docker-compose.yml` portable (it runs on the Pi): no Mac-only paths or settings.

## Gotchas

- Run PHP/Node commands in the containers (`docker compose exec web …` / `vite …`). `web/.env` points
  artisan on the host at `127.0.0.1:5433`; containers override it with `postgres:5432`.
- Private channels: Echo's `channelAuthorization.customHandler` in `app.tsx` POSTs
  `/broadcasting/auth` with `X-XSRF-TOKEN` read from the cookie at call time. The Pusher event name
  is `App\Events\ReadingReceived`.
- php-mqtt can't auto-reconnect with a clean session: `mqtt:listen` exits on broker loss and Docker
  restarts it.
- Wayfinder generates route/action types during the Vite build; run `npm run build` (or keep vite
  running) after adding routes.
