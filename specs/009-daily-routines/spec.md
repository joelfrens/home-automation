# Feature Specification: Daily routines and the "Now" widget

**Feature Branch**: `routines`
**Created**: 2026-11-29
**Status**: Implemented
**Input**: "I want to add more to the reminders - like reminding everyday at the time of leaving for
school a checklist ex. wear glasses, take tiffin, hat, gloves on winter days if temperature falls to
below 5 degrees, water bottle etc. Once the child is in school automatically switch to next
reminder. this could be a part of bigger dashboard showing like a widget"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - See today's checklist when it matters (Priority: P1)

At 07:45 on a school day, whoever looks at the dashboard (the Pi screen in the hall, or a phone)
sees "Leave for school" with one checklist per child, how long is left, and the weather for that
time. Each item is a big button; tapping it ticks it off, and the other screens show the tick too.

**Why this priority**: This is the reason for the feature: getting out of the door with
everything, without anyone having to remember the list.

**Independent Test**: Create one routine from 07:45 to 08:45 with three items, open the
dashboard at 08:00 and tick an item; it shows as ticked on a second screen.

**Acceptance Scenarios**:

1. **Given** a routine from 07:45 to 08:45 on weekdays, **When** the dashboard is opened at 08:00 on
   a Monday, **Then** the widget shows that routine, its items and "Until 08:45 · 45 min left".
2. **Given** two children, **When** an everyone-routine is shown, **Then** there is one column per
   child, and an item set for one child (glasses) appears only in that child's column.
3. **Given** the checklist on two screens, **When** an item is ticked on one, **Then** the other
   shows it ticked within a few seconds, and the column shows progress ("2/5", then "All done").
4. **Given** an item ticked today, **When** the same routine comes round tomorrow, **Then** the
   item starts unticked.

---

### User Story 2 - Move on by itself (Priority: P1)

Once the children are at school, the widget moves on to the next routine by itself, by time
only: no button, no location tracking. Between routines it says what comes next.

**Why this priority**: The screen must always show what matters now without anyone touching it.

**Independent Test**: With routines at 07:45–08:45 and 15:00–15:30, leave the dashboard open past
08:45: the widget changes without a reload and shows "Next: Pickup at 15:00".

**Acceptance Scenarios**:

1. **Given** the morning routine ends at 08:45, **When** the clock passes 08:45, **Then** the open
   dashboard updates by itself and shows the next routine's name and start time.
2. **Given** it's after the last routine on Friday, **When** the dashboard is opened, **Then** "Next"
   names Monday's first routine with its date.
3. **Given** a Saturday and only weekday routines, **When** the dashboard is opened, **Then** no
   routine is shown as current.

---

### User Story 3 - Weather- and day-aware items (Priority: P2)

Some items only matter on some days: hat and gloves when it's below 5 °C, a raincoat when rain is
likely, sun cream when it's hot, PE kit on Tuesdays. They appear only when they apply, with the
reason ("3 °C", "rain 60%").

**Why this priority**: Without it the list is either too long every day or misses the things that
change.

**Independent Test**: Give an item "colder than 5 °C"; with a forecast minimum of 3 °C it shows
"3 °C", with 9 °C it isn't listed.

**Acceptance Scenarios**:

1. **Given** an item "colder than 5 °C", **When** the lowest forecast temperature during the routine
   is below 5 °C, **Then** the item is listed with that temperature; otherwise it's hidden.
2. **Given** an item "rain likely 50%", **When** the rain chance during the routine is 50% or more,
   **Then** the item is listed with the chance.
3. **Given** an item for Tuesdays only, **When** it's Wednesday, **Then** the item isn't listed.
4. **Given** the weather is unavailable, **When** a weather-dependent item is evaluated, **Then** it
   stays on the list, marked "check the weather".

---

### User Story 4 - Pack the night before (Priority: P2)

During evening prep, the widget also shows tomorrow's morning list and weather, read-only, so bags
and clothes can be laid out the night before.

**Why this priority**: Mornings go better when the list was checked the evening before.

**Independent Test**: Mark evening prep as "prepares next morning"; at 19:30 on a Sunday the widget
shows Monday's "Leave for school" items and Monday's weather.

**Acceptance Scenarios**:

1. **Given** a routine marked "prepares next morning", **When** it's current, **Then** the widget
   shows the next day's first routine (within a week) with its items and weather, without tick
   buttons.
2. **Given** a school event tomorrow that needs something ("packed lunch, £5"), **When** the preview
   is shown, **Then** that need is in tomorrow's list.

---

### User Story 5 - Set up and change routines (Priority: P2)

A family member sets up the day's routines on a Routines page: names, times, days, who they're
for, and the checklist with conditions. A one-tap starter set gives a sensible school day to edit.
Days off (INSET days, holidays, illness) hide school routines.

**Why this priority**: Every family's day is different; the widget is only as good as its lists.

**Independent Test**: On an empty Routines page press "Add starter routines": five routines appear;
edit one item's label; today's ticks on other items are kept.

**Acceptance Scenarios**:

1. **Given** no routines, **When** "Add starter routines" is pressed, **Then** five routines are
   created: leave for school, pickup, after school, evening prep (Sunday–Thursday, prepares next
   morning) and bedtime (every day, also on days off).
2. **Given** routines exist, **When** "Add starter routines" is pressed again, **Then** nothing is
   added.
3. **Given** a routine with ticked items, **When** it's edited, **Then** the ticks on items that
   still exist are kept.
4. **Given** a day off for one child, **When** a school routine is shown that day, **Then** that
   child's column is left out; with a day off for everyone, the school routine isn't shown at all.

---

### Edge Cases

- **Overlapping routines**: the one that started later is shown.
- **No children set up**: one "Everyone" column.
- **A routine for one child**: only that child's column, hidden if that child has a day off.
- **School events with needs** ("PE kit", "£5 and a packed lunch") on a day: added to that day's
  first routine, in the column of the child the event is for (or every column).
- **Clock-change days**: routine times are household-local, so 07:45 stays 07:45 local time.
- **Two people tick the same item at once**: one tick results; the database never holds duplicates.
- **Reverb (live updates) down**: the tick is saved and this screen is right; other screens catch up
  within a minute.
- **Item removed while a screen shows it**: ticking it is refused ("That item no longer exists").
- **Weather service down**: see User Story 3, scenario 4.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST let family members create, edit and delete routines with a name,
  start and end time (same day, end after start), weekdays, and whether it's for everyone or one
  child.
- **FR-002**: A routine MUST be able to be marked as a school-day routine (hidden on days off),
  as preparing the next morning, and as inactive (ignored).
- **FR-003**: A routine MUST hold up to 30 checklist items, each with a label, optionally one child,
  and optional conditions: weekdays, colder than X °C, warmer than X °C, rain chance at least N%.
  All conditions on an item must hold for it to be listed.
- **FR-004**: The dashboard MUST show the routine whose time window contains the current
  household-local time, with one checklist per child as described in the edge cases.
- **FR-005**: The widget MUST show the end time, the time left, and the outdoor weather (lowest and
  highest temperature, rain chance) for the routine's window.
- **FR-006**: The widget MUST show the next routine (today or within the next week) with its start
  time, and its date when not today.
- **FR-007**: The widget MUST switch to the next routine at the end time without a page reload.
- **FR-008**: Weather conditions MUST be evaluated against the forecast for the routine's window;
  when the weather is unknown, conditional items MUST stay listed and be marked.
- **FR-009**: Ticks MUST be per item, per child and per day; ticking again MUST untick.
- **FR-010**: A tick MUST appear on all other open dashboards without a reload.
- **FR-011**: Ticks MUST be kept as history; a new day starts with nothing ticked.
- **FR-012**: Editing a routine MUST keep the ticks of items that weren't removed.
- **FR-013**: The things school events need on a day MUST be added as items to that day's first
  routine.
- **FR-014**: A routine marked "prepares next morning" MUST show the next day's first routine,
  read-only, with its weather and event needs.
- **FR-015**: Family members MUST be able to add and remove days off (date, optional child, optional
  reason); upcoming days off are listed.
- **FR-016**: "Add starter routines" MUST create the starter set only when there are no routines.
- **FR-017**: Only logged-in family members MUST be able to see, tick or change routines.

### Key Entities

- **Routine**: a named time window on chosen weekdays (for everyone or one child), with flags for
  school days, preparing the next morning, and active.
- **Checklist item**: a line on a routine's list, optionally for one child, with optional weekday
  and weather conditions.
- **Tick**: one item ticked for one child on one date, and who ticked it.
- **Day off**: a date when school routines are hidden, for one child or everyone.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: On a school day between 07:45 and 08:45 the dashboard shows the morning list with no
  interaction, every time.
- **SC-002**: A tick on one screen shows on another within 3 seconds while live updates work, and
  within 60 seconds when they don't.
- **SC-003**: The widget moves on within a few seconds of a routine's end time.
- **SC-004**: Every item on the checklist can be ticked with one tap on the Pi touch screen (targets
  at least 44 px).
- **SC-005**: A weather service outage never hides a weather-dependent item or breaks the dashboard.

## Assumptions

- **Time only.** Switching is by the clock; no "we've left" button, no location.
- **Dashboard only.** No phone push at leaving time for now (possible later via ntfy).
- **Weather comes from the outdoor-weather feature** (forecast for today and the next two days).
  Without a configured location, every weather item shows "check the weather".
- **Routines don't cross midnight**: the end is after the start on the same day.
- **Not yet**: days off proposed by the AI from school letters; lights reacting to routines.

## Implementation

- **Where**: `packages/reminders` (`RoutineBoard`, `RoutineChecks`, `RoutinePlanner`, models and
  migration, `Contracts\Weather`); web: `RoutineController`, `RoutineCheckController`,
  `RoutineChecked` event on the private `household` channel, `ForecastWeather` adapter, pages
  `dashboard.tsx` (`NowWidget`) and `routines/index.tsx`.
- **Tests**: `packages/reminders/tests/RoutineBoardTest.php` (stories 1–5, edge cases),
  `web/tests/Feature/Routines/RoutinesTest.php` (pages, ticking, broadcast, validation, starters,
  days off), `web/tests/Feature/ReadingsChannelTest.php` (household channel needs a login).
- **Manual checks**: live switching at the end time and ticks across two screens; touch targets on
  the Pi screen.
