# 09 Scoring rules

| Field | Value |
|---|---|
| Topic | How results become points and standings, deterministically |
| Answers | How a rank becomes points. What ties, forfeits and rounds do. How standings and tie-breaks work. How corrections propagate. What the pure engines take and return |
| Owns IDs | Worked examples `EX-A` to `EX-N`. Requirements are `FR-SCR-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D9 to D14, D28, D29, D51, D79 to D83, D89 to D91, D133, D135, D136, D148 to D154, D174 to D176, D183 to D190, D192 to D200, D201, D204 to D208, D218, D219 in [26-decisions.md](26-decisions.md) |
| Related | [10-judging-rules.md](10-judging-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [07-data-model.md](07-data-model.md), [14-public-ranking.md](14-public-ranking.md) |
| Status | SEMS-82 (2026-12-05): game order, side labels, round rules, twice-to-beat and additions at the deliberation (section "SEMS-82 changes", D232, D236 to D239, D244). **No point values are defined** (D13, OI-07). Numbers below are illustrative. EX-N and period scores in Telegram result alerts added 2026-12-04 (SEMS-81, D218, D219). Category views and EX-M added 2026-12-03 (SEMS-80, D211). Category deductions, additions for every team and EX-L added 2026-12-03 (SEMS-79, D204 to D208). The Grand Final Reset setting, Round robin and final, the league tie decision, period scores, one place per college and EX-K added 2026-12-03 (SEMS-78, D192 to D200). Segment deductions, the crown tiebreaker, the Quiz Bowl clincher, award places, awards of the whole edition, Best in awards and EX-J added 2026-12-02 (SEMS-77, D183 to D190). Day points added 2026-12-01 (SEMS-73, D174 to D176). Checked against the engines 2026-11-02, recalculation triggers 2026-11-03 (SEMS-19), the `squad_name` trigger field 2026-11-09 (SEMS-33), deductions and adjusted points 2026-11-15 (SEMS-51, D79 to D83), additions 2026-11-18 (SEMS-52, D89 to D91), match rounds and sides 2026-11-28 (SEMS-67, D133, D135, D136), competition formats, generated brackets, placings and the league table 2026-11-30 (SEMS-70, D148 to D154). The percentage method and its formula are ASSUMED (A17 to A20, OI-99). History in [30-change-log.md](30-change-log.md) sections L, M (SEMS-17), N (SEMS-18), O (SEMS-19), R (SEMS-33), AP (SEMS-70), AT (SEMS-77), AU (SEMS-78) and AX (SEMS-81) |

## Concepts

| Term | Meaning |
|---|---|
| Event | A competition that earns points (for example Basketball). An event is a range: Basketball (Men) can run from Day 1 to Day 5. Its span is read from its rounds and sessions, never stored (D137). An event may have no rounds (for example Hip hop): one whole event with a final ranking only |
| Session | A scheduled slot (date, time, venue) of an event without rounds, or a production session such as an opening. Since SEMS-67 a round carries its own time, so a round is no longer a session (D133) |
| Entry | A competing unit in an event. Default one per department. Belongs to exactly one department |
| Round | One scheduled competitive unit of an event, at one specific time and venue, named "Round 1", "Round 2" and so on unless SSG names it. A round is `match` or `ranked` (D133). Round results are stored, verified and shown to staff. They carry no points and have no weight in standings (D12) |
| Match round | One head-to-head game between side 1 and side 2, for example Round 1 CEAT vs SHS, or Round 3 Winner of Round 1 vs Winner of Round 2. A match is not a ranking |
| Ranked round | A round that ranks a field: heats, Swiss, quiz or a judged show. Judged rounds are always ranked |
| Side | One of the two places of a match: a team of the event, or the winner or loser of an earlier round of the same event, resolved on read from that round's official result |
| Competition format | Per event: Final ranking only (the default), Round robin, Single elimination, Double elimination or, since SEMS-78, Round robin and final (D193). How teams reach their place, apart from the scoring format, which says how a place becomes points (D148) |
| Generated round | A match round the system built from the competition format, with its bracket and place in it. Hand-made rounds have none ([Brackets](#brackets)) |
| Placings from the bracket | The places the bracket or league table gives once every match is settled. For a generated format they become the final ranking for COA to approve (D151, D152) |
| Period | One part of a match with its own score, such as a set, game, quarter or inning. Per event: a count, a count for the deciding match, a label and a winner rule (SEMS-78, D195). 0 periods keeps one score per side |
| Deciding match | The match that decides first place: the single elimination Final, the Grand Final, the Grand Final Reset and the Final of a round robin and final. It uses the event's final period count (D195) |
| One place per college | An event rule: only the best placed entry of each college keeps a place and points, and the entries below move up (SEMS-78, D198) |
| Result version | An immutable record of a ranking and statuses for an event or one of its rounds, with a lifecycle state ([11-verification-and-audit.md](11-verification-and-audit.md)) |
| Final ranking | The ranks per entry in the official version whose `round_id` is NULL. The only input to standings (D28) |
| Points table | Per event: rank to points. Set by SSG (D13) |
| Standings | Per department: sum of adjusted points from official final rankings, ordered by the edition's overall scoring method |
| Final deliberation | Per edition, after every scored event is locked: COA records deductions, then finalizes. Not started, In deliberation, Finalized ([11-verification-and-audit.md](11-verification-and-audit.md#final-deliberation), D79) |
| Deduction | Points taken from one team in one event, with a reason, recorded in the final deliberation (D80) |
| Raw points | The points from the points table for the final rank. Never changed by a deduction |
| Adjusted points | Raw points less the active deductions of that team in that event, where the view applies them (D81, D82) |
| Addition | A positive bonus to one team's total that is not a place in an event: a special award such as Best Debater, or one row of a daily ranking such as War on Waste (D90, D91) |
| Overall scoring method | Per edition: `accumulated` (order by total points, the default) or `percentage` (order by the overall score). D51 |
| Category weight | In a `percentage` edition, the share of 100 percent a category is worth. Set by SSG |
| Category score | 100 times a department's adjusted points in a category divided by the category leader's points. Shown to staff |
| Overall score | The sum of a department's category contributions in a `percentage` edition, in percent with two decimals |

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

Two contests break a tie on the floor instead (SEMS-77):

- **Pageant crown tiebreaker** (D187). Hiyas guideline VII.7 breaks a tie for a crown place with a judged round. COA opens a tiebreaker round on a judged segment of the pageant (Final Q and A recommended) for one exact tie group of the crown built from approved segment scores, while the crown is open (not approved, or reopened). The round holds only the tied entries, with the same judges and criteria. Its approved result orders only that tie group: totals never change and no other place moves. Equal tiebreaker ranks stay tied, and COA may open another tiebreaker. A tiebreaker for a tie that no longer exists is ignored. A candidate who did not compete in the tiebreaker comes last in it. Only the pageant crown has this round; any other judged event keeps its tie policy (OI-281). See EX-J.
- **Quiz Bowl clincher** (D188). No code. The volunteer enters each team's total of the 40 questions and the ranks after the sudden-death clincher. The ranks of a ranked event are not tied to raw scores, so two teams level on points can be submitted as 2 and 3. The remarks name the clincher ([29-reference-data.md](29-reference-data.md)).

## One place per college

Since SEMS-78 (D198). For events with several entries per college, such as chess (Sports guideline, chess board rule 3: "only the highest rank will be given to their college"). The event setting "One place per college" is off by default and locks once the final ranking is approved.

1. The rule runs in the standings input, before `ComputeEventPoints` (`ApplyOnePlacePerCollege`).
2. Only the best placed entry of each college keeps its place. The college's other entries get no place and no points.
3. Every entry below moves up by the number of left-out entries above it. Shared ranks stay shared.
4. Entries that did not compete are left alone.
5. The approved ranking and the bracket stay as played. Only the places used for points change.

See EX-K.

## Locks

Published numbers never change silently, so the inputs of a points calculation lock as results arrive (D44). The checks run inside the Actions that save an event, its entries, its points table and its rounds, and the SSG forms disable the same fields.

| When | What cannot change | Refusal |
|---|---|---|
| The final ranking of the event has been approved (`events.official_version_id` is set, or the event is locked) | `scoring_format`, `is_scored`, `is_judged`, `tie_policy`, `forfeit_policy`, `round_rule` and, since SEMS-78, `one_place_per_college` (D198). The points table, also by copying one into the event. The entries, in any way | 403 `Result already approved` (`PointsTableLockedException`) |
| The same | Deleting one of its sessions | 422 (`EventHasResultsException`) |
| The event has any result version or forfeit report | `is_judged`. Since SEMS-70 the `competition_format`, and building, rebuilding or swapping its bracket (D148, D154). Since SEMS-78 `has_grand_final_reset` and the period settings (D192, D195). The `kind` of any of its rounds. Adding, restoring, relabelling or removing an entry. Deleting the event | 422 (`EventHasResultsException`, `InvalidRoundException::kindLocked`, `InvalidBracketException`) |
| Not locked | `release_delay_override`, the name and the category | none |

The lock does not lift by itself. A reopen of a locked result clears the event lock (`locked_at`), and the official version stays until the revision is approved, so the points table stays locked through a reopen. FR-EVT-019 says a reopen unlocks it, and nothing in the code does (OI-86).

## Rounds

- Each round has its own result versions with entries (rank or score), verified through the same COA state machine as the final ranking (D28).
- A match round's result is a win, a draw or a walkover between its two sides, in the same payload (D135): a win ranks the sides 1 and 2, a draw ranks both 1, and a walkover ranks the winner 1 and gives the absent side `forfeit`, `no_show` or `disqualified` with no rank. The optional `raw_score` is each side's score. A match result is refused while a side is still unresolved. Since SEMS-78 an event with periods also needs the score of each period, and `raw_score` is then the match total ([Period scores](#period-scores), D196).
- A side that names an earlier round resolves on read to the winner or loser of that round's official (approved) result. A draw leaves both placeholders ("Winner of Round 1", "Loser of Round 1"), and a walkover counts the absent side as loser. One resolver (`Scoring\Support\SideResolver`) serves the panels, the API, the public schedule and the bot.
- Once a later round that takes a round's winner or loser has a submitted, under review, approved or locked result, COA cannot approve a correction of the earlier round that changes its winner or loser (D136, [11-verification-and-audit.md](11-verification-and-audit.md)). A correction that keeps the winner passes.
- For a Final ranking only event no engine derives placings from its rounds, and the final ranking is entered as its own result. Since SEMS-70, for a generated format, the system builds the final ranking from the bracket placings ([Brackets](#brackets), D152).
- Round results appear in the volunteer app, the COA queue and the staff panels for context. The public page and the public snapshot show final rankings only.
- Round results never change standings (D12).
- Pageants (SEMS-71, D157 to D161): a pageant is one event made of segments, each an ordinary judged event with a weight. Since SEMS-77 a segment is judged or not judged like any event (D183): COA enters a not-judged segment's 0 to 100 scores from the tally sheet ([10-judging-rules.md](10-judging-rules.md)). A segment's approved result never changes standings, category points, the public snapshot or the Telegram board (`EventData::countsTowardStandings()`), and a segment has no points table. When every segment has an approved result, the system submits the pageant's final ranking: each entry's weighted total is the sum of the segment scores (the approved `raw_score`, 0 to 100) times the segment weights, rounded half up at three decimals; `forfeit`, `no_show` and `disqualified` score 0 in that segment; equal totals share the place and the tie policy applies. Since SEMS-77 the segment score used is the one after the segment's approved deductions (D186, [Deductions and adjusted points](#deductions-and-adjusted-points)), and an approved crown tiebreaker orders an exact tie ([Ties inside an event](#ties-inside-an-event), D187). A change after the crown is approved waits for COA to reopen the crown; the system then rebuilds the reopened revision ([11-verification-and-audit.md](11-verification-and-audit.md)). COA approves it like any final ranking, and only then the pageant scores through its own points table. The 2026 COA weights flatten exactly: Hiyas on the Go 1.2, Closed-Door Interview 4.2, Advocacy Campaign Video 2.4, Talent 4.2, Advocacy Campaign Speech 6, Production Number 4, Sports Attire 4, Festival Attire 6, Evening Gown and Formal Wear 8, Final Q and A 60; on the CONSOLIDATED sheet they give Binibini CEAS 92.670, CHS 86.998, BC 83.267, CEAT 83.048 and Ginoo CEAS 92.957, BC 87.098, CEAT 85.182, CHS 85.145 (`ComputePageantRankingTest`).
- Never released (D163): an event whose "Release results on the public page" is off is withheld at approval and never released; its points still count toward the standings and the final deliberation.
- A round the event defines still needs an approved result before the event can be locked: the lock (T8) is refused with "Round X has no approved result" ([11-verification-and-audit.md](11-verification-and-audit.md)). A Grand Final Reset that is not needed is skipped (D150).
- The exception is a judged round whose tabulation is the event's final ranking: the only judged round, or the last judged round under `last_round_only` (`RoundScope::feedsFinalRanking`). It has no result of its own, and the approved final ranking covers it. Fixed in SEMS-17, when the lock refused every judged event.
- Some events derive the final ranking from rounds. A per-event **round combination rule** says how: `last_round_only`, `sum_of_round_scores`, `weighted_rounds`. This does not contradict D12, because it still produces one final ranking per event. Which events need it is OI-50. Default: the final ranking is entered directly by the volunteer, or for a judged event it is the tabulated ranking of its judging round, and the other rounds are informational. A judged event with exactly one judged round, which was how Hiyas was configured before SEMS-71 made it a pageant (D157), gets its final ranking from that round's tabulation. Events with several judged rounds need OI-50. As built only `last_round_only` has an effect. SSG can still pick `sum_of_round_scores` and `weighted_rounds` on the event form, and nothing uses them (OI-92).
- Since SEMS-67 (D133, which amends D77 and D116) a bracket is a sequence of match rounds: Round 1 Team A vs Team B, Round 2 Team C vs Team D, Round 3 Winner of Round 1 vs Winner of Round 2, Round 4 Loser of Round 1 vs Loser of Round 2. Each game is one round with its own time and venue, and the schedule shows who plays whom; scores never reach the schedule. There was still no bracket engine or placing engine (NG4, D9). Since SEMS-70 the system builds these rounds from the competition format ([Brackets](#brackets), D148). Hand-made rounds work as before. The lock of an event is refused while any of its non-final rounds has no approved result.

## Round-robin events (R2)

Built in SEMS-70 as the round robin competition format ([Brackets](#round-robin), D151).

| Step | Rule |
|---|---|
| Matches | Each pairing is a match round with a score for each side, built by the circle method |
| League points | Win 3, draw 1, loss 0. As built these are fixed in `ComputeLeagueTable`, not event settings (D151) |
| Table order | League points, then the points between the tied teams, score difference, scores for. Teams level on all four share a rank |
| Final ranks | The table order becomes the final ranking that the system submits for COA. Teams sharing a rank share the final rank, and the tie policy applies to their points |
| Standings effect | Only after COA approves the final ranking |

## Brackets

Since SEMS-70 (D148 to D154, which amend NG4, D9 and D133) the system builds the rounds of an event from its competition format. The competition format (`events.competition_format`) says how teams reach their place. The scoring format says how a place becomes points, and is unchanged.

| Competition format | What the system builds | Places |
|---|---|---|
| Final ranking only (default) | Nothing. Rounds are optional and made by hand, as before | The final ranking, entered by the volunteer or tabulated from the judges |
| Round robin | Every team meets every other once | The league table |
| Single elimination | A knockout tree, with an optional Battle for Third | The bracket placings |
| Double elimination | A winners bracket, a losers bracket, a Grand Final and a conditional Grand Final Reset. Since SEMS-78 the reset is an event setting, on by default (D192) | The bracket placings |
| Round robin and final (SEMS-78) | The round robin league, then one Final between league ranks 1 and 2 (D193) | 1 and 2 from the final, then the league table |

A judged event must stay Final ranking only. The format locks once the event has a result version or a forfeit report.

### Seeding and byes

| Rule | Detail |
|---|---|
| Entries | 2 to 64. The seeding lists every entry of the event once |
| Seeds | The organizer orders the seeds on the build step. Seed 1 meets the lowest seed |
| Bracket size | The next power of two, P |
| Byes | P minus n, given to the top seeds |
| Slots | The standard seed order, so seeds 1 and 2 meet only in the final. For 8: 1 v 8, 4 v 5, 2 v 7, 3 v 6 |
| Bye rows | None. The team with a bye is written as a team side of its next match |
| Swaps | Until the event has a result the organizer may swap two teams across the opening slots. Later rounds follow the format and are never rewired by hand (D149) |

### Single elimination

- ceil(log2 n) rounds and n minus 1 matches. A team is out after one loss.
- Names: "Final", "Semifinal 1", "Quarterfinal 2", and "Round 1, Match 3" for the earlier rounds. A round with one match has no number.
- Battle for Third: optional, on by default, between the two semifinal losers. It is added only when there are two semifinals, so not for 2 or 3 teams (D150).

### Double elimination

- The winners bracket is the single elimination tree, named "Winners Final", "Winners Semifinal 1" and so on. A team is out after two losses.
- Each winners loser drops to the losers bracket. For P a power of two the losers bracket has up to 2(log2 P minus 1) rounds. They alternate minor rounds (losers play losers) and major rounds (the new drops meet the survivors).
- The drops are reversed on every other major round, starting with the first, so two teams do not meet again early. This is the standard crossover (OI-248).
- Names: "Losers Round 2, Match 1", "Losers Semifinal" and "Losers Final".
- The "Grand Final" is the winners champion against the losers champion. When the losers champion wins it, both teams have one loss and the "Grand Final Reset" decides. When the winners champion wins it, the reset is Not needed: the lock skips it, the volunteer app and the public schedule leave it out, and a result for it is refused (D150).
- 2n minus 1 planned matches, and 2n minus 2 are played when the reset is not needed. For 5 teams: P 8, 3 byes, one opening match (seed 4 v seed 5), 8 matches plus the reset. For 8 teams: 14 matches plus the reset.
- Grand Final Reset setting (SEMS-78, D192). `events.has_grand_final_reset`, on by default, shown on the event form for double elimination only. It is read when the bracket is built. Off: no reset is planned, the bracket has 2n minus 2 matches (8 for 5 teams), and the Grand Final alone gives places 1 and 2, so the lock never waits for a reset. The debate guideline (rule 15) gives no twice-to-beat advantage in the championship round, so debate turns it off. It locks once the event has a result; a change before that needs a rebuild.

### Round robin

- Every team meets every other once: n(n minus 1)/2 matches, built with the circle method so no team plays twice in a round.
- n even: n minus 1 rounds of n/2 matches. n odd: n rounds, and one team has a bye in each round.
- The fixed team alternates home and away. Names read "Round 3, Match 2".
- A draw is allowed. A draw in any elimination match is refused (D153).

### Round robin and final

Since SEMS-78 (D193, D194). For pickleball: the Sports guideline (rule 5) has the championship game played by rank 1 and rank 2 of the group.

- The league is the round robin above. For 5 teams: 10 league matches in 5 rounds, one bye a round.
- Then one match, "Final", in its own bracket side and one bracket round after the league. Its sides are "League rank 1" and "League rank 2". They are not stored; `ResolveBracket` fills them from the league table only once every league match is approved.
- The league table uses the round robin rule (D151). When a shared rank leaves ranks 1 and 2 open, the final reads "Waiting for the league tie". COA uses **Settle league tie** on the bracket page: two different teams from the tied ranks, including every team certain to play the final, and a reason of 1 to 500 characters. The two teams become the sides of the final, audited as `bracket.league_tie_settled` (D194). A 2-team league plays its final even after a drawn league match.
- The final is a deciding match. It refuses a draw (D153) and uses the final period count (D195).

### Reading a bracket

Nothing is stored resolved. `ResolveBracket` reads the official match results on each request: the winner advances and, in double elimination, the loser drops.

| Match state | Meaning |
|---|---|
| Waiting for teams | A side is still a placeholder such as "Winner of Semifinal 2" |
| Next to play | Both teams are known and no result is in |
| Result awaiting approval | A result is submitted and COA has not approved it |
| Decided | The official result has a winner |
| Draw | The official result is a draw (round robin only) |
| What if, not saved | An organizer's what if pick, never stored (D155) |
| Not needed | The Grand Final Reset after the winners champion won the Grand Final |

Since SEMS-78 the Final of a round robin and final reads Waiting for teams with "League rank 1" and "League rank 2" until the league is approved, or "Waiting for the league tie" until COA settles a tie (D194).

A team reads Unbeaten, In the losers bracket, Out, Champion or, in a round robin, In the league.

### Placings from the bracket

Placings are read once every match is settled (D151).

| Format | Places |
|---|---|
| Single elimination | 1 the final winner, 2 the final loser. 3 and 4 from the Battle for Third, or both semifinal losers 3 without it. Then ties by the round of elimination: for 8 teams the quarterfinal losers share 5 |
| Double elimination | 1 and 2 from the last Grand Final played. 3 the losers final loser, 4 the losers semifinal loser. Then ties by the losers round each team went out in |
| Round robin | The league table rank |
| Round robin and final (SEMS-78) | 1 the final winner, 2 the final loser. Then every other team in league order from 3, sharing the ranks the table shares (D193) |

The league table counts approved matches only: played, won, drawn, lost, scores for and against, and league points 3 for a win, 1 for a draw and 0 for a loss. It is ordered by points, then the points between the tied teams, then score difference, then scores for. Teams level on all four share a rank.

Never rank by total wins. In a round robin the champion leads on league points, not always on wins. In single elimination a bye can leave the champion level on wins with the runner-up. In double elimination the champion can have fewer wins than the runner-up: `ResolveBracketTest` has a bracket where the champion has 4 wins and the runner-up 5.

### Final ranking from the bracket

For a generated format the placings become the final ranking (D152). When COA approves the last needed match, the queued listener `SubmitBracketRanking` submits a final ranking as the system actor with the remarks "Built from the approved matches of the bracket.". It is in the Submitted state, and COA approves it once like any final ranking. A typed final ranking for a generated event is refused (`submissions.bracket_ranking_is_automatic`). Match results still never change standings by themselves: only the approved final ranking does (D12).

### Bracket engines

Pure engines in `app/Features/Scoring/Actions/Engines`. They use no database, no clock and no randomness, and the same seeding gives the same plan.

| Engine | Input | Output |
|---|---|---|
| `PlanRoundRobin`, `PlanSingleElimination`, `PlanDoubleElimination`, `PlanRoundRobinFinal` (SEMS-78) | The seeding as entry ids, the Battle for Third choice and, since SEMS-78, the Grand Final Reset setting | `BracketPlanData`: the matches in play order with name, bracket, bracket round and position, the conditional flag and two planned sides (a team, or the winner or loser of an earlier match) |
| `ResolveBracket` | The event's rounds, the official match results, the rounds awaiting approval and the what if picks | `BracketViewData`: each match with its state and resolved sides, each team with its standing, wins, losses and next match, the places and the league table |
| `DeriveBracketPlacings` | The matches of a settled knockout bracket and the entry ids, and since SEMS-78 the league table of a round robin and final | The place of each entry |
| `ComputePeriodTotals` (SEMS-78) | The event's period settings, whether the match is the deciding match, and both sides' period scores | The two match totals and the winning side, or one plain problem sentence (D196) |
| `ComputeLeagueTable` | The round robin matches and the entry ids | The league rows in order, with shared ranks |

`GenerateBracketAction` writes a plan through the round tables and `EloquentBracketView` reads it back in a fixed number of queries (at most 4 for 4 or 16 teams).

## Period scores

Since SEMS-78 (D195 to D197). An event may record a score per period of each match: sets, games, quarters, innings or halves. Volunteers enter the periods, and the winner is filled in from them.

| Setting | Rule |
|---|---|
| Periods per match | 0 to 9. 0 keeps the single score per side, as before |
| Periods in the final | 1 to 9, for the deciding match: the single elimination Final, the Grand Final, the Grand Final Reset and the Final of a round robin and final. Hand-made rounds use the normal count |
| Period name | 1 to 20 characters, such as Set, Game, Quarter, Inning or Half |
| Extra period name | Optional, such as DreamBreaker, Overtime or Extra inning. One extra period, allowed only when the regular periods end level |
| Who wins the match | Most periods won (sets, games): the match score is the periods won, and the match may end once a side has the majority. Highest total (quarters, innings, halves): the match score is the sum of the periods |

The settings lock once the event has a result. A match result on a period event is refused without every period played, with an uneven number of periods, a score outside 0 to 999, a level period, a period after the match was decided, or a `raw_score` that is not the total. A walkover has no periods. A winner that differs from the periods is accepted only with remarks that give the reason. A correction without periods keeps the periods of its source. Period scores are stored per entry in `result_entries.period_scores` ([07-data-model.md](07-data-model.md)).

Who sees them: volunteers, COA, SSG (once approved, D216), TVP, the result sheet export, the copy summary and the staff Telegram alerts for submitted, approved and corrected results (D218, D219, EX-N). Never the public page, snapshot, schedule, bracket or Telegram board (D197, [14-public-ranking.md](14-public-ranking.md)).

## Rubric events

Judge scores are tabulated into one ranking per round ([10-judging-rules.md](10-judging-rules.md)). The ranking then follows the same steps as a rank-based event: points table, ties, forfeits. When the judged round is the event's only judged round, or the last round under `last_round_only`, its tabulated version is the **final ranking** (`round_id` NULL). Otherwise it is a round version.

## Overall standings

Each edition has an overall scoring method (`OverallScoringMethod`, FR-SCR-019, D51). `accumulated` is the default and is the behaviour from before SEMS-18. `percentage` makes each category worth a set share of 100 percent. SSG sets the method and the weights on the page "Overall scoring" (FR-SET-010).

| Step | Rule |
|---|---|
| Input | Official final versions (official view), the official version, else the newest Submitted or Under review version (projected view), or published versions only (released view for the public page) |
| Per department | Sum of adjusted points from all entries of that department in all counted events, plus its active additions. Computed in both methods. Since SEMS-78 an event with one place per college counts only the department's best entry ([One place per college](#one-place-per-college), D198) |
| Medal counts | Gold is rank 1, silver is rank 2, bronze is rank 3. Shared ranks count for the shared rank number |
| Overall score | `percentage` only: the sum of the category contributions below. `accumulated` has none |
| Ordering | `accumulated`: total points. `percentage`: overall score. Then the tie-break rules in order |

Views are values of `StandingView`: `official`, `projected`, `released` ([07-data-model.md](07-data-model.md)). Only COA, TVP, SSG and JPG see `projected`, labelled as including unverified results (OI-16). The method applies to all three views.

### Deductions and adjusted points

COA records deductions in the final deliberation (FR-SCR-021, FR-SCR-022, D79 to D82). They are stored in `deductions`, apart from the results ([07-data-model.md](07-data-model.md)).

| Rule | Behaviour |
|---|---|
| Target | One team in one event, in integer tenths greater than 0, with a reason. Several per team and event are allowed. Since SEMS-79 a deduction may instead target one team's category total, such as "BC in Socio-Cultural total": fixed points only, no round, a category with a scored event in the edition and a team entered in one of them (D204) |
| Cap | The active deductions of a team in an event never exceed its official raw points there, checked on record and again on Finalize. The active category deductions of a team never exceed its raw category points, the official raw line points of its counted events in that category, checked on record, at Start deliberation (an approved report over it returns to Pending) and on Finalize (D206) |
| Adjusted points | Raw points less the active deductions. The engine subtracts exactly, so adjusted points can go below zero after a reopen changes the official result |
| What uses adjusted points | The team total, category points, the `accumulated` total, the `percentage` overall score and its category leader, and the `category_points` tie-break rule. A category deduction lowers only these: the team total, the category points (so the `percentage` category score and overall score) and the `category_points` tie-break. It never lowers an event line, a place, a medal or an event rank (D205) |
| What never changes | Places, medals, events counted, forfeits and tie decisions |
| Views | Projected applies every active deduction while In deliberation. Official and Released apply them only once Finalized. A deduction for an event the view does not count is left out of that view. A category deduction follows the same view rules. The tally preview "without deductions" leaves category deductions out too |
| Removed deductions | Never applied |
| Source (SEMS-72) | Every deduction since SEMS-72 comes from an SSG deduction report that COA approved (D167, D168). A report never counts by itself: Pending, Rejected and Withdrawn reports are never read by `StandingsInputLoader`, and an approved report counts only once its deduction is recorded in the deliberation |
| Tally toggles (SEMS-72) | The consolidation board may leave out the deductions, the additions or both of the selected view, recomputed in memory by `TallyPreview` with the same engine. The preview is never stored (D170) |
| Segments (SEMS-77) | A deduction report may target a pageant segment (D184). It makes no `deductions` row and never touches the standings directly: it lowers the segment score, and so the crown. See below |

**Segment deductions** (SEMS-77, D184, D185). An approved deduction report on a pageant segment applies at once, outside the deliberation. Returning it to pending removes its effect. After the crown is approved it is refused until COA reopens the crown (D186). The team must have exactly one candidate in the segment.

| Kind | Amount | Where |
|---|---|---|
| Fixed points | Points in tenths, off the segment score | Any segment, and the only kind outside a segment |
| Points per judge | Points in tenths, off each judge's total | A judged segment only |
| Percent of the segment score | 0.01 to 100 percent | Any segment |

Final segment score = max(0, raw - fixed points - per judge points - raw x sum of percents / 100), in thousandths, rounded half up once (`ApplySegmentDeductions`). Percents add up and do not compound, and are taken of the raw score before any deduction. Under the average method each judge's total is out of 100, so points per judge lower the segment score by the same points. The raw score stays for display. This follows Hiyas guideline IV.6 and M: 5 points per judge for extra back-up performers, 5 percent of the Hiyas on the Go score for an absence, 2 percent for being tardy, 2 percent per day for fittings and 5 percent per day for late advocacy entries. SSG enters the total percent of one report, for example 2 days x 2 = 4 percent. Overtime is a fixed-points deduction (OI-275). Values in [29-reference-data.md](29-reference-data.md).

Example (EX-J): a raw Hiyas on the Go score of 90.000 with an absence (5 percent) and a tardy (2 percent) becomes 90.000 - 90.000 x 7 / 100 = 83.700. A raw Talent score of 85.000 with 5 points per judge and 3 fixed points becomes 85.000 - 5 - 3 = 77.000.

### Additions

COA records additions on the Additions page (FR-SCR-023, FR-SCR-024, D87 to D92). They are stored in `additions`, apart from the results ([07-data-model.md](07-data-model.md)). SEMS never presets or invents their points: SSG decides, COA types them.

| Rule | Behaviour |
|---|---|
| Target | One team with an entry in a scored event of the edition, in integer tenths from 1 to 100000, with a title and an awarded day. Several per team are allowed and they stack |
| Total | Total points = the sum of adjusted event points plus the active additions. The engine adds them apart from the event lines and shows them as a separate Additions figure |
| What additions never touch | Raw and adjusted event points, category points, category ranks, places, medals, events counted, forfeits and tie decisions |
| `accumulated` | The total with additions orders the standings, and the `total_points` tie-break rule compares it, so an addition can break or make a tie |
| `percentage` | Additions show beside the overall score and do not change it or the order (OI-189) |
| `category_points` rule | Ignores additions |
| Views | Projected and Official apply every active addition at once. Released applies them from the next release run (OI-190). Removed additions are never applied |
| Public history | Each released addition counts on its awarded Manila day ([14-public-ranking.md](14-public-ranking.md)) |
| Award winners (SEMS-69) | The winner of an award with points is one addition linked to it, with the award's title, event and preset points and the Manila day of assignment held inside the edition dates. It follows every rule above. A 0-point award adds nothing. The engine knows no award (D142, D144) |
| Award places (SEMS-77) | An award has up to 5 places. Place 1 keeps the award's points, places 2 to 5 have their own points, never higher than the place above. Each confirmed place is one addition, titled "{title} - {Nth} place" with its place when the award has more than one place. A one-place award records as before (D189) |
| Awards of the whole edition (SEMS-77) | An award may have no event, such as Best Float. Any team of the edition may win it, and its addition has no event. Award titles are unique across the edition among open awards (D189) |
| Additions for every team (SEMS-79) | Record ranking lists every team of the edition. The place is optional, and "Same points for every team" gives every row the same points, for example WOW 500 points for every team. All rows save in one transaction or none, and a team that already has the title on that day refuses the whole ranking (D208) |
| Best in awards (SEMS-77) | An award of a pageant may link some of its segments with weights totalling exactly 100. `SuggestAwardPlaces` suggests the places from the weighted segment scores after deductions, rounded half up at three decimals; equal scores share a rank and COA picks. The suggestion stays empty until every linked segment has an approved score. COA confirms each place; the suggestion adds nothing by itself (D190) |

### Day points (SEMS-73)

Staff see how many points each team earned on each event day (FR-RPT-007, D174 to D176). Nothing is stored: `EloquentDayPointsQuery` reads the stored Official and Projected snapshots, the scored events and their spans, and the pure engine `ComputeDayPoints` splits them by day.

| Rule | Behaviour |
|---|---|
| Day of an event | The Manila day of its last scheduled round or session end, the latest `coalesce(ends_at, starts_at)` over its rounds and sessions (`EventSpanData::lastEndsAt`). A round without an end closes its day on its start (OI-270) |
| Day of an addition | Its awarded Manila day, as in the public history |
| Deductions | On their event's lines, so they count on the event's day. A category deduction (SEMS-79) counts on the Manila day of its report's infraction time (`occurred_at`), else the Manila day it was recorded (D205) |
| Unscheduled event | No round or session time: it counts on no day and is listed under "Events without a schedule" |
| Days listed | Every date with a scheduled scored event or an addition, labelled "Day N · Mon 14 Dec" (N is the largest `day_number` of that date's events, else the date only). Default: today if listed, else the latest past day, else the first day; a day outside the edition falls back to the default |
| Running total | The sum of the day points of every day up to and including the day. The sum of all days equals the current total when every scored event is scheduled |
| Rank | By running total, standard competition ranking (ties share a rank). Tie-break rules are not applied; the Standings page is the authority (OI-272) |
| Change | Rank against the end of the previous day; none on the first day |
| Projected | Day points from the Projected snapshot beside the official ones, labelled |
| Final | Every scored event of the day has an official final ranking and its last round has ended. "Final as of" is the later of the official snapshot time and the last round end. A reopened event returns its day to Provisional. A day with only additions is "No scored events" (D175) |
| `percentage` | No day points: "This edition ranks teams by percentage" |
| Public history | Unchanged: `history[]` groups by release day (D95), so a late release can sit on another day than in the day report (OI-269) |

### Percentage method

The formula is the leader-relative one (M1, ASSUMED A17, FR-SCR-020). For each weighted category:

```text
contribution = weight x department's category points / leader's category points
overall score = sum of the rounded contributions
```

- The leader is the department with the most points in that category, from the counted events of the view.
- Category points are the department's adjusted points from the counted events in that category, the same points the accumulated method adds up.
- The category score shown to staff is `100 x points / leader`.

Rounding (ASSUMED A18):

- The pure engine `ComputeOverallScores` computes in integers: weights in hundredths of a percent, points in tenths.
- Each contribution and each category score is rounded half up to 0.01 percent. For example, weight 25 with 1 point against a leader with 8 gives 3.125, shown and counted as 3.13.
- The overall score is the sum of the rounded contributions, so the staff breakdown always adds up to it.

Edge rules (ASSUMED A19):

| Case | Result |
|---|---|
| A weighted category with no counted results, or whose leader has 0 points | Every department gets 0 from it. The other categories are not rescaled, so scores only rise as results arrive |
| Departments tied on the top points of a category | Each gets the full weight |
| A department with 0 points in a category | 0 from that category |
| A counted event in a category without a weight | The recompute stops with `InvalidStandingsInputException` (rule `category_without_weight`) and fails closed. The weight validation and the event guard below prevent it |

Weights (validated by `OverallScoringValidator` and `SaveOverallScoringAction`, ASSUMED A20):

- Each weight is 0.01 to 100.00 with at most two decimals. A weight of 0 is refused (OI-101).
- Weights name existing categories, each once, and total exactly 100.00.
- Every category that holds a scored event of the edition needs a weight. A category with no scored event may carry one and adds 0 until it has results.
- `accumulated` takes no weights. Switching back to it deletes them.
- `SaveEventAction` refuses (422 on `category_id`) a scored event in a category without a weight when the edition uses `percentage`, on create, restore, or a change of category or `is_scored`.

What stays the same in `percentage`: raw points, medals and events counted are still computed and shown. `ComputeEventPoints` is unchanged. Per-category public standings stay Release 2 (FR-SCR-015, FR-PUB-008).

### Lock of the method and weights

Once any event of the edition has an approved final ranking (`events.official_version_id` or `locked_at` set), the method and the weights cannot change (ASSUMED A20). The save is refused with 403 `OverallScoringLockedException` ("The overall scoring method and weights are locked because a result of this edition is approved.") and audited as `auth.denied`. Saving the same values again is accepted and changes nothing. Nothing unlocks the method and weights (OI-100).

A save that is accepted recomputes the official and projected standings in the same transaction. The released standings and the public page change only at the next release run that publishes a result.

### Tie-break rule types

SSG orders the list (D14). `event_rank` and `category_points` take their parameter from `tie_break_rules.param_event_id` and `param_category_id`.

| Rule | Behaviour |
|---|---|
| `total_points` | Higher total first, additions included (D90). In a `percentage` edition it compares the overall score instead, exactly at 0.01. Always first in the list |
| `gold_count` | More gold first |
| `silver_count` | More silver first |
| `bronze_count` | More bronze first |
| `event_rank` | Better rank in a named event first |
| `category_points` | More points in a named category first. Adjusted points in both methods (D81), never additions (D90) |
| `fewer_forfeits` | Fewer forfeit or disqualified entries first |
| `manual` | COA decides. Stored decision with reason (`tie_decisions`) |

If every rule is exhausted and a tie remains, the department rows show "Tied" and COA must record a manual decision before the champion certification. As built `TieBreakOrdering` applies the stored tie decisions at the position of a `manual` rule when the list has one, and after the last rule when it has none, so a recorded decision breaks the remaining tie even in a list without a `manual` rule.

Saving the tie-break list recomputes the official and projected standings in the same transaction (fixed in SEMS-18; before it, a changed list showed only after the next approval, tie decision or COA recompute). The list has no lock, so a change after a release moves the public order at the next release run that publishes a result (OI-102).

## Engines

The engines below are pure functions in the Scoring and Standings features ([05-feature-map.md](05-feature-map.md)). Three more pure engines exist: `ValidateRanking` (Scoring), `TabulateAverage` (Judging) and `SnapshotBuilder` (PublicRanking). Since SEMS-77 Verification also has `ApplySegmentDeductions` (a segment score after its deductions, D185) and `SuggestAwardPlaces` (the places of a Best in award, D190), beside `ComputePageantRanking`. Since SEMS-78 Standings also has `ApplyOnePlacePerCollege` (D198) and Scoring has `ComputePeriodTotals` (D196). The bracket engines are listed under [Bracket engines](#bracket-engines). They use no database, no clock and no randomness.

| Engine | Input (plain data) | Output (plain data) |
|---|---|---|
| `ComputeEventPoints` | The entries of one final ranking (status, rank), the event's points table, tie policy and forfeit policy | Per entry: displayed rank, points, medal |
| `ComputeStandings` | The set of counted versions, the points tables, the policies, the tie-break rule list, the stored tie decisions, the view, the edition's overall scoring method and weights, the deductions that apply to the view, and the active additions | Per department: rank, total points (adjusted, with additions), the additions figure and its tenths by awarded day, medal counts, events counted, tied flag, the per-event points breakdown with raw points and deducted tenths, and in `percentage` the overall score and the per-category breakdown |
| `ComputeOverallScores` | Category points per department in tenths, and the category weights in hundredths | Per department: overall score in hundredths, and per category the weight, points, category score and contribution. Called by `ComputeStandings` only in `percentage` |

Rules for all three:

1. Points are computed in integer tenths and converted to `decimal(6,1)` at the boundary. Raw scores use integer thousandths. This avoids float error and the missing decimal type in SQLite.
2. Input order never changes the output. The tie between departments that no rule separates is reported as tied, never broken by row order.
3. Recomputing twice gives the same rows and the same `inputs_hash`. The hash of an `accumulated` edition is the same as before SEMS-18. A `percentage` edition adds the method and each weight's category id, name and hundredths, so changing them changes the hash. The hash gains a `deductions` key only when deductions apply, so the hash of an edition without deductions is unchanged. It gains an `additions` key (id, team, event, day, points) only when an addition is active, so the hash of an edition without additions is unchanged and recording or removing one changes it.
4. Percentages are computed in integer hundredths of a percent and shown with two decimals.

Algorithm of `ComputeEventPoints`:

1. Split entries into competing and non-competing by status. Non-competing entries get no rank and 0 points.
2. Apply the forfeit policy to the competing entries' ranks.
3. Group competing entries by rank. For a group of k entries starting at rank r, take the table rows r to r+k-1 (a missing row is 0) and apply the tie policy.
4. Return rank, points and medal (rank 1, 2, 3) per entry.

## SEMS-82 changes (2026-12-05)

| Topic | Rule as built | Decision |
|---|---|---|
| Seeds | SSG types the seeds from the previous year's results. No seeding from standings. Pairing is unchanged (D149) | D236 |
| Game order | Each bracket game shows "Game N". Within a stage, a game whose two sides are known (seeds passed on by byes) comes before a game waiting on a result; otherwise the old order. 5 teams: game 1 seed 4 v seed 5, game 2 seed 2 v seed 3, game 3 seed 1 v winner of game 1 | D236 |
| Twice-to-beat | The automatic Grand Final Reset is the twice-to-beat. The event switch stays only so debate can turn it off | D237 |
| Side labels | `events.side_labels`: Home and Away (default) or Government and Opposition. Debate uses Government and Opposition | D232 |
| Round rules | `sum_of_round_scores` adds the judged round scores. `weighted_rounds` weights each by `rounds.weight` (whole percent 1 to 100), which must total 100 before the final ranking is tabulated. Earlier judged rounds must be tabulated first (OI-308) | D244 |
| Additions at the deliberation | Additions count only where deductions count: Projected In deliberation, Official and Released once Finalized. Award winner additions count in every view | D239 |
| Addition reports | SSG files an addition report like a deduction report; COA's approval records the addition (see [11-verification-and-audit.md](11-verification-and-audit.md)) | D238 |

## Determinism and recalculation

- Standings are never edited. They are recomputed from result versions by `ComputeStandings`.
- Recompute runs after each approval of a final ranking, including the approval of a corrected or reopened revision, and after each tie decision, inside the same transaction ([11-verification-and-audit.md](11-verification-and-audit.md)). The release run recomputes the released view, and COA has a recompute button. A lock or a reopen does not change the official versions, so it recomputes nothing. A recompute whose inputs are unchanged writes no new `standing_snapshots` row (`inputs_hash`).
- Since SEMS-51 recording or removing a deduction recomputes the projected standings, and Finalize recomputes the official, projected and released standings, each in the same transaction (D82, D85).
- Since SEMS-19 (D52) a saved real change to an existing team (any of `code`, `name`, `squad_name` (`team_name` until SEMS-33, D56), `color_fill`, `color_text`, `color_outline`) or a rename of an existing category recomputes the official and projected standings of every edition that is not closed and already has official or projected standings, in the same transaction as the save, as the system actor (`RefreshAfterDirectoryChange`). A new department or category, a save with no change, and a category change other than the name recompute nothing. Closed editions and editions without standings are skipped. `inputs_hash` already covers the department identity and the category names, so the recompute writes a new row with `standings.recomputed` audit rows. The public page then gets the new identity only, without a number change ([14-public-ranking.md](14-public-ranking.md#republish-after-a-team-or-category-change)). The overall scoring method and tie-break saves above still reach the public page only at the next release run.
- A nightly command that recomputes and compares with the stored snapshot, and alerts JPG on a mismatch, is designed and not built (OI-66).
- If COA reopens a result and the points table is unlocked and changed, standings are recomputed from the official versions with the new table. Points are derived, never stored on result entries ([07-data-model.md](07-data-model.md)). Deductions live in their own table and are subtracted at each recompute.

## Corrections after publication

| Situation | Behaviour |
|---|---|
| COA corrects a result before release | The new version replaces it. The public page never saw the old one |
| COA corrects or reopens after release | The new Approved version becomes official. The public snapshot changes at the next release run, with a **Corrected** tag, the correction time and the previous rank as a small note for 24 hours. History stays in the audit log. Public numbers never change silently |
| Reopen not yet re-approved | The previous Approved version stays official and public. The event shows "Under review" to staff only |
| SSG changes the scoring policy, the points table or the entries of an event that has an approved result | Refused. The numbers behind a published rank cannot move without a COA decision and an audit row ([Locks](#locks), D44) |
| SSG changes the overall scoring method or a category weight after an approved result of the edition | Refused (403). See [Lock of the method and weights](#lock-of-the-method-and-weights) |

## Worked examples

All numbers are illustrative and are not official points. Assume the table: rank 1 = 10, 2 = 8, 3 = 6, 4 = 4, 5 = 2, except in EX-G, EX-H and EX-I, which state their own tables. EX-J is a pageant crown and uses no points table. EX-K uses the assumed table. The weights in EX-H and EX-I are illustrative too (OI-99, OI-101).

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

**EX-H. Accumulated versus percentage on the same results**

Weights Sports 25, Academic 25, Socio-Cultural 25, Hiyas 25. Points tables: Sports 50000, 30000, 20000, 10000, 0. Academic 20000, 12000, 5000, 3000, 0. Socio-Cultural 800, 800, 400, 0, 0, with CEAS and SHS tied for 1st (800 each under `average`). Hiyas has no result yet.

| Department | Sports points | Academic points | Socio-Cultural points | Total points | Accumulated rank |
|---|---|---|---|---|---|
| BC | 50000 (1st) | 5000 (3rd) | 400 (3rd) | 55400 | 1 |
| CEAT | 30000 (2nd) | 20000 (1st) | 0 | 50000 | 2 |
| CEAS | 20000 (3rd) | 12000 (2nd) | 800 (1st, tied) | 32800 | 3 |
| SHS | 10000 (4th) | 3000 (4th) | 800 (1st, tied) | 13800 | 4 |
| CHS | 0 (5th) | 0 (5th) | 0 | 0 | 5 |

Under `accumulated` BC leads because the Sports table is the largest. Under `percentage` each category adds at most 25.00:

| Department | Sports | Academic | Socio-Cultural | Hiyas | Overall score | Rank |
|---|---|---|---|---|---|---|
| CEAS | 10.00 | 15.00 | 25.00 | 0.00 | 50.00 | 1 |
| BC | 25.00 | 6.25 | 12.50 | 0.00 | 43.75 | 2 |
| CEAT | 15.00 | 25.00 | 0.00 | 0.00 | 40.00 | 3 |
| SHS | 5.00 | 3.75 | 25.00 | 0.00 | 33.75 | 4 |
| CHS | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | 5 |

CEAS and SHS share the Socio-Cultural lead, so each gets the full 25.00. Hiyas has no counted result, so it adds 0 to everyone and the other categories are not rescaled.

**EX-I. Uneven weights on the EX-H results**

Weights Sports 40, Academic 30, Socio-Cultural 20, Hiyas 10.

| Department | Sports | Academic | Socio-Cultural | Hiyas | Overall score |
|---|---|---|---|---|---|
| BC | 40.00 | 7.50 | 10.00 | 0.00 | 57.50 |
| CEAS | 16.00 | 18.00 | 20.00 | 0.00 | 54.00 |
| CEAT | 24.00 | 30.00 | 0.00 | 0.00 | 54.00 |
| SHS | 8.00 | 4.50 | 20.00 | 0.00 | 32.50 |
| CHS | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |

With only `total_points` in the list, CEAS and CEAT share 2nd and show "Tied". Adding `category_points` (Sports) puts CEAT 2nd (30000 Sports points) and CEAS 3rd (20000).

**EX-J. A Hiyas crown with segment deductions and a tiebreaker** (SEMS-77, D185 to D187, `WorkedExampleJTest`)

The ten 2026 template weights: Hiyas on the Go 1.2, Closed-Door Interview 4.2, Advocacy Campaign Video 2.4, Talent 4.2, Advocacy Campaign Speech 6, Production Number 4, Sports Attire 4, Festival Attire 6, Evening Gown and Formal Wear 8, Final Q and A 60. Candidates CEAT, BC and CHS score 80.000, 80.000 and 70.000 in every segment, except these raw scores:

| Segment | CEAT | BC | CHS |
|---|---|---|---|
| Hiyas on the Go | 90.000 | 83.700 | 70.000 |
| Talent | 85.000 | 77.000 | 70.000 |
| Final Q and A | 88.500 | 88.500 | 70.000 |

CEAT has two approved percent deductions on Hiyas on the Go, 5 percent (absence) and 2 percent (tardy): 90.000 x (1 - 0.07) = 83.700. CEAT has 5 points per judge (back-up performers) and 3 fixed points (overtime) on Talent: 85.000 - 5 - 3 = 77.000. After the deductions CEAT and BC have the same score in every segment.

| Segment | Weight | CEAT score | CEAT contribution |
|---|---|---|---|
| Hiyas on the Go | 1.2 | 83.700 | 1.004 |
| Closed-Door Interview | 4.2 | 80.000 | 3.360 |
| Advocacy Campaign Video | 2.4 | 80.000 | 1.920 |
| Talent | 4.2 | 77.000 | 3.234 |
| Advocacy Campaign Speech | 6 | 80.000 | 4.800 |
| Production Number | 4 | 80.000 | 3.200 |
| Sports Attire | 4 | 80.000 | 3.200 |
| Festival Attire | 6 | 80.000 | 4.800 |
| Evening Gown and Formal Wear | 8 | 80.000 | 6.400 |
| Final Q and A | 60 | 88.500 | 53.100 |
| Total | 100 | | 85.018 |

The total is 850,184,000 / 10,000 = 85,018.4 thousandths, rounded half up to 85.018.

| Candidate | Crown before the tiebreaker | After the Final Q and A tiebreaker (BC 1, CEAT 2) |
|---|---|---|
| CEAT | 1st, 85.018 (tied) | 2nd, 85.018 |
| BC | 1st, 85.018 (tied) | 1st, 85.018 |
| CHS | 3rd, 70.000 | 3rd, 70.000 |

The tiebreaker orders only CEAT and BC. Every total stays the same and CHS keeps 3rd.

**EX-K. A 5-team round robin and final with sets, a league tie and a chess event with one place per college** (SEMS-78, D193 to D198, `PlanBracketsTest`, `ResolveBracketTest`, `ComputePeriodTotalsTest`, `SettleLeagueTieActionTest`, `ApplyOnePlacePerCollegeTest`)

Part 1, the league. Seeds 1 to 5 are CEAT, BC, CEAS, SHS and CHS (entries 1 to 5 in the tests). The plan has 10 league matches in 5 rounds of 2, one bye a round, and one Final in round 6. In the league the better seed wins every match.

| League rank | Team | Played | Won | Lost | League points |
|---|---|---|---|---|---|
| 1 | CEAT | 4 | 4 | 0 | 12 |
| 2 | BC | 4 | 3 | 1 | 9 |
| 3 | CEAS | 4 | 2 | 2 | 6 |
| 4 | SHS | 4 | 1 | 3 | 3 |
| 5 | CHS | 4 | 0 | 4 | 0 |

While the last league match waits for approval, the Final is Waiting with "League rank 1" and "League rank 2" and there are no places. Once it is approved the Final is CEAT v BC.

Part 2, the sets. The event has 3 sets per match and 5 in the final, Most periods won. A league match CEAT 25, 25 v BC 20, 18 is 2 sets to 0, so `raw_score` is 2 and 0. Sets 25, 20, 13 v 22, 25, 15 are 1 to 2, so side 2 wins. The Final is a deciding match: 25, 25 v 20, 18 is refused with "Enter every set played.", and 3 sets won, such as 25, 25, 25 v 20, 18, 10, decide it. A winner typed against the sets needs remarks.

Part 3, the places. BC wins the Final.

| Team | Place | Points |
|---|---|---|
| BC | 1 (final winner) | 10 |
| CEAT | 2 (final loser) | 8 |
| CEAS | 3 | 6 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

If CEAS and SHS draw their league match instead, both have 4 league points and are level on every tie-break, so they share place 3 (6 + 4) / 2 = 5 points each under `average`, and CHS is 5th.

Part 4, a league tie. In a 3-team league CEAT beats BC, BC beats CEAS and CEAS beats CEAT. All three have 3 points and share rank 1, so the Final reads "Waiting for the league tie" and there are no places. COA uses Settle league tie with CEAS and CEAT and the reason "Coin toss by both captains". The Final becomes CEAS v CEAT, Next to play, with one `bracket.league_tie_settled` row naming the finalists and the three tied teams. A choice of the same team twice, a team outside the tie or an empty reason is refused and writes nothing.

Part 5, chess with one place per college. CEAT has two entries.

| Entry | Approved rank | Place for points | Points |
|---|---|---|---|
| CEAT (A) | 1 | 1 | 10 |
| CEAT (B) | 2 | none | 0 |
| BC | 3 | 2 | 8 |
| CEAS | 4 | 3 | 6 |

The standings count CEAT 10, BC 8 and CEAS 6. The approved ranking still reads 1 to 4.

**EX-L. Score out of the weight, a category deduction and an addition for every team** (SEMS-79, D201, D204, D205, D208, `TabulateOutOfWeightTest`, `ComputeStandingsCategoryDeductionsTest`)

Part 1, scoring out of the weight. The setup has three criteria weighted 40, 35 and 25. On a 0 to 10 scale a judge gives 8.5, 8.0 and 8.0, which is 8.5 x 4 + 8.0 x 3.5 + 8.0 x 2.5 = 82.0. Scored out of the weight the same judge gives 34, 28 and 20, which sum to 82.0. The `average` and `rank_sum` methods give the same results and ranks in both modes.

Part 2, the standings. Points are 100 for 1st and 80 for 2nd.

| Event | Category | 1st | 2nd |
|---|---|---|---|
| Socio-Cultural event | Socio-Cultural | BC, 100 | CEAT, 80 |
| Sports event | Sports | CEAT, 100 | BC, 80 |

An approved SSG report takes 50 points off BC's Socio-Cultural total, and COA records the WOW addition of 500 points for every team.

| Team | Event points | Category deduction | Additions | Total |
|---|---|---|---|---|
| CEAT | 180 | 0 | 500 | 680 |
| BC | 180 | 50 | 500 | 630 |

CEAT leads. BC's event lines stay 100 and 80 and BC keeps its gold: a category deduction never touches a line, a place or a medal.

**EX-M. A category view with a tie, an event deduction, a category deduction and an addition** (SEMS-80, D211, `RankByCategoryTest`)

Points are 10 for 1st, 8 for 2nd and 6 for 3rd.

| Event | Category | 1st | 2nd | 3rd |
|---|---|---|---|---|
| Sports 1 | Sports | BC | CEAT | CEAS |
| Sports 2 | Sports | CEAT | CEAS | BC |
| Academic 1 | Academic | CEAS | BC | CEAT |

An approved SSG report takes 2.0 points off CEAT's Sports total, COA takes 1.0 point off BC in Academic 1, and COA records an addition of 50.0 points for CEAS.

Sports view: CEAT 8 + 10 - 2.0 = 16.0, BC 10 + 6 = 16.0, CEAS 6 + 8 = 14.0. CEAT and BC have one gold each; CEAT has one silver and BC none, so CEAT ranks 1st and BC 2nd, neither tied. CEAS is 3rd.

Academic view: CEAS 10.0, BC 8 - 1.0 = 7.0, CEAT 6.0. The addition is left out of every category view.

Overall: CEAS 6 + 8 + 10 + 50 = 74.0, BC 10 + 6 + 8 - 1.0 = 23.0, CEAT 8 + 10 + 6 - 2.0 = 22.0. The same category points apply in a percentage edition. Teams level on points and on gold, silver and bronze share a rank and the next rank is skipped (1, 1, 3).

**EX-N. A basketball final with quarters, its copy summary and its Telegram alert** (SEMS-81, D218, D219, `SummaryTextTest`, `MessageFormatterTest`)

The Championship Game of Basketball (Men) is a match round of four quarters, scored by the highest total. The volunteer submits at 14:02 Manila time.

| Team | Q1 | Q2 | Q3 | Q4 | Score |
|---|---|---|---|---|---|
| BC | 20 | 22 | 19 | 23 | 84 |
| CEAT | 18 | 15 | 20 | 19 | 72 |

BC wins 84 to 72. Copy summary on the TVP feed (D218):

```text
[SUBMITTED] Basketball (Men) - Championship Game (Sports)
BC (84) vs. CEAT (72)
Winner: BC
Q1 20-18, Q2 22-15, Q3 19-20, Q4 23-19
Venue: Covered Area 1
Submitted at 14:02. Unverified, can change.
```

The Telegram alert to the tabulator and publication groups, in Telegram HTML (D219). The heart follows BC's fill colour; this example assumes a red fill. SSG gets no alert for a submitted result (D217); the same block reaches it once COA approves, tagged `[VERIFIED]`.

```text
<b>[SUBMITTED]</b>
🎯 <b>SPORTS EVENTS</b>
<b>BASKETBALL (MEN)</b>
Championship Game

<pre>BC vs. CEAT
84     72</pre>
Winner: <b>BC</b> ❤️
Q1 20-18, Q2 22-15, Q3 19-20, Q4 23-19
```

A draw reads "Draw" in place of the winner line. An overtime period reads OT, then OT2. Neither text names a volunteer or a judge.
