# Feature Specification: Household web app and sensor dashboard

**Feature Branch**: `laravel-react-initial-commit`
**Created**: 2026-11-19
**Status**: Implemented
**Input**: (reconstructed) "A web app for the household, behind a login, starting with a dashboard
of the room sensors: the latest values per room, a history chart and the recent readings. It runs
in Docker with the rest of the stack."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - See how every room is right now (Priority: P1)

After logging in, the dashboard shows one card per room with its latest temperature, humidity and
pressure, and how long ago the reading came. A room that has gone quiet is marked as stale, then
offline.

**Why this priority**: "How warm is the bedroom?" is the everyday question this app answers first.

**Independent Test**: With the simulator running for two rooms, the dashboard shows two cards with
values and "a few seconds ago".

**Acceptance Scenarios**:

1. **Given** readings from two rooms, **When** the dashboard is opened, **Then** each room has one
   card with the newest value of each metric, with labels and units.
2. **Given** a room's last reading is more than 30 seconds old, **When** the dashboard is shown,
   **Then** the card is marked stale; after 5 minutes, offline.
3. **Given** a sensor silent for over a week, **When** the dashboard is opened, **Then** its card is
   no longer shown.
4. **Given** no readings at all, **When** the dashboard is opened, **Then** it shows an empty state,
   not an error.

---

### User Story 2 - Look back over hours or days (Priority: P2)

A chart shows each metric per room over the last 6 hours, 24 hours or 7 days, with a choice of
range. A list shows the most recent readings.

**Why this priority**: Trends (the bedroom gets cold at night) matter, but less than "now".

**Independent Test**: Choose "7d": the chart redraws with half-hour averages; the address keeps
the choice.

**Acceptance Scenarios**:

1. **Given** the range "6h", "24h" or "7d", **When** chosen, **Then** the chart shows averages per
   time slot (2, 5 or 30 minutes) so it stays readable (a few hundred points).
2. **Given** an unknown range in the address, **When** the page opens, **Then** it falls back to 24 hours.
3. **Given** readings from several rooms, **When** charted, **Then** rooms are kept apart.
4. **Given** many messages, **When** the recent list is shown, **Then** it has the newest 20,
   newest first, one row per message.

---

### User Story 3 - Only the family gets in (Priority: P1)

Everything is behind a login. There is no sign-up page; the first account (an admin) is created
from settings during setup.

**Why this priority**: The app shows life at home; it must not be open to anyone on the network.

**Independent Test**: Open the dashboard in a private window: you're sent to the login page;
`/register` doesn't exist.

**Acceptance Scenarios**:

1. **Given** a visitor who isn't logged in, **When** they open any page, **Then** they're sent to
   the login page.
2. **Given** the registration page address, **When** opened, **Then** it isn't available.
3. **Given** too many wrong passwords, **When** someone keeps trying, **Then** they're slowed down.
4. **Given** a logged-in member, **When** they use Settings, **Then** they can change their name,
   email (stored lowercase) and password, set up two-factor login, and delete their account after
   confirming their password.

---

### Edge Cases

- **Sensor sends during page load**: the page shows what the database had; live updates (spec 003)
  take over from there.
- **Database briefly unavailable**: the page errors rather than showing wrong data.
- **Email typed with capitals**: stored in lowercase so login still works; uniqueness ignores case.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Every page MUST require a login; self-registration MUST be off.
- **FR-002**: The first account MUST be created by the database seeder from settings in the
  environment file, as an admin.
- **FR-003**: The dashboard MUST show one card per room and sensor with its newest value per metric,
  labelled with the names and units from the sensor-type list.
- **FR-004**: Cards MUST show the age of the reading and be marked stale after 30 seconds and offline
  after 5 minutes (both configurable).
- **FR-005**: Sensors silent longer than a week (configurable) MUST drop off the dashboard.
- **FR-006**: The history chart MUST offer 6 hours, 24 hours (default) and 7 days, averaged into time
  slots per room and metric.
- **FR-007**: The recent list MUST show the newest 20 messages, newest first.
- **FR-008**: Members MUST be able to manage their profile, password and two-factor login.
- **FR-009**: Login attempts MUST be rate limited.

### Key Entities

- **Family member (user)**: a person with a login; may be an admin (spec 004).
- **Reading**: one message from one sensor in one room, shown with all its metrics.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: The dashboard loads in under 2 seconds with a week of readings from several rooms.
- **SC-002**: A 7-day chart never draws more than about 350 points per line.
- **SC-003**: No page is reachable without logging in.

## Assumptions

- **Docker, not Sail or Herd.** The app runs in its own containers (FrankenPHP, Vite) next to the
  sensor stack.
- **Readings are written by ingestion only.** The web app reads them; it never stores readings.
- **No email server.** Email verification and password reset exist in the starter kit but aren't
  relied on; admins create accounts with a password (spec 004).

## Implementation

- **Where**: `web/` (Laravel + React + Inertia), `DashboardController`, `pages/dashboard.tsx`;
  `packages/sensors` (`SensorReadings`, `Range`, `SensorTypes`).
- **Tests**: `web/tests/Feature/DashboardTest.php`, `web/tests/Feature/Auth/*`,
  `web/tests/Feature/Settings/ProfileUpdateTest.php`, `SecurityTest.php`, `ExampleTest.php`
  (registration off); `packages/sensors/tests/` (latest, history, recent, ranges).
- **Manual checks**: stale and offline badges by stopping the simulator.
