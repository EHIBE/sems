# Event-day checklist

For the people running an event day: the JPG incident lead, the COA desk, the SSG liaison, the TVP lead and the floater volunteers.

The full runbook, with every command, is [23 Event-day runbook](../23-runbook.md). This page is the short version to print. It has not been rehearsed on the real server yet. The names and phone numbers are filled in before the event.

## Who decides

| Role | Decides |
|---|---|
| Incident lead (JPG) | When to fall back to a lower level. Owns the technical response |
| COA desk | Every ruling on a result |
| SSG liaison | Every announcement, schedule change and change to the public delay |
| Everyone | Nobody changes standings by hand outside the system |

## The day before

- [ ] Take a backup and check it restores (on staging).
- [ ] Stop the scheduler for five minutes and check that the public page does not leak anything and recovers.
- [ ] The JPG **System health** page is green: scheduler, queue, release lag, backup, disk.
- [ ] The frequent backup setting is on for event days.
- [ ] The real edition is active. Rehearsal accounts are deactivated. No demo edition and no `demo.*` account exist on the host (the demo is local only).
- [ ] Phones are charged. Volunteers and judges have signed in once.
- [ ] Every round of the day has its time, venue and a primary volunteer, and each scored event has a whole-event volunteer for its final ranking (the volunteer's **Assigned rounds** page in the tabulator panel). A whole-event assignment does not cover rounds.
- [ ] If Telegram is approved for use: the bot is in the COA, SSG, TVP and JPG groups, each group's `/link` number is saved in **Telegram groups**, the **Telegram notifications** flag is on, and `/standings` answers in each group.
- [ ] SSG has set up the awards of each event (organizer **Awards**) and has each likely winner's consent to publish their name.
- [ ] Every event with a round robin or bracket has its bracket built on its **Bracket** page before its first match, with the seeding SSG agreed and every match timed. Once a result is in, the bracket can no longer be rebuilt.
- [ ] Before the bracket is built: debate has **Grand Final Reset** off, pickleball uses **Round robin and final**, and each sport with sets, games, quarters or innings has its **Match scores** set (volleyball 3 sets and 5 in the final). These lock with the first result.
- [ ] Chess has its entries labelled per college and **One place per college** on.
- [ ] Each judged event's setup is final: **Score out of the weight** on where the paper sheets score each criterion out of its weight, and the **Score increment** set. These freeze with the first judge score.
- [ ] Every volunteer's app is updated, so the match form asks for period scores.
- [ ] The queue worker runs (the **System health** queue card is green). Without it, the final ranking of a bracket event is not built when its last match is approved.
- [ ] The paper kit is packed: score sheets, pens, event lists, the department list, an offline copy of the standings, phone numbers.

## Two hours before start

- [ ] A volunteer sends a result offline, reconnects, and it appears once.
- [ ] COA approves a result, the delay passes, and the public page updates.
- [ ] COA corrects a score, and the audit log shows before and after.
- [ ] A judge scores and cannot see the other judges.
- [ ] SSG resets a judge PIN and the old sign-in stops working.
- [ ] The Wi-Fi works at each venue.
- [ ] The venue TV plays the slideshow (`/?tv=1`, **Full screen**): every slide shows, the standings slide is current, **Coming up** lists the next sessions with the right times and venues, and the screen does not sleep. SSG has checked every image slide that is on.
- [ ] The public page shows the general standings only (no category filter since 2026-12-05).

## New checks since 2026-12-05

- [ ] One volunteer phone gets a test notice (notices turned on, app installed).
- [ ] JPG on duty has the admin **Help desk** open.
- [ ] The manuals and the event guidelines are on **Documents**.
- [ ] The maintenance banner is off.

## During the day

- The incident lead keeps the **System health** page open on their phone.
- COA works the queue oldest first.
- SSG watches the public board and its **Result monitor**, which shows results once COA approves them. TVP posts verified results.
- A schedule change made by the SSG liaison shows publicly on `/schedule` when viewers reload, within about a minute and a half, with a Rescheduled tag.
- Paper results go to the COA desk and are entered with the reason "late entry from paper".
- A round robin and final whose Final reads **Waiting for the league tie** needs COA: decide with the event officials and use **Settle league tie** with the reason.
- The Telegram groups get the same alerts as the bell. The SSG group hears only about approved, corrected and locked results (D217). `/pending` in the COA group lists what waits. The panel stays the place to act. If Telegram stops, nothing else stops.

## Pageant day

- COA keeps **Pageant monitor** open during Hiyas and checks that each segment's judges have locked.
- The queue worker must run, or the crown waits after the last segment is approved (OI-258).
- Reprint a judge's PIN card within 30 minutes with **Show credential**; after that, reset the PIN.
- Hiyas on the Go is not judged: the COA desk keeps the signed tally sheet, types each candidate's score with **Enter scores** on the pageant's Segments table and attaches one clear photo of the sheet (JPEG or WebP, at most 1.5 MB).
- SSG files segment deductions (absence, tardy, back-up performers, overtime) before COA approves the crown. After that COA must reopen the crown.
- Coronation night: the Final Q and A judges stay seated until the crown is approved. If the crown shows a tie, COA uses **Open tiebreaker** on the Pageant monitor, the same judges score only the tied candidates, and COA approves that result.
- SSG has set up each Best in award with its segments and places; COA confirms the places in the final deliberation.

## When something breaks

```mermaid
flowchart TD
    A["Something looks wrong"] -->|"first ask"| B{"Is the public board stale?"}
    B -->|"yes"| C["Check the Scheduler and Release lag cards. JPG runs the release by hand"]
    B -->|"no"| D{"Can volunteers send?"}
    D -->|"no"| E["Check the phone's Queue and press Sync now. Else use paper"]
    D -->|"yes"| F{"Is a judge locked out?"}
    F -->|"yes"| G["SSG or JPG resets the PIN (this also lifts the block)"]
    F -->|"no"| H{"Was a wrong result published?"}
    H -->|"yes"| I["COA reopens and corrects. SSG announces"]
    H -->|"no"| J{"Is the server down?"}
    J -->|"yes"| K["Incident lead declares a fallback"]
    J -->|"no"| L["Incident lead checks the runbook incident table"]
```

## Falling back

The incident lead names the level and the time, tells the COA desk and the SSG liaison first, and SSG tells the volunteers and judges.

```mermaid
flowchart TD
    A["Is SEMS up and the core loop stable?"] -->|"yes"| N["Normal: full SEMS"]
    A -->|"no, but results can still be checked and shown"| FA["Fallback A: core loop only, judging on paper"]
    A -->|"no, the system cannot be trusted"| FB["Fallback B: Google Forms and Sheets"]
    A -->|"no network or no server"| FC["Paper only: printed sheets, COA signs, entered later"]
```

Before the event the level is set at the 20 November checkpoint. On the day, the usual step down is to paper for one venue or for everyone.

## End of the day and after

- [ ] Final backup.
- [ ] Export the final official standings as PDF and Excel (**Export** on the Standings page).
- [ ] COA locks the day's finished events.
- [ ] COA records the day's War on Waste ranking from SSG (**Record ranking** on the Additions page; **Same points for every team** when all get the same, the place optional) and any special award of the day.
- [ ] TVP opens **Day points**, waits for **Final**, uses **Copy for posting** and posts. If the day stays Provisional, ask COA about the events it lists.
- [ ] If SSG scheduled the end-of-day curtain, check that `/` shows it within a minute of the day turning Final or of the set time. SSG reveals by hand.
- [ ] Final day: if SSG wants a big reveal, SSG hides the public standings on the **Public standings** page of the organizer panel before the deliberation, TVP stops posting standings, and SSG reveals them at the closing programme with **Reveal now** or a reveal time.
- [ ] Every event day: SSG files a deduction report with photos for each guideline infraction it catches, on one event or on a team's category total, and COA reviews the pending reports (**Deduction reports**) so few are left for the deliberation.
- [ ] After the last event day: COA locks every scored event, then runs the final deliberation, approves or rejects every pending deduction report, assigns every award winner (**Assign award winner** on the consolidation board) and finalizes it with a note.
- [ ] Next day: check every approved result is published and the final deliberation is finalized, then SSG closes the edition. The close is refused while the deliberation is in progress. The final snapshot carries the totals after deductions. Write the after-action notes, rotate the secrets (the Telegram bot token too), and hold the retrospective within a week.

Sources: [23-runbook.md](../23-runbook.md) (CHK-01 to CHK-07, INC-01 to INC-12), [22-risks-and-contingencies.md](../22-risks-and-contingencies.md) (FB-0 to FB-3), [24-training-and-handover.md](../24-training-and-handover.md), [13-notifications.md](../13-notifications.md) (Telegram), D216, D217, OI-42, D64, D79 to D96, D117 to D119, D134, D152, D154, OI-250, FR-PUB-015, D174 to D179, D183 to D187, D192 to D198. SEMS-82: D241, D242, D247, D252.
