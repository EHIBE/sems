# SSG guide

For Supreme Student Government officers who set up and run the edition. In the system your role is called **organizer** and your panel the organizer panel, shown with the SSG label and logo.

## What you do

You own the setup: the edition, the events and their schedule, the points tables, how the overall standings are totalled, the tie rules, the judges and the public release delay. COA manages the volunteer accounts and assigns volunteers to events. During the event you watch results come in and announce changes. You do not verify results. That is COA's job.

## Getting in

Sign in at `/organizer` with the email and password JPG gave you. Leave **Remember me** unchecked on a shared computer: closing the browser then signs you out. You change the password the first time. The panel opens on the dashboard, with **Awaiting results** first. The edition switcher at the top chooses which edition you are working in. If you open another team's panel, you see a page that says which panel it is, with a button to your own panel.

## The screens

| Menu | Screen | What it is for |
|---|---|---|
| Verification | **COA activity** | What COA has approved, corrected or rejected |
| Results | **Standings** | Official and projected (unverified, labelled) standings. In a percentage edition each department also has an **Overall score** |
| Results | **Public standings** | Hide the public standings for the final reveal (Curtain or Anonymous), edit the curtain, and reveal them |
| Results | **Awards** | The awards of each event, such as Best Debater for Debate, with the points the winner's team gets (0 for recognition only) and whether COA has set a winner |
| Results | **Result monitor** | Every result and where it is on the path Sent, Verified, Released |
| Results | **TV slideshow** | The slides the venue TV plays in TV mode: drag to reorder, the **On** toggle, **New image slide** for an advertisement or sponsor graphic (PNG, JPEG or WebP, at most 1.5 MB, 1920 by 1080, with alt text), and a duration of 5 to 120 seconds. The five built-in slides can be reordered, turned off (not Standings) and timed, but not deleted |
| Events | **Events** | Each event with its **Entries**, **Points table** and **Sessions** tabs, and an optional release delay override |
| Events | **Rounds** | The rounds of an event, each with its own time, venue and day. A round is a **Match** (one game between Side 1 and Side 2) or **Ranked** (heats, Swiss, quiz, judged shows) |
| Events | **Sessions calendar** | The schedule |
| Judging | **Judging setup** | Method, criteria, weights and scale per judged event, and the **Judges** tab. Its **Status** shows Active, Failed attempts N of 5, Locked out until a time, or Removed, and refreshes every 5 seconds |
| Judging | **Judging progress** | Which judges have locked. **Request unlock** asks COA to unlock a judge |
| Judging | **Unlock requests** | The requests you made and COA's answers |
| Directory | **Teams**, **Categories**, **Venues** | Reference data. A team is a department. A saved change to a team's names or colours, or to a category name, shows at once on every staff screen and on the public page |
| Edition | **Editions** | Create, activate and close an edition, set its **Release delay**, and create a rehearsal edition |
| Edition | **Overall scoring** | How the overall standings are totalled: **Accumulated points** or **Percentage-based**, and the category weights |
| Edition | **Tie-break rules** | The order of rules that separates departments with equal points |
| System | **Privacy notice** | The notice staff, volunteers and judges see. **The apps cannot be used while it is empty** |

## Exporting a table

Most tables have an **Export** button at the top right. Choose CSV, Excel or PDF and press **Download**. The file holds exactly what the table shows now, with your filters, search and sort, for the current edition. A PDF has the organisation logo, the edition, the time it was made and page numbers, ready to print. Projected and rehearsal figures carry a **PROJECTED, NOT OFFICIAL** or **REHEARSAL** band. Every export is written to the audit log. You can export at most 10 files a minute. You can export the standings, judging progress, events, the session calendar, rounds, teams, categories and venues. **Result sheet** on a row of the result monitor exports that result with its ranking and every decision.

## Setting up the edition

1. Write the **Privacy notice** first.
2. Check the teams (the departments), categories and venues.
3. Create each event with its entries, and its rounds or sessions. Give every round its start, end, venue and day. Leave the name empty to call it "Round 1", "Round 2" and so on. For a match, pick Side 1 and Side 2: a team, or the **Winner of** or **Loser of** an earlier round of the same event. An event without rounds, such as a show with one final ranking, keeps sessions only. Two rounds of one event cannot overlap at one venue, and the format and sides lock once results exist. The events list shows the days each event spans. A saved session is public at once on the schedule page (`/schedule`) after the page cache of about a minute, with its date, time, venue and the teams entered in the event. Check the times and venue before you save. A changed time or venue shows a Rescheduled tag there.
4. Enter the **Points table** of every scored event. Once an event's final result is approved, its points table and scoring rules are locked for the edition.
5. Choose the overall scoring method on **Overall scoring** (see below). Do it before COA approves the first result, because it locks then.
6. Set up each judged event: method, criteria with weights that total 100, and the scale. Add the judges. Each PIN is shown **once**: print or copy it before you close the window.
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

## During the event

- Watch **Awaiting results** and the **Result monitor**.
- Announce corrections when COA reopens a result.
- Reset a judge's PIN from **Judging setup** when a judge is locked out. The reset also lifts the block, so the new PIN works at once. The PIN card says until when the judge can sign in. If it says sign-in has ended, the event is over and the new PIN cannot sign in.
- Nobody changes standings by hand. If something looks wrong, tell COA.

## Setting up awards

Set up the awards of each event before the final deliberation, on the **Awards** page.

1. Choose **New award**, pick the event, type the title (for example Best Debater) and the points the winner's team gets (75, or 0 for an award that only recognises the winner). A title is used once per event.
2. Edit or delete an award while it has no winner. Once COA set a winner it is locked, and Delete then archives it so its history stays. After COA finalizes, or once the edition is closed, nothing changes.
3. COA picks each winner in the final deliberation and types the winner's name. The name is shown on the public page after release, so get each winner's consent first and make sure your privacy notice says award winner names are published.

Awards for the whole edition (Best Float, Pabibo) and ranked special awards (Hiyas) are not set up here: COA records them as additions.

## Hiding the standings for the final reveal

During the final deliberation you can hide the public standings and reveal them at the closing programme, on the **Public standings** page. Releases keep running behind the curtain, and your own screens, exports and TVP's panel keep the real standings.

1. Choose **Hide standings**. Pick **Curtain** (the public sees only your headline and message) or **Anonymous** (ranks and points stay, every team is a mystery bib). In both, the race chart and the tie notes hide. The latest results stay visible.
2. Write a headline (3 to 80 characters, one line), an optional message up to 500 characters, for example "Covered Court 1, after the parade", and, if you want, a reveal time in Manila time.
3. Change it any time with **Edit curtain**.
4. Reveal with **Reveal now** and confirm, or let the reveal time pass: the release run opens it within a minute. Open pages show the full standings within about 45 seconds.

Every hide, edit and reveal is in the audit log. Hide after the update with this page is deployed and the venue TV was reloaded, so no old page keeps the full standings.

## Closing the edition

Close it from **Editions** only when every approved result has been published. The system refuses to close while results wait for release, and says how many. A result the tabulator verified without publishing (**Not published** in the result monitor) also blocks the close until the tabulator publishes it.

## Telegram group

If SSG wants alerts on Telegram, SSG makes one Telegram group and adds the SEMS bot. Send `/link` in the group and give the number it shows to JPG, who pastes it in the system settings and turns Telegram on. The group then gets the same short alerts as your bell, for example a result submitted, approved or corrected, a blocked tabulation or an overdue COA queue, with an **Open** button to the panel. Alerts never show scores or ranks. Nothing is sent until COA and the SSG liaison approve the deploy.

| Send | You get |
|---|---|
| `/standings` | The released public standings, the same as the public page |
| `/medals` | The medal table |
| `/results` or `/results <event>` | The latest released results, one button per event |
| `/department <code or name>` | One department's rank, points, medals and placings |
| `/schedule`, `/live`, `/upcoming` | Today's sessions and rounds, what is playing now, and the next ones |
| `/link` | This group's chat id and which alerts it gets |
| `/pending` | Results waiting for COA with their age, and today's events that have no result yet. It works only in the SSG and COA groups |

The bot only reads, and only released results. Anyone in a group can use the read commands.

## Before the event

A 30-minute walkthrough on the rehearsal edition. To work the event you must set up one event there from scratch.

Sources: [15-roles-and-permissions.md](../15-roles-and-permissions.md), [09-scoring-rules.md](../09-scoring-rules.md), [10-judging-rules.md](../10-judging-rules.md), [16-ux-and-ui.md](../16-ux-and-ui.md) (Overall scoring page), [23-runbook.md](../23-runbook.md) (closing the edition, INC-03), [24-training-and-handover.md](../24-training-and-handover.md), D44, D46, D51, D52, FR-PUB-014, FR-SET-010, OI-90, OI-99 to OI-102, D64, FR-PUB-015, D117, D118, D133, D137, [13-notifications.md](../13-notifications.md) (Telegram).
