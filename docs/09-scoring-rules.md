# 09 Scoring rules

| Field | Value |
|---|---|
| Topic | How results become points and standings, deterministically |
| Answers | How a rank becomes points. What ties, forfeits and rounds do. How standings and tie-breaks work. How corrections propagate. What the pure engines take and return |
| Owns IDs | Worked examples `EX-A` to `EX-G`. Requirements are `FR-SCR-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D9 to D14, D28, D29 in [26-decisions.md](26-decisions.md) |
| Related | [10-judging-rules.md](10-judging-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [07-data-model.md](07-data-model.md), [14-public-ranking.md](14-public-ranking.md) |
| Status | **No point values are defined** (D13, OI-07). Numbers below are illustrative. Checked against the engines 2026-11-01. History in [30-change-log.md](30-change-log.md) sections L and M (SEMS-17) |

## Concepts

| Term | Meaning |
|---|---|
| Event | A competition that earns points (for example Basketball). One event can have many sessions |
| Session | A scheduled occurrence (date, time, venue). Round 1 on Day 1 is one session |
| Entry | A competing unit in an event. Default one per department. Belongs to exactly one department |
| Round | A stage inside an event (for example Debate Round 1). Round results are stored, verified and shown to staff. They carry no points and have no weight in standings (D12) |
| Result version | An immutable record of a ranking and statuses for an event or one of its rounds, with a lifecycle state ([11-verification-and-audit.md](11-verification-and-audit.md)) |
| Final ranking | The ranks per entry in the official version whose `round_id` is NULL. The only input to standings (D28) |
| Points table | Per event: rank to points. Set by SSG (D13) |
| Standings | Per department: sum of points from official final rankings |

## Rank-based events

1. The volunteer enters a rank for each entry (1 to n) with allowed ties and optional raw scores.
2. Entries with status `forfeit`, `disqualified` or `no_show` get no rank and 0 points.
3. Points come from the event's points table.
4. Raw scores never decide points. They are stored for display and for COA review.

Rank validity (FR-SCR-017): competing entries use standard competition ranking, so tied entries share the best rank and the next rank is skipped by the number of tied entries (1, 2, 2, 4). Ranks must be a valid ordering with no gaps unless an entry status explains the gap.

## Points for a rank with no ties

`points = table[rank]` where the table row exists, otherwise 0. If an event has more entries than table rows, the extra ranks score 0. SSG sets the table. Validation: ranks contiguous from 1, points non-negative and non-increasing. Once the final ranking of the event has been approved the table and the scoring format are locked (FR-EVT-019), and so is the rest of its scoring policy (see [Locks](#locks)).

## Forfeit, disqualification and no show

| Status | Who can set | Effect |
|---|---|---|
| `forfeit` | Volunteer reports, COA confirms in the result | 0 points. No rank. Listed after all competing entries |
| `disqualified` | COA only, reason required. As built a volunteer can also send it in a result (OI-91) | 0 points. No rank. Listed after all competing entries |
| `no_show` | SSG reports, COA confirms. As built a volunteer can send it in a result and SSG has no path to report it (OI-82, OI-91) | 0 points. Treated as forfeit |

Policy per event (`ForfeitPolicy`, default `close_gap`, ASSUMED, OI-06):

| Policy | Rule |
|---|---|
| `close_gap` | The engine renumbers the competing entries contiguously from 1, keeping ties. In a 5-entry event where one entry forfeits, the 4 competing entries take ranks 1 to 4 and score table rows 1 to 4. The forfeiting entry scores 0 even though row 5 may be positive |
| `keep_rank` | The engine uses the ranks as entered. A rank left empty by a forfeit has no recipient and its table row is not paid. Interpretation recorded in TB-2 from the PRD wording, confirm with OI-06 |

## Ties inside an event

Policy per event, default `average` (ASSUMED, OI-05).

| Policy | Rule | Example (illustrative table 10, 8, 6, 4, 2) |
|---|---|---|
| `average` | Tied entries share the mean of the points of the ranks they occupy. The next rank is skipped | Two entries tie for 2nd. They occupy ranks 2 and 3. Each gets (8 + 6) / 2 = 7. The next entry is 4th and gets 4 |
| `share_higher` | Tied entries each get the points of the best rank they occupy | Two tied for 2nd each get 8. Next is 4th and gets 4 |
| `share_lower` | Tied entries each get the points of the worst rank they occupy | Two tied for 2nd each get 6. Next is 4th and gets 4 |

Fractions are stored as `decimal(6,1)`. A mean that is not a multiple of 0.1 needs a rounding rule that is not decided (OI-57). See Example G.

## Locks

Published numbers never change silently, so the inputs of a points calculation lock as results arrive (D44). The checks run inside the Actions that save an event, its entries, its points table and its rounds, and the SSG forms disable the same fields.

| When | What cannot change | Refusal |
|---|---|---|
| The final ranking of the event has been approved (`events.official_version_id` is set, or the event is locked) | `scoring_format`, `is_scored`, `is_judged`, `tie_policy`, `forfeit_policy` and `round_rule`. The points table, also by copying one into the event. The entries, in any way | 403 `Result already approved` (`PointsTableLockedException`) |
| The same | Deleting one of its sessions | 422 (`EventHasResultsException`) |
| The event has any result version or forfeit report | `is_judged`. The `kind` of any of its rounds. Adding, restoring, relabelling or removing an entry. Deleting the event | 422 (`EventHasResultsException`, `InvalidRoundException::kindLocked`) |
| Not locked | `release_delay_override`, the name and the category | none |

The lock does not lift by itself. A reopen of a locked result clears the event lock (`locked_at`), and the official version stays until the revision is approved, so the points table stays locked through a reopen. FR-EVT-019 says a reopen unlocks it, and nothing in the code does (OI-86).

## Rounds

- Each round has its own result versions with entries (rank or score), verified through the same COA state machine as the final ranking (D28).
- Round results appear in the volunteer app, the COA queue and the staff panels for context. The public page and the public snapshot show final rankings only.
- Round results never change standings (D12).
- A round the event defines still needs an approved result before the event can be locked: the lock (T8) is refused with "Round X has no approved result" ([11-verification-and-audit.md](11-verification-and-audit.md)).
- The exception is a judged round whose tabulation is the event's final ranking: the only judged round, or the last judged round under `last_round_only` (`RoundScope::feedsFinalRanking`). It has no result of its own, and the approved final ranking covers it. Fixed in SEMS-17, when the lock refused every judged event.
- Some events derive the final ranking from rounds. A per-event **round combination rule** says how: `last_round_only`, `sum_of_round_scores`, `weighted_rounds`. This does not contradict D12, because it still produces one final ranking per event. Which events need it is OI-50. Default: the final ranking is entered directly by the volunteer, or for a judged event it is the tabulated ranking of its judging round, and the other rounds are informational. A judged event with exactly one judged round, which is how Hiyas is configured until OI-02 is answered, gets its final ranking from that round's tabulation. Events with several judged rounds need OI-50. As built only `last_round_only` has an effect. SSG can still pick `sum_of_round_scores` and `weighted_rounds` on the event form, and nothing uses them (OI-92).

## Round-robin events (R2)

| Step | Rule |
|---|---|
| Matches | Each pairing is a match with a score for each side |
| League points | Win W, draw D, loss L. Values are event settings (ASSUMED 3, 1, 0, OI-03) |
| Table order | League points, then the in-event tie-breakers in the configured order: head-to-head, score difference, scores for |
| Final ranks | Table order becomes the final ranking, with the tie policy applied if still tied |
| Standings effect | Only after COA approves the final ranking |

## Rubric events

Judge scores are tabulated into one ranking per round ([10-judging-rules.md](10-judging-rules.md)). The ranking then follows the same steps as a rank-based event: points table, ties, forfeits. When the judged round is the event's only judged round, or the last round under `last_round_only`, its tabulated version is the **final ranking** (`round_id` NULL). Otherwise it is a round version.

## Overall standings

| Step | Rule |
|---|---|
| Input | Official final versions (official view), the official version, else the newest Submitted or Under review version (projected view), or published versions only (released view for the public page) |
| Per department | Sum of points from all entries of that department in all counted events |
| Medal counts | Gold is rank 1, silver is rank 2, bronze is rank 3. Shared ranks count for the shared rank number |
| Ordering | Total points, then the tie-break rules in order |

Views are values of `StandingView`: `official`, `projected`, `released` ([07-data-model.md](07-data-model.md)). Only COA, TVP, SSG and JPG see `projected`, labelled as including unverified results (OI-16).

**Tie-break rule types** (SSG orders the list, D14). `event_rank` and `category_points` take their parameter from `tie_break_rules.param_event_id` and `param_category_id`.

| Rule | Behaviour |
|---|---|
| `total_points` | Higher total first. Always first in the list |
| `gold_count` | More gold first |
| `silver_count` | More silver first |
| `bronze_count` | More bronze first |
| `event_rank` | Better rank in a named event first |
| `category_points` | More points in a named category first |
| `fewer_forfeits` | Fewer forfeit or disqualified entries first |
| `manual` | COA decides. Stored decision with reason (`tie_decisions`) |

If every rule is exhausted and a tie remains, the department rows show "Tied" and COA must record a manual decision before the champion certification.

## Engines

Both engines are pure functions in the Scoring and Standings features ([05-feature-map.md](05-feature-map.md)). Three more pure engines exist: `ValidateRanking` (Scoring), `TabulateAverage` (Judging) and `SnapshotBuilder` (PublicRanking). They use no database, no clock and no randomness.

| Engine | Input (plain data) | Output (plain data) |
|---|---|---|
| `ComputeEventPoints` | The entries of one final ranking (status, rank), the event's points table, tie policy and forfeit policy | Per entry: displayed rank, points, medal |
| `ComputeStandings` | The set of counted versions, the points tables, the policies, the tie-break rule list, the stored tie decisions, and the view | Per department: rank, total points, medal counts, events counted, tied flag, and the per-event points breakdown |

Rules for both:

1. Points are computed in integer tenths and converted to `decimal(6,1)` at the boundary. Raw scores use integer thousandths. This avoids float error and the missing decimal type in SQLite.
2. Input order never changes the output. The tie between departments that no rule separates is reported as tied, never broken by row order.
3. Recomputing twice gives the same rows and the same `inputs_hash`.

Algorithm of `ComputeEventPoints`:

1. Split entries into competing and non-competing by status. Non-competing entries get no rank and 0 points.
2. Apply the forfeit policy to the competing entries' ranks.
3. Group competing entries by rank. For a group of k entries starting at rank r, take the table rows r to r+k-1 (a missing row is 0) and apply the tie policy.
4. Return rank, points and medal (rank 1, 2, 3) per entry.

## Determinism and recalculation

- Standings are never edited. They are recomputed from result versions by `ComputeStandings`.
- Recompute runs after each approval of a final ranking, including the approval of a corrected or reopened revision, and after each tie decision, inside the same transaction ([11-verification-and-audit.md](11-verification-and-audit.md)). The release run recomputes the released view, and COA has a recompute button. A lock or a reopen does not change the official versions, so it recomputes nothing. A recompute whose inputs are unchanged writes no new `standing_snapshots` row (`inputs_hash`).
- A nightly command that recomputes and compares with the stored snapshot, and alerts JPG on a mismatch, is designed and not built (OI-66).
- If COA reopens a result and the points table is unlocked and changed, standings are recomputed from the official versions with the new table. Points are derived, never stored on result entries ([07-data-model.md](07-data-model.md)).

## Corrections after publication

| Situation | Behaviour |
|---|---|
| COA corrects a result before release | The new version replaces it. The public page never saw the old one |
| COA corrects or reopens after release | The new Approved version becomes official. The public snapshot changes at the next release run, with a **Corrected** tag, the correction time and the previous rank as a small note for 24 hours. History stays in the audit log. Public numbers never change silently |
| Reopen not yet re-approved | The previous Approved version stays official and public. The event shows "Under review" to staff only |
| SSG changes the scoring policy, the points table or the entries of an event that has an approved result | Refused. The numbers behind a published rank cannot move without a COA decision and an audit row ([Locks](#locks), D44) |

## Worked examples

All numbers are illustrative and are not official points. Assume the table: rank 1 = 10, 2 = 8, 3 = 6, 4 = 4, 5 = 2.

**EX-A. Clean basketball final ranking**

| Entry | Rank | Points |
|---|---|---|
| BC | 1 | 10 |
| CEAT | 2 | 8 |
| CEAS | 3 | 6 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

**EX-B. Tie for 2nd (policy `average`)**

| Entry | Rank | Points |
|---|---|---|
| CEAT | 1 | 10 |
| BC | 2 (tied) | 7 |
| CEAS | 2 (tied) | 7 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

**EX-C. CHS forfeits (policy `close_gap`)**

| Entry | Status | Rank | Points |
|---|---|---|---|
| BC | competing | 1 | 10 |
| CEAT | competing | 2 | 8 |
| CEAS | competing | 3 | 6 |
| SHS | competing | 4 | 4 |
| CHS | forfeit | none | 0 |

**EX-D. Overall standings after three events (EX-A, EX-B, EX-C)**

| Department | EX-A | EX-B | EX-C | Total | Rank |
|---|---|---|---|---|---|
| BC | 10 | 7 | 10 | 27 | 1 |
| CEAT | 8 | 10 | 8 | 26 | 2 |
| CEAS | 6 | 7 | 6 | 19 | 3 |
| SHS | 4 | 4 | 4 | 12 | 4 |
| CHS | 2 | 2 | 0 | 4 | 5 |

**EX-E. Tie-break across the list `total_points`, `gold_count`, `event_rank` (Basketball)**

Two departments both total 27. Department X has 2 golds and Y has 1. Rule 2 (`gold_count`) ranks X above Y. If both had 2 golds, rule 3 compares their Basketball ranks.

**EX-F. Correction after release**

BC and CEAT were published as 1st and 2nd in a 10 and 8 table. COA finds the sheet photo shows CEAT first. COA reopens, corrects, approves. BC loses 2 points and CEAT gains 2. The next release run shows both rows changed, the **Corrected** tag on the event and the previous ranks as a note. The audit log holds the reopen justification and the diff.

**EX-G. Three-way tie and rounding (unresolved, OI-57)**

Assume the table 10, 7, 4, 2, 1. Three entries tie for 2nd, occupying ranks 2, 3 and 4 with points 7, 4 and 2. Under `average` the mean is 13 / 3 = 4.333..., which `decimal(6,1)` cannot hold. Rounding half up gives 4.3 each, a total of 12.9 instead of 13. The invariant "points awarded across tied places equal the configured points of those places" therefore holds exactly only when the mean is a multiple of 0.1. Until OI-57 is decided, the golden tests assert the invariant for two-way ties and for every mean that is a multiple of 0.1, and EX-G is recorded as an expected-value placeholder that the decision completes.
