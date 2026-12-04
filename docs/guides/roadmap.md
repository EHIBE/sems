# Roadmap and next steps

For the SSG, COA and TVP leads and the JPG team: what must happen between now and the event, and who has to do it.

## The short version

The software is built. What is left is mostly not code:

1. **Decisions only the owners can make.** The event dates, the server, the points tables, the judging method, the tie and forfeit rules, and the privacy notice. Several of these are already late.
2. **Trying it for real.** On the real server, on real phones at a venue, in real browsers, with a backup restored and a load test run.
3. **A few approvals and fixes.** Two security updates, a load-testing tool, and small fixes the owners choose.
4. **People.** Data entry for the 2026 edition, a rehearsal, training, and a filled-in event-day runbook.

Each step has an ID such as `NS-08`, an owner and a latest safe date in the [plan to the event](../21-delivery-plan.md#plan-to-the-event). This page is the summary. The plan is the source.

## The calendar

The dates are the project lead's working assumption. The event dates themselves are not confirmed yet.

```mermaid
gantt
    title SEMS phases (event dates not final)
    dateFormat YYYY-MM-DD
    axisFormat %b %d
    section Build
    Foundations and spikes          :done, p0, 2026-10-07, 2026-10-18
    Core data and scoring           :done, p1, 2026-10-19, 2026-11-01
    section Verify
    Verification and public page    :p2, 2026-11-02, 2026-11-15
    PWAs and hardening              :p3, 2026-11-16, 2026-11-27
    Checkpoint                      :milestone, m1, 2026-11-20, 0d
    Code freeze                     :milestone, m2, 2026-11-27, 0d
    section People
    Rehearsal and training          :p4, 2026-11-28, 2026-12-05
    Buffer and go-live prep         :p5, 2026-12-06, 2026-12-11
    section Event
    Event days                      :crit, p6, 2026-12-12, 2026-12-19
```

## Added on 5 December 2026

The meeting requests are built. Before the event: set up web push and email on the server, add the audit log triggers and revoke the grants, replay the new migrations on the QA database, check notices on a real Android and iOS phone, upload the manuals to Documents, and staff the help desk.

## What each group needs to do now

| Who | What | Latest safe date |
|---|---|---|
| SSG | Confirm the event dates | Already late (was due 14 October) |
| SSG | Send the 2026 event list and schedule | Already late (was due 25 October) |
| NDDU IT, with JPG and SSG | Answer the server questions, or JPG and SSG choose a rented server and a date to switch | Already late (was due 14 October) |
| JPG | Confirm who works on the project and for how many hours | Already late (was due 14 October) |
| SSG and COA | Decide the tie rule, the forfeit rule, the rounding of tied points and who sees the unofficial standings, and confirm how the percentage-based overall scoring is calculated, if SSG wants it (OI-99 to OI-102) | 10 November |
| SSG | Choose the judging method and the criteria for each judged event | 10 November |
| SSG | Enter the points table of every scored event | 17 November |
| SSG, then the data protection officer | Write the privacy notice in the SSG panel and have it reviewed. Volunteers and judges cannot sign in to the apps until it has text | 17 November, and before the rehearsal at the latest |
| COA | Answer the COA policy questions (edit window, photos, who approves, late results, reopening) | 10 November for reopening, 27 November for the rest |
| JPG | Restate how the 20 November checkpoint is measured, now that everything is built | 13 November |
| SSG, COA, TVP | Approve the documented scope | Before the rehearsal |

## The longest chain

The server is the bottleneck. Until there is a server, JPG cannot deploy, cannot test HTTPS, cannot rehearse a restore and cannot run the load test. Those are the conditions to pass the 27 November freeze. Everything after the freeze (rehearsal, training, go-live) waits on them.

```mermaid
flowchart LR
    A["Server answer"] -->|"lets JPG"| B["Deploy and test the host"]
    B -->|"then"| C["Restore drill and load test"]
    C -->|"pass"| D["Freeze, Nov 27"]
    E["Privacy notice"] -->|"lets apps sign in"| F["Rehearsal, Nov 28 to Dec 5"]
    D -->|"opens"| F
    F -->|"everyone trained"| G["Event, Dec 12"]
```

## What will not happen before the event

Exports (CSV, Excel and PDF of the staff tables) are built. Telegram is built too: each staff team can get its alerts in its own Telegram group, and a bot answers questions about the standings and the schedule. It goes live only if COA and the SSG liaison approve it during the freeze. Two-factor sign-in, push notifications, certification, extra judging methods, a spreadsheet import of events, per-category champions and a multi-stage pageant structure are all "Release 2". They come only if the 20 November checkpoint is clearly green, and the recommendation is to leave them for the next edition.

If something goes wrong, there is a ladder of fallbacks, from a reduced system down to Google Forms and Sheets and finally paper. The [event-day checklist](event-day-checklist.md) shows when each one applies.

Sources: [21-delivery-plan.md](../21-delivery-plan.md) (calendar, NS-01 to NS-36), [22-risks-and-contingencies.md](../22-risks-and-contingencies.md), [27-open-items.md](../27-open-items.md) (OI-01, OI-05 to OI-07, OI-16, OI-35, OI-36, OI-38, OI-43, OI-44, OI-49, OI-57, OI-62, OI-90), D30. SEMS-82: D231 to D259, OI-315 to OI-318.
