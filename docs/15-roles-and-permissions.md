# 15 Roles, permissions and access matrix

| Field | Value |
|---|---|
| Topic | Who may do what, and how that is enforced on the server |
| Answers | Which role can reach which panel or token surface. Which role may act on which resource. How a forged request is stopped. How the matrix is tested |
| Owns IDs | Rules `ACL-01` to `ACL-12` |
| Decisions | D1, D6, D8, D22, D34, D51, D55, D57, D58, D63, D79, D87, D108 to D113, D117, D118, D152, D154, D155, D183, D187, D191, D192, D194 to D198, D204, D208, D216, D217, D220, D222, D224 to D228, ADR-09, ADR-10 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [11-verification-and-audit.md](11-verification-and-audit.md), [17-security.md](17-security.md), [08-api.md](08-api.md), [20-testing.md](20-testing.md) |
| Status | Updated 2026-12-05 in SEMS-82: abilities `documents.*`, `helpdesk.*`, `notifications.push.*`, the audit rows by actor role (six matrix rows), the JPG volunteer password reset, and the public category filter removed (D233, D240 to D242, D247, D258). Updated 2026-12-04 in SEMS-81 with two new abilities, `publication.staff.manage` and `publication.coverage.manage`: publication writes its staff, round coverage and editorial status, admin reads the staff list, SSG and COA see nothing (D224 to D228). Also in SEMS-81: SSG reads approved and locked results only on every screen, gets judge scores and the score sheet only for a round with an official version, and loses Telegram `/pending` (D216, D217, D220, D222). SEMS-80 (2026-12-03): SSG reads a scoped audit log (D210, closes OI-63) and saves the public category filter (D212). Checked against the policies 2026-11-02 (SEMS-18 added the overall scoring row), and on 2026-11-09 for the SEMS-33 role names, the `super_admin` role and branding (D55, D57, D58), and on 2026-11-12 for volunteers under the tabulator (D63) and the public schedule (SEMS-45, D64), and on 2026-11-15 for the final deliberation (SEMS-51, D79), and on 2026-11-18 for COA additions (SEMS-52, D87), and updated 2026-11-22 in SEMS-57 for the super admin View as and the wrong-panel page (D108 to D113), and on 2026-11-25 in SEMS-60 for the Telegram groups and `/pending` (D117, D118), and on 2026-11-28 in SEMS-67 for assignment per round (D134), with no new ability, and on 2026-11-30 in SEMS-70 for brackets and the Rounds tab (D154, D155), with no new ability. Updated 2026-12-01 in SEMS-73 for the Day points page and export and the system actor on the scheduled hide (D176, D178). Updated 2026-12-02 in SEMS-77 for three tabulator abilities: `submissions.enter_segment_scores`, `scoring.add_tiebreaker_round` and `verification.open_tiebreaker` (D183, D187, D191). Cells say where a right is policy only or not built. Updated 2026-12-03 in SEMS-78 for one tabulator ability, `scoring.settle_league_tie`, and who reads match and period scores (D194, D197). Updated 2026-12-03 in SEMS-79 with no new ability: SSG files category total reports and COA reviews them with the same abilities as event reports, and COA records additions for every team with `standings.award` (D204, D208). History in [30-change-log.md](30-change-log.md) sections L, N, R, W, AM, AP, AS, AU, AV and AX |

## Roles (D22, D55, D57)

The role values are generic since SEMS-33 (D55). The NDDU deployment labels them through the branding role labels (D58): the admins are JPG, the organizers SSG officers, the tabulators COA members and the publication staff TVP staff. The values before SEMS-33 are in the last column; old audit rows keep them and `Role::fromStored` maps them.

| Role | Label in code | Surface | Authentication | Before SEMS-33 |
|---|---|---|---|---|
| `super_admin` | Super administrator | Admin panel | Session, `web` guard | none (new, D57) |
| `admin` | Administrator | Admin panel | Session, `web` guard | `jpg_admin` |
| `organizer` | Organizer | Organizer panel | Session, `web` guard | `ssg_officer` |
| `tabulator` | Tabulator | Tabulator panel | Session, `web` guard | `coa_member` |
| `publication` | Publication staff | Publication panel | Session, `web` guard | `tvp_staff` |
| `volunteer` | Volunteer | Volunteer PWA | Sanctum token, ability `volunteer` | `volunteer` |
| Judge (a record, not a role) | n/a | Judge PWA | Handle plus PIN, token ability `judge:event:{id}` | n/a |
| Public (no role) | n/a | Public page | None | n/a |

A user has exactly one role. Role values are the `Role` enum. Staff and volunteer accounts live in `users`. Judges live in `judges` and never in `users`. How the role is stored (a `users.role` column or a permission package) is OI-56, and the default is the column.

A `super_admin` has every right of an `admin`: `ActorData::hasRole` answers yes for `super_admin` whenever `admin` is asked, and `Role::panelId()` sends both to the admin panel. On top of that only a `super_admin` edits branding (D58) and manages `super_admin` accounts (D57, [Super admin rules](#super-admin-rules)).

Panel access by role. `canAccessPanel(Panel $panel)` compares `Role::panelId()` with `$panel->getId()`. Panel paths are `/admin`, `/organizer`, `/tabulator` and `/publication`; the old paths `/jpg`, `/ssg`, `/coa` and `/tvp` have no redirect (D55).

| Role | `admin` | `organizer` | `tabulator` | `publication` |
|---|---|---|---|---|
| `super_admin` | yes | no | no | no |
| `admin` | yes | no | no | no |
| `organizer` | no | yes | no | no |
| `tabulator` | no | no | yes | no |
| `publication` | no | no | no | yes |
| `volunteer` | no | no | no | no |

A signed-in user who opens a panel their role cannot enter gets a 403 wrong-panel page that names the panel and their own role and links to their own panel, and never shows data of the refused panel. An inactive account or a volunteer with a web session is signed out at once. A guest still gets that panel's login, and JSON and Livewire requests keep a plain 403 (D113).

Whether an `admin` should also enter the other panels read-only is not stated in the PRD. The default is no, and the admins get support and read screens inside the admin panel (OI-60).

### Super admin rules

| Rule | As built |
|---|---|
| Who grants, changes or removes `super_admin` | Only a `super_admin` or the system actor (`UserPolicy::grantSuperAdmin`) |
| Who manages a `super_admin` account (edit, deactivate, reactivate, reset password) | Only a `super_admin` (`UserPolicy::manages`). An `admin` manages the other staff accounts, and an `admin` or `tabulator` the volunteer accounts (D63) |
| The last active `super_admin` | `SuperAdminGuard` refuses to deactivate or demote it, with 403 and an `auth.denied` audit row |
| Branding | Only a `super_admin` views or saves the branding setting groups (`SettingGroup::editors`), on `/admin/branding`. A denied open of the page is audited |
| View as (impersonate, D108 to D111) | Only a `super_admin` (`UserPolicy::impersonate`, ability `accounts.impersonate`), from the "View as" row action on Staff users. Targets: active `admin`, `organizer`, `tabulator` and `publication` accounts. Never another `super_admin`, the own account, a `volunteer`, a judge, or an inactive, removed or must-change-password account, and never from inside an impersonated session. Every action runs with the target's rights only, and every audit row stores the real impersonator in `audit_log.impersonator_id` |
| First account | `LocalAccountsSeeder` creates one locally from `SEMS_SUPERADMIN_PASSWORD` ([23-runbook.md](23-runbook.md)). As built `sems:staff:create` also accepts `super_admin`, because it checks `Role::isStaff()` and runs as the system actor, though its help and error text name only the four other staff roles |

## Resolved contradictions

| Item | Source A | Source B | Resolution used in these docs |
|---|---|---|---|
| Who sees overall standings with unverified totals | Information file: "only COA and TVP can see" | Interview answer: "TVP can see all unverified and verified scores, same as SSG" | JPG, SSG, COA and TVP see the projected view, labelled. Volunteers, judges and the public do not. **ASSUMED, confirm as OI-16**. As built the policy admits all four, and only the COA, SSG and TVP panels have a standings page, so JPG reads the public page. Since SEMS-81 SSG reads the official view only (D216), so JPG, COA and TVP see the projected view |
| Who can verify | Information file: COA verifies | Interview: COA is the only verifier | COA only. Enforced server-side (below) |
| Panel count | Information file guessed 4 | Interview confirmed 4 Filament panels, 2 PWAs and 1 public page | D1 |
| Two-factor roles | PRD draft FR-ACC-011: JPG, SSG, COA (R2). PRD draft OI-41 default: COA and JPG. PRD draft STRIDE row: "optional" | | `admin`, `organizer`, `tabulator`, R2 (D34). `publication` is read-only and excluded |

## Matrix by resource and action

Legend: C create, R read, U update, D delete (soft), X execute a named action, `-` none. "own" means only records assigned to or created by the actor.

| Resource and action | Admin | Organizer | Tabulator | Publication | Volunteer | Judge | Public |
|---|---|---|---|---|---|---|---|
| Staff users (CRUD) | CRUD (a `super_admin` account only by a `super_admin`) | - | - | - | - | - | - |
| Grant, change or remove `super_admin` (D57) | `super_admin` only | - | - | - | - | - | - |
| View as another staff account (`accounts.impersonate`, D108) | `super_admin` only | - | - | - | - | - | - |
| Branding: names, labels, logos, accents (D58) | `super_admin` only (Branding page) | - | - | - | - | - | R (names, labels and logos through `GET /api/v1/branding` and `/branding/{file}`) |
| Volunteer accounts (D63) | CRUD (policy only, no admin screen, OI-60) | - (names only, on the result monitor) | CRUD (no delete: deactivate and reactivate) | - | own R | - | - |
| Judge records | R | CRUD | R | - | - | own R | - |
| Judge PIN (generate, reset) | X | X | - | - | - | - | - |
| Judge PIN (view) | R (credential modal, 30 minutes, any issued credential, D166) | R (own issue, 30 minutes) | - | - | - | - | - |
| Password (view after issue) | R (credential modal, 30 minutes, any issued credential except a super admin's, never while impersonating, D166) | - | R (own issue of a volunteer password, 30 minutes) | - | - | - | - |
| Pageant segments and weights (D158) | - | CRUD (locks after the first approved segment result) | R | R | - | - | - |
| Copy judges to segments (D162) | - | X | - | - | - | - | - |
| Copy volunteers to segments (D162) | - | - | X | - | - | - | - |
| Pageant monitor (live, D164) | - | - | R | - | - | - | - |
| Enter a not-judged segment's scores with the tally photo (`submissions.enter_segment_scores`, D183) | - | - | X (the Enter scores row action on the Segments table) | - | - | - | - |
| Add a crown tiebreaker round (`scoring.add_tiebreaker_round`, D187) | - | - | X (through Open tiebreaker only) | - | - | - | - |
| Open a crown tiebreaker (`verification.open_tiebreaker`, D187) | - | - | X (the Open tiebreaker action on the pageant monitor) | - | - | - | - |
| Edition and settings | CRU (admin has the edition switcher and the system settings, no edition screen, OI-60) | CRU | R | R | - | - | active name only |
| Release delay setting | U | U | R | R | - | - | - |
| Tie-break rule list | R | U (the list is edited in place, create and delete are refused) | R | R | - | - | - |
| Overall scoring method and category weights (D51) | R (policy only, the page is in the organizer panel) | U (`editions.overall_scoring.manage`, locked after the first approved final ranking) | R (policy only) | R (policy only) | - | - | the method and overall score only, in released standings |
| Teams, categories, venues | CRUD | CRUD | R | R | R | R | R (teams only) |
| Events, sessions, entries, rounds | CRU (support, audited) | CRUD (the points table and scoring format lock once a result is Approved, FR-EVT-019) | R | R | own R | own R | R (the schedule page, allow-listed fields only: PUB-09, FR-PUB-015) |
| Brackets: build, rebuild, remove, swap opening teams, edit a match, preview and what if (D154, D155) | X by policy only (`scoring.manage_rounds`; the page is in the Organizer panel, which admin cannot open) | X (`scoring.manage_rounds`, the Bracket page and the Rounds tab of the event View page) | R (the Bracket page and the read-only Rounds tab, "Review result" from a match card) | R (the Bracket page and the read-only Rounds tab) | - | - | - (OI-230) |
| Settle a league tie that blocks the final of a round robin and final (`scoring.settle_league_tie`, D194) | - | - | X (the Settle league tie action on the Bracket page) | - | - | - | - |
| Event match settings: Grand Final Reset, periods, one place per college (D192, D195, D198) | - | U (the event form, until the event has results or, for the college rule, until approval) | R (the event page) | R (the event page) | own R (the period settings of an assigned event) | - | - |
| Match and period scores (D197) | - | R (the event page settings and the result screens) | R (the review page "Match score" line and each entry's periods, the result sheet export) | R (the result feed score line) | own R (form, review and history) | - | - (never on the public page, snapshot, schedule, bracket or Telegram board) |
| Points tables | R | CRU (until Approved) | R | R | own R | - | - |
| Volunteer assignments (D63), per round or whole event (D134) | R (policy only) | R (policy only, no screen) | CRUD (the Volunteers tab of the event page), R (the Assigned rounds list on the volunteer View page) | R (policy only) | own R | - | - |
| Judging setup, criteria | R | CRUD (until a round is locked) | R | R | - | own R | - |
| Result draft or version, round or final (create, edit) | - | - | correct only | - | C, U own assigned, for the exact scope: a round assignment covers that round, a whole-event assignment the final ranking (D134) (inside edit window, edit creates a new version). Since SEMS-70 the final ranking of a generated event is built by the system and a typed one is refused (D152) | - | - |
| Result versions (read) | R | R (Approved and Locked only: the result monitor, the round view, segment results and COA activity, D216) | R | R | own R | - | - |
| Verify actions: approve, reject, correct, lock, reopen | - | - | X | - | - | - | - |
| Photo waiver (approve without photos) | - | - | X | - | - | - | - |
| Forfeit report | - | X (report, not built: only volunteers can report, OI-82) | X (official) | - | X (report) | - | - |
| Judge scores | R | R (the judge scores slide-over, only once the round has an official version, D216, D220) | R (the slide-over from judging progress, the segment rows and the pageant monitor, with the full name as a tooltip on the handle), plus U via FR-JDG-016 | R (D8, the slide-over from judging progress) | - | own CRU until lock | - |
| Judge unlock | - | request | X | - | - | - | - |
| Final deliberation: start, record and remove deductions, finalize (D79) | - | - | X (`standings.deliberate`), R (deductions and reasons on the dashboard widget and the consolidation board) | - | - | - | - (adjusted totals only, after Finalize, in released standings, D85) |
| Deduction reports: file, edit and withdraw own pending reports, on one event or since SEMS-79 one category total (D167, D204) | R (ability only, no panel screen, OI-265) | CRU own pending (`standings.report_deduction`, the Deduction reports resource) | R | - | - | - | - |
| Deduction reports: approve, reject, return to pending (D168) | - | R (outcome, reviewer and reason) | X (`standings.deliberate`, the Deduction reports resource) | - | - | - | - |
| Evidence photos (`staff.evidence-photos.show`, D171) | R | R (a result photo of an official version only, D216) | R | - | - | - | - |
| Additions: record, record a daily ranking (since SEMS-79 for every team, place optional, D208), remove (D87) | - | - | X (`standings.award`), R (the Additions page, the board Additions row, the standings Additions column) | - | - | - | - (totals only, in released standings, D89) |
| Awards: create, edit, archive, delete (D142) | - (no access to the Organizer panel) | CRUD (`standings.manage_awards`, the Awards resource) | - | - | - | - | - |
| Award winners: assign, remove, in the final deliberation (D144) | - | - | X (`standings.assign_award_winner`), R (the Award winners list on the board and in the Finalize modal) | - | - | - | R (award, event, team and winner name after Finalize, D145) |
| Standings curtain: hide, edit, reveal the public standings (D101, D141) | R (the release status line, D107) | X (`publicranking.curtain`, `publicranking.reveal`), R (the Public standings page). Since SEMS-73 the system actor also holds `publicranking.curtain` for the scheduled hide only (D178) | - | R (the release status line, D107) | - | - | - (sees the curtain or the anonymous lanes) |
| TV slideshow slides: create, edit, reorder, turn on or off, delete (D126) | - (no access to the Organizer panel) | CRUD (`publicranking.manage_slides`, built-in slides: duration and on or off only) | - | - | - | - | R (the active slides in TV mode) |
| Curtain schedule: save the end-of-day hide (D177) | - | U (`publicranking.curtain`, Schedule the curtain on the Public standings page; the system actor is refused) | - | - | - | - | - |
| Public category filter: show or hide (D212, **removed in SEMS-82, D233**) | - | U (`publicranking.curtain`, the Public standings page; the system actor is refused, the setting group `public_standings` is edited by the organizer only) | - | - | - | - | R (the filter, released data only) |
| Documents: read and open (`documents.view`, `staff.documents.show`, SEMS-82 D241) | R (all) | R (guidelines, own panel manuals) | R (guidelines, own panel manuals) | R (guidelines, own panel manuals) | - | - | - |
| Documents: upload, update, delete (`documents.upload`, `documents.update`, `documents.delete`) | CUD (manuals for one panel) | CUD (guidelines) | - | - | - | - | - |
| Help desk tickets (`helpdesk.view`, `helpdesk.open`, `helpdesk.reply`, `helpdesk.close`, D242) | R all, X reply and close | C, R own | C, R own | C, R own | - | - | - |
| Web push subscription (`notifications.push.subscribe`, `notifications.push.unsubscribe`, D247) | - | - | - | - | CD own | - | - |
| Audit rows by actor role (D240): organizer rows, tabulator, volunteer and judge rows, system rows | R all | R organizer rows | R tabulator, volunteer and judge rows | - | - | - | - |
| Volunteer password reset (Volunteer passwords page, D258) | X | - | X (unchanged) | - | - | - | - |
| Day points: page, Today's points widget, Copy for posting (D176) | R (ability only, no page by the owner's choice) | R (official only, no projected column, D216) | R | R | - | - | - (released standings only) |
| Standings, official | R | R | R | R | - | - | R (released only) |
| Standings, projected | R | - (no Projected tab since SEMS-81, a forged tab falls back to official, D216) | R | R | - | - | - |
| Public snapshot (released data) | R | R | R | R | R | R | R |
| Publication staff (D224) | R (the Publication staff list, read only) | - | - | CRU, deactivate and reactivate (`publication.staff.manage`, the Publication staff resource), no delete | - | - | - |
| Round coverage: assign, bulk assign, unassign (D225) | R (policy only, no screen) | - | - | CRD (`publication.coverage.manage`, the Coverage page) | - | - | - |
| Editorial status and post link of a round, replaces the posted marker (D226) | R (policy only, no screen) | - | - | RU (`publication.coverage.manage`, the Coverage page) | - | - | - |
| Needs coverage and Ready for a pubmat widgets (D228) | - (the widgets are in the publication panel) | - | - | R (the dashboard) | - | - | - |
| Audit log | R | R (scoped, `viewScoped`: the current edition's edition records and the shared directory and slide rows, no request data, no export, D210; result rows only for `result.approved`, `result.corrected`, `result.locked`, `result.reopen_approved`, `result.published` and `result.release_scheduled`, D216) | R, export (`reports.export.audit-log`, current edition, 31 days at most) | - | - | - | - |
| Reports and exports (SEMS-53, D70) | - | X: standings, consolidation board, judging progress, result sheet, events, schedule, rounds, teams, categories, venues, and since SEMS-81 the score sheet of a round with an official version (D222) | X: the same, the score sheet of any round, plus the audit log and additions (`reports.export.additions`, SEMS-52) | X: standings and the result feed. Since SEMS-73 all three also day points (`reports.export.day-points`) | - | - | - |
| Rehearsal edition | CRU, plus reset (no delete) | CRU, plus reset (no delete) | R | R | - | - | - |
| System health, jobs, logs | R, X | - | - | - | - | - | - |
| Telegram groups: link a staff group by its chat id, the Telegram flag (D117) | U (System settings, "Telegram groups" and "Feature flags") | - | - | - | - | - | - |
| Telegram `/pending` (D118) | - | - (removed in SEMS-81, D217) | R (only in the chat set as the tabulator group) | - | - | - | - |
| Telegram bot read commands: standings, medals, department, results, schedule, live, upcoming (D118) | R | R | R | R | R | R | R (released snapshot and public schedule only, never a rehearsal edition) |
| Notification preferences (Release 2, not built, OI-67) | own | own | own (SLA alerts fixed) | own | own | - | - |

Telegram has no SEMS account. A command is authorised by the chat it comes from, never by the person: `/pending` checks on every call that the chat id equals the tabulator group setting (D217), and the other commands show only public data. Only an admin links a group, by pasting the chat id that `/link` shows into System settings (D117).

An admin is read-only on scoring data and has write access only to support data. **ASSUMED**: developers may read pre-release scores because they operate the system. If the organizers or the tabulators object, the alternative is to hide result detail from the admins and give them only counts.

## Enforcement design

| ID | Rule |
|---|---|
| ACL-01 | Deny by default. Every entry point authorises server-side with a Policy. Hiding a button is never a control, and Livewire actions are forgeable |
| ACL-02 | **Four Filament panels** in one Laravel app, each with its own provider and path (`/admin`, `/organizer`, `/tabulator`, `/publication`, before SEMS-33 `/jpg`, `/ssg`, `/coa`, `/tvp`), a unique `id`, the shared `web` guard, and discovery of only its own folder in `app/Filament/<Panel>` (ADR-44). Panel entry is blocked by `canAccessPanel(Panel $panel)` on the user model, which checks the role against the panel id ([04-architecture.md](04-architecture.md)) |
| ACL-03 | **Model policies** exist for every model. Filament resources call policies. API controllers call the same policies through `authorize` |
| ACL-04 | **Action classes re-check the actor.** Each privileged Action (`ApproveResultAction`, `RejectResultAction`, `CorrectResultAction`, `ReopenResultAction`, `LockEventAction`, and on the setup side for example `SaveOverallScoringAction`) calls `Gate::forUser($actor)->authorize(...)` inside `execute()`. A publication user who forges a Livewire call or an API call is refused even if the UI hid the button. The same applies to queue jobs and console commands that take an actor |
| ACL-05 | **API abilities.** PWA tokens carry abilities (`volunteer`, `judge:event:{id}`). Verification endpoints are not routed for these tokens at all. If a staff REST route is ever added it lives under a tabulator-only group that requires a session-authenticated tabulator user |
| ACL-06 | **Ownership on every record.** Volunteer endpoints check the assignment for every event id, and a result submit or edit the assignment for its exact round or for the whole event (D134). Judge endpoints check the judge assignment for every round id. A client-supplied id or role is never trusted. Route-model binding is scoped to the actor and the parent, so a nested id cannot reach another actor's record |
| ACL-07 | **Judge isolation.** Judge API resources are built by explicit allow-list serialisers. They never serialise relations that can reach other judges ([08-api.md](08-api.md)) |
| ACL-08 | **Denied attempts are logged** to the audit table with actor, route and result, for every denied privileged attempt |
| ACL-09 | **Channel authorisation.** Every private and presence channel in `routes/channels.php` is authorised by role and edition ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) |
| ACL-10 | **Super admin View as only (D108, reverses the earlier "no impersonation" rule and FR-JPG-008).** Only a `super_admin` impersonates, and only an active `admin`, `organizer`, `tabulator` or `publication` account. `UserPolicy::impersonate` decides and gives the refusal reason. `StartImpersonationAction` (`#[RequiresAbility('accounts.impersonate')]`) re-checks through `AccountAuthorizer`, refuses with 403 and an `auth.denied` row, and writes `account.impersonation_started` before the user is swapped. While impersonating every action runs with the target's rights only, every audit row stores the real impersonator in `audit_log.impersonator_id`, and a second impersonation is refused (no nesting). The session id and CSRF token rotate on start and on return. An `admin` still resets credentials and never acts as another user (D109, D110) |
| ACL-11 | **Mass assignment.** Fillable lists are explicit (the `Fillable` attribute). Models are never unguarded. Role, team, state and points are never filled from request input. Validated DTOs are passed to Actions |
| ACL-12 | **Access matrix test.** One Pest dataset runs every role against every protected action and asserts allow or deny. A protected route or Action that is not in the dataset fails the test, so a change to the matrix without a test change fails CI. As built the dataset is hand-written rows keyed by ability or route (`tests/AccessMatrix/AccessMatrix.php`), and panel entry is tested apart in `app/Features/Accounts/Tests/Feature/PanelAccessTest.php` |

Only `tabulator` can approve, reject, correct, lock, reopen or unlock. Verification routes are never reachable by PWA tokens.

### Sensitive actions and who may run them

| Action | Allowed roles |
|---|---|
| Approve, reject, correct, lock, reopen a result, waive photos, unlock a judge, enter a judge's scores from a paper tally | `tabulator` |
| Withhold a verified final ranking from publication, and publish it later with **Publish now** (D59) | `tabulator` (ability `verification.approve`, and `submissions.transition` for the write) |
| Confirm a forfeit or no show as official | `tabulator` |
| Enter a not-judged segment's scores from the tally sheet (D183) | `tabulator` (ability `submissions.enter_segment_scores`, `ResultVersionPolicy::enterSegmentScores`). The result goes to review like any other. The same COA user may approve it: SEMS has no separation of duty between COA members, kept on purpose (D191). Every entry is audited as `segment.scores_entered_by_coa` with the actor and the photo hash |
| Open a crown tiebreaker, which adds a tiebreaker round (D187) | `tabulator` (abilities `verification.open_tiebreaker`, `VerificationPolicy::openTiebreaker`, and `scoring.add_tiebreaker_round`, `RoundAccess::canAddTiebreaker`). Every other role is refused, and a refused round add is audited as `auth.denied` with the subject `event` |
| Settle a league tie, which writes the two sides of the Final (D194) | `tabulator` (ability `scoring.settle_league_tie`, `RoundAccess::canSettleLeagueTie`). Every other role is refused with 403 and an `auth.denied` row with the reason `scoring.settle_league_tie`. A reason of 1 to 500 characters is required and audited as `bracket.league_tie_settled` |
| Start the final deliberation, record or remove a deduction, finalize the deliberation (D79) | `tabulator` (ability `standings.deliberate`). Every other role, the system actor and a guest are refused, and the refusal is audited as `auth.denied` with the subject `deliberation`. Finalized is permanent: nobody reopens it |
| File, edit or withdraw a deduction report (D167) | `organizer` (ability `standings.report_deduction`), and edit or withdraw only its own Pending report. A category total report uses the same ability (SEMS-79, D204). Every other role, the system actor and a guest are refused, and the refusal is audited as `auth.denied` with the subject `deduction_report` |
| Approve, reject or return a deduction report to pending (D168) | `tabulator` (ability `standings.deliberate`). Every other role is refused and audited as `auth.denied` with the subject `deduction_report` |
| Read deduction reports and open an evidence photo (D171) | `admin`, `organizer`, `tabulator` (ability `standings.view_deduction_reports`). Others get 403 with an `auth.denied` row; an unknown photo is 404 |
| Record an addition, record a daily ranking, remove an addition (D87) | `tabulator` (ability `standings.award`). Every other role, the system actor and a guest are refused, and the refusal is audited as `auth.denied` with the subject `addition`. After Finalize nobody changes an addition (D88) |
| Create, edit, archive or delete an award (D142) | `organizer` (ability `standings.manage_awards`). Every other role, the system actor and a guest are refused, and the refusal is audited as `auth.denied` with the subject `award` |
| Assign or remove an award winner (D144) | `tabulator` (ability `standings.assign_award_winner`), only while In deliberation. Every other role, the system actor and a guest are refused, and the refusal is audited as `auth.denied` with the subject `award_winner` |
| Hide the public standings behind a curtain, edit the curtain, reveal the standings (D101, D103, D141) | `organizer` (abilities `publicranking.curtain` and `publicranking.reveal`). The system actor holds `publicranking.reveal` only for the scheduled reveal in `sems:release-due`, and only once `reveal_at` has passed. Since SEMS-73 the system actor also holds `publicranking.curtain`, used only by the scheduled hide in `sems:release-due` (D178); saving the schedule stays organizer only. Every other role and a guest are refused, and the refusal is audited as `auth.denied` with the subject `standings_curtain` |
| Manage the TV slideshow slides (D126, D127) | `organizer` (ability `publicranking.manage_slides`). Admin and super admin cannot open the Organizer panel, so they hold no slide ability. Each Action authorizes through `PublicRankingAuthorizer`, and a refusal writes `auth.denied` with subject `slide` |
| Add, edit, deactivate or reactivate publication staff (D224) | `publication` (ability `publication.staff.manage`, `CoverageAccess`). `admin` and `super_admin` read the list only. Every other role and the system actor are refused, also through a forged Livewire call, and audited as `auth.denied` with the ability as the reason |
| Assign or unassign staff on a round, set the editorial status (D225, D226) | `publication` (ability `publication.coverage.manage`, `CoverageAccess`). A round or staff member outside the current edition is refused as a validation error. Every other role is refused and audited as `auth.denied` |
| Report a forfeit | `volunteer`, `organizer`. As built only `volunteer` can: `ForfeitReportPolicy::report` and the only entry point, the volunteer API, admit volunteers (OI-82) |
| Disqualify an entry | `tabulator` |
| Create or deactivate staff accounts | `admin` (and `super_admin`). Only a `super_admin` creates, changes or deactivates a `super_admin`, and never the last active one (D57) |
| Edit branding | `super_admin` (D58) |
| View as another staff account (impersonate) | `super_admin` (ability `accounts.impersonate`, D108). Every other role is refused with 403 and an `auth.denied` row |
| Create, edit, deactivate or reactivate volunteer accounts, reset volunteer passwords | `tabulator`, `admin` (admin by policy only, the screen is in the tabulator panel). Never a staff or `super_admin` account through the volunteer screens (D63) |
| Assign volunteers to events, mark the primary | `tabulator` (D63). Since SEMS-67 per round or for the whole event, one primary per scope, with the existing assign ability (D134) |
| Build, rebuild or remove a bracket, swap two opening teams, edit a match from the diagram | `organizer`, and `admin` by policy only, with the reused ability `scoring.manage_rounds` (`RoundAccess::canManage`). No new ability. Each Action authorizes through `RoundAccess` and a refusal writes `auth.denied`. Preview and what if are organizer page state only and write nothing (D154, D155) |
| Open the bracket page and the Rounds tab | `organizer`, `tabulator`, `publication`, and `admin` by policy (`RoundAccess::canRead`, the read access of rounds). A tabulator with the review ability also gets "Review result" on a match card. Volunteers and judges have no panel, so no bracket page (D155) |
| Generate or reset a judge PIN, unlock a judge handle after lockout | `organizer`, `admin` |
| Request a judge unlock | `organizer` (a request record, a tabulator acts) |
| Change the points table, scoring format or the rest of the scoring policy before any approval | `organizer` |
| Change any of them after an approval | nobody. The intent is "until `tabulator` reopens", and as built nothing unlocks (OI-86, D44) |
| Set the overall scoring method and category weights before any approved final ranking of the edition (D51, A20) | `organizer` (ability `editions.overall_scoring.manage`). Admin, tabulator and publication may view by policy, and only the organizer panel has the page |
| Change the overall scoring method or weights after an approved final ranking | nobody. `SaveOverallScoringAction` refuses with 403 and audits the refusal as `auth.denied`. Saving the same values again is accepted. Who may unlock it is OI-100 |
| Set the release delay, tie-break list, rehearsal editions | `organizer` (an admin may update the delay as support) |
| Run `sems:rehearsal:reset` (Rehearsal edition row: CRUD) | `admin`, `organizer` |
| Run `sems:release-due` by hand during an incident | `admin` (operator) |
