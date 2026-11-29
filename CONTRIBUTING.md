# Contributing

Thanks for helping out! This is a home automation project: ESP32 sensors → MQTT → ingestion →
PostgreSQL → Grafana and a Laravel + React app that also runs household features (school reminders,
shopping list, AI). Everything runs in Docker, so the same stack runs on a laptop and on a
Raspberry Pi 5.

More detailed guides:

- [specs/](specs/README.md): what each feature does and why; new features start with a spec
- [docs/packages.md](docs/packages.md): where code goes and how to create a package
- [docs/architecture.md](docs/architecture.md): design rules (layering, packages and contracts, events,
  adapters, AI) with example classes to copy
- [docs/touch.md](docs/touch.md): building pages that work on phones and touch screens
- [docs/hardware.md](docs/hardware.md): the sensor hardware and firmware

## Setting up

Follow **Setup** in the [README](README.md#setup). In short:

```bash
cp .env.example .env                  # MQTT passwords: replace each with `openssl rand -hex 16`
cp web/.env.example web/.env          # set ADMIN_PASSWORD and the REVERB_APP_* values
docker compose up -d
docker compose exec web composer install
docker compose exec web php artisan key:generate
docker compose exec web php artisan migrate
docker compose exec web php artisan db:seed     # first login (an admin) from ADMIN_* in web/.env
cd ingestion && npm install && npm run dev      # stores readings (separate terminal)
npm run simulate                                # fake sensors, no hardware needed
```

Open http://localhost:8000. AI features need `ANTHROPIC_API_KEY` in `web/.env` (then
`docker compose restart queue`); everything else works without it.

Run PHP and web-app Node commands **inside the containers** (`docker compose exec web …`,
`docker compose exec vite …`), not on your machine, so versions match CI. The ingestion service is
the exception: it runs on your machine (Node 22+) with `cd ingestion && npm …`.

## Day to day

| Task | Command |
|---|---|
| Artisan | `docker compose exec web php artisan <command>` |
| Laravel tests | `docker compose exec web php artisan test` |
| A package's tests | `docker compose exec -w /packages/<name> web sh -c "composer install && vendor/bin/phpunit"` |
| Ingestion tests | `cd ingestion && npm test` |
| Logs | `docker compose logs -f web queue scheduler mqtt-listener reverb` |
| Watch MQTT | `docker exec -it home-mosquitto sh -c 'mosquitto_sub -u admin -P "$MQTT_ADMIN_PASSWORD" -t "home/#" -v'` |
| Fake a reading | `docker exec home-mosquitto sh -c 'mosquitto_pub -u admin -P "$MQTT_ADMIN_PASSWORD" -t home/test/bme280 -m "{\"temperature\":21,\"humidity\":40,\"pressure\":1000}"'` |
| Browse the database | Adminer at http://localhost:8081 (PostgreSQL, server `postgres`, user `home`, db `home`) |
| Back up the database | `docker compose exec -T postgres pg_dump -U home home > backups/backup.sql` |

## Before you push

CI ([.github/workflows/ci.yml](.github/workflows/ci.yml)) runs these on every push and pull request.
Run them locally first. Before opening a pull request, you can also ask Claude Code to
review the branch with the `pattern-reviewer` agent, which checks it against
[docs/architecture.md](docs/architecture.md).

The checks:

```bash
docker compose exec vite npm run check          # lint + format (npm run check:fix to fix)
docker compose exec vite npm run types:check    # TypeScript
docker compose exec web vendor/bin/pint --test  # PHP style (vendor/bin/pint to fix)
docker compose exec web vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec web php artisan test
docker compose exec web vendor/bin/pint /packages/sensors /packages/mqtt /packages/reminders /packages/weather --test
```

Plus the tests of any package you changed, and `cd ingestion && npm run typecheck && npm test` if you
touched ingestion. CI also compiles the firmware and validates `docker-compose.yml`.

## Feature specs

Every feature has a spec in [specs/](specs/README.md): what it does for the household and why, as
user stories, Given/When/Then scenarios and numbered requirements (`FR-001`). The reviewer checks
pull requests against them.

**Building something new** (a new page, command, device, integration or AI feature):

1. Copy `specs/_template/spec.md` to `specs/NNN-short-name/spec.md` (next free number), status
   **Draft**. Write the user stories, edge cases, requirements and success criteria.
2. Mark anything undecided with `[NEEDS CLARIFICATION: …]` and get it answered (in the pull request
   or an issue). A spec with open markers isn't ready to build.
3. Build it on a branch named after the spec. Each acceptance scenario gets a test, or a manual
   check named in the spec if it can't be automated.
4. In the same pull request: set the status to **Implemented**, fill in the **Implementation**
   section (where it lives, which tests cover it) and add it to the index in `specs/README.md`.

**Changing a feature** (new behaviour, a changed rule, something removed): update its spec in the
same pull request. Find it in the index or in the specs' **Implementation** sections.

**No spec change needed** for bug fixes that make the code do what the spec already says,
refactoring that doesn't change behaviour, dependency updates, tests, CI, docs and styling.

## Branches, commits and pull requests

- One feature per branch (`shopping-list`, `touch-pass`), merged into `main` with a pull request.
  CI must be green, and the pull request follows the [feature spec](#feature-specs) rules.
- Short commit messages in lowercase, saying what changed: `shopping list with ai suggestions`.
- No AI co-author lines (`Co-Authored-By: Claude …`) in commits or pull requests.
- Update the README (features, planned, tests, layout) and the docs when you change how something works.

## Rules that keep the data safe

- **Tests only ever use in-memory SQLite.** Tests reset the database, and once a test run wiped the
  real database. `phpunit.xml` forces SQLite and every `TestCase` refuses any other database. Never
  weaken either; new packages copy both (see [docs/packages.md](docs/packages.md)).
- **Back up before anything that could drop tables** (risky migrations, image changes):
  `pg_dump`, see the table above. `backups/` is git-ignored.
- **Never commit secrets.** MQTT passwords go in the repo-root `.env`, API keys in `web/.env`, WiFi
  and the sensor's MQTT login in `firmware/…/secrets.h`; all git-ignored. The `.example` files hold
  placeholders only.
- **Tests never call a real AI model or push service.** Fake the agent (`MyAgent::fake([...])`) and
  HTTP (`Http::fake()`).
- **Read settings with `config()`, never `env()` outside `config/`.** PHPStan enforces it; `env()`
  returns null once config is cached.
- The AI only **proposes**: anything it reads from letters or receipts is shown to a person to check
  before it is saved, and text inside documents is treated as data, not instructions.

## Conventions

- **Non-UI logic goes in a package** under `packages/<name>`; pages, routes and controllers stay in
  `web/`. Details in [docs/packages.md](docs/packages.md).
- **Pages must work on touch screens** (phones and the Pi display). Use the shared UI components; see
  [docs/touch.md](docs/touch.md).
- **Room and sensor names**: lowercase letters, numbers and dashes (`living-room`).
- **Times**: stored in UTC; household-local times use `HOUSEHOLD_TIMEZONE` (default `Europe/London`).
- **Keep `docker-compose.yml` portable**: no Mac-only paths or settings, so it runs on the Pi.
- **MQTT logins**: every client logs in (no anonymous access). Users and what they may read/write
  are in [`mosquitto/acl`](mosquitto/acl); passwords in the root `.env`. A new kind of device gets
  its own user: add it to `.env.example`, `mosquitto/entrypoint.sh`, `mosquitto/acl` and
  `docker-compose.yml`. A publish the ACL doesn't allow is dropped silently, so check the ACL first
  when messages "disappear".
