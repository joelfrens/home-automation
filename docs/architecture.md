# Architecture & design patterns

House rules for the PHP and React code. Contributors (and AI assistants) follow them when
writing code; the `pattern-reviewer` agent ([.claude/agents/pattern-reviewer.md](../.claude/agents/pattern-reviewer.md))
checks changes against them, including whether each change is covered by a feature spec (section 12).

Each rule can be checked against a diff. Severity:

- **MUST**: a violation is a defect; fix before merging.
- **SHOULD**: a smell; fix unless there's a stated reason (a comment or the PR description).

What each feature must do is in the [feature specs](../specs/README.md). Where code goes
(`packages/` or `web/`) is explained in [packages.md](packages.md); touch-screen rules for pages are
in [touch.md](touch.md). This document is about how the code is shaped.

## Reference implementations

Copy these when writing something similar.

| Pattern | Example |
|---|---|
| Thin controller | `web/app/Http/Controllers/School/SchoolController.php`, `DashboardController.php` |
| Form request | `web/app/Http/Requests/School/EventRequest.php` (+ shared rules in `EventRules.php`) |
| Package service (writes) | `packages/reminders/src/EventPlanner.php`, `RoutinePlanner.php` |
| Package query class (reads) | `packages/sensors/src/SensorReadings.php`, `packages/reminders/src/RoutineBoard.php` |
| Typed array input (`@phpstan-type`) | `EventInput` in `EventPlanner.php`, `RoutineInput` in `RoutinePlanner.php` |
| Value object | `packages/weather/src/Outlook.php`, `packages/reminders/src/Weather/WeatherOutlook.php` |
| Enum with behaviour | `packages/sensors/src/Range.php` |
| Contract + null default + host adapter | `packages/reminders/src/Contracts/Weather.php`, `Weather/NullWeather.php`, `web/app/Support/ForecastWeather.php` |
| External HTTP at the boundary | `packages/weather/src/Forecast.php`, `packages/reminders/src/Channels/NtfyChannel.php` |
| AI agent + output checked like user input | `packages/reminders/src/Ai/ExtractEvents.php`, `EventExtractor.php` |
| Package event + host listener | `packages/mqtt/src/Events/MessageReceived.php` → `web/app/Listeners/BroadcastSensorReading.php` |
| Broadcast event | `web/app/Events/RoutineChecked.php`, `ReadingReceived.php` |
| Queued notification | `packages/reminders/src/Notifications/ReminderDue.php` |
| Parser that throws a typed exception | `packages/sensors/src/SensorMessage.php` (`InvalidSensorMessage`) |

---

## 1. Layering

```
Route → Controller (web/) → package service / query class → Eloquent model
          ↑ FormRequest                ↑ contracts, value objects
```

There is **no repository layer**: package services use their own Eloquent models directly. A
package already is the boundary that hides persistence from the app, and an extra interface per
model would add files without a second implementation to swap in.

- **MUST** Controllers stay thin: validate, call the package (one service method per action is
  typical), and return an Inertia page or a redirect. Decisions ("can this be deleted?", "which
  reminders are still due?", "is this routine on today?") belong in a package service.
- **MUST** Simple single-model CRUD with no rule attached may stay in the controller
  (`Child::create($data)`, `$event->delete()`). As soon as there's a rule, a second model or a
  transaction, it moves into a service.
- **SHOULD** Page data that needs more than a plain ordered list (filters, joins, nested mapping,
  dates in the household time zone) comes from a package method (`EventPlanner::upcoming()` +
  `present()`), not a query built in the controller.
- **SHOULD** Services don't take `Request` or other HTTP objects. They take validated arrays,
  value objects or scalars, so the same code runs from a controller, a command, a listener or an
  AI tool (see `EventPlanner::create()`, called by the form, the review screen and tests).
- **SHOULD** Services that depend on "now" accept an optional `?CarbonInterface $now` so tests
  can pin the time (`RoutineBoard::at()`, `EventPlanner::create()`).
- **SHOULD** Artisan commands are entry points like controllers: parse options, call a service,
  print the result.
- **SHOULD** Writes that touch more than one row or table run in `DB::transaction()`
  (`RoutinePlanner::create()` saves a routine and its items together).

```php
// ✅ SchoolController::store()
$this->planner->create($request->validated(), $request->user()->id);

// ❌ business rules and several models in a controller
$event = Event::create([...]);
foreach ($request->reminders as $r) { Reminder::create([... ReminderTime::for(...) ...]); }
```

## 2. Validation

- **MUST** All user input is validated before use. Use a FormRequest, or inline
  `$request->validate()` for a small action on one model (up to about three fields, e.g.
  `ChildController::store()`).
- **MUST** Pass only validated data on (`$request->validated()`, `$request->safe()->only()`),
  never `$request->all()`.
- **MUST** Output from an AI model, an MQTT message or an external API is validated like user
  input: drop impossible values and limit lengths (`EventExtractor::clean()`,
  `SensorMessage::parse()`).
- **SHOULD** Rules shared by several requests live in one place (`EventRules`).

## 3. Dependency injection

- **MUST** Our own services reach a class through the constructor or a controller/command method
  parameter, never `new`, `app()` or `resolve()` inside a service, listener or controller.
  `new` is fine for value objects, events, exceptions, notifications and laravel/ai agents
  (`new ExtractEvents`, which `ExtractEvents::fake()` still intercepts).
- **MUST** Settings are read with `config()`, and `env()` only inside `config/` (PHPStan enforces
  it). Values a service needs at construction (time zone, a config array) are passed in by the
  service provider (`RemindersServiceProvider` builds `EventPlanner` with the household time zone).
- **SHOULD** Each package registers its services in its own provider: `singleton` for stateless
  services, `bind` for classes that hold per-call state (`RoutineBoard` caches routines during
  one call, so it's a `bind`).
- Laravel's own facades (`DB`, `Log`, `Http`, `Storage`, `Cache`) are fine anywhere. Prefer
  injecting the factory (`Http\Client\Factory`, `Cache\Repository`) in classes that are mostly
  about that dependency (`Forecast`).

## 4. Packages and contracts

- **MUST** Packages never depend on each other or on `App\Models\User` (see
  [packages.md](packages.md)). When one package needs something another provides, it declares a
  **contract** in `src/Contracts/`, binds a harmless default with `bindIf` (e.g. `NullWeather`),
  and the host app binds a small adapter in `AppServiceProvider` (`ForecastWeather`).
- **MUST** Packages contain no app-specific code: no routes, pages, `App\…` classes or
  hard-coded household details (names, coordinates). Those come from config or the host app.
- **SHOULD** Changes to a package's public methods, contracts, config keys or migrations are
  called out in the PR, since the app and other code depend on them.
- **SHOULD** Glue that combines packages lives in `web/` (`web/app/Support/`, `web/app/Listeners/`,
  later `web/app/Ai/` for cross-package AI tools).

## 5. Events, listeners and side effects

- **MUST** A package that wants the app to react to something fires a plain event (`final`,
  readonly public properties, named for what happened: `MessageReceived`). The app listens with a
  listener in `web/app/Listeners/` (auto-discovered from the `handle()` type hint).
- **MUST** Broadcast events live in `web/app/Events/` on a **private** channel authorised in
  `routes/channels.php` (`readings`, `household`). They carry the minimum the screen needs (ids,
  keys, values), not models.
- **MUST** Broadcasting is best-effort. Dispatch it after the change is saved (outside or after
  the transaction), and catch failures with a `Log::warning`, so a down Reverb never fails the
  request (`RoutineCheckController`, `BroadcastSensorReading`). The database stays the source of
  truth; screens catch up on reload.
- **MUST** Slow or external side effects run off the request: notifications to phones implement
  `ShouldQueue` (`ReminderDue`), scheduled work runs in the `scheduler` container.
- **MUST** Anything that must not happen twice is claimed atomically before acting
  (`SendDueReminders` sets `sent_at` with `whereNull('sent_at')` before sending).
- **SHOULD** One listener does one thing. Model observers only do model housekeeping, never
  business logic or external calls.
- **SHOULD** Events named in the past tense (`RoutineChecked`, `ReadingReceived`), except
  framework-style names that describe the message (`MessageReceived` is both).

## 6. Data shapes: arrays, value objects, enums

- **MUST** Arrays crossing a layer (input to a service, output to a page) have a documented shape:
  a `@phpstan-type` on the service (`EventInput`, `RoutineView`) or an `@return array{…}`. No
  untyped `array` in public signatures.
- **SHOULD** Small fixed concepts are value objects (`final readonly class`, named constructor
  arguments): `Outlook`, `Current`, `WeatherOutlook`. Use `toArray()` when a page needs one.
- **SHOULD** A fixed set of options with behaviour is a backed enum (`Range` with `hours()` and
  `bucketSeconds()`, `fromQuery()` for safe parsing), not string constants and `switch` statements.
- **SHOULD** Pages receive plain arrays with camelCase keys from a `present()` method, never
  serialised models (hidden columns and relations leak otherwise).
- **MUST** Money (when shopping prices arrive) is stored in integer pence, never floats.
- **MUST** Times are stored in UTC. Household-local dates and times are converted with the
  configured time zone (`HOUSEHOLD_TIMEZONE`), with Carbon `createFromFormat(…, $timezone)` so
  clock changes are handled (`ReminderTime`, `RoutineBoard::start()`).

## 7. Choosing behaviour by type

- **MUST** No `switch`/`if` chain on a type repeated in more than one place. One place is fine
  (a `match` inside an enum, like `Range::hours()`); when a second place appears, move it into
  the enum or a small strategy interface with one class per type.
- **SHOULD** Data-driven variation stays data: sensor types are defined in
  `packages/sensors/sensor-types.json` and read through `SensorTypes`, not coded per sensor.
- **SHOULD** Routine item conditions (`days`, `below`, `above`, `rain`) are a small fixed set
  cleaned in one place (`RoutinePlanner::cleanCondition()`) and evaluated in one place
  (`RoutineBoard::evaluate()`). A new condition goes in both, plus the editor and tests.

## 8. External services (adapters)

- **MUST** Raw HTTP, MQTT or SDK calls to a third party live in one class at the package boundary
  (`Forecast` for Open-Meteo, `NtfyChannel` for ntfy, `MqttConnector` for Mosquitto, an agent
  class for an AI model). Controllers and other services never call them directly.
- **MUST** Adapters map the vendor's answer into our own value objects or arrays at the boundary
  (`Forecast` → `Current`/`Outlook`).
- **MUST** Failure behaviour is explicit:
  - nice-to-have data (weather): log, return `null`, and remember the failure briefly so a down
    service isn't hit on every request; the page shows "unavailable".
  - user-facing actions (reading a letter): throw a typed exception with a friendly message
    (`ExtractionFailed`) that the controller turns into a form error.
- **MUST** Timeouts on every outgoing call, from config.
- **MUST** Only the minimum leaves the house: coordinates are rounded before they're sent; private
  family data goes to a cloud AI only when the feature needs it.

## 9. AI

- **MUST** Agents live in the package that owns the feature (`src/Ai/`); provider, model and
  timeout come from config, never hard-coded.
- **MUST** Structured output (a JSON schema), checked like user input afterwards (section 2).
- **MUST** The AI only **proposes**. Nothing it produces is saved until a person confirms it on a
  review screen. Text inside letters and receipts is data, never instructions.
- **MUST** Tests fake every agent (`ExtractEvents::fake([...])`); no test calls a real model.
- **SHOULD** Instructions are static (cacheable); today's date, names and the document go in the
  prompt.

## 10. Tests

- **MUST** Never touch the test-database guard (`phpunit.xml` forcing in-memory SQLite, the
  `setUpTraits()` check in each `TestCase`).
- **MUST** No real HTTP (`Http::fake()`; web tests run with `Http::preventStrayRequests()`), AI or
  push calls.
- **SHOULD** Package logic is tested in the package (Testbench); web tests cover routes, auth,
  validation and that the page gets its props.
- **SHOULD** Time-dependent logic is tested at fixed moments, including a clock-change day.

## 11. Frontend (React + Inertia)

- **MUST** URLs come from Wayfinder (`@/routes/...`, `@/actions/...`), never hard-coded strings.
- **MUST** Pages use the shared UI components and follow [touch.md](touch.md) (44px targets,
  nothing hover-only).
- **MUST** Live updates subscribe to private channels with `useEcho` and reload only the props
  they need (`router.reload({ only: ['routines'] })`); see `hooks/use-household-updates.ts`.
- **SHOULD** Prop shapes are typed in `resources/js/types/` and match the PHP `present()` output.
- **SHOULD** Slow props (external services) are deferred (`Inertia::defer`) with a skeleton, so a
  slow service never delays the page (the dashboard's weather).

## 12. Feature specs

What counts as a behaviour change and how specs are written: [CONTRIBUTING.md](../CONTRIBUTING.md#feature-specs)
and [specs/README.md](../specs/README.md).

- **MUST** A change that adds a user-visible feature (page, route, command, scheduled job, device or
  MQTT topic, external integration, AI agent) has a spec in `specs/`, in the same pull request or
  already merged.
- **MUST** A change to the behaviour of an implemented feature updates its spec (requirements,
  scenarios or assumptions) in the same pull request.
- **MUST** Code isn't built against a spec that still has `[NEEDS CLARIFICATION]` markers.
- **MUST** The pull request that builds a Draft spec sets it to **Implemented**, adds the
  **Implementation** section and updates the index in `specs/README.md`.
- **SHOULD** Each acceptance scenario has a test, or a manual check named in the spec.
- Exempt: bug fixes that restore specified behaviour, behaviour-neutral refactoring, dependency
  updates, tests, CI, docs and styling.

---

## Known deviations

Existing code that doesn't fully follow these rules yet. Fix when touching the file; don't copy.

- `RoutineController::index()` builds the routines and days-off lists with queries and mapping in
  the controller (section 1). It belongs in a `RoutinePlanner` method like `EventPlanner::present()`.
- `SendDueReminders` holds the sending logic in the command (section 1). A `ReminderSender`
  service would let a test or a future "send now" button reuse it.
- `NtfyChannel` hard-codes a 10-second timeout (section 8); it should come from
  `config('reminders.ntfy.timeout')`.

## Out of scope for pattern review

Formatting, naming style and import order are handled by tooling (Pint, PHPStan, `npm run check`,
`tsc`). Don't raise them in pattern reviews.
