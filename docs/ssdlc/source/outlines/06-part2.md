# Interaction viewpoint

This viewpoint shows how the parts of SEMS talk to each other at run time for the five paths that matter most on event day. Each path is drawn as a sequence diagram from the code, not only from the docs, and each diagram is followed by a walkthrough that names the classes involved, the order of the steps, what happens inside one database transaction, and what the caller sees when something goes wrong.

All five paths share three habits. First, a write is one `DB::transaction` that holds the change, its audit row and, for COA actions, its verification decision row. Second, domain events implement `ShouldDispatchAfterCommit`, so nothing is announced before the data is safe. Third, the panel and the API call the same Action class, so a rule lives in exactly one place.

Table: The five interaction paths in this viewpoint {id=interaction-paths widths=6,30,34,30}
| Path | What it covers | Entry point | Main Action |
|---|---|---|---|
| a | Volunteer submit with the offline outbox and idempotency | Volunteer PWA, `POST /api/v1/volunteer/events/{event}/results` | `SubmitResultAction` |
| b | COA claim, verify and approve, reject, correct | COA panel, review page | `OpenResultAction`, `ApproveResultAction`, `RejectResultAction`, `CorrectResultAction` |
| c | Judge PIN login, scoring, lock and tabulation | Judge PWA, `/api/v1/auth/judge/login` and `/api/v1/judge/rounds/*` | `LoginJudgeAction`, `SaveJudgeScoresAction`, `LockRoundAction`, `TabulateRoundAction` |
| d | Release command to the public snapshot after the release delay | Scheduler, `sems:release-due` every minute | `ReleaseDueAction` |
| e | Department identity republish (D52) | SSG panel, department or category form | `SaveDepartmentAction`, `RepublishSnapshotAction` |

## Volunteer submit with the offline outbox and idempotency

A volunteer can enter a result with no signal at all. The result waits on the phone and is sent when the connection comes back, and the server makes sure that sending it twice never creates two results.

![06-b-seq-volunteer-submit](A volunteer result travels from the phone's outbox through the idempotency middleware to SubmitResultAction, and a retry with the same key gets the stored answer back.)

### On the device

1. The volunteer fills in the result form. The app writes an outbox item to IndexedDB through Dexie (database `sems-volunteer`, table `outbox`) with a fresh UUID v4, `kind: result`, the event id, the payload and `state: queued`. The same UUID becomes the `Idempotency-Key` header and the `client_uuid` field.
2. Each photo is a separate outbox item of kind `attachment`. Its blob is kept in the `blobs` table and its `dependsOn` holds the UUID of the result item, so a photo is never sent before its result.
3. The status screen shows "Queued" until the server accepts the item.

### The sync engine

The sync engine in `@sems/offline-queue` runs on these triggers: the app opens, the browser fires `online`, the tab becomes visible, a 30 second timer while the tab is visible, the volunteer taps Sync now, and a wake-up at the next retry time. Background Sync is not registered, because Safari and Firefox do not support it.

- One run per owner at a time, guarded by the Web Locks API (lock name `sems-sync:{owner}`), so two tabs never send the same queue.
- `planNext` picks the next item: oldest first inside each event, a child only after its parent is `sent`, and a `judge_lock` never before a `judge_scores` item of the same event that needs a fix. An item whose parent has disappeared becomes `needs_fix`.
- A run sends at most 500 items.
- Items are bound to their owner (`volunteer:{userId}`). Another person signing in on the same phone sees an empty queue.

### On the server

1. The request passes the `api` middleware group, Sanctum and the `sems-api-write` limiter (60 a minute per token hash), then `EnforceIdempotency`.
2. `EnforceIdempotency` refuses a missing or malformed key with 422 `validation-failed`. It takes a cache lock named after the key for 30 seconds and waits at most 5 seconds for it. A duplicate that is still running elsewhere gets 409 `version-conflict` with `retryable: true`.
3. If a stored key exists and has not expired, the middleware compares the actor, the route name and a SHA-256 fingerprint of the route, its parameters and the canonical input (files are hashed by content). A match returns the stored body with status 200 and the header `Idempotency-Replayed: true`. A mismatch is 422 `idempotency-key-reused`.
4. With no stored key, the controller builds `NewResultData` and calls `SubmitResultAction`.
5. `SubmitResultAction` authorises the actor (ability `submissions.submit`, audited as `auth.denied` on refusal), returns the existing version when the same user sends the same `client_uuid` with the same content, and then runs the preconditions in this order: assigned to the event (404), the event is scored (422), the event is not locked and the edition is not closed (409, `retryable: false`), the round belongs to the event (422), the event or round is not judged (403), and the content is valid (422).
6. Inside one transaction it reads the versions of the scope that keep it taken (Submitted, Under review, Approved, Locked, Reopened) with `lockForUpdate`. If one exists the request is refused with 409 `version-conflict` and the `current` version number and state. The system actor of a judging tabulation is the one exception, described in path c.
7. It writes the new `result_versions` row in state Submitted with `submitted_at` from the injected `Clock`, its `result_entries` rows and a `result.submitted` audit row, and dispatches `ResultSubmitted`, which is delivered after the commit.
8. A unique key violation caused by a race is caught after the transaction: the Action looks for a replay first, then answers 409 with the version that won.
9. Back in the middleware, only a successful JSON response is stored in `idempotency_keys` with its status, body and an expiry seven days later. A failed request can therefore be retried with the same key.

### Back on the device

The sync engine classifies the answer with `classifyFailure`.

Table: How the sync engine treats each server answer {id=sync-answers widths=28,30,42}
| Answer | Outbox state | What the volunteer sees |
|---|---|---|
| 201, or 200 with `Idempotency-Replayed` | `sent`, response kept, blob removed | Sent |
| No connection, 408, 425, 429, any 5xx | `failed` with `nextAttemptAt` | Failed (retrying). Backoff 2, 5, 15, 30, 60 seconds, plus or minus 20 percent, and a `Retry-After` honoured up to 900 seconds |
| 401 | Back to `queued`, queue paused | Asked to sign in again. Keys stay valid and the queue resumes after sign-in |
| 403, 404, 409, 413, 415, 422 | `needs_fix` with the server's reason and field errors | Needs fix. The volunteer corrects or discards the item |

### The edit inside the window

A volunteer edit is a `PUT /volunteer/results/{version}` with `expected_version_number`. `EditResultAction` locks the source row and checks, in this order, that the number still matches, that the source is still Submitted, and that the edit window (`submissions.edit_window_minutes`, default 10, assumed as A3 and OI-14) has not closed. The edit never updates the submitted row: it inserts a new Submitted version and moves the old one to Superseded (transition T13). A changed number or state is 409 with `current`. A closed window is 403 with the detail `edit-window-closed`.

Sources: `app/Features/Submissions/Actions/SubmitResultAction.php`, `EditResultAction.php`, `Api/Middleware/EnforceIdempotency.php`, `Support/ScopeStatus.php`, `frontend/packages/offline-queue/src/sync-engine.ts`, `sync-plan.ts`, `classify.ts`, `backoff.ts`; docs 08 (API-08, API-09), 12 (OFF-01 to OFF-12), ADR-38.

## COA claim, verify and approve, reject and correct

Only COA moves a result past Submitted. The COA review page in the Filament panel calls the Verification Actions, and those Actions call the public Actions of Submissions, Events, Scoring and Standings inside their own transaction (ADR-31).

![06-b-seq-coa-verify](A COA member opens a result to claim it, then approves, rejects or corrects it, and every step takes the row lock of the version before it decides.)

### Claim

1. The member opens a result from the queue. `OpenResultAction` authorises the member (ability `verification.open`), starts a transaction and reads the version with `Subjects::lockedVersion`, which calls `ResultVersions::findForUpdate` (`SELECT ... FOR UPDATE`).
2. If the version is already Under review and its claim is still active, a claim held by someone else is refused with `ClaimHeldException` (409). A claim held by the same member is simply returned. An expired claim is released first by the system.
3. `ConcurrencyGuard` checks the `expected_version_number` and the state. `TransitionResultVersionAction` moves the row from Submitted to Under review and writes the `result.opened` audit row.
4. `Claims::issue` writes a `verification_claims` row that expires after `verification.claim_minutes` (default 10), and `DecisionRecorder` writes the decision `opened`.
5. After the commit `ResultOpenedForReview` reaches Notifications, which tells COA, TVP and the volunteer.

A claim is a soft lock against double work. The scheduler runs `sems:verification:expire-claims` every minute; `ExpireClaimsAction` returns expired claims to Submitted (decision `claim_expired`, audit `result.claim_expired`) in batches of 100. A member can also release a claim by hand (`ReleaseClaimAction`).

### Approve

1. `ApproveResultAction` locks the version, checks the number and that the state is Under review, checks that the claim is free or held by this member (`Claims::ensureAvailableTo`, which locks the claim row too), and checks the photos (`PhotoGuard`): every photo named by `photos_expected` has arrived, or a `photo_waived` decision exists.
2. `ReleaseAt` computes `release_at` as now plus the event's `release_delay_override`, or the edition's `release_delay_minutes` (default 120).
3. `TransitionResultVersionAction` sets the state Approved, `approved_at` and `release_at`, and writes `result.approved`.
4. `OfficialScope::adopt` moves the official pointer: `SetOfficialVersionAction` in Events for a final ranking, or `SetOfficialRoundVersionAction` in Scoring for a round. For a final ranking it then calls `RecomputeStandingsAction` for the official and projected views. A recompute whose inputs hash has not changed writes no new snapshot row.
5. The claim is dropped and the decision `approved` is recorded. After the commit `ResultApproved` carries the release time to Notifications.

Approving a Reopened revision (T10) goes through the same Action. It skips the claim check, records `reopen_approved`, supersedes the previous official version (T12) and moves the pointer to the revision.

### Reject

`RejectResultAction` needs a reason of at least 10 characters and works from Submitted or Under review. It moves the row to Rejected, drops the claim, records `rejected` with the reason and dispatches `ResultRejected`, which tells the volunteer the reason. The volunteer's next submission is a new version (T7 and T1 in one step on the server), because a Rejected row no longer holds the scope.

### Correct and approve

`CorrectResultAction` needs a reason of at least 10 characters, works only from Under review, and refuses a correction that changes nothing.

1. `CreateRevisionAction` in Submissions locks the source, validates the corrected entries and inserts a new row in state Approved with `corrected = true`, `approved_at` and `release_at`. The source row becomes Superseded. The audit row `result.corrected` holds the old entries in `before`.
2. The pointer moves to the new row and the standings are recomputed, as for an approval.
3. A pending forfeit report whose entry the correction turns into a forfeit is confirmed through `ResolveForfeitReportAction`. A new disqualification writes its own audit row.
4. Decisions `corrected_approved`, and where they apply `forfeit_confirmed` and `disqualified`, go on the new row, and `superseded` on the old row. `ResultCorrected` carries up to five changed lines and the reason to the volunteer.

### When two members act at once

The second member's request waits on the row lock. When it gets the row, the state or the claim has changed, so it fails with 409 `version-conflict` or `ClaimHeldException`. The panel turns either into a warning titled "Already handled" that names the current state, and the page shows that state. `ClaimRaceTest` proves the case where a rival takes the claim between the first read and the lock (ADR-42). There is no bulk approve (FR-VER-013).

Sources: `app/Features/Verification/Actions/*`, `Support/Subjects.php`, `Claims.php`, `ConcurrencyGuard.php`, `PhotoGuard.php`, `ReleaseAt.php`, `OfficialScope.php`, `OfficialPointer.php`, `Filament/Support/ActionFeedback.php`, `app/Features/Submissions/Actions/CreateRevisionAction.php`; docs 11, ADR-42.

## Judge PIN login, score, lock and tabulate

Judges are records, not accounts. A judge signs in with a handle and a six-digit PIN for one event, scores blind, locks the round, and the last lock of the round turns the scores into a result for COA.

![06-b-seq-judge](A judge logs in with a handle and PIN, saves draft scores, locks the round, and the last lock tabulates the round into a Submitted result in the same transaction.)

### Login

1. `POST /api/v1/auth/judge/login` passes the `sems-login` limiter (5 a minute per address and per handle) and calls `LoginJudgeAction`.
2. The handle is upper-cased. For a known handle the Action locks the `judges` row, refuses a handle that is locked out, then checks the PIN with the framework hasher against each active seat (`judge_assignments` without `removed_at`). A PIN whose event has already ended matches nothing.
3. A match resets the counter and issues a Sanctum token with the single ability `judge:event:{id}`. The response carries the token, its expiry and the `assignment_id` the app needs for its private channel. The expiry is six hours after the end of the event's last session, worked out in Asia/Manila and stored in UTC (D42).
4. A miss increments `failed_attempts` and writes `auth.login_failed`. The fifth miss in a row sets `locked_until` 15 minutes ahead and writes `judge.lockout`. For an unknown handle the same count lives in the cache under a hash of the handle for 30 days, and the PIN is still hashed once, so a real and an unknown handle answer alike: 401 for a miss, 429 with `Retry-After` for a lockout (ADR-29).

### Score

The judge app drafts scores on the device and saves them to the outbox as one coalesced `judge_scores` item per round after an 800 millisecond pause.

1. `PUT /judge/rounds/{round}/scores` passes `EnsureJudgeToken`, which checks that the token's ability matches the round's event. A round outside that event is 404.
2. `SaveJudgeScoresAction` locks the judging setup and the seat, refuses a setup that is not ready, and compares the request's `revision` with the server's current revision. A locked round, or a revision older than the server's, is 409 `round-locked`. A revision ahead of the server's is 422.
3. `ScoreValidator` checks each value against the scale (minimum, maximum, step) and the round's entries. `ScoreStore` upserts the draft rows of the current revision.
4. The answer holds the judge's own scores only.

### Lock and tabulate

1. `POST /judge/rounds/{round}/lock` runs `LockRoundAction`. A round already locked at this revision returns the same lock, so a retry is harmless.
2. The Action counts the judge's scores for every entry and criterion. A missing score is 422. It then inserts the `judge_round_locks` row and writes `judge.locked`.
3. It dispatches `JudgeRoundLocked` with the locked and active judge counts, then calls `RoundTabulator::tabulateIfComplete`. Nothing more happens until every active judge has locked.
4. When the round is complete, `TabulateRoundAction` runs as the system actor in a nested transaction. It refuses a method that is `unset` or not built (only `average` is), and in that case returns `TabulationBlocked` without throwing, so the lock still commits and SSG and COA are told (JR-05).
5. `TabulationInputs` loads the latest locked revision of each active judge and an inputs hash. A tabulation with the same hash already stored is reused.
6. `TabulateAverage` computes the totals and ranks in integers (see the Algorithm viewpoint), and `TabulateRoundAction` calls `SubmitResultAction` with the system actor. `RoundScope::resultRoundId` decides the scope: a null `round_id` (the final ranking) when the round is the event's only judged round, or the last judged round under `last_round_only`, and the round id otherwise.
7. The tabulation row stores the method, inputs hash, output and the new version id. `RoundTabulated` is dispatched after the commit.
8. The judge app receives `locked`, `revision` and `locked_at` only. It never receives ranks, totals or other judges' progress.

### Unlock and re-tabulation

COA unlocks a judge's round with a reason (`UnlockJudgeRoundAction`), directly or by answering an SSG unlock request (`AnswerUnlockRequestAction`). The lock row gets `unlocked_at`, `unlocked_by` and `unlock_reason` once, the locked scores are copied to `revision + 1`, and `JudgeUnlocked` tells the judge. When the judge locks again, the new tabulation reaches `SubmitResultAction` as the system actor, which may replace exactly one version that is still Submitted or Under review (T13 or T14).

The code refuses the unlock once any version of that scope is Approved, Locked or Reopened (`OfficialResultGuard`). Doc 10 says COA "reopens the round first (T9)" in that case; in the code a reopen is a COA revision of the entries, and the judge cannot be unlocked while it is open.

Sources: `app/Features/Judging/Actions/LoginJudgeAction.php`, `SaveJudgeScoresAction.php`, `LockRoundAction.php`, `TabulateRoundAction.php`, `UnlockJudgeRoundAction.php`, `Support/RoundTabulator.php`, `Support/OfficialResultGuard.php`, `app/Features/Scoring/Support/RoundScope.php`; docs 08, 10, D32, D42, ADR-29.

## Release command to the public snapshot

The public page never shows a number that has not been released. Release is a minute scheduler entry, not a delayed queue job (ADR-18), so a restart or a cache loss cannot lose a pending release.

![06-b-seq-release](Every minute the release command publishes the due final rankings in one transaction, writes the snapshot file after the commit, and browsers pick up the new version through nginx with an ETag.)

### What runs every minute

1. `routes/console.php` schedules `sems:release-due` every minute with `withoutOverlapping`. `ReleaseDueCommand` runs `ReleaseDueAction` as the system actor (ability `publicranking.release`).
2. With no active real edition, `FinalizeClosedEditionAction` runs instead. When the newest snapshot belongs to a closed real edition that is not yet final, it stores one more version with `final: true` (reason `edition_closed`).
3. `ReleasableResults::dueVersionIds` finds the official final rankings (Approved or Locked, `round_id` null) of the active real edition with `release_at` at or before now and no `published_at` (PUB-01).
4. With nothing due, `RewriteSnapshotFileAction` compares the newest `published_snapshots` row with the file (edition id, version and `generated_at`) and rewrites a stale or missing file (`snapshot_file_rewritten`), or removes a file that belongs to another edition (`snapshot_file_removed`).

### The release transaction

1. `MarkVersionsPublishedAction` (Submissions) locks the due rows again, re-checks every condition, sets `published_at` and writes `result.published` for each.
2. `RecomputeStandingsAction` computes the released view from published versions only and stores a `standing_snapshots` row.
3. `SnapshotPublisher` reads the edition's highest snapshot version with `lockForUpdate`, builds the public document with the pure `SnapshotBuilder`, stores it as `published_snapshots` version n + 1 and writes a `release.run` audit row with the number of versions released.
4. The transaction commits.

### After the commit

1. `SnapshotDelivery` writes `storage/app/board/standings.json` through `SnapshotFile`: a temporary file in the same folder opened with mode `x`, `fflush` and `fsync`, `chmod 0644`, then an atomic `rename`. The write refuses a document whose `version` is not the version being written.
2. Only when at least one version was released does it dispatch `ReleaseCompleted`, which Notifications and Health listen to. A repair, a final snapshot or a republish sends nothing.
3. If the write fails, the command prints the error and exits with failure. The data is committed, so the next run rewrites the file. In that case no `ReleaseCompleted` is sent for the release (a known limitation in doc 14).

### What the viewer sees

The public page polls `/board/standings.json` every 30 seconds, plus or minus 10 percent, with `If-None-Match` and no credentials. nginx serves the file from disk with `Cache-Control: public, max-age=15, stale-while-revalidate=60` and its own ETag, built from the file's modification time and size, and answers 304 when nothing changed. When Laravel answers, it sends the ETag `"v{version}-{first 12 hex characters of the SHA-256 of the body}"`. If the file is missing nginx passes the request to Laravel, which serves the file only when its `edition.id` is the current public edition's, else the newest `published_snapshots` row, else 404.

The worst case from `release_at` to a viewer is 60 seconds of scheduler tick plus 15 seconds of nginx cache plus 30 seconds of poll, 105 seconds in total, against the 120 second criterion of D29. The load test that would measure it has not run.

Sources: `app/Features/PublicRanking/Actions/ReleaseDueAction.php`, `Support/SnapshotPublisher.php`, `Support/SnapshotDelivery.php`, `Support/SnapshotFile.php`, `Console/ReleaseDueCommand.php`, `routes/console.php`, `resources/js/components/public/useSnapshotPolling.ts`; docs 14 (PUB-01 to PUB-08), D29, ADR-18, ADR-39.

## Department identity republish (D52)

When SSG changes a department's colour or name, the staff standings and the public page show the new identity at once, without releasing any result and without moving any number.

![06-b-seq-republish](A department save recomputes the staff standings and republishes the last released snapshot with only the identity refreshed, all in the save's transaction, and writes the file after the commit.)

### The save and the follow-up

1. The SSG department form calls `SaveDepartmentAction`. It authorises the officer, starts a transaction, locks the department row, fills `code`, `name`, `team_name` and the three colour columns, and returns at once if nothing changed.
2. It saves the row and writes a `directory.updated` audit row with the changed fields.
3. For an existing department (not a new one) it calls the Directory contract `DirectoryChangeFollowUp::afterDepartmentChange()`. Directory binds a null default (`NoDirectoryFollowUp`); PublicRanking rebinds it to `RefreshAfterDirectoryChange` along the approved edge PublicRanking to Directory (FEA-11). A category rename takes the same path through `afterCategoryChange()`.

### The recompute

`RefreshAfterDirectoryChange` loops over every edition. For each one that is not closed and already has official or projected standings it calls `RecomputeStandingsAction` as the system actor. The department identity and the category names are part of the inputs hash, so these recomputes write new `standing_snapshots` rows with `standings.recomputed` audit rows.

### The republish

`RepublishSnapshotAction` runs as the system actor with the reason `department_identity_changed` or `category_name_changed`.

1. It acts only on the active real edition. With none, or with no published snapshot or no released standings yet, it writes nothing. A rehearsal edition never publishes, and a closed edition is never touched.
2. It reads the newest published version, then reads the highest version again under `lockForUpdate`. If they differ, a release committed in between, and it throws `SnapshotConflictException` ("The public ranking was released while saving. Nothing was saved, try again."). A unique key violation on the version is turned into the same exception.
3. The pure engine `RefreshDirectoryIdentity` copies the last released standings and replaces only the department code, name, team name and colours on each row and in the recent results, and the category name of each recent result. Points, overall scores, ranks, medals, ties, counted events and corrections stay exactly as released, so a tie-break change or tie decision made after the last release cannot reach the public page early.
4. `SnapshotPublisher` stores version n + 1 with a new `generated_at` and writes `release.run` with `versions_released` 0 and the reason.
5. The whole save is one commit. A failure in the recompute or the republish rolls the department save back, and the panel shows the problem.
6. After the commit, a `database->afterCommit` callback writes the file on the same atomic path as a release. It dispatches no `ReleaseCompleted`, so there is no "Public release done" notification, no broadcast and no change to Health's last release time. A failed file write is reported to the exception handler, the save stays, and the next `sems:release-due` run repairs the file.

The public page picks up the new version through its normal 30 second poll. Its "+points" flags and rank arrows compare department codes and points, so a colour or name change shows without a flag or a replay of the race animation.

Two races are known and untested, because SQLite cannot reproduce them (drift 47). A release that computed its released standings before the department save committed can publish the next version with the old identity, until the next release or department save. A release that commits between the republish's two reads makes SSG save again.

Sources: `app/Features/Directory/Actions/SaveDepartmentAction.php`, `Contracts/DirectoryChangeFollowUp.php`, `app/Features/PublicRanking/Support/RefreshAfterDirectoryChange.php`, `Actions/RepublishSnapshotAction.php`, `Actions/Engines/RefreshDirectoryIdentity.php`; docs 14, D52, `CLAUDE.md` drift 47.

[[pagebreak]]

# State dynamics viewpoint

SEMS has one central state machine, the lifecycle of a result version, and seven smaller ones around it. This viewpoint states each of them as the code enforces it: which states exist, which transitions are allowed, who may trigger them, what must be true first, and which audit action records them.

## Result version lifecycle

A result version is an immutable record of the ranks and statuses of one scope: the final ranking of an event (`round_id` null) or one of its rounds. Its content never changes once it leaves Draft. Only the lifecycle columns move: `state`, `submitted_at`, `approved_at`, `release_at`, `published_at` and `locked_at` (D26). Some transitions do not change a row at all but insert a new one, marked "new row" in the figure and the table.

![06-b-result-states](The result version lifecycle with its nine states and transitions T1 to T14, where Approved and Locked are official and Superseded and Discarded are history.)

### States

Table: States of a result version {id=version-states widths=18,46,36}
| State | Meaning | Counts in standings |
|---|---|---|
| Draft | Lives on the device. The server creates a version only at submit, directly in Submitted, so the server never stores a Draft today | No |
| Submitted | Waiting in the COA queue | Projected view only |
| Under review | A COA member holds a claim for 10 minutes | Projected view only |
| Rejected | Sent back with a reason. Frees the scope for a new version | No |
| Approved | Official. May carry `corrected = true` | Official view, and released view once published |
| Locked | Official and final for the event | Same as Approved |
| Reopened | A COA revision of an official version. The previous version stays official until the revision is approved | No |
| Superseded | History, replaced by a newer version | No |
| Discarded | History, a reopen that COA cancelled | No |

`VersionState` gives the groups used across the code: `isOfficial()` is Approved or Locked, `isAwaitingReview()` is Submitted or Under review, `isHistory()` is Superseded or Discarded. `ScopeStatus::blockingStates()` lists the states that keep a scope taken against a new submission: Submitted, Under review, Approved, Locked and Reopened.

### Transitions

The table below follows doc 11 and was checked against `VersionTransition::allowedFrom()`, the Verification Actions and `CreateRevisionAction`. Every guard runs inside the Action after the policy check, in one transaction. Open, approve, reject, correct, release and waive take the row lock of the version before they decide (ADR-42). Reopen and discard read the version without a lock, and the Submissions Action they call takes the lock and checks the number again. Every Action except the event lock checks the client's `expected_version_number`; the event lock passes the number it has just read.

Table: Result version transitions T1 to T14 {id=transitions widths=5,13,11,30,15,13,13}
| T | From to | Actor | Guard | Audit action | Decision row | Code |
|---|---|---|---|---|---|---|
| T1 | Draft to Submitted | Volunteer, or system for a tabulation | Assigned, event scored, not locked, edition open, content valid, no other version holds the scope (the system may replace one awaiting review) | `result.submitted` | None | `SubmitResultAction` |
| T2 | Submitted to Under review | COA | No active claim of another member | `result.opened` | `opened` | `OpenResultAction` |
| T3 | Under review to Submitted | COA claimant, or system on expiry | Claim expired or released by its holder | `result.claim_expired` | `claim_expired` | `ReleaseClaimAction`, `ExpireClaimsAction` |
| T4 | Under review to Approved | COA | Claim free or own; photos arrived or waived | `result.approved` | `approved` | `ApproveResultAction` |
| T5 | Under review to Approved, new row | COA | Reason of 10 or more characters; entries changed; photos arrived or waived | `result.corrected` on the new row, `result.superseded` on the old | `corrected_approved`, `superseded` | `CorrectResultAction` |
| T6 | Submitted or Under review to Rejected | COA | Reason of 10 or more characters; claim free or own | `result.rejected` | `rejected` | `RejectResultAction` |
| T7 | Rejected to Draft, new row | Volunteer | Assigned to the event. Happens together with T1 on the server | `result.submitted` | None | `SubmitResultAction` |
| T8 | Approved to Locked | COA | Final ranking and every non-feeding round have an official version and no newer waiting version (`LockReadiness`) | `result.locked` | `locked` | `LockEventAction` |
| T9 | Approved or Locked to Reopened, new row | COA | Justification of 20 or more characters; no other Reopened version in the scope | `result.reopened` | `reopened` | `ReopenResultAction` |
| T10 | Reopened to Approved | COA | Photos arrived or waived | `result.reopen_approved` | `reopen_approved` | `ApproveResultAction` |
| T11 | Reopened to Discarded | COA | Reason given | `result.reopen_discarded` | `reopen_discarded` | `DiscardReopenAction` |
| T12 | Approved or Locked to Superseded | System, inside T5 or T10 | A newer version of the scope reached Approved | `result.superseded` | `superseded` | `PreviousOfficial`, `VersionSuperseder` |
| T13 | Submitted to Superseded | System, on a volunteer edit or a re-tabulation | Same owner, inside the edit window, number matches; or a re-tabulation after an unlock | `result.superseded` | `superseded` (written after commit, see below) | `EditResultAction`, `SubmitResultAction` |
| T14 | Under review to Superseded | System, on a re-tabulation | A judged round re-tabulated after a COA unlock and re-lock | `result.superseded` | `superseded` (written after commit, see below) | `SubmitResultAction` |

Notes on the table:

- Every refusal of a privileged transition by the wrong role is 403 and writes `auth.denied`. Only `coa_member` may perform T2 to T6 and T8 to T11.
- T4 also sets `approved_at` and `release_at`, moves `events.official_version_id` or `rounds.official_version_id`, and recomputes the standings when the scope is the final ranking. T5 and T10 do the same.
- T8 locks every Approved official version of the event in one go, then sets `events.locked_at` through `MarkEventLockedAction`. A lock does not change the official versions, so it recomputes nothing.
- T9 inserts a new Reopened row with `reopened_from_id`, carrying the entries COA sends, or a copy of the official entries when none are sent. Reopening a Locked version clears `events.locked_at`; discarding that reopen (T11) sets it again.
- For T13 and T14 the `superseded` decision row and the deletion of a claim are written by the queued listener `ReleaseClaimOnSupersede` (`RecordSupersededAction`) after the commit of the new version. The audit row is written in the transaction. Doc 07 and doc 11 say the decision row is paired with the change in the same transaction, so this is a difference between docs and code.
- Versions in Draft, Reopened and Discarded are never listed in the volunteer history.

### Volunteer-facing status

The PWA shows a status built from the server state and the device outbox. Queued, Needs fix and Failed (retrying) exist only on the device.

Table: Status shown in the volunteer app {id=volunteer-status widths=26,74}
| Status | Source |
|---|---|
| Queued | Outbox item not yet sent |
| Failed (retrying) | Outbox item in `failed`, waiting for its next attempt |
| Needs fix | Outbox item in `needs_fix` after a 403, 404, 409, 413, 415 or 422 |
| Sent | Server state Submitted |
| Under review | Server state Under review |
| Approved, or Corrected | Server state Approved or Locked, with `corrected = true` read as Corrected |
| Rejected | Server state Rejected, with COA's reason |

## Event result stage

Staff see a stage per event that is derived from version states and session times. It is not a column.

Table: Event stages shown to staff {id=event-stages widths=20,80}
| Stage | Derived from |
|---|---|
| Scheduled | Event and sessions exist |
| Awaiting result | The last session ended, or started when it has no end time (D33), and no version exists in scope |
| Submitted | A version in Submitted |
| Under review | A version in Under review with a claim |
| Approved | An Approved version whose `release_at` is in the future |
| Published | `published_at` set |
| Locked | Locked |

## Edition lifecycle

An edition has a kind (`real` or `rehearsal`) and a status (`draft`, `active`, `closed`).

Table: Edition status transitions {id=edition-states widths=20,16,40,24}
| Transition | Actor | Guard | Audit |
|---|---|---|---|
| Create, status Draft | SSG or JPG | Valid dates and name | `edition.updated` |
| To Active | SSG or JPG (`ActivateEditionAction`) | For a real edition, no other active real edition. The stored generated column `active_real_slot` with a unique key enforces it in the database; a lost race is 409 `ActiveEditionExistsException` | `edition.updated`, reason `activated` |
| To Closed | SSG or JPG (`CloseEditionAction`) | For a real edition, no official final ranking waits for release (D46, 409 `ResultsWaitingForReleaseException`) | `edition.updated`, reason `closed` |
| Rehearsal reset | JPG through `sems:rehearsal:reset` | Rehearsal kind only (D40) | `rehearsal.reset` |

Both Actions lock the edition row and are idempotent: activating an active edition or closing a closed one changes nothing.

`ActivateEditionAction` has no guard on the starting status, and the SSG panel shows the Activate button for every edition that is not active, including a closed one. A closed edition can therefore be activated again. No doc describes that transition; PUB-05 says that after a close no new release runs. Whether it is allowed is not decided yet (OI-126, SSG and COA).

The overall scoring method of an edition has its own small lock (D51, assumed as A20): `SaveOverallScoringAction` accepts a change only while no event of the edition has an approved final ranking. After that every save is 403 `OverallScoringLockedException`, audited `auth.denied`, and nothing unlocks it (OI-100, SSG and COA).

## Event locks

An event moves through three lock levels as results arrive (D44). They are guards in the Events Actions, not a status column.

Table: Event lock levels {id=event-locks widths=30,46,24}
| When | What is locked | Refusal |
|---|---|---|
| Any result version or forfeit report exists | `is_judged`, the kind of a round, adding, restoring, relabelling or removing an entry, deleting the event | 422 `EventHasResultsException` |
| The final ranking is approved (`official_version_id` set) or the event is locked | Scoring format, `is_scored`, `is_judged`, tie and forfeit policies, round rule, the points table, the entries; deleting a session | 403 `PointsTableLockedException`, 422 for a session |
| Locked (`events.locked_at`) | New submissions | 409, `retryable: false` |

A reopen of a locked result clears `locked_at` but keeps the official pointer, so the points table stays locked through a reopen. FR-EVT-019 says a reopen unlocks it; nothing in the code does (OI-86, SSG and COA).

## Verification claim

A claim row exists only while a version is Under review. It is created by T2, deleted by T3, T4, T5, T6 or T14, and refreshed when the same member reopens an expired claim. It has no history of its own; the decisions table records each step.

## Judge round lock and score revisions

For each judge seat and round, scores move through numbered revisions.

Table: Judge round lock states {id=judge-lock-states widths=24,40,36}
| State | How it is entered | What is allowed |
|---|---|---|
| Drafting revision r | First score saved (r = 1), or after a COA unlock | The judge upserts scores of revision r. Older revisions are refused with 409 `round-locked` |
| Locked at revision r | The judge locks with every entry and criterion scored. Audit `judge.locked` | Nothing. The model refuses an update or delete of a score whose revision has a lock row |
| Unlocked | COA unlocks with a reason. The lock row gets `unlocked_at`, `unlocked_by` and `unlock_reason` once. Audit `judge.unlocked`. Scores copied to r + 1 | The judge drafts revision r + 1 |

Tabulation always uses the latest locked revision of each active judge (JR-03).

## Forfeit report and unlock request

Both are small one-step machines with a single mutable column.

Table: Forfeit report and unlock request states {id=small-states widths=22,30,48}
| Record | States | Rule |
|---|---|---|
| Forfeit report | `reported` to `confirmed` or `dismissed` | `ResolveForfeitReportAction` locks the row and refuses a second answer with 409. Audit `forfeit.confirmed` or `forfeit.dismissed`. A correction that turns the entry into a forfeit confirms the report automatically. A report COA never resolves stays `reported` (OI-82, SSG and COA) |
| Unlock request | `pending` to `approved` or `declined` | `AnswerUnlockRequestAction` locks the row, refuses an answered request, and on approval runs `UnlockJudgeRoundAction` in the same transaction. Audit `judge.unlock_request_answered` |

## Outbox item on the device

Table: Outbox item states in the PWAs {id=outbox-states widths=18,82}
| State | Meaning and next step |
|---|---|
| `queued` | Waiting to be sent. Also the state after a 401, with the queue paused |
| `sending` | Claimed by the running sync. Holds its event's line so later items of that event wait |
| `sent` | Accepted. The server response is kept and the photo blob is removed |
| `failed` | A retryable failure. `nextAttemptAt` holds the next try |
| `needs_fix` | A refusal the owner must correct or discard |

Sources: `app/Features/Submissions/Enums/VersionState.php`, `VersionTransition.php`, `Support/ScopeStatus.php`, `app/Features/Verification/Actions/*`, `Support/LockReadiness.php`, `Listeners/ReleaseClaimOnSupersede.php`, `app/Features/Editions/Actions/ActivateEditionAction.php`, `CloseEditionAction.php`, `app/Features/Judging/Actions/UnlockJudgeRoundAction.php`, `AnswerUnlockRequestAction.php`, `app/Features/Submissions/Actions/ResolveForfeitReportAction.php`, `frontend/packages/offline-queue/src/types.ts`; docs 07, 09, 10, 11, D26, D44, D46.

[[pagebreak]]
# Algorithm viewpoint

The numbers SEMS shows come from five of the seven pure engines. They take plain data and return plain data, and they use no database, no clock and no randomness, so the same inputs always give the same output and the same `inputs_hash`. This viewpoint states what each engine computes, in which units, and with which rounding, and reproduces the worked examples EX-A to EX-I of doc 09.

No real point values exist yet. SSG has not entered the points tables (D13, OI-07, SSG), and every number in this section is illustrative.

Table: The pure engines {id=engines widths=24,16,60}
| Engine | Feature | Job |
|---|---|---|
| `ValidateRanking` | Scoring | Checks that a submitted ranking is a valid standard competition ranking |
| `ComputeEventPoints` | Scoring | Turns one final ranking into points per entry |
| `ComputeStandings` | Standings | Adds event points into department standings and orders them |
| `ComputeOverallScores` | Standings | Computes the overall score of a Percentage edition |
| `TabulateAverage` | Judging | Combines judge scores into one ranking per round |

Two more pure functions shape what the public sees: `SnapshotBuilder` builds the public document from released standings, and `RefreshDirectoryIdentity` refreshes department and category identity in a released document (D52).

## Number representation

Every engine works in integers and converts at the edge. This avoids float error and the missing decimal type in SQLite.

Table: Units used by the engines {id=units widths=26,22,22,30}
| Quantity | Stored as | Computed as | Example |
|---|---|---|---|
| Points | `decimal(6,1)` | Integer tenths | 7.5 points is 75 |
| Raw scores and judge values | `decimal(8,3)` | Integer thousandths | 8.5 is 8500 |
| Criterion and category weights | `decimal(5,2)` | Integer hundredths | 25.00 percent is 2500 |
| Overall score and category score | Not stored as a column; kept in the standings JSON | Integer hundredths of a percent | 43.75 percent is 4375 |

Every division in the engines uses the same round half up idiom on non-negative integers: `intdiv(2 x numerator + denominator, 2 x denominator)`. It gives the nearest integer and rounds an exact half up.

## Rank validation

A volunteer enters a rank for each competing entry. Ties share the best rank and the next rank skips by the number of tied entries (1, 2, 2, 4). An entry with status `forfeit`, `disqualified` or `no_show` has no rank, and a database check on MySQL (`result_entries_rank_matches_status`) refuses a rank on any status other than `competing`. A gap in the ranks is allowed only where an entry status explains it (FR-SCR-017). Raw scores are stored for display and review and never decide points.

## Event points

`ComputeEventPoints` takes the entries of one final ranking, the event's points table in tenths by rank, the tie policy and the forfeit policy.

1. It refuses a negative table value, a duplicate entry, a competing entry with no rank, a rank below 1 and a rank above the number of entries.
2. Non-competing entries get no rank and 0 points and are listed after the competing ones.
3. The forfeit policy sets the displayed ranks. `close_gap` (the default, assumed as A2, OI-06, SSG and COA) renumbers the competing entries from 1 in rank order and keeps ties. `keep_rank` uses the ranks as entered, so a row left empty by a forfeit is paid to nobody.
4. Competing entries are grouped by displayed rank. A group of k entries at rank r occupies table rows r to r + k - 1, and a missing row counts as 0.
5. The tie policy (default `average`, assumed as A1, OI-05, SSG) decides the points of the group:
   - `average`: the mean of the occupied rows, rounded half up to the tenth with `intdiv(2 x sum + k, 2 x k)` (assumed as A14; the rounding rule is not decided, OI-57, SSG and COA);
   - `share_higher`: the row of the best occupied rank;
   - `share_lower`: the row of the worst occupied rank.
6. Ranks 1, 2 and 3 carry gold, silver and bronze. A shared rank counts for the shared rank number.

An event with more entries than table rows pays 0 for the extra ranks. A points table must start at rank 1, be contiguous and be non-increasing; the Events Action validates that across rows, and a MySQL check keeps each value at 0 or more.

## Standings

`ComputeStandings` takes the counted versions of one view, their points tables and policies, the departments, the tie-break rules, the stored tie decisions, and the edition's overall scoring method and weights.

Table: Which versions each view counts {id=views widths=18,52,30}
| View | Counted versions | Who sees it |
|---|---|---|
| `official` | The official final ranking of each event (Approved or Locked) | COA, SSG, TVP, JPG |
| `projected` | The official version, else the newest Submitted or Under review version | COA, SSG, TVP, JPG, labelled as including unverified results (assumed as A4, OI-16, SSG and COA) |
| `released` | Published versions only | The public page, through the release run |

The engine:

1. Sorts the events by id so input order never matters, and runs `ComputeEventPoints` for each.
2. Records each entry's line on its department: points, displayed rank, medal and category. A department's total is the sum of its lines in tenths. Every non-competing line counts as a forfeit for the `fewer_forfeits` rule.
3. In a Percentage edition, calls `ComputeOverallScores` (below). It first refuses, with `InvalidStandingsInputException` rule `category_without_weight`, any counted event whose category has no weight. The recompute then fails closed.
4. Orders the departments with `TieBreakOrdering` and gives tied departments the same rank, the next rank skipping by the size of the group.
5. Lists the released final rankings most recent first, with the previous ranks of a correction.

### Tie-break ordering

The departments start in one group, which is split by the leading value: total points in tenths, or in a Percentage edition the overall score in hundredths. Each rule in the edition's list then splits every group that is still tied. A group of one is final.

Table: Tie-break rules as the code applies them {id=tie-rules widths=22,78}
| Rule | Key, better first |
|---|---|
| `total_points` | Higher leading value. Always position 1. In a Percentage edition it compares the overall score exactly at 0.01 |
| `gold_count`, `silver_count`, `bronze_count` | More medals of that colour |
| `event_rank` | Better displayed rank in the named event. A department with no rank in that event sorts last |
| `category_points` | More raw points in the named category, in both methods |
| `fewer_forfeits` | Fewer non-competing entries (forfeit, disqualified, no show) |
| `manual` | A stored COA tie decision for exactly that set of departments, newest decision wins |

If the list has no `manual` rule, stored tie decisions are still applied after the last rule. A group that no rule and no decision separates is reported as tied, never broken by row order, and the rows show "Tied" until COA records a decision. A decision must name at least two departments and order exactly those departments, or the engine refuses it.

Saving the tie-break list recomputes the official and projected standings in the same transaction. The list has no lock, so a change after a release moves the public order at the next release that publishes a result (OI-102, SSG and COA).

## Overall scoring: Accumulated and Percentage

Each edition has an overall scoring method (D51). `accumulated` is the default and orders departments by total points, exactly as before SEMS-18. `percentage` makes each category worth a set share of 100 percent. SSG sets the method and the weights on the page "Overall scoring" (FR-SET-010).

The Percentage formula is assumed, not confirmed. It is formula M1, leader-relative (A17), with the rounding of A18 and the edge rules of A19. Confirming it is OI-99 (SSG and COA), and who may change the method after the lock is OI-100 (SSG and COA).

### Formula M1

For each weighted category c and department d, with points counted in tenths and weights in hundredths:

```
leader(c)        = highest category points of any department in c
contribution(d,c) = round_half_up( weight(c) x points(d,c) / leader(c) )   in hundredths of a percent
category score   = round_half_up( 10000 x points(d,c) / leader(c) )        in hundredths of a percent
overall(d)       = sum over c of contribution(d,c)
```

`ComputeOverallScores` sorts the weights by category id, finds each leader, and computes each share with `intdiv(2 x full x points + leader, 2 x leader)`. The overall score is the sum of the rounded contributions, so the staff breakdown always adds up to it.

Table: Edge rules of the Percentage method (assumed as A19) {id=pct-edges widths=50,50}
| Case | Result |
|---|---|
| A weighted category with no counted result, or whose leader has 0 points | 0 for everyone from that category. Other categories are not rescaled, so scores only rise as results arrive |
| Departments tied on the top points of a category | Each gets the full weight |
| A department with 0 points in a category | 0 from that category |
| A counted event in a category without a weight | The recompute stops with `category_without_weight` and fails closed |

### Weights and the lock

`OverallScoringValidator` and `SaveOverallScoringAction` enforce these rules (assumed as A20):

- each weight is 0.01 to 100.00 with at most two decimals; a weight of 0 is refused (OI-101, SSG and COA);
- weights name existing categories once each and total exactly 100.00;
- every category that holds a scored event of the edition carries a weight;
- `accumulated` takes no weights, and switching back to it deletes them;
- `SaveEventAction` refuses a scored event in an unweighted category while the edition uses `percentage`;
- once any event of the edition has an approved final ranking the method and weights are locked, and a save is 403, audited as `auth.denied`.

An accepted save recomputes the official and projected standings in the same transaction. The public page changes only at the next release that publishes a result. Raw points, medals and events counted are still computed and shown in a Percentage edition.

## Judged-event tabulation

`TabulateAverage` implements the `average` method, the only one built. `trimmed_mean` and `rank_sum` are Release 2, and the method choice itself is SSG's (OI-01, SSG). Tabulation refuses an `unset` method and keeps the round locked (JR-05).

Input: the entry ids, the criteria with weights in hundredths (totalling exactly 10,000, that is 100 percent), the scale maximum in thousandths, and one sheet per active judge with every value in thousandths.

1. Guards: at least one entry, criterion and judge; no duplicates; at most 1,000 judges; every weight from 1 to 10,000 and totalling 10,000; every sheet complete; every value between 0 and the scale maximum.
2. For each entry the exact numerator is the sum over criteria of the weight in hundredths times the sum of that criterion's values over all judges.
3. The denominator is the number of judges times the scale maximum in thousandths times 100.
4. Entries are ranked by numerator, highest first, with exact integer comparison. Equal numerators share a rank (standard competition ranking) and are flagged as tied; the event tie policy then applies (JR-04). Row order never breaks a tie.
5. The displayed total in thousandths, on a 0 to 100 scale, is `intdiv(2 x 1000 x numerator + denominator, 2 x denominator)`. It is stored as the entry's raw score in the tabulated result. Ranking never uses the rounded value (JR-02). The rounding of displayed totals is part of OI-57.

The result is mathematically the weighted total of doc 10: for each criterion, the mean across judges divided by the scale maximum, times the weight, summed. The wireframe numbers of doc 10 check it: scale 0 to 10, weights 30, 40 and 30, scores 9.0, 8.5 and 8.5 give 27 + 34 + 25.5 = 86.5.

## Worked examples

These are the examples of doc 09, reproduced as they stand. Unless stated otherwise the illustrative table is rank 1 = 10, 2 = 8, 3 = 6, 4 = 4, 5 = 2. EX-G, EX-H and EX-I state their own tables, and the weights in EX-H and EX-I are illustrative too (OI-99, OI-101).

#### EX-A. Clean basketball final ranking

Table: EX-A, clean final ranking {id=ex-a widths=34,33,33}
| Entry | Rank | Points |
|---|---|---|
| BC | 1 | 10 |
| CEAT | 2 | 8 |
| CEAS | 3 | 6 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

#### EX-B. Tie for 2nd under `average`

BC and CEAS occupy ranks 2 and 3 and share (8 + 6) / 2 = 7. The next entry is 4th.

Table: EX-B, tie for 2nd under average {id=ex-b widths=34,33,33}
| Entry | Rank | Points |
|---|---|---|
| CEAT | 1 | 10 |
| BC | 2 (tied) | 7 |
| CEAS | 2 (tied) | 7 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

#### EX-C. CHS forfeits under `close_gap`

Table: EX-C, a forfeit under close_gap {id=ex-c widths=25,25,25,25}
| Entry | Status | Rank | Points |
|---|---|---|---|
| BC | competing | 1 | 10 |
| CEAT | competing | 2 | 8 |
| CEAS | competing | 3 | 6 |
| SHS | competing | 4 | 4 |
| CHS | forfeit | none | 0 |

#### EX-D. Overall standings after EX-A, EX-B and EX-C

Table: EX-D, accumulated standings after three events {id=ex-d widths=20,14,14,14,20,18}
| Department | EX-A | EX-B | EX-C | Total | Rank |
|---|---|---|---|---|---|
| BC | 10 | 7 | 10 | 27 | 1 |
| CEAT | 8 | 10 | 8 | 26 | 2 |
| CEAS | 6 | 7 | 6 | 19 | 3 |
| SHS | 4 | 4 | 4 | 12 | 4 |
| CHS | 2 | 2 | 0 | 4 | 5 |

#### EX-E. Tie-break across `total_points`, `gold_count`, `event_rank` (Basketball)

Two departments both total 27. X has 2 golds and Y has 1, so rule 2 ranks X above Y. If both had 2 golds, rule 3 would compare their Basketball ranks.

#### EX-F. Correction after release

BC and CEAT were published 1st and 2nd in a 10 and 8 table. COA finds the sheet photo shows CEAT first, reopens, corrects and approves. BC loses 2 points and CEAT gains 2. The next release shows both rows changed, the Corrected tag on the event and the previous ranks as a note for 24 hours. The audit log holds the reopen justification and the diff.

#### EX-G. Three-way tie and rounding

Table 10, 7, 4, 2, 1. Three entries tie for 2nd and occupy ranks 2, 3 and 4 with 7, 4 and 2 points. Under `average` the mean is 13 / 3 = 4.333..., which `decimal(6,1)` cannot hold. The engine as built rounds half up to 4.3 each (A14), a total of 12.9 instead of 13. The invariant "points awarded across tied places equal the configured points of those places" therefore holds exactly only when the mean is a multiple of 0.1. Until OI-57 is decided the golden tests assert the invariant for two-way ties and for means that are multiples of 0.1, and EX-G stays an expected-value placeholder.

#### EX-H. Accumulated against Percentage on the same results

Weights Sports 25, Academic 25, Socio-Cultural 25, Hiyas 25. Points tables: Sports 50000, 30000, 20000, 10000, 0. Academic 20000, 12000, 5000, 3000, 0. Socio-Cultural 800, 800, 400, 0, 0, with CEAS and SHS tied for 1st (800 each under `average`). Hiyas has no result yet.

Table: EX-H, accumulated points {id=ex-h1 widths=14,20,20,20,13,13}
| Department | Sports points | Academic points | Socio-Cultural points | Total points | Accumulated rank |
|---|---|---|---|---|---|
| BC | 50000 (1st) | 5000 (3rd) | 400 (3rd) | 55400 | 1 |
| CEAT | 30000 (2nd) | 20000 (1st) | 0 | 50000 | 2 |
| CEAS | 20000 (3rd) | 12000 (2nd) | 800 (1st, tied) | 32800 | 3 |
| SHS | 10000 (4th) | 3000 (4th) | 800 (1st, tied) | 13800 | 4 |
| CHS | 0 (5th) | 0 (5th) | 0 | 0 | 5 |

Under `accumulated` BC leads because the Sports table is the largest. Under `percentage` each category adds at most 25.00.

Table: EX-H, percentage contributions {id=ex-h2 widths=16,14,14,16,12,16,12}
| Department | Sports | Academic | Socio-Cultural | Hiyas | Overall score | Rank |
|---|---|---|---|---|---|---|
| CEAS | 10.00 | 15.00 | 25.00 | 0.00 | 50.00 | 1 |
| BC | 25.00 | 6.25 | 12.50 | 0.00 | 43.75 | 2 |
| CEAT | 15.00 | 25.00 | 0.00 | 0.00 | 40.00 | 3 |
| SHS | 5.00 | 3.75 | 25.00 | 0.00 | 33.75 | 4 |
| CHS | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 5 |

CEAS and SHS share the Socio-Cultural lead, so each gets the full 25.00. Hiyas has no counted result, so it adds 0 to everyone and the other categories are not rescaled. In engine units BC's Academic contribution is `intdiv(2 x 2500 x 50000 + 200000, 2 x 200000)` = 625 hundredths, that is 6.25.

#### EX-I. Uneven weights on the EX-H results

Weights Sports 40, Academic 30, Socio-Cultural 20, Hiyas 10.

Table: EX-I, uneven weights {id=ex-i widths=20,16,16,16,14,18}
| Department | Sports | Academic | Socio-Cultural | Hiyas | Overall score |
|---|---|---|---|---|---|
| BC | 40.00 | 7.50 | 10.00 | 0.00 | 57.50 |
| CEAS | 16.00 | 18.00 | 20.00 | 0.00 | 54.00 |
| CEAT | 24.00 | 30.00 | 0.00 | 0.00 | 54.00 |
| SHS | 8.00 | 4.50 | 20.00 | 0.00 | 32.50 |
| CHS | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |

With only `total_points` in the list, CEAS and CEAT share 2nd and show "Tied". Adding `category_points` (Sports) puts CEAT 2nd (30000 Sports points) and CEAS 3rd (20000).

## Determinism and recomputation

Standings are never edited, only recomputed. `RecomputeStandingsAction` loads the facts of the edition, hashes the input of each view with `StandingsInputHasher`, and writes a new `standing_snapshots` row with a `standings.recomputed` audit row only when the hash differs from the latest row of that view. It dispatches `StandingsRecomputed` either way, with a `changed` flag.

Table: What triggers a recompute {id=recompute-triggers widths=46,24,30}
| Trigger | Views | Where |
|---|---|---|
| Approval of a final ranking, including a correction and an approved reopen | Official, projected | T4, T5, T10 |
| A tie decision | Official, projected | `RecordTieDecisionAction` |
| A saved tie-break list or overall scoring method | Official, projected | Editions, through `StandingsRefresh` |
| A real change to a department or a category name | Official, projected, for every open edition with standings | D52 |
| A release run that published at least one version | Released | `ReleaseDueAction` |
| The COA recompute button | Official, projected | COA standings page |

A lock or a reopen does not change the official versions and recomputes nothing. The stored standings document is schema version 2 since SEMS-18 and still reads version 1. A nightly recompute-and-compare check is designed and not built (OI-66, JPG).

Sources: `app/Features/Scoring/Actions/Engines/ComputeEventPoints.php`, `app/Features/Standings/Actions/Engines/ComputeStandings.php`, `ComputeOverallScores.php`, `Support/TieBreakOrdering.php`, `Support/DepartmentTally.php`, `Actions/RecomputeStandingsAction.php`, `app/Features/Judging/Actions/Engines/TabulateAverage.php`; docs 09, 10, D13, D14, D51, A1, A2, A4, A14, A17 to A20.

[[pagebreak]]

# Realtime and offline design

SEMS keeps three kinds of screen current in three different ways. Staff panels and the two PWAs get pushes over Reverb with polling behind them. The PWAs keep working with no network through an outbox on the device. The public page opens no socket at all and polls a static file. Each path degrades to the next one down, and none of them can show a public number early.

## Reverb broadcasts and channels

Reverb 1.12.0 runs as its own process (`php artisan reverb:start`, supervisor program `sems-reverb`, loopback port 8080), reached by browsers through nginx at `/app` over WSS. The server publishes through the `reverb` broadcast driver and the Pusher protocol. Only private channels exist. The host values are templates until the host is chosen (A13).

Table: Private channels registered in routes/channels.php {id=channels widths=26,28,46}
| Channel | Who may join | What is published |
|---|---|---|
| `role.coa.{edition}` | COA members, edition exists | Every notification type except `health.alert` |
| `role.ssg.{edition}` | SSG officers | Every type except `result.under_review`, `result.late_evidence` and `health.alert` |
| `role.tvp.{edition}` | TVP staff | Result submitted, under review, approved, corrected, rejected, reopened, locked; forfeit reported; round locked; round tabulated; schedule changed; release completed |
| `role.jpg` | JPG admins | `health.alert` |
| `user.{id}` | That user only, never a judge token | The user's own messages, and `database-notifications.sent`, an empty message that makes the Filament bell refetch |
| `judge.{assignment}` | A judge token with `judge:event:{id}` for that seat's event, held by the seat's judge | `judging.round_locked` (confirmation), `judging.unlocked`, `schedule.changed` |

The presence channel `presence-coa-queue.{edition}` is Release 2 and not built.

Channel authorisation has one route, `/broadcasting/auth`, in the `web` group with `auth:web,sanctum` and `EnsureUsableStaffAccount` (ADR-37, ADR-41). A panel session and a PWA bearer token both reach it, and a deactivated account or one that must change its password gets 403. The PWAs call it through the literal `BROADCASTING_AUTH_PATH` of `@sems/api-client`, because the framework route has no name, and a test checks that the literal is a registered POST route. The request-forgery middleware lets a bearer-only PWA request through on `Sec-Fetch-Site: same-origin`; the test suite cannot exercise that, and it has not been checked in a real browser.

The message name is the notification type, for example `result.approved`, and the payload is the notification object: `type`, `edition`, `event`, `category`, `status`, `summary`, `url`, `occurred_at`. A judge message never carries scores, totals or other judges' progress (NTF-08).

### On the client

- Panels use Filament's built-in Echo support. `config/filament.php` turns it on only when `REVERB_APP_KEY` is set.
- The PWAs use the workspace package `@sems/echo` over `laravel-echo` 2.6.1 and `pusher-js` 8.6.0. It builds one client per sign-in, subscribes to private channels only (`subscribeUser`, `subscribeJudge`), and authorises each channel with `POST /broadcasting/auth`, the bearer token, `credentials: 'omit'` and a 10 second timeout. Each failure has a typed error (`no-token`, `unauthenticated`, `forbidden`, `rejected`, `network`, `timeout`, `malformed`), and a 401 calls the app's sign-out hook.
- A missing `VITE_REVERB_*` value puts the app in the `unavailable` state and it relies on polling. The judge app loads the realtime module lazily.
- After a reconnect the volunteer app fetches its history with `since`, so a missed socket message never means a missed status (RT-04).

Sockets total about 120 (staff, volunteers and judges), so the default event loop is enough. Reverb pings every 60 seconds and allows only the host of `APP_URL` as an origin.

## Database notifications

Every panel also has Filament database notifications, polled every 30 seconds. They stay on as the fallback when a socket drops, which is likely on venue networks (ADR-37).

The notification pipeline is the same for both channels (NTF-01 to NTF-08):

1. A domain event of another feature is dispatched after its transaction commits. Notifications listens to 17 classes, from `ResultSubmitted` to `JpgAlertRaised`.
2. `PrepareNotificationsOnDomainEvent` (queued) calls `NotifyAction`. The composers read the edition and event through contracts and build one plan per audience, with a random delivery key.
3. Two queued listeners handle each plan independently, so one failing channel does not block the other. `StoreDatabaseNotificationsOnPrepared` writes one `notifications` row per user, with an id derived from the delivery key and the user and inserted with `insertOrIgnore`, so a retry cannot duplicate it; it then broadcasts `DatabaseNotificationsStored` to each `user.{id}`. `BroadcastRealtimeOnPrepared` publishes `BroadcastNotification` to the audience's channels, up to 100 in one call.
4. Each attempt writes a `notification_log` row: `sent`, `failed` (the exception is rethrown so the queue retries) or `skipped` with the reason.
5. Listeners have 3 tries with backoff 5 then 15 seconds. A job that fails all three lands in `failed_jobs`, which the JPG panel lists with a retry action.

The settings `flags.notifications.database` and `flags.notifications.reverb` switch a channel off per edition or globally. A rehearsal edition may use the two in-app channels and never an external one (NTF-04). Web push, Telegram, Messenger and email are not built (OI-67).

## The PWA offline queue

Both PWAs are built on `@sems/offline-queue`. The volunteer app uses the IndexedDB database `sems-volunteer` and the judge app `sems-judge-offline`, so they never share a store.

Table: Offline design of the PWAs {id=offline-design widths=22,78}
| Concern | Design |
|---|---|
| App shell | `vite-plugin-pwa` 2.0.0 with `injectManifest` and a hand-written service worker. It precaches the build, answers navigations with the cached `index.html`, and caches no API response. Scopes `/volunteer/` and `/judge/` |
| Update | `registerType: 'prompt'`. An "Update available" banner, and the new worker takes over only on the user's tap. No silent reload during data entry |
| Store | Dexie 4.4.6, schema version 1: `outbox`, `blobs`, `events_cache`, `results_cache`, `meta`. The session lives in `meta`, so an offline start keeps the user signed in. Every record read back is validated with Zod; an invalid record is removed and treated as a miss |
| Outbox item | `uuid` (also the idempotency key), `owner`, `kind`, `eventId`, `payload`, `blobRef`, `dependsOn`, `coalesceKey`, `state`, `attempts`, `lastError`, `nextAttemptAt`, `response`, timestamps |
| Photos | Resized on a canvas to a longest edge of 1600 px at JPEG quality 0.7, then 0.6, 0.5 and 0.4 until at most 1.5 MB. JPEG or WebP, at most 3 per result |
| Order | FIFO per event; a child waits for its parent; a judge lock waits while a scores item of the same event needs a fix |
| Storage | `navigator.storage.persist()` at sign-in where supported. A warning at 40 MB of queued photos and when the queue is unsynced for 24 hours |

The judge app saves scores as one coalesced `judge_scores` item per round after an 800 millisecond pause and refreshes the round list and lock state every 30 seconds while online. A locked round is read-only on the device until `judging.unlocked` arrives.

### Retry

Retryable failures (no connection, 408, 425, 429, every 5xx) move the item to `failed` with a backoff of 2, 5, 15, 30 and 60 seconds, a random spread of plus or minus 20 percent, and a server `Retry-After` honoured up to 900 seconds. A 401 pauses the whole queue until the owner signs in again; the keys stay valid. Everything else moves the item to `needs_fix`.

### Conflicts

Every create carries an `Idempotency-Key`, and every edit carries `expected_version_number`. The server never merges: it answers with what it has, and the person on the device decides.

Table: Conflict answers the PWAs handle {id=conflicts widths=30,30,40}
| Local action | Server state | Answer |
|---|---|---|
| Create, replay of the same key and body | Key stored | 200, stored body, `Idempotency-Replayed: true` |
| Create, new key, same `client_uuid` and content | Version exists | 201 with the existing version, no second row |
| Create, same key, different body | Key stored | 422 `idempotency-key-reused` |
| Create | Scope held by Submitted, Under review, Approved, Locked or Reopened | 409 `version-conflict` with `current`; item `needs_fix` |
| Create | Event locked or edition closed | 409 with `retryable: false` |
| Edit | Still Submitted, number matches, inside the window | 200 with a new version |
| Edit | Number changed, or not Submitted any more | 409 with `current` |
| Edit | Window closed | 403, detail `edit-window-closed` |
| Judge scores | Round locked, or revision older than the server's | 409 `round-locked` with `revision` |
| Judge scores | Revision ahead of the server's | 422 on `revision` |
| Judge lock, repeated | Already locked at this revision | 200, no change |
| Photo | Result already Approved or Locked | 201 as late evidence, COA notified |
| Photo | Over 1.5 MB, or not JPEG or WebP | 413 or 415, item `needs_fix` |

Capacity is an open problem. NFR-OFF-001 asks for 200 items with three photos each, which is 180 to 300 MB, and NFR-OFF-002 plans iOS storage at 50 MB, about 41 items at the midpoint. Both cannot hold on iOS (OI-59, JPG). Real phones have not been tested (spike S3 pending), and the Dexie stores have never run against a real IndexedDB; the sync logic is tested against in-memory stores that pass a shared contract suite.

## Public snapshot, ETag and polling

The public page opens no socket (RT-06). It polls the static snapshot through `useSnapshotPolling`:

- every 30 seconds with a spread of plus or minus 10 percent;
- with `If-None-Match` carrying the last ETag, so an unchanged snapshot costs a 304;
- with `credentials: 'omit'` and a 10 second request timeout;
- paused while the tab is hidden and run at once when it is shown;
- after a failure, backing off as the interval times 2 to the power of the failure count, capped at 5 minutes;
- treating 404 (no release yet) as a success with nothing to show.

The page validates each snapshot on arrival and never replaces a newer `version` with an older one. A document with an unknown `scoring_method`, or a Percentage document with a standing that has no `score_percent`, is treated as a fetch error, and the last data stays on screen with "Could not refresh the standings. Showing the last update at 15:20. Trying again shortly." An offline browser shows "You are offline. Showing last update 15:20".

nginx serves the file with its own ETag, from the modification time and size, and answers 304. When Laravel answers, the ETag is `"v{version}-{first 12 hex characters of the SHA-256 of the body}"`. The bodies of the file, the fallback route `/board/standings.json` and `GET /api/v1/public/standings` all come from the same `published_snapshots` payload, so they never disagree.

## The TV board

TV mode is the same Inertia page with `?tv=1` or the toggle. It shows the full-bleed infield with every lane, the clock and the updated stamp, and hides the controls until the pointer moves or a control gets focus. It uses the same poll and the same snapshot, so a TV and a phone always show the same version. In a Percentage edition the lanes, the scale and the count-up run on the overall score. TV mode has been seen in headless Chrome screenshots at 390, 1440 and 1920 px, not on a real TV.

Sources: `routes/channels.php`, `app/Features/Notifications`, `frontend/packages/echo/src`, `frontend/packages/offline-queue/src`, `resources/js/components/public/useSnapshotPolling.ts`; docs 12 (RT-01 to RT-06, OFF-01 to OFF-12), 13 (NTF-01 to NTF-08), 14, ADR-06, ADR-12, ADR-37.

[[pagebreak]]
# Error handling and failure behaviour

SEMS fails closed. When a rule cannot be checked, a calculation cannot finish, or a background process stops, the system refuses or stands still rather than guessing. On the public page that means the last released numbers stay, never early or wrong ones.

## Domain exceptions and problem types

Every rule refusal is a specific domain exception. Each one extends `App\Shared\Core\Problems\ProblemException`, which implements `ProvidesProblem` and carries its own problem type, detail and extensions. `bootstrap/app.php` renders every exception on `api/*` through `ProblemJsonRenderer` as RFC 9457 `application/problem+json`. The `type` URI is the base from `SEMS_PROBLEM_BASE_URL` (default placeholder `https://sems.example/problems` until the domain is known, OI-26, NDDU IT) plus the slug of the `ProblemType` case. Full detail goes to the logs, never to the client.

Table: Problem types PT-01 to PT-11 and the exceptions that raise them {id=problem-types widths=7,20,7,38,28}
| PT | Slug | Status | Raised by (examples from the code) | Extensions |
|---|---|---|---|---|
| PT-01 | `unauthenticated` | 401 | `AuthenticationException`, Accounts and Judging `InvalidCredentialsException` | none |
| PT-02 | `forbidden` | 403 | Each feature's `ForbiddenException`, `PasswordChangeRequiredException`, `PointsTableLockedException`, `OverallScoringLockedException`, `AuthorizationException` | none; `detail` is a stable code for `edit-window-closed` and `password-change-required` |
| PT-03 | `version-conflict` | 409 | `VersionConflictException`, `ClaimHeldException`, `LockBlockedException`, `ActiveEditionExistsException`, `ResultsWaitingForReleaseException`, `SnapshotConflictException` | `current` (`version_number`, `state`) and `retryable` |
| PT-04 | `idempotency-key-reused` | 422 | `IdempotencyKeyReusedException` | none |
| PT-05 | `validation-failed` | 422 | `ValidationException`, `InvalidIdempotencyKeyException`, `InvalidResultException`, `InvalidRankingException`, `InvalidScoresException`, `InvalidDecisionException`, `PhotosPendingException`, `TabulationBlockedException`, `EventHasResultsException`, `RecordInUseException`, and other 4xx framework errors with their own status | `errors`, field to messages |
| PT-06 | `round-locked` | 409 | `RoundLockedException` | `revision` |
| PT-07 | `not-found` | 404 | Each feature's `NotFoundException`, `ModelNotFoundException`, `EditionNotFoundException`, `SnapshotNotReleasedException`, an authorisation that answers 404 | none |
| PT-08 | `rate-limited` | 429 | `ThrottleRequestsException`, and `JudgeLockedOutException`, which extends it | `retry_after`, and the `Retry-After` header |
| PT-09 | `payload-too-large` | 413 | `PhotoTooLargeException`, `PostTooLargeException` | `limit_bytes` for a photo |
| PT-10 | `unsupported-media-type` | 415 | `UnsupportedPhotoException` | none |
| PT-11 | `server-error` | 500, 503 | Any other exception, `CorruptSnapshotException`, `InvalidStandingsInputException` | `request_id`; 503 carries `Retry-After` |

Every response carries an `X-Request-Id` header, and a 500 body repeats it as `request_id`, so a volunteer can quote it and JPG can find the log line. The health endpoint is the one route that answers a plain 503 instead of a problem.

Two rules about status codes matter for security. A record outside the actor's scope (an unassigned event, someone else's version or photo, a round outside the judge's event) is 404, not 403, so ids cannot be probed, and the attempt is still audited (API-10). A wrong judge PIN and an unknown handle get the same 401 and the same lockout (ADR-29).

## Filament notifications

The panels do not render problem+json. The Filament pages and actions catch the same `ProblemException` and turn it into a notification.

- The SSG resources use `HaltsOnProblem` and `ProblemNotification`: a red notification titled with the problem title and the detail, then a Filament `Halt` with `rollBackDatabaseTransaction()`.
- The COA review page uses `ActionFeedback`. A version conflict or a held claim becomes a warning titled "Already handled" that names the current state of the result. A blocked lock becomes "Cannot lock yet" with the list of scopes that are not ready. Other problems show the title, the detail and up to three field messages.
- For a reason that is too short or a correction that is invalid, the form stays open (`Halt`) so the member can fix it. For a conflict the modal closes (`Cancel`) and the page shows the current state.

Hiding a button is never the control. Every Action authorises the actor itself and audits a denied attempt as `auth.denied`, because a Livewire request can be forged.

## Fail-closed rules

Table: Where SEMS fails closed {id=fail-closed widths=30,70}
| Situation | Behaviour |
|---|---|
| The scheduler stops | No release runs, so the public page freezes at the last released version. It never leaks and never releases early (PUB-06). `sems:health:check`, on its own cron line every 5 minutes, raises a JPG alert when the scheduler has not ticked for 3 minutes or a due release lags by 5 |
| The snapshot file write fails | The release stays committed, the command exits with failure, and the next run rewrites the file from the database |
| PHP or MySQL is down | nginx serves the cached page shell (60 seconds, served stale on error) and the last snapshot file from disk (D27). Spike S5 on the real host is pending |
| The judging method is `unset` or not built | Tabulation does not run, the round stays locked, SSG and COA are told (JR-05). COA can rank by hand and enter the final ranking |
| A counted event has no category weight in a Percentage edition | The recompute stops with `category_without_weight`; the approval that triggered it rolls back |
| A stored standings document has an unknown schema | `CorruptSnapshotException`, a server error, rather than a guess |
| A judge's round result is already official | COA cannot unlock the judge (`OfficialResultGuard`) |
| An account is deactivated or must change its password | 403 on `/broadcasting/auth` and the staff photo route even while a session or remember cookie still works (ADR-41) |
| A rehearsal edition | Never reaches the public snapshot (`PublicSnapshotLocator` skips it) and never uses an external notification channel |
| The public client gets a document it does not understand | It keeps the last data and shows the refresh error |
| A missing Reverb configuration | Echo stays off in the panels and the PWAs go to the `unavailable` state; both fall back to polling |

## Transactions and rollback

- Each Action that writes wraps its work in one `DB::transaction`, and the audit row is written inside it (AUD-01). A cross-feature write calls the other feature's public Action inside the caller's transaction (ADR-31), so "COA approves" moves the state, the pointer, the standings and the audit rows together or not at all.
- Nested Actions open savepoints. `LockRoundAction` runs the tabulation inside its own transaction; a blocked tabulation is returned rather than thrown, so the judge's lock still commits.
- Races are decided by row locks: `lockForUpdate` on the result version and claim in the COA Actions, on the scope rows in `SubmitResultAction`, on the judge row at login, on the setup and seat while scoring, on the edition row when activating, closing or saving the overall scoring, and on the highest snapshot version when publishing. A lost unique key race is caught after the transaction and turned into 409 or a replay.
- Domain events are `ShouldDispatchAfterCommit`. A rolled-back transaction announces nothing, and listeners run in queue workers, never in the request.
- Files follow the database. The snapshot file is written after the commit through a temporary file and an atomic rename. The rehearsal reset deletes photo files in an after-commit callback, so a failing purge leaves both rows and files.
- In the panel, a refused action rolls the Livewire transaction back through `Halt` or `Cancel` with `rollBackDatabaseTransaction()`.

## Fallback ladder

When the system itself cannot be used, the event falls back along the ladder of D30, owned by the Risk Management Plan and Register (document 10) and the Incident Response and Continuity Plan (document 17).

Table: Fallback ladder FB-0 to FB-3 {id=fallback widths=10,16,36,38}
| Level | Name | Trigger | What runs |
|---|---|---|---|
| FB-0 | Normal | At least 60 percent of MVP-1 to MVP-8 at the Nov 20 checkpoint and a stable core loop | Full SEMS |
| FB-1 | Fallback A | 40 to 59 percent at the checkpoint | Core loop only; judging on paper with a COA-entered total |
| FB-2 | Fallback B | Under 40 percent, or an unstable core loop at the Nov 27 freeze | Google Forms and Sheets, with a formula tab for either overall scoring method |
| FB-3 | Paper only | Network or system down on the day | Printed score sheets signed by COA, entered later |

The measure behind the percentages is proposed, not decided (OI-62, JPG).

Sources: `app/Shared/Core/Problems/*`, `bootstrap/app.php`, the `Exceptions` folders of every feature, `app/Features/*/Filament/*/Support/HaltsOnProblem.php`, `ProblemNotification.php`, `app/Features/Verification/Filament/Support/ActionFeedback.php`; docs 08 (PT-01 to PT-11, API-05, API-10), 14 (PUB-06), 22 (FB-0 to FB-3), D27, D30.

[[pagebreak]]

# Design decisions

The design rests on 43 architecture decision records (ADR-01 to ADR-43, doc 25) and 52 product and process decisions (D1 to D52, doc 26). A superseded record keeps its number and text; ids are never reused. The two lists overlap on purpose: an ADR says why a structure was chosen, and a D records who decided it and when.

## Architecture decision records

Table: ADR-01 to ADR-43 {id=adrs widths=10,62,28}
| ADR | Decision | Status |
|---|---|---|
| ADR-01 | One Laravel app as a modular monolith with Feature-Action slices | Accepted |
| ADR-02 | Laravel 13 on a PHP 8.4 floor, 8.5 preferred | Accepted |
| ADR-03 | Four Filament 5 panels in one app | Accepted |
| ADR-04 | MariaDB 11.8 or MySQL 8.4 | Superseded by ADR-21 |
| ADR-05 | `database` driver for queue, cache and sessions | Accepted |
| ADR-06 | Reverb for staff, volunteers and judges; polling for the public page | Accepted |
| ADR-07 | shadcn-vue style kit on Reka UI and Tailwind 4, written by hand | Accepted |
| ADR-08 | npm workspaces with three apps | Amended by ADR-20 (two PWAs, no public app) |
| ADR-09 | Sanctum tokens for the PWAs, sessions for panels, PIN to token for judges | Accepted |
| ADR-10 | `spatie/laravel-permission` with explicit policies | Accepted in principle, not installed; roles are a column (OI-56) |
| ADR-11 | Custom append-only `audit_log` table | Accepted |
| ADR-12 | `vite-plugin-pwa` with `injectManifest`, and Dexie | Accepted; not run on real devices (OI-71) |
| ADR-13 | TypeScript 6.0.3 | Superseded by ADR-23 |
| ADR-14 | DomPDF and Laravel Excel for exports | Accepted for Release 2, not built |
| ADR-15 | Client-side canvas resize; server re-encodes with GD | Accepted |
| ADR-16 | Pest arch tests enforce feature isolation; Deptrac as fallback | Accepted |
| ADR-17 | Notification channels in layers: Reverb, database, then Telegram and web push | Accepted; first two built (OI-67) |
| ADR-18 | Public release by a minute scheduler and a timestamp | Accepted, built |
| ADR-19 | Pest 5, Vitest and Playwright | Amended by ADR-23; Playwright planned |
| ADR-20 | Standalone Vue PWAs on `/api/v1`; public page is Inertia | Accepted |
| ADR-21 | MySQL 8.4 LTS, SQLite in memory for tests | Accepted |
| ADR-22 | University server with a VPS fallback, not Laravel Cloud | Accepted |
| ADR-23 | The installed JS toolchain: TypeScript 5.9, vue-tsc 2.2, Vite 8 through vite-plus | Accepted |
| ADR-24 | PHPStan level `max`; PHPDoc for analyser types only | Accepted |
| ADR-25 | Central migrations, factories and seeders; tests inside each feature | Accepted |
| ADR-26 | Immutable version content, mutable lifecycle with audit and decision rows | Accepted |
| ADR-27 | nginx caches the session-less public shell and serves it stale | Accepted; spike S5 pending (OI-70) |
| ADR-28 | PWAs call routes through shared Wayfinder output | Accepted, built |
| ADR-29 | One judge login per event; identical lockout for real and unknown handles | Accepted, built |
| ADR-30 | Round results are versions with `round_id` through the same COA machine | Accepted |
| ADR-31 | Cross-feature writes call the other feature's public Action in the caller's transaction | Accepted |
| ADR-32 | Husky hooks and one CI gate, `composer ci:check` | Accepted |
| ADR-33 | Shared kernel in `app/Shared` | Accepted |
| ADR-34 | Allowed feature dependencies are the map in `FeatureMap.php` | Accepted; six build-added edges from three features unconfirmed (OI-65) |
| ADR-35 | Rehearsal reset by `ResetRehearsalEditionAction` | Accepted |
| ADR-36 | Top-level `frontend/` and `deploy/` folders | Accepted; deploy scripts never run |
| ADR-37 | One `/broadcasting/auth` route for sessions and tokens; panels also poll | Accepted |
| ADR-38 | `EnforceIdempotency` on every create POST | Accepted |
| ADR-39 | Session-less `/`; release writes the snapshot atomically; D52 republish | Accepted |
| ADR-40 | Backups with `spatie/laravel-backup` | Accepted; off-server copy not chosen (OI-79) |
| ADR-41 | Routes outside panels and API recheck the account | Accepted |
| ADR-42 | COA Actions take the version's row lock before deciding | Accepted |
| ADR-43 | Revoking access rotates the remember token and ends sessions | Accepted |

## Product and process decisions

Status is Binding unless the table says otherwise. A binding decision is changed only by a new decision that names it.

Table: D1 to D52 {id=decisions widths=8,70,22}
| D | Decision | Status |
|---|---|---|
| D1 | Four Filament panels, two PWAs and one public page | Binding |
| D2 | Five fixed departments: CHS, BC, CEAS, CEAT, SHS | Binding |
| D3 | Notifications through in-app, web push, a chat bot and email | Binding; only in-app built (OI-67) |
| D4 | Both PWAs are offline-capable | Binding; real phones pending (S3) |
| D5 | Hosting on a university server and domain | Binding; host not chosen (OI-35, OI-36) |
| D6 | COA is the only verifier | Binding |
| D7 | Fixed default release delay, configurable by SSG | Binding |
| D8 | Judges never see other judges' scores; TVP sees what SSG sees | Binding |
| D9 | Formats: round-robin, rubric, rank-based | Binding; round-robin entered as a ranking (OI-92) |
| D10 | Disqualification at COA discretion; forfeit gets no points | Binding |
| D11 | COA can change a rank or score in an emergency | Binding |
| D12 | Only the final ranking affects standings | Binding |
| D13 | SSG sets points per event | Binding; tables not entered (OI-07) |
| D14 | The tie-break list is configurable | Binding |
| D15 | Judge PIN per judge per event, resettable by SSG | Binding |
| D16 | NDDU green and gold for the interface | Binding |
| D17 | Multi-edition support with a rehearsal kind | Binding |
| D18 | Standalone PWAs on `/api/v1`; Inertia public page | Binding |
| D19 | MySQL 8.4 in production and local, SQLite for tests | Binding |
| D20 | University server with a VPS fallback | Binding |
| D21 | Central migrations; tests inside features | Binding |
| D22 | Five roles; judges are records | Binding |
| D23 | The documented JS toolchain is the installed one | Binding |
| D24 | PHPStan level `max` | Binding |
| D25 | PHPDoc for analyser types only | Binding |
| D26 | Immutable version content, mutable lifecycle | Binding |
| D27 | Public page survives PHP or MySQL down through nginx | Binding; S5 pending |
| D28 | Rounds verified through the same machine; pointer to the final ranking only | Binding |
| D29 | Public poll 30 s; release-to-public criterion 120 s | Binding; load test pending |
| D30 | One cut-line ladder at the Nov 20 checkpoint | Binding |
| D31 | Staffing hours re-derived from the module table | Binding |
| D32 | One judge login per event; identical lockout answer | Binding |
| D33 | `event_sessions.ends_at` is nullable | Binding |
| D34 | Two-factor sign-in for three staff roles | Binding for Release 2, not built |
| D35 | PWAs call routes through shared Wayfinder output | Binding |
| D36 | Numbered docs with a map; references never override | Binding |
| D37 | Every check runs in local hooks before commit and push | Binding; subject rule replaced by D49 |
| D38 | Shared kernel `app/Shared` | Binding |
| D39 | Feature dependencies are exactly `FeatureMap.php` | Binding; six edges from three features unconfirmed (OI-65) |
| D40 | Rehearsal reset may delete rehearsal rows only | Binding |
| D41 | Demonstration point values in rehearsal editions only | Binding |
| D42 | Judge token expires six hours after the last session | Binding; event without a session assumed (A12) |
| D43 | `frontend/` and `deploy/` folders; UI kit and Zod approved | Binding |
| D44 | Scoring policy and event structure lock as results arrive | Binding |
| D45 | Order of choosing the current edition | ASSUMED (A15, OI-81) |
| D46 | A real edition cannot close while results wait for release | Binding |
| D47 | Product named SEMS | Binding |
| D48 | The Segment S mark | Binding |
| D49 | Commit subject `type: [SEMS-#] Action item` | Binding |
| D50 | Local demo edition built only through the real Actions | Binding |
| D51 | Accumulated or Percentage overall scoring per edition | Binding; formula and lock ASSUMED (A17 to A20, OI-99 to OI-101) |
| D52 | Department or category save republishes identity only | Binding |

## The five decisions that shaped the system most

### Immutable content, moving lifecycle (D26, ADR-26)

The brief said results are "never updated". Taken literally, a result could never be approved. D26 made it precise: what a volunteer or COA wrote never changes, and only the lifecycle columns move, each move paired with an audit row and, from the first COA action, a decision row. Every edit, correction and reopen became a new row. This one rule explains the state machine in section 11, the "new row" transitions, the official pointers on events and rounds, and why points are derived on every recompute instead of stored on result rows.

### A modular monolith with a dependency map (ADR-01, ADR-31, ADR-34, D39)

One small team, one deploy and one database pointed to one Laravel app. To keep it from turning into a tangle, each of the 14 features owns its tables and talks to others only through contracts, DTOs and public Actions, along edges listed in `FeatureMap.php` and enforced by architecture tests. A cross-feature write runs inside the caller's transaction, which is why "COA approves" is one commit across Verification, Submissions, Events, Scoring and Standings. When a lower feature needs an answer from a higher one, it declares a contract with a null default, as Directory does for the D52 follow-up.

### Release by scheduler and a static snapshot (D7, D27, D29, ADR-18, ADR-27, ADR-39)

Approval sets a timestamp; a minute scheduler publishes what is due; the published document is a database row copied atomically to a file that nginx serves without PHP. That gives the delay COA asked for, an audit trail of every release, a page that survives PHP and MySQL being down, and a fail-closed behaviour: a stopped scheduler freezes the page instead of leaking results. D52 is the one controlled exception, and it changes identity only.

### Offline-first PWAs with idempotent writes (D4, D18, ADR-09, ADR-12, ADR-38)

Venue Wi-Fi is the biggest field risk (R4). The volunteer and judge apps were made standalone PWAs with token auth so they can queue work on the device, and every create carries a client UUID that is both the idempotency key and a unique column, so a retry over a bad network returns the first answer instead of a second result. The server never merges a conflict; it answers 409 with the current state and the person decides. This is also where the largest unverified risk sits: real phones and the iOS storage limit (OI-59, S3).

### One verifier and blind judging (D6, D8, D15, D32, ADR-29, ADR-42)

Only COA can approve, reject, correct, lock, reopen or unlock, verification has no API route at all, and judges see nothing but their own scores. Row locks decide races between two COA members, and the judge login gives away nothing about which handles or events exist. These choices keep the integrity of the standings with the organisation that is accountable for them, and they are why the access matrix and the judge allow-list tests exist.

Sources: docs 25, 26; `CLAUDE.md`.

[[pagebreak]]

# Traceability

Each requirement group in the Software Requirements Specification (document 04) and the Security Requirements Specification (document 05) is designed in one or more sections of this document. The table below gives the map at group level. The Requirements Traceability Matrix (document 14) carries the full matrix from each requirement id to its design element, its code and its tests.

## Functional requirement groups

Table: Functional requirement groups to sections of this document {id=trace-fr widths=28,72}
| Group | Sections of this document |
|---|---|
| Accounts and authentication (FR-ACC) | 4 Composition, 5 Logical, 7 Interface; 10 path c (judge login); 14 (PT-01, PT-02, PT-08); 15 (ADR-09, ADR-29, ADR-41, ADR-43, D22, D32, D42) |
| Editions, events and schedule (FR-EVT) | 5 Logical; 11 (edition lifecycle, event locks); 15 (D17, D33, D44, D46) |
| Scoring engine (FR-SCR) | 12 Algorithm (all); 11 (result lifecycle); 15 (D9 to D14, D28, D51) |
| Volunteer PWA (FR-VOL) | 9 User interface design; 10 path a; 11 (volunteer status, outbox states); 13 (offline queue, conflicts); 15 (D4, D18, ADR-12, ADR-38) |
| Judging (FR-JDG) | 10 path c; 11 (judge round lock); 12 (tabulation); 15 (D8, D15, D32) |
| COA verification (FR-VER) | 10 path b; 11 (T1 to T14); 14 (Filament notifications); 15 (D6, D26, ADR-42) |
| TVP panel (FR-TVP) | 4 Composition, 9 User interface design; 13 (role channels) |
| Public ranking page (FR-PUB) | 10 paths d and e; 13 (snapshot polling, TV board); 14 (fail closed); 15 (D7, D27, D29, D52) |
| JPG technical admin (FR-JPG) | 8 Deployment and resource; 13 (failed jobs, `role.jpg`); 14 (health alerts) |
| Notifications (FR-NTF) | 13 (Reverb, database notifications); 15 (D3, ADR-17) |
| Reports and exports (FR-RPT) | Not designed beyond ADR-14: Reporting is Release 2 and not built (OI-76, JPG) |
| Settings, rehearsal and other (FR-SET) | 11 (edition lifecycle, overall scoring lock); 12 (overall scoring); 15 (D17, D40, D51) |
| Audit (FR-AUD) | 10 (audit rows in every path); 11 (audit action per transition); 14 (transactions); 15 (ADR-11, ADR-26) |

## Non-functional requirement categories

Table: Non-functional requirement categories to sections of this document {id=trace-nfr widths=26,74}
| Category | Sections of this document |
|---|---|
| Performance (NFR-PERF) | 8 Deployment and resource; 10 path d (105 second worst case); 13 (ETag, 304, polling) |
| Availability (NFR-AVAIL) | 8 Deployment and resource; 14 (fail closed, fallback ladder); 15 (D27, ADR-27) |
| Backup (NFR-BACK) | 8 Deployment and resource; 15 (ADR-40) |
| Offline (NFR-OFF) | 10 path a; 13 (offline queue, capacity, OI-59) |
| Security (NFR-SEC) | 7 Interface; 10 (authorisation in every path); 14 (status codes, fail closed); 15 (ADR-37, ADR-41, ADR-42) |
| Privacy (NFR-PRIV) | 13 (judge payloads, public snapshot content); 14 (no detail to clients) |
| Browser support (NFR-BRW) | 9 User interface design; 13 (no Background Sync dependency) |
| Observability (NFR-OBS) | 13 (notification log); 14 (request id, health alerts) |
| Maintainability (NFR-MAINT) | 4 Composition, 6 Dependency; 15 (ADR-01, ADR-24, ADR-34) |
| Time (NFR-TIME) | 10 (server-stamped times, injected `Clock`); 13 (`client_created_at` display only) |
| Retention (NFR-RET) | 11 (append-only records); retention period not decided (OI-25, DPO and SSG) |

The security controls behind these sections are listed by threat in the Threat Model (document 09), and their tests are in the Test Case Catalogue (document 21).

Sources: docs 02, 03; document 14.
