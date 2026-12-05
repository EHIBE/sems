# SSG guide

For Supreme Student Government officers who set up and run the edition. In the system your role is called **organizer** and your panel the organizer panel, shown with the SSG label and logo.

## What you do

You own the setup: the edition, the events and their schedule, the points tables, how the overall standings are totalled, the tie rules, the judges and the public release delay. COA manages the volunteer accounts and assigns volunteers to events. During the event you watch results once COA approves them and announce changes. You do not verify results. That is COA's job. You see a result only after COA approves it: a result that is sent, under review or rejected stays with COA and TVP (D216).

## Getting in

Sign in at `/organizer` with the email and password JPG gave you. Leave **Remember me** unchecked on a shared computer: closing the browser then signs you out. You change the password the first time. The panel opens on the dashboard. It counts and charts approved and locked results only. The edition switcher at the top chooses which edition you are working in. If you open another team's panel, you see a page that says which panel it is, with a button to your own panel.

## The screens

| Menu | Screen | What it is for |
|---|---|---|
| Verification | **COA activity** | What COA has approved, corrected or locked, and the reopens COA approved. Rejections, notes and claims are not shown |
| Results | **Standings** | Official standings: approved and locked results only. There is no projected view for SSG. In a percentage edition each department also has an **Overall score**. The **Category** select ranks the teams by one category only (its points after deductions, without additions) |
| Results | **Public standings** | Hide the public standings for the final reveal (Curtain or Anonymous), edit the curtain, reveal them, **Schedule the curtain** to hide them at the end of each day, and **Show the category filter** so viewers can rank the released standings by category (off until you turn it on) |
| Results | **Day points** | The points each department earned on one event day, the running total, the rank and its change since the day before, from approved results only. A status says **Final**, **Provisional** (with the events still open) or **No scored events**. **Copy for posting** and **Export** |
| Results | **Awards** | The awards of each event or of the whole edition, such as Best Debater for Debate or Best Float, with the points of each place (0 for recognition only) and whether COA has set a winner |
| Results | **Deduction reports** | Guideline infractions you report with the team, points, article, note and photos, and COA's decision on each. Filing deducts nothing until COA approves |
| Results | **Result monitor** | The newest approved or locked result of each event and round, and whether it is released. A result appears here once COA approves it |
| Results | **TV slideshow** | The slides the venue TV plays in TV mode: drag to reorder, the **On** toggle, **New image slide** for an advertisement or sponsor graphic (PNG, JPEG or WebP, at most 1.5 MB, 1920 by 1080, with alt text), and a duration of 5 to 120 seconds. The six built-in slides can be reordered, turned off (not Standings) and timed, but not deleted. **Coming up** lists the next six sessions of the schedule that have not ended; fix a wrong time or venue in the event's sessions |
| Events | **Events** | Each event with its **Entries**, **Points table** and **Sessions** tabs, its **Competition format**, and an optional release delay override. The event's View page has a **Rounds** tab and a **Bracket** button |
| Events | **Rounds** | The rounds of an event, each with its own time, venue and day. A round is a **Match** (one game between Side 1 and Side 2) or **Ranked** (heats, Swiss, quiz, judged shows) |
| Events | **Sessions calendar** | The schedule |
| Judging | **Judging setup** | Method, criteria, weights and scale per judged event, and the **Judges** tab. Its **Status** shows Active, Failed attempts N of 5, Locked out until a time, or Removed, and refreshes every 5 seconds |
| Judging | **Judging progress** | Which judges have locked. **Request unlock** asks COA to unlock a judge. Once COA approves a round's result, **Judge scores** opens each judge's scores by handle, and **Score sheet** prints them as a PDF for one judge or all judges, with a signature line per judge |
| Judging | **Unlock requests** | The requests you made and COA's answers |
| Directory | **Teams**, **Categories**, **Venues** | Reference data. A team is a department. A saved change to a team's names or colours, or to a category name, shows at once on every staff screen and on the public page |
| Edition | **Editions** | Create, activate and close an edition, set its **Release delay**, and create a rehearsal edition |
| Edition | **Overall scoring** | How the overall standings are totalled: **Accumulated points** or **Percentage-based**, and the category weights |
| Edition | **Tie-break rules** | The order of rules that separates departments with equal points |
| System | **Privacy notice** | The notice staff, volunteers and judges see. **The apps cannot be used while it is empty** |
| System | **Audit log** | This edition's changes to events, rounds, sessions, results (approvals, corrections, locks, approved reopens, releases), deduction reports, judging setups, the curtain, standings, slides, teams, categories and venues, and who made them. Read only; accounts, sign-ins and settings stay with COA and JPG |

Some lists show counts at the top: **Rounds** (rounds today, running now, missing an end time), **Deduction reports** (by status), **Judging setup** (setup incomplete, method not set, no judges assigned, ready) and **Awards** (no winner yet, assigned, archived). The dashboard shows **Today's points**.

Tables show the main columns only. More columns are under the column button at the top right of a table, and on a phone fewer columns show. When a row has two or more actions they sit in one **Actions** menu (the three dots), with delete or other destructive actions last.

## Exporting a table

Most tables have an **Export** button at the top right. Choose CSV, Excel or PDF and press **Download**. The file holds exactly what the table shows now, with your filters, search and sort, for the current edition. A PDF has the organisation logo, the edition, the time it was made and page numbers, ready to print. Projected and rehearsal figures carry a **PROJECTED, NOT OFFICIAL** or **REHEARSAL** band. Every export is written to the audit log. You can export at most 10 files a minute. You can export the standings, judging progress, events, the session calendar, rounds, teams, categories and venues. **Result sheet** on a row of the result monitor exports that result with its ranking and every decision.

## Setting up the edition

1. Write the **Privacy notice** first.
2. Check the teams (the departments), categories and venues.
3. Create each event with its entries, and its rounds or sessions. Give every round its start, end, venue and day. Leave the name empty to call it "Round 1", "Round 2" and so on. For a match, pick Side 1 and Side 2: a team, or the **Winner of** or **Loser of** an earlier round of the same event. An event without rounds, such as a show with one final ranking, keeps sessions only. Two rounds of one event cannot overlap at one venue, and the format and sides lock once results exist. The events list shows the days each event spans. A saved session is public at once on the schedule page (`/schedule`) after the page cache of about a minute, with its date, time, venue and the teams entered in the event. Check the times and venue before you save. A changed time or venue shows a Rescheduled tag there.
4. Enter the **Points table** of every scored event. Once an event's final result is approved, its points table and scoring rules are locked for the edition.
5. Choose the overall scoring method on **Overall scoring** (see below). Do it before COA approves the first result, because it locks then.
6. Set up each judged event: method, criteria with weights that total 100, and the scale with its **Score increment** (0.5 allows 8.5, not 8.3). To score each criterion out of its weight, as on a paper sheet where Technique is out of 40, turn on **Score out of the weight**: Maximum hides, and each weight must be a multiple of the increment. The results are the same as on a 0 to 100 scale. Set it before any judge scores; it then freezes with the scale. Add the judges. Each PIN is shown **once**: print or copy it before you close the window.
7. Tell COA which events and rounds need volunteers. COA creates the volunteer accounts and assigns each volunteer to rounds or to a whole event.
8. Set the edition's release delay (120 minutes unless you change it).

## Choosing how the standings are totalled

Each edition uses one of two methods. The **Editions** list shows which one in its **Overall scoring** column.

| Method | How the overall order is decided |
|---|---|
| **Accumulated points** (the default) | Every department's points from every event are added up. The most points leads. A category with big points tables, such as Sports, weighs more than one with small tables |
| **Percentage-based** | Each category is worth a share of 100 percent that you choose, for example Sports 25, Academic 25, Socio-Cultural 25 and Hiyas 25. The department with the most points in a category earns that category's whole share, and every other department earns a part of it in proportion to its points. The shares are added up into an overall score out of 100 |

To use **Percentage-based**:

1. Open **Overall scoring** and choose **Percentage-based**.
2. Under **Category weights**, add a line for every category and type its weight. Every category that has a scored event must have a weight. A category with no scored event may have one, and adds nothing until it has results.
3. Watch the **Total** line. The weights must add up to exactly 100.00, each between 0.01 and 100 with at most two decimals. A weight of 0 is not accepted.
4. Save. The staff standings change at once. The public page changes at the next release of a result, not at the save. The same goes for the tie-break rules.

Choosing **Accumulated points** again removes the weights. While the edition is percentage-based, an event cannot be scored in a category without a weight, and a category that carries a weight cannot be deleted.

**It locks.** Once COA approves the first final result of the edition, the method and the weights cannot be changed by anyone, and the page shows **Locked**. Settle them before the first approval. The exact percentage formula, and whether anyone may change it after the lock, are still to be confirmed by SSG and COA. Saving the tie-break rules also updates the staff standings at once, and they do not lock.

## Changing a team's look or a category name

When you save a change to a team's code, name, squad name (for example "Red Lions") or colours, or rename a category:

- Every staff screen shows it at once.
- The public page and TV mode show it at once too, once the edition has released a result. Points, ranks and medals stay exactly as they were, and no result is released by the save.
- A closed edition keeps its old look. Its record never changes.
- If you see "The public ranking was released while saving. Nothing was saved, try again.", a release happened at the same moment. Save again.

## Building a bracket

An event can let the system build its rounds. On the event form, under **Competition format**, pick one:

| Competition format | What happens |
|---|---|
| **Final ranking only** (the default) | Nothing new. You make rounds by hand if you want them, and the volunteer enters the final ranking, or the judges' scores make it |
| **Round robin** | Every team plays every other team once. A league table decides the places: 3 points for a win, 1 for a draw, 0 for a loss |
| **Single elimination** | A team is out after one loss. The bracket decides the places |
| **Double elimination** | A team is out after two losses. Winners and losers brackets meet in a grand final |
| **Round robin and final** | A round robin league, then a Final between league ranks 1 and 2. The Final decides 1st and 2nd, and the league table places the rest. For pickleball |

A judged event always stays **Final ranking only**. The competition format is separate from the **Scoring format**: the competition format says how a team reaches its place, the scoring format how that place becomes points. Once the event has any result, the competition format is locked.

Then open the event and press **Bracket** (on the event row or its View page).

1. **Preview, not saved** shows the bracket the seeding would build. Nothing is saved. Press **Stop preview** to leave it.
2. **Build bracket** asks you to seed the teams: Seed 1 is your strongest team. Seed 1 meets the lowest seed, and the top seeds get the byes when the number of teams is not 2, 4, 8 or 16. For single elimination, **Battle for Third** adds a match between the semifinal losers (on unless you turn it off). The system then makes every match, with its name, such as "Quarterfinal 2", "Losers Round 2, Match 1" or "Grand Final". You never count rounds by hand.
3. Give each match its time, venue and day: press **Edit match** on its card. You can also rename it. The teams stay as the bracket set them.
4. Until the first result comes in you can still **Swap team** on an opening match, or **Rebuild bracket** with a new seeding. A rebuild replaces all built matches. Your hand-made rounds stay.
5. Once any result is in, the bracket can no longer be rebuilt or swapped. Only the name, time, venue and day of a match still change.
6. To drop the bracket before any result, set the event back to **Final ranking only** and press **Remove bracket**.

**What if** lets you pick the winner of each match that is next to play and watch the rest of the bracket fill in. Only you see it, and nothing is saved. **Reset what if** clears the picks, and so does reloading the page.

The page refreshes every 10 seconds and shows **Updated** with the time. It shows each match as Waiting for teams, Next to play, Result awaiting approval, Decided or Not needed, and each team as Unbeaten, In the losers bracket, Out or Champion. On a phone, scroll the bracket sideways.

Results are never typed in the bracket. The volunteer enters each match and COA approves it. An elimination match needs a winner: a draw is refused, a walkover is fine. When the last match is approved, the system builds the final ranking from the bracket and COA approves it once. Nobody types that final ranking.

In double elimination, if the winners bracket champion wins the grand final, the **Grand Final Reset** is **Not needed** and nobody plays it. The **Grand Final Reset** toggle on the event form (double elimination only) is on by default. Turn it off when the guideline gives no twice-to-beat advantage, as in debate: then there is no reset and the grand final decides 1st and 2nd. Set it before you build the bracket; once the event has a result it is locked.

In a **Round robin and final** the Final shows "League rank 1" and "League rank 2" until every league match is approved. If the league has a tie for those places, COA settles it on the bracket page.

**Match scores.** In the **Match scores** section of the event form set **Periods per match** (volleyball 3, basketball 4, pickleball 4; 0 keeps one score per side), **Periods in the final** (volleyball 5), the **Period name** (Set, Game, Quarter, Inning or Half), an optional **Extra period name** (DreamBreaker, Overtime) and **Who wins the match**: **Most periods won** for sets and games, **Highest total** for quarters, halves and innings. Volunteers then type the score of every period, and COA and The Voice see them. The public page never shows a score. These settings lock once the event has a result.

**One place per college.** For an event where a college has several entries, such as chess, add each entry with a label (CEAT (A), CEAT (B)) and turn on **One place per college** under the scoring policy. Only each college's best entry keeps its place and points; the colleges below move up. It locks once the final ranking is approved.

The **Rounds** tab on the event's View page lists every round of the event, built or hand-made, and lets you create, edit and delete hand-made rounds.


## Setting up a pageant (Hiyas)

Hiyas ng NDDU is two events in Socio-Cultural, Binibini and Ginoo. Each is a pageant: one event made of segments.

1. Create the event in Socio-Cultural and turn on **Pageant (has segments)**. Give it the Hiyas points table (2500, 2350, 2175, 1975).
2. On its View page open the **Segments** tab and choose **Edit segments**. The list starts with the ten 2026 COA segments and weights; change names or weights so the total reads 100, then save. Each row has a **Judged** toggle: Hiyas on the Go starts not judged, every other segment judged. Weights lock once COA approves the first segment result.
3. A segment that is not judged needs no judges or criteria: COA types its scores from the tally sheet, and the Segments table says "Scored by: COA entry". You can switch a segment between judged and not judged on its form until it has results, a forfeit report or judge scores. Open each judged segment (it is an ordinary judged event) and set its criteria with the **average** method, its round, session, day and venue. Turn off **Open to the public** for a private segment such as the Closed-Door Interview: the public schedule then marks it "Closed to the public".
4. Assign the judges of one segment, then use **Copy judges** on the pageant to seat them on the other judged segments (segments that are not judged are left out). One card shows every new PIN; you can reopen it for 30 minutes with **Show credential** on the judges table.
5. Entries are set on the pageant only; every segment follows them.

When every segment result is approved, the system builds the crown from the weighted segment scores and sends it to COA. Only the crown counts toward Socio-Cultural and the overall standings. The **Pageant breakdown** on the pageant's View page shows approved scores only.

An event can also keep its result off the public page: turn off **Release results on the public page**. Its points still count; the result is never released.

## New since 2026-12-05

- **Side labels.** On the event form choose **Side labels**: Home and Away, or Government and Opposition for debate. Every screen and alert then names the sides that way.
- **Game numbers.** Each bracket game shows "Game N". Games where both teams are already known come first, so with 5 teams game 1 is seed 4 against seed 5. Type the seeds from last year's results.
- **Twice-to-beat** is the Grand Final Reset. Leave it on, except for debate.
- **Round weights.** For an event that sums or weights its rounds, give each judged round a weight; weighted rounds must total 100.
- **Trimmed mean.** A judging method that drops each entry's highest and lowest judge total. It needs at least 3 judges.
- **Pageant cuts.** On a segment set **Cut to top N after this segment**. Later segments list only the finalists.
- **Addition reports.** On **Deduction reports**, file a report with direction **Addition** (for example War on Waste): one team, fixed points, one event or the team total. COA approves it, and it counts from the final deliberation on.
- **Public page.** It shows the general standings only; the category filter is gone. Your own standings page still ranks by category.
- **Documents.** Upload event guidelines and schedules as PDF on **Documents**; every staff panel sees them.
- **Help desk.** On **Help desk**, choose **Need help?** to ask JPG; the answer comes back as a notice.
- **Audit log** lists the actions of SSG accounts.

## During the event

- Watch the **Result monitor** for approved results. COA tracks what is still waiting.
- Announce corrections when COA reopens a result.
- Reset a judge's PIN from **Judging setup** when a judge is locked out. The reset also lifts the block, so the new PIN works at once. The PIN card says until when the judge can sign in. If it says sign-in has ended, the event is over and the new PIN cannot sign in.
- Nobody changes standings by hand. If something looks wrong, tell COA.

## Reporting a deduction

When an SSG officer catches a team breaking an event guideline (for example practising after the 9:00 PM curfew in the Hip-Hop rules), file a **deduction report** on the **Deduction reports** page.

1. Take a photo that shows the time, then choose **File a deduction report**.
2. Pick the event, the offending team and, if it happened during one, the round. Enter the time of the infraction (Philippine time), the points to deduct, the guideline article (for example Art. IV, Sec. 2) and what happened (at least 20 characters).
3. Attach 1 to 3 photos from the phone gallery (JPEG or WebP, at most 1.5 MB each; on an iPhone set the camera to "Most Compatible"). They stay private to SSG and COA.
4. Filing deducts nothing. COA gets an alert, reviews the report and approves or rejects it. Only an approved report is deducted, in the final deliberation.
5. While a report is **Pending review** you can edit it or withdraw it. Once COA decides you see the outcome, who reviewed it and, for a rejection, why. Filing closes when COA finalizes the deliberation.

On a pageant, pick the segment as the event (the team's candidate). Choose the **Kind of deduction**:

- **Fixed points**, for example talent overtime.
- **Points per judge**, on a judged segment only, for example 5 points per judge for extra back-up performers. It lowers the segment score by the same points.
- **Percent of the segment score**, from 0.01 to 100, for example 5 for an absence or 2 for being tardy. For a per-day sanction enter the total: 2 days at 2 percent is 4.

A segment deduction counts as soon as COA approves it, before the crown, not in the final deliberation. Once the crown is approved COA must reopen it first.

When the guideline takes points from a team's category total and not from one event (for example a late delegation for the Socio-Cultural events), choose **Category total** under **Take the points from**, then the category. Only teams entered in a scored event of the category are offered, there is no round, and it is fixed points. Once COA approves it in the final deliberation it lowers the team's category points and total, never an event place or medal, and never more than the team scored in that category. The public page shows only the lower total.

## Setting up awards

Set up the awards of each event before the final deliberation, on the **Awards** page.

1. Choose **New award**, pick the event, type the title (for example Best Debater) and the points the winner's team gets (75, or 0 for an award that only recognises the winner). Leave the event empty for an award of the whole edition, such as Best Float. A title is used once in the whole edition, so add Ginoo or Binibini to the pageant awards.
2. For an award with several places, add them under **More places** (up to 5; a lower place never gets more points), for example the Hiyas special awards of 250, 225, 200 and 175.
3. For a Best in award, pick the pageant and add its segments under **Best in segments** with weights that total 100. The Pageant monitor then suggests the places to COA. Binibini and Ginoo each need their own award.
4. Edit or delete an award while it has no winner. Once COA set a winner it is locked, and Delete then archives it so its history stays. After COA finalizes, or once the edition is closed, nothing changes.
5. COA picks each winner in the final deliberation and types the winner's name. The name is shown on the public page after release, so get each winner's consent first and make sure your privacy notice says award winner names are published.

Pabibo and other awards outside this catalogue are recorded by COA as additions.

## Hiding the standings for the final reveal

During the final deliberation you can hide the public standings and reveal them at the closing programme, on the **Public standings** page. Releases keep running behind the curtain, and your own screens, exports and TVP's panel keep the real standings.

1. Choose **Hide standings**. Pick **Curtain** (the public sees only your headline and message) or **Anonymous** (ranks and points stay, every team is a mystery bib). In both, the race chart and the tie notes hide. The latest results stay visible.
2. Write a headline (3 to 80 characters, one line), an optional message up to 500 characters, for example "Covered Court 1, after the parade", and, if you want, a reveal time in Manila time.
3. Change it any time with **Edit curtain**.
4. Reveal with **Reveal now** and confirm, or let the reveal time pass: the release run opens it within a minute. Open pages show the full standings within about 45 seconds.

Every hide, edit and reveal is in the audit log. Hide after the update with this page is deployed and the venue TV was reloaded, so no old page keeps the full standings.

### Hiding at the end of each day

1. On **Public standings**, choose **Schedule the curtain**.
2. Turn on **Hide after the last scored event of the day is final**, and if you want, set **Or hide every day at** a Manila time. Whichever comes first hides.
3. Pick the mode, headline and message, and paste TVP's Facebook page into **Link to the official results** if you want the curtain to send people there. Only `https` Facebook links are accepted.
4. Save. The page says **End-of-day curtain scheduled**.

The system hides once a day, only the real edition, and never over a curtain you raised. After you reveal, it does not hide again that day. The scheduled curtain has no reveal time: reveal with **Reveal now**, or **Edit curtain** and add a time. A round without an end time closes its day at its start, so fill end times (the **Rounds** list counts the missing ones).

## Closing the edition

Close it from **Editions** only when every approved result has been published. The system refuses to close while results wait for release, and says how many. A result the tabulator verified without publishing (**Not published** in the result monitor) also blocks the close until the tabulator publishes it.

## Telegram group

If SSG wants alerts on Telegram, SSG makes one Telegram group and adds the SEMS bot. Send `/link` in the group and give the number it shows to JPG, who pastes it in the system settings and turns Telegram on. The group then gets the same alerts as your bell, with an **Open** button to the panel: a result approved, corrected or locked, a blocked tabulation, judge locks and unlock requests. It gets nothing about a result COA has not approved yet (D217). An approved or corrected result shows the teams, the scores, the winner and the periods, or the places (D219). Nothing is sent until COA and the SSG liaison approve the deploy.

| Send | You get |
|---|---|
| `/standings` | The released public standings, the same as the public page |
| `/medals` | The medal table |
| `/results` or `/results <event>` | The latest released results, one button per event |
| `/department <code or name>` | One department's rank, points, medals and placings |
| `/schedule`, `/live`, `/upcoming` | Today's sessions and rounds, what is playing now, and the next ones |
| `/link` | This group's chat id and which alerts it gets |
| `/pending` | Works only in the COA group. In the SSG group it answers that it works only in the tabulator group (D217) |

The bot only reads, and only released results. Anyone in a group can use the read commands.

## Before the event

A 30-minute walkthrough on the rehearsal edition. To work the event you must set up one event there from scratch.

Sources: [15-roles-and-permissions.md](../15-roles-and-permissions.md), [09-scoring-rules.md](../09-scoring-rules.md), [10-judging-rules.md](../10-judging-rules.md), [16-ux-and-ui.md](../16-ux-and-ui.md) (Overall scoring page), [23-runbook.md](../23-runbook.md) (closing the edition, INC-03), [24-training-and-handover.md](../24-training-and-handover.md), D44, D46, D51, D52, FR-PUB-014, FR-SET-010, OI-90, OI-99 to OI-102, D64, FR-PUB-015, D117, D118, D133, D137, D148 to D155, FR-SCR-027 to FR-SCR-035, D192 to D199, FR-EVT-030, FR-SCR-042 to FR-SCR-046, D174 to D182, D183 to D190, OI-270, OI-271, D216, D217, D219, D220, D222, [13-notifications.md](../13-notifications.md) (Telegram). SEMS-82: D232, D233, D236 to D241, D243 to D245.
