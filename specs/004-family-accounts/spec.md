# Feature Specification: Family accounts

**Feature Branch**: `family-accounts`
**Created**: 2026-11-23
**Status**: Implemented
**Input**: (reconstructed) "Everyone in the family should have their own login. Registration stays
off; an admin adds family members. Live data must only reach logged-in family members."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - An admin adds a family member (Priority: P1)

An admin opens Settings → Family, enters a name, email and a password (and optionally makes them an
admin). The new member can log in straight away.

**Why this priority**: Without it only one person can use the app; reminders and ticks need to know
who's who.

**Independent Test**: As the admin, add a member; log in as them in another browser.

**Acceptance Scenarios**:

1. **Given** an admin, **When** they add a member with a unique email and a confirmed password,
   **Then** the member can log in, and is listed on the Family page.
2. **Given** the admin box is ticked, **When** the member is added, **Then** they're an admin.
3. **Given** an email already in use, or passwords that don't match, **When** they try to add the
   member, **Then** it's refused with a message.

---

### User Story 2 - Admins manage who has access (Priority: P1)

Admins can remove members and give or take away admin rights. The household always keeps at least
one admin.

**Why this priority**: People leave (a lodger, an au pair); access must be removable without
locking everyone out.

**Independent Test**: With two admins, take admin away from one; try to take it from the last: refused.

**Acceptance Scenarios**:

1. **Given** an admin, **When** they remove another member, **Then** that member can't log in any more.
2. **Given** an admin, **When** they try to remove themselves on the Family page, **Then** it's
   refused (deleting your own account goes through your profile, with your password).
3. **Given** the last admin, **When** anyone tries to take their admin away or they delete their own
   account, **Then** it's refused.
4. **Given** an admin who gives up admin, **When** it's saved, **Then** they're sent to their profile
   (the Family page is admin-only).

---

### User Story 3 - Only admins see the Family page (Priority: P2)

Members who aren't admins can't open the Family page or add or remove anyone.

**Why this priority**: Children have accounts too; they shouldn't manage access.

**Independent Test**: Log in as a non-admin and open the Family page address: refused.

**Acceptance Scenarios**:

1. **Given** a member who isn't an admin, **When** they open Settings → Family or send an add or
   remove request, **Then** it's refused.
2. **Given** a guest, **When** they open the Family page, **Then** they're sent to the login page.

---

### Edge Cases

- **No email server**: new members' emails count as verified; there are no invite emails.
- **First install**: the seeder creates the first account as an admin.
- **Removed member with an open page**: their next request is sent to the login page.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Admins MUST be able to list, add and remove family members.
- **FR-002**: A new member MUST need a name, a unique email and a confirmed password.
- **FR-003**: Admins MUST be able to give and take away admin rights.
- **FR-004**: The system MUST always keep at least one admin: the last admin can't be demoted,
  removed or delete their own account.
- **FR-005**: Admins MUST NOT be able to remove themselves on the Family page.
- **FR-006**: Only admins MUST be able to open the Family page and use its actions.
- **FR-007**: Private live channels MUST only be open to logged-in family members.

### Key Entities

- **Family member**: a user with a name, email, password and an admin flag.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: An admin can give someone a working login in under a minute.
- **SC-002**: There is no sequence of actions that leaves the household with no admin.

## Assumptions

- **Registration stays off.** The only way in is an account made by an admin.
- **One household.** Every member sees the same household data; there are no per-person permissions
  beyond admin.

## Implementation

- **Where**: web: `Settings/FamilyController`, `FamilyMemberStoreRequest`, `User::isLastAdmin()`,
  the `admin` gate, `pages/settings/family.tsx`, `routes/channels.php`, `DatabaseSeeder`.
- **Tests**: `web/tests/Feature/Settings/FamilyTest.php`, `web/tests/Feature/ReadingsChannelTest.php`.
