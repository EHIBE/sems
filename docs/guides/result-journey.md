# What happens to a result

For anyone who wants to know how a score gets from a venue to the public board: volunteers, judges, COA, SSG, TVP, and anyone answering a question from a department.

## The path in one picture

```mermaid
flowchart LR
    A["Venue: referee fills the paper sheet"] -->|"volunteer types the ranking"| B["Volunteer app"]
    B -->|"sends when online"| C["Sent: in the COA queue"]
    C -->|"COA checks it"| D["Verified: counts in the official standings"]
    D -->|"after the release delay"| E["Released: on the public page"]
    C -->|"COA sends it back with a reason"| B
```

The staff screens show the same three checkpoints: **Sent**, **Verified**, **Released**.

## Step by step

1. **At the venue.** The referee or scorer fills in the paper score sheet as usual. The volunteer enters the final ranking in the volunteer app and takes a photo of the sheet. With no signal, the result waits in the app's **Queue** and goes out on its own when the phone is back online. The volunteer can also press **Sync now**.
2. **Sent.** The result is now in the COA queue. TVP sees it at once, marked unverified. SSG does not see it yet (D216). For about 10 minutes after sending, the volunteer can still change it. After that, only COA can.
3. **Checked by COA.** A COA member opens the result. It is then reserved for that member for a short time, so two people do not check the same thing. COA compares it with the photo and either:
   - **approves** it, or
   - **corrects** it, with a written reason, and approves the corrected version, or
   - **rejects** it with a reason. The volunteer sees the reason and sends a new version.
4. **Verified.** An approved result counts in the official standings at once. SSG, COA and TVP see it in their panels; for SSG this is the first time it appears, and SSG's Telegram group gets its first alert about it (D216, D217). TVP sees it marked as verified.
5. **Released.** The public page waits for the release delay that SSG sets (120 minutes unless SSG changes it). A timer runs every minute and publishes every result whose time has come. The public page checks for news every 30 seconds, so a viewer sees the change within about two minutes of the release time.

How a verified result moves the standings depends on the edition's method, which SSG sets.

- **Accumulated points.** The event's points are added to each department's total.
- **Percentage-based.** Each category is worth a share of 100 percent. The department with the most points in a category earns its whole share, and the others earn a part in proportion to their points. A new result can move every department's score in that category, because the leader's points can change. Categories with no result yet add nothing, and scores only rise as results come in. The public page shows the overall score as a percentage, with the points beside it.

**Rounds and matches.** Many events play rounds before the final ranking. Each round has its own time and venue and its own assigned volunteer. A match round is one game between two sides, and its result is a win, a draw or a walkover. A later round can take "Winner of Round 1": that side is filled in from Round 1's verified result, and until then the later round cannot take a result. Round results go through the same COA checks but never change the standings and never appear on the public page. Only the final ranking counts.

**Final ranking from a bracket.** When SSG picks a round robin, single elimination or double elimination for an event, the system builds its matches. The volunteer enters each match and COA approves it. An elimination match needs a winner, so a draw is refused there. When COA approves the last match that is needed, the system builds the event's final ranking from the bracket, or from the league table in a round robin, and puts it in the COA queue with the note "Built from the approved matches of the bracket.". COA approves it once, and from there the path is the same. Nobody types that final ranking. The places follow the bracket, never the number of wins: in double elimination the champion can have fewer wins than the runner-up.

**Match scores and periods.** For sports with sets, games, quarters or innings, the volunteer types the score of each period. The app works out the match score and the winner from them; a different winner needs a reason that COA reads. COA sees every period on the review page and The Voice sees the score line in its live feed. In a **Round robin and final** the league is played first, then a Final between the top two; the Final gives 1st and 2nd and the league the rest. If a league tie leaves the finalists open, COA settles it with a written reason. With the Grand Final Reset turned off (debate) the grand final alone decides.

**One place per college.** In an event such as chess where a college has several entries, SSG can turn on one place per college. Only the college's best entry then earns a place and points, and the colleges below move up. The approved ranking stays as played.

Judged events take a different first step. Each judge scores every entry in the judge app and locks the round. When all judges have locked, the system combines the scores into a ranking and puts it in the COA queue. From there the path is the same.

## When something has to change later

| Situation | What happens |
|---|---|
| A volunteer spots a mistake within about 10 minutes | They edit the result in the app. The old version is kept as history |
| COA finds a mistake before approving | COA corrects it with a reason. Staff screens show it as "Corrected and approved" |
| The tabulator verifies a result but it must not go public yet | The tabulator unticks **Publish after the release delay**. The result counts for staff, shows **Not published**, and reaches the public page only after the tabulator uses **Publish now**. While a withheld correction waits, the public keeps the last published numbers |
| A mistake is found after approval or release | COA **reopens** the result with a written justification, fixes it and approves it again. The public page shows a **Corrected** tag |
| COA must change who won a match whose winner already played the next round | Refused until COA reopens the next round. A correction that keeps the same winner goes through |
| A judge needs to change locked scores | COA unlocks that judge's round with a reason, the judge changes and locks again, and the round is tabulated again |
| An event is finished | COA **locks** it. It can only change again through a reopen |
| SSG changes a team's (department's) colours or names, or a category name | Staff screens and the public page update at once. Nothing is released, and points and ranks stay the same. A closed edition keeps its old look |

**Deductions.** SSG reports a guideline infraction with a note and photos (for example practising after curfew). Nothing is deducted until COA approves the report. After every event is locked, COA holds one final deliberation, and the approved reports take points from a team in an event. The places never change, only the totals: the team keeps its place and medal in that event, and its category points and overall total go down. Deductions show first in the projected standings, and in the official standings and on the public page only after COA finalizes. The public page shows the new totals, never a reason. A report may instead take points from a team's category total (for example Socio-Cultural): it lowers the category points and the total, never an event's points, place or medal, and never more than the team scored in that category. In the points by day it counts on the day of the infraction.

**Additions.** SSG decides special awards (for example Best Debater) and ranks the teams' quarters at the end of each day (War on Waste). COA records each as an addition, and can give every team the same points in one step, with or without a place. It adds to the team's overall total only: event points, category points, places and medals stay the same. Additions count in the staff standings at once, and on the public page from the next release, on the day they were awarded. The public page shows the new totals, never a title, a note or who recorded it.

**Awards.** SSG sets up the awards of each event, such as Best Debater for Debate, with their points. In the final deliberation COA picks each winner: the team, and either no name (the team itself), one person's name or several names. An award with points becomes an addition for that team; a 0-point award only names the winner. Once COA finalizes, the next published update (usually the final one when SSG closes the edition) lists each award, its event, the team and the winner's name in the latest results and on the TV, unless the standings are hidden.

Nothing is ever overwritten. Every version and every decision is kept with who did it, when, and why. COA and JPG can read that history in the audit log.

## Points by day

Staff and TVP can see how many points each department earned on each event day on the **Day points** page. An event counts on the day of its last scheduled round; an addition on the day it was awarded. The day is **Final** once every event on it has an approved final ranking and its last round has ended. The public race chart groups by the day a result was released, so a result released after midnight sits on the next day there.

## What the public never sees

- Results that COA has not approved.
- Approved results before their release time.
- Anything from the rehearsal edition used for training.
- Results on the schedule page. `/schedule` shows when and where events are played and the teams entered, never an unreleased result.
- Match scores and period scores (sets, games, quarters, innings), on any public page, the schedule, the snapshot or the Telegram board.
- Deduction reasons, deduction reports, their notes and photos, or who filed or recorded them.
- Addition titles, notes and places, or who recorded an addition.
- While SSG hides the standings for the final reveal: the team lanes (or, in Anonymous mode, which team holds each place), the race chart and the tie notes. Results still pass every step above and are released behind the curtain, so the reveal shows the full current standings at once. SSG can also schedule the curtain to drop by itself at the end of each day; it may carry a link to TVP's official results.
- Award winners before COA finalizes the deliberation, or while the standings are hidden.
- Names of volunteers or judges, judge scores, photos, or any personal data other than the names of award winners. The public page shows departments, points and, in a percentage edition, the overall score only. The per-category breakdown stays on the staff screens.

## Pageants

A pageant segment follows the same path as any judged event, but its approved result stops there: it never reaches the standings or the public page. When every segment is approved, the system builds the pageant's final ranking from the weighted segment scores and sends it to COA, who approves it like any other. An event set to never release its result is approved and counted but never released.

- **A segment that is not judged** (Hiyas on the Go) has no judges. COA types each candidate's score from 0 to 100 from the tally sheet with one photo of it, and that result goes through the same COA review.
- **Segment deductions.** An approved SSG deduction on a segment (fixed points, points per judge or a percent of the segment score) lowers that segment score at once, so the crown is built from the lowered score. It never waits for the final deliberation. Once the crown is approved, COA must reopen it first; the system then rebuilds the crown for COA to approve again.
- **A tie for the crown.** COA opens a tiebreaker round on a judged segment, usually the Final Q and A. The same judges score only the tied candidates. Its approved result orders only those candidates; every total and every other place stays the same.

## Additions and notices (since 2026-12-05)

SSG can now report an addition, such as War on Waste, the same way as a deduction. When COA approves it, it becomes an addition. Every addition, like every deduction, counts only from the final deliberation on, except award points. Volunteers get approved, rejected and returned results as phone notices too, and staff get an email when the live notice did not reach them.

## The states, for the curious

```mermaid
stateDiagram-v2
    [*] --> Submitted: volunteer sends
    Submitted --> UnderReview: COA opens
    UnderReview --> Submitted: reservation runs out
    UnderReview --> Approved: COA approves or corrects
    Submitted --> Rejected: COA rejects
    UnderReview --> Rejected: COA rejects
    Rejected --> Submitted: volunteer sends a new version
    Approved --> Locked: COA locks the event
    Approved --> Reopened: COA reopens
    Locked --> Reopened: COA reopens
    Reopened --> Approved: COA approves the fix
```

The full state machine, with every rule and every transition, is in [11 Verification and audit](../11-verification-and-audit.md).

Sources: [11-verification-and-audit.md](../11-verification-and-audit.md) (T1 to T14), [09-scoring-rules.md](../09-scoring-rules.md) (D51, A17 to A19), [14-public-ranking.md](../14-public-ranking.md) (D29, D52, PUB rules), [10-judging-rules.md](../10-judging-rules.md), [12-realtime-and-offline-sync.md](../12-realtime-and-offline-sync.md), OI-14 (edit window, ASSUMED), D64, D79 to D96, D133 to D136, D151 to D153, PUB-09, D174, D175, D177, D179, D183 to D187, D192 to D198, D216, D217. SEMS-82: D238, D239, D246, D247.
