# 11 Verification state machine and audit

| Field | Value |
|---|---|
| Topic | The lifecycle of a result version, who may move it, and the append-only audit trail |
| Answers | Which states exist. Which transitions are allowed, for whom, with which guards and side effects. Which transitions create a new row. How concurrency and claims work. What the audit log records |
| Owns IDs | Transitions `T1` to `T14`, audit rules `AUD-01` to `AUD-08` |
| Decisions | D6, D10, D11, D26, D28, D79 to D84, D87, D88, D92, D93, D136, D150, D152, D153, D183, D184, D186, D187, D189, D191, D193, D194, D196, D204, D206 to D208, D216, D224 to D227 in [26-decisions.md](26-decisions.md) |
| Related | [07-data-model.md](07-data-model.md), [09-scoring-rules.md](09-scoring-rules.md), [10-judging-rules.md](10-judging-rules.md), [15-roles-and-permissions.md](15-roles-and-permissions.md) |
| Status | SEMS-82 (2026-12-05): addition reports, audit scope by actor role, audit triggers and the queue age band (section "SEMS-82 changes", D238, D240, D251, D257). Only COA approves, rejects, corrects, locks, reopens or unlocks. Checked against the code 2026-11-01. The final deliberation added 2026-11-15 (SEMS-51, D79 to D84). Additions and their freeze by Finalize added 2026-11-18 (SEMS-52, D87, D88, D92, D93). Audit under impersonation added 2026-11-22 (SEMS-57, D109). The match correction guard and the round names in the lock blockers added 2026-11-28 (SEMS-67, D136). The system actor for a bracket's final ranking and the lock skip of a reset that is not needed added 2026-11-30 (SEMS-70, D150, D152, D153). COA scores for a not-judged segment, segment deduction approval, the crown reopen and rebuild, the crown tiebreaker, award places and no separation of duty between COA members added 2026-12-02 (SEMS-77, D183, D184, D186, D187, D189, D191). Corrections with period scores, the round robin and final ranking and the league tie decision added 2026-12-03 (SEMS-78, D193, D194, D196). Category total reports, their cap and additions for every team added 2026-12-03 (SEMS-79, D204, D206 to D208). SSG reads official versions only and its scoped audit log keeps six result actions, updated 2026-12-04 (SEMS-81, D216). The seven coverage audit actions added 2026-12-04 (SEMS-81, D224 to D227). History in [30-change-log.md](30-change-log.md) sections L, M (SEMS-17), AM (SEMS-67), AP (SEMS-70), AT (SEMS-77), AU (SEMS-78), AV (SEMS-79) and AX (SEMS-81) |

## Event result lifecycle (what staff see)

A per-event view built from version states and timestamps. It is not a column.

| Stage | Meaning | Derived from |
|---|---|---|
| Scheduled | Event and sessions exist, volunteers assigned | Event and sessions |
| Awaiting result | The last session ended (or started, if it has no end time, D33) and nothing is submitted | Session times, no version in scope |
| Submitted | A volunteer or judging result is in the queue | A version in `submitted` |
| Under review | COA opened it (soft claim to prevent double work) | `under_review` and a claim |
| Approved | Counted in official standings, release timer running | `approved`, `release_at` in the future |
| Published | Visible on the public page | `published_at` set |
| Locked | Final. A justified reopen is needed to change it | `locked` |

Since SEMS-81 SSG sees only the Approved and Locked stages of a result (`VersionState::official()`, D216): its result monitor holds the newest official version of each scope, and its COA activity page lists approvals, corrections, locks and approved reopens only, with no rejection, note or claim. COA and TVP see every stage.

## States of a result version

A version belongs to one scope: a round (`round_id` set) or the final ranking (`round_id` NULL). The state machine runs per version row and the sequence of versions is per scope (D28).

| State | Meaning | Editable by |
|---|---|---|
| Draft | A volunteer is composing a new version after a rejection. Exists on the device and, once synced, on the server | Volunteer |
| Submitted | In the COA queue | Nobody (COA acts on it) |
| Under review | A COA member opened it. The claim expires after `verification.claim_minutes` (default 10) | COA claimant |
| Rejected | Sent back with a reason | Nobody. The volunteer starts a new version |
| Approved | Counts in official standings. May carry `corrected = true`, shown as "Corrected and approved" | Nobody |
| Locked | Final. Counts in standings | Nobody until a reopen |
| Reopened | A revision opened by COA with a justification. The previous Approved or Locked version stays official | COA |
| Superseded | History. Replaced by a newer version | Nobody |
| Discarded | History. A reopen that COA cancelled | Nobody |

Superseded and Discarded are intentional history states, not dead ends.

**What "immutable" means (D26).** The content of a version (`event_id`, `round_id`, `version_number`, `corrected`, `client_uuid`, `created_by`, `remarks`, `photos_expected`, `reopened_from_id`) and all of its `result_entries` never change once the version leaves Draft. Only the lifecycle columns change: `state`, `submitted_at`, `approved_at`, `release_at`, `published_at`, `locked_at`. Every lifecycle change is paired with an `audit_log` row in the same transaction. Every change from T2 onward is also paired with a `verification_decisions` row. As built, for T13 and T14 that row and the claim deletion are not in the same transaction: the submit transaction writes the `result.superseded` audit row, and the queued listener `ReleaseClaimOnSupersede` writes the `superseded` decision and drops the claim after commit (`RecordSupersededAction`, three tries). T1 and T7 are volunteer or system actions and are recorded in the audit log only ([07-data-model.md](07-data-model.md)).

Transitions marked "new row" insert a new version instead of changing the state of an existing one.

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Submitted: T1 volunteer submits, or judging tabulation completes
    Submitted --> UnderReview: T2 COA opens
    UnderReview --> Submitted: T3 claim expires or is released
    UnderReview --> Approved: T4 COA approves, T5 corrects and approves
    Submitted --> Rejected: T6 COA rejects
    UnderReview --> Rejected: T6 COA rejects
    Rejected --> Draft: T7 volunteer starts a new version
    Approved --> Locked: T8 COA locks the event
    Approved --> Reopened: T9 COA reopens with justification
    Locked --> Reopened: T9 COA reopens with justification
    Reopened --> Approved: T10 COA approves the revision
    Reopened --> Discarded: T11 COA cancels the reopen
    Approved --> Superseded: T12 a newer version is approved
    Locked --> Superseded: T12 a newer version is approved
    Submitted --> Superseded: T13 volunteer edit or judging re-tabulation
    UnderReview --> Superseded: T14 judging re-tabulation
```

The arrows into Draft (T7), into Approved by correction (T5) and into Reopened (T9) create a new row. Every other arrow changes `state` on the same row.

## Transition table

Every transition has an actor. Guards are checked inside the Action, after the policy check, in one transaction and, for the COA Actions, under the row lock of the version (ADR-42). "Decision" is the `verification_decisions.decision` value written with it.

| # | From | To | Actor | Guard | Side effects | Decision |
|---|---|---|---|---|---|---|
| T1 | Draft | Submitted | Volunteer, or the system for judging and, since SEMS-70, for the final ranking built from a bracket (D152) | Validation passes. Event is scored. No newer version exists in the scope, except one that supersedes a Submitted (T13) or Under review (T14) version. Entries match the event's entries | Set `submitted_at`. Audit. Notify SSG, COA, TVP | none (audit only) |
| T2 | Submitted | Under review | COA member | Not claimed by another member | Claim row, timer starts. Audit | `opened` |
| T3 | Under review | Submitted | COA claimant, or the timer | Claim expired or released | Delete claim. Audit | `claim_expired` |
| T4 | Under review | Approved | COA member | Claimant, or anyone after expiry. Photos have arrived or a photo waiver exists | Set `approved_at` and `release_at` (no `release_at` for a final ranking the tabulator withholds, D59). Update `events.official_version_id` (final, through Events) or `rounds.official_version_id` (round, through Scoring). Recompute standings. Audit. Notify | `approved` |
| T5 | Under review | Approved (corrected) | COA member | Reason of at least 10 characters. Diff saved | **New row** with `corrected = true`, state Approved. The old row becomes Superseded. Pointer update, recompute, audit, notify the volunteer | `corrected_approved` |
| T6 | Submitted or Under review | Rejected | COA member | Reason of at least 10 characters | Notify the volunteer. Audit | `rejected` |
| T7 | Rejected | Draft | Volunteer | Assigned to the event | **New row**, next version number. Audit | none |
| T8 | Approved | Locked | COA member | The final ranking has an official version (Approved or Locked), and so does every round the event defines, and no newer version of any of them is waiting. A defined round that has no result at all blocks the lock with "Round X has no approved result" (`LockReadiness`). Since SEMS-67 the blocker names the round by its name and adds "Round " only when the name does not start with it, so "Round 1" is not read as "Round Round 1". A judged round whose tabulation is the final ranking has no result of its own and is covered by the final ranking (`RoundScope::feedsFinalRanking`, SEMS-17). Since SEMS-70 a Grand Final Reset that is not needed, because the winners champion won the Grand Final, is skipped and never blocks the lock (`SkippedRounds`, D150) | Set `locked_at` on the version and, through Events' `MarkEventLockedAction`, `events.locked_at`. Audit. Notify | `locked` |
| T9 | Approved or Locked | Reopened | COA member | Justification of at least 20 characters | **New row** in Reopened with `reopened_from_id`. Event shows "under review" to staff. The previous version stays official. Audit | `reopened` |
| T10 | Reopened | Approved | COA member | Revision valid | The old official version becomes Superseded. Pointer update, recompute. **Corrected** tag on the next public release. Audit | `reopen_approved` |
| T11 | Reopened | Discarded | COA member | Reason | The event returns to its previous state. Audit | `reopen_discarded` |
| T12 | Approved or Locked | Superseded | System | A newer version reached Approved | None beyond T5 or T10 | `superseded` |
| T13 | Submitted | Superseded | System, on a volunteer edit or a judging re-tabulation | Either the same volunteer inside the edit window (default 10 minutes, ASSUMED, OI-14), not Under review, with a matching `expected_version_number`, or a judged round re-tabulated after a COA unlock and re-lock | The newer version is a **new row** created by T1. The old Submitted row becomes Superseded. Audit | `superseded` |
| T14 | Under review | Superseded | System, on a judging re-tabulation | A judged round was re-tabulated after a COA unlock and re-lock. Applies only to judged versions | A **new row** from the re-tabulation. The claim is deleted. COA is notified. Audit | `superseded` |

Notes:

- T13 is new in the TB-2 rewrite. FR-VOL-012 allows an edit inside a window and the API has `PUT /volunteer/results/{version}`. Under D26 that edit cannot update a submitted row, so it creates a new version. No new rule is introduced. T14 and the judging case of T13 cover a re-tabulation after a COA unlock ([10-judging-rules.md](10-judging-rules.md)).
- COA actions that change entries (forfeit confirmation, disqualification, rank or score change) are T5 with a reason (FR-SCR-008, FR-SCR-009, FR-VER-007, FR-VER-008).
- A Reopened revision is created by T9 as a copy of the official content for COA to edit before T10.
- Correction guard for match rounds (SEMS-67, D136). Every approval that moves a round's official pointer (T4, T5, T10) goes through `OfficialPointer`. When the new official version of a match round changes its winner or loser, and a later round that takes that winner or loser has a result that is submitted, under review, approved or locked, the approval is refused with `409` `version-conflict` (`DependentRoundPlayedException`): "The winner of Round 1 cannot change while Round 2 has a result. Reopen Round 2 first." A correction that keeps the same winner passes. COA reopens the later round first, then corrects the earlier one. The guard is unchanged in SEMS-70 and covers generated bracket rounds like hand-made ones.
- A judged result enters at T1 with the system as actor ([10-judging-rules.md](10-judging-rules.md)).
- Corrections with period scores (SEMS-78, D196). A T5 correction or a T9 revision of a match on an event with periods is a new version with its own `period_scores`; the old version keeps its periods. A correction that changes the ranks or scores but gives no periods copies the periods of the source version. The same `ResultContentValidator` checks run, so a correction whose winner differs from the periods needs remarks. The COA review shows the "Match score" line and each entry's periods, and the changes list shows the periods that moved.
- Final ranking from a bracket (SEMS-70, D152). For an event with a generated competition format, the queued listener `SubmitBracketRanking` handles `ResultApproved` for a match. Once every match is settled and the event has no official final ranking and is not locked, it submits the bracket placings at T1 as the system actor, with the remarks "Built from the approved matches of the bracket.". It does nothing when the same ranking already waits for review. COA then approves it once (T2 to T4). A typed final ranking for such an event is refused with `403` and an `auth.denied` row, reason `submissions.bracket_ranking_is_automatic`. A draw in an elimination match (D153) and a result for a reset that is not needed (D150) are refused with `422` before T1.
- Round robin and final (SEMS-78, D193). `SubmitBracketRanking` submits the final winner 1, the final loser 2 and the league order from 3, once the Final is approved. A league tie that blocks the final is settled by COA on the bracket page (`SettleLeagueTieAction`, ability `scoring.settle_league_tie`, D194). It is not a result transition: it writes the two sides of the final and an audit row, and only while the final has no sides.
- Crown of a pageant (SEMS-71, D160; SEMS-77, D186). The queued listener `SubmitPageantRanking` handles `ResultApproved` (a segment's final ranking, or a tiebreaker round), `ResultReopened` (the pageant) and `SegmentDeductionsChanged`. While the crown is not approved it submits a new crown version at T1 as the system actor, and skips one identical to a version awaiting review. Once the crown is approved nothing changes until COA reopens it (T9) from the review page. While the crown has an open Reopened revision, a segment result may change (`OfficialPointer` allows it, OI-255 resolved) and a segment deduction may be approved; after each change the system discards the reopened revision (T11) and creates a new Reopened revision (T9) with the rebuilt crown entries, both as the system actor with the reason "Rebuilt from the segment scores after a change while the final ranking was reopened.". A crown typed in the reopen modal is replaced the same way. COA approves the revision (T10). A change to an approved crown that is not reopened is refused with "Reopen the final ranking first."
- Crown tiebreaker (SEMS-77, D187). COA opens it from the Pageant monitor (`OpenTiebreakerAction`, ability `verification.open_tiebreaker`) only while the crown is not approved or is reopened. The tiebreaker round's result goes through T1 to T4 like any judged round, and its approval rebuilds the crown as above.
- Not-judged segment (SEMS-77, D183). COA enters the scores with one tally photo (`EnterSegmentScoresAction`, ability `submissions.enter_segment_scores`). The version enters at T1 with the system as actor and the remarks "Entered by COA from the tally sheet.", expects one photo, and is audited `segment.scores_entered_by_coa` with the COA member as actor. It then goes through T2 to T4 as usual.
- Drafts live on the device. The server creates a version only at submit, directly in Submitted, so T1 is the first server-side transition. After a rejection the volunteer's new submission is a new version, and T7 and T1 happen in one step on the server with an audit row `result.submitted`. The `draft` state stays in the state machine for any future server-side draft.
- Only COA performs T2 to T6 and T8 to T11. A request from any other role returns 403 and writes a denied-access audit row. Since SEMS-77 the system also performs T11 and T9 when it rebuilds a reopened crown (D186).
- No separation of duty between COA members (D191). SEMS never requires a second COA member: the member who enters a not-judged segment score, enters a judge's paper tally (FR-JDG-016) or opens a tiebreaker may also approve the result. This is on purpose. Every entry is audited with its actor, and a tally photo with its hash.
- The approval of an event's final ranking (the `events.official_version_id` pointer) is also what locks its scoring policy, points table and entries, and a lock (T8) is a second flag on the event. A reopen of a locked result clears the event lock and leaves the official pointer until the revision is approved, so the points table stays locked through a reopen (D44, [09-scoring-rules.md](09-scoring-rules.md), OI-86).
- A real edition cannot be closed while an approved final ranking has no `published_at` (D46). The release run publishes it after `release_at`, and the close is possible after that ([14-public-ranking.md](14-public-ranking.md)).

## Final deliberation

After every scored event is locked, COA holds one final deliberation per edition to record deductions (FR-VER-019 to FR-VER-022, D79). It is a lifecycle of the edition, not of a result version, and writes no `verification_decisions` row. Only `tabulator` runs it (ability `standings.deliberate`), from the tabulator dashboard widget and the consolidation board.

```mermaid
stateDiagram-v2
    [*] --> NotStarted
    NotStarted --> InDeliberation: Start
    InDeliberation --> Finalized: Finalize
```

| Step | From | To | Guard | Side effects |
|---|---|---|---|---|
| Start | Not started (no row) | In deliberation | The edition is active. It has at least one scored event and every scored event is locked, else the first one by name is named ("Chess is not locked. Lock every scored event first."). No deliberation exists yet, and the unique `edition_id` catches a race | Deliberation row. Audit `deliberation.started` |
| Record deduction (since SEMS-72 only as the step of an approval, D167) | In deliberation | In deliberation | Reason of 10 to 500 characters, points greater than 0. The team has a place in the official final ranking of the event. The active sum after it is at most the team's official raw points in that event. Since SEMS-79, for a category total, the team's active category deductions after it are at most its raw category points (D206) | Deduction row. Recompute projected. Audit `deduction.recorded` |
| Remove deduction | In deliberation | In deliberation | Reason of 10 to 500 characters. An active deduction of this deliberation | Soft removal. Recompute projected. Audit `deduction.removed` |
| Finalize | In deliberation | Finalized | Note of at least 20 characters. Every scored event is locked again. No team's active deductions in an event exceed its current official points, and since SEMS-79 no team's category deductions exceed its raw category points, else each team and event or category total ("CEAT in Sports total") is listed | Set `finalized_at`, `finalized_by`, `finalize_note`. Recompute official, projected and released. Audit `deliberation.finalized` with the active deduction count, deducted tenths and active addition count (`additions`). The finalize modal lists every active deduction and addition (D84, D88) |

Notes:

- Each step authorises, takes the row lock of the deliberation, re-checks the status under that lock and writes its audit row in one transaction. A wrong status is 409, a refused input is 422.
- Finalized is permanent. There is no override, no edit of a deduction (remove and record again) and no rate limiter (D80, D86).
- A COA reopen (T9) stays allowed during deliberation. Finalize then refuses until the event is locked again, and lists every team and event whose deductions exceed its new official points (D83).
- Closing an edition, real or rehearsal, is refused while it is In deliberation (409, "The final deliberation is in progress, close the edition after COA finalizes it."). Not started and Finalized do not block (D83).
- A start that commits in the same instant the edition closes leaves an inert deliberation, because every step refuses a closed edition (OI-188).

### Deduction reports beside the deliberation

Since SEMS-72 SSG files a deduction report and COA approves or rejects it; COA no longer records a deduction from a form (FR-VER-028 to FR-VER-031, D167 to D169). Since SEMS-77 a report may target a pageant segment (FR-VER-032, D184): it follows the same states, but its approval applies at once and has nothing to do with the deliberation. Since SEMS-79 a report may target one category total (FR-SCR-047, D204, D207): it follows every step of an event report below, with fixed points and no round, and the cap is the team's raw category points (D206). Its notice reads "Deduction report for CEAS in Socio-Cultural total: 50.0 points, ...", and the Finalize list names it "CEAT in Sports total". COA's own "Record deduction" in the deliberation stays event only (OI-289).

```mermaid
stateDiagram-v2
    [*] --> Pending: SSG files
    Pending --> Pending: SSG edits
    Pending --> Withdrawn: SSG withdraws
    Pending --> Rejected: COA rejects with a reason
    Pending --> Approved: COA approves
    Approved --> Pending: COA returns it, the linked deduction is removed, or it no longer fits at Start
```

| Step | Deliberation | Guard | Side effects |
|---|---|---|---|
| File | Not started or In deliberation, active edition | `organizer`; a scored event of the edition, an entered team, an optional round of the event, points above 0, article, note, time not in the future, 1 to 3 photos. Or since SEMS-79 a category with a scored event of the edition, a team entered in one of them, fixed points, no event and no round | Photos stored first, then the report and photo rows; audit `deduction_report.filed`; notice `deduction.reported` to COA |
| Edit, withdraw | Same | The filer, while Pending | Audit `.updated` or `.withdrawn`; replaced photo files deleted after the commit |
| Approve | Not started | `tabulator`, Pending | Status Approved, reviewer and time; audit `.approved` |
| Approve | In deliberation | `tabulator`, Pending, within the cap | Deduction recorded and linked; projected recomputed; audit `deduction.recorded` and `.approved` |
| Reject | Not started or In deliberation | `tabulator`, Pending, reason 10 to 500 | Status Rejected with the reason; audit `.rejected` |
| Return to pending | Not started or In deliberation | `tabulator`, Approved, reason 10 to 500 | The linked deduction removed if any; audit `.reopened` |
| Start | Not started to In deliberation | As above | Each approved report recorded through the cap, category reports included (SEMS-79: the old `whereNotIn` on event ids dropped them); one that does not fit returns to Pending with "Not counted when the final deliberation started." and the cap message |
| Finalize | In deliberation to Finalized | No Pending report, else each is named | As above |
| Approve a segment report (SEMS-77) | Not started or In deliberation | `tabulator`, Pending. Refused once the crown is approved unless COA reopened it ("Reopen the final ranking first.") | Status Approved, no `deductions` row; the segment score drops at once; `SegmentDeductionsChanged` rebuilds the crown (D186); audit `.approved` |
| Return a segment report to pending (SEMS-77) | Not started or In deliberation | `tabulator`, Approved, reason 10 to 500, the same crown guard | Its effect removed; `SegmentDeductionsChanged`; audit `.reopened`. Start deliberation skips segment reports |

Every step locks the deliberation row, then the report row, and re-checks the status under the lock. Nothing changes once Finalized.

### Additions and the deliberation window

COA records additions (special awards and daily rankings) outside the deliberation steps, from the Additions page, ability `standings.award` (FR-VER-023 to FR-VER-025, D87). They share the deliberation as their window (D88):

| Step | Allowed when | Guard | Side effects |
|---|---|---|---|
| Record addition | Edition active, deliberation Not started or In deliberation | Title, points, day, place, note, team and event scope ([09-scoring-rules.md](09-scoring-rules.md#additions)). No active addition with the same title, team and day | Addition row. Recompute official and projected. Audit `addition.recorded` |
| Record ranking | The same | The same for every row, each team once. One refused row refuses the whole ranking. Since SEMS-79 every team of the edition is listed, the place is optional and "Same points for every team" fills every row (D208) | One addition row and one `addition.recorded` row per team, with `place` null when none. No batch row (OI-288). Recompute official and projected once |
| Remove addition | The same | Reason of 10 to 500 characters. An active addition of this edition, else one answer for an unknown, foreign or removed id | Soft removal, active key cleared. Recompute official and projected. Audit `addition.removed` |

- Each step authorises, takes the row lock of the deliberation when one exists, re-checks the edition and the status under that lock and writes its audit rows in one transaction. A failing audit row rolls the whole step back, a whole ranking included.
- Finalized freezes every addition: each step refuses with 409 ("Its additions can no longer change."). A closed or draft edition refuses every step.
- The unique `active_key` refuses a replayed ranking or a double click in storage, so an addition is never doubled (D92).

### Award winners in the final deliberation

SSG sets up the awards of each event in the organizer panel (Awards, D142). COA assigns each winner only while the deliberation is In deliberation, from the consolidation board, ability `standings.assign_award_winner` (FR-VER-026, FR-VER-027, D144):

| Step | Allowed when | Guard | Side effects |
|---|---|---|---|
| Assign award winner | Edition active, deliberation In deliberation | An open award of this edition with no active winner (since SEMS-77: at the chosen place, which the award must offer, and the team holds no other place of it, D189), a team with a place in the official result of its event (any team of the edition for an award without an event), the team itself or 1 to 10 winner names of 3 to 100 characters on one line (D147). Else one answer for an unknown, foreign or archived award | Winner row. With points, one addition through Record addition (its guards, audit and recompute). Audit `award.winner_assigned` |
| Remove award winner | The same | Reason of 10 to 500 characters. An active winner of this edition, else one answer | Soft removal, active key cleared. The linked addition removed through Remove addition. Audit `award.winner_removed` |

- Both steps take the deliberation row lock and re-check the status under it. Not started and Finalized refuse with 409 ("Award winners are assigned or removed only while the final deliberation is in progress."). The unique `active_key` refuses a second winner, a replay or a double click. Since SEMS-77 the unique key is (`active_key`, `place`), so it refuses a second winner at the same place.
- The Additions page shows an award-linked addition read-only with its winner, and Remove addition refuses it ("Remove the winner from the consolidation board instead.").
- Finalize is allowed with unassigned awards. Its modal lists every open award with its points and its winner or "no winner yet", and `deliberation.finalized` gains `award_winners`, the count of active winners. Finalize freezes every winner.

## Volunteer-facing status

| Status shown in the PWA | Source |
|---|---|
| Draft | A version in `draft` (device or server) |
| Queued | An item in the device outbox, not yet sent ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) |
| Sent | Accepted by the server, `submitted` |
| Under review | `under_review` |
| Approved | `approved` or `locked`. With `corrected = true` it reads "Corrected" |
| Rejected | `rejected`, with COA's reason |
| Needs fix | Device-only outbox state after a 409 or 422. The item is kept for the volunteer to correct |
| Failed (retrying) | Device-only outbox state while the sync retries with backoff |

## Versioning, claims and concurrency

- `version_number` increases monotonically per event and scope (`UK (event_id, scope_key, version_number)`).
- **Withhold and publish later (D59).** On T4, T5 and T10 of a final ranking the tabulator may untick **Publish after the release delay**. The version is Approved with `release_at` null: official, in the staff standings, never released. **Publish now** (`PublishResultAction`, ability `verification.approve`, through Submissions' `ScheduleReleaseAction`) sets `release_at` to the current time on an Approved or Locked final ranking with no `release_at` and no `published_at`, under the row lock, and writes the audit row `result.release_scheduled`. It is not a state transition and writes no `verification_decisions` row. A second call, a stale version number, a round result or any other state is refused (409, or 422 for a round). A withheld result cannot be withheld again once scheduled, and a published one is never unpublished. While a withheld revision waits, the public keeps the last published version.
- `events.official_version_id` points to the single final-ranking version used by standings. `rounds.official_version_id` does the same for a round. T4, T5 and T10 update them inside the transaction.
- `release_at` lives on the version: approval time plus the release delay (event override or edition default). The public page shows what was official at the time of the last release run ([14-public-ranking.md](14-public-ranking.md)).
- Every COA action and the volunteer edit carry `expected_version_number`. Judges send `revision` instead. A mismatch returns 409 `version-conflict` ([08-api.md](08-api.md)).
- A claim (`verification_claims`) is a soft lock that prevents double work. It expires after `verification.claim_minutes` (default 10) without action. A second COA member who acts at the same moment sees "already handled" and the current state (FR-VER-012).
- A race is decided under a row lock (ADR-42). Approve, correct, reject, waive photos, open and release claim take the lock of the result version first (`Subjects::lockedVersion`, which calls `ResultVersions::findForUpdate`), and the claim row with it (`Claims::findForUpdate`). Only then do they check the state, `expected_version_number` and who holds the claim. Two COA members who act at once queue on the row. The second one sees the state the first left, or the claim the first took, and gets 409. `expected_version_number` stays as the check the client sees.
- There is no bulk approve (FR-VER-013).
- Before approval, COA waits for the photos named by `photos_expected`, or records a photo waiver with a reason (`photo_waived`).

## Audit specification

| Field | Type | Note |
|---|---|---|
| `id` | bigint | Auto-increment |
| `edition_id` | FK, nullable | Scope. Null before an edition is resolved |
| `occurred_at` | timestamp, UTC | Server time |
| `actor_type`, `actor_id` | string, bigint | `user`, `judge` or `system` |
| `impersonator_id` | FK `users`, nullable | The real super admin behind an impersonated session, null otherwise (D109) |
| `action` | string | For example `result.approved`, `judge.unlocked`, `auth.denied` |
| `subject_type`, `subject_id` | string, bigint | Result version, event, judge, setting |
| `before`, `after` | json | Changed fields only |
| `reason` | text, nullable | Required for reject, correct, reopen, discard, unlock, disqualify, photo waiver, recording and removing a deduction, removing an addition (recording one stores its title), and finalizing a deliberation (the finalize note) |
| `ip`, `user_agent` | string | For staff and token requests |
| `prev_hash`, `hash` | char(64) | Stretch S-6, not built: the columns do not exist (OI-76). SHA-256 of `prev_hash` plus the canonical JSON of the row |

| ID | Rule |
|---|---|
| AUD-01 | A row is inserted in the same database transaction as the change it describes (FR-AUD-005) |
| AUD-02 | The application has no code path that updates or deletes audit rows (FR-AUD-001) |
| AUD-03 | Where the host allows separate database users, the application user gets `INSERT` and `SELECT` only on `audit_log` |
| AUD-04 | Every state change and every denied privileged attempt is audited: actor, action, subject, before, after, reason, IP, user agent |
| AUD-05 | Secrets, tokens, PINs and passwords are never written to the audit log or to any log |
| AUD-06 | Nightly `sems:audit:verify` walks the hash chain when S-6 is enabled and alerts JPG on a break. Not built (S-6, OI-76) |
| AUD-07 | COA can export the audit log for a date range as CSV (R2, FR-AUD-004) |
| AUD-08 | The audit viewer is filterable and visible to COA and JPG (FR-AUD-004). Since SEMS-80 (D210) SSG has a scoped viewer in the Organizer panel, read only: rows of the current edition whose subject is an event, round, session, result version or entry, deduction report, judging setup, slide, curtain, curtain schedule, standing, team, category or venue, plus the team, category, venue and slide rows that carry no edition. Never account, sign-in, token, impersonation, setting, release or backup rows, and any subject added later stays hidden until it is listed (`AuditLogEntryPolicy::SCOPED_SUBJECTS`, ability `viewScoped`). No IP address, user agent, edition filter or export. Since SEMS-81 (D216) a result version row shows to SSG only for `result.approved`, `result.corrected`, `result.locked`, `result.reopen_approved`, `result.published` and `result.release_scheduled`; a submission, claim, rejection, note or reopen request stays hidden |

**Audit under impersonation (D109).** Every row written while a super admin views SEMS as another account stores the target as actor and the super admin as `impersonator_id`. A row of the super admin's own account, or a system row, never carries it. Start writes `account.impersonation_started` (actor the super admin, subject the target user, after `{role}`) in a transaction before the session switches, so a failed audit write refuses the start. Return writes `account.impersonation_ended` (actor the super admin, subject the target). A forced end writes `account.impersonation_ended` with a reason: with the target as actor and the impersonator stamped when the target's password changed or the super admin cannot be restored on return, and with the super admin as actor when the super admin's own password changed meanwhile (the session is then signed out on return). On database sessions, revoking the target deletes the session row and writes no end row (OI-206). The audit viewer and the audit export show such an actor as `user #1 as user #7`.

Audit action catalogue. Names marked `*` were proposals in TB-2 and are now implemented. The code holds 93 actions (`app/Shared/Audit/AuditAction.php`, counted 2026-12-04) and this table lists the main ones. The full list is in [07-data-model.md](07-data-model.md).

| Group | Actions |
|---|---|
| Results | `result.submitted`, `result.opened`, `result.claim_expired`*, `result.approved`, `result.corrected`, `result.rejected`, `result.locked`, `result.reopened`, `result.reopen_approved`*, `result.reopen_discarded`*, `result.superseded`*, `result.photo_waived`* |
| Entries | `forfeit.reported`, `forfeit.confirmed`*, `entry.disqualified` |
| Judging | `judge.locked`, `judge.unlocked`, `judge.assignment_removed`*, `judge.scores_entered_by_coa`*, `judge.pin_reset`, `judge.lockout`, `segment.scores_entered_by_coa` (SEMS-77, subject `result_version`, the COA actor, the scores and the photo sha256, D183), `tiebreaker.opened` (SEMS-77, subject `round`, D187) |
| Auth | `auth.login_failed`*, `auth.lockout`, `auth.denied`, `account.created`*, `account.deactivated`*, `account.password_reset`, `account.impersonation_started`, `account.impersonation_ended` (D109) |
| Setup | `event.created`*, `event.updated`*, `event.rescheduled`, `points_table.updated`*, `settings.updated`*, `edition.updated`* |
| Standings and release | `standings.recomputed`*, `tie.decided`*, `release.run`* |
| Final deliberation | `deliberation.started`, `deduction.recorded`, `deduction.removed`, `deliberation.finalized` (D79). Since SEMS-79 the `deduction.*` and `deduction_report.*` rows of a category target add a `category_id` key; event payloads are unchanged (D207) |
| Additions | `addition.recorded` (subject `addition`, after: `team_id`, `event_id`, `awarded_on`, `place`, `points_tenths`, reason: the title) and `addition.removed` (before: the same keys and `active` true, after: `active` false, reason: the removal reason). A refusal writes `auth.denied` with the reason `standings.award` and subject `addition` (D87, D93) |
| Awards | `award.created` and `award.updated` (subject `award`, before and after: `event_id`, `title`, `points_tenths`), `award.archived` and `award.deleted` (before: the same keys). `award.winner_assigned` (subject `award_winner`, after: `award_id`, `event_id`, `team_id`, `winner_name`, `points_tenths`, `awarded_on`, reason: the award title) and `award.winner_removed` (before: `award_id`, `team_id`, `winner_name`, `awarded_on`, `addition_id`, `active` true, after: `active` false, reason: the removal reason). A refusal writes `auth.denied` with the reason `standings.manage_awards` (subject `award`) or `standings.assign_award_winner` (subject `award_winner`) (D142, D144) |
| Brackets | `bracket.generated` (subject `event`, before: the replaced generated rounds with `id`, `name` and `sides`, or none; after: `competition_format`, `seeding`, `third_place` and the new rounds) and `bracket.teams_swapped` (subject `event`, before and after: the two entry ids, after also the `round_ids` changed) and, since SEMS-78, `bracket.league_tie_settled` (subject `event`, after: the final's `round_id`, the `finalists` and the `tied` entry ids; the reason is COA's, 1 to 500 characters, D194; a refusal writes `auth.denied` with subject `event` and the reason `scoring.settle_league_tie`). A refusal writes `auth.denied` with subject `round`, no id, and the reason `scoring.manage_rounds` (D154) |
| Coverage (SEMS-81) | `publication_staff.created` and `publication_staff.updated` (subject `publication_staff`, before and after: `edition_id`, `name`, `role`, `is_active`; created has no before), `publication_staff.deactivated` and `publication_staff.reactivated` (the same keys). `coverage.assigned` and `coverage.unassigned` (subject `round`, one row per round changed, before and after: `staff_ids`). `editorial_status.changed` (subject `editorial_status` with the round id, before and after: `status` and `post_url`; a round with no row reads before as `pending`). No row is written when nothing changes. A refused write by any role but publication writes `auth.denied` with the ability (`publication.staff.manage` or `publication.coverage.manage`) as the reason (D224 to D227) |
| Local demo | `demo.purged`, written once by `sems:demo:purge` (D50) |

As built `auth.lockout` is a case of `AuditAction` (and in the catalogue test) but nothing writes it. A judge PIN lockout writes `judge.lockout`. A volunteer sign-in that hits the `sems-login` limiter is refused with no lockout audit row (OI-141).

## SEMS-82 changes (2026-12-05)

| Topic | Rule as built | Decision |
|---|---|---|
| Addition reports | A deduction report has a direction, `deduction` or `addition`. An addition report gives fixed points to one team in one scored event or the team total, with no round, category or segment. The direction cannot change. COA approves (records the addition at once, linked by `additions.deduction_report_id`), rejects with a reason or returns (removes the addition). An officer cannot decide their own report | D238 |
| Audit scope by actor | Organizer panel: rows whose actor is an organizer. Tabulator panel: rows whose actor is a tabulator, a volunteer or a judge. Admin: every row. System rows: admin only. Publication: none. The role is the actor's current role (OI-302); "View as" rows carry the admin (OI-303) | D240 |
| Append only in the database | Triggers on `audit_log` refuse UPDATE and DELETE. The runbook revokes the two grants | D251 |
| New audit actions | `rehearsal.copied`, `push.subscribed`, `push.unsubscribed`, `document.uploaded`, `document.updated`, `document.deleted`, `help_ticket.opened`, `help_ticket.answered`, `help_ticket.closed`; subjects `push_subscription`, `document`, `help_ticket` | D241, D242, D247, D249 |
| Queue age band | Red only past `verification.sla_minutes`, with the overdue alert; 30:00 is amber | D257 |
