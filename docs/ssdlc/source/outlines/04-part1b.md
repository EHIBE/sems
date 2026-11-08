# Use cases

Seven flows carry almost every requirement in section 4. Each use case below has a short table with the actors, the trigger and the conditions, then the main flow as numbered steps and the alternative flows as bullets. The labels UC-1 to UC-7 belong to this document only. The Requirements Traceability Matrix (document 14) maps each requirement id to its tests.

The state names in these flows are the states of a result version: Submitted, Under review, Approved, Rejected, Locked, Reopened, Superseded and Discarded. The transitions T1 to T14 are defined in `docs/11-verification-and-audit.md`.

## UC-1 Submit a result

Table: UC-1 Submit a result {id=uc1 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | Volunteer |
| Other actors | COA, SSG and TVP, who are told at once |
| Trigger | An event or a round ends and the referee hands over the paper score sheet |
| Preconditions | The volunteer is signed in, has acknowledged the privacy notice, and is assigned to the event. The event is scored, not locked, and its edition is not closed |
| Success end | A result version in state Submitted, with its photos, in the COA queue. The volunteer sees "Sent" |
| Main requirements | FR-VOL-001 to FR-VOL-019, FR-SCR-017, FR-SCR-018, FR-NTF-001 |

Main flow:

1. The volunteer opens the event from the Today list.
2. The volunteer picks the round form or the final ranking form. A round result carries the round id, a final ranking carries none.
3. The volunteer orders the entries by drag or picks a department per rank, marks any entry status, and adds optional raw scores and remarks.
4. The volunteer takes 1 to 3 photos of the score sheet. The app resizes each to a 1600 px longest edge at JPEG quality 0.7.
5. The review screen shows the ranking. The volunteer ticks "I checked the names and ranks against the sheet" and taps Submit.
6. The app saves the item to the outbox with a UUID, which is also its idempotency key.
7. When online, the app sends the result with the number of photos it expects, then each photo as its own request.
8. The server checks the ranks, the entries and the assignment, saves the version in Submitted (T1) with an audit row, and after the commit notifies SSG, COA and TVP and confirms to the volunteer.
9. The app marks the item Sent.

Alternative flows:

- No signal. The item shows Queued and syncs on app open, on the `online` event, when the tab becomes visible, on a 30 second timer and on Sync now.
- The response was lost and the app retries. The same key returns the original response with `200` and creates no second version.
- Another result for the same scope is already Submitted, Under review or Approved. The server answers `409`, the app keeps the local copy as Needs fix and says that someone else already sent a result.
- Validation fails (`422`) or access fails (`403`, `404`). The item moves to Needs fix with the server's reasons.
- The token expired (`401`). The queue pauses until the owner signs in again.
- The volunteer spots a mistake within the edit window, 10 minutes by default (A3, OI-14). The edit sends `expected_version_number` and creates a new version. The old one becomes Superseded (T13). After the window, or once COA has opened it, the edit is refused.
- COA rejects the result. The volunteer sees COA's reason, fixes the ranking and submits a new version.

## UC-2 Verify and approve a result

Table: UC-2 Verify and approve a result {id=uc2 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | COA member |
| Other actors | The volunteer, SSG and TVP, who are told the outcome |
| Trigger | A result appears in the COA queue |
| Preconditions | The COA member is signed in to the COA panel. The result is Submitted |
| Success end | The result is Approved, its release time is set, official and projected standings are recomputed, and an audit row and a verification decision record the action |
| Main requirements | FR-VER-001 to FR-VER-015, FR-VER-018, FR-SCR-007 to FR-SCR-011, FR-AUD-005 |

Main flow:

1. The COA member opens the queue. It lists Submitted results oldest first with an age colour.
2. The member opens a result. It moves to Under review and the member holds a claim for 10 minutes (T2).
3. The review shows the submitted ranking next to the score sheet photos, with zoom and rotate.
4. The member checks that the expected photos arrived, or records a photo waiver with a reason.
5. The member approves (T4). The server sets the approval time and the release time (approval plus the event's release delay override, or the edition default of 120 minutes), points the event or round to this version, recomputes the official and projected standings, and writes the audit row in the same transaction.
6. After the commit SSG, COA, TVP and the volunteer are notified. TVP's feed shows Verified.

Alternative flows:

- Reject (T6). A reason of at least 10 characters is required. The volunteer gets the reason.
- Correct and approve (T5). The member edits ranks, scores or entry statuses with a reason of at least 10 characters. A new version is saved as Approved with the corrected flag, the old one becomes Superseded, and the audit row holds the before and after.
- The claim expires or the holder releases it (T3). The result returns to Submitted.
- Two members act at once. The actions queue on a row lock. The second one gets `409` and sees the state the first left.
- A user who is not `coa_member` calls the approve action, even by a forged request. The server refuses with `403` and writes an `auth.denied` audit row.
- Lock the event (T8). Allowed once the final ranking and every defined round have an official version and nothing newer is waiting.
- Reopen (T9). A justification of at least 20 characters creates a revision. The previous version stays official until COA approves the revision (T10) or discards it (T11).

## UC-3 Judge and lock a round

Table: UC-3 Judge and lock a round {id=uc3 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | Judge |
| Other actors | SSG (setup), COA (verifies the tabulated result, unlocks), TVP (reads progress) |
| Trigger | A judged round starts |
| Preconditions | The event is judged. Its setup has criteria whose weights total 100, one scale, and a method that is implemented. The judge holds an assignment with a PIN for this event, and the event's last session ended less than six hours ago |
| Success end | Every active judge has locked the round, the round is tabulated by the event's method, and a Submitted result waits in the COA queue |
| Main requirements | FR-JDG-001 to FR-JDG-018, FR-JDG-020, FR-ACC-006, FR-ACC-007 |

Main flow:

1. The judge signs in with the handle and the PIN. The server finds the one event whose PIN matches and issues a token for that event only.
2. The judge acknowledges the privacy notice and opens the round.
3. The entry list follows the order of performance SSG set.
4. The judge scores each entry per criterion. The app refuses a value outside the scale or off the step and shows a running weighted total of the judge's own scores.
5. Drafts stay on the phone and go to the server as one item per round after a short pause.
6. On the review screen the judge taps Lock and submit. After that the judge cannot edit.
7. SSG, COA and TVP see the progress, for example "3 of 5 judges locked". The judge never sees other judges' progress.
8. When every active judge has locked, the system tabulates the round, stores the tabulation with its inputs hash, and creates a result version in Submitted as the system actor. When this is the event's only judged round, that version is the final ranking.
9. COA verifies it as in UC-2.

Alternative flows:

- Five wrong PINs in a row lock the handle for 15 minutes. The answer is the same for a real and an unknown handle. SSG or JPG can unlock it.
- The method is still "not set", or is one that is not built. Tabulation does not run, the round stays locked, and SSG and COA are notified. COA can enter the final ranking by hand.
- The judge needs a correction after locking. Only COA can unlock, with a reason. The judge's next edits are the next revision. SSG can file an unlock request for COA to answer.
- A judge cannot use the app. COA enters that judge's scores from the paper tally with a photo, a reason and an audit row.
- The judge edits after the lock. The server answers `409` round locked.

## UC-4 Release results to the public

Table: UC-4 Release results to the public {id=uc4 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | The scheduler, every minute |
| Other actors | SSG, COA and TVP, who are told "Public release done" |
| Trigger | The release time of an approved final ranking has passed |
| Preconditions | The edition is the single active real edition. The version is Approved or Locked, has no round, and has no publish time |
| Success end | A new snapshot version is stored and written to `standings.json`, and the public page shows it within one poll |
| Main requirements | FR-PUB-002 to FR-PUB-007, FR-PUB-014, FR-SET-004, FR-NTF-001 |

Main flow:

1. Cron runs the scheduler, which runs `sems:release-due` without overlap.
2. The command finds the official final rankings in the active real edition whose release time has passed and that are not yet published.
3. In one transaction it marks them published, recomputes the released standings from published versions only, builds the snapshot document, stores it as the next version, and writes a `release.run` audit row.
4. After the commit it writes the file through a temporary file, `fsync` and an atomic rename.
5. Only if at least one result was released, it announces the release. SSG, COA and TVP get "Public release done", and Health records the release time.

Alternative flows:

- Nothing is due. The command compares the newest stored snapshot with the file and rewrites the file if they differ.
- No snapshot belongs to the current public edition. The command removes the old file.
- The file write fails after the commit. The command exits with failure and the next run repairs the file.
- The real edition was closed. The next run stores one final snapshot marked Final, and nothing is released after it.
- The scheduler stops. The page freezes at the last release and never leaks early. Health alerts JPG when a due release lags 5 minutes or the scheduler has not run for 3 minutes.
- SSG saves a change to a department's code, name, team name or colours, or renames a category. In the same transaction SEMS recomputes official and projected standings and republishes the last released standings with only the identity refreshed. No result is released and nobody is notified (D52).

The worst case from release time to a viewer is the scheduler tick (60 s) plus the nginx file cache (15 s) plus the browser poll (30 s), 105 s, against a pass mark of 120 s. The load test that measures it has not run.

## UC-5 View the public ranking

Table: UC-5 View the public ranking {id=uc5 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | Public viewer |
| Other actors | TV screens in TV mode |
| Trigger | Anyone opens the site root |
| Preconditions | None. No sign-in, no cookie |
| Success end | The viewer sees released department standings, recent final rankings and the last update time in Manila time |
| Main requirements | FR-PUB-001 to FR-PUB-013 |

Main flow:

1. nginx serves the page shell, which is the same for everyone and carries no user data.
2. The page renders the newest snapshot: one lane per department with rank, points, medals and events counted, and the recent released results.
3. Every 30 seconds the page asks for the snapshot with `If-None-Match`. An unchanged file answers `304`.
4. A new version moves the lanes and shows a "+points" flag for the departments it raised.

Alternative flows:

- Before the first release the page says that standings will appear after the first verified result is released.
- The tab is hidden. Polling pauses and resumes at once when the tab is shown.
- The phone is offline, or a fetch fails. The page keeps the last data, says so with the time, and retries with backoff up to 5 minutes.
- Departments are tied after every rule. The lanes say "Tied" and a note names them.
- A result was corrected after release. The event shows a Corrected tag with the time and the previous ranks for 24 hours.
- The edition is closed. The final standings show a Final badge.
- The edition uses the Percentage method. Lanes, scale and gaps run on the overall score in percent, and the raw points stay in the lane detail.
- TV mode (`?tv=1`). Full screen lanes, clock and update stamp, with no controls until the pointer moves.

## UC-6 Manage an edition

Table: UC-6 Manage an edition {id=uc6 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | SSG officer |
| Other actors | JPG for support, volunteers, judges, COA and TVP who are told about schedule changes |
| Trigger | SSG prepares the intramurals or changes it during the week |
| Preconditions | The SSG officer is signed in to the SSG panel |
| Success end | The edition, its events, sessions, entries, points tables, assignments, judging setup, tie-break rules and overall scoring are saved, each with an audit row |
| Main requirements | FR-EVT-001 to FR-EVT-019, FR-SET-001 to FR-SET-003, FR-SET-007, FR-SET-010, FR-JDG-001 to FR-JDG-004, FR-SCR-012, FR-SCR-019 |

Main flow:

1. SSG creates the edition with its name, year, dates, kind and release delay.
2. SSG checks the seeded departments, categories and venues and edits them where needed.
3. SSG creates each event with its category, scoring format, scored and judged flags, tie policy and forfeit policy, then its sessions and entries.
4. SSG enters the points table of each event, or copies one from another event.
5. SSG assigns volunteers to events, one of them primary, and creates judges with their PINs and criteria for judged events.
6. SSG orders the tie-break rules and sets the overall scoring method and, for Percentage, the category weights.
7. SSG writes the privacy notice and activates the edition. Only one real edition can be active.

Alternative flows:

- A points table with gaps in its ranks, negative points or rising points is refused.
- An event's final ranking was approved. Its points table, scoring policy and entries cannot change (`403`, "Result already approved"). As built nothing lifts this lock (OI-86).
- SSG moves a session. A change-log row records old and new values, and SSG, the assigned volunteers and judges, COA and TVP are notified.
- Two events get the same name in one edition. The unique constraint refuses it with a validation message (OI-54).
- SSG closes a real edition while an approved final ranking is not yet published. The close is refused with `409`.
- SSG changes the overall scoring method or a weight after the first approved final ranking. The save is refused with `403` and audited as `auth.denied`.

## UC-7 Run a rehearsal

Table: UC-7 Run a rehearsal {id=uc7 widths=24,76}
| Field | Value |
|---|---|
| Primary actor | SSG officer |
| Other actors | JPG (runs the reset command), volunteers, judges, COA and TVP in training |
| Trigger | Training before the event, planned for November 28 to December 5 |
| Preconditions | A rehearsal edition exists. SSG creates one in the SSG panel, or JPG seeds the demonstration one with `DemoRehearsalSeeder` |
| Success end | People practised every flow on fake data, nothing reached the public page or a real outside channel, and the results can be wiped for the next round |
| Main requirements | FR-SET-004, FR-SET-005, FR-NTF-012 |

Main flow:

1. Trainees sign in with rehearsal accounts and run UC-1 to UC-3 on the rehearsal events.
2. In-app notifications work inside the rehearsal. Every outside channel is refused for a rehearsal edition.
3. The release command skips rehearsal editions, so the public page never shows them.
4. JPG runs `sems:rehearsal:reset` to delete every result of the rehearsal and keep its scenario and accounts. Photo files are deleted only after the transaction commits.

Alternative flows:

- A real edition is active. COA and TVP then see the real edition and cannot work in the rehearsal, because they have no edition switcher (D45, A15). Not decided yet whether they get one (OI-81, COA, TVP and SSG).
- The rehearsal covers a judged event whose last session ended more than six hours ago. Judges cannot sign in (OI-97, SSG and JPG).
- As built a rehearsal edition is not a copy of the real one, and the 2026 events are not seeded (OI-75, JPG and SSG).

