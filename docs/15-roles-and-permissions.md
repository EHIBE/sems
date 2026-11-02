# 15 Roles, permissions and access matrix

| Field | Value |
|---|---|
| Topic | Who may do what, and how that is enforced on the server |
| Answers | Which role can reach which panel or token surface. Which role may act on which resource. How a forged request is stopped. How the matrix is tested |
| Owns IDs | Rules `ACL-01` to `ACL-12` |
| Decisions | D1, D6, D8, D22, D34, D51, ADR-09, ADR-10 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [11-verification-and-audit.md](11-verification-and-audit.md), [17-security.md](17-security.md), [08-api.md](08-api.md), [20-testing.md](20-testing.md) |
| Status | Checked against the policies 2026-11-02 (SEMS-18 added the overall scoring row). Cells say where a right is policy only or not built. History in [30-change-log.md](30-change-log.md) sections L and N |

## Roles (D22)

| Role | Surface | Authentication |
|---|---|---|
| `jpg_admin` | JPG panel | Session, `web` guard |
| `ssg_officer` | SSG panel | Session, `web` guard |
| `coa_member` | COA panel | Session, `web` guard |
| `tvp_staff` | TVP panel | Session, `web` guard |
| `volunteer` | Volunteer PWA | Sanctum token, ability `volunteer` |
| Judge (a record, not a role) | Judge PWA | Handle plus PIN, token ability `judge:event:{id}` |
| Public (no role) | Public page | None |

A user has exactly one role. Role values are the `Role` enum. Staff and volunteer accounts live in `users`. Judges live in `judges` and never in `users`. How the role is stored (a `users.role` column or a permission package) is OI-56, and the default is the column.

Panel access by role. `canAccessPanel(Panel $panel)` compares the role with `$panel->getId()`:

| Role | `jpg` | `ssg` | `coa` | `tvp` |
|---|---|---|---|---|
| `jpg_admin` | yes | no | no | no |
| `ssg_officer` | no | yes | no | no |
| `coa_member` | no | no | yes | no |
| `tvp_staff` | no | no | no | yes |
| `volunteer` | no | no | no | no |

Whether `jpg_admin` should also enter the other panels read-only is not stated in the PRD. The default is no, and JPG gets support and read screens inside the JPG panel (OI-60).

## Resolved contradictions

| Item | Source A | Source B | Resolution used in these docs |
|---|---|---|---|
| Who sees overall standings with unverified totals | Information file: "only COA and TVP can see" | Interview answer: "TVP can see all unverified and verified scores, same as SSG" | JPG, SSG, COA and TVP see the projected view, labelled. Volunteers, judges and the public do not. **ASSUMED, confirm as OI-16**. As built the policy admits all four, and only the COA, SSG and TVP panels have a standings page, so JPG reads the public page |
| Who can verify | Information file: COA verifies | Interview: COA is the only verifier | COA only. Enforced server-side (below) |
| Panel count | Information file guessed 4 | Interview confirmed 4 Filament panels, 2 PWAs and 1 public page | D1 |
| Two-factor roles | PRD draft FR-ACC-011: JPG, SSG, COA (R2). PRD draft OI-41 default: COA and JPG. PRD draft STRIDE row: "optional" | | `jpg_admin`, `ssg_officer`, `coa_member`, R2 (D34). `tvp_staff` is read-only and excluded |

## Matrix by resource and action

Legend: C create, R read, U update, D delete (soft), X execute a named action, `-` none. "own" means only records assigned to or created by the actor.

| Resource and action | JPG | SSG | COA | TVP | Volunteer | Judge | Public |
|---|---|---|---|---|---|---|---|
| Staff users (CRUD) | CRUD | - | - | - | - | - | - |
| Volunteer accounts | CRUD (policy only, no JPG screen, OI-60) | CRUD | R | - | own R | - | - |
| Judge records | R | CRUD | R | - | - | own R | - |
| Judge PIN (generate, reset) | X | X | - | - | - | - | - |
| Judge PIN (view) | - (shown once) | - (shown once) | - | - | - | - | - |
| Edition and settings | CRU (JPG has the edition switcher and the system settings, no edition screen, OI-60) | CRU | R | R | - | - | active name only |
| Release delay setting | U | U | R | R | - | - | - |
| Tie-break rule list | R | U (the list is edited in place, create and delete are refused) | R | R | - | - | - |
| Overall scoring method and category weights (D51) | R (policy only, the page is in the SSG panel) | U (`editions.overall_scoring.manage`, locked after the first approved final ranking) | R (policy only) | R (policy only) | - | - | the method and overall score only, in released standings |
| Departments, categories, venues | CRUD | CRUD | R | R | R | R | R (departments only) |
| Events, sessions, entries, rounds | CRU (support, audited) | CRUD (the points table and scoring format lock once a result is Approved, FR-EVT-019) | R | R | own R | own R | - |
| Points tables | R | CRU (until Approved) | R | R | own R | - | - |
| Volunteer assignments | R | CRUD | R | R | own R | - | - |
| Judging setup, criteria | R | CRUD (until a round is locked) | R | R | - | own R | - |
| Result draft or version, round or final (create, edit) | - | - | correct only | - | C, U own assigned (inside edit window, edit creates a new version) | - | - |
| Result versions (read) | R | R | R | R | own R | - | - |
| Verify actions: approve, reject, correct, lock, reopen | - | - | X | - | - | - | - |
| Photo waiver (approve without photos) | - | - | X | - | - | - | - |
| Forfeit report | - | X (report, not built: only volunteers can report, OI-82) | X (official) | - | X (report) | - | - |
| Judge scores | R | R | R, plus U via FR-JDG-016 | R (D8) | - | own CRU until lock | - |
| Judge unlock | - | request | X | - | - | - | - |
| Standings, official | R | R | R | R | - | - | R (released only) |
| Standings, projected | R | R | R | R | - | - | - |
| Public snapshot (released data) | R | R | R | R | R | R | R |
| TVP posted marker (not built) | R | R | R | CRU | - | - | - |
| Audit log | R | - (OI-63) | R, export (export not built, OI-76) | - | - | - | - |
| Reports and exports (Release 2, not built) | - | R | R | R (standings) | - | - | - |
| Rehearsal edition | CRU, plus reset (no delete) | CRU, plus reset (no delete) | R | R | - | - | - |
| System health, jobs, logs | R, X | - | - | - | - | - | - |
| Notification preferences (Release 2, not built, OI-67) | own | own | own (SLA alerts fixed) | own | own | - | - |

JPG is read-only on scoring data and has write access only to support data. **ASSUMED**: developers may read pre-release scores because they operate the system. If SSG or COA object, the alternative is to hide result detail from JPG and give JPG only counts.

## Enforcement design

| ID | Rule |
|---|---|
| ACL-01 | Deny by default. Every entry point authorises server-side with a Policy. Hiding a button is never a control, and Livewire actions are forgeable |
| ACL-02 | **Four Filament panels** in one Laravel app, each with its own provider and path (`/jpg`, `/ssg`, `/coa`, `/tvp`), a unique `id`, the shared `web` guard, and discovery of only its own components. Panel entry is blocked by `canAccessPanel(Panel $panel)` on the user model, which checks the role against the panel id ([04-architecture.md](04-architecture.md)) |
| ACL-03 | **Model policies** exist for every model. Filament resources call policies. API controllers call the same policies through `authorize` |
| ACL-04 | **Action classes re-check the actor.** Each privileged Action (`ApproveResultAction`, `RejectResultAction`, `CorrectResultAction`, `ReopenResultAction`, `LockEventAction`, and on the setup side for example `SaveOverallScoringAction`) calls `Gate::forUser($actor)->authorize(...)` inside `execute()`. A TVP user who forges a Livewire call or an API call is refused even if the UI hid the button. The same applies to queue jobs and console commands that take an actor |
| ACL-05 | **API abilities.** PWA tokens carry abilities (`volunteer`, `judge:event:{id}`). Verification endpoints are not routed for these tokens at all. If a staff REST route is ever added it lives under a COA-only group that requires a session-authenticated COA user |
| ACL-06 | **Ownership on every record.** Volunteer endpoints check the assignment for every event id. Judge endpoints check the judge assignment for every round id. A client-supplied id or role is never trusted. Route-model binding is scoped to the actor and the parent, so a nested id cannot reach another actor's record |
| ACL-07 | **Judge isolation.** Judge API resources are built by explicit allow-list serialisers. They never serialise relations that can reach other judges ([08-api.md](08-api.md)) |
| ACL-08 | **Denied attempts are logged** to the audit table with actor, route and result, for every denied privileged attempt |
| ACL-09 | **Channel authorisation.** Every private and presence channel in `routes/channels.php` is authorised by role and edition ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) |
| ACL-10 | **No impersonation.** JPG resets credentials and never acts as another user, because impersonation would let a developer act as COA and break the audit meaning (FR-JPG-008) |
| ACL-11 | **Mass assignment.** Fillable lists are explicit (the `Fillable` attribute). Models are never unguarded. Role, department, state and points are never filled from request input. Validated DTOs are passed to Actions |
| ACL-12 | **Access matrix test.** One Pest dataset runs every role against every protected action and asserts allow or deny. A protected route or Action that is not in the dataset fails the test, so a change to the matrix without a test change fails CI. As built the dataset is hand-written rows keyed by ability or route (`tests/AccessMatrix/AccessMatrix.php`), and panel entry is tested apart in `app/Features/Accounts/Tests/Feature/PanelAccessTest.php` |

Only `coa_member` can approve, reject, correct, lock, reopen or unlock. Verification routes are never reachable by PWA tokens.

### Sensitive actions and who may run them

| Action | Allowed roles |
|---|---|
| Approve, reject, correct, lock, reopen a result, waive photos, unlock a judge, enter a judge's scores from a paper tally | `coa_member` |
| Confirm a forfeit or no show as official | `coa_member` |
| Report a forfeit | `volunteer`, `ssg_officer`. As built only `volunteer` can: `ForfeitReportPolicy::report` and the only entry point, the volunteer API, admit volunteers (OI-82) |
| Disqualify an entry | `coa_member` |
| Create or deactivate staff accounts | `jpg_admin` |
| Create or deactivate volunteer accounts, reset volunteer passwords | `ssg_officer`, `jpg_admin` (JPG by policy only, the screen is in the SSG panel) |
| Generate or reset a judge PIN, unlock a judge handle after lockout | `ssg_officer`, `jpg_admin` |
| Request a judge unlock | `ssg_officer` (a request record, COA acts) |
| Change the points table, scoring format or the rest of the scoring policy before any approval | `ssg_officer` |
| Change any of them after an approval | nobody. The intent is "until `coa_member` reopens", and as built nothing unlocks (OI-86, D44) |
| Set the overall scoring method and category weights before any approved final ranking of the edition (D51, A20) | `ssg_officer` (ability `editions.overall_scoring.manage`). JPG, COA and TVP may view by policy, and only the SSG panel has the page |
| Change the overall scoring method or weights after an approved final ranking | nobody. `SaveOverallScoringAction` refuses with 403 and audits the refusal as `auth.denied`. Saving the same values again is accepted. Who may unlock it is OI-100 |
| Set the release delay, tie-break list, rehearsal editions | `ssg_officer` (JPG may update the delay as support) |
| Run `sems:rehearsal:reset` (Rehearsal edition row: CRUD) | `jpg_admin`, `ssg_officer` |
| Run `sems:release-due` by hand during an incident | `jpg_admin` (operator) |
