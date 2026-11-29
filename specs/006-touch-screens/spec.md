# Feature Specification: Touch-screen friendly pages

**Feature Branch**: `contributor-docs`
**Created**: 2026-11-25
**Status**: Implemented
**Input**: "is the reminder screen works on touch screens?" … "what about touch screens connected to
rashberry pi?"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Use every page with a finger on the Pi screen (Priority: P1)

The Pi's touch screen is wide (1280×720), so the browser shows the desktop layout with its small
inputs and buttons. On any touch screen, every input, dropdown and button is big enough to tap
reliably, without changing how the app looks with a mouse.

**Why this priority**: The Pi in the hall is the main screen for the household; if it's fiddly, the
family won't use it.

**Independent Test**: In the browser's device mode with touch at 1280×720, every input and button on
the School and Routines pages is at least 44 px tall, and icon-only buttons (✕) 44 px wide.

**Acceptance Scenarios**:

1. **Given** a touch screen of any width, **When** a page is shown, **Then** inputs, selects and
   buttons are at least 44 px tall, icon-only buttons at least 44 px wide, checkboxes 24 px.
2. **Given** a computer with only a mouse, **When** the same page is shown, **Then** nothing changes.
3. **Given** a touch screen with a mouse plugged in too, **When** a page is shown, **Then** the
   touch sizes apply.

---

### User Story 2 - Taps behave like an app, not a web page (Priority: P2)

Double-tapping doesn't zoom, taps respond without delay, and long-pressing a button doesn't open a
menu or select its text.

**Why this priority**: Accidental zooms and selection on a kiosk screen are confusing and hard to
undo.

**Independent Test**: On the Pi, double-tap a button and long-press a link: no zoom, no menu.

**Acceptance Scenarios**:

1. **Given** a touch screen, **When** a button is double-tapped, **Then** the page doesn't zoom.
2. **Given** a touch screen, **When** a button or link is long-pressed, **Then** no context menu
   appears and no text is selected.

---

### User Story 3 - Everything works without hover or a keyboard shortcut (Priority: P2)

Every action has a visible button. Files can be chosen with a tap (drag-and-drop and paste are
extras, and the "paste with ⌘V" hint is hidden on touch screens). Phone keyboards show the right
keys, and dates and times use the device's own pickers.

**Why this priority**: Phones and the Pi have no hover, no right-click and no ⌘V.

**Independent Test**: On a phone, upload a letter, pick a date and add an event, using taps only.

**Acceptance Scenarios**:

1. **Given** a touch screen, **When** the upload box is tapped, **Then** the file picker (or camera
   and photo library on a phone) opens, and the ⌘V hint isn't shown.
2. **Given** a date or time field, **When** it's tapped, **Then** the device's own picker opens.
3. **Given** a phone, **When** a text field is focused, **Then** the page doesn't zoom in (text is at
   least 16 px).

---

### Edge Cases

- **On-screen keyboard covers the bottom of the Pi screen**: main actions sit near the field or in a
  sticky bar (as on the review page).
- **New pages**: get the touch sizes automatically by using the shared components.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: On any device with a touch input, inputs, selects and buttons MUST be at least 44 px
  tall, icon-only buttons 44 px wide and checkboxes 24 px.
- **FR-002**: Devices with only a mouse MUST keep the normal desktop sizes.
- **FR-003**: Touch screens MUST NOT zoom on double-tap, and buttons and links MUST NOT show
  long-press menus or select text.
- **FR-004**: No information or action MUST be available only on hover or by right-click.
- **FR-005**: Choosing a file MUST work with a tap; drag-and-drop and paste are optional extras.
- **FR-006**: Text fields MUST set the right phone keyboard and enter key, and dates and times MUST
  use native pickers.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Every tap target in the app is at least 44×44 px on a touch screen.
- **SC-002**: A family member can complete each page's main task on the Pi and on a phone using
  only taps.

## Assumptions

- **Touch is detected, not guessed from width**, so a wide touch screen gets touch sizes.
- **The Pi runs Chromium in kiosk mode** with its own on-screen keyboard; setup is described in
  docs/touch.md.
- **Not yet**: an in-app keyboard (only if the system keyboard misbehaves on the Pi).

## Implementation

- **Where**: `web/resources/css/app.css` (the `any-pointer: coarse` block), the shared components in
  `web/resources/js/components/ui/`, `FileDrop`, rules for new pages in `docs/touch.md`.
- **Tests**: none automated (styles); manual checks below.
- **Manual checks**: Chrome device mode with touch at 1280×720 and 390×844; a real phone; the Pi.
