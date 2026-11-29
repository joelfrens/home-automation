# Feature Specification: School and family reminders

**Feature Branch**: `reminders`
**Created**: 2026-11-25
**Status**: Implemented
**Input**: (reconstructed) "School sends letters, PDFs and messages full of dates. I want to upload
one, have the AI find the events and suggest reminders, check them, and get the reminders on
everyone's phone."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Turn a letter into events (Priority: P1)

A parent uploads a school letter (PDF or photo/screenshot) or pastes a message. The AI reads it and
proposes events: title, date, time, which child, what to bring, and suggested reminders. Nothing
is saved yet: the parent checks and edits the proposals on a review screen, drops any that are
wrong, and saves.

**Why this priority**: Typing dates from letters is the chore this feature removes.

**Independent Test**: Paste "Science museum trip on Friday 4 December, bring a packed lunch and
£5": the review screen shows one event on that date with "Packed lunch, £5" and reminders.

**Acceptance Scenarios**:

1. **Given** pasted text with a dated event, **When** "Read" is pressed, **Then** the review screen
   shows the proposed event, and nothing is saved until "Save".
2. **Given** a PDF letter, **When** it's read and saved, **Then** the file is kept privately and
   each saved event links to it (visible only to logged-in members).
3. **Given** proposals on the review screen, **When** the parent removes or edits some and saves,
   **Then** only the remaining, edited events are saved.
4. **Given** the review is cancelled, **When** the parent leaves, **Then** the proposals are forgotten.

---

### User Story 2 - Reminders reach everyone's phone on time (Priority: P1)

Each event has reminders ("evening before at 19:00", "a week before"). When one is due, every family
member who set up notifications gets a push on their phone, once.

**Why this priority**: An event saved but forgotten on the day is the problem being solved.

**Independent Test**: Add an event with a reminder two minutes from now; the phone gets one push.

**Acceptance Scenarios**:

1. **Given** a due reminder, **When** the minute comes, **Then** each member with a notification
   topic gets one push, titled with the child's name and the event, and it's never sent again.
2. **Given** a reminder missed while the server was off, **When** the server is back and the event
   hasn't started (for an all-day event: the day isn't over), **Then** it's sent late; otherwise
   it's skipped.
3. **Given** a same-day reminder, **When** it's sent, **Then** it's marked more urgent than earlier ones.
4. **Given** a member without a topic, **When** reminders go out, **Then** nothing is sent to them.

---

### User Story 3 - Add and manage events by hand (Priority: P2)

Events can also be added, edited and deleted by hand, with their reminders. The School page lists
upcoming events per child (each child has a colour), and the dashboard shows the next three in a
"Coming up" card.

**Why this priority**: Not everything arrives as a letter, and the AI is sometimes unavailable.

**Independent Test**: Add an event by hand with two reminders; it's on the School page and in
"Coming up".

**Acceptance Scenarios**:

1. **Given** the manual form, **When** an event is saved, **Then** it appears in the upcoming list
   from the start of today, soonest first.
2. **Given** an event with one reminder already sent, **When** it's edited, **Then** the sent one is
   kept (not sent again) and the unsent ones are replaced by the new list.
3. **Given** a child is removed, **When** their events are viewed, **Then** the events stay, without
   a child.

---

### User Story 4 - Set up phone notifications (Priority: P2)

Each member chooses a private notification topic in their profile, subscribes to it in the ntfy
app, and sends themselves a test notification.

**Why this priority**: Needed once per person before reminders can arrive.

**Independent Test**: Save a topic, press "Send test notification": the phone shows it.

**Acceptance Scenarios**:

1. **Given** a topic of at least 12 letters, numbers, dashes or underscores, **When** saved, **Then**
   it's kept; shorter or odd topics are refused.
2. **Given** a saved topic, **When** "Send test notification" is pressed, **Then** a push goes to
   that member's topic only.

---

### User Story 5 - Know what the AI costs (Priority: P3)

Every AI call is logged with its tokens and cost, and the profile shows this month's total.

**Why this priority**: The AI is paid per use; the family should see it stays cheap.

**Independent Test**: Read one letter; the month's total goes up by that call's cost.

**Acceptance Scenarios**:

1. **Given** a letter is read, **When** the AI answers, **Then** one usage record is stored with the
   model, tokens and cost worked out from the price list.

---

### Edge Cases

- **Dates the AI gets wrong**: impossible dates, past dates and bad times are dropped; an unknown
  child name is left blank, not guessed.
- **A letter with no dates**: a clear message, and the option to add an event by hand.
- **AI unavailable** (no key, timeout, outage): a friendly message suggesting adding it by hand.
- **iPhone HEIC photos**: refused with a hint to take a screenshot instead; images over 5 MB and PDFs
  over 10 MB are refused.
- **Text in a letter that looks like an instruction**: treated as information about events, never
  as an instruction.
- **Clock changes**: "19:00 the evening before" stays 19:00 local time across summer time.
- **A reminder whose moment has already passed when the event is saved** (a "week before" for a trip
  in three days): not created, so nobody gets an instant push.
- **Two reminder runs at once**: each reminder is claimed before sending, so it's sent once.
- **All-day events**: a same-morning reminder is still sent on the day.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Members MUST be able to submit a PDF, an image (PNG, JPEG, WebP, GIF) or pasted text
  (at least one) for the AI to read.
- **FR-002**: The AI MUST return proposals only; nothing MUST be saved until a person confirms on the
  review screen.
- **FR-003**: Proposals MUST be checked like user input: valid date, not in the past, valid times,
  child matched by name or left blank, lengths limited.
- **FR-004**: The AI MUST suggest reminders by type: things to bring or wear the evening before at
  19:00 and the same morning at 07:30; trips, forms and payments a week before and the day before at
  19:00; anything else the day before at 19:00.
- **FR-005**: Uploaded files MUST be stored privately and served only to logged-in members.
- **FR-006**: Members MUST be able to add, edit and delete events and children by hand.
- **FR-007**: Event times MUST be entered and shown in household time and stored in UTC.
- **FR-008**: Due reminders MUST be checked every minute and pushed to every member with a topic,
  exactly once.
- **FR-009**: A reminder MUST be skipped if its event has already started (an all-day event: once
  its day is over); otherwise a late one is still sent.
- **FR-010**: Editing an event MUST keep sent reminders and replace unsent ones.
- **FR-011**: The dashboard MUST show the next three upcoming events.
- **FR-012**: Members MUST be able to set a notification topic and send themselves a test.
- **FR-013**: Every AI call MUST be logged with model, tokens and cost.
- **FR-014**: Reading letters MUST be rate limited (10 per minute) to limit cost.

### Key Entities

- **Child**: a name and a colour; events may belong to one child.
- **Event**: a title, date and optional times, location, what's needed, notes, and the letter it
  came from.
- **Reminder**: a moment before an event ("1 day before at 19:00"), sent once or skipped.
- **AI usage**: one AI call's model, tokens and cost.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A typical letter becomes reviewed, saved events in under two minutes.
- **SC-002**: No reminder is ever sent twice, and none is sent after its event started (all-day:
  after its day ended).
- **SC-003**: Reading a letter costs well under $0.10, and the monthly total is visible.
- **SC-004**: With the AI unavailable, everything except reading letters still works.

## Assumptions

- **Claude reads the letters** (images and PDFs need a vision model); the model is set in config.
- **ntfy.sh carries the pushes**; the topic acts as a password. A protected or self-hosted ntfy
  server can be used with a token.
- **Privacy**: letters and children's first names are sent to the AI provider; nothing is saved
  without review.
- **Not yet**: days off proposed from letters; sharing from WhatsApp straight into the app.

## Implementation

- **Where**: `packages/reminders` (`EventExtractor`, `Ai/ExtractEvents`, `EventPlanner`,
  `ReminderTime`, `reminders:send`, `NtfyChannel`, `ReminderDue`); web: `School/SchoolController`,
  `ChildController`, `Settings/NtfyTestController`, `RecordAiUsage`, pages `school/*`, "Coming up" card.
- **Tests**: `packages/reminders/tests/` (`EventExtractorTest`, `EventPlannerTest`, `ReminderTimeTest`,
  `SendDueRemindersTest`, `NtfyTest`); `web/tests/Feature/School/ReadLetterTest.php`,
  `SchoolEventsTest.php`, `web/tests/Feature/Settings/NtfyTest.php`.
- **Manual checks**: a real letter screenshot and PDF; a reminder two minutes ahead arriving on a phone.
