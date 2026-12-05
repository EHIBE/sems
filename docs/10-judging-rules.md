# 10 Judging rules

| Field | Value |
|---|---|
| Topic | Judged events: judges, PINs, criteria, blind scoring, lock and unlock, tabulation |
| Answers | How a judge logs in and scores. What a judge may and may not see. How scores combine into a ranking. What lock and unlock do to stored rows. What is still undecided (formulas, Hiyas) |
| Owns IDs | Rules `JR-01` to `JR-05`. Requirements are `FR-JDG-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D8, D15, D26, D28, D32, D183, D185, D187, D191, D201, D202, D216, D220 to D222 in [26-decisions.md](26-decisions.md) |
| Related | [09-scoring-rules.md](09-scoring-rules.md), [08-api.md](08-api.md), [07-data-model.md](07-data-model.md), [11-verification-and-audit.md](11-verification-and-audit.md) |
| Status | SEMS-82 (2026-12-05): `trimmed_mean` built (D243), pageant cuts (D245), the combined judge sheet (D231). **The combining formula is chosen per event by SSG** (OI-01, OI-02). `average` and `rank_sum` are built (D67). Checked 2026-11-13. Not-judged segments, segment deductions per judge and the tiebreaker round added 2026-12-02 (SEMS-77, D183 to D187). Score out of the weight and the score increment added 2026-12-03 (SEMS-79, D201, D202). Judge scores in staff panels and the printed score sheet added 2026-12-04 (SEMS-81, D216, D220 to D222). History in [30-change-log.md](30-change-log.md) sections L, Z, AT, AV and AX |

## Model

| Element | Rule |
|---|---|
| Judging setup | One per judged event, auto-created when SSG marks the event judged (FR-EVT-017) |
| Judge | An identity record with a handle (for example `HYS-J03`), name and optional affiliation. Not a login account and not a `Role` |
| Assignment | Judge to event. A PIN lives on the assignment. SSG may remove an assignment before the round runs ([Edge cases](#edge-cases)) |
| PIN | 6 random digits, per judge per event (D15). Hashed at rest. Shown once at creation or reset. A printable PIN card is available |
| Scale | One scale per setup: minimum, maximum and score increment (named "Step" before SEMS-79, D202). The same scale applies to every criterion. Since SEMS-79 the toggle "Score out of the weight" (off by default) scores each criterion from 0 up to its weight instead, so weight 40 is scored 0 to 40. The minimum stays 0, the increment still applies, every weight must be a multiple of the increment, and the stored scale maximum is 100. The toggle freezes with the scale once a judge has scored (D201) |
| Criteria | Name, weight and sequence. Weights total 100. A save that does not total 100 is refused: "Weights total 90, expected 100" |
| Round | A judging stage with its own entry order. A judged round is always `ranked`, never a match (D133). A round-level criteria override is R2 and has no column yet |
| Score | Judge assignment, round, entry, criterion, value, revision |
| Lock | A judge locks a round. Locked scores never change. COA can unlock with a reason, which opens the next revision |

## Login (D32)

Handle plus PIN issues a token for the one event whose PIN matches, with ability `judge:event:{id}`. A judge on two events logs in once per event. Five consecutive failures lock the handle for 15 minutes. The lockout response is identical for real and unknown handles, because the failure count of an unknown handle is remembered for 30 days like the persisted count of a real one (ADR-29). The token expires six hours after the end of the event's last session (D42), stored in UTC. After that instant the judge cannot sign in for that event: a right PIN gets `403` `sign-in-window-closed`, the PWA says "Your sign-in window for this event has closed. Ask the event staff.", it is audited as `assignment_expired` and does not count toward the lockout (D53, D122). A PIN reset also clears the lockout, so the new PIN works at once (D121). The PIN card shown at assignment and at a PIN reset says until when sign-in works, or that it has ended. Full flow in [08-api.md](08-api.md).

## Combine methods

All methods end in one ranking per round. Totals are on a 0 to 100 scale (weights total 100).

Each criterion has a maximum: its weight when the setup scores out of the weight, else the scale maximum (`ScaleData::maximumFor`, D201). The formulas below divide by that criterion maximum. Out of the weight, mean / weight x weight is the mean itself, so the total is the plain sum of the criterion means. `TabulateAverage` works in integers over a common maximum: the shared maximum when every criterion has the same one, else the lcm of M / gcd(w, M) over the criteria. With the toggle off the result is byte-identical to before. A common maximum above the scale limit stops tabulation as an invalid scale. For proportional scores both modes give the same results ([09-scoring-rules.md](09-scoring-rules.md) EX-L).

| Method | Formula | Status |
|---|---|---|
| `average` | For each entry and criterion, take the mean across judges. Weighted total = sum over criteria of (mean / criterion maximum x weight). Rank by total, higher first | Ships in MVP. SSG still has to pick it (OI-01) |
| `trimmed_mean` | For each entry drop one highest and one lowest judge total, then as `average` over the kept judges. Needs 3 or more judges, else refused with "The trimmed mean drops the highest and the lowest judge score, so it needs at least 3 judges." (Before SEMS-82 this row said per criterion with 5 or more judges, drift row 69) | Built in SEMS-82 (D243). SSG picks it per event |
| `rank_sum` | Each judge ranks entries by that judge's own weighted total, with standard competition ranking for a judge's own tie. The entry with the lowest sum of ranks wins. A tie falls back to the higher mean total, then stays tied for the event tie policy and a COA decision. This is the "sum of ranks" of the COA 2026 academic, socio-cultural and booth sheets, and the golden tests replay three of them | Built in SEMS-50 (`TabulateRankSum`, D67). SSG still has to pick it (OI-01) |

**Do not choose for SSG.** Every judged event shows "Method: not set" until SSG picks one (`JudgeMethod::Unset`). The requirement is that the engine supports all three. As built `average` (`TabulateAverage`) and `rank_sum` (`TabulateRankSum`, which reuses `TabulateAverage` per judge and for the tie fallback) are implemented. The SSG form shows `trimmed_mean` as "not available yet", and tabulation refuses it and `unset` (JR-05, OI-01). A rank sum tabulation stores each entry's `rank_sum` in the tabulation output, and the result remark names the method.

| ID | Engine rule |
|---|---|
| JR-01 | Tabulators are pure functions of the locked scores, the scale, the weights and the method. No database, clock or randomness |
| JR-02 | Totals and means are computed with exact integer arithmetic on thousandths, and entries are compared without rounding. Rounding applies to display only. Rounding of displayed totals follows OI-57 once decided |
| JR-03 | Tabulation uses the latest locked revision of each active judge for the round |
| JR-04 | A tie in the tabulated ranking is not broken by row order. It is passed on as tied entries and the event tie policy applies ([09-scoring-rules.md](09-scoring-rules.md)) |
| JR-05 | Tabulation fails closed. While the event's method is `unset` it does not run, the round stays locked, and SSG and COA are notified. COA can rank by hand and enter the final ranking as the contingency in [22-risks-and-contingencies.md](22-risks-and-contingencies.md) |

## Blind judging rules

1. A judge token can read the judge's own scores and the round's entry list. Nothing else (FR-JDG-006, FR-JDG-014).
2. Staff views (SSG, COA, TVP) show scores per judge handle. This follows D8. Whether COA wants handles next to scores is OI-20. If not, a setting can mask handles in COA and TVP views. Since SEMS-81 SSG sees them only once the round has an official version (D216), and the full name shows only as a tooltip in the COA panel and on the printed score sheet (D220, D222).
3. Judges are never shown ranks, a total across judges or another judge's data at any time. A judge sees only that judge's own weighted total per entry, on the score sheet and the entry screen (D67).
4. Progress ("3 of 5 judges locked") is visible to SSG, COA and TVP and never to judges (FR-JDG-013).

## Score sheet (SEMS-50)

The round opens on one table that holds every entry of the round (D67). It serves events where all teams perform at once, such as ballroom dancing.

| Element | Rule |
|---|---|
| Rows | One per entry in order of performance, with the bib position, team code and name frozen on the left. The name opens the one-entry screen |
| Columns | One per criterion with its weight ("Technique (40%)"), then the judge's own total. When the setup scores out of the weight each column is headed with its maximum ("Out of 40"), the entry fields read "Technique (out of 40)", the header says "Score each criterion out of its weight." and the review shows "34.0 /40" (D201) |
| Typing | A cell takes a number from the minimum to its criterion maximum and on the score increment. A bad value is outlined with its reason, naming the criterion, and is never saved. Escape restores the saved value |
| Keys | Enter moves down, Shift+Enter up, Tab and Shift+Tab across, the arrow keys between cells (left and right only at the edge of the typed value) |
| Saving | The same draft, debounce and outbox as the entry screen, so the sheet works offline and sends one batch per round revision |
| Locked | The cells are read only |

## Judge scores in staff panels (SEMS-81, D220, D222)

The **judge scores slide-over** (`JudgeScoresAction`, FR-JDG-027) opens from a judging progress row in the three staff panels, from a segment row on the COA event page and from the COA pageant monitor, which has a tab per judged segment.

| Part | Rule |
|---|---|
| Header | The locked count ("3 of 5 judges locked"), the entries and the criteria |
| Matrix | Entries as rows, judges as columns. Each cell holds the judge's total out of 100 and the place on that judge's sheet. On phones it stays a table that scrolls sideways with the first column pinned (D221) |
| Judge tabs | One tab per judge with every criterion score of every entry |
| Missing | A score not given shows as Missing, never as zero |
| Names | Judges are labelled by handle. In the COA panel only, the handle carries the full name as a tooltip |
| Dropped scores | Marked as dropped in the slide-over and the score sheet for trimmed mean (SEMS-82, D243). A tie for highest or lowest drops the lower judge id (OI-309) |
| SSG | Opens only once the round has an official version (D216) |

The **printed score sheet** (`ReportKind::ScoreSheet`, FR-JDG-028) is a PDF on US Letter portrait from "Score sheet" on a judging progress row. It prints one judge (each criterion score, the total and the place) or all judges consolidated (each judge's total per entry). Each judge gets a signature line with the full name and the affiliation. Every print writes `report.exported`. COA prints any round; SSG only a round with an official version. This sheet and the COA tooltip are the only places a judge's full name shows ([18-privacy.md](18-privacy.md)).

## Lock, unlock and revisions

| Step | Rule |
|---|---|
| Draft | Scores of the current revision are upserted by (round, entry, criterion) and saved locally and on the server when online |
| Lock | The judge taps Lock and submit on a review screen. A `judge_round_locks` row for that revision is written. The server rejects later edits with 409 `round-locked` |
| Unlock | COA only, reason required, audit entry, judge notified. The lock row gets `unlocked_at` once. The judge's next edits insert rows with `revision + 1`. SSG files an unlock request with a reason and COA answers it, both audited (`RequestUnlockAction`, `AnswerUnlockRequestAction`, OI-27) |
| Re-lock | A new `judge_round_locks` row for the new revision. Tabulation counts the latest locked revision |
| Missing judge | COA can enter that judge's scores from the paper tally with a photo, a reason and an audit entry (FR-JDG-016). The photo is a row of `judge_tally_photos` ([07-data-model.md](07-data-model.md), OI-55) |

D26 requires locked scores never to be updated. Revisions are how an unlock and a re-lock coexist with that rule.

## Tabulation flow

```mermaid
flowchart LR
    L[Judge locks a round] --> C{All active judges locked?}
    C -->|no| P[Progress shown to SSG, COA, TVP]
    C -->|yes| T[TabulateRoundAction runs the event method]
    T --> R[Tabulation row stores inputs hash and output]
    R --> V[Submissions creates a result version, state Submitted]
    V --> Q[COA queue]
    Q -->|COA unlock with reason| U[Judge edits as revision + 1 and locks again]
    U --> C
```

1. Count locked judges for the round. When all active judges are locked, run the method.
2. Store a tabulation record with the inputs hash and the output.
3. Create a result version in Submitted state for COA, through the Submissions public Action with the system as actor ([05-feature-map.md](05-feature-map.md)). It is the event's **final ranking** (`round_id` NULL) when this is the event's only judged round or the last round under `last_round_only`. Otherwise it is a round version with `round_id` set ([09-scoring-rules.md](09-scoring-rules.md), OI-50).
4. COA verifies it like any other result.

An unlock after a version of the round was tabulated: if that version is still Submitted, the new tabulation after re-lock creates a newer version and the old one becomes Superseded (transition T13). If it is Under review, the claim is dropped and the old version becomes Superseded (T14). If it is already Approved or Locked, COA reopens the round first (T9, all in [11-verification-and-audit.md](11-verification-and-audit.md)). T14 and this reading are TB-2 additions and COA should confirm them. As built the last case differs: `OfficialResultGuard` refuses the unlock (`UnlockJudgeRoundAction`) and a COA paper-tally entry (`EnterJudgeScoresForAbsentJudgeAction`) whenever any version of that result scope is Approved, Locked or Reopened, so reopening first does not make an unlock possible. Once the result is official, COA changes it through a correction or the reopen revision, not through judge scores.

## Hiyas and multi-stage contests (SEMS-71, D157 to D162, SEMS-77, D183 to D187)

Hiyas ng NDDU is two Socio-Cultural pageant events, Binibini and Ginoo, ranked apart as the COA 2026 workbooks do. Each pageant has ten segments, and each segment is an ordinary event: its own round, session, venue and volunteers, and its own result approved by COA. A segment is judged unless SSG turns Judged off (SEMS-77, D183); a judged segment has its own criteria, judges and PINs (3 judges in the pre-pageant, 5 on pageant night). A segment uses the `average` method; `rank_sum` is refused, because the segment's average total on 0 to 100 is what counts toward the pageant.

| Element | Rule |
|---|---|
| Contest | One pageant event per title, in Socio-Cultural, with "Pageant (has segments)" on |
| Segment | A child event with a weight in percent (two decimals). The weights total exactly 100. One level only |
| Default weights | The flattened 2026 COA weights: Hiyas on the Go 1.20, Closed-Door Interview 4.20, Advocacy Campaign Video 2.40, Talent 4.20, Advocacy Campaign Speech 6.00, Production Number 4.00, Sports Attire 4.00, Festival Attire 6.00, Evening Gown and Formal Wear 8.00, Final Q and A 60.00 |
| Segment score | The segment's approved final ranking `raw_score`, the mean of the judges' weighted totals, or for a not-judged segment the score COA entered. Since SEMS-77 it counts after the segment's approved deductions (D185) |
| Judged or not | Every segment has a Judged toggle in Edit segments and on the event form. The 2026 template prefills Hiyas on the Go as not judged, every other segment as judged. The choice locks once the segment has a result version, a forfeit report or judge scores. Copy judges skips a not-judged segment (D183) |
| Crown | The weighted total of the segment scores, built by the system once every segment is approved and approved by COA (D160). An exact tie can go to a tiebreaker round (D187) |
| Points | Only the pageant's points table (2500, 2350, 2175, 1975); segment awards stay manual additions (OI-244). Since SEMS-77 a Best in award with places can suggest its winners from the segments (D189, D190) |
| Entries | Kept on the pageant and synced to every segment (D162) |
| Workflow | Edit segments (prefilled), Copy judges (one PIN card for every new PIN), Copy volunteers (COA), the Pageant breakdown for SSG and TVP, and the live Pageant monitor for COA (D164) |

The workbook nests the pre-pageant (Hiyas on the Go 10, Closed-Door Interview 35, Advocacy Campaign Video 20, Talent 35) inside the minor awards (pre-pageant 30, Advocacy Campaign Speech 15, Production Number 10, Sports Attire 10, Festival Attire 15, Evening Gown and Formal Wear 20), and the minor awards at 40 percent with Final Q and A at 60 percent make the crown. Every term is linear, so the flat weights above give the same crown. The Best in Festival and Best Advocacy mixes decide segment awards only. Hiyas on the Go converts raw points in the workbook; SEMS scores it as a judged segment where one SSG judge enters the converted values (OI-257). Top-N cuts stay R2.

Since SEMS-77 this workaround is gone and OI-257 is resolved (D183). The rules below are added.

- **Not-judged segment.** A segment with Judged off has no judges, PINs or criteria to score. COA enters its scores in the tabulator panel (pageant event page, Segments, Enter scores): a score from 0 to 100 for every candidate (0 for NO SCORE) and one photo of the tally sheet. The ranks follow the scores. It is submitted as a result version by the system with the remarks "Entered by COA from the tally sheet." and goes through normal review. The audit row `segment.scores_entered_by_coa` names the COA member, the scores and the photo hash. The same COA member may approve it (D191). The Segments table shows "Scored by: Judges" or "COA entry".
- **Segment deductions per judge.** A deduction report of kind points per judge on a judged segment takes its points off each judge's total. Under `average` each total is out of 100, so the segment score drops by the same points (Hiyas guideline IV.6: 5 points per judge for extra back-up performers). A per-judge deduction on a not-judged segment is refused ([09-scoring-rules.md](09-scoring-rules.md) "Deductions", D185).
- **Tiebreaker round.** When the crown has an exact tie, COA opens a tiebreaker on a judged segment of the pageant, Final Q and A recommended (guideline VII.7, D187). The system adds a round "Tiebreaker N" to that segment, judged and ranked, that holds only the tied candidates. The same judges and criteria apply, because both belong to the segment's judging setup. The judge app shows, saves and locks only the tied candidates, the absent-judge paper tally form takes only them, and the tabulation ranks only them. A tiebreaker round is its own round and never the segment's final ranking round. Its approved result orders only the tie on the crown. Only the pageant crown has tiebreaker rounds (OI-281).


## Pageant cuts and the combined sheet (SEMS-82)

| Topic | Rule as built | Decision |
|---|---|---|
| Cut | A segment may set "Cut to top N after this segment" (`events.cut_size`). An entry tied at the line stays in; a cut at or above the field keeps everyone | D245 |
| After a cut | Later segments list and score only the finalists, once the segment before the cut is approved (OI-310) | D245 |
| Crown | Finalists rank by the weights of the segments after the cut. Eliminated entries keep their place after the finalists, ordered by their stage score | D245 |
| Combined sheet | "All segments, one judge" on judging progress prints one sheet per judge for the whole pageant: every segment with criteria, scores, totals, a final weighted line and the signature line. Segments in event id order (OI-305) | D231 |
| Ties on review | The COA review page of a judged round shows "Tied for rank N" | BUG-03 |

## Edge cases

| Case | Behaviour |
|---|---|
| Judge loses connection mid-score | Draft stays local and resumes |
| Judge locks, then notices a mistake | Needs a COA unlock |
| A judge never shows up | SSG removes the assignment (`removed_at`). Tabulation uses the remaining judges. The audit log records the removal. The rule "allowed only before the round opens" cannot be applied until "round opens" is defined (OI-58). Until then COA enters the missing scores from the paper tally (FR-JDG-016) |
| Even number of judges and a `rank_sum` tie | Fall back to the higher mean total, then to a COA decision |
| Score outside the scale or off the step | Rejected at entry and at the server |
| Score above its criterion maximum (out of the weight) | Rejected in the judge app, and at the server with 422 "The highest score for Technique is 40.". The COA paper tally form caps each field at its maximum ("Technique (out of 40)"). The server computes the maximum itself (D201) |
| A weight is not a multiple of the increment (out of the weight) | The setup save is refused: "Technique weight 33.33 is not a multiple of the score increment 0.5." |
| An older judge app or offline cache without the criterion maximum | It still loads. It caps at the stored scale maximum of 100, and the server refuses any score above the criterion maximum |
| A Hiyas pageant segment scored out of the weight | The segment score is the raw total out of 100, as before (`PageantScores`) |
| Entry added late | SSG adds the entry before the round opens (OI-58). After that COA must reopen |
| Conflict of interest | A judge flagged as conflicted for a department does not see that department's entry (FR-JDG-021, Stretch) |
| A not-judged segment already has judge scores | The Judged toggle is locked; it cannot be turned off (D183) |
| COA enters the same not-judged scores twice | The same version is returned and no second photo is stored |
| The tiebreaker ends in another tie | Equal tiebreaker ranks stay tied on the crown; COA may open another tiebreaker (D187) |
| A tiebreaker is asked for untied candidates, or while another is pending | Refused. The tie is computed on the server from the approved segment scores, and one tiebreaker may be pending at a time |
| The tie changes after the tiebreaker was approved | The stale tiebreaker is ignored, because it orders only a group that is still exactly tied |
| A candidate is missing from the tiebreaker | That candidate comes last in it |

## Wireframe numbers

The score-entry wireframe in [16-ux-and-ui.md](16-ux-and-ui.md) uses a scale of 0 to 10 in steps of 0.5 and weights 30, 40 and 30. With scores 9.0, 8.5 and 8.5 the weighted total is 9.0 / 10 x 30 + 8.5 / 10 x 40 + 8.5 / 10 x 30 = 27 + 34 + 25.5 = 86.5.

Scored out of the weight (D201), the same judge gives 27 out of 30, 34 out of 40 and 25.5 out of 30, with the increment 0.5. The total is the plain sum 27 + 34 + 25.5 = 86.5, the same as above.
