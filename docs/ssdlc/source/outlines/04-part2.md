# Specific requirements

This section holds every functional requirement in thirteen modules, in the order of `docs/02-functional-requirements.md`, then the non-functional requirements. Priorities: **M** is the minimum viable product, **R2** is Release 2, **S** is Stretch.

## Functional requirements

### Accounts and authentication (FR-ACC)

This module decides who can enter which surface. Staff sign in to their own panel with a session. Volunteers get a token for the volunteer app. Judges are not user accounts at all: they are records with a handle and a PIN per event, and they get a token for one event at a time.

Table: Accounts and authentication requirements {id=fr-acc widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-ACC-001 | JPG creates staff accounts for SSG, COA, TVP and JPG and gives each exactly one role | M | Only `jpg_admin` can create or deactivate a staff account. A saved account has exactly one role from the `Role` enum. Every create writes an audit row |
| FR-ACC-002 | SSG creates and deactivates volunteer accounts with name, username, an initial password and an optional department | M | An SSG officer can create and deactivate a volunteer in the SSG panel. As built JPG holds the right by policy only, with no JPG screen (OI-60) |
| FR-ACC-003 | Judges are identity records, not user accounts, each with a handle such as `HYS-J03` and a PIN per event | M | No judge row exists in `users`. A judge has a handle and one PIN per assignment |
| FR-ACC-004 | Panel access is decided by role: `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff` | M | Each role enters only its own panel. A volunteer who opens `/coa` or `/ssg` gets a 403 page and no panel data loads |
| FR-ACC-005 | Volunteers sign in to the volunteer app and get a token with ability `volunteer` that expires after 14 days | M | A successful volunteer login returns a token with ability `volunteer` and an expiry 14 days ahead. A wrong password, unknown name, inactive account or other role all get the same `401` and a failed-login audit row |
| FR-ACC-006 | Judges sign in with handle and PIN and get a token for the one event whose PIN matches, expiring six hours after the event ends, stored in UTC (D32, D42) | M | The token carries `judge:event:{id}` for that event only and expires six hours after the end of the event's last session. A judge on two events signs in once per event. The login screen shows no event list |
| FR-ACC-007 | Five failed PINs in a row lock a handle for 15 minutes, with the same answer for real and unknown handles. SSG or JPG can unlock (D32) | M | After 5 failures even a correct PIN is refused with a lockout message and an unlock time (`429` with `Retry-After`). The answer is identical for an unknown handle. An audit row records the lockout |
| FR-ACC-008 | Initial passwords are generated, shown once and must be changed at first login | M | The password is shown once and never stored in clear text. Until it is changed, a volunteer token reaches only the profile, password change and logout routes and gets `403` `password-change-required` elsewhere |
| FR-ACC-009 | SSG and JPG reset volunteer passwords without email. COA and TVP staff reset through JPG | M | An SSG officer can reset a volunteer password in the SSG panel. A staff password is reset by JPG. No email is sent. As built the volunteer reset screen is in the SSG panel only, and JPG's right is by policy |
| FR-ACC-010 | Deactivating an account revokes its tokens, ends its sessions and rotates its remember token. `/broadcasting/auth` and `/staff/attachments/{attachment}` refuse a deactivated account, or one that must change its password, with 403 | M | After deactivation every token is revoked and every web session ends. The two routes outside the panels answer `403` for that account even while its session cookie still works |
| FR-ACC-011 | Filament's two-factor sign-in for `jpg_admin`, `ssg_officer` and `coa_member` (D34) | R2 | Not built. `multiFactorAuthentication()` is not enabled (OI-76) |
| FR-ACC-012 | Panels sign out after 120 idle minutes | M | As built the idle timeout is the session lifetime, `SESSION_LIFETIME` of 120 minutes. The setting `accounts.idle_timeout_minutes` is stored and editable and nothing reads it (OI-78) |
| FR-ACC-013 | Bulk volunteer import from CSV | R2 | Not built |

Sources: `docs/02-functional-requirements.md` FR-ACC, `docs/08-api.md` authentication flows, `app/Features/Accounts/Actions/LoginVolunteerAction.php`, `app/Features/Judging/Actions/LoginJudgeAction.php`.

### Edition, event and schedule management (FR-EVT)

SSG defines the whole competition as data: editions, categories, venues, departments, events, sessions, entries and points tables. Once a result is approved, the inputs behind its points lock, so a published number never moves without a COA decision.

Table: Edition, event and schedule requirements {id=fr-evt widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-EVT-001 | An edition has a name, year, start and end date, status (`draft`, `active`, `closed`) and kind (`real`, `rehearsal`) (D17) | M | An edition saves with these fields and the name stays editable |
| FR-EVT-002 | Only one real edition can be active, any number of rehearsals can exist, and a real edition cannot close while an approved final ranking of it is unpublished (D46) | M | Activating a second real edition is refused. Closing a real edition with an approved, unpublished final ranking is refused with `409`. A rehearsal edition can be closed at any time |
| FR-EVT-003 | Categories are data (name, slug, colour token), seeded with Sports, Academic, Socio-Cultural, Hiyas and Partner Clubs. A saved name change refreshes the standings and the public page at once (D52) | M | The five categories exist after seeding. A rename recomputes official and projected standings of every open edition with standings and republishes the public snapshot (see FR-PUB-014) |
| FR-EVT-004 | Venues are data, seeded with the 15 venues of both schedules | M | After seeding the 15 venues listed in `docs/29-reference-data.md` exist |
| FR-EVT-005 | Departments are data (code, name, team name, colours, logo), seeded with the 5 departments. A saved change to the code, name, team name or colours refreshes the standings and the public page at once (D52) | M | BC, CEAS, CEAT, CHS and SHS exist after seeding. A real change to one of those fields republishes the snapshot with the new identity and the same numbers. The colour values are a proposal (OI-23, SSG and TVP) |
| FR-EVT-006 | An event has a name, category, scoring format (`rank_points`, `round_robin`, `rubric`), scored and judged flags, points table, tie policy, forfeit policy and status | M | An event saves with these fields. As built `round_robin` can be picked and nothing computes it (OI-92) |
| FR-EVT-007 | An event has many sessions with date, start, optional end time, optional venue and a label. A tournament over several days is one event (D33) | M | A session saves without an end time or a venue. One event can hold sessions on several days |
| FR-EVT-008 | By default one entry per department. SSG can exclude a department or add several entries for one. After any result or forfeit report entries cannot be added, restored, relabelled or removed (422), and after an approved final ranking they cannot change at all (403) | M | Entries are created per department by default. A change after the first result version or forfeit report is refused with `422`. A change after the final ranking is approved is refused with `403` |
| FR-EVT-009 | Each event has a points table from rank to points. Ranks run from 1 without gaps, points are not negative and do not rise | M | A table with a gap in ranks, a negative value or a higher value at a lower rank is refused. No real points exist yet (OI-07, SSG) |
| FR-EVT-010 | Copy a points table from another event | M | A copy fills the target table with the source rows. A copy into a locked event is refused like an edit |
| FR-EVT-011 | Assign one or more volunteers to an event, one of them primary | M | An event saves with several assigned volunteers and exactly one marked primary. The volunteer sees the event in the app |
| FR-EVT-012 | Assign judges and set criteria for judged events | M | SSG can assign judges and save criteria for a judged event. The rules are those of FR-JDG-002 and FR-JDG-003 |
| FR-EVT-013 | An event marked not scored stays on the schedule without result entry, for ceremonies and masses | M | A volunteer cannot submit a result for an event with `is_scored = false`. It still shows on the schedule |
| FR-EVT-014 | Rescheduling a session writes a change-log row and notifies SSG, the assigned volunteers and judges, COA and TVP | M | Moving a Volleyball session from Covered Area 2 to Open Field saves a row with old and new values and the actor, and both assigned volunteers, COA and TVP get a notification. The volunteer app shows a changed badge |
| FR-EVT-015 | Schedule CSV import with a dry run preview | R2 | Not built (OI-75). The format is in `docs/29-reference-data.md` |
| FR-EVT-016 | Clone events from a previous edition | R2 | Not built |
| FR-EVT-017 | A judged event creates its judging setup by itself | M | Saving an event as judged creates exactly one judging setup, with the method "not set" |
| FR-EVT-018 | Warn on duplicate event names in an edition. The unique constraint on edition and name gives the warning (OI-54) | M | A second event with the same name in the same edition is refused with a validation message. SSG disambiguates, for example "Basketball (Men)" |
| FR-EVT-019 | After an event's final ranking is approved, SSG cannot change its points table, scoring format, scored or judged flag, tie policy, forfeit policy, round rule or entries (D44). After any result version the judged flag and round kinds are fixed too. The release delay override stays editable | M | Editing the Basketball points table after an approved result is refused with "Result already approved" and the officer is pointed to COA. As built nothing lifts this lock, not even a COA reopen (OI-86, SSG and COA) |

Sources: `docs/02-functional-requirements.md` FR-EVT, `docs/09-scoring-rules.md` Locks, `docs/29-reference-data.md`.

### Scoring engine (FR-SCR)

The scoring engine turns results into points and standings. It is a set of pure functions with no database, clock or randomness, so the same inputs always give the same output. No point values are defined yet (OI-07), so every number in the examples is illustrative.

Table: Scoring engine requirements {id=fr-scr widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-SCR-001 | Three formats: `rank_points`, `rubric` and `round_robin` (D9) | M, R2 | `rank_points` and `rubric` events compute points. `round_robin` is R2 and not built: such an event is entered as a final ranking like any rank event (OI-03, OI-92) |
| FR-SCR-002 | An event has zero or more rounds. Round results are stored, verified by COA and shown to staff, never change standings and never go public (D12, D28) | M | Approving a round result leaves the standings unchanged and the snapshot never contains it |
| FR-SCR-003 | The event's final ranking is the only input to standings | M | Standings change only when a final ranking version (no round) becomes official |
| FR-SCR-004 | Points per entry come from the points table for its final rank, after the tie and forfeit policies | M | With the illustrative table 10, 8, 6, 4, 2 a clean ranking gives 10, 8, 6, 4 and 2 (EX-A). A rank beyond the table scores 0 |
| FR-SCR-005 | Tie policy per event: `average`, `share_higher`, `share_lower`. Default `average` (A1, OI-05) | M | Two entries tied for 2nd score 7 each under `average`, 8 under `share_higher` and 6 under `share_lower`, and the next entry is 4th (EX-B). A mean that is not a multiple of 0.1 rounds half up to one decimal (A14). The rounding rule is not decided yet (OI-57, SSG and COA) |
| FR-SCR-006 | `forfeit`, `disqualified` and `no_show` score 0 with no rank and are listed last. Under `close_gap` the rest are re-ranked without gaps (A2, OI-06) | M | When CHS forfeits in a 5-entry event, the other four take ranks 1 to 4 and CHS scores 0 (EX-C). Under `keep_rank` the empty rank's row is not paid |
| FR-SCR-007 | A volunteer can report a forfeit. It becomes official only when COA approves (D10) | M | A forfeit report changes no points until COA records the forfeit in a result. As built a report COA does not act on stays "reported" and nothing dismisses it (OI-82) |
| FR-SCR-008 | COA can set `disqualified` with a required reason | M | COA sets the status through a correction with a reason. As built a volunteer can also send `disqualified` and `no_show` in a result, and COA sees and corrects them (OI-91) |
| FR-SCR-009 | COA can change the rank or score of a submitted result with a required reason (D11) | M | A correction needs a reason of at least 10 characters, creates a new version and keeps the old one readable |
| FR-SCR-010 | Standings are a pure function of the official versions (Approved or Locked). Recomputing twice gives the same output | M | Two recomputes give the same rows and the same `inputs_hash`, and a recompute with unchanged inputs writes no new snapshot row. Input order never changes the output |
| FR-SCR-011 | Two staff views, official and projected (adds Submitted and Under review, labelled), and a released view for the public | M | The projected view includes unverified results and is labelled so. The public page reads only the released view. The visibility rule is assumed (A4, OI-16) |
| FR-SCR-012 | An ordered tie-break rule list per edition, set by SSG (D14) | M | Two departments on 27 points are separated by `gold_count` when it is the second rule (EX-E). Saving the list recomputes official and projected standings. The list has no lock (OI-102). Its default content is open (OI-04, SSG) |
| FR-SCR-013 | A tie that the rule list does not break shows "Tied" and is flagged to COA for a manual decision | M | The rows show "Tied" and COA can record a decision with a reason. A tie is never broken by row order |
| FR-SCR-014 | Round robin: matches, win, draw and loss, league points, in-event tie-breakers, conversion to final ranks | R2 | Not built. League points 3, 1, 0 are assumed (OI-03, SSG) |
| FR-SCR-015 | Per-category standings besides overall | R2 | Not built for the public. Staff see a per-category breakdown only in Percentage mode |
| FR-SCR-016 | A round combination rule for events whose final rank comes from rounds | R2 | As built only `last_round_only` has an effect. `sum_of_round_scores` and `weighted_rounds` can be picked and nothing uses them (OI-92). Which events need a rule is open (OI-50, SSG) |
| FR-SCR-017 | Ranks must be a valid ordering with allowed ties and no gaps unless a status explains them | M | Standard competition ranking is accepted (1, 2, 2, 4). A gap with no status to explain it is refused |
| FR-SCR-018 | Raw score is optional for rank events and stored for display | M | A rank result saves with or without raw scores, and raw scores never change points |
| FR-SCR-019 | Overall scoring method per edition: `accumulated` (default, sum of points) or `percentage` (each category worth a set share of 100). Raw points, medals and events counted are still shown (D51, A17 to A20) | M | A new edition is Accumulated and its standings and public document are unchanged from before the method existed. In Percentage mode the overall score orders the departments and raw points stay visible |
| FR-SCR-020 | Percentage formula: each category adds weight times points over the category leader's points, rounded half up to 0.01. `total_points` compares the overall score | M | On the EX-H results with weights of 25 each, the overall scores are CEAS 50.00, BC 43.75, CEAT 40.00, SHS 33.75 and CHS 0.00. Tied category leaders each get the full weight. As built the formula is assumed (A17 to A19). Not confirmed yet (OI-99, SSG and COA) |

Sources: `docs/02-functional-requirements.md` FR-SCR, `docs/09-scoring-rules.md` worked examples EX-A to EX-I.

### Volunteer app (FR-VOL)

The volunteer app is built for a phone at a venue: one hand, midday sun, weak signal. It never loses a result. Work waits in an outbox on the phone and goes to the server when there is a signal, exactly once.

Table: Volunteer app requirements {id=fr-vol widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-VOL-001 | Sign in with username and password and stay signed in for the token lifetime | M | After sign-in a reload or an offline start keeps the volunteer signed in until sign-out or the 14 day expiry |
| FR-VOL-002 | Home shows Today, Upcoming and Finished lists of assigned events | M | Only assigned events appear, sorted into the three lists. As built the home screen is labelled "My events" |
| FR-VOL-003 | Event detail shows venue, time, entries, the points table read only, and status | M | The event screen shows these fields and offers no way to edit the points table |
| FR-VOL-004 | The result form fits the scoring format: rank by drag or pick per rank, optional raw score, remarks | M | A volunteer can order entries by drag or pick a department per rank, enter raw scores and remarks, and submit |
| FR-VOL-005 | Each round has its own form and the final ranking is a separate step. A round result carries `round_id`, a final ranking none (D28) | M | A round submission has a round id and a final ranking submission has none |
| FR-VOL-006 | Attach 1 to 3 photos of the score sheet, resized on the phone to 1600 px and JPEG quality 0.7, target 300 to 500 KB each | M | A fourth photo is refused. Each photo is resized to a 1600 px longest edge at quality 0.7, then lower qualities until it is at most 1.5 MB. Only JPEG and WebP are accepted |
| FR-VOL-007 | A review screen before submit, with a required tick "I checked the names and ranks against the sheet" | M | Submit stays disabled until the box is ticked |
| FR-VOL-008 | Submit works offline. The item enters a local queue with a UUID and a Queued badge | M | With no signal, Submit puts the item in the outbox with a client UUID and shows Queued |
| FR-VOL-009 | The queue syncs by itself on reconnect and on app open, and a Sync now button exists | M | When the phone regains signal the item is sent once with the UUID as `Idempotency-Key` and turns Sent with no action. A retry after a lost response returns the original result and makes no second version |
| FR-VOL-010 | Statuses: Draft, Queued, Sent, Under review, Approved, Rejected with reason, Corrected, and the device-only Needs fix and Failed (retrying) | M | Each status shows in words, icon and colour and maps to the server state in `docs/11-verification-and-audit.md` |
| FR-VOL-011 | A rejected result returns with COA's reason, and the volunteer edits and resubmits it as a new version | M | When COA rejects with "Ranks 2 and 3 are swapped versus the sheet photo", the volunteer is notified, sees the reason on the event, and can submit a new version |
| FR-VOL-012 | The volunteer can edit within a window after submit, 10 minutes by default, unless COA opened it. An edit is a new version that supersedes the old (D26, A3) | M | An edit inside the window with the right `expected_version_number` returns a new version. After the window it is refused with `403` `edit-window-closed`, and once COA opened it with `409`. The window is a setting (OI-14, COA) |
| FR-VOL-013 | Forfeit report: choose the department, a reason, an optional photo | M | A report saves with department and reason, replays safely with its idempotency key, and notifies SSG, COA and TVP |
| FR-VOL-014 | The finished tasks history is read only and available offline from cache | M | With no signal the History screen shows earlier results from the phone's cache and offers no edit |
| FR-VOL-015 | The app shell is cached for offline load, and the app warns when the queue is not empty and unsynced for 24 hours | M | The app opens offline. It warns when an item has waited 24 hours unsynced and when queued photos reach 40 MB |
| FR-VOL-016 | Persistent storage is requested where the browser supports it | M | The app calls `navigator.storage.persist()` at sign-in and tells the volunteer when the browser did not grant it |
| FR-VOL-017 | Tap targets of at least 44 px, high contrast, works at 360 px width | M | Controls are at least 44 px (rank controls 56 px) and nothing scrolls sideways at 360 px. Not checked on a real phone (OI-71) |
| FR-VOL-018 | When two volunteers open the same event, the second sees a "someone else submitted" notice | M | The second submission gets `409` and the app says "Someone else already sent a result for this" and keeps the local copy |
| FR-VOL-019 | A schedule change badge on affected events | M | After a reschedule the affected event shows a changed badge |
| FR-VOL-020 | An install prompt and a one-page install guide for Android and iOS | R2 | As built both apps show the browser's install prompt where the browser offers one, and the account and queue screens tell the volunteer to add the app to the home screen. A one-page install guide was not found in the code. Whether it is still needed is not decided yet (OI-117, JPG) |

Sources: `docs/02-functional-requirements.md` FR-VOL, `docs/12-realtime-and-offline-sync.md`, `frontend/packages/offline-queue/src/photos.ts`, `frontend/apps/volunteer/src/shared/installPrompt.ts`.

### Judging (FR-JDG)

Judged events, such as pageants and performances, use blind scoring: a judge sees only their own scores and the entry list. When every judge has locked, SEMS combines the scores into a ranking by the event's method. How scores should combine is not decided (OI-01, OI-02, SSG), so every event starts with "Method: not set" and SSG must choose.

Table: Judging requirements {id=fr-jdg widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-JDG-001 | SSG marks an event judged and its judging setup is created automatically | M | The setup exists as soon as the event is saved as judged (FR-EVT-017) |
| FR-JDG-002 | SSG sets the number of judges and creates judge records (name, handle, optional organisation). A random 6 digit PIN per judge per event is shown once, with a printable card | M | Each assignment gets a random 6 digit PIN, stored hashed and shown once. As built the PIN card is printed from a modal with the browser's print command, with no designed layout (OI-68) |
| FR-JDG-003 | SSG defines criteria (name and weight) and one scale (minimum, maximum, step). Weights must total 100 | M | Weights 40, 30 and 20 are refused with "Weights total 90, expected 100". As built the scale and criteria cannot change once a round is open (A11, OI-58) |
| FR-JDG-004 | Combine method per event: `average`, `rank_sum`, `trimmed_mean`. "Method: not set" until SSG picks one, and tabulation refuses while unset. `average` is M, the others R2 | M, R2 | Only `average` is built. The form shows the other two as not available yet, and tabulation refuses them and `unset` (JR-05). SSG has not chosen a method (OI-01) |
| FR-JDG-005 | The judge signs in with handle and PIN | M | As FR-ACC-006 and FR-ACC-007 |
| FR-JDG-006 | A judge sees only assigned events and own scores (D8) | M | A judge token reaches only its event's rounds and its own scores. A round of another event answers `404` |
| FR-JDG-007 | An entry list per round in the order of performance SSG sets | M | The judge sees the entries in SSG's order |
| FR-JDG-008 | Score entry per criterion with range checks and a running weighted total | M | A value outside the scale or off the step is refused in the app and on the server. The running total covers the judge's own scores only |
| FR-JDG-009 | Draft scores save on the phone, and on the server when online | M | Drafts survive a lost connection and resume. Online, they reach the server as one item per round |
| FR-JDG-010 | A review screen, then Lock and submit. After the lock the judge cannot edit | M | A lock writes a lock row for that revision. Later edits get `409` round locked. A lock with a missing score gets `422` |
| FR-JDG-011 | Only COA unlocks, with a reason and an audit row. SSG may request an unlock through a request record (OI-27) | M | A COA unlock needs a reason, notifies the judge and opens the next revision. SSG files a request with a reason, COA answers it, and both steps are audited |
| FR-JDG-012 | When every assigned judge has locked a round, it is tabulated by the event's method and placed in the COA queue. A judged event's only judged round gives its final ranking | M | When the fifth of 5 judges locks, the round is tabulated, a Submitted result appears for COA, and SSG, COA and TVP are notified |
| FR-JDG-013 | Progress such as "3 of 5 judges locked" is visible to SSG, COA and TVP and never to judges | M | The staff judging progress pages show the count. No judge response or message carries other judges' progress |
| FR-JDG-014 | Judges never see other judges' scores, and the API never returns them to a judge token (D8) | M | When J01 asks for their scores in a round both J01 and J02 locked, the response holds only J01's scores and no field refers to J02 |
| FR-JDG-015 | Per-judge scores are visible to SSG, COA and TVP, labelled by handle (D8) | M | Staff pages show scores per handle. Whether COA should see handles is not decided yet (OI-20, COA) |
| FR-JDG-016 | COA can enter or correct a judge's scores from a paper tally, with reason, photo and audit row | M | COA can enter scores for a seat with a reason and a tally photo, stored as a `judge_tally_photos` row, and an audit row is written |
| FR-JDG-017 | An offline queue for judges, with the same rules as FR-VOL-008 | M | The judge app keeps scores and the lock in its own outbox and sends the lock only after the scores |
| FR-JDG-018 | A tie in a judged result shows "Tied" to COA and the event tie policy applies. SSG can add a tie-breaking round | M | Tabulation passes tied entries on as tied, never broken by row order, and the event tie policy sets the points |
| FR-JDG-019 | Multi-stage contests such as Hiyas with stages, weights per stage and top-N cuts | R2 | Not built. Hiyas runs as one rubric event with one stage until SSG answers (OI-02) |
| FR-JDG-020 | The judge token expires at event end plus 6 hours | M | As FR-ACC-006. A demo or rehearsal of a past judged event cannot sign judges in (OI-97) |
| FR-JDG-021 | A judge can be flagged as conflicted for a department so that department's entry is hidden from that judge | S | Not built |

Sources: `docs/02-functional-requirements.md` FR-JDG, `docs/10-judging-rules.md`, `app/Features/Judging/Actions/TabulateRoundAction.php`.

### COA verification (FR-VER)

COA is the one gate for official points. Every approval, rejection and correction happens in the COA panel, one result at a time, and leaves an audit row and a verification decision.

Table: COA verification requirements {id=fr-ver widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-VER-001 | A queue of Submitted results, oldest first, with an age timer and colour: under 15 minutes green, 15 to 30 amber, over 30 red | M | As built one setting, `verification.sla_minutes` (30), drives the colour: green under half of it, amber from half, red at the setting and above, so a result exactly 30 minutes old is red. Whether 30 should be amber is not decided yet (OI-88, COA) |
| FR-VER-002 | Filters by category, event, status and volunteer | M | Each filter narrows the queue |
| FR-VER-003 | Open puts a result Under review and shows who claimed it. A claim expires after 10 minutes without action | M | Opening shows the claimant. After `verification.claim_minutes` (10) without action the result returns to Submitted with a `claim_expired` decision |
| FR-VER-004 | The detail view shows the submitted data next to the photos, with zoom and rotate | M | The review page shows the ranking beside the photos and lets COA zoom and rotate them |
| FR-VER-005 | Approve sets Approved, computes the release time, recalculates standings and notifies | M | A Basketball result approved at 14:05 with a 120 minute delay is Approved at 14:05 with release at 16:05. Official standings include it at once for COA, TVP and SSG, and the public page does not show it before 16:05 |
| FR-VER-006 | Reject requires a reason of at least 10 characters and returns the result to the volunteer | M | A shorter reason is refused. The volunteer is notified with the reason |
| FR-VER-007 | Correct and approve lets COA edit ranks, scores and statuses with a reason and a before and after diff. The volunteer is told | M | Swapping CEAT and CEAS with a reason saves a new Approved version with the corrected flag, keeps the original readable, and stores the diff and reason in the audit log |
| FR-VER-008 | Forfeit or disqualify an entry with a reason (D10) | M | COA sets the status through a correction with a reason |
| FR-VER-009 | Lock the event when all its results are final. Locked results need a reopen to change | M | The lock is refused while a defined round has no approved result ("Round X has no approved result"). A judged round that feeds the final ranking is covered by it |
| FR-VER-010 | Reopen (COA only, justification required) creates a revision. The previous Approved version stays official until the revision is approved | M | A justification under 20 characters is refused. The public page keeps the old result until COA approves the revision, then shows the Corrected tag at the next release run |
| FR-VER-011 | Every action writes an audit row with actor, time, before, after, reason, IP and user agent | M | Each COA action leaves one audit row with these fields in the same transaction |
| FR-VER-012 | When two COA members act at once, the second sees "already handled" and the current state | M | Two actions on one result queue on a row lock and the second gets `409` with the current state |
| FR-VER-013 | No bulk approve | M | The queue offers no action that approves more than one result |
| FR-VER-014 | An overall standings screen for COA with official and projected views and tie flags | M | The COA standings page has Official and Projected tabs and shows Tied rows |
| FR-VER-015 | An alert when any queue item is older than the threshold, 30 minutes by default, sent to COA | M | An overdue item raises `verification.queue_age_exceeded` to COA and SSG, at most every 30 minutes while it lasts. COA cannot mute it |
| FR-VER-016 | A champion certification view with final standings, category tables, audit summary and sign-off | R2 | Not built (Reporting is not built) |
| FR-VER-017 | A dual sign-off setting `require_second_approver`, off by default | S | Not built. The quorum is open (OI-21, COA) |
| FR-VER-018 | COA can attach a note visible to SSG and TVP on any result | M | A COA note saves as a verification decision of type note with an audit row, and shows in the "COA activity" pages that SSG and TVP read |

A user with role `tvp_staff` who posts to the approve action, or calls the Filament action directly, is refused with `403` and an `auth.denied` audit row. The same holds for every role but `coa_member`.

Sources: `docs/02-functional-requirements.md` FR-VER, `docs/11-verification-and-audit.md`, `app/Features/Verification/Support/QueueAge.php`, `app/Features/Verification/Support/ReasonRule.php`.

### TVP panel (FR-TVP)

TVP sees every submission the moment it arrives, labelled by status, so it can prepare a post long before the public page shows the result. TVP cannot change anything.

Table: TVP panel requirements {id=fr-tvp widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-TVP-001 | A live feed of every submission and status change, with badges Submitted, Under review, Verified and Corrected after verification | M | A new submission appears in the TVP feed with its badge, and every later state change updates it |
| FR-TVP-002 | Result detail with a Copy summary button that gives caption-ready text | M | Copy summary puts the event, category, ranks, points if verified and a status line on the clipboard. As built it is a column of the live feed, with no separate detail page |
| FR-TVP-003 | A persistent banner on unverified results: "Unverified. Can change." | M | Every unverified result in the TVP feed carries the text. As built it is a "Note" column on each unverified row of the live feed, not a banner. Whether that is enough is not decided yet (OI-118, TVP) |
| FR-TVP-004 | Filters by category, day and status | M | Each filter narrows the feed |
| FR-TVP-005 | Read only. No write action is reachable from TVP except its own notification preferences and the posted marker | M | Every write action tried as `tvp_staff` is refused with `403` and audited. Neither exception exists yet: preferences are R2 and the marker is S, both not built |
| FR-TVP-006 | Projected standings with a label that they include unverified results | M | The TVP standings page has Official and Projected tabs and the projected one is labelled |
| FR-TVP-007 | Posted marker: TVP flags an event posted with time and link, visible to SSG and COA | S | Not built |
| FR-TVP-008 | Data export for pubmats as JSON | S | Not built |

Sources: `docs/02-functional-requirements.md` FR-TVP, `docs/16-ux-and-ui.md` screen inventory.

### Public ranking page (FR-PUB)

The public page shows verified department standings to anyone, after the release delay, with no sign-in and no personal data. The server builds the snapshot, so a browser never receives a result that is not yet public, not even hidden.

Table: Public ranking page requirements {id=fr-pub widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-PUB-001 | Overall standings per department: rank, points, gold, silver, bronze and events counted | M | Each standing in the snapshot carries these fields, and the page shows them per lane |
| FR-PUB-002 | Only results Approved and past their release time, enforced when the snapshot is built | M | The snapshot holds only published final rankings. An approved result before its release time is absent from the file, the page and the API |
| FR-PUB-003 | "Last updated" in Asia/Manila time | M | The page shows the snapshot's `generated_at` as "Updated hh:mm Manila time" |
| FR-PUB-004 | A list of recently released final rankings with event, ranks and release time. No round results (D28) | M | The snapshot lists up to 20 released final rankings, newest first, and no round |
| FR-PUB-005 | A corrected result shows a Corrected tag and time | M | A corrected release shows the tag and time, with the previous ranks for 24 hours. As built the tag also shows for a correction made before the first release (OI-96, COA, TVP and SSG) |
| FR-PUB-006 | The page polls a small snapshot every 30 seconds with an ETag and pauses when the tab is hidden | M | The poll runs every 30 s plus or minus 10 percent with `If-None-Match`, stops while hidden, polls at once when shown, and backs off to at most 5 minutes on failure |
| FR-PUB-007 | The release delay is a setting, 120 minutes by default, with a per-event override (D7) | M | Approval sets the release time from the event override when set, otherwise from the edition's delay |
| FR-PUB-008 | Per-category standings | R2 | Not built |
| FR-PUB-009 | Ties shown as ties with the tie-break explanation | M | Tied lanes read "Tied for 4th with CHS" and a note names the departments tied on every rule |
| FR-PUB-010 | Dark mode, WCAG 2.2 AA, readable white and yellow team colours | M | The page follows the system theme with a toggle, and team colours are used only on small badges and bars. No accessibility tool has been run on it (OI-71) |
| FR-PUB-011 | Share card meta tags so links preview well in chat apps | M | The page sets title, description, `og:` tags with `og:image`, and the Twitter summary card |
| FR-PUB-012 | No login, no personal data, no judge identities, no volunteer names | M | The snapshot has no user ids, names, handles or photos, and the response sets no cookie |
| FR-PUB-013 | Works if PHP or the database is down: nginx serves the cached shell and the last good snapshot (D27) | M | A test proves the page response carries no cookie, so it can be cached. The nginx behaviour with PHP stopped is pending on a real host (spike S5, OI-70) |
| FR-PUB-014 | A saved change to a department's code, name, team name or colours, or to a category name, republishes the snapshot at once with the identity refreshed and every released number unchanged (D52) | M | After the save the public document has a new version and `generated_at`, the new names and colours, and the same ranks, points, medals, ties and corrections. No result is released and no release notification is sent. Rehearsal and closed editions never change |

Sources: `docs/02-functional-requirements.md` FR-PUB, `docs/14-public-ranking.md`, `resources/js/components/public/useSnapshotPolling.ts`.

### JPG technical admin panel (FR-JPG)

JPG runs the system during event week. Its panel holds the support tools and the health of the server, and no way to act as another user.

Table: JPG panel requirements {id=fr-jpg widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-JPG-001 | Manage staff users and roles | M | A JPG admin can create, edit and deactivate staff accounts in the JPG panel |
| FR-JPG-002 | Reset volunteer passwords and judge PINs. A reset PIN is shown once | M | A PIN reset shows the new PIN once and revokes the judge's tokens. As built the JPG reset screen covers judges only, and volunteer passwords are reset in the SSG panel |
| FR-JPG-003 | Health cards: queue depth, failed jobs, last release time, release lag, Reverb connections, last backup, disk free, PHP and app versions | M | The System health page shows each card with a state |
| FR-JPG-004 | A failed jobs list with retry | M | A failed job appears in the list and a retry puts it back on the queue |
| FR-JPG-005 | A read only log viewer with a level filter | R2 | Not built (OI-76) |
| FR-JPG-006 | Feature flags: notification channels on or off, rehearsal visibility, maintenance banner | M | The channel flags and the rehearsal flag take effect. As built the maintenance banner flag and its text are stored and nothing shows them (OI-78) |
| FR-JPG-007 | A system settings editor for values SSG does not own, such as timeouts and thresholds | M | JPG can change the settings on the System settings page, and each change writes an audit row |
| FR-JPG-008 | No impersonation | M | The JPG panel offers no way to act as another user. Support uses password and PIN resets |
| FR-JPG-009 | Backup status and a manual backup trigger | M | The Backups page shows the last backup and starts one on request. In production an archive without a password is refused where the panel starts the run |
| FR-JPG-010 | A Pulse dashboard for performance and Reverb metrics | R2 | Not built. Pulse is not installed |

Sources: `docs/02-functional-requirements.md` FR-JPG, `docs/16-ux-and-ui.md`, `docs/27-open-items.md` OI-78 and OI-83.

### Notifications (FR-NTF)

Every change that matters to someone reaches them inside SEMS: a realtime message for open screens and a database notification under the bell, polled every 30 seconds as a fallback. Outside channels such as Telegram and web push are planned for Release 2 and not built (OI-67).

Table: Notification requirements {id=fr-ntf widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-NTF-001 | Notify on result submitted, under review, rejected, approved, corrected, forfeit reported, judge locked, judge unlocked, round tabulated, release done, schedule changed and SLA breach | M | Each of these domain events produces a notification after its transaction commits. As built late evidence, a reopen, an event lock, a blocked tabulation and health alerts notify too |
| FR-NTF-002 | Routing per role as in the notifications table | M | Each type reaches exactly the roles and people in `docs/13-notifications.md`. A volunteer or judge receives only messages about their own work |
| FR-NTF-003 | In-app realtime through Reverb and Filament notifications in all four panels | M | A notification appears on the open panel through the private role channel, and under the bell in every panel |
| FR-NTF-004 | Web push to the apps, COA and TVP | R2 | Not built (OI-67) |
| FR-NTF-005 | A Telegram bot posting into a group chat | R2 | Not built. The choice of Telegram or Messenger is open (OI-12, SSG and TVP) |
| FR-NTF-006 | Messenger group posting | S | Not built, and group posting could not be confirmed on that platform |
| FR-NTF-007 | Email | S | Not built. No provider is chosen (OI-31, JPG) |
| FR-NTF-008 | Per-user channel preferences, with COA SLA alerts not mutable | R2 | Not built. No preferences table exists, so nothing can be muted |
| FR-NTF-009 | A delivery log with channel, status, attempts and error | M | Every channel attempt writes a `notification_log` row with status `sent`, `failed` or `skipped`, and the JPG panel lists it. The log stores no message body or secret |
| FR-NTF-010 | A fallback order when a channel fails | M | For staff, database notification polling every 30 s backs the socket. For volunteers, the app polls status every 60 s while the socket is down. A failed listener retries 3 times, 5 s then 15 s apart |
| FR-NTF-011 | More than 5 events in 30 seconds to one channel become one digest line | R2 | Not built |
| FR-NTF-012 | Rehearsal editions never post to real outside groups | M | For a rehearsal edition every outside channel is refused and logged as `skipped`, and in-app delivery still works |

Sources: `docs/02-functional-requirements.md` FR-NTF, `docs/13-notifications.md`.

### Reports and exports (FR-RPT)

All six report requirements are Release 2 and belong to the Reporting feature, which is not built.

Table: Reports and exports requirements {id=fr-rpt widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-RPT-001 | Official results PDF with standings and per-event results with verification stamps | R2 | Not built |
| FR-RPT-002 | Standings Excel workbook | R2 | Not built |
| FR-RPT-003 | Per-event result sheet PDF | R2 | Not built |
| FR-RPT-004 | Audit log export as CSV | R2 | Not built (OI-76) |
| FR-RPT-005 | Champion certification page (FR-VER-016) | R2 | Not built |
| FR-RPT-006 | A zip of all score sheet photos per day | R2 | Not built. Photos leave the server only inside the backup archive, and no off-server destination exists (OI-79) |

Sources: `docs/02-functional-requirements.md` FR-RPT, `CLAUDE.md` state.

### Settings, rehearsal and other (FR-SET)

These requirements cover the edition settings SSG owns, the rehearsal edition, time and language, the privacy notice and the overall scoring page.

Table: Settings, rehearsal and other requirements {id=fr-set widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-SET-001 | Edition name and dates editable by SSG (D17) | M | An SSG officer can change the name and dates and an audit row records it |
| FR-SET-002 | Release delay default of 120 minutes and a per-event override | M | A new edition has a delay of 120 minutes, and an event override replaces it for that event (FR-PUB-007) |
| FR-SET-003 | A tie-break rule editor with drag ordering | M | SSG reorders the rules and saves, and the standings recompute. As built the list is edited in place, and create and delete are refused |
| FR-SET-004 | A rehearsal edition: a copy of events and entries with fake accounts. Results never reach the public page or real groups | M | The release command and the snapshot skip rehearsal editions, and outside channels are refused for them. As built a rehearsal is not a copy of the real edition: `DemoRehearsalSeeder` builds an invented one with five rank events and one judged event (OI-75) |
| FR-SET-005 | `sems:rehearsal:reset` wipes rehearsal results and restarts the scenario | M | The command refuses an edition that is not a rehearsal, clears its results, keeps accounts and scenario, and deletes photo files only after the commit |
| FR-SET-006 | Time zone Asia/Manila, storage in UTC | M | Timestamps are stored in UTC and API responses carry ISO 8601 with `+08:00` |
| FR-SET-007 | A privacy notice editable by SSG and shown at the first volunteer and judge login | M | The notice SSG saves is shown after sign-in and must be acknowledged. While it is empty both apps stop at that screen and refuse to acknowledge a blank notice (OI-90, SSG, P1) |
| FR-SET-008 | Seed data: departments, categories, venues and sample events from the reference schedules | M | Seeding creates the departments, categories and venues. As built no real sample events are seeded. `DemoIntramuralsSeeder` builds a local demo edition from both schedules, for `local` and `testing` only (OI-75) |
| FR-SET-009 | English UI. Filipino labels are not planned | M | Every screen is in English (OI-22) |
| FR-SET-010 | The SSG page "Overall scoring" sets the method of the current edition and, for Percentage, one weight per category: 0.01 to 100.00, at most two decimals, total exactly 100.00, every category with a scored event weighted. Saving recomputes standings. The method and weights lock at the first approved final ranking (403). Only SSG saves | M | Weights of 40, 30 and 20 are refused with "Category weights total 90.00 percent. They must total exactly 100.00." and nothing changes. After an approved final ranking any change is refused with `403` and an `auth.denied` row. Nothing unlocks it (OI-100), a weight of 0 is refused (OI-101), and the tie-break list has no such lock (OI-102) |

Sources: `docs/02-functional-requirements.md` FR-SET, `docs/23-runbook.md` rehearsal, `app/Features/Editions/Actions/SaveOverallScoringAction.php`.

### Audit (FR-AUD)

The audit log is the record COA never had. Every state change and every refused privileged attempt is written in the same transaction as the change, and nothing in the application can edit or delete a row.

Table: Audit requirements {id=fr-aud widths=12,38,6,44}
| Id | Requirement | Pri | Acceptance criteria |
|---|---|---|---|
| FR-AUD-001 | An append-only audit table with no update or delete path in the code. The app's database user has no UPDATE or DELETE grant on it where hosting allows | M | No code path updates or deletes an audit row. The grant is pending on the real host (OI-70) |
| FR-AUD-002 | Fields: id, edition, actor type and id, action, subject type and id, before, after, reason, IP, user agent, time | M | Every row carries these fields. Before and after hold the changed fields only. No secret, token, PIN or password is ever written |
| FR-AUD-003 | A hash chain over the rows, checked nightly | S | Not built. The hash columns do not exist (OI-76) |
| FR-AUD-004 | A filterable audit viewer for COA and JPG, and an export for COA | M, R2 | The viewer is built in the COA and JPG panels and filters rows. The export is R2 and not built. Whether SSG may read it is open (OI-63, SSG and COA) |
| FR-AUD-005 | Audit rows are written in the same transaction as the change | M | A failed change leaves no audit row, and a committed change always has one |

Sources: `docs/02-functional-requirements.md` FR-AUD, `docs/11-verification-and-audit.md` audit specification.

