# Feature Specification: Garden camera snapshots

**Feature Branch**: `camera`
**Created**: 2026-11-30
**Status**: Draft
**Input**: "I have received the atoms3r cam" … "garden view from inside", "Snap now button for now",
"lets keep the photos for 7 days", "Describe the photo, what has changed since yesterday? Is a patio
chair missing etc?"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Snap a photo of the garden from the dashboard (Priority: P1)

A small camera indoors looks out at the garden. On the dashboard, a Garden card shows the latest
photo and when it was taken. Pressing "Snap now" takes a new photo, which appears on every open
screen within a few seconds.

**Why this priority**: Seeing the garden on demand (from the Pi screen or a phone at work) is the
core of the feature.

**Independent Test**: Press "Snap now" on the dashboard: within 5 seconds a new photo with the
current time replaces the old one, on this screen and on a second one.

**Acceptance Scenarios**:

1. **Given** the camera is online, **When** "Snap now" is pressed, **Then** a new photo appears on the
   Garden card within 5 seconds, with the time it was taken.
2. **Given** the dashboard is open on two screens, **When** a photo is taken, **Then** both show it
   without a reload.
3. **Given** the camera is offline or doesn't answer, **When** "Snap now" is pressed, **Then** after
   15 seconds the card says the camera isn't responding, and keeps showing the last photo.
4. **Given** no photo has been taken yet, **When** the dashboard is opened, **Then** the card says so
   and offers "Snap now".

---

### User Story 2 - Photos are private (Priority: P1)

Photos can only be seen by logged-in family members. The camera has its own broker login that can
only send its photos and status and receive the "snap" command; it can't read anything else.

**Why this priority**: It's a camera in the home; a leak would be worse than for any other feature.

**Independent Test**: Open a photo's address in a private window: sent to the login page. With the
camera's login, subscribe to `home/#`: nothing is received.

**Acceptance Scenarios**:

1. **Given** a guest, **When** they open a photo's address, **Then** they're sent to the login page.
2. **Given** the camera's broker login, **When** it subscribes to anything but its own command topic,
   **Then** it receives nothing.
3. **Given** any other device's login (a sensor), **When** it publishes a "snap" command or a photo
   for the garden camera, **Then** the broker drops it.

---

### User Story 3 - One photo every day at noon (Priority: P2)

Every day at 12:00 (household time) the camera takes a photo by itself. It's marked as the daily
photo and is what "What's changed?" compares against the next day.

**Why this priority**: Comparisons only make sense against a photo from the same time of day (light
and shadows), and nobody should have to remember to take it.

**Independent Test**: Run the daily photo by hand; it's stored and marked as daily.

**Acceptance Scenarios**:

1. **Given** the camera is online, **When** it's 12:00, **Then** a photo is taken and marked as daily.
2. **Given** the camera is offline at 12:00, **When** the daily photo fails, **Then** it's logged and
   that day simply has no daily photo; nothing is retried later in the day.

---

### User Story 4 - "What's changed?" (Priority: P2)

Next to a photo, "What's changed?" asks the AI to describe the garden and list what's different from
the previous day's noon photo: "one patio chair is missing", "the bin has moved", "the gate is
open". If it can't tell (dark, rain, fog), it says so instead of guessing. The answer is saved with
the photo, so it's shown again without asking (and paying) twice.

**Why this priority**: Turns a photo into something useful at a glance, but the photos work without it.

**Independent Test**: Move a patio chair, snap a photo, press "What's changed?": the answer mentions
the chair; press it again: the same answer appears at once.

**Acceptance Scenarios**:

1. **Given** a photo and a daily photo from the day before, **When** "What's changed?" is pressed,
   **Then** a short description of the scene and a list of changes are shown under the photo.
2. **Given** no daily photo from the day before, **When** it's pressed, **Then** only a description
   is given, with "nothing to compare with yet".
3. **Given** a photo that's too dark or unclear, **When** it's pressed, **Then** the answer says what
   it can't tell, rather than listing invented changes.
4. **Given** a photo already described, **When** it's pressed again or the page is reopened, **Then**
   the saved answer is shown and the AI isn't called again.
5. **Given** the AI is unavailable, **When** it's pressed, **Then** a friendly message is shown and the
   photo is unaffected.

---

### User Story 5 - Photos are deleted after 7 days (Priority: P3)

Photos, and their descriptions, are deleted automatically once they're more than 7 days old.

**Why this priority**: Keeps storage small and the camera's history short, on purpose.

**Independent Test**: Back-date a photo by 8 days and run the clean-up: the photo and its file are gone.

**Acceptance Scenarios**:

1. **Given** a photo older than 7 days, **When** the daily clean-up runs, **Then** the photo, its
   description and its file are deleted.
2. **Given** a photo exactly 6 days old, **When** the clean-up runs, **Then** it's kept.

---

### Edge Cases

- **"Snap now" pressed twice quickly**: at most one photo per few seconds; extra presses are ignored,
  not queued.
- **A photo arrives that isn't a JPEG, or is unusually large** (over 200 KB): rejected and logged.
- **Live updates down**: the photo is saved; other screens show it on their next refresh.
- **Clock change**: the daily photo is at 12:00 household time all year.
- **Text in the AI's answer that looks like an instruction**: shown as text only; nothing acts on it.
- **Camera restarts**: it reconnects by itself and reports its status (online, signal strength).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The dashboard MUST show the garden camera's latest photo with the time it was taken.
- **FR-002**: Family members MUST be able to request a photo with "Snap now"; the photo MUST appear
  on all open dashboards without a reload.
- **FR-003**: If no photo arrives within 15 seconds of "Snap now", the card MUST say the camera
  isn't responding.
- **FR-004**: The camera MUST take a photo every day at 12:00 household time, marked as daily.
- **FR-005**: Photos MUST be stored privately and served only to logged-in family members.
- **FR-006**: The camera MUST have its own broker login, allowed only to send its photos and status
  and to receive its commands; the app's login MUST be allowed to send camera commands.
- **FR-007**: Incoming photos MUST be checked (JPEG, at most 200 KB) before they're stored.
- **FR-008**: "What's changed?" MUST send the photo and the previous day's daily photo (if any) to the
  AI and show a short description, a list of changes, and anything it couldn't tell.
- **FR-009**: The AI's answer MUST be checked like user input (lengths limited, list cleaned) and
  saved with the photo; a saved answer MUST be reused, not requested again.
- **FR-010**: AI calls MUST be logged for cost like other AI calls, and be rate limited.
- **FR-011**: Photos older than 7 days MUST be deleted daily, with their files and descriptions.
- **FR-012**: "Snap now" MUST be rate limited so repeated presses don't flood the camera.
- **FR-013**: The camera MUST report its status (online, signal strength, firmware version) and
  reconnect by itself after WiFi or broker loss.
- **FR-014**: The card MUST follow the touch rules (spec 006).

### Key Entities

- **Camera**: one device with a name ("garden"), its broker login and its last reported status.
- **Snapshot**: one photo from a camera, when it was taken, whether it was on request or the daily
  one, and optionally the AI's description, changes and which photo it was compared with.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A photo appears on the dashboard within 5 seconds of pressing "Snap now".
- **SC-002**: No photo can be seen without logging in.
- **SC-003**: No photo older than 8 days exists in storage.
- **SC-004**: A "What's changed?" answer costs under 2p and takes under 15 seconds.
- **SC-005**: Moving or removing a large object in the garden (a chair, the bin) is reported in the
  changes in good daylight.

## Assumptions

- **One camera, indoors, looking at the garden.** No cameras in bedrooms or bathrooms; the household
  knows the camera is there.
- **Photos only on request and once a day.** No timed series, no motion detection for now.
- **AI on request only, with Claude.** The owner agreed that garden photos (this one and the
  previous day's noon photo) are sent to the Claude API when "What's changed?" is pressed; nothing
  is sent otherwise. The README privacy section says so.
- **Photo size**: 640×480 JPEG, about 20–40 KB, sent over the existing MQTT broker.
- **Not yet**: live view (it would bypass the login and is heavy for the camera's chip; later through
  the app, behind the login); motion detection; more cameras; keeping chosen photos longer; ntfy
  push when something changes.
