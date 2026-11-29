# Feature Specification: Shopping list with AI suggestions

**Feature Branch**: `shopping-list`
**Created**: 2026-11-29
**Status**: Draft
**Input**: (reconstructed from the roadmap) "A shared shopping list for the family, and an AI that
suggests next week's list from what we usually buy."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - One shared list everyone can add to (Priority: P1)

Anyone in the family adds items to one shared list (from a phone, the Pi screen or a laptop), with
an optional quantity. In the shop, items are ticked off; every screen shows the same list at once.

**Why this priority**: The list itself is useful from day one, with or without AI.

**Independent Test**: Add "milk, 2" on a phone; it appears on the Pi screen within a few seconds;
tick it on the Pi and the phone shows it ticked.

**Acceptance Scenarios**:

1. **Given** the shopping page, **When** a member types "milk" and presses enter, **Then** it's added
   at once and the field is ready for the next item.
2. **Given** the list open on two screens, **When** an item is added or ticked on one, **Then** the
   other updates without a reload.
3. **Given** an item added by mistake and not yet ticked, **When** it's removed, **Then** it's gone.
4. **Given** "Milk" is already on the list, **When** someone adds "milk", **Then**
   [NEEDS CLARIFICATION: merge into the existing item (adding quantities), or warn and add anyway?]

---

### User Story 2 - Clear the shop, keep the history (Priority: P1)

After shopping, "Clear ticked" empties the ticked items from the list. They're kept as purchase
history, which powers quick-add chips and suggestions.

**Why this priority**: Without history there's nothing for suggestions or chips to learn from.

**Independent Test**: Tick three items and clear: the list is empty of them, and the history shows
three purchases with today's date.

**Acceptance Scenarios**:

1. **Given** ticked items, **When** "Clear ticked" is pressed, **Then** they leave the list and are
   kept as bought on that date.
2. **Given** the list, **When** it's shown, **Then** chips offer the most frequently bought items
   that aren't on the list, for one-tap adding.
3. **Given** who may clear ticked items, **Then** [NEEDS CLARIFICATION: any member, or only
   admins?]

---

### User Story 3 - Suggest next week's list (Priority: P2)

"Suggest for next week" asks the AI to look at the last 8 weeks of purchases and propose what's
likely needed, with a short reason ("bought every week", "last bought 3 weeks ago"). Nothing is
added until someone taps "Add" on a suggestion or "Add all".

**Why this priority**: Saves remembering the regulars, but the list works without it.

**Independent Test**: With 8 weeks of history where milk is bought weekly, the suggestions include
milk with a reason; nothing is added until "Add" is tapped.

**Acceptance Scenarios**:

1. **Given** purchase history, **When** suggestions are asked for, **Then** a list of items with
   quantities and reasons is shown, and nothing is added yet.
2. **Given** an item already on the list, **When** suggestions are made, **Then** it isn't suggested.
3. **Given** a suggestion, **When** "Add" (or "Add all") is tapped, **Then** it's added to the list.
4. **Given** the AI is unavailable, **When** suggestions are asked for, **Then** a friendly message
   is shown and the list still works.
5. **Given** when suggestions are made, **Then** [NEEDS CLARIFICATION: only on the button, or also
   automatically once a week (e.g. Saturday morning, shown on the dashboard)?]

---

### User Story 4 - Find things in the shop (Priority: P3)

Items are grouped by category (fruit and veg, dairy, bakery, …) so the list follows the shop.

**Why this priority**: Nice in the shop, but the list works without it.

**Independent Test**: Add "apples" and "milk": they appear under different categories.

**Acceptance Scenarios**:

1. **Given** a new item, **When** it's added, **Then** it gets a category [NEEDS CLARIFICATION: from
   a fixed list chosen by the member, guessed from past purchases of the same name, or suggested by
   the AI?]
2. **Given** a list, **When** it's shown, **Then** items are grouped by category, uncategorised last.

---

### Edge Cases

- **Two people tick the same item at once**: it ends up ticked once.
- **Same item written differently** ("semi skimmed milk" / "Milk"): counted as one in history where
  the names match ignoring case; smarter matching comes later.
- **Item names in a suggestion that look like instructions**: treated as text, never instructions.
- **Live updates down**: the change is saved; other screens catch up on their next refresh.
- **Very long list**: still usable on a phone (one-handed, big tick targets).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Members MUST be able to add items with a name and an optional quantity, and tick and
  untick them.
- **FR-002**: Members MUST be able to remove items that aren't ticked.
- **FR-003**: "Clear ticked" MUST remove ticked items from the list and keep them as purchase history,
  never delete them.
- **FR-004**: The page MUST offer one-tap chips for frequently bought items not already on the list.
- **FR-005**: Changes MUST appear on other open screens without a reload.
- **FR-006**: The AI MUST suggest items from the last 8 weeks of history (times bought, last bought,
  usual quantity), each with a quantity and a reason, skipping items already on the list.
- **FR-007**: Suggestions MUST only be added when a member taps "Add" or "Add all".
- **FR-008**: Suggestions MUST be checked like user input (names and quantities limited in length,
  duplicates removed).
- **FR-009**: The AI call MUST be logged for cost like other AI calls, and be rate limited.
- **FR-010**: Items MUST be grouped by category [NEEDS CLARIFICATION: see User Story 4].
- **FR-011**: The page MUST follow the touch rules (spec 006): big tick targets, the right phone
  keyboard, enter adds the item.
- **FR-012**: Only logged-in members MUST be able to see or change the list.

### Key Entities

- **Shopping item**: a name, optional quantity and category, who added it, when it was ticked, and
  when it was cleared (cleared items are the purchase history).
- **Suggestion**: a proposed item with quantity and reason, not stored until added.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Adding an item takes one field and the enter key, under 3 seconds.
- **SC-002**: A change on one screen shows on another within 3 seconds while live updates work.
- **SC-003**: After 4 weeks of use, suggestions include most of the items bought every week.
- **SC-004**: Suggestions cost well under $0.01 each.

## Assumptions

- **One shared list** for the household, not one per shop or per person.
- **Claude first, then compare with a local model** for suggestions, chosen in config.
- **Not yet**: prices and receipts, a list per shop, sharing the list outside the family, smarter
  name matching (semantic search).
