# Feature specifications

One folder per feature: `specs/NNN-short-name/spec.md`. A spec says **what** a feature does for the
household and **why**, in plain language, with requirements you can test. **How** it's built is
in [docs/](../docs) ([architecture.md](../docs/architecture.md), [packages.md](../docs/packages.md),
[touch.md](../docs/touch.md)) and in the code.

## Index

| Spec | Status | Created |
|---|---|---|
| [001 Room sensor pipeline](001-sensor-pipeline/spec.md) | Implemented | 2026-11-17 |
| [002 Household web app and sensor dashboard](002-web-dashboard/spec.md) | Implemented | 2026-11-19 |
| [003 Live sensor readings](003-live-readings/spec.md) | Implemented | 2026-11-20 |
| [004 Family accounts](004-family-accounts/spec.md) | Implemented | 2026-11-23 |
| [005 School and family reminders](005-school-reminders/spec.md) | Implemented | 2026-11-25 |
| [006 Touch-screen friendly pages](006-touch-screens/spec.md) | Implemented | 2026-11-25 |
| [007 MQTT logins](007-mqtt-logins/spec.md) | Implemented | 2026-11-25 |
| [008 Outdoor weather](008-outdoor-weather/spec.md) | Implemented | 2026-11-25 |
| [009 Daily routines](009-daily-routines/spec.md) | Implemented | 2026-11-29 |
| [010 Shopping list](010-shopping-list/spec.md) | Draft | 2026-11-29 |
| [011 Garden camera snapshots](011-camera-snapshots/spec.md) | Draft | 2026-11-30 |

## Statuses

- **Draft**: being written or agreed. May contain `[NEEDS CLARIFICATION: …]` markers.
- **Implemented**: built and merged. The spec matches what the code does, and its
  **Implementation** section names where it lives and which tests cover it.
- **Superseded**: replaced by a later spec (link to it at the top).

## Writing a new feature

1. **Copy the template:** `specs/_template/spec.md` → `specs/NNN-short-name/spec.md`, using the
   next free number. Status **Draft**.
2. **Write what and why:** user stories in priority order, each testable on its own; edge cases;
   numbered requirements (`FR-001`, "MUST"); measurable success criteria (`SC-001`); assumptions,
   including what's out of scope. No class names or tables: describe behaviour.
3. **Resolve every `[NEEDS CLARIFICATION]`** with the owner before building.
4. **Build it** on a branch named after the spec. Each acceptance scenario gets a test (or a named
   manual check if it can't be automated, e.g. on the Pi screen).
5. **In the same pull request:** set the status to **Implemented**, add the **Implementation**
   section, update this index.

Changing how an implemented feature behaves? Update its spec in the same pull request, so specs
never drift from the code.

## Format

Specs 001 to 008 were written after the features were built, from the code and tests; their
**Input** line says "(reconstructed)" where the original request wasn't recorded.

Based on [GitHub Spec Kit](https://github.com/github/spec-kit) specs (as used by
[Monica](https://github.com/monicahq/monica/tree/main/specs)), plus our own **Implementation**
section at the end of implemented specs.
