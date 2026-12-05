# COA guide

For Commission on Audit members, the only people who can verify results. In the system your role is called **tabulator** and your panel the tabulator panel, shown with the COA label and logo.

## What you do

You check every result before it counts. Only COA can approve, correct, reject, lock or reopen a result, and only COA can unlock a judge's round. Every one of these actions is recorded with your name, the time and your reason. You also manage the volunteers: you create their accounts and assign them to events. You record the additions SSG decides: special awards and the daily War on Waste ranking. At the end you run the final deliberation, where deductions are recorded.

## Getting in

Sign in at `/tabulator` with the email and password JPG gave you. Leave **Remember me** unchecked on a shared computer: closing the browser then signs you out. You change the password the first time. The panel opens on the **Verification queue**. If you open another team's panel, you see a page that says which panel it is, with a button to your own panel.

## The screens

| Menu | Screen | What it is for |
|---|---|---|
| Verification | **Verification queue** | Results waiting for you, oldest first. The age colour turns amber at half the time limit and red at the limit (30 minutes unless JPG changes it) |
| Verification | **Event lifecycle** | Each event's state, and **Lock event** when it is finished |
| Verification | Review (opens from the queue) | The result, the score-sheet photo and the actions |
| Results | **Consolidation board** | Every scored event in one table, like the COA summary sheet: its status (judging progress, submitted, approved, locked), each team's place and points, a total per category and the overall standing. Official and Projected tabs. **Judge totals** shows each judge's scores and total for a judged event, with missing scores marked. It refreshes every 10 seconds. The final deliberation controls are here too |
| Results | **Standings** | Official and projected standings, with an **Additions** column and the additions by day in **Breakdown**. Record a tie decision, or recompute. The **Category** select ranks the teams by one category only: its points after deductions, without additions, ties broken on that category's gold, silver and bronze |
| Results | **Deduction reports** | Guideline infractions SSG reported, with the note and photos. Approve or reject each one, before or during the final deliberation. The badge counts the pending ones |
| Results | **Additions** | Special awards and daily rankings. Record, remove and export them |
| Results | **Day points** | The points each department earned on one event day, the running total, the rank and its change since the day before, with the projected day points beside them. A status says **Final**, **Provisional** (with the events still open) or **No scored events**. **Copy for posting** and **Export** |
| Events | **Events** | Read only, with a **Days** column, a read-only **Rounds** tab and a **Bracket** button, except the **Volunteers** tab. There **Assign volunteers** picks a volunteer, any number of rounds, and **Primary**. Leave the rounds empty to assign the whole event: that covers the final ranking only, not the rounds. Each round and the whole event has at most one primary. The **Covers** column shows what each row covers |
| Judging | **Judging progress** | Which judges have locked. Unlock a judge's round, or enter a missing judge's scores from the paper tally. **Judge scores** opens a side panel: a table of entries by judges (each judge's total out of 100 and the place on that judge's sheet), then a tab per judge with every criterion score. A score not given reads Missing. Point at a handle to see the judge's full name. **Score sheet** prints a PDF on US Letter for one judge or all judges, with a signature line, full name and affiliation per judge, for any round |
| Judging | **Unlock requests** | Requests from SSG to unlock a judge. Approve or decline |
| Accounts | **Volunteer accounts** | Create, edit, deactivate, reactivate and reset volunteers. Each new or reset password is shown **once**. **Rounds** opens a volunteer's page with **Assigned rounds**: day, date, time, venue, event, round, who plays, primary and the result state, in start order, with day and event filters |
| System | **Audit log** | Every change and who made it. SSG has its own read-only view of this edition's event, result, standings, slide and directory rows, without accounts, settings or request data |
| | **Dashboard** (`/tabulator/dashboard`) | Queue overview, the **Final deliberation** status, judged events waiting to be locked, recent decisions, **Today's points** |

**Deduction reports** and **Volunteer accounts** show counts at the top: reports by status, and volunteers on duty today and not assigned today.

Tables show the main columns only. More columns are under the column button at the top right of a table, and on a phone fewer columns show. When a row has two or more actions they sit in one **Actions** menu (the three dots), with delete or other destructive actions last.

## Exporting a table

Most tables have an **Export** button at the top right. Choose CSV, Excel or PDF and press **Download**. The file holds exactly what the table shows now, with your filters, search and sort, for the current edition. A PDF has the organisation logo, the edition, the time it was made and page numbers, ready to print. Projected and rehearsal figures carry a **PROJECTED, NOT OFFICIAL** or **REHEARSAL** band. Every export is written to the audit log. You can export at most 10 files a minute. You can export the consolidation board, standings, judging progress, events and the audit log. The audit log asks for a date range of at most 31 days. **Result sheet** on a review page exports that result with its ranking and every decision.

## Checking a result

1. Open a result from the queue with **Open for review**. It is now reserved for you for about 10 minutes. **Release claim** gives it back.
2. Compare the ranks with the photo of the score sheet. For a match with periods, the page shows a **Match score** line, such as "CEAS 2 – 1 BC · 25-20, 22-25, 15-13", and each team's periods. A winner that differs from the periods comes with the volunteer's reason in the remarks.
3. Choose one:
   - **Approve** when it matches. If a photo was promised and has not arrived, approval waits for it, unless you choose **Waive photos**.
   - **Correct and approve** when you need to change ranks or scores. Give a reason of at least 10 characters. If you change a match without new period scores, the periods of the version you corrected are kept.
   - **Forfeit or disqualify** an entry, with a reason.
   - **Reject** with a reason of at least 10 characters. The volunteer sees it and sends a new version.
4. An approved result counts at once in the official standings. It reaches the public page after the release delay.
5. To keep a final ranking off the public page, untick **Publish after the release delay** in the approve or correct modal. The result is still verified and counts for staff, and shows **Not published**. When it may go out, open it and use **Publish now**: it goes out on the next release run, within a minute. Leave the box ticked for the usual release.

## After approval

| Need | Action |
|---|---|
| The event is finished | **Lock event** on the Event lifecycle page. It needs an approved result for the final ranking and for every round. A judged event's judging round counts as done once its final ranking is approved |
| A mistake is found later | **Reopen**, with a justification of at least 20 characters. Fix it, then approve it again, or **Discard reopen** to keep the old one. The public page shows a **Corrected** tag |
| A judge must change locked scores | Unlock their round on **Judging progress**, with a reason |
| The winner of a match round must change, but its winner or loser already played the next round | The approval is refused: "The winner of Round 1 cannot change while Round 2 has a result. Reopen Round 2 first." Reopen the later round, then correct the earlier one. A correction that keeps the same winner goes through |
| A result arrived on paper | Enter it with the audit reason "late entry from paper" |

Two members may click at the same moment. The second one sees "already handled" and the current state. Nothing is done twice.

## Reading a bracket

Events with a round robin or a bracket have a **Bracket** button on the **Events** list and the event page. It shows the same diagram SSG sees, and refreshes every 10 seconds: who won, who dropped to the losers bracket, who is out and who plays next. You cannot change it.

- Press **Review result** on a match card to open that match's result for review, or the queue of the event when the newest result is not there yet.
- A draw in an elimination match is refused before it reaches you.
- When you approve the last match, the system builds the final ranking from the bracket, with the note "Built from the approved matches of the bracket.". It arrives in your queue like any result. Check the places against the bracket page (**Placings from the bracket**) and approve it once. A volunteer cannot type that final ranking.
- In double elimination a **Grand Final Reset** that is **Not needed** never blocks the lock of the event. When SSG turned the reset off (debate), there is none, and the Grand Final decides first and second.
- In a **Round robin and final** the Final gets league ranks 1 and 2 once you approve every league match. If a tie leaves the finalists open, it reads **Waiting for the league tie**. Decide as the guideline or the event officials say, then press **Settle league tie**, pick the two teams and write the reason (for example "Coin toss by both captains"). It is audited. The system then places the Final's winner 1st, its loser 2nd and the rest by the league table.
- In an event with **One place per college** (chess) only each college's best entry gets a place and points in the standings. The approved ranking stays as played.
- The event page also has a read-only **Rounds** tab.


## Watching a pageant live

**Pageant monitor** (Results) shows each Hiyas pageant as it happens, refreshed every 5 seconds: each segment's newest result and state, the judges who have locked, and a provisional crown from the scores so far. Only you see it live; SSG and TVP see approved scores only. A tab per judged segment opens the same **Judge scores** panel, and a segment row on the pageant's **Segments** table has it too. On a phone the crown table and the judge table scroll sideways with the first column kept in place. Review each segment result as usual. When the last segment is approved, the system sends the crown to your review queue ("Ready for COA review"); approve it like any final ranking. A segment cannot change after the crown is approved unless you reopen the crown. On a pageant's View page, **Copy volunteers** adds volunteers to chosen segments in one step.

- **Enter scores.** A segment that is not judged (Hiyas on the Go) shows "Scored by: COA entry" on the pageant's **Segments** table. Choose **Enter scores**, type each candidate's score from 0 to 100 from the tally sheet (0 for NO SCORE), attach one photo of the sheet and submit. It goes to the queue like any result, and you may approve it yourself.
- **Segment deductions.** SSG may file a deduction report on a segment: fixed points, points per judge or a percent of the segment score. When you approve it, it lowers that segment score at once and the crown follows. **Return to pending** takes it back. It is not part of the final deliberation.
- **Reopen the crown.** Once the crown is approved, a late segment result or segment deduction is refused. Open the crown's review page and choose **Reopen** with a reason. The monitor shows "Reopened, waiting for COA"; after the change the system rebuilds the crown, and you approve it again.
- **Open a tiebreaker.** When the crown has a tie, choose **Open tiebreaker** on the monitor, pick the tie and the segment (the Final Q and A). Its judges score only the tied candidates on the same criteria. When you approve that result it orders only those candidates; totals and other places never change. If they tie again, open another one.
- **Best in awards.** The monitor shows each Best in award with the suggested team per place from the approved segment scores after deductions. "tied, COA picks" means you decide. Confirm each place in the final deliberation.

## Final deliberation

After every scored event is locked, COA counts the guideline deductions, once per edition. Every deduction starts as an SSG **deduction report**; you never type a deduction yourself.

1. Lock every scored event. Until then the **Final deliberation** box on the dashboard names the first event that is not locked.
2. Choose **Start final deliberation** on the dashboard or the consolidation board.
3. Open **Deduction reports** (the board header shows how many are pending). Review each report: the team, event, points, guideline article, what happened and the photos. Choose **Approve** or **Reject** (say why; SSG sees it). You can review reports before the deliberation too: an approved report is then deducted when you start it, and one that no longer fits the team's points returns to Pending with the reason. A team's deductions in one event cannot add up to more than its points there.
4. A deduction cannot be edited. Choose **Return to pending** on the report (or **Remove deduction** on the board), say why, and decide again. **Deductions** lists the active ones.
5. Check the **Projected** tab. A cell reads "1st, 10.0, less 2.5 = 7.5": the place, the points, the deduction and what is left. The place never changes, only the totals. Official and the public page do not change yet.
6. To compare, switch **Apply deductions** or **Apply additions** off in the Tally view of the board. The board shows a preview and says so; nothing is saved.
7. Choose **Finalize deliberation** (it stays disabled while any report is pending), read the list, write a note of at least 20 characters (who agreed and how) and choose **Finalize and lock**. This cannot be undone. The deductions now count in the official standings, and the public page shows the new totals from the next release or when SSG closes the edition.

While the deliberation is in progress, set the winner of each award SSG set up:

- Choose **Assign award winner** on the consolidation board, pick the award, the **Place** when the award has more than one, and the team (only the teams with a place in that event are offered; every team for a whole-edition award such as Best Float), then choose who won: **The team**, **One person** (type the name) or **Several people** (type each name and press Enter, up to 10). The award's points go to the team's total as an addition. A 0-point award adds nothing.
- A wrong winner is fixed with **Remove award winner** (say why) and assigned again. **Award winners** lists every award and its winner, and Finalize lists them too, with "no winner yet" for any left open.
- The winner names are shown on the public page after release; a team winner shows only the team. You cannot assign or remove a winner before you start or after you finalize.

A report on a **category total** ("CEAS in Socio-Cultural total") is reviewed the same way. Approved, it lowers the team's points in that category and its total, never an event place or medal, and it can never exceed the team's points in that category. You cannot record one yourself from the board; it always comes from an SSG report.

When an event scores out of the weight, the paper tally fields read "Technique (out of 40)" and stop at 40, and the progress pages total each sheet out of 100.

Finalize is refused while an event is unlocked (after a reopen, lock it again) or while a team's deductions exceed its points. The board marks such a cell "deductions exceed points"; remove a deduction to fix it. SSG cannot close the edition while the deliberation is in progress.

## Additions

SSG decides special awards (for example Best Debater) and the end-of-day War on Waste ranking. You encode them on the **Additions** page. An addition adds to the team total and the overall order only. Places, medals, event and category points never change.

1. For an award, choose **Record addition**: the title, the team, the points (at most one decimal), the day it counts in, and when it belongs to an event, the event (the team must have a place in its official result). A place and a note are optional.
2. For War on Waste, choose **Record ranking** at the end of the day: the title, the day, then a place and points for each team. Every team is listed. Teams may tie, and the place is optional. When every team gets the same points (for example WOW 500 points), type them once in **Same points for every team**. Remove the row of a team that gets no points. One refused row saves nothing.
3. The same title on the same day for the same team is refused, whatever the case or spaces.
4. A wrong addition cannot be edited. Choose **Remove** on its row, say why (10 to 500 characters), and record it again.
5. An addition that belongs to an award winner shows the winner and has no Remove: remove the winner on the consolidation board instead.

You can record additions while the edition is active, before and during the final deliberation. Finalize freezes them, and the page then shows "Additions are frozen". They count in the official standings at once, and on the public page from the next release, as totals only. The Finalize list shows the active additions too.

## New since 2026-12-05

- The review page names debate sides Government and Opposition and shows "Tied for rank N" on a judged tie.
- The queue age band turns red only after the limit, with the overdue alert.
- **Consolidation**: each event row has **Result sheet**.
- **Judging progress**: **All segments, one judge** prints one sheet per judge for a whole pageant. With trimmed mean the dropped scores are marked.
- **Day points**: **Compare days** shows two days side by side.
- **Addition reports** from SSG arrive with the deduction reports. Approving one records the addition at once; it counts from the final deliberation on. Additions you type yourself stay for corrections, with a reason.
- Assigning or removing a volunteer's rounds sends them one notice.
- For weighted rounds, tabulate the rounds in order; the final ranking waits for the earlier rounds.
- **Audit log** lists the actions of COA, volunteers and judges.
- **Documents** and **Help desk** as in the other panels.

## Reading the standings

How the overall order is worked out depends on the edition's method, which SSG sets.

- **Accumulated points.** The department with the most points leads.
- **Percentage-based.** The page says "Percentage-based overall scoring" at the top, and an **Overall score** column (for example 43.75 %) comes before **Points**. The order follows the overall score. Points are still shown.

Open a department's breakdown to check a score. In a percentage edition it starts **By category**, one line per category, for example "Sports (weight 25.00 %): 5000.0 points, category score 100.00 %, adds 25.00 %". The category score is the department's points as a share of the category leader's points, and "adds" is what that category gives to the overall score. The "adds" lines sum to the overall score. **By event** follows. A tie decision is needed when departments are level on the overall score and on every tie-break rule.

Once you approve the first final result of a percentage edition, SSG can no longer change the method or the weights.

**Day points** turns a day **Final** once every scored event of that day has an approved final ranking and its last round has ended. TVP waits for it before posting, and SSG's end-of-day curtain can hide the public standings at that moment. Reopening an event turns its day Provisional again.

## Managing volunteers

1. On **Volunteer accounts**, choose **New volunteer** and give the name and a username. There is no team to pick: every volunteer is a COA member. The password is shown **once**: give it to the volunteer, who changes it at the first sign-in.
2. On **Events**, open an event, go to the **Volunteers** tab and choose **Assign volunteers**. Mark at most one volunteer as primary. A deactivated volunteer is not offered.
3. A volunteer who forgot the password: **Reset password** on their row. The new password opens in a credential modal that you can reopen for 30 minutes with **Show credential**, and their app is signed out.
4. A lost phone: **Deactivate** the account at once. Anything unsent on that phone is entered from the paper sheet. **Reactivate** when they are back.

You can manage volunteer accounts only. Staff accounts stay with JPG.

## Telegram group

If COA wants alerts on Telegram, COA makes one Telegram group and adds the SEMS bot. Send `/link` in the group and give the number it shows to JPG. JPG pastes it in the system settings and turns Telegram on. From then on the group gets the same alerts as your bell, for example a new result, a correction or an overdue queue, each with an **Open** button to the panel. Each alert starts with its status in capitals, such as **[SUBMITTED]**. A submitted, approved or corrected result also shows the category, event and round, the two teams with their scores, the winner and the periods, or the places (D219). Every other result alert is one line: status, event and round. The alerts start only after COA and the SSG liaison approve the deploy.

| Send | You get |
|---|---|
| `/standings` | The released public standings, the same as the public page |
| `/medals` | The medal table |
| `/results` or `/results <event>` | The latest released results, one button per event |
| `/department <code or name>` | One department's rank, points, medals and placings |
| `/schedule`, `/live`, `/upcoming` | Today's sessions and rounds, what is playing now, and the next ones. A match shows "CEAT vs SHS", or "Winner of Round 1" while a side is not known |
| `/link` | This group's chat id and which alerts it gets |
| `/pending` | Results waiting for review with their age, and today's events that have no result yet. It works only in the COA group (D217) |

The bot only reads. It never shows unreleased results, and while the standings are hidden it says so. Approving and correcting stay in the panel.

## Before the event

A 45-minute walkthrough on the rehearsal edition. To work the event each member must complete the three actions there: approve, reject, and correct with a reason.

Sources: [11-verification-and-audit.md](../11-verification-and-audit.md) (T2 to T11), [15-roles-and-permissions.md](../15-roles-and-permissions.md), [26-decisions.md](../26-decisions.md) (D63, D79 to D96, D117, D118, D134, D136, D151 to D155, D174 to D176, D182, D183 to D191, D192 to D198, D217, D219, D220, D222), [13-notifications.md](../13-notifications.md) (Telegram), [09-scoring-rules.md](../09-scoring-rules.md) (D51, EX-H), [16-ux-and-ui.md](../16-ux-and-ui.md), [10-judging-rules.md](../10-judging-rules.md), [24-training-and-handover.md](../24-training-and-handover.md), [23-runbook.md](../23-runbook.md), OI-88 (age colours), OI-21 (one member approves). SEMS-82: D231, D238, D239, D240, D244, D248, D254, D255, D257.
