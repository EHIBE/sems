# SEMS in one page

For anyone new to the project: SSG, COA and TVP members, volunteers, judges, and new JPG developers.

## What it is

SEMS, the Scoring and Event Monitoring System, keeps the official scores of NDDU Intramurals 2026. The Junior Programmers Group (JPG) builds and runs it. The Supreme Student Government (SSG) sets up the events and the points. The Commission on Audit (COA) checks every result before it counts, and manages the volunteers who enter them. The Voice Publication (TVP) reports the results.

The idea is simple. A result is entered once at the venue, checked once by COA, and then shown to everyone from the same record. No one copies numbers from one sheet to another, and nobody changes the standings by hand.

## Who uses which part

| Person | Uses | To do what |
|---|---|---|
| Volunteer | The volunteer app on their phone (`/volunteer`) | Send the final ranking of their event, with a photo of the score sheet. Works offline and sends when the signal returns |
| Judge | The judge app on their phone (`/judge`) | Score each entry of a judged event (for example a pageant) with a handle and a PIN. Judges never see each other's scores |
| COA member | The COA panel (`/tabulator`) | Check each result, then approve, correct, reject, lock or reopen it. Only COA can do this. Create the volunteer accounts and assign volunteers to events |
| SSG officer | The SSG panel (`/organizer`) | Set up the edition, events, points tables and judges. Watch the results come in |
| TVP staff | The TVP panel (`/publication`) | Follow the live feed and the standings, and copy summaries for posts |
| JPG | The JPG panel (`/admin`) | Run the system: accounts, health, backups, settings |
| Super administrator | The JPG panel (`/admin`) | Everything JPG does, plus the names, logos and colours the system shows (**Branding**), and the other super administrator accounts |
| Anyone | The public page (`/`) | See the team (department) standings once results are released |
| Anyone | The schedule page (`/schedule`) | See when and where each event is played, filter by team or category, and spot a Rescheduled tag. It shows no results |

The system itself uses general names, so another school could use it: the admin, organizer, tabulator and publication panels. At NDDU they carry the JPG, SSG, COA and TVP names and logos, and the competing teams are the departments.

To support staff, the super administrator can **View as** any active staff account from **Staff users**. A banner shows whose view it is, with a **Return** button, and everything done is recorded with the super administrator as the impersonator.

## How the pieces fit

```mermaid
flowchart LR
    V["Volunteer app"] -->|"sends results"| S["SEMS server"]
    J["Judge app"] -->|"sends scores"| S
    S -->|"queue to check"| C["COA panel"]
    C -->|"approve or correct"| S
    S -->|"setup and monitor"| G["SSG panel"]
    S -->|"live feed"| T["TVP panel"]
    S -->|"health and backups"| A["JPG panel"]
    S -->|"released standings file"| P["Public page"]
```

Everything runs on one server: the web server, the database, a background worker, a small realtime server for live updates, and a timer that publishes released results every minute. The details are in [19 Infrastructure and deployment](../19-infrastructure-and-deployment.md).

## Where things stand

As of 1 November 2026 the system is built and tested on the developers' machines. It has not yet run on the real server, on real phones at a venue, or with real staff. The owners have not yet approved it, and several rules (the event dates, the points tables, the judging method) still wait for SSG and COA. What happens next, and by when, is in the [roadmap](roadmap.md).

On 5 December 2026 the requests of the 3 December meeting with COA and SSG were built: phone notices for volunteers, Government and Opposition for debate, numbered bracket games, addition reports, one signed sheet per judge, trimmed mean, pageant cuts, documents, a help desk, a maintenance banner, a rehearsal copy of the real edition and JSON exports. They were tested on the developers' machines, not yet on the real server or real phones.

## Where to read next

| You are | Read |
|---|---|
| SSG officer | [SSG guide](role-organizer.md) |
| COA member | [COA guide](role-tabulator.md) |
| TVP staff | [TVP guide](role-publication.md) |
| Volunteer | [Volunteer guide](role-volunteer.md) |
| Judge | [Judge guide](role-judge.md) |
| Event-day operator | [Event-day checklist](event-day-checklist.md) |
| Anyone curious about a result | [What happens to a result](result-journey.md) |
| New JPG developer | [Developer onboarding](developer-onboarding.md) |
| Whoever deploys or restores | [Deploy and restore](deploy-and-restore.md) |

Sources: [01-prd.md](../01-prd.md), [04-architecture.md](../04-architecture.md), [15-roles-and-permissions.md](../15-roles-and-permissions.md), [21-delivery-plan.md](../21-delivery-plan.md), D1 to D17, D55 to D58, D64, D108 to D113, FR-PUB-015. SEMS-82: D231 to D259.
