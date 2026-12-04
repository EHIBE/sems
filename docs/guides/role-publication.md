# TVP guide

For The Voice Publication staff who report results. In the system your role is called **publication** and your panel the publication panel, shown with the TVP label and logo.

## What you do

You follow results as they are verified and post them first. You cannot change any result or setting. The one thing you write is your own coverage tracker: your staff list, who covers each round, and how far each round's post has got (see [Tracking coverage](#tracking-coverage)).

## Getting in

Sign in at `/publication` with the email and password JPG gave you. Leave **Remember me** unchecked on a shared computer: closing the browser then signs you out. You change the password the first time. The panel opens on the **Live feed**. If you open another team's panel, you see a page that says which panel it is, with a button to your own panel.

## The screens

| Menu | Screen | What it is for |
|---|---|---|
| Results | **Live feed** | Every result with its place on the path Sent, Verified, Released. A match with periods shows its score line under the result, such as "CEAS 2 – 1 BC · 25-20, 22-25, 15-13". **Copy summary** gives you text ready to paste, on a phone too (see [The copy summary](#the-copy-summary)) |
| Results | **Standings** | Official standings, and projected standings that include unverified results (clearly labelled). The **Category** select ranks the teams by one category only, for posts such as "Sports standings after day 2": its points after deductions, without special awards or daily rankings |
| Results | **Day points** | The points each department earned on one event day, the running total, the rank and its change since the day before, with the projected day points beside them. A status says **Final**, **Provisional** (with the events still open) or **No scored events**. **Copy for posting** and **Export** |
| Verification | **COA activity** | What COA has approved, corrected or rejected |
| Events | **Events** | Read only, with a **Rounds** tab and a **Bracket** button |
| Events | **Coverage** | Each round with its writers, photojournalists, editorial status and post link. You assign staff and set the status here |
| Directory | **Publication staff** | Your writers and photojournalists for this edition |
| Judging | **Judging progress** | Which judges have locked, read only. **Judge scores** shows each judge's scores by handle |
| | **Dashboard** (`/publication/dashboard`) | **Needs coverage**, **Ready for a pubmat**, **Today's points**, release status, upcoming releases, a standings preview and recent results |

Tables show the main columns only. More columns are under the column button at the top right of a table, and on a phone fewer columns show. When a row has two or more actions they sit in one **Actions** menu (the three dots), with delete or other destructive actions last.

## Exporting a table

Most tables have an **Export** button at the top right. Choose CSV, Excel or PDF and press **Download**. The file holds exactly what the table shows now, with your filters, search and sort, for the current edition. A PDF has the organisation logo, the edition, the time it was made and page numbers, ready to print. Projected and rehearsal figures carry a **PROJECTED, NOT OFFICIAL** or **REHEARSAL** band. Every export is written to the audit log. You can export at most 10 files a minute. You can export the standings and the live feed. Never post a file marked PROJECTED as official.

## What you may post

- Post a result once it is **Verified**. That means COA approved it.
- Never post projected standings as official. They include results COA has not checked.
- The public page shows a result only after the release delay. Your post may come first. That is intended.
- A result marked **Not published** in the **Publication** column was verified but held back by the tabulator. Do not post it. Its copied summary ends with "Not for publication."
- When COA reopens and corrects a result, the public page shows a **Corrected** tag. Post the correction the same way.
- When the **Release status** shows **Public standings: Hidden**, SSG is keeping the standings for the final reveal. Do not post the standings or who leads until they are revealed. The status shows the reveal time when SSG set one.

## The copy summary

**Copy summary** on the live feed copies the result as plain text (D218). A match reads:

```text
[SUBMITTED] Basketball (Men) - Championship Game (Sports)
BC (84) vs. CEAT (72)
Winner: BC
Q1 20-18, Q2 22-15, Q3 19-20, Q4 23-19
Venue: Covered Area 1
Submitted at 14:02. Unverified, can change.
```

A draw reads **Draw** instead of the winner. Overtime reads **OT**. A ranked round lists the places instead, such as "1st: BC (91.25)", and a final ranking says **Champion**, **1st Runner Up** and so on. The last line says whether COA verified it. The text never names a volunteer or a judge. More in EX-N of [09-scoring-rules.md](../09-scoring-rules.md).

## Tracking coverage

**Add your staff.** Open **Publication staff** under **Directory** and press **New staff member**. Type the name (2 to 80 characters) and pick **Writer** or **Photojournalist**. A name can appear once per role in an edition. Use **Edit** to fix a name or role. When someone leaves, use **Deactivate**: there is no delete, so past coverage keeps the name. **Reactivate** brings them back. The list shows active staff first; change the **Active** filter to see the rest. Only names and roles are kept, no phone or email.

**Assign coverage.** Open **Coverage** under **Events**. It shows today's rounds; change the **Day** filter for another day, or clear it for every round. Rows with nobody show **Needs a writer** or **Needs a photojournalist**. On a row, open **Actions**, then **Assign staff**, and pick one or more people. To give the same people several rounds at once, tick the rounds and press **Assign staff** at the top. Someone already on a round is skipped. **Unassign staff** on a row removes the people you pick from that round. Only active staff of this edition can be picked. A pageant segment is covered through its rounds.

**Set the editorial status.** On a row, choose **Set editorial status** and pick **Pending**, **Pubmat created** or **Posted**. Add the **Post link** once it is posted; it must start with `https://`. You can move a status back too, for example from Posted to Pubmat created if a post was taken down. The status is only your tracker: it never changes or releases a result.

**Use the two widgets.** On the dashboard, **Needs coverage** lists today's rounds still missing a writer or a photojournalist, with the start time and what is missing; click a row to open **Coverage**. **Ready for a pubmat** lists rounds whose result COA has approved and whose status is still **Pending**, newest first. Click a row to copy its summary, the same text as **Copy summary**, then make the pubmat and set the status. Each widget shows up to 10 rounds.

If SSG rebuilds a bracket, its old rounds are deleted with their coverage and status. Assign the new rounds again.

Every change is written to the audit log. JPG can see your staff list but cannot change it. SSG and COA do not see your coverage.

## Posting the day's points

1. Open **Day points** under **Results**. It opens on today.
2. Wait until the status says **Final**. While it says **Provisional**, it lists the events still open; do not post yet.
3. Choose **Copy for posting**, then **Copy text**, and paste it into your post. It reads, for example, "1. CEAT Orange Foxes: +18.0 today, 18.0 total".
4. Need a file? **Export** gives CSV, Excel or PDF.

An event counts on the day of its last scheduled round, not the day its result was released, so the public race chart can put a late result on the next day. A rank on this page ignores the tie-break rules; for the order of tied departments, use **Standings**. If COA reopens an event after you posted, its day turns Provisional again; post a correction once it is Final.

If SSG scheduled the end-of-day curtain, the public standings hide by themselves once the day is Final or at the set time. The curtain can show a link to your official results page. Do not post the standings while the release status says **Hidden**.

## Pageants and private events

A Hiyas segment's result is never public. Post only the crown of each pageant once it is released. An event marked "Closed to the public" still shows on the public schedule so students know not to go. An event that does not release its result never shows one on the public page.

## Reading the standings

SSG chooses how each edition's standings are totalled.

- **Accumulated points.** The most points leads.
- **Percentage-based.** Each category is worth a share of 100 percent, and the category winner earns all of it. The **Standings** page and the dashboard preview show an **Overall score** column (for example 43.75 %), and the order follows it. Points are still shown. A department's breakdown lists what each category adds to the overall score.

In a percentage edition, report the overall score as a percentage and gaps as percentage points, for example "Black Manta Rays lead Red Lions by 6.25 percentage points". The public page and TV mode use the same words.

## Reading a bracket

Events with a round robin or a bracket have a **Bracket** button on the **Events** list and the event page. It shows who won each match, who dropped to the losers bracket, who is out and who plays next, and refreshes every 10 seconds. You only read it. A match marked **Result awaiting approval** is not verified yet; **Decided** means COA approved it. Match results never reach the public page. The event's places count only once COA approves its final ranking, and that follows the posting rules above. The event page also has a read-only **Rounds** tab.

**Match scores for posts.** The live feed shows each match's score with every set, game, quarter or inning, and the result sheet export has the same line. Check that the result is **Verified** before you post a score. Scores are never on the public page, so your posts are where the public reads them. In a **Round robin and final** the Final decides 1st and 2nd, and the league table places the rest. In an event with **One place per college** (chess) a college's second entry gets no place in the standings.


## Telegram group

If TVP wants alerts on Telegram, TVP makes one Telegram group and adds the SEMS bot. Send `/link` in the group and give the number it shows to JPG, who pastes it in the system settings and turns Telegram on. The group then gets the same alerts as your bell, for example a result submitted or approved and a public release done, with an **Open** button to the panel. Each alert starts with its status, such as **[SUBMITTED]**. A submitted, approved or corrected result also shows the category, event and round, the teams with their scores and the winner, or the places, each team with its colour heart (D219). Other result alerts are one line. Nothing is sent until COA and the SSG liaison approve the deploy.

| Send | You get |
|---|---|
| `/standings` | The released public standings, the same as the public page |
| `/medals` | The medal table |
| `/results` or `/results <event>` | The latest released results, one button per event |
| `/department <code or name>` | One department's rank, points, medals and placings |
| `/schedule`, `/live`, `/upcoming` | Today's sessions, what is playing now, and the next sessions |
| `/link` | This group's chat id and which alerts it gets |

The commands show only what the public page shows. An alert that a result is approved is not a release: post it only once it is **Verified**, as above.

## New since 2026-12-05

- The result feed always shows "Unverified. Can change." while it lists a result COA has not approved. Do not post those.
- Every export also comes as **JSON**, handy for pubmat templates.
- **Day points** can **Compare days**.
- **Documents** shows SSG's guidelines and the TVP manual. **Help desk** reaches JPG.

## Before the event

A 15-minute walkthrough on the rehearsal edition, which uses fake data and is never public.

Sources: [15-roles-and-permissions.md](../15-roles-and-permissions.md), [09-scoring-rules.md](../09-scoring-rules.md) (D51), [14-public-ranking.md](../14-public-ranking.md), [16-ux-and-ui.md](../16-ux-and-ui.md), [24-training-and-handover.md](../24-training-and-handover.md), [13-notifications.md](../13-notifications.md) (Telegram), D8, OI-16, D117, D118, D155, D193, D197, D198, D174 to D181, OI-269, OI-271, OI-272, D218, D219, D224 to D229. SEMS-82: D241, D242, D253, D255, D256.
