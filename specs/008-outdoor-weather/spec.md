# Feature Specification: Outdoor weather

**Feature Branch**: `weather`
**Created**: 2026-11-25
**Status**: Implemented
**Input**: "We will need external weather api to get weather details. separate package?" … "can we
do the weather package first?"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - See the weather outside on the dashboard (Priority: P1)

The dashboard has an "Outside" card: the temperature now, and for the next 3 hours the lowest and
highest temperature and the chance of rain.

**Why this priority**: The indoor sensors can't say whether the children need coats.

**Independent Test**: With the location set, the dashboard shows "Outside" with a temperature that
matches a weather website.

**Acceptance Scenarios**:

1. **Given** a location is set, **When** the dashboard is opened, **Then** the Outside card shows the
   current temperature and the next 3 hours' range and rain chance.
2. **Given** no location is set, **When** the dashboard is opened, **Then** the card explains how to
   set one, and no request is made to the weather service.
3. **Given** the weather service is slow, **When** the dashboard is opened, **Then** the rest of the
   page shows at once and the card fills in when the weather arrives.

---

### User Story 2 - Weather for a time window, for other features (Priority: P1)

Other features (daily routines, later the briefing and lights) can ask "what's the weather between
07:45 and 08:45 tomorrow?" and get the lowest and highest temperature and the highest rain chance in
that window.

**Why this priority**: "Gloves below 5 °C" on the morning list (spec 009) depends on it.

**Independent Test**: Ask for tomorrow 07:45–08:45: the answer uses the 07:00 and 08:00 forecast hours.

**Acceptance Scenarios**:

1. **Given** a window inside the forecast, **When** it's asked for, **Then** every forecast hour from
   the hour the window starts in up to its end is used.
2. **Given** a window outside the forecast (beyond today and the next two days), **When** it's asked
   for, **Then** the answer is "unknown".
3. **Given** a window on a clock-change day, **When** it's asked for, **Then** local times map to the
   right hours.

---

### User Story 3 - Weather problems never break the app (Priority: P1)

If the weather service is down, slow or answers nonsense, the app shows "unavailable" and carries
on, and doesn't ask again for a few minutes.

**Why this priority**: Weather is a nice-to-have; it must never cause an error page on the Pi.

**Independent Test**: Block the weather service: the dashboard still loads, the card says weather is
unavailable.

**Acceptance Scenarios**:

1. **Given** the service returns an error, times out or sends an unexpected answer, **When** weather
   is asked for, **Then** the answer is "unknown", the problem is logged, and no error is shown.
2. **Given** a failure, **When** weather is asked for again within 5 minutes, **Then** no new request
   is made; after that, it tries again.

---

### Edge Cases

- **Many screens and features asking at once**: one request is shared through a 30-minute cache.
- **Forecast hours with missing values**: skipped, not treated as zero.
- **Privacy**: only the coordinates, rounded to about 1 km, are sent.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST get the forecast for a configured location from a free service that
  needs no key (Open-Meteo).
- **FR-002**: Without a configured location the feature MUST be off and make no requests.
- **FR-003**: Coordinates MUST be rounded to 2 decimals before they're sent.
- **FR-004**: The forecast MUST cover today and the next two days, hour by hour, and be cached for
  30 minutes (configurable).
- **FR-005**: The system MUST give the current temperature and, for any time window, the lowest and
  highest temperature and the highest rain chance.
- **FR-006**: Failures MUST give "unknown", be logged, and pause new requests for 5 minutes.
- **FR-007**: The dashboard's Outside card MUST load after the rest of the page.
- **FR-008**: A command MUST print the location, current temperature and next 3 hours, for checking
  the setup.

### Key Entities

- **Current weather**: the temperature now and the time it applies to.
- **Outlook**: lowest and highest temperature and rain chance for a window.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: The dashboard never waits for the weather service.
- **SC-002**: At most one request every 30 minutes reaches the weather service in normal use.
- **SC-003**: A weather outage causes no error page.

## Assumptions

- **Live only, no history.** Outdoor temperatures aren't stored ("not now" by the owner).
- **Household time zone** is used for the forecast hours.
- **Non-commercial use** of Open-Meteo's free service.

## Implementation

- **Where**: `packages/weather` (`Forecast`, `Current`, `Outlook`, `weather:show`); web:
  `DashboardController` (deferred `weather` prop), `components/weather/outside-card.tsx`.
- **Tests**: `packages/weather/tests/`, `web/tests/Feature/DashboardTest.php` (deferred prop, data,
  off without a location).
- **Manual checks**: `php artisan weather:show` against the real service.
