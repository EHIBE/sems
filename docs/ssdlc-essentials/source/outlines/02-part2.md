# Backend System Design

The back end keeps every fact SEMS knows: who may sign in, how an edition and its events are set up, every result version and the decisions COA took on it, the judges' scores, the computed standings and every version of the public document. It is one Laravel 13 application on one MySQL 8.4 database. The tests run the same migrations on SQLite in memory, so every table works on both engines.

Five rules shape the tables, and the rest of this section follows from them:

- **Exact numbers.** Points are `decimal(6,1)`, raw scores `decimal(8,3)` and weights `decimal(5,2)`. Nothing is stored as a float.
- **Time in UTC.** Every timestamp is stored in UTC and shown in Manila time, with `+08:00` in API answers.
- **Content is append-only.** Once a result version leaves the draft state, only its six lifecycle columns may change (D26). Result entries, verification decisions, locked judge scores, tie decisions and audit rows are never edited or deleted.
- **Standings are recomputed, never edited.** A change writes a new `standing_snapshots` row; no code updates an old one.
- **Every edition-specific row belongs to one edition**, directly or through its event, so a rehearsal edition never mixes with the real one.

## Entity Relationship Diagram

The database has 46 tables: 38 that belong to SEMS features and 8 that Laravel itself uses for the queue, cache and sessions. {fig:07-erd-overview} shows the feature tables and the foreign keys between them, grouped by the feature that owns each table.

![07-erd-overview](All SEMS feature tables and the foreign keys between them, grouped by owning feature. Result versions sit at the centre, with editions and events above them and standings, snapshots and the audit log below.)

The tables fall into five clusters that follow the life of a result:

1. **Reference and setup.** Departments, categories and venues are shared by every edition. An edition owns its tie-break rules and category weights. Users and judges are the identities.
2. **Events and schedule.** An edition has events. Each event has sessions at venues, entries of departments, a points table, assigned volunteers and rounds.
3. **Results and verification.** An event or a round has result versions, each with its entries and photos. COA claims a version and records decisions about it, and the event and each round point back at their official version.
4. **Judging.** A judged event has one judging setup with criteria and judge seats. Seats give scores per round and lock them, and a tabulation turns the locked scores into a result version.
5. **Output and record.** Standings snapshots, tie decisions and published snapshots hang off the edition. The audit log and the notification log record what happened.

Two relationships are circular. `events.official_version_id` and `rounds.official_version_id` point at `result_versions`, while each version points back at its event and round. One migration adds the two pointer keys after all three tables exist, which works on both engines.

The diagrams below show each feature on its own. Health owns no table, so it has no diagram.

### Accounts

![07-erd-accounts](The Accounts tables: users with an optional department, and the Sanctum tokens held by users or judges.)

Accounts keeps the people who sign in with a password, one role each, and the hashed tokens that the volunteer and judge apps carry.

### Editions

![07-erd-editions](The Editions tables: an edition with its ordered tie-break rules and its category weights.)

Editions keeps each intramurals edition with its kind, status, release delay and overall scoring method, its ordered tie-break rules and, for a Percentage edition, the weight of each category.

### Directory

![07-erd-directory](The Directory tables: departments, categories and venues, which every edition shares.)

Directory keeps the five departments with their codes, team names and colours, the event categories and the venues, all shared across editions.

### Events

![07-erd-events](The Events tables: an event with its sessions, entries, points table, volunteer assignments and the log of schedule changes.)

Events keeps each event with its scoring policy, its scheduled sessions, its competing entries, its points table, the volunteers assigned to it and an insert-only log of every reschedule.

### Submissions

![07-erd-submissions](The Submissions tables: result versions with their entries and photos, forfeit reports with their photos, and the stored idempotency keys.)

Submissions keeps the result versions and their entries, the score sheet and forfeit photos, the volunteers' forfeit reports and the first answer to each `Idempotency-Key`.

### Verification

![07-erd-verification](The Verification tables: the short-lived claim on a version under review and the append-only decisions about it.)

Verification keeps the short-lived claim a COA member holds on a version while reviewing it and the permanent record of every decision.

### Scoring

![07-erd-scoring](The Scoring table: rounds of an event and the pointer to each round's official version.)

Scoring keeps the rounds of an event in order, each with a pointer to its official round result.

### Judging

![07-erd-judging](The Judging tables: setup, criteria and judge seats of a judged event, the scores and locks per round, the tabulation, tally photos and unlock requests.)

Judging keeps the judges, the setup and weighted criteria of each judged event, the seats with their hashed PINs, the scores and round locks by revision, the tabulations, the tally photos and the unlock requests.

### Standings

![07-erd-standings](The Standings tables: computed standings snapshots and COA tie decisions, both attached to an edition.)

Standings keeps each computed standings table by edition and view (official, projected or released) and the manual orders COA records for departments that every rule left tied.

### PublicRanking

![07-erd-public-ranking](The PublicRanking table: numbered versions of the public standings document per edition.)

PublicRanking keeps every numbered version of the public standings document, which is also written to the file the public page reads.

### Notifications

![07-erd-notifications](The Notifications tables: the delivery log with its optional edition, and Laravel's database notifications read by the panel bell.)

Notifications keeps one log row per delivery attempt and the stored notifications that the bell in each panel reads.

### Audit

![07-erd-audit](The Audit table: the append-only audit log with its optional edition.)

Audit keeps one row for every state change and every denied privileged attempt: who acted, what changed, why, and when.

### Settings

![07-erd-settings](The Settings table: one value per key, global or for one edition.)

Settings keeps one value per setting key, either global or for one edition, and falls back to defaults in code when a row is missing.

### Framework

![07-erd-framework](The Laravel framework tables used by the database queue, cache and session drivers, and the migration log.)

The framework tables hold the queued jobs, the cache and its locks, the staff sessions and the migration log, because the queue, cache and sessions all run on the database driver.

Sources: docs/07-data-model.md; docs/ssdlc/source/outlines/07.md; database/migrations.

## Database Definition

The tables below describe all 46 tables in the live local MySQL schema. Each table starts with what it holds, the feature that owns it and whether its rows may change. Field Name is the column; Data Type and Size come from the MySQL type; Auto Increment marks the primary key that the database numbers itself; and Description says in plain words what the column holds, with the allowed values of enum columns. The full data dictionary, with defaults, keys and check constraints, is in the Database Design Document of the full SSDLC set (document 07) and in `docs/07-data-model.md`.

[[generated:database-definition]]

[[pagebreak]]

# Scoring and Standings Engine

Every number SEMS shows comes from a handful of pure engines. They take plain data and return plain data, and they touch no database, no clock and no randomness, so the same inputs always give the same output. This section is the SEMS counterpart of a recommendation engine: what goes in, how it is processed, what comes out, and how anyone can check the result.

No real point values exist yet. SSG has not entered the points tables, so every number in this section is illustrative. Not decided yet (OI-07, SSG).

Table: The pure engines {id=engines widths=26,16,58}
| Engine | Feature | Job |
|---|---|---|
| `ValidateRanking` | Scoring | Checks that a submitted ranking is a valid standard competition ranking |
| `ComputeEventPoints` | Scoring | Turns one final ranking into points per entry |
| `ComputeStandings` | Standings | Adds event points into department standings and orders them |
| `ComputeOverallScores` | Standings | Computes the overall score of a Percentage edition |
| `TabulateAverage` | Judging | Combines judge scores into one ranking per round |
| `SnapshotBuilder` | PublicRanking | Builds the public document from the released standings |
| `RefreshDirectoryIdentity` | PublicRanking | Refreshes department and category names and colours in a released document (D52) |

## Inputs

The engines read four kinds of fact, all from the database, gathered by the Actions that call them.

- **The results.** The entries of each counted final ranking: for each entry its department, its status (`competing`, `forfeit`, `disqualified` or `no_show`), its rank and an optional raw score. Raw scores are kept for display and review and never decide points.
- **The event rules.** Each event's points table (points by final place), its tie policy (`average`, `share_higher` or `share_lower`), its forfeit policy (`close_gap` or `keep_rank`) and its category.
- **The edition rules.** The ordered tie-break list, the stored COA tie decisions, the overall scoring method (`accumulated` or `percentage`) and, for a Percentage edition, the weight of each category.
- **The departments.** The five departments with their codes, team names and colours.

For a judged event the input is different: the criteria with their weights, the score scale, and one complete score sheet per active judge.

Only the final ranking of an event moves the standings. Round results carry no points (D12).

## Processing

### Number representation

Every engine works in integers and converts at the edge. That avoids float error and the missing decimal type in SQLite.

Table: Units used by the engines {id=units widths=26,22,22,30}
| Quantity | Stored as | Computed as | Example |
|---|---|---|---|
| Points | `decimal(6,1)` | Integer tenths | 7.5 points is 75 |
| Raw scores and judge values | `decimal(8,3)` | Integer thousandths | 8.5 is 8500 |
| Criterion and category weights | `decimal(5,2)` | Integer hundredths | 25.00 percent is 2500 |
| Overall and category score | Kept in the standings JSON | Integer hundredths of a percent | 43.75 percent is 4375 |

Every division uses the same round half up rule on non-negative integers: `intdiv(2 x numerator + denominator, 2 x denominator)`. It gives the nearest whole number and rounds an exact half up.

### Rank validation

A volunteer enters a rank for each competing entry. Tied entries share the best rank and the next rank skips by the number tied, so four entries with a tie for second read 1, 2, 2, 4. An entry that forfeited, was disqualified or did not show has no rank, and on MySQL a check constraint refuses a rank on any status other than `competing`. A gap in the ranks is allowed only where an entry status explains it.

### Event points, forfeits and ties

`ComputeEventPoints` turns one final ranking into points:

1. It refuses a negative table value, a duplicate entry, a competing entry with no rank, a rank below 1 and a rank above the number of entries.
2. Non-competing entries get no rank and 0 points and are listed after the competing ones.
3. The forfeit policy sets the displayed ranks. `close_gap` renumbers the competing entries from 1 in rank order and keeps ties. `keep_rank` keeps the ranks as entered, so a place left empty by a forfeit pays nobody. The default is `close_gap`, assumed as A2. Not decided yet (OI-06, SSG and COA).
4. Competing entries are grouped by displayed rank. A group of k entries at rank r occupies table rows r to r + k - 1, and a missing row counts as 0.
5. The tie policy decides the points of a group. `average` gives the mean of the occupied rows, rounded half up to the tenth (assumed as A1 and A14). `share_higher` gives everyone the best occupied row and `share_lower` the worst. The default policy is not decided yet (OI-05, SSG), and neither is the rounding rule (OI-57, SSG and COA).
6. Ranks 1, 2 and 3 carry gold, silver and bronze, and a shared rank counts for its shared number.

A points table must start at rank 1, have no gaps and never rise down the table. The Events Action checks that across rows, and a MySQL check keeps each value at 0 or more. An event with more entries than table rows pays 0 for the extra places.

### Standings and tie-breaks

`ComputeStandings` builds one of three views of the standings, each from a different set of versions.

Table: The three views of the standings {id=views widths=18,52,30}
| View | Versions counted | Who sees it |
|---|---|---|
| `official` | The official final ranking of each event (Approved or Locked) | COA, SSG, TVP, JPG |
| `projected` | The official version, else the newest Submitted or Under review version | Staff only, labelled as including unverified results (assumed as A4, OI-16) |
| `released` | Published versions only | The public page, through the release run |

The engine sorts the events by id, so the order of its input never matters, and runs `ComputeEventPoints` for each one. It adds each entry's line to its department: points, displayed rank, medal and category. A department's total is the sum of its lines in tenths. In a Percentage edition it then calls `ComputeOverallScores` (below). Finally it orders the departments and gives tied departments the same rank.

The ordering starts with all departments in one group and splits it by the leading value: total points, or in a Percentage edition the overall score. Each rule in the edition's list then splits every group that is still tied.

Table: Tie-break rules as the code applies them {id=tie-rules widths=24,76}
| Rule | Key, better first |
|---|---|
| `total_points` | Higher leading value. Always position 1 |
| `gold_count`, `silver_count`, `bronze_count` | More medals of that colour |
| `event_rank` | Better displayed rank in a named event; a department with no rank there sorts last |
| `category_points` | More raw points in a named category |
| `fewer_forfeits` | Fewer non-competing entries |
| `manual` | A stored COA tie decision for exactly that set of departments, newest first |

A group that no rule and no decision separates is reported as tied. It is never broken by row order: the standings show "Tied" until COA records a decision. Saving the tie-break list recomputes the official and projected standings at once. The list has no lock, so whether a change after a release is allowed is not decided yet (OI-102, SSG and COA).

### Accumulated and Percentage

Each edition has an overall scoring method (D51), set by SSG on the "Overall scoring" page.

- **Accumulated**, the default, orders departments by total points. It behaves exactly as SEMS did before the method existed.
- **Percentage** makes each category worth a set share of 100 percent. It suits an edition where one category's points tables are much larger than another's, so that category would otherwise decide the overall winner.

The Percentage formula in the code is formula M1, leader-relative, assumed as A17 with the rounding of A18 and the edge rules of A19. Confirming it is not decided yet (OI-99, SSG and COA). For each weighted category c and department d:

```
leader(c)          = highest category points of any department in c
contribution(d, c) = round_half_up( weight(c) x points(d, c) / leader(c) )
overall(d)         = sum over c of contribution(d, c)
```

The overall score is the sum of the rounded contributions, so the breakdown on the staff screens always adds up to it. A weighted category with no counted result adds 0 for everyone, and the other categories are not rescaled. Departments tied on the top points of a category each get the full weight. A counted event in a category without a weight stops the recompute, which fails closed rather than show a wrong table.

The weights must each be 0.01 to 100.00 and total exactly 100.00, and every category with a scored event must carry one (assumed as A20). Once any event of the edition has an approved final ranking, the method and weights are locked, and a save is refused and audited. Who may change them after the lock is not decided yet (OI-100, SSG and COA).

### Judged-event tabulation

`TabulateAverage` implements the `average` method, the only one built. `trimmed_mean` and `rank_sum` are Release 2, and the choice of method is not decided yet (OI-01, SSG). Tabulation refuses a setup whose method is still `unset`, and the round stays locked.

1. It checks that there is at least one entry, criterion and judge, that the weights run from 1 to 10,000 hundredths and total exactly 10,000, and that every sheet is complete with every value inside the scale.
2. For each entry the exact numerator is the sum over criteria of the weight times the sum of that criterion's values over all judges.
3. Entries are ranked by that numerator with exact integer comparison. Equal numerators share a rank and are flagged as tied, and the event's tie policy then applies.
4. The displayed total, on a 0 to 100 scale, is rounded half up to the thousandth and stored as the entry's raw score. Ranking never uses the rounded value.

The result equals the weighted total that the judges see: for each criterion, the mean across judges divided by the scale maximum, times the weight. With an illustrative scale of 0 to 10, weights 30, 40 and 30, and scores 9.0, 8.5 and 8.5, the total is 27 + 34 + 25.5 = 86.5.

The last judge's lock tabulates the round into a new result version in the same transaction. That version starts as Submitted and goes through COA like any other result.

## Outputs

The engines produce three outputs, each stored before anyone sees it.

- **Event points per entry**, with the displayed rank and medal, inside the standings document.
- **A standings table per view**, stored as a new `standing_snapshots` row with its `inputs_hash`. Each row holds the department totals, ranks, medals, counted events, forfeit counts, ties and the points breakdown per event; a Percentage edition adds the overall score and each category's contribution. The stored document is schema version 2 and still reads version 1.
- **The public document**, built by `SnapshotBuilder` from the released standings and stored as a new `published_snapshots` version. It holds department standings and the last 20 released results only, with no personal data.

A recompute writes a new row only when the input hash differs from the latest row of that view. These events trigger one:

Table: What triggers a recompute {id=recompute-triggers widths=50,22,28}
| Trigger | Views | Where |
|---|---|---|
| COA approves a final ranking, a correction or a reopened result | Official, projected | Verification |
| COA records a tie decision | Official, projected | Standings |
| SSG saves the tie-break list or the overall scoring method | Official, projected | Editions |
| SSG changes a department's identity or a category name | Official, projected, every open edition | Directory (D52) |
| A release run publishes at least one version | Released | PublicRanking |
| A COA member presses the recompute button | Official, projected | COA standings page |

## Explainability

Nobody has to trust the standings on faith. Every number can be traced back to a COA decision and recomputed.

- **Breakdown on the staff screens.** The standings pages of COA, SSG and TVP open a breakdown per department: by event, and in a Percentage edition first by category, for example "Sports (weight 25.00 %): 5000.0 points, category score 100.00 %, adds 25.00 %".
- **Reproducible.** The engines are pure and sort their inputs, so a recompute from the same facts gives the same table and the same `inputs_hash`. A nightly recompute-and-compare check is designed and not built (OI-66, JPG).
- **Ties in words.** A tie that no rule breaks is shown as tied, with a note such as "BC and CEAT are tied on points and every tie-break rule. COA will decide."
- **Corrections in the open.** A corrected result carries the Corrected tag on the public page, with the previous ranks shown for 24 hours.
- **The audit trail.** Each approval, correction, tie decision, method save and release run writes an audit row with the actor, the change and the reason.

## Worked examples

These examples come from `docs/09-scoring-rules.md`. Unless stated otherwise the illustrative points table is rank 1 = 10, 2 = 8, 3 = 6, 4 = 4 and 5 = 2.

#### EX-A. A clean final ranking (illustrative)

Table: EX-A, clean final ranking {id=ex-a widths=34,33,33}
| Entry | Rank | Points |
|---|---|---|
| BC | 1 | 10 |
| CEAT | 2 | 8 |
| CEAS | 3 | 6 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

#### EX-B. A tie for second under `average` (illustrative)

BC and CEAS occupy places 2 and 3 and share (8 + 6) / 2 = 7. The next entry is 4th.

Table: EX-B, tie for second under average {id=ex-b widths=34,33,33}
| Entry | Rank | Points |
|---|---|---|
| CEAT | 1 | 10 |
| BC | 2 (tied) | 7 |
| CEAS | 2 (tied) | 7 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

#### EX-C. A forfeit under `close_gap` (illustrative)

Table: EX-C, a forfeit under close_gap {id=ex-c widths=25,25,25,25}
| Entry | Status | Rank | Points |
|---|---|---|---|
| BC | competing | 1 | 10 |
| CEAT | competing | 2 | 8 |
| CEAS | competing | 3 | 6 |
| SHS | competing | 4 | 4 |
| CHS | forfeit | none | 0 |

#### EX-D. Accumulated standings after EX-A, EX-B and EX-C (illustrative)

Table: EX-D, accumulated standings after three events {id=ex-d widths=20,14,14,14,20,18}
| Department | EX-A | EX-B | EX-C | Total | Rank |
|---|---|---|---|---|---|
| BC | 10 | 7 | 10 | 27 | 1 |
| CEAT | 8 | 10 | 8 | 26 | 2 |
| CEAS | 6 | 7 | 6 | 19 | 3 |
| SHS | 4 | 4 | 4 | 12 | 4 |
| CHS | 2 | 2 | 0 | 4 | 5 |

If two departments both totalled 27, the next rule in the list would decide: with `gold_count` second, the one with more golds ranks higher (EX-E).

#### EX-H. Accumulated against Percentage on the same results (illustrative)

This example shows why the Percentage method exists. The weights are Sports 25, Academic 25, Socio-Cultural 25 and Hiyas 25. The Sports table pays 50000, 30000, 20000, 10000 and 0; Academic pays 20000, 12000, 5000, 3000 and 0; Socio-Cultural pays 800, 800, 400, 0 and 0, with CEAS and SHS tied for 1st. Hiyas has no result yet. The weights and tables are illustrative (OI-99, OI-101).

Table: EX-H, accumulated points {id=ex-h1 widths=14,20,20,20,13,13}
| Department | Sports | Academic | Socio-Cultural | Total | Rank |
|---|---|---|---|---|---|
| BC | 50000 (1st) | 5000 (3rd) | 400 (3rd) | 55400 | 1 |
| CEAT | 30000 (2nd) | 20000 (1st) | 0 | 50000 | 2 |
| CEAS | 20000 (3rd) | 12000 (2nd) | 800 (1st, tied) | 32800 | 3 |
| SHS | 10000 (4th) | 3000 (4th) | 800 (1st, tied) | 13800 | 4 |
| CHS | 0 (5th) | 0 (5th) | 0 | 0 | 5 |

Under Accumulated, BC leads because the Sports table is the largest. Under Percentage each category adds at most 25.00, and the order changes.

Table: EX-H, percentage contributions {id=ex-h2 widths=16,14,14,16,12,16,12}
| Department | Sports | Academic | Socio-Cultural | Hiyas | Overall | Rank |
|---|---|---|---|---|---|---|
| CEAS | 10.00 | 15.00 | 25.00 | 0.00 | 50.00 | 1 |
| BC | 25.00 | 6.25 | 12.50 | 0.00 | 43.75 | 2 |
| CEAT | 15.00 | 25.00 | 0.00 | 0.00 | 40.00 | 3 |
| SHS | 5.00 | 3.75 | 25.00 | 0.00 | 33.75 | 4 |
| CHS | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 5 |

CEAS and SHS share the Socio-Cultural lead, so each gets the full 25.00. Hiyas has no counted result, so it adds 0 to everyone. In engine units BC's Academic contribution is `intdiv(2 x 2500 x 50000 + 200000, 2 x 200000)`, with points in tenths, = 625 hundredths, that is 6.25.

One example stays open on purpose. With a table of 10, 7, 4, 2 and 1 and a three-way tie for second, the mean is 13 / 3 = 4.333, which `decimal(6,1)` cannot hold. The engine rounds it to 4.3 each, so the tied entries share 12.9 points instead of 13 (EX-G). That stays as built until the rounding rule is decided (OI-57, SSG and COA).

Sources: app/Features/Scoring/Actions/Engines/ComputeEventPoints.php; app/Features/Standings/Actions/Engines/ComputeStandings.php; ComputeOverallScores.php; app/Features/Judging/Actions/Engines/TabulateAverage.php; docs/09-scoring-rules.md; docs/10-judging-rules.md; D12, D51, A1, A2, A4, A14, A17 to A20.

[[pagebreak]]

# Frontend System Design

SEMS has three kinds of front end, and each talks to the back end in its own way. The four staff panels are Filament pages in the browser, rendered by Livewire over a session cookie. The volunteer and judge apps are standalone Vue PWAs that call `/api/v1` with a Sanctum bearer token, keep an outbox on the phone and send each create with an `Idempotency-Key`. The public page is an Inertia page at `/` that holds no session and polls the static file `/board/standings.json` every 30 seconds, which nginx serves with an ETag. Whatever the door, every write goes through the same Action, so a rule is checked once.

This section describes how data moves between the people who use SEMS and the tables behind it, as a data flow diagram in Gane and Sarson notation: rectangles are external entities, numbered rounded boxes are processes, and open-ended boxes are data stores named after the real tables.

## Data Flow Diagram

{fig:e-dfd-context} shows SEMS as a single process with everyone and everything that exchanges data with it. The password breach service is the one outside system: in production, a new password is checked against it by sending only the first five characters of the password's SHA-1 hash. Without network access to that service the check fails open (drift 12).

![e-dfd-context](SEMS as one process with its eight external entities: SSG, volunteers, judges and COA on the left; JPG, TVP, the public and the password breach service on the right; and what flows each way.)

{fig:e-dfd-level1} opens SEMS into its six processes. Each process sits on its own row with the people it serves on the left and the tables it reads or writes beside it. A table that several processes share is drawn again next to each one and carries a second stripe, so D7 `result_versions` appears beside the four processes that touch it.

![e-dfd-level1](The six SEMS processes, from sign-in and setup through result submission, judging and COA verification to the standings and the public release, with the tables D1 to D13 each process reads and writes.)

Each store in the figure is named after its main table. Several stores stand for a main table and the tables that belong to it.

Table: Data stores in the diagram {id=dfd-stores widths=10,30,60}
| Store | Main table | Tables it also stands for |
|---|---|---|
| D1 | `users` | `sessions` for staff sign-in |
| D2 | `personal_access_tokens` | None |
| D3 | `editions` | `tie_break_rules`, `edition_category_weights` |
| D4 | `departments` | `categories`, `venues` |
| D5 | `events` | `event_sessions`, `event_entries`, `points_table_rows`, `volunteer_assignments`, `rounds`, `schedule_changes` |
| D6 | `judge_assignments` | `judges`, `judging_setups`, `criteria` |
| D7 | `result_versions` | `result_entries`, `tabulations` |
| D8 | `attachments` | None |
| D9 | `forfeit_reports` | None |
| D10 | `judge_scores` | `judge_round_locks` |
| D11 | `verification_decisions` | `verification_claims` |
| D12 | `standing_snapshots` | `tie_decisions` |
| D13 | `published_snapshots` | The file `storage/app/board/standings.json` |
| D14 | `audit_log` | Written by every process; not drawn |

Two tables are left out of the drawing to keep it readable: `idempotency_keys`, which 3.0 writes for every volunteer create, and the notification tables, which a queued listener writes after each process commits. Both appear in the flow tables below.

## Process Definition

### 1.0 Sign in and manage accounts

This process lets every person who works in SEMS prove who they are and keeps their accounts. Staff sign in to their panel with email and password and get a session; a volunteer signs in to the volunteer app with username and password and gets a token that lasts 14 days. JPG creates the staff accounts and SSG creates the volunteer accounts, each with a generated password that must be changed at first sign-in. A deactivated account cannot sign in and loses its tokens and sessions. Only the SHA-256 hash of a token is stored, and the plain token, with the prefix `sems_`, is shown once. Every sign-in, failed sign-in and account change writes an audit row.

### 2.0 Set up edition and events

This process is SSG's preparation work. SSG creates the edition with its dates and release delay, keeps the five departments, the categories and the venues, and sets the tie-break list and the overall scoring method. For each event SSG sets the category, the scoring format and policies, the sessions, the competing entries, the points table, the rounds and the assigned volunteers. For a judged event SSG sets up the judging method, the score scale, the weighted criteria and the judge seats, and SEMS shows each judge's PIN once. Once an event's final ranking is approved, its scoring policy, points table and entries can no longer change (D44). A change to a department or a category name refreshes the public page through 6.0 (D52).

### 3.0 Submit results and photos

This process carries a result from the venue into SEMS. The volunteer app downloads the volunteer's assigned events with their entries, sessions and points table, and the volunteer enters the final ranking or a round result, adds photos of the score sheet and may report a forfeit. Everything goes first into the outbox on the phone and is sent when a signal returns, each create with its own `Idempotency-Key`, so a retry never makes a second result. The server checks the assignment, the event lock and the ranking, stores a new result version in the Submitted state with its entries, and answers with the version's state. The volunteer may edit a sent result within the edit window, 10 minutes as assumed in A3 (OI-14, SSG and COA), by sending the expected version number; a mismatch gets 409. Photos are re-encoded to JPEG or WebP, stripped of metadata, limited to 1.5 MB and kept on a private disk.

### 4.0 Score and tabulate judged rounds

This process runs a judged event. A judge signs in with a handle and the six-digit PIN of their seat, and gets a token tied to that one event; repeated wrong PINs lock the judge out for a while (D32). The judge app shows the round's entries in performance order, the criteria with their weights and the scale, and the judge saves draft scores as they go. Locking the round freezes that revision of the judge's scores. When the last active judge locks, SEMS tabulates the round in the same transaction and writes a new result version in the Submitted state, which then goes to COA. A judge only ever sees their own scores; no answer contains another judge's data.

### 5.0 Verify results

This process is COA's gate, and only a COA member can run it. The queue lists waiting results oldest first. Opening one claims it for 10 minutes, so two members do not review the same result. COA compares the entries with the score sheet photos and approves, rejects with a reason, or corrects and approves; a correction never edits the submitted version but adds a new one and marks the old one superseded. COA also resolves forfeit reports, records forfeits and disqualifications, waives missing photos, reopens an approved result with a reason, and locks an event when its results are final. Every decision is a permanent row with the states before and after and the reason. An approval sets the release time, moves the event's official pointer and triggers a standings recompute.

### 6.0 Compute standings and release

This process turns verified results into standings and, after the release delay, into the public page. After each approval, tie decision or rules change it recomputes the official and projected standings from the counted versions, the points tables, the edition rules and the departments. Every minute the scheduler runs `sems:release-due`, which marks the approved versions whose release time has passed as published, computes the released standings and stores the next numbered version of the public document, all in one transaction, then writes the file after the commit. The public page reads that file without signing in. TVP sees the official and projected standings in its panel and gets a "Public release done" notice. A rehearsal edition never publishes. When SSG changes a department's identity or a category name, this process republishes the last released standings with only the identity refreshed, and releases nothing new (D52).

## Data Flow Definition

The tables list the real fields that move, as the migrations, the Form Requests and the API resources name them. S marks the source of a flow and D its destination.

### 1.0 Sign in and manage accounts

Table: Data flows of 1.0 Sign in and manage accounts {id=flow-1 widths=24,24,52}
| Data Flow | Source (S) / Destination (D) | Details |
|---|---|---|
| Staff sign-in | S: Staff user | email, password, remember (the panel login form) |
| Staff session | D: Staff user | Session cookie; `sessions` row: id, user_id, ip_address, user_agent, payload, last_activity |
| Volunteer sign-in | S: Volunteer | username, password (`POST /api/v1/auth/volunteer/login`) |
| Issued token | D: Volunteer | token (shown once), expires_at, abilities, user {kind, id, name, username, role, department {id, code, name, team_name}, must_change_password} |
| Password change | S: Staff user or Volunteer | current_password, password (`POST /api/v1/me/password` or the panel page) |
| Account check | S: D1 users | username or email, password (hash), role, active, must_change_password, department_id |
| Account record | D: D1 users | name, username, email, password (hash), role, department_id, active, must_change_password |
| Token record | D: D2 personal_access_tokens | tokenable_type, tokenable_id, name (`volunteer-pwa`), token (SHA-256 hash), abilities (`volunteer`), expires_at, last_used_at |
| Profile | D: Volunteer | kind, id, name, username, role, department, must_change_password, abilities (`GET /api/v1/me`) |
| Audit row | D: D14 audit_log | actor_type, actor_id, action, subject_type, subject_id, ip, user_agent, occurred_at; edition_id is null for a failed sign-in |

### 2.0 Set up edition and events

Table: Data flows of 2.0 Set up edition and events {id=flow-2 widths=24,24,52}
| Data Flow | Source (S) / Destination (D) | Details |
|---|---|---|
| Edition settings | S: SSG officer | name, year, starts_on, ends_on, status, kind, release_delay_minutes |
| Edition rules | S: SSG officer | tie-break list: position, rule_type, param_event_id, param_category_id; overall_scoring_method; weights: category_id, weight |
| Edition record | D: D3 editions | `editions`, `tie_break_rules` and `edition_category_weights` rows with the fields above |
| Department details | S: SSG officer | code, name, team_name, color_fill, color_text, color_outline, logo_path; category slug, name, color_token, sort; venue name, notes |
| Department record | D: D4 departments | `departments`, `categories` and `venues` rows with the fields above |
| Event setup | S: SSG officer | name, category_id, scoring_format, is_scored, is_judged, tie_policy, forfeit_policy, round_rule, release_delay_override |
| Event details | S: SSG officer | sessions: venue_id, starts_at, ends_at, label, day_number; entries: department_id, label; points table: rank, points; rounds: name, sequence, kind, entry_order; volunteers: user_id, is_primary |
| Event records | D: D5 events | `events`, `event_sessions`, `event_entries`, `points_table_rows`, `rounds`, `volunteer_assignments` rows; each reschedule adds a `schedule_changes` row: event_session_id, changed_by, before, after |
| Judging setup | S: SSG officer | method, scale_min, scale_max, scale_step; criteria: name, weight, sequence; judges: name, handle, affiliation |
| Judge seats | D: D6 judge_assignments | judging_setup_id, judge_id, pin_hash, pin_issued_at, removed_at |
| Generated PIN | D: SSG officer | The six-digit PIN of a seat, shown once and never stored in clear text |
| Outcome | D: SSG officer | A success notification, or the refusal with its reason |
| Identity change | D: 6.0 Compute standings and release | A saved change to a department's code, name, team name or colours, or a category name, inside the same transaction (D52) |
| Audit row | D: D14 audit_log | action, subject, before, after, reason |

### 3.0 Submit results and photos

Table: Data flows of 3.0 Submit results and photos {id=flow-3 widths=24,24,52}
| Data Flow | Source (S) / Destination (D) | Details |
|---|---|---|
| Assignments | D: Volunteer | id, name, category, is_primary, next_starts_at, venue, locked, rehearsal (`GET /api/v1/volunteer/assignments`) |
| Assignment and entries | S: D5 events | volunteer_assignments.user_id, events.locked_at, event_entries, event_sessions, points_table_rows, rounds |
| Event detail | D: Volunteer | id, name, category, rehearsal, sessions {id, starts_at, ends_at, venue}, entries {id, department_code, department_name, team_name, label}, points_table {rank, points}, rounds {id, name, sequence, kind}, latest {round_id, version_number, state, rejection_reason} |
| Result submission | S: Volunteer | Idempotency-Key header; client_uuid, round_id, client_created_at, entries {event_entry_id, status, rank, raw_score}, remarks, photos_expected |
| Result edit | S: Volunteer | expected_version_number, client_uuid, and the same entries, remarks and photos_expected (`PUT /api/v1/volunteer/results/{version}`) |
| Version record | D: D7 result_versions | event_id, round_id, version_number, state (`submitted`), client_uuid, created_by, remarks, client_created_at, photos_expected, submitted_at; `result_entries`: event_entry_id, status, rank, raw_score |
| Latest version | S: D7 result_versions | version_number and state, checked against expected_version_number and the edit window |
| Result state | D: Volunteer | id, event_id, version_number, round_id, state, corrected, entries, remarks, photos_expected, photos_pending, submitted_at, rejection_reason |
| Photo upload | S: Volunteer | photo (JPEG or WebP, at most 1.5 MB), Idempotency-Key header |
| Photo record | D: D8 attachments | result_version_id or forfeit_report_id, kind, disk, path, mime, size, sha256 |
| Photo answer | D: Volunteer | id, result_version_id, forfeit_report_id, kind, mime, size, created_at |
| Forfeit report | S: Volunteer | event_entry_id, reason, Idempotency-Key header |
| Report record | D: D9 forfeit_reports | event_id, event_entry_id, reported_by, reason, status (`reported`) |
| Stored answer | D: idempotency_keys (not drawn) | key, actor_id, route, request_hash, response_status, response_body, expires_at (seven days) |
| Audit row | D: D14 audit_log | action, subject, after, ip, user_agent |

### 4.0 Score and tabulate judged rounds

Table: Data flows of 4.0 Score and tabulate judged rounds {id=flow-4 widths=24,24,52}
| Data Flow | Source (S) / Destination (D) | Details |
|---|---|---|
| Judge sign-in | S: Judge | handle, pin (`POST /api/v1/auth/judge/login`) |
| Seat check | S: D6 judge_assignments | pin_hash, removed_at; judges.handle, failed_attempts, locked_until; judging_setups and criteria for the round sheet |
| Judge token | D: Judge | token (shown once), expires_at, abilities (`judge:event:{id}`), judge {handle, name, assignment_id} |
| Token record | D: D2 personal_access_tokens | tokenable_type (Judge), tokenable_id, name (`judge-pwa`), token (SHA-256 hash), abilities, expires_at |
| Assignments | D: Judge | assignment_id, event {id, name}, rounds {id, name, sequence, locked} |
| Round sheet | D: Judge | id, name, entries {id, department_code, department_name, order}, criteria {id, name, weight}, scale {min, max, step}, lock {locked, locked_at} |
| Draft scores | S: Judge | revision, scores {event_entry_id, criterion_id, value} (`PUT /api/v1/judge/rounds/{round}/scores`) |
| Score rows | D: D10 judge_scores | judge_assignment_id, round_id, event_entry_id, criterion_id, revision, value |
| Own scores | D: Judge | scores {event_entry_id, criterion_id, value}, revision, locked |
| Round lock | S: Judge | The round (`POST /api/v1/judge/rounds/{round}/lock`) |
| Lock record | D: D10 judge_scores | `judge_round_locks`: judge_assignment_id, round_id, revision, locked_at |
| Lock answer | D: Judge | locked, revision, locked_at |
| Locked scores | S: D10 judge_scores | Every active seat's values of the locked revision |
| Tabulated result | D: D7 result_versions | `tabulations`: round_id, method, inputs_hash, output, result_version_id; a version with state `submitted`, client_uuid and created_by null, and `result_entries` with rank and raw_score |
| Audit row | D: D14 audit_log | actor_type (judge or system), action, subject, after |

### 5.0 Verify results

Table: Data flows of 5.0 Verify results {id=flow-5 widths=24,24,52}
| Data Flow | Source (S) / Destination (D) | Details |
|---|---|---|
| Queue | D: COA member | Waiting versions oldest first: event, category, scope, version, age, result path |
| Open for review | S: COA member | The version to review |
| Claim | D: D11 verification_decisions | `verification_claims`: result_version_id, claimed_by, claimed_at, expires_at (10 minutes by default) |
| Version under review | S: D7 result_versions | state, version_number, corrected, remarks, photos_expected, submitted_at, result_entries, earlier versions |
| Photos | S: D8 attachments | path, mime, size, kind, served only through the authorised route |
| Version with photos | D: COA member | The entries beside the score sheet photos, with zoom and rotate |
| Decision | S: COA member | approve; reject with reason; correct and approve with entries {status, rank, raw_score} and reason; forfeit or disqualify; waive photos; reopen; discard reopen; lock; note |
| State change | D: D7 result_versions | state, approved_at, release_at, locked_at; a correction adds a version with corrected set and moves the old one to `superseded`; events.official_version_id moves |
| Report status | S and D: D9 forfeit_reports | status from `reported` to `confirmed` or `dismissed` |
| Decision record | D: D11 verification_decisions | result_version_id, decided_by, decision, from_state, to_state, reason |
| Outcome | D: COA member | A success notification, or the refusal with its reason |
| Notification | D: SSG, COA, TVP and the volunteer (not drawn) | type (for example `result.approved`), edition, event, category, status, summary, url, occurred_at; a `notification_log` row per attempt |
| Audit row | D: D14 audit_log | action, subject, before, after, reason |

### 6.0 Compute standings and release

Table: Data flows of 6.0 Compute standings and release {id=flow-6 widths=24,24,52}
| Data Flow | Source (S) / Destination (D) | Details |
|---|---|---|
| Edition rules | S: D3 editions | kind, status, release_delay_minutes, overall_scoring_method; tie_break_rules; edition_category_weights |
| Identity | S: D4 departments | code, name, team_name, color_fill, color_text, color_outline; category names |
| Points tables | S: D5 events | points_table_rows rank and points; tie_policy, forfeit_policy, category_id, release_delay_override |
| Counted versions | S: D7 result_versions | Official versions (`approved` or `locked`), and for the projected view the newest `submitted` or `under_review` one; result_entries status and rank; release_at |
| Published mark | D: D7 result_versions | published_at on each approved version whose release_at has passed |
| Tie decisions | S: D12 standing_snapshots | `tie_decisions`: department_ids, decided_order, decided_by, reason |
| Standings rows | D: D12 standing_snapshots | edition_id, view (`official`, `projected` or `released`), computed_at, rows (schema version 2), inputs_hash |
| Snapshot | D: D13 published_snapshots | edition_id, version, payload; the same document written to the file after the commit |
| standings.json | D: Public viewer | edition {id, name, year}, generated_at, version, final, scoring_method (Percentage only), standings {rank, department {code, name, team_name, colors}, points, score_percent, gold, silver, bronze, events_counted, tied}, recent {event, category, ranks, released_at, corrected, previous_ranks}, notes |
| Staff standings | D: TVP staff | The official and projected rows with the breakdown per event and category |
| Release notice | D: TVP staff | `release.completed` message: type, edition, event, category, status, summary, url, occurred_at |
| Audit row | D: D14 audit_log | `standings.recomputed`, or `release.run` with the released versions; a republish carries the reason `department_identity_changed` or `category_name_changed` |

Sources: app/Features/*/Api/Requests; app/Features/*/Api/Resources; docs/08-api.md; docs/12-realtime-and-offline-sync.md; docs/14-public-ranking.md; docs/ssdlc/source/data/schema; docs/ssdlc/source/outlines/08.md.

[[pagebreak]]

# User Interface and User Experience Design

SEMS has three kinds of screen, each shaped around the one thing its user must do quickly. Four staff panels run on laptops and tablets, two phone apps serve volunteers and judges at the venues, and one public page serves phones around campus and TV screens across a gym. Every surface wears the same look, which we call the Infield: an athletics track in NDDU green with white lane lines, white bib plates, and gold kept for one thing per screen. The screenshots are of the local build, not of a production host.

## Final User Interface Design

### Public: standings board

The public page at `/` needs no sign-in. Five lanes run across the green field, one per department, with each department's bib placed along its lane at its share of the leader's points and the points and the gap to the leader at the end. A "Live" pill, the "Updated" time in Manila time and one sentence that states the race sit above the lanes, and the released results appear below on podium steps along a release timeline.

![e-ui-public-board](The public standings page on a laptop, with the five department lanes, the leader in gold and the latest released results below.)

### Public: on a phone

On a phone the page keeps one column with 16 px side margins under a sticky green header, and the lanes stay readable without sideways scrolling. The page says its edge cases in words: before the first release, a tie ("COA will decide"), a correction with the previous ranks for 24 hours, no connection, and the final standings of a closed edition. In a Percentage edition the lanes and gaps run on the overall score in percent.

![e-ui-public-phone](The public standings page on a phone, one column under the sticky green header.)

### Public: TV mode

TV mode, at `?tv=1` or through its toggle, fills the screen with the infield, every lane, a clock and the update time. Every size scales with the screen height so the board reads from across a gym, and the controls hide until the pointer moves.

![e-ui-public-tv](TV mode of the public page, with every lane, the clock and the update time sized for a screen across a gym.)

### Staff: sign-in

All four panels share the SEMS login. A green band carries the SEMS mark, the organisation's logo on a white bib plate, its name and its purpose, and the form is headed "Sign in to SEMS SSG" (or JPG, COA, TVP). The privacy notice appears under the form once SSG has written it.

![e-ui-staff-login](The staff sign-in page, with the organisation's plate and purpose in the green band beside the sign-in form.)

### SSG: dashboard

The SSG panel opens on its dashboard with "Awaiting results" first, so the officer sees at once which events still owe a result. Below it come the event status overview, the upcoming releases, the standings by department, the results by state and the edition overview. Figures appear as ruled reading rows rather than a grid of stat cards.

![e-ui-ssg-dashboard](The SSG dashboard with the awaiting results and event status reading rows at the top.)

### SSG: events

The events list shows each event of the edition with its category, format, whether it is scored or judged, its number of sessions and whether it is locked, with a "New event" button. The event form is grouped into Identity, Scoring policy and Release sections, and the event's sessions, entries, points table and volunteer assignments are managed below the form. Once the final ranking is approved, the scoring policy, points table and entries are read-only.

![e-ui-ssg-events](The SSG events list and event form, with the sessions, entries, points table and volunteers managed below it.)

### SSG: overall scoring

The "Overall scoring" page sets the edition's method: "Accumulated points" or "Percentage-based". For Percentage, a list of categories with their weights shows a running line "Total: x of 100.00 percent." and saves with "Save overall scoring". After the first approved final ranking the page shows a "Locked" section and no save button.

![e-ui-ssg-overall-scoring](The SSG overall scoring page with the method choice and the category weights adding up to 100 percent.)

### COA: verification queue

The COA panel opens on the queue, oldest result first, with each result's event, scope, age and result path. A badge on the menu counts the waiting results and turns to the warning colour when one is overdue, so the command table can see the backlog from across the room.

![e-ui-coa-queue](The COA verification queue, oldest result first, with the waiting count on the menu.)

### COA: result review

The review page puts the submitted entries beside the score sheet photos, which COA can zoom and rotate. The actions are "Open for review", "Approve", "Reject", "Correct and approve", "Forfeit or disqualify", "Waive photos", "Reopen" and "Add note", and every one that changes a result asks for a reason where the rules require one. Earlier versions of the same result are listed with their states.

![e-ui-coa-review](The COA review page, with the entries on one side, the score sheet photo on the other and the decision actions below.)

### TVP: live feed

The TVP panel opens on the live feed. Each row shows the status badge with the result path, the event, category, scope, result, a note, the update time in Manila time and a ready summary to copy for posting. The feed refreshes every 30 seconds and filters by status, category and day.

![e-ui-tvp-feed](The TVP live feed with the status and result path of each result and the summary column for posting.)

### JPG: system health

The "System health" page shows one card each for the queue, the scheduler, the release, realtime, the backup and the disk, and refreshes every 30 seconds. Each card shows its reading and its status in words. "Refresh and check Reverb" tests the realtime server on demand, and "Thresholds and flags" leads to the settings behind the cards.

![e-ui-jpg-health](The JPG system health page with its cards for queue, scheduler, release, realtime, backup and disk.)

### Volunteer: sign in

The volunteer app opens on "Sign in" under the green header, with a username and a password field. After the first sign-in the volunteer changes the generated password and accepts the privacy notice. A blank notice cannot be accepted, so no volunteer gets past that step until SSG writes it (OI-90, SSG).

![e-ui-volunteer-login](The volunteer app sign-in screen with the username and password fields.)

![e-ui-volunteer-privacy](The privacy notice step after sign-in. The local demo shows a placeholder text, because the real notice is not written yet.)

### Volunteer: my events

"My events" sorts the volunteer's assigned events into Today, Upcoming and Finished. Each event card shows the next session, the venue and the result path, so the volunteer sees a result move from Sent to Verified to Released. A sync pill in the header always says whether anything is waiting to send.

![e-ui-volunteer-events](My events on the volunteer app. The local test volunteer has no event assigned today, so the screen shows its empty state.)

### Volunteer: result form

The result form puts the ranking first and asks for one tap per place: "Go down the sheet. For each place, tap the team that finished there. Tap two teams on one place for a tie." Each department appears as a bib chip with its code and team name, and photos of the score sheet are added before the review step. The send step says the result can still be changed for 10 minutes after it is sent.

The result form is not pictured. The local test volunteer has no assigned event, so the form could not be opened without changing data.

### Judge: sign in and score entry

The judge app shows one entry at a time, "Entry 3 of 5" with the department chip, and one row per criterion with its weight. "Your total" stays on the first screen and reads out of the real maximum, and a line confirms "Your scores are saved." or "Saved on this device, waiting to be sent.". Review ends in one gold action, lock.

A judge reaches this screen only after signing in with a handle and a six-digit PIN from the judge card. PINs are shown once when SSG creates them, so the score entry screen is not pictured; the sign-in screen is.

![e-ui-judge-login](The judge app sign-in screen with the handle and the six-digit PIN.)

## User Interface and User Experience Description

The design follows five product principles from `PRODUCT.md`, plus the Infield look recorded in `DESIGN.md`, which we derived from the shipped code.

- **Verified is the only truth.** Unverified results are labelled loudly on every staff screen, and the public page never shows them. The result path, Sent, Verified and Released, appears wherever a result's state already appears: the COA queue, the TVP feed, the SSG result monitor and the volunteer app.
- **Venue first.** The phone apps use large targets (at least 44 px, 56 px for the volunteer's rank controls), 16 px body text, little typing and one primary action per screen. Nothing typed at a venue is lost: every result, photo and score goes into the outbox first, and a new app version waits for a tap so the app never reloads in the middle of a result.
- **Status is always visible.** Every badge, the sync pill and the result path carry words and an icon as well as a colour. The sync pill reads Waiting to send, Sending, Sent, Not sent or Needs a decision, with a count. When the server refuses an item, the app shows the reason and lets the volunteer fix or discard it; it never merges a conflict on its own.
- **Fair and blind.** No screen shows what its role may not see. A judge never sees another judge's scores, and the public page holds no personal data, judge identities, volunteer names or photos, sets no cookie and runs no analytics.
- **Fast on a cheap phone, readable on a TV.** The apps use the phone's own font and load no third-party origin. The public page uses tabular figures so columns line up, and TV mode scales to the screen height.
- **Consistency.** One palette file serves the public page and both apps, with light and dark modes from the same tokens. Gold marks only the leader or the next action and is never used as text. Department colours are data, shown as a stripe or a dot beside the code and team name. Each panel carries its organisation colour as a 4 px bar and shares one shell, so a person who knows one panel can find their way in another.
- **Role-specific landing.** Each person lands on the screen they need first: COA on the queue, TVP on the live feed, SSG on awaiting results, JPG on health, volunteers on today's events, and a judge on the one active round when there is only one.
- **Clear feedback.** Panel actions answer with a success notification or the refusal and its reason. Motion is short, 120 to 240 ms, and reduced motion turns every animation off.

Our target is WCAG 2.2 AA on the public page and both apps. Contrast is tested in code for every kit and public colour pair in light and dark, but the panel colours are not. None of the screens has yet been tried on a real phone, in sunlight, with a screen reader, with a keyboard only, at 200 percent zoom or on a TV from 5 m (OI-71 and OI-124, JPG). Those checks are planned before the event. The full design system and its open questions are in document 03, UI and UX Design.

Sources: PRODUCT.md; DESIGN.md; docs/16-ux-and-ui.md; docs/14-public-ranking.md; docs/ssdlc-essentials/source/outlines/03.md; frontend/apps/volunteer/src; frontend/apps/judge/src.
