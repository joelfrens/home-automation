# Feature Specification: Room sensor pipeline

**Feature Branch**: `main` (initial setup)
**Created**: 2026-11-17
**Status**: Implemented
**Input**: (reconstructed) "Measure temperature, humidity and pressure in each room with an ESP32
and a BME280, send the readings over MQTT, store them in PostgreSQL and show them in Grafana. It
should run the same on a laptop and on a Raspberry Pi."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Every room's readings are stored (Priority: P1)

A sensor node in a room sends its temperature, humidity and pressure every few seconds. Every
valid reading ends up in the database, tagged with the room and the sensor type, so it can be
charted and used by the rest of the household app.

**Why this priority**: Everything else (dashboard, live updates, later automations) starts from
stored readings.

**Independent Test**: Run the simulator (or publish one test message) and check that a row per
metric appears in the database with the right room, sensor, value and unit.

**Acceptance Scenarios**:

1. **Given** a node in the living room, **When** it sends `{"temperature":22.7,"humidity":40.1,
   "pressure":984.9}` on `home/living-room/bme280`, **Then** three readings are stored (one per
   metric) sharing the same time, each with its unit (°C, %, hPa).
2. **Given** a new room, **When** a node with a new room name starts sending, **Then** its readings
   are stored without any configuration change.
3. **Given** a reading with an extra unknown field, **When** it arrives, **Then** the known metrics
   are stored and the extra field is dropped.

---

### User Story 2 - Bad messages never reach the database (Priority: P1)

Messages with a wrong topic, an unknown sensor type, a missing metric, text instead of a number,
or a value outside the sensor's physical range are rejected and logged, never stored.

**Why this priority**: Charts and later automations are only as good as the data; one bad value
(a 900 °C spike) would spoil them.

**Independent Test**: Run the simulator with invalid messages switched on; none of them are
stored, and the log names the reason for each.

**Acceptance Scenarios**:

1. **Given** a message on `home/Living Room/bme280`, **When** it arrives, **Then** it's rejected
   (room and sensor names are lowercase letters, numbers and dashes, at most 40 characters).
2. **Given** a sensor type that isn't in the sensor-type list, **When** its message arrives,
   **Then** it's rejected; **When** the type is added to the list, **Then** its messages are
   accepted, with no database change.
3. **Given** a temperature of 90 °C from a BME280 (range −40…85), **When** it arrives, **Then** it's
   rejected, naming the field; values exactly on the limits are accepted.

---

### User Story 3 - Nothing is lost when the database is briefly down (Priority: P2)

If the database is restarting or slow, readings wait in memory and are written when it's back, in
their original order. On shutdown, waiting readings are written first.

**Why this priority**: Restarts (updates, the Pi rebooting a container) shouldn't leave gaps.

**Independent Test**: Stop PostgreSQL for a minute while the simulator runs, start it again: the
gap fills in.

**Acceptance Scenarios**:

1. **Given** the database is down, **When** readings arrive, **Then** they're kept and retried every
   few seconds without hammering the database.
2. **Given** a failed batch, **When** the retry succeeds, **Then** the readings are stored in their
   original order.
3. **Given** a long outage that fills the memory buffer, **When** more readings arrive, **Then** the
   oldest are dropped first and counted.
4. **Given** readings are waiting, **When** the service is stopped, **Then** it tries to write them
   immediately instead of waiting for the retry timer.

---

### User Story 4 - See the history in Grafana (Priority: P3)

Grafana opens with a ready-made "Home sensors" dashboard: charts per room and metric, and a panel
showing how long since each room last reported.

**Why this priority**: Useful for looking back, but the household app's own dashboard (spec 002)
is the everyday view.

**Independent Test**: A fresh `docker compose up` shows the dashboard with data, with no clicking
in Grafana's settings.

**Acceptance Scenarios**:

1. **Given** a fresh install, **When** Grafana starts, **Then** the data source and the dashboard
   already exist.
2. **Given** a room silent for more than 30 seconds, **When** the dashboard is open, **Then** its
   "seconds since last reading" panel shows it.

---

### Edge Cases

- **WiFi or broker lost on the node**: the node reconnects by itself and its LED turns red until
  the next successful send; readings during the outage are not sent (no buffering on the node yet).
- **Broker restarts**: the ingestion service reconnects by itself.
- **Sensor unplugged**: the node shows red and sends nothing; it doesn't send zeros.
- **Two nodes with the same room name**: their readings are stored under the same room.
- **Message that isn't JSON or is a JSON list**: rejected.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: A sensor node MUST send one reading every 5 seconds on `home/<room>/<sensor>` with
  each metric as a number.
- **FR-002**: The node MUST reconnect to WiFi and the broker by itself and show its state on its LED
  (blue connecting, green blink on each send, red on a fault).
- **FR-003**: The system MUST validate every message against a shared sensor-type list (metrics,
  units, minimum and maximum per metric) before storing it.
- **FR-004**: Room and sensor names MUST be lowercase letters, numbers and dashes, 1 to 40
  characters.
- **FR-005**: The system MUST store each valid message as one row per metric with room, sensor,
  metric, value, unit and the time it was received.
- **FR-006**: Adding a sensor type MUST need only an entry in the sensor-type list, no database change.
- **FR-007**: Invalid messages MUST be logged with the reason and counted, never stored.
- **FR-008**: Writes MUST be batched, and kept and retried in order while the database is unavailable,
  up to a limit (10,000 readings by default) after which the oldest are dropped.
- **FR-009**: The service MUST log a summary line every minute: received, stored, rejected, waiting,
  dropped.
- **FR-010**: Grafana's data source and dashboard MUST be created from files in the repository.
- **FR-011**: Every setting of the ingestion service MUST be changeable through environment
  variables, so the same code runs on the Mac and the Pi.

### Key Entities

- **Sensor node**: a device in one room that sends readings for one sensor type.
- **Sensor type**: a kind of sensor (BME280) with its metrics, units and valid ranges.
- **Measurement**: one metric's value from one message, with room, sensor, unit and time.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A reading appears in the database within a second of being sent.
- **SC-002**: No invalid message is ever stored.
- **SC-003**: A database outage of a few minutes loses no readings.
- **SC-004**: A fresh `docker compose up` gives a working pipeline and Grafana dashboard with no
  manual setup beyond the `.env` files.

## Assumptions

- **Time comes from the server.** Nodes have no clock; the time stored is when the reading was received.
- **Home network only.** The broker is reachable on the LAN; logins are covered by spec 007.
- **Not yet**: buffering on the node during WiFi outages (with NTP time), over-the-air firmware
  updates, more sensor types (water level, air quality), long-range LoRa nodes.

## Implementation

- **Where**: `firmware/atom_bme280_mqtt/`, `ingestion/src/` (schema, buffer, db, simulator),
  `packages/sensors/sensor-types.json` and migration, `grafana/provisioning/`.
- **Tests**: `ingestion/test/` (topic parsing, registry, validation, rows, write buffer),
  `packages/sensors/tests/` (registry, message parsing); CI compiles the firmware.
- **Manual checks**: LED states on the device; Grafana dashboard after a fresh start.
