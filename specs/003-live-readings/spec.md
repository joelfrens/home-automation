# Feature Specification: Live sensor readings on the dashboard

**Feature Branch**: `reverb`
**Created**: 2026-11-20
**Status**: Implemented
**Input**: (reconstructed) "The dashboard should update by itself the moment a new reading arrives,
without refreshing the page."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Readings appear as they arrive (Priority: P1)

With the dashboard open (on the Pi screen all day), each new reading updates its room card and the
recent list straight away; the chart catches up once a minute. A badge says whether the page is live.

**Why this priority**: A screen on the wall that only updates when someone refreshes it is no use.

**Independent Test**: Publish a test message: within a second the card shows the new value and the
reading is at the top of the recent list.

**Acceptance Scenarios**:

1. **Given** the dashboard is open and live, **When** a valid reading arrives from the broker,
   **Then** the room's card and the recent list update without a reload.
2. **Given** an invalid message (bad topic, value out of range), **When** it arrives, **Then**
   nothing is shown.
3. **Given** the page is connected, **When** the badge is visible, **Then** it says "Live".

---

### User Story 2 - The page keeps working when live updates don't (Priority: P1)

If the WebSocket server is down or the connection drops, the page says so and refreshes from the
database every 10 seconds. When the connection comes back it catches up from the database.

**Why this priority**: The database is the source of truth; a live-update outage must never mean
wrong or stuck numbers.

**Independent Test**: Stop the WebSocket server: the badge says "Offline, refreshing every 10 s" and
values still change every 10 seconds.

**Acceptance Scenarios**:

1. **Given** the WebSocket server is down, **When** the dashboard is open, **Then** the badge says
   "Offline, refreshing every 10 s" and the page reloads its data every 10 seconds.
2. **Given** the connection comes back, **When** it reconnects, **Then** the page reloads from the
   database once, and then updates live again.
3. **Given** the WebSocket server is down, **When** a reading arrives, **Then** the listener logs it
   and carries on; readings are still stored by ingestion.

---

### User Story 3 - Only family members can listen (Priority: P1)

Live readings go out on a private channel. Only logged-in family members can subscribe.

**Why this priority**: Live room data says whether someone's home; it mustn't be readable by any
device on the network.

**Independent Test**: Try to subscribe without a login: refused.

**Acceptance Scenarios**:

1. **Given** a logged-in family member, **When** the dashboard subscribes, **Then** it's allowed.
2. **Given** a guest, **When** it tries to subscribe, **Then** it's refused.

---

### Edge Cases

- **Broker connection lost by the listener**: the listener exits and Docker restarts it (the MQTT
  client can't resume a clean session by itself).
- **A listener for one message fails**: later messages are still handled.
- **Session expired while the page is open**: subscribing is refused; logging in again fixes it.
- **The chart isn't updated per reading**: its time slots are minutes long, so while live it
  refreshes from the database once a minute.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The app MUST subscribe to sensor topics on the broker in its own long-running process,
  separate from ingestion.
- **FR-002**: Each message MUST be validated with the same sensor-type rules as ingestion before it
  is shown.
- **FR-003**: Valid readings MUST be pushed to open dashboards over a WebSocket within a second.
- **FR-004**: The live channel MUST be private: only logged-in family members may subscribe.
- **FR-005**: The dashboard MUST show whether it's live, and fall back to refreshing every 10 seconds
  when it isn't.
- **FR-006**: On reconnect the dashboard MUST reload from the database.
- **FR-007**: A WebSocket outage MUST NOT stop the listener or affect storing readings.
- **FR-008**: The subscribed topics MUST be configurable.

### Key Entities

- **Live reading**: a validated reading pushed to screens; not stored by this feature.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A reading shows on an open dashboard within 1 second of being sent.
- **SC-002**: With the WebSocket server down, the dashboard is never more than 10 seconds behind.
- **SC-003**: No guest can receive live readings.

## Assumptions

- **Laravel only broadcasts; ingestion stores.** The two consumers are independent.
- **Reverb runs in its own container**, next to the listener container.

## Implementation

- **Where**: `packages/mqtt` (`mqtt:listen`, `MessageReceived`), `packages/sensors`
  (`SensorMessage`), web: `BroadcastSensorReading`, `ReadingReceived` on private channel
  `readings`, `routes/channels.php`, `hooks/use-live-readings.ts`.
- **Tests**: `packages/mqtt/tests/`, `web/tests/Feature/BroadcastSensorReadingTest.php`,
  `web/tests/Feature/ReadingsChannelTest.php`.
- **Manual checks**: "Live" / "Offline" badge by stopping and starting Reverb.
