# Workflow video script

For the owner, who records the overall workflow video asked for at the 2026-12-03 meeting. It walks the demo world scene by scene: who is signed in, where to click, what to say, and about how long each scene takes. The whole video runs about 25 minutes. Record each scene as its own clip.

## Before recording

| Step | What |
|---|---|
| 1 | On a local machine with an empty database: `php artisan migrate`, `php artisan db:seed`, then `php artisan db:seed --class=DemoIntramuralsSeeder` (the demo world). Run it after 03:00 Manila time |
| 2 | Keep three terminals running: `php artisan queue:work`, `php artisan reverb:start`, `php artisan schedule:work`. Build the apps once with `npm run build` and `npm run build:pwa` |
| 3 | Demo accounts: `demo.jpg` (JPG admin), `demo.ssg1` (SSG), `demo.coa1` (COA), `demo.tvp1` (TVP), `demo.vol1` (volunteer). Each changes its password at first sign-in. Judge PINs are printed once by the seeder; SSG can reset one in a judging setup |
| 4 | For phone notices, set `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` and `VAPID_SUBJECT` in `.env` and use HTTPS (Herd: `herd secure`). Without them scene 3 shows "Notices outside the app are not set up on the server." |
| 5 | Use one browser window per role, phone width (390 pixels) for the volunteer and judge apps |
| 6 | Run `php artisan sems:demo:advance` between scenes when a step needs the demo to move on |

## Scenes

| # | Scene | Who | Where | Steps | What to say | Time |
|---|---|---|---|---|---|---|
| 1 | Opening | Narrator | The public page `/` | Show the general standings and the schedule | "This is the scoring and event monitoring system for the intramurals. The public sees one general view of the standings, only after COA approves." | 1 min |
| 2 | Event setup with side labels and a bracket | `demo.ssg1` | `/organizer`, **Events** | Open Debate, show **Side labels: Government and Opposition** and **Grand Final Reset** off. Open its bracket page and point at "Game 1", "Game 2", "Game 3" | "SSG sets each event. Debate names its sides Government and Opposition. Seeds come from last year's results. Games where both teams are known are played first, so game 1 is seed 4 against seed 5. In other double elimination events the Grand Final Reset is the twice-to-beat." | 2 min |
| 3 | Volunteer sign-in, install and notices | `demo.vol1` | `/volunteer` on a phone | Sign in, change the password, open **Install guide** and show the Android and iOS steps. On **Account**, under **Notices**, turn notices on | "Volunteers add the app to the home screen, then turn on notices so they hear about their rounds even when the app is closed." | 2 min |
| 4 | Assignment notice | `demo.coa1`, then `demo.vol1` | `/tabulator`, volunteer **Assigned rounds**; the phone | Assign the volunteer to a round and save. Show the notice on the phone and in the app inbox | "When COA assigns or removes rounds, the volunteer gets one notice listing them." | 1.5 min |
| 5 | Result entry for debate | `demo.vol1` | `/volunteer`, the Debate round | Enter the scores for Government and Opposition, submit | "The volunteer enters both sides. Debate shows Government and Opposition instead of Home and Away." | 1.5 min |
| 6 | COA review | `demo.coa1` | `/tabulator`, review queue | Open the debate result: the sides are named. Open a judged result with a tie and show "Tied for rank N". Point at the queue age band | "COA checks each result. Ties show as tied. The age band turns red only after the 30 minute limit, together with the overdue alert." | 2 min |
| 7 | Approve and push | `demo.coa1`, then `demo.vol1` | Review page; the phone | Approve. Show the approved notice on the phone | "Approval reaches the volunteer at once in the app and as a phone notice." | 1 min |
| 8 | Judge scores a pageant with a cut | A Hiyas judge | `/judge` | Sign in with the PIN, score the segment, lock. Then in `/organizer` show a segment with **Cut to top N after this segment** and in the next segment that only finalists are listed | "Judges score on their phones. A pageant can cut to the top five; the later segments list only the finalists, and the crown ranks them by the later segments." | 2.5 min |
| 9 | COA consolidation | `demo.coa1` | `/tabulator`, **Consolidation** | On an event row choose **Result sheet** and show the PDF | "From the consolidation board COA prints the result sheet of any event." | 1 min |
| 10 | Combined judge score sheet | `demo.coa1` | **Judging progress**, the Hiyas event | Choose **All segments, one judge**, pick a judge, show the PDF with the final weighted line and the signature line. If the event uses trimmed mean, show the dropped scores marked | "Each judge signs one sheet that covers every segment." | 1.5 min |
| 11 | Day points, compare days | `demo.coa1` or `demo.ssg1` | **Day points** | Choose **Compare days**, pick day 0 and day 1 | "Compare two days side by side: points per day, the difference and the ranks." | 1 min |
| 12 | Addition report | `demo.ssg1` | `/organizer`, **Deduction reports** | File a new report with direction **Addition**, a team, points, title "War on Waste", note. Submit | "SSG reports additions such as WOW the same way as deductions." | 1.5 min |
| 13 | COA approves and deliberates | `demo.coa1` | `/tabulator`, the report; **Final deliberation** | Approve the addition report. Start the deliberation and show the addition counted; finalize | "COA approves, and every addition counts only from the deliberation on, like deductions. Finalizing makes it official." | 2 min |
| 14 | TVP feed and export | `demo.tvp1` | `/publication`, **Result feed** | Point at the callout "Unverified. Can change." Export as JSON | "TVP sees results early but always with this warning. Exports come as CSV, Excel, PDF or JSON for pubmats." | 1.5 min |
| 15 | JPG volunteer password reset | `demo.jpg` | `/admin`, **Volunteer passwords** | Reset a volunteer password and show the credential modal | "JPG can reset a volunteer's password on the spot." | 1 min |
| 16 | Maintenance banner | `demo.jpg` | **System settings** | Type a banner text, turn on the flag, show it on a panel, the volunteer app (reload) and the public page. Turn it off | "Before maintenance JPG warns everyone with one banner." | 1 min |
| 17 | Help desk | `demo.coa1`, then `demo.jpg` | **Help desk** in both panels | COA chooses **Need help?** and sends a ticket. JPG replies and closes; COA sees the answer | "During the simulation and the event, staff ask JPG here. Each ticket is the record." | 1.5 min |
| 18 | Documents | `demo.ssg1`, `demo.jpg`, `demo.tvp1` | **Documents** | SSG uploads an event guideline PDF. JPG uploads a manual for the Tabulator panel. TVP opens the guideline and does not see the COA manual | "Guidelines from SSG reach every staff panel. Each manual shows only in its own panel." | 1.5 min |
| 19 | Audit logs per panel | `demo.ssg1`, `demo.coa1`, `demo.jpg` | **Audit log** in each panel | Show SSG rows only from SSG, COA rows from COA, volunteers and judges, and JPG all rows | "Every change is recorded and cannot be edited, even in the database. Each office sees the actions of its own people." | 1.5 min |
| 20 | Close | Narrator | The public page | Show the standings after release | "From the volunteer's phone to the public page, every score is checked by COA first." | 0.5 min |

## After recording

Upload the video where the SSG and COA leads can reach it, and add it to the admin panel **Documents** only if it is a PDF handout; the video itself is shared outside the system.

Sources: [23-runbook.md](../23-runbook.md) (Demo data, SEMS-82 operations), [26-decisions.md](../26-decisions.md) D231 to D259, meeting register A-01.
