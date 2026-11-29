# Feature Specification: MQTT logins for every device and service

**Feature Branch**: `mqtt-auth`
**Created**: 2026-11-25
**Status**: Implemented
**Input**: (reconstructed) "The broker accepts anyone on the WiFi. Before adding lights and a camera,
every device and service should log in, and each should only be allowed what it needs."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Nobody on the WiFi can use the broker without a login (Priority: P1)

The MQTT broker refuses connections without a valid username and password. Sensors, the ingestion
service and the web app each log in with their own account.

**Why this priority**: With lights and a camera coming, an open broker would let any device on the
network switch lights or watch the camera.

**Independent Test**: Connect with `mosquitto_sub` without a password: refused. With the admin login:
messages arrive.

**Acceptance Scenarios**:

1. **Given** no login, **When** a client connects, **Then** it's refused.
2. **Given** the sensor, ingestion and web-app logins, **When** the stack starts, **Then** readings
   flow from the node to the database and the dashboard as before.
3. **Given** a node with a wrong password, **When** it connects, **Then** it's refused and its LED
   shows red.

---

### User Story 2 - Each login can only do its job (Priority: P1)

Sensors may only publish readings and can't read anything; ingestion and the web app may only read
readings; the admin login can do everything for debugging.

**Why this priority**: A stolen sensor's password must not let someone read the house's data or
control devices.

**Independent Test**: With the sensor login, subscribe to `home/#`: nothing is received.

**Acceptance Scenarios**:

1. **Given** the sensor login, **When** it publishes to `home/<room>/<sensor>`, **Then** the message
   is delivered; **When** it subscribes, **Then** it receives nothing.
2. **Given** the ingestion or web-app login, **When** it publishes, **Then** the message is dropped.

---

### User Story 3 - Passwords never enter git (Priority: P1)

Passwords live in git-ignored files: the repository's `.env` for services, and the firmware's
`secrets.h` for the node. The broker builds its password file from them when it starts.

**Why this priority**: The repository is public.

**Independent Test**: `git grep` for each password finds nothing; changing one in `.env` and
restarting the broker applies it.

**Acceptance Scenarios**:

1. **Given** a fresh clone, **When** `.env` is created from `.env.example` with new passwords and the
   stack starts, **Then** the broker accepts exactly those passwords.
2. **Given** a password is changed in `.env`, **When** the broker restarts, **Then** the old one stops
   working.

---

### Edge Cases

- **A publish the login isn't allowed**: dropped silently by the broker (so when messages
  "disappear", check the permissions file first).
- **Permissions file readable by others**: the broker copies it to its data folder with private
  permissions at start.
- **A new kind of device** (a light, a camera): gets its own login and permissions, added in the
  same four places as the others.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The broker MUST refuse anonymous connections.
- **FR-002**: Each kind of client MUST have its own login: admin, sensor, ingestion, laravel.
- **FR-003**: Sensors MUST only be able to publish under `home/`; they MUST NOT be able to subscribe.
- **FR-004**: Ingestion and the web app MUST only be able to read under `home/`.
- **FR-005**: Passwords MUST come from git-ignored files, with placeholders only in the examples.
- **FR-006**: The broker MUST build its password file from the environment at every start.
- **FR-007**: The simulator MUST use the sensor login, so it behaves like a real node.

### Key Entities

- **Broker login**: a username and password for one kind of client.
- **Permission**: which topics a login may read and/or write.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: No client without a valid login can read or publish anything.
- **SC-002**: No password is in the repository or its history.
- **SC-003**: Adding a new kind of device needs only a new login and permission entry.

## Assumptions

- **Home network, no TLS yet.** Logins travel unencrypted on the LAN; TLS is needed before anything
  is exposed beyond it.
- **One login per kind of device for now.** Per-device logins (one per sensor or camera) come with
  the camera.

## Implementation

- **Where**: `mosquitto/mosquitto.conf`, `mosquitto/acl`, `mosquitto/entrypoint.sh`, `.env.example`,
  `docker-compose.yml`, `ingestion/src/env.ts` and config, `firmware/…/secrets.example.h`.
- **Tests**: CI validates `docker-compose.yml` and compiles the firmware; the web and ingestion
  suites run with the login settings.
- **Manual checks**: anonymous connect refused; sensor login can't subscribe; readings still flow end
  to end after `docker compose up`.
