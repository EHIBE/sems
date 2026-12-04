# 02 Functional requirements

| Field | Value |
|---|---|
| Topic | What each module must do, as numbered requirements with acceptance criteria |
| Answers | What a feature must do and at which priority. Which scenario proves it. Which decision or open item shapes it |
| Owns IDs | `FR-ACC-001` to `FR-AUD-005` (279 requirements across 13 modules, FR-PUB-026 removed) |
| Related | [01-prd.md](01-prd.md) (scope), [03-non-functional-requirements.md](03-non-functional-requirements.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [20-testing.md](20-testing.md) |
| Status | FR-SCR-051, FR-SCR-052, FR-VOL-025, FR-VER-034, FR-JPG-011, FR-NTF-013, FR-RPT-009 and FR-SET-011 added, FR-PUB-026 removed and FR-PUB-008 superseded, and 28 FRs amended 2026-12-05 (SEMS-82, D231 to D259). Checked against the code 2026-11-01. FR-TVP-013 to FR-TVP-017 added and FR-TVP-005 and FR-TVP-007 amended 2026-12-04 (SEMS-81, D224 to D229). FR-TVP-012, FR-JDG-027 and FR-JDG-028 added and FR-SCR-011, FR-JDG-015, FR-VER-018, FR-TVP-002, FR-TVP-011, FR-NTF-001, FR-NTF-005 and FR-RPT-003 amended 2026-12-04 (SEMS-81, D216 to D222). FR-PUB-026 to FR-PUB-028 added, FR-PUB-008 and FR-SCR-015 built and FR-AUD-004 amended 2026-12-03 (SEMS-80, D210 to D215). FR-JDG-024 to FR-JDG-026 and FR-SCR-047 to FR-SCR-050 added 2026-12-03 (SEMS-79, D201 to D208). FR-EVT-030, FR-SCR-042 to FR-SCR-046, FR-VOL-023, FR-VOL-024 and FR-TVP-011 added and FR-EVT-024, FR-SCR-029, FR-SCR-032 and FR-VOL-022 amended 2026-12-03 (SEMS-78, D192 to D200). FR-EVT-029, FR-JDG-022, FR-JDG-023, FR-SCR-039 to FR-SCR-041, FR-VER-032 and FR-VER-033 added and FR-EVT-019, FR-EVT-023, FR-EVT-026, FR-JDG-016, FR-JDG-018, FR-SCR-036, FR-VER-026, FR-VER-028 and FR-VER-030 amended 2026-12-02 (SEMS-77, D183 to D191). FR-PUB-023 to FR-PUB-025, FR-RPT-007, FR-RPT-008, FR-TVP-009 and FR-TVP-010 added 2026-12-01 (SEMS-73, D174 to D180). FR-VER-028 to FR-VER-031 and FR-SCR-038 added and FR-VER-020 amended 2026-12-01 (SEMS-72, D167 to D173). FR-ACC-016, FR-EVT-026 to FR-EVT-028, FR-SCR-036 and FR-SCR-037 added and FR-ACC-008, FR-EVT-003, FR-JDG-002, FR-JDG-019 and FR-JPG-002 amended 2026-11-30 (SEMS-71). FR-EVT-024, FR-EVT-025 and FR-SCR-027 to FR-SCR-035 added, FR-EVT-006, FR-EVT-020, FR-SCR-001, FR-SCR-014, FR-SCR-025 and FR-VOL-021 noted, on 2026-11-30 (SEMS-70, D148 to D156). FR-EVT-023, FR-VER-026, FR-VER-027 and FR-PUB-022 added and FR-SCR-023 updated on 2026-11-29 (SEMS-69). FR-SCR-019, FR-SCR-020 and FR-SET-010 added on 2026-11-02 (SEMS-18). FR-PUB-014 added on 2026-11-03 (SEMS-19). FR-PUB-018 to FR-PUB-021 added on 2026-11-27 (SEMS-66). As built notes on FR-VOL-020, FR-VER-018 and FR-TVP-003 added on 2026-11-06 (SEMS-20). FR-ACC-004 and the panel paths renamed on 2026-11-09 (SEMS-33, D55, D57). FR-VER-005 and FR-PUB-002 as built on 2026-11-10 (SEMS-34, D59). FR-ACC-002, FR-ACC-009 and FR-EVT-011 moved to COA on 2026-11-12 (SEMS-44, D63). FR-PUB-015 added on 2026-11-12 (SEMS-45, D64). FR-SCR-021, FR-SCR-022 and FR-VER-019 to FR-VER-022 added, FR-SCR-003 and FR-SCR-010 reworded, on 2026-11-15 (SEMS-51, D79 to D86). FR-SCR-023, FR-SCR-024 and FR-VER-023 to FR-VER-025 added, FR-SCR-003 and FR-SCR-010 reworded, on 2026-11-18 (SEMS-52, D87 to D96). FR-JPG-008 reversed, FR-ACC-014 and FR-ACC-015 added, on 2026-11-22 (SEMS-57, D108 to D113). FR-EVT-020 to FR-EVT-022, FR-SCR-025, FR-SCR-026, FR-VOL-021 and FR-VOL-022 added, FR-EVT-007, FR-EVT-011 and FR-VOL-002 noted, on 2026-11-28 (SEMS-67, D133 to D139). A row says "As built" where the code differs. History in [30-change-log.md](30-change-log.md) sections L, N, O, R, W, AM, AP, AT, AU and AX |

Priority labels: **M** = MVP, **R2** = Release 2, **S** = Stretch. Detail for data fields lives in [07-data-model.md](07-data-model.md). IDs follow `FR-<MODULE>-<number>` and are stable. Each Gherkin scenario has one named Pest test ([20-testing.md](20-testing.md)).

## Accounts and authentication (FR-ACC)

**Purpose:** control who can enter which surface.
**Actors:** JPG, SSG officers, volunteers, judges, COA, TVP.

| ID | Requirement | Pri |
|---|---|---|
| FR-ACC-001 | JPG creates staff accounts for SSG, COA, TVP and JPG users and assigns exactly one role each | M |
| FR-ACC-002 | COA creates, edits, deactivates and reactivates volunteer accounts (name, username, initial password or invite), in the tabulator panel. A volunteer has no department: every volunteer is a COA member (D140). JPG may by policy. SSG may not (D63) | M |
| FR-ACC-003 | Judges are identity records, not user accounts. Each judge has a handle (for example `HYS-J03`) and a PIN per event | M |
| FR-ACC-004 | Panel access is decided by role in `canAccessPanel`. Roles: `super_admin` and `admin` (admin panel), `organizer`, `tabulator`, `publication` (D55, D57) | M |
| FR-ACC-005 | Volunteers authenticate to the volunteer PWA and receive a Sanctum token with ability `volunteer` and expiry of 14 days | M |
| FR-ACC-006 | Judges authenticate with handle + PIN and receive a token for the one event whose PIN matches, with ability `judge:event:{id}` and expiry at event end plus 6 hours, stored in UTC (D32, D42) | M |
| FR-ACC-007 | 5 consecutive failed PIN attempts per judge handle lock the handle for 15 minutes. The response is the same for real and unknown handles. SSG or JPG can unlock and reset; a PIN reset also lifts the lockout (D32, D121). The organizer and admin judge tables show the failed attempts and the lock within 5 seconds (D123). A right PIN after the sign-in window gets its own message (D122) | M |
| FR-ACC-008 | Initial passwords are generated and must be changed at first login. Since SEMS-71 the issuer can reopen the password for 30 minutes (FR-ACC-016, D166) | M |
| FR-ACC-009 | COA and JPG can reset volunteer passwords without email. SSG, COA and TVP staff reset through JPG (D63) | M |
| FR-ACC-010 | Deactivating an account revokes all its tokens, ends its sessions and rotates its remember token. The routes that sit outside the panels and use a web session or staff token (`/broadcasting/auth`, `/staff/attachments/{attachment}`) refuse a deactivated account, or one that must change its password, with 403 (ADR-41, ADR-43) | M |
| FR-ACC-011 | Filament's built-in two-factor sign-in is enabled for `admin`, `organizer` and `tabulator` (D34). Filament 5.10.1 ships `multiFactorAuthentication()` with app and email providers. Spike S6 confirms the setup | R2 |
| FR-ACC-012 | Idle session timeout for panels: 120 minutes. Without Remember me the panel session also ends when the browser closes (D125) **Amended** (SEMS-82, D252): the panel idle timeout is `accounts.idle_timeout_minutes` (default 120), read by `EndIdlePanelSession`; Livewire polling is not activity. | M |
| FR-ACC-013 | Bulk volunteer import from CSV | R2 |
| FR-ACC-014 | A `super_admin` can "View as" an active `admin`, `organizer`, `tabulator` or `publication` account from the staff users table (FR-JPG-008). The session acts as the target with the target's rights only. Every audit row written in it stores the target as actor and the super admin as impersonator (`audit_log.impersonator_id`). Start and stop are audited as `account.impersonation_started` and `account.impersonation_ended`. A dark banner on every page names the target and offers "Return to <impersonator name>", which goes back to `/admin/staff-users` (D108 to D112) | M |
| FR-ACC-015 | A signed-in user who opens a panel they cannot enter gets a 403 wrong panel page that names the panel and their role and links to their own panel, and never shows data of the refused panel. An inactive account or a volunteer with a web session is signed out at once and told "This account is not active" or "Volunteers use the volunteer app". JSON and Livewire requests keep a plain 403, and a guest still gets the panel's login. The 403, 404, 419 and 500 pages are styled, show "Error <code>. Reference <request id>" and no trace, and lead to the viewer's own panel or the public page. `api/*` keeps problem+json, `staff/*` and `broadcasting/*` keep their plain 401. Login on another panel's login form signs in any active staff user with a panel, who then lands on the wrong panel page with one click to their own (D113) | M |
| FR-ACC-016 | **Credential modal** (D166): every password or PIN issued in a panel opens a modal with the username or handle, the value with a copy button, the expiry and a countdown, and print for PINs. The issuer reopens it in the same panel for 30 minutes while holding the reset ability; admin and super admin open it from the Admin panel; nobody opens it while impersonating. Each open is audited as `credential.viewed` without the value | M |

**Acceptance criteria**

```gherkin
Scenario: Volunteer is locked out of other panels
  Given a user with role volunteer
  When they open /tabulator or /organizer in a browser
  Then they receive the 403 page "Volunteers use the volunteer app" and no panel data is loaded
  And their web session is signed out

Scenario: Judge PIN lockout
  Given judge handle HYS-J03 with 5 consecutive failed PIN attempts
  When the judge submits a correct PIN
  Then the login is refused with a lockout message and an unlock time
  And the response is identical to the one for an unknown handle
  And an audit entry records the lockout
```

## Edition, event and schedule management (FR-EVT)

**Purpose:** let SSG define the whole competition as data.
**Actors:** SSG (full), JPG (support), all others read.

| ID | Requirement | Pri |
|---|---|---|
| FR-EVT-001 | Edition record: name (editable), year, start date, end date, status (`draft`, `active`, `closed`), kind (`real`, `rehearsal`). Decision D17 | M |
| FR-EVT-002 | Only one `real` edition can be `active`. Any number of `rehearsal` editions can exist. A `real` edition cannot be closed while an approved final ranking of it has not been published (409, D46) | M |
| FR-EVT-003 | Categories as data (name, slug, color token). Seeded: Sports, Academic, Socio-Cultural, Partner Clubs (Hiyas was seeded until SEMS-71 and is now a Socio-Cultural pageant, D157). A saved name change refreshes the standings and the public page at once (D52, FR-PUB-014). As built in SEMS-59 the logo is seeded from `public/images/teams/<code>.webp` and shown on the public standings and schedule (D116) | M |
| FR-EVT-004 | Venues as data. Seeded from both schedules: Covered Area 1, Covered Area 2, Open Field, Takraw Court, Tennis Court, Fitness Center, Library, Auditorium, Conference Room C, NDDU Grounds, HRM Building, LS 409, LS 411, AVR 1, RB | M |
| FR-EVT-005 | Departments as data: code, name, team name, color tokens, logo. Seeded with the 5 departments. A saved change to the code, name, team name or colours refreshes the standings and the public page at once (D52, FR-PUB-014) | M |
| FR-EVT-006 | Event record: name, category, scoring format (`rank_points`, `round_robin`, `rubric`), is_scored, is_judged, points table, tie policy, forfeit policy, status. As built since SEMS-70: the record also has a competition format (FR-EVT-024), and the form offers `round_robin` as a scoring format only on an event that already has it (D148) | M |
| FR-EVT-007 | Event sessions: one event has many scheduled sessions (date, start, venue, label such as "Round 1"). End time and venue are optional because the source schedules lack them (D33, OI-52). A tournament across days is one event with many sessions. As built in SEMS-67 a round carries its own time, venue and day (FR-EVT-020), and sessions stay for events without rounds and for production sessions (D133) | M |
| FR-EVT-008 | Event entries: by default one entry per department. SSG can exclude a department (no participant) or add several entries for one department. Once the event has any result version or forfeit report, entries cannot be added, restored, relabelled or removed (422), and once its final ranking is approved they cannot change at all (403, FR-EVT-019) | M |
| FR-EVT-009 | Points table per event: rank number to points. Validation: ranks contiguous from 1, points non-negative, non-increasing | M |
| FR-EVT-010 | Copy points table from another event | M |
| FR-EVT-011 | COA assigns one or more volunteers per event, one marked primary, on the Volunteers tab of the tabulator event page (D63). As built in SEMS-67 the assignment is per round or for the whole event (FR-EVT-021, D134) | M |
| FR-EVT-012 | Assign judges and set criteria for judged events ([judging rules](10-judging-rules.md)) | M |
| FR-EVT-013 | Marking an event `is_scored = false` keeps it on the schedule without result entry (ceremonies, masses) | M |
| FR-EVT-014 | Reschedule a session. Writes a change-log row and notifies the SSG officers, the assigned volunteers and judges, COA and TVP | M |
| FR-EVT-015 | Schedule CSV import with a dry-run preview (format in [29-reference-data.md](29-reference-data.md)) | R2 |
| FR-EVT-016 | Clone events from a previous edition | R2 |
| FR-EVT-017 | A judged event automatically creates its judging setup record (decision from the information file) | M |
| FR-EVT-018 | Warn on duplicate event names within an edition. The data model has a unique constraint on (`edition_id`, `name`), so the warning is the validation message (OI-54) | M |
| FR-EVT-019 | Once the final ranking of an event is Approved, SSG cannot change its points table, scoring format, scored or judged flag, tie policy, forfeit policy or round combination rule, or its entries (D44). Once the event has any result version, the judged flag and the kind of a round cannot change either. The release delay override stays editable. Only COA reopen ([verification and audit](11-verification-and-audit.md)) can unlock, and a recalculation follows. As built nothing lifts the lock (OI-86, [09-scoring-rules.md](09-scoring-rules.md)). Amended by D183 (SEMS-77): judge scores or a forfeit report also lock the judged flag, for an ordinary event as for a segment | M |
| FR-EVT-020 | Round schedule and format. A round has an optional name (blank reads "Round {sequence}"), a start, an end, a venue and a day number (Asia/Manila on the form), and a format: `match` (one head-to-head game between side 1 and side 2) or `ranked` (ranks a field: heats, Swiss, quiz, judged shows). A match side is one of the event's teams, or "Winner of" or "Loser of" an earlier round of the same event. Refused (422): a match without both sides, a judged match, sides on a ranked round, the same team or source on both sides, a team of another event, a source that is not an earlier round, moving a source round to or past the round that takes its team, an end without a start, and two rounds of one event overlapping at one venue. Format and sides lock once the event or the round has a result. An event may have no rounds and only a final ranking (D133). Since SEMS-70 a generated round keeps its format, sides and bracket place until the bracket is rebuilt, and it cannot be deleted on its own. Its name, schedule, venue and day stay editable (D154) | M |
| FR-EVT-021 | COA assigns volunteers per scope: one or more rounds, or the whole event, one primary per scope, on the Volunteers tab of the tabulator event page. A round assignment covers only that round. A whole-event assignment covers the final ranking and an event without rounds, and no longer covers rounds. Each volunteer record in the tabulator panel has a View page with a read-only list of the volunteer's assigned rounds (D134) | M |
| FR-EVT-022 | An event's span is derived on read from its rounds and sessions and never stored. It shows as "Day 1 to Day 5", "Day 1" for one day, or dates such as "Mar 23 to Mar 27" when day numbers are missing, in the organizer and tabulator event lists, the volunteer app, the public schedule and the Telegram schedule (D137) | M |
| FR-EVT-023 | **Awards** (SEMS-69, D142): `organizer` only (ability `standings.manage_awards`) creates, edits, archives and deletes the awards of the current edition in the organizer panel (Results, Awards). An award has one event of the edition, a title of 3 to 100 characters on one line, unique per event while not archived (trimmed, case folded), and points in tenths from 0 to 100000. It is locked while it has an active winner, after Finalize and in a Closed edition. Delete removes an award that never had a winner, else archives it. Amended by D189 and D190 (SEMS-77): the event is optional (an award of the whole edition such as Best Float), the title is unique across the edition while not archived, an award may have up to 5 places (FR-SCR-040), and an award of a pageant may link Best in segments (FR-SCR-041) | M |
| FR-EVT-024 | **Competition format** (SEMS-70, D148): every event has a competition format apart from its scoring format: Final ranking only (the default), Round robin, Single elimination or Double elimination. The competition format says how teams reach their place, and the scoring format says how a place becomes points. The event form shows it in a "Competition format" section with a description per option. A judged event must stay Final ranking only (422). The format cannot change once the event has a result version or a forfeit report (422), and the form disables it then. Amended by D193 (SEMS-78): a fifth format, Round robin and final (FR-SCR-043). | M |
| FR-EVT-025 | **Event View page and Rounds tab** (SEMS-70, D155): the organizer Events resource has a View page with the event detail and a Rounds relation manager. Create, edit and delete there go through the round Actions (FR-EVT-020). The tabulator and publication event View pages get a read-only Rounds relation manager. The Rounds resource stays for the list across events | M |
| FR-EVT-026 | **Pageant and segments** (D157, D158, D162): the event form has "Pageant (has segments)". A pageant's View page has a Segments relation manager with Edit segments (names and weights totalling 100, prefilled with the 2026 COA weights) and Copy judges; COA has Copy volunteers. Entries are kept on the pageant and synced to its segments. Amended by D183 (SEMS-77): a segment is no longer always judged; Edit segments has a Judged toggle per row (FR-EVT-029) | M |
| FR-EVT-027 | **Visibility** (D163): every event has "Open to the public" (the public schedule tags a closed event "Closed to the public") and "Release results on the public page" (when off the result is never released and its points still count) | M |
| FR-EVT-028 | **Matchup and View round** (D165): the Rounds tables show who plays in a Matchup column, and every Rounds relation manager and the Rounds resource open a read-only View round slide-over | M |
| FR-EVT-029 | **Judged or not judged segment** (D183): a pageant segment is judged or not judged through the event's judged flag, set by a Judged toggle in Edit segments and on the event form. The 2026 template prefills Hiyas on the Go as not judged and every other segment as judged. The choice locks once the segment has a result version, a forfeit report or judge scores. Copy judges refuses a not-judged segment | M |
| FR-EVT-030 | **Match settings** (SEMS-78, D192, D195, D198): the event form has a "Grand Final Reset" toggle (double elimination only, on by default), a "Match scores" section (Periods per match 0 to 9, Periods in the final 1 to 9, Period name, Extra period name, Who wins the match: Most periods won or Highest total) and a "One place per college" toggle (off by default). The reset and period settings lock once the event has a result version (422); the college rule locks once the final ranking is approved. The event page shows all three | M |

**Acceptance criteria**

```gherkin
Scenario: Locked points table
  Given Basketball has an Approved result
  When an SSG officer edits the points table
  Then the save is refused with the reason "Result already approved"
  And the officer sees a link to request a reopen from COA

Scenario: Change of venue
  Given a session of Volleyball at Covered Area 2 with two assigned volunteers
  When SSG changes the venue to Open Field
  Then a change-log row is saved with old and new values and actor
  And both volunteers, COA and TVP get a notification
```

## Scoring engine (FR-SCR)

**Purpose:** turn entered results into points and standings, deterministically.
**Actors:** system, COA (corrections).
Full rules are in [scoring rules](09-scoring-rules.md).

| ID | Requirement | Pri |
|---|---|---|
| FR-SCR-001 | Support three formats: `rank_points`, `round_robin`, `rubric` (decision D9). Amended by D148 (SEMS-70): round robin is now a competition format (FR-EVT-024). The scoring format `round_robin` stays for old rows and is hidden from the form | M for `rank_points` and `rubric`, R2 for `round_robin` |
| FR-SCR-002 | An event has zero or more rounds. Round results are stored, verified through the same COA state machine and shown to staff, but never change standings and are not shown publicly (D12, D28) | M |
| FR-SCR-003 | The event's final ranking is the only input to standings, together with the finalized deductions of the final deliberation (FR-SCR-021, D81) and the active additions (FR-SCR-023, D90) | M |
| FR-SCR-004 | Points per entry = points table value for its final rank, after tie and forfeit policies | M |
| FR-SCR-005 | Tie policy per event: `average`, `share_higher`, `share_lower`. Default `average` (ASSUMED, open item OI-05) | M |
| FR-SCR-006 | Forfeit and disqualification: entry status `forfeit`, `disqualified` or `no_show`, points 0 and no rank, listed after the competing entries. Remaining entries are re-ranked contiguously under the `close_gap` policy (ASSUMED, OI-06) | M |
| FR-SCR-007 | A volunteer can report a forfeit. The status becomes official only when COA approves (D10) | M |
| FR-SCR-008 | COA can set `disqualified` with a required reason | M |
| FR-SCR-009 | COA can change rank or score of a submitted result with a required reason (D11) | M |
| FR-SCR-010 | Standings are a pure function of the official result versions (state Approved or Locked) and the deductions that apply to the view (FR-SCR-022), plus the active additions (FR-SCR-024). Recomputing twice gives the same output | M |
| FR-SCR-011 | Two staff standings views: official (Approved or Locked) and projected (adds Submitted and Under review, labeled). The public page uses a third, released view. **Amended** (SEMS-81, D216): SSG reads the official view only, with no Projected tab on standings and no projected column on day points; COA and TVP keep both | M |
| FR-SCR-012 | Tie-break rule list per edition, ordered, set by SSG (D14). Rule types in [scoring rules](09-scoring-rules.md) | M |
| FR-SCR-013 | Unresolved tie after the rule list is shown as "Tied" and flagged to COA for a manual decision | M |
| FR-SCR-014 | Round-robin: matches, W/D/L, league points, in-event tie-breakers, conversion to final ranks. Built in SEMS-70 as the round robin competition format with its league table (FR-SCR-030, FR-SCR-032), and the final ranking built from it (FR-SCR-034) | R2 |
| FR-SCR-015 | Per-category standings in addition to overall. **As built** (SEMS-80, D211): a category view ranks teams by the counted event points of that category after event deductions, less that category's total deductions, with additions left out; ties break on that category's gold, silver and bronze and otherwise stay tied. The same raw points in both scoring methods (`RankByCategory`) | R2 (built) |
| FR-SCR-016 | Per-event round combination rule for events whose final rank is derived from rounds ([scoring rules](09-scoring-rules.md)) **Amended** (SEMS-82, D244): `sum_of_round_scores` and `weighted_rounds` work; weighted rounds need `rounds.weight` totalling 100. | R2 (built) |
| FR-SCR-017 | Rank validation: ranks must be a valid ordering with allowed ties, no gaps unless statuses explain them | M |
| FR-SCR-018 | Raw score is optional for rank events and stored for display | M |
| FR-SCR-019 | Overall scoring method per edition: `accumulated` (default, the sum of event points) or `percentage` (each category is worth a set share of 100 percent). Raw points, medals and events counted are still computed and shown. The method and weights follow FR-SCR-003 and FR-SCR-010 (D51, ASSUMED A17 to A20) | M |
| FR-SCR-020 | Percentage formula, edge rules and ranking ([scoring rules](09-scoring-rules.md) "Overall standings"): a category adds weight times points over the category leader's points, rounded half up to 0.01 percent. The `total_points` tie-break rule (FR-SCR-012) compares the overall score, and equal scores fall to the rest of the list or to "Tied" (FR-SCR-013). As built the formula is ASSUMED (OI-99) | M |
| FR-SCR-021 | Adjusted points: a team's points in an event are its raw points less its active deductions in that event. Raw points never change. Adjusted points feed the team total, category points, the `accumulated` total, the `percentage` overall score and the `category_points` tie-break rule. Places, medals, events counted and tie decisions do not change. Adjusted points can go below zero (D81) | M |
| FR-SCR-022 | Deductions per view: Projected applies every active deduction while the deliberation is In deliberation. Official and Released apply them only once it is Finalized. A deduction for an event a view does not count is left out of that view (D82) **Amended** (SEMS-82, D239): additions follow the same views. | M |
| FR-SCR-023 | Additions: an addition is a positive bonus to one team's total that is not a place in an event, such as a special award (Best Debater) or a daily ranking (War on Waste). Additions count toward the team total and the `accumulated` order only, shown as a separate Additions figure. Event points, adjusted event points, category points, category ranks, places, medals and tie decisions never change. The `total_points` tie-break compares the total with additions, the `category_points` rule ignores them. In a `percentage` edition additions show beside the overall score and do not change it (D90, OI-189). Since SEMS-69 the winner of an award with points is recorded as such an addition, linked to the award, so it counts the same way (D144) **Amended** (SEMS-82, D238, D239): SSG may file an addition report that COA approves into an addition; additions count only in the deliberation and finalized views, except award winner additions. | M |
| FR-SCR-024 | Additions per view: Projected and Official apply every active addition at once. Released applies them from the next release run. Removed additions are never applied (D89, OI-190) **Amended** (SEMS-82, D239): **superseded in part**. Projected applies additions only In deliberation, Official and Released only once Finalized; award winner additions apply in every view. | M |
| FR-SCR-025 | A match side that names an earlier round resolves on read to the winner or loser of that round's official result. A draw leaves both placeholders, and a walkover counts the absent side as loser. An unresolved side reads "Winner of Round 1" or "Loser of Round 1". A match result is a win, a draw or a walkover between its two sides, and is refused while a side is unresolved. Match results never change standings (D12, D133, D135). Since SEMS-70 an elimination match also refuses a draw (FR-SCR-033), and for a generated format the final ranking is built from the approved matches (FR-SCR-034). Match results still never change standings by themselves | M |
| FR-SCR-026 | COA cannot approve a correction that changes the winner or loser of a match round while a later round that takes that winner or loser has a submitted, under review, approved or locked result (409). A correction that keeps the winner passes (D136) | M |
| FR-SCR-027 | **Build a bracket** (SEMS-70, D148, D154): `organizer` and `admin` (ability `scoring.manage_rounds`) build the rounds of an event of the current edition from its competition format and a seeding. The seeding lists every entry of the event once, 2 to 64 entries. Refused (422): a judged event, a Final ranking only event without a bracket, an event with any result version or forfeit report, a seeding that is not every entry once, and more rounds than fit below the last sequence (65535). Generated rounds are match rounds numbered after the hand-made rounds, which stay. Rebuild replaces the generated rounds and sides, and for an event back on Final ranking only it removes them. Each build is one transaction under a row lock with one `bracket.generated` audit row | M |
| FR-SCR-028 | **Single elimination** (D149, D150): the bracket size is the next power of two, the byes go to the top seeds, and the standard seed slots keep seeds 1 and 2 apart until the final. It has ceil(log2 n) rounds and n minus 1 matches. A bye has no round row: the team is written into its next match. An optional Battle for Third between the semifinal losers, on by default, is added when there are two semifinals. Names read "Quarterfinal 2", "Semifinal 1", "Final" and "Battle for Third", and "Round 1, Match 3" before the quarterfinals | M |
| FR-SCR-029 | **Double elimination** (D149, D150): the winners bracket is the single elimination tree. Each winners loser drops to the losers bracket, which alternates minor rounds (losers play losers) and major rounds (drops meet the survivors), with the drops reversed on every other major round, starting with the first, to avoid early rematches. The winners champion meets the losers champion in the Grand Final. A conditional Grand Final Reset is played only when the losers champion wins it. It plans 2n minus 1 matches, and 2n minus 2 are played when the reset is not needed. Names read "Winners Semifinal 1", "Losers Round 2, Match 1", "Losers Semifinal", "Losers Final", "Grand Final" and "Grand Final Reset". Amended by D192 (SEMS-78): the reset is an event setting; when it is off no reset is planned (FR-SCR-042). | M |
| FR-SCR-030 | **Round robin** (D149): every team meets every other team once, n(n minus 1)/2 matches, built with the circle method. n even: n minus 1 rounds of n/2 matches. n odd: n rounds with one bye a round. The fixed team alternates home and away. Names read "Round 3, Match 2" | M |
| FR-SCR-031 | **Seeding and swaps** (D149, D154): the organizer sets the seeds on the build step. While the event has no result, the organizer swaps two teams across the opening slots from the bracket page, audited as `bracket.teams_swapped`. Later rounds follow the format and are never rewired by hand | M |
| FR-SCR-032 | **Read the bracket** (D151): winners advance and losers drop on read from the official match results, with no write. A match reads Waiting for teams, Next to play, Result awaiting approval, Decided, Draw, What if, not saved, or Not needed. A team reads Unbeaten, In the losers bracket, Out, Champion or In the league. Placings follow the bracket. Single elimination: 1 and 2 from the final, 3 and 4 from the Battle for Third or both semifinal losers 3, then ties by the round of elimination. Double elimination: 1 and 2 from the Grand Final, 3 the losers final loser, 4 the losers semifinal loser, then ties by losers round. Round robin: the league table, 3, 1 and 0 points, then points between the tied teams, score difference and scores for, and level teams share a rank. Teams are never ranked by total wins. Amended by D193 (SEMS-78): Round robin and final places 1 and 2 from its final, then the league order from 3 (FR-SCR-043). | M |
| FR-SCR-033 | **Match rules of a generated bracket** (D150, D153): an elimination match refuses a draw (422, "An elimination match needs a winner. Enter who won, or a walkover."). A round robin match allows it. A Grand Final Reset that is not needed, because the winners champion won the Grand Final, refuses a result (422), is skipped by the event lock and is left out of the volunteer rounds and the public schedule | M |
| FR-SCR-034 | **Final ranking from the bracket** (D152): for a generated format the system submits the final ranking from the bracket placings once the last needed match is approved, as the system actor with the remarks "Built from the approved matches of the bracket.", and COA approves it once. A typed final ranking for a generated event is refused (403) with an `auth.denied` row, reason `submissions.bracket_ranking_is_automatic`. Final ranking only events are unchanged | M |
| FR-SCR-035 | **Bracket page** (D155): a page per event at `/{panel}/events/{record}/bracket` in the organizer, tabulator and publication panels, opened by a "Bracket" action on the event rows and the View page. It draws a single elimination tree, the Winners, Losers and Grand final sections of a double elimination, or a round robin head-to-head matrix, round grid and league table. It refreshes every 10 s while visible and shows "Updated hh:mm". The organizer builds, rebuilds or removes the bracket, previews it without saving, plays what if picks that are never saved, edits a match's name, schedule, venue and day, and swaps opening teams. A tabulator opens "Review result" from a match card. No result is typed in the diagram | M |
| FR-SCR-036 | **Pageant ranking** (D159, D160, D161): a segment never counts toward the standings, the deliberation or the public side. When every segment has an approved result, the system submits the pageant's final ranking from the weighted segment scores for COA approval; a typed pageant ranking is refused; segments and weights lock after the first approved segment result. Amended by D186 (SEMS-77): each segment score counts after its approved segment deductions, and while COA has the crown reopened the system rebuilds the reopened revision after a segment change (FR-VER-032) | M |
| FR-SCR-037 | **COA Pageant monitor** (D164): a tabulator page with each segment's newest result, judging progress and a provisional crown, refreshed every 5 seconds. SSG and TVP see approved segment results only | M |
| FR-SCR-038 | **Tally toggles** on the consolidation board: "Apply deductions" and "Apply additions", both on by default. Any toggle off recomputes the selected view in memory without the deductions or additions it applies, with a callout naming the combination; nothing is stored, published or exported (D170) | M |
| FR-SCR-039 | **Segment deductions** (D184, D185): an approved deduction report on a pageant segment lowers that segment's score before the crown. Kinds: fixed points, points per judge (judged segment only) and percent of the segment score (0.01 to 100). Final = max(0, raw - fixed - per judge points - raw x sum of percents / 100), in thousandths, rounded half up once. Percents add up and are taken of the raw score. The raw score stays for display ([scoring rules](09-scoring-rules.md) "Deductions") | M |
| FR-SCR-040 | **Award places** (D189): an award has up to 5 places; place 1 keeps the award's points and places 2 to 5 have their own points, never higher than the place above. An award may have no event and then belongs to the whole edition. Each confirmed place records one addition, titled "{title} - {Nth} place" when the award has more than one place | M |
| FR-SCR-041 | **Best in award** (D190): an award of a pageant may link some of its segments with weights totalling exactly 100. The system suggests places from the weighted segment scores after deductions, rounded half up to three decimals, equal scores sharing a rank. The suggestion stays empty until every linked segment has an approved score. COA confirms each place | M |
| FR-SCR-042 | **Grand Final Reset setting** (D192): a double elimination event with the reset off plans 2n minus 2 matches and no "Grand Final Reset"; the Grand Final winner places 1 and its loser 2, and the lock never waits for a reset. With it on, the plan is unchanged | M |
| FR-SCR-043 | **Round robin and final** (D193): the system builds the round robin league and one "Final" whose sides are league ranks 1 and 2. They resolve only once every league match is approved, and read "League rank 1" and "League rank 2" until then. Places: final winner 1, final loser 2, then the league order from 3 with shared ranks kept. A draw in the final is refused | M |
| FR-SCR-044 | **Settle league tie** (D194): when a league tie leaves ranks 1 and 2 open, the final reads "Waiting for the league tie". COA (ability `scoring.settle_league_tie`) picks the two finalists from the tied ranks, including every team certain to play, with a reason of 1 to 500 characters, on the bracket page. Audited as `bracket.league_tie_settled`; another role gets 403 with `auth.denied` | M |
| FR-SCR-045 | **Period scores** (D195, D196): on an event with periods a match result needs each side's score for every period played (0 to 999), the deciding match uses the final count, most periods won may end at the majority, one extra period is allowed only from a level score, `raw_score` must equal the periods won or the summed points, a walkover has no periods, and a winner that differs from the periods needs remarks (422 otherwise). A correction without periods keeps the source periods | M |
| FR-SCR-046 | **One place per college** (D198): with the rule on, only a college's best placed entry keeps its place and points, the entries below move up and shared ranks stay. The approved ranking and the bracket are unchanged | M |
| FR-SCR-047 | **Category deduction** (D204, D207): SSG may file a deduction report against one category total instead of one event. It is fixed points only, has no round, names a category with a scored event in the current edition and a team entered in one of them. COA reviews it like an event report. It lowers the team's category points and total, never an event line, place or medal | M |
| FR-SCR-048 | **Category cap** (D206): a team's active category deductions never exceed its raw category points. Recording over the cap is refused with "At most N more points can be deducted.", Start deliberation sends an approved report over the cap back to Pending, and Finalize names the breach ("CEAT in Sports total") | M |
| FR-SCR-049 | **Category deduction day** (D205): per-day points and the public points history count a category deduction on the Manila day of its report's infraction time, else the Manila day it was recorded | M |
| FR-SCR-050 | **Addition for every team** (D208): Record ranking lists every team of the edition (a row can be removed), the place is optional, and "Same points for every team" gives every row the same points. All rows save in one transaction or none, and a team that already has the title on that day refuses the whole ranking | M |
| FR-SCR-051 | **Side labels** (SEMS-82, D232): each event names its match sides Home and Away (default) or Government and Opposition; the match form, bracket, review, summary, Telegram and volunteer app use them | M |
| FR-SCR-052 | **Game numbers** (SEMS-82, D236): each bracket game shows "Game N"; within a stage games with both sides known come first | M |

## Volunteer PWA (FR-VOL)

**Purpose:** fast, offline-safe result entry at the venue.
**Actors:** volunteers.

| ID | Requirement | Pri |
|---|---|---|
| FR-VOL-001 | Login with username and password, with a show and hide button on the password field (SEMS-65). Stays signed in for the token lifetime | M |
| FR-VOL-002 | Home shows Today, Upcoming and Finished lists of the volunteer's assigned events. As built in SEMS-67 an assigned round shows as its own card in the bucket of its own start (FR-VOL-021) | M |
| FR-VOL-003 | Event detail shows venue, time, entries, points table (read-only) and status | M |
| FR-VOL-004 | Result form adapts to the scoring format (rank entry with drag order or pick-per-rank, optional raw score, remarks) | M |
| FR-VOL-005 | Each round has its own form. Final ranking is a separate form step. A round result carries `round_id`, the final ranking carries none (D28) | M |
| FR-VOL-006 | Attach 1 to 3 photos of the paper score sheet. Client-side resize to 1600 px longest edge and JPEG quality 0.7. Target size 300 to 500 KB each | M |
| FR-VOL-007 | Review screen before submit. The volunteer must tick "I checked the names and ranks against the sheet" | M |
| FR-VOL-008 | Submit works offline. The item enters a local queue with a UUID and shows a **Queued** badge | M |
| FR-VOL-009 | Queue auto-syncs on reconnect and on app open. A manual **Sync now** button exists | M |
| FR-VOL-010 | Statuses shown: Draft, Queued, Sent, Under review, Approved, Rejected (with reason), Corrected, and the device-only Needs fix and Failed (retrying) | M |
| FR-VOL-011 | A rejected result returns to the volunteer with COA's reason. The volunteer edits and resubmits as a new version | M |
| FR-VOL-012 | After submit, the volunteer can edit within a window (default 10 minutes, ASSUMED, OI-14) unless COA opened it. An edit creates a new version that supersedes the old one (D26) | M |
| FR-VOL-013 | Forfeit report: choose the department, reason, optional photo | M |
| FR-VOL-014 | Finished tasks history is read-only and available offline from cache | M |
| FR-VOL-015 | App shell caches for offline load. Storage can be evicted on iOS, so the app must warn when the queue is non-empty and the app has not synced for 24 hours | M |
| FR-VOL-016 | Persistent storage is requested with `navigator.storage.persist()` where supported | M |
| FR-VOL-017 | Large tap targets (44 px minimum), high contrast, works at 360 px width | M |
| FR-VOL-018 | If the same event is open by two volunteers, the second sees a "someone else submitted" notice | M |
| FR-VOL-019 | Schedule change badge on affected events | M |
| FR-VOL-020 | Install prompt and a one-page install guide for Android and iOS. As built both apps already have an install prompt (`frontend/apps/volunteer/src/shared/installPrompt.ts`, `frontend/apps/judge/src/shared/install.ts`). The one-page install guide does not exist, and whether it is still needed is OI-117 **Amended** (SEMS-82, D259): the one-page guide is built at `/volunteer/install` and `/judge/install`, public, linked from the prompt and the Account page. OI-117 closed. | R2 (built) |
| FR-VOL-021 | Home shows a card per assigned round with the event, the round, the matchup across "vs", the day, time, venue, a primary badge and the event's day span, ordered by start time, and an event card for a whole-event assignment. The event page lists only the assigned scopes, and "Final ranking" only for a whole-event volunteer (D134). Since SEMS-70 a Grand Final Reset that is not needed is left out (D150). As built the Final ranking card still shows for a generated event, and its submit is refused with a clear message (OI-246) | M |
| FR-VOL-022 | A match round opens a match form: both sides, "Did both sides play?" for a walkover, one optional score per side, "Who won?" pre-filled from the higher score until picked by hand, Draw only when chosen, remarks, photos and the review tick. It submits offline through the same outbox. A side not yet known shows "This match waits for {placeholder}" and the form cannot be sent (D135). Amended by D196 (SEMS-78): on an event with periods the form takes a score per period instead (FR-VOL-023). | M |
| FR-VOL-023 | **Period scores** (D195, D196): on an event with periods the match form shows one score field per period for each side, named by the event's label ("Set 1"), with the final count on the deciding match and the extra period only when the regular periods end level. The match score and "Who won?" are filled in from the periods; a different winner asks for the reason in the remarks. Sides of a labelled entry read "CODE (label)" | M |
| FR-VOL-024 | **Result and history lines** (D197): the review and every history row show the event, the round, both team names and, for a match, the score line such as "CEAS 2 – 1 BC · 25-20, 22-25, 15-13" | M |
| FR-VOL-025 | **Phone notices** (SEMS-82, D247): the Account page turns web push on or off; sign-out unsubscribes; the page says when the browser cannot, the server is not set up or notices are blocked | R2 |

**Acceptance criteria**

```gherkin
Scenario: Offline submit and later sync
  Given a volunteer assigned to Futsal with no network signal
  When they complete the result form and tap Submit
  Then the item appears as Queued with a client UUID
  When the phone regains signal
  Then the item is sent exactly once with the Idempotency-Key equal to the UUID
  And the status changes to Sent without further action

Scenario: Replay after timeout does not duplicate
  Given a submission was sent and the server saved it but the response was lost
  When the client retries with the same Idempotency-Key
  Then the server returns the original result and creates no second version

Scenario: Rejection returns reason
  Given COA rejects a result with reason "Ranks 2 and 3 are swapped versus the sheet photo"
  Then the volunteer receives a notification and sees the reason on the event
  And the result is editable as a new draft version
```

## Judging (FR-JDG)

**Purpose:** run judged events with blind scoring and automatic tabulation.
**Actors:** SSG (setup), judges, COA (verify), TVP and SSG (read).
The combining formulas are not decided (open item OI-01, OI-02). The engine must support several methods and SSG picks per event.

| ID | Requirement | Pri |
|---|---|---|
| FR-JDG-001 | SSG marks an event judged. The system auto-creates its judging setup (FR-EVT-017) | M |
| FR-JDG-002 | SSG sets the number of judges and creates judge records (name, handle, optional org). A random 6-digit PIN is generated per judge per event and shown in a credential modal the issuer can reopen for 30 minutes (D166). A printable PIN card is available | M |
| FR-JDG-003 | SSG defines criteria (name and weight) and one scale for the event (minimum, maximum and step). Weights must total 100. Validation blocks save otherwise | M |
| FR-JDG-004 | Combine method per event: `average`, `rank_sum`, `trimmed_mean`. Every event shows "Method: not set" until SSG sets it, and tabulation is refused while it is not set (JR-05). `average` ships in MVP and `rank_sum` since SEMS-50 (D67). `trimmed_mean` stays R2 **Amended** (SEMS-82, D243): `trimmed_mean` is built: one highest and one lowest judge total dropped per entry, refused under 3 judges. | M (all three built) |
| FR-JDG-005 | Judge logs in with handle + PIN (FR-ACC-006) | M |
| FR-JDG-006 | Judge sees only events assigned to them and only their own scores (decision D8) | M |
| FR-JDG-007 | Entry list per round with order of performance (SSG sets the order) | M |
| FR-JDG-008 | Score entry per criterion with range validation and a running weighted total. Since SEMS-50 the round opens on a score sheet that holds every entry of the round in one table, one row per entry and one column per criterion, so a judge can score entries that perform at the same time (D67) | M |
| FR-JDG-009 | Draft scores save locally and to the server when online | M |
| FR-JDG-010 | Review screen, then **Lock and submit**. After lock the judge cannot edit | M |
| FR-JDG-011 | Unlock only by COA, with a required reason and an audit entry. SSG may request an unlock through a request record (OI-27) | M |
| FR-JDG-012 | When all assigned judges have locked a round, the system tabulates it by the event's method and places it in the COA queue. A judged event's only judged round yields its final ranking | M |
| FR-JDG-013 | Partial progress ("3 of 5 judges locked") is visible to SSG, COA and TVP. Judges never see progress of other judges. Since SEMS-50 COA also sees it per event on the consolidation board (D67) | M |
| FR-JDG-014 | Judges cannot see other judges' scores at any time (decision D8). The API must not return them to a judge token | M |
| FR-JDG-015 | Per-judge scores are visible to SSG, COA and TVP, labeled by judge handle. This follows D8 ("TVP sees all, same as SSG"). Whether COA must see the handle next to the score is OI-20. **Amended** (SEMS-81, D216): SSG sees them only once the round has an official version (FR-JDG-027) | M |
| FR-JDG-016 | COA can enter or correct a judge's scores from a paper tally if a judge cannot use the app, with reason, photo and audit entry. Amended by D183 (SEMS-77): a not-judged segment has no judges; COA enters its scores (FR-JDG-022) | M |
| FR-JDG-017 | Offline queue for judges, same rules as FR-VOL-008 | M |
| FR-JDG-018 | Tie in a judged result: show "Tied" to COA and apply the event tie policy ([scoring rules](09-scoring-rules.md)). A tie-breaking round can be added by SSG. Amended by D187 (SEMS-77): only the pageant crown gets a tiebreaker round, opened by COA (FR-VER-033); other judged events keep the tie policy (OI-281) **Amended** (SEMS-82, BUG-03): the COA review page of a judged round shows "Tied for rank N". | M |
| FR-JDG-019 | Multi-stage contests such as Hiyas with categories, weights per stage and top-N cuts. Since SEMS-71 Hiyas is a pageant with weighted segments (FR-EVT-026, FR-SCR-036); top-N cuts stay R2 ([judging rules](10-judging-rules.md)) **Amended** (SEMS-82, D245): a segment may cut to the top N; later segments score only finalists. Top-N cuts are built. | R2 (built) |
| FR-JDG-020 | Judge token expiry at event end + 6 hours | M |
| FR-JDG-021 | Judge conflict marker: a judge can be flagged as conflicted for a department so that department's entry is hidden from that judge | S |
| FR-JDG-022 | **Enter scores** (D183, D191): COA (ability `submissions.enter_segment_scores`) enters a not-judged segment's score of 0 to 100 for every candidate (0 for NO SCORE) with one tally photo. Ranks follow the scores. It is submitted as a version for normal review and audited as `segment.scores_entered_by_coa`; the same COA user may approve it. It resolves OI-257 | M |
| FR-JDG-023 | **Tiebreaker round** (D187): a round marked tiebreaker holds only the tied entries. The judge app shows, saves, locks and tabulates only those entries, with the same judges and criteria as the event. A tiebreaker round cannot be edited | M |
| FR-JDG-024 | **Score out of the weight** (D201): a judging setup may score each criterion out of its weight (off by default). Then a criterion of weight 40 takes 0 to 40, the entry total is the plain sum out of 100, and the results equal a 0 to 100 scale for proportional scores. Every weight must be a multiple of the score increment. The toggle freezes with the scale once a judge has scored and is audited with the setup | M |
| FR-JDG-025 | **Criterion maximum** (D201): the server checks each score against its criterion maximum (the weight when the setup scores out of the weight, else the scale maximum) in the judge API, the COA paper tally form and the absent judge entry, and never trusts a maximum from the client. Over it the judge API answers 422 "The highest score for Technique is 40." | M |
| FR-JDG-026 | **Score increment** (D202): the scale step is named "Score increment" with the help "0.5 allows 8.5, not 8.3.", and the setup messages say "score increment" (a weight off it is refused when the setup scores out of the weight) | M |
| FR-JDG-027 | **Judge scores slide-over** (SEMS-81, D220): judging progress in the three staff panels, the COA segment rows and the COA pageant monitor (a tab per judged segment) open one slide-over with the locked count, the entries and the criteria, a matrix of entries by judges (handle, total out of 100, place on that judge's sheet) and one tab per judge with every criterion score. A missing score shows as Missing, never zero. In the COA panel only, the handle carries the judge's full name as a tooltip. Dropped scores are not marked (OI-299). SSG opens it only once the round has an official version (D216) | M |
| FR-JDG-028 | **Score sheet** (SEMS-81, D222): "Score sheet" on a judging progress row prints a PDF on US Letter portrait for one judge (criterion scores, total, place) or all judges consolidated (each judge's total), with a signature line, the full name and the affiliation of each judge. Every print writes `report.exported`. COA prints any round, SSG only a round with an official version **Amended** (SEMS-82, D231): "All segments, one judge" prints one sheet per judge across every segment of a pageant with a final weighted line. Dropped trimmed mean scores are marked (D243). | M |

**Acceptance criteria**

```gherkin
Scenario: Judge cannot read other judges
  Given judges J01 and J02 both locked scores for Talent Show
  When J01 requests GET /api/v1/judge/rounds/{round}/my-scores with their token
  Then the response contains only J01's scores
  And no field in the response references J02

Scenario: Weights must total 100
  Given an SSG officer defines criteria weights 40, 30 and 20
  When they save
  Then the save is refused with "Weights total 90, expected 100"

Scenario: Auto-tabulation
  Given 5 assigned judges and 4 have locked
  When the fifth locks
  Then the round is tabulated by the event method
  And a queue item appears for COA with status Submitted
  And SSG, COA and TVP get a notification
```

## COA verification (FR-VER)

**Purpose:** one gate for official points.
**Actors:** COA members. Others read.

| ID | Requirement | Pri |
|---|---|---|
| FR-VER-001 | Queue of Submitted results, oldest first, with age timer and color (under 15 min green, 15 to 30 amber, over 30 red). Thresholds are settings. As built: one setting, `verification.sla_minutes` (30), amber from half of it, red at it and above, so exactly 30 minutes is red (OI-88) | M |
| FR-VER-002 | Filters: category, event, status, volunteer | M |
| FR-VER-003 | **Open** puts a result in Under Review and shows who claimed it. A claim expires after 10 minutes without action | M |
| FR-VER-004 | Detail view shows submitted data next to the score-sheet photos with zoom and rotate | M |
| FR-VER-005 | **Approve** sets the result Approved, computes release time, recalculates standings, notifies. As built (SEMS-34, D59) the approve, correct and approve, and forfeit or disqualify modals of a final ranking have a checkbox **Publish after the release delay**, ticked by default. Unticked, the result is approved without a release time: it counts in the staff standings and is never published until the tabulator uses **Publish now** | M |
| FR-VER-006 | **Reject** requires a reason of at least 10 characters. The result goes back to the volunteer | M |
| FR-VER-007 | **Correct and approve** lets COA edit ranks, scores and statuses. A required reason and a before/after diff are stored. The volunteer is notified of the change | M |
| FR-VER-008 | **Forfeit or disqualify** an entry with reason (D10) | M |
| FR-VER-009 | **Lock event** after all its results are final. Locked results need a reopen to change | M |
| FR-VER-010 | **Reopen** (COA only, justification required) creates a new revision. The previous Approved version stays official until the revision is approved ([verification and audit](11-verification-and-audit.md)) | M |
| FR-VER-011 | Every action writes an audit entry (actor, time, before, after, reason, IP, user agent) | M |
| FR-VER-012 | Optimistic concurrency. If two COA members act at once, the second sees "already handled" and the current state | M |
| FR-VER-013 | No bulk approve | M |
| FR-VER-014 | Overall standings screen for COA with official and projected views and tie flags | M |
| FR-VER-015 | SLA alert when any queue item is older than the threshold (default 30 minutes). Alert goes to COA channels | M |
| FR-VER-016 | Champion certification view: final standings, per-category tables, audit summary, sign-off record | R2 |
| FR-VER-017 | Dual sign-off setting `require_second_approver` (default off) | S |
| FR-VER-018 | COA can attach a note visible to SSG and TVP on any result. As built `AddNoteAction` stores the note as a `verification_decisions` row of type `note` with a `result.note_added` audit row, added from the COA review page, and SSG and TVP read it on their verification activity pages, built on the COA activity feed (`VerificationActivityPageBase`). **Amended** (SEMS-81, D216): the SSG activity page lists approvals, corrections, locks and approved reopens only, so SSG no longer reads notes; TVP still does | M |
| FR-VER-019 | **Final deliberation** per edition, run by `tabulator` only (ability `standings.deliberate`): Not started, In deliberation, Finalized. **Start** needs an active edition with at least one scored event, every scored event locked, and no deliberation yet. Finalized is permanent (D79) | M |
| FR-VER-020 | **Record deduction** while In deliberation: one team in one event, points in tenths greater than 0, a reason of 10 to 500 characters. The team must have a place in the official final ranking of the event, and the active deductions of a team in an event never exceed its official raw points there. **Remove deduction** is soft, needs a reason of 10 to 500 characters and only works while In deliberation. There is no edit (D80). Amended in SEMS-72 (D167, D168): COA no longer records a deduction from a form; every deduction comes from an approved SSG deduction report (FR-VER-028 to FR-VER-031), and removing a linked deduction returns its report to pending | M |
| FR-VER-021 | **Finalize deliberation** needs a note of at least 20 characters, re-checks that every scored event is locked and refuses while any team's deductions in an event exceed its official points, naming each. It recomputes the official, projected and released standings (D83, D84) | M |
| FR-VER-022 | Closing an edition, real or rehearsal, is refused while its deliberation is In deliberation. A reopen stays allowed during deliberation (D83) | M |
| FR-VER-023 | **Record addition**, `tabulator` only (ability `standings.award`), while the edition is active and its final deliberation is Not started or In deliberation: one team with an entry in a scored event of the edition, points in tenths from 1 to 100000, a trimmed title of 3 to 100 characters, an awarded day (a Manila date inside the edition, not after today), and optionally an event of the edition where the team has a place in the official final ranking, a place of 1 or more and a note of up to 500 characters. Several per team are allowed. Finalize freezes every addition (D87, D88, D91) | M |
| FR-VER-024 | **Record ranking** saves one addition per team for one title and day in one transaction. Ties are allowed. The whole ranking is refused when any row is invalid or when a team already has an active addition with the same title (trimmed, case folded) on that day, backed by a unique key in storage (D92) | M |
| FR-VER-025 | **Remove addition** is soft, needs a reason of 10 to 500 characters and works only in the same window. An unknown, foreign or already removed addition gets one answer. There is no edit: remove and record again (D93) | M |
| FR-VER-026 | **Assign award winner**, `tabulator` only (ability `standings.assign_award_winner`), only while the final deliberation is In deliberation, from the consolidation board: one open award of the edition, a team with a place in the official result of its event (only those are offered) and the winner's name of 3 to 100 characters on one line. One active winner per award. Amended by D189 (SEMS-77): one active winner per place; COA picks the place, a team holds at most one place of an award, and every team of the edition may win an award without an event. With points, it records one addition with the award's title, event and points read from storage on the Manila day of assignment held inside the edition dates (FR-SCR-023, D144). A 0-point award records the winner only. Finalize lists every award with its winner or "no winner yet" and freezes them | M |
| FR-VER-027 | **Remove award winner** needs a reason of 10 to 500 characters, only while In deliberation, and removes the linked addition in the same transaction. An unknown, foreign or already removed winner gets one answer. There is no edit: remove and assign again. The Additions page shows award-linked additions read-only with their winner | M |
| FR-VER-028 | **File deduction report**, `organizer` only (ability `standings.report_deduction`), while the edition is active and its deliberation is not finalized: a scored event of the edition (never a segment; amended by D184 (SEMS-77): a pageant segment is allowed, with the kind fixed, per judge or percent, FR-SCR-039), a team with an entry in it, an optional round of that event, points in tenths above 0, a guideline article of 1 to 100 characters on one line, a note of 20 to 1000 characters, the infraction time (not in the future) and 1 to 3 JPEG or WebP evidence photos. Filing never deducts and never changes a standing, snapshot or public payload. COA gets the `deduction.reported` notice (D167, D171, D172) **Amended** (SEMS-82, D238): a report has a direction, deduction or addition. An addition report gives fixed points to one team in one scored event or the team total, no round, category or segment. | M |
| FR-VER-029 | **Edit or withdraw a deduction report**: only the officer who filed it, only while it is Pending and the edition is open. An edit that uploads photos replaces all of them. Another officer's report, a foreign report and an unknown id get one answer (D167) **Amended** (SEMS-82, D238): the same for addition reports; the direction cannot change. | M |
| FR-VER-030 | **Approve or reject a deduction report**, `tabulator` only (ability `standings.deliberate`), while the edition is active and the deliberation is not finalized. Approving before the deliberation marks it Approved and Start deliberation records it; approving during the deliberation records the deduction at once, linked to the report, within the existing cap. Rejecting needs a reason of 10 to 500 characters that SSG sees. A second decision is refused (D168). Amended by D184 (SEMS-77): approving a segment report applies it at once, outside the deliberation (FR-VER-032) **Amended** (SEMS-82, D238): approving an addition report records an addition at once, linked to the report. An officer cannot decide their own report. | M |
| FR-VER-031 | **Return a report to pending** with a reason of 10 to 500 characters; during the deliberation it removes the linked deduction. Start deliberation returns an approved report that no longer fits the cap to pending with the reason. Finalize refuses while any report is Pending and names each (D168, D169) **Amended** (SEMS-82, D238): returning an approved addition report removes its addition. | M |
| FR-VER-032 | **Segment deduction approval** (D184, D186): a segment deduction applies when COA approves it, with no deduction row and no tie to the deliberation; returning it to pending removes its effect. After the crown is approved it is refused until COA reopens the crown; the system then rebuilds the reopened crown revision from the segment scores for COA approval | M |
| FR-VER-033 | **Crown tiebreaker** (D187): COA (ability `verification.open_tiebreaker`) opens a tiebreaker on a judged segment of a pageant (Final Q and A recommended) for one exact tie group of the open crown. Its approved result orders only the tied entries; totals and other places never move. One pending tiebreaker at a time | M |
| FR-VER-034 | **Addition report** (SEMS-82, D238): SSG files, edits or withdraws an addition report and COA approves, rejects or returns it, as for deduction reports (FR-VER-028 to FR-VER-031) | M |

**Acceptance criteria**

```gherkin
Scenario: Approve starts the release timer
  Given a Submitted result for Basketball and release delay 120 minutes
  When a COA member approves at 14:05
  Then the result is Approved at 14:05
  And release_at equals 16:05
  And official standings include the result immediately for COA, TVP, SSG
  And the public page does not show it before 16:05

Scenario: Correction keeps history
  Given a Submitted result with ranks BC 1, CEAT 2, CEAS 3
  When COA swaps CEAT and CEAS with reason "Sheet photo shows CEAS second"
  Then a new version is saved as Approved with a corrected flag
  And the original submitted version stays readable
  And the audit log holds the diff and the reason

Scenario: Non-COA cannot verify
  Given a user with role publication
  When they POST to the approve endpoint or call the Filament approve action
  Then the server returns 403 and writes a denied-access audit entry
```

## TVP panel (FR-TVP)

| ID | Requirement | Pri |
|---|---|---|
| FR-TVP-001 | Live feed of every submission and status change with badges: Submitted, Under review, Verified, Corrected after verification | M |
| FR-TVP-002 | Event result detail with a **Copy summary** button that produces caption-ready text (event, category, ranks, points if verified, status line). The content is set by FR-TVP-012 | M |
| FR-TVP-003 | A persistent banner on unverified results: "Unverified. Can change." As built the TVP result feed (`ResultFeedResource`) shows the text in a per-row "Note" column instead of a banner. Whether that satisfies the requirement is OI-118 **Amended** (SEMS-82, D256): the feed always shows the callout "Unverified. Can change." while it lists an unapproved version. OI-118 closed. | M |
| FR-TVP-004 | Filters by category, day and status | M |
| FR-TVP-005 | Read-only. No write endpoint is reachable from the TVP role except its own notification preferences and the posted marker. **Amended** (SEMS-81, D227): TVP is read-only for results, events and standings. It also writes its own publication staff, round coverage and editorial status (FR-TVP-013 to FR-TVP-015). Nothing it writes touches a result or its release | M |
| FR-TVP-006 | Overall projected standings view with a label that it includes unverified results | M |
| FR-TVP-007 | Posted marker: TVP flags an event "posted" with time and link. Visible to SSG and COA. **Replaced** (SEMS-81, D226): the editorial status of a round (FR-TVP-015) is the posted marker. It is set per round, not per event. Only publication sees it; admin may read it by policy but has no screen for it, and SSG and COA do not see it | S |
| FR-TVP-008 | Data export for pubmats (JSON) **Amended** (SEMS-82, D253): built as JSON on every report export, the same rows plus `state`. | S (built) |
| FR-TVP-009 | **Copy for posting** (SEMS-73, D176): the Day points page gives a read-only text built on the server, "<edition>: <day label> points", the status line, then one line per team ("1. CEAT Orange Foxes: +18.0 today, 18.0 total"), with a "Copy text" button | M |
| FR-TVP-010 | **Today's points** dashboard widget (SEMS-73, D176) in the organizer, tabulator and publication panels: one reading row per team with the day points and the running total, the day label and status line as the description, a link to the Day points page, polled every 30 s | S |
| FR-TVP-011 | **Match scores** (SEMS-78, D197): the result feed shows the match score line with each period under a match result. Scores never reach the public page, snapshot, schedule, bracket or Telegram board. **Amended** (SEMS-81, D219): the staff Telegram alerts for submitted, approved and corrected results carry the scores and periods | M |
| FR-TVP-012 | **Copy summary content** (SEMS-81, D218): the summary gives the headline, then for a match the matchup with scores ("BC (84) vs. CEAT (72)"), "Winner: BC" (or "Draw" for a draw) and every period with overtime ("Q1 20-18, ..., OT"), for a ranked round the places (Champion and Nth Runner Up for the final ranking, ordinals otherwise), then "Venue: X" and the status line. It names no volunteer or judge. The Copy summary column shows on phones too. Worked example EX-N in [09-scoring-rules.md](09-scoring-rules.md) | M |
| FR-TVP-013 | **Publication staff** (SEMS-81, D224): TVP keeps a list of its own writers and photojournalists per edition. A name has 2 to 80 characters and is unique per edition and role. A staff member is deactivated, never deleted. No contact handle is kept. Admin sees the list read only | M |
| FR-TVP-014 | **Round coverage** (SEMS-81, D225): TVP assigns active staff of the current edition to a round on the Coverage page. A pageant segment is covered through its rounds. A staff member is assigned to a round once. Bulk assign puts the same staff on many rounds. Unassign works on one row. A round or staff member of another edition is refused | M |
| FR-TVP-015 | **Editorial status** (SEMS-81, D226): each round has a status of Pending, Pubmat created or Posted, with an optional https post link. The status moves both ways. Every change writes an `editorial_status.changed` audit row. It never changes or depends on the result release | M |
| FR-TVP-016 | **Needs coverage** dashboard widget (SEMS-81, D228): today's rounds of the current edition that have no writer or no photojournalist, with the start time and what is missing, linking to the Coverage page. Up to 10 rows | M |
| FR-TVP-017 | **Ready for a pubmat** dashboard widget (SEMS-81, D228): rounds whose newest result is approved or locked and whose editorial status is still Pending, newest approval first, up to 10 rows. Clicking a row copies the result summary (FR-TVP-012) | M |

## Public ranking page (FR-PUB)

| ID | Requirement | Pri |
|---|---|---|
| FR-PUB-001 | Shows overall standings per department: rank, points, gold, silver, bronze counts, events counted | M |
| FR-PUB-002 | Shows only results Approved and past `release_at`. Enforced when the snapshot is built, not in the browser. A result approved without publication has no `release_at` and is never shown until the tabulator publishes it (D59) | M |
| FR-PUB-003 | Shows "Last updated" in Asia/Manila time | M |
| FR-PUB-004 | Shows a list of recently released final rankings (event, ranks, release time). Round results are not shown (D28) | M |
| FR-PUB-005 | A corrected result shows a "Corrected" tag and time | M |
| FR-PUB-006 | Polls a small snapshot every 30 seconds with ETag. Pauses when the tab is hidden | M |
| FR-PUB-007 | Release delay is a setting (default 120 minutes) with per-event override (D7) | M |
| FR-PUB-008 | Per-category standings. **As built** (SEMS-80, D212): when the organizer shows the category filter, the released snapshot carries `categories[]` and viewers pick a category above the standings (FR-PUB-026) **Superseded** (SEMS-82, D233): the public page shows the general view only; per-category standings stay on the staff pages (FR-PUB-028). | Removed |
| FR-PUB-009 | Ties shown as ties with the tie-break explanation | M |
| FR-PUB-010 | Dark mode, WCAG 2.2 AA, readable white and yellow team colors ([UX and UI](16-ux-and-ui.md)) | M |
| FR-PUB-011 | Share card meta tags (title, description, image) so links preview well in chat apps | M |
| FR-PUB-012 | No login, no personal data, no judge identities, no volunteer names | M |
| FR-PUB-013 | Works if PHP or the database is down: nginx serves the cached page shell and the last good snapshot (D27) | M |
| FR-PUB-014 | A saved change to a department's code, name, team name or colours, or to a category name, republishes the public snapshot at once with the identity refreshed and every released number unchanged (D52) | M |
| FR-PUB-015 | A read-only public schedule page at `/schedule` (D64). It lists each session with date, start time, duration, event, category, venue and the teams entered in the event (since SEMS-59 the teams that play the session when it lists them, a two-team session shown as a matchup with both logos, D116), grouped by day, with team and category filters in the browser. Only allow-listed fields are sent: no `participant_names`, staff, judge or volunteer names, user ids, result states or change actors (PUB-09). It shows the active real edition, else the newest closed real edition with a Final tag, never a rehearsal edition. Empty states: no real edition yet, an edition with no sessions, and a filter with no match. A rescheduled session shows a Rescheduled tag with the time of its latest change | M |
| FR-PUB-016 | The organizer can hide the public standings of the public edition behind a curtain, in Curtain mode (headline and message, no lane, rank or point) or Anonymous mode (ranks and points with mystery bibs, no team identity), with an optional reveal time. The team lanes, race chart and tie notes hide in both modes, the recent results stay. Every surface (`/`, TV mode, `/board/standings.json`, `/api/v1/public/standings`) carries the same masked document, and releases keep running behind it (D101, D104, D106, D141, PUB-10) | M |
| FR-PUB-017 | The organizer reveals the standings with Reveal now after a confirmation, or the release run reveals them once the reveal time has passed. The page shows the full current standings within the documented lag and never reveals by itself. Every hide, edit, reveal and refusal is audited (D102, D103, D141) | M |
| FR-PUB-018 | TV mode is an automatic full-screen slideshow: Standings, Latest results, the SEMS introduction, the official partnership of JPG, SSG, COA and TVP, Made by JPG, then the organizer's image slides, each for its own duration, looping with a crossfade (D126, D127, D131) | M |
| FR-PUB-019 | The organizer creates, edits, reorders, turns on and off and deletes image slides (advertisements, sponsor graphics, full-page artwork) in the Organizer panel, and gives any slide a duration of 5 to 120 seconds. Built-in slides cannot be deleted or edited in content, and Standings cannot be turned off. Every change writes one audit row (D127) | M |
| FR-PUB-020 | A slide image is a real PNG, JPEG or WebP of at most 1.5 MB and 25 megapixels with alt text, re-encoded and stored under a random name on the private disk; at most 10 uploads a minute per organizer and 30 organizer slides (D128) | M |
| FR-PUB-021 | The TV slideshow never interrupts a slide for a data refresh, skips a slide without data, always keeps Standings, and can be paused, stepped, put in full screen and left by pointer and keyboard; it pauses while a control has focus or the tab is hidden (D131) | M |
| FR-PUB-022 | **Awardees** (SEMS-69, D145): once the final deliberation is finalized, the next published snapshot carries `awards` (award, event, team code, winner name, points, day), shown as an Awards group in the latest results and on the TV Latest results slide. Points show only above 0. The curtain hides every awardee, the anonymous mode hides the team. A document without awardees has no `awards` key | S |
| FR-PUB-023 | **End-of-day curtain** (SEMS-73, D177, D178): the organizer schedules a daily hide of the public standings, after the last scored event of the day is final and optionally at a set Manila time, with the curtain mode, headline, message and follow link. The release run hides once per Manila day as the system actor, never over a curtain already up and never again after the organizer reveals that day. Off by default. Reveal stays by hand or at a reveal time | M |
| FR-PUB-024 | **Follow link** (SEMS-73, D179): a curtain may link to the official results on The Voice Publication. Only `https` links on `facebook.com`, `www.facebook.com` or `fb.me`, at most 255 characters, validated on save and on the page, opened in a new tab with `rel="noopener noreferrer"` | S |
| FR-PUB-025 | The curtain drops in once when it first appears, only when the viewer allows motion (SEMS-73, D180) | S |
| FR-PUB-026 | **Category filter** (SEMS-80, D212): the organizer shows or hides a category filter on the public page, off by default, from the Public standings page. A change is audited with the value before and after and republishes the last released snapshot with no number changed. While it is on, the snapshot carries `categories[]` (every category with a counted released event, in sort order: name, colour, and per team code, points, rank and tied); the curtain hides it. Viewers choose "All categories" or one category; the choice is kept in `?category=`, an unknown value shows all, the race chart hides in a category view and TV mode ignores the filter **Removed** (SEMS-82, D233, DEC-04): the setting, action and public filter are deleted. | Removed |
| FR-PUB-027 | **Coming up slide** (SEMS-80, D214): a built-in TV slide, on by default and able to be turned off, 15 seconds, lists the next 6 public schedule sessions that have not ended (event, label, venue, Manila start time, "Under way" and "Closed to the public" tags), or "Nothing else is scheduled today." The sessions load with the slide list, every 5 minutes and when the tab is shown again; an ended session drops out at the next showing and a failed load keeps the last list | S |
| FR-PUB-028 | **Staff category filter** (SEMS-80, D213): the Organizer, Tabulator and Publication standings pages rank by one category from a select kept in the URL and checked against the counted categories of the edition | S |

## JPG technical admin panel (FR-JPG)

| ID | Requirement | Pri |
|---|---|---|
| FR-JPG-001 | Manage staff users and roles | M |
| FR-JPG-002 | Reset volunteer passwords and judge PINs. A reset PIN or password opens the credential modal for 30 minutes (D166) **Amended** (SEMS-82, D258): the admin panel has a Volunteer passwords page with the reset. | M |
| FR-JPG-003 | Health cards: queue depth, failed jobs, last release run time, release lag, Reverb connections, last backup time, disk free, PHP and app versions | M |
| FR-JPG-004 | Failed jobs list with retry | M |
| FR-JPG-005 | Read-only log viewer with level filter | R2 |
| FR-JPG-006 | Feature flags: notification channels on or off, rehearsal mode visibility, maintenance banner **Amended** (SEMS-82, D252): while `flags.maintenance_banner` is on, `maintenance.banner_text` shows on every panel, both PWAs and the public pages. | M |
| FR-JPG-007 | System settings editor for values not owned by SSG (timeouts, thresholds) | M |
| FR-JPG-008 | Only a `super_admin` can impersonate ("View as"), and only an active `admin`, `organizer`, `tabulator` or `publication` account. Never another `super_admin`, the own account, a `volunteer` or a judge. Inactive, removed and must-change-password accounts are refused, and a refused row shows its reason. Start is checked by the `accounts.impersonate` ability and the policy, refused with 403 and `auth.denied`, and limited to 10 starts a minute per super admin. Every action runs as the target with the target's rights only, and every audit row stores the real impersonator (FR-ACC-014). Reason: the owner must see each panel exactly as its users do, to support them during the intramurals (D108, D109; reverses the earlier No impersonation) | M |
| FR-JPG-009 | Database and storage backup status, and a manual backup trigger | M |
| FR-JPG-010 | Pulse dashboard embedded or linked for performance and Reverb metrics | R2 |
| FR-JPG-011 | **Help desk** (SEMS-82, D242): staff in the Organizer, Tabulator and Publication panels open a ticket (subject, message) and see their own; admin lists, replies and closes. Each step is audited and notified | M |

## Notifications (FR-NTF)

Detail in [notifications](13-notifications.md).

| ID | Requirement | Pri |
|---|---|---|
| FR-NTF-001 | Events: result submitted, result under review, result rejected, result approved, result corrected, forfeit reported, judge locked, judge unlocked, round tabulated, public release done, schedule changed, SLA breach. **Amended** (SEMS-81, D217): SSG gets only approved, corrected and locked results and the judging alerts, never a result that is not yet approved | M |
| FR-NTF-002 | Routing per role ([notifications](13-notifications.md)) | M |
| FR-NTF-003 | In-app realtime through Reverb and Filament notifications in all four panels | M |
| FR-NTF-004 | Web push to PWAs, COA and TVP **Amended** (SEMS-82, D247): built for volunteers through `minishlink/web-push` and VAPID keys; COA and TVP get Reverb and email instead (D246). | R2 (volunteers built) |
| FR-NTF-005 | Telegram bot posting into a group chat. Built in SEMS-60 as staff alerts to one group per staff role, set by an admin in System settings, and a bot with read-only commands (standings, medals, results, schedule, and pending work in the tabulator and organizer groups) (D117, D118). Off until the flag is on and a chat id is set. **Amended** (SEMS-81, D217, D219): `/pending` answers only in the tabulator group; every alert starts with `<b>[STATUS]</b>`, and submitted, approved and corrected result alerts carry the matchup, scores, winner and periods or the places | R2, built |
| FR-NTF-006 | Messenger group posting | S (likely blocked, [notifications](13-notifications.md)) |
| FR-NTF-007 | Email **Amended** (SEMS-82, D246): built for staff as the fallback after Reverb; skipped with the `log` or `array` mailer or no address. | S (built) |
| FR-NTF-008 | Per-user channel preferences, with COA SLA alerts not mutable | R2 |
| FR-NTF-009 | Delivery log with channel, status, attempts and error | M |
| FR-NTF-010 | Fallback order when a channel fails ([notifications](13-notifications.md)) **Amended** (SEMS-82, D246): database row always; staff Reverb then email; volunteers Reverb and web push together, app polling last; judges Reverb. Telegram stays separate (D117). | M |
| FR-NTF-011 | Notification storms are collapsed: more than 5 events in 30 seconds to one channel become a digest line | R2 |
| FR-NTF-012 | Rehearsal editions never post to real external groups | M |
| FR-NTF-013 | **Assignment notice** (SEMS-82, D248): when COA assigns a volunteer to rounds or removes them, one notice per save lists the rounds | M |

## Reports and exports (FR-RPT)

| ID | Requirement | Pri |
|---|---|---|
| FR-RPT-001 | Official results PDF: standings, per-event results with verification stamps. Built in SEMS-53: the standings, consolidation board and result sheet export as PDF with the official header and the projected or rehearsal band (D69, D71) | R2, built |
| FR-RPT-002 | Standings Excel workbook. Built in SEMS-53 as an XLSX of the standings view on screen, typed numbers and a frozen header (D69) | R2, built |
| FR-RPT-003 | Per-event result sheet PDF. Built in SEMS-53 from the tabulator review page and the organizer result monitor, with the ranking and the verification stamps (D70). Since SEMS-81 the organizer monitor holds official versions only (D216) **Amended** (SEMS-82, D254): also printed from each row of the COA consolidation board. | R2, built |
| FR-RPT-004 | Audit log export (CSV). Built in SEMS-53 for `tabulator` only, CSV, XLSX or PDF, for a date range of at most 31 days in the current edition (D72) | R2, built |
| FR-RPT-005 | Champion certification page (FR-VER-016) | R2 |
| FR-RPT-006 | Backup copy of all score-sheet photos as a zip per day | R2 |
| FR-RPT-007 | **Day points report** (SEMS-73, D174 to D176): per Manila event day, every team of the official snapshot with day points, running total, rank by running total, change in rank against the previous day and projected day points, labelled. The day is the day of each event's last scheduled round or session end; additions count on their awarded day. A status says Final (with "Final as of"), Provisional (with the open events) or No scored events. Percentage editions show no day points | M |
| FR-RPT-008 | Day points export (SEMS-73): CSV, XLSX and PDF of the Day points table for organizer, tabulator and publication (`reports.export.day-points`), with the day as a filter and the status line as a note, audited `report.exported` | M |
| FR-RPT-009 | **Compare days** (SEMS-82, D255): the Day points pages compare two days: points per day, difference and ranks side by side | M |

## Settings, rehearsal and misc (FR-SET)

| ID | Requirement | Pri |
|---|---|---|
| FR-SET-001 | Edition name and dates editable by SSG (D17) | M |
| FR-SET-002 | Release delay default (120) and per-event override | M |
| FR-SET-003 | Tie-break rule list editor with drag ordering | M |
| FR-SET-004 | Rehearsal edition: a copy of events and entries with fake accounts. Results never reach the public page and never post to real groups **Amended** (SEMS-82, D249): built. Copy of the real edition (no results), fake volunteer accounts with credentials shown once, new judge PINs. | M |
| FR-SET-005 | `sems:rehearsal:reset` command wipes rehearsal results and restarts the scenario | M |
| FR-SET-006 | Time zone Asia/Manila. Storage in UTC | M |
| FR-SET-007 | Privacy notice text editable by SSG and shown on volunteer and judge first login | M |
| FR-SET-008 | Seed data: departments, categories, venues, sample events from the reference schedules ([29-reference-data.md](29-reference-data.md)) **Amended** (SEMS-82, D250): `ReferenceEventsSeeder` adds the reference events to an empty active edition in every environment. | M |
| FR-SET-009 | English UI. Filipino labels are not planned (OI-22) | M |
| FR-SET-010 | SSG page "Overall scoring" sets the method of the current edition (FR-SET-001) and, for `percentage`, one weight per category: 0.01 to 100.00, two decimals at most, total exactly 100.00, every category with a scored event weighted. Saving recomputes the official and projected standings. The method and weights lock at the first approved final ranking of the edition (403), and nothing unlocks them (OI-100). Only `ssg_officer` saves. The tie-break editor (FR-SET-003) has no such lock (OI-102) | M |
| FR-SET-011 | **Documents** (SEMS-82, D241): organizer guideline PDFs show in all staff panels; admin manual PDFs show in one panel. PDF only, 20 MB at most, private, served after a policy check, audited | M |

**Acceptance criteria**

```gherkin
Scenario: Category weights must total 100
  Given the current edition uses the percentage method
  And an SSG officer enters weights Sports 40, Academic 30 and Socio-Cultural 20
  When they save
  Then the save is refused with "Category weights total 90.00 percent. They must total exactly 100.00."
  And the method, the weights and the standings are unchanged

Scenario: Overall scoring locks after an approved result
  Given an event of the current edition has an approved final ranking
  When an SSG officer changes the method or a category weight
  Then the save is refused with 403 and the reason that a result of this edition is approved
  And an auth.denied audit entry records the attempt
```

## Audit (FR-AUD)

| ID | Requirement | Pri |
|---|---|---|
| FR-AUD-001 | Append-only audit table. Application code has no update or delete path. The database user for the app has no UPDATE or DELETE grant on it where hosting allows **Amended** (SEMS-82, D251): database triggers refuse UPDATE and DELETE on `audit_log`; the runbook revokes both grants. | M |
| FR-AUD-002 | Fields: id, edition, actor type and id, action, subject type and id, before, after, reason, ip, user agent, occurred at | M |
| FR-AUD-003 | Hash chain: each row stores a hash of its content plus the previous row's hash. A nightly check command verifies the chain | S |
| FR-AUD-004 | Filterable audit viewer for COA, JPG and SSG (scoped), export for COA. The export is built in SEMS-53 (FR-RPT-004). **Amended** (SEMS-80, D210): SSG reads the current edition rows of the edition records and the shared directory and slide rows, read only, with no request data, edition filter or export **Amended** (SEMS-82, D240): each panel lists rows by the actor role: Organizer organizer rows, Tabulator tabulator, volunteer and judge rows, admin every row; system rows only in admin. | M for viewer, R2 for export (built) |
| FR-AUD-005 | Audit entries are written inside the same transaction as the change they describe | M |
