# 01 Product requirements: Scoring and Event Monitoring System (SEMS)

| Field | Value |
|---|---|
| Version | 0.10 (restructured into topic files in TB-2, not yet approved) |
| Date | 2026-10-09 |
| Prepared for | Junior Programmers Group (JPG), NDDU. Project lead: EHIBE |
| Stakeholders to approve | Supreme Student Government (SSG), Commission on Audit (COA), The Voice Publication (TVP) |
| Event served | NDDU Intramurals 2026, December 12 to 19, 2026 (dates not final, OI-43) |
| Status | Draft v0.10, not approved by SSG, COA or TVP. MVP-1 to MVP-13 are built and not verified on devices or the host ([21-delivery-plan.md](21-delivery-plan.md)). Checked 2026-11-01. Volunteer accounts moved to COA in the RACI on 2026-11-12 (SEMS-44, D63). MVP-15, the public schedule page, is built on 2026-11-12 (SEMS-45, D64) and not checked in a browser (OI-156). R2-3, Telegram, is built on 2026-11-25 as staff group alerts and a read-only bot (SEMS-60, D117 to D119), not checked with a real bot (OI-210) and deployed only with the approval of COA and the SSG liaison (INF-10). NG4 amended and R2-1 built on 2026-11-30 (SEMS-70, D148 to D156): generated brackets and a round robin league table, not checked in a browser (OI-249). SSG reads approved and locked results only, updated 2026-12-04 in SEMS-81 (D216, D217). History in [30-change-log.md](30-change-log.md) sections L, W, AJ, AP and AX |
| Owns IDs | Goals `G1` to `G7`, non-goals `NG1` to `NG7`, metrics `M1` to `M10`, scope items `MVP-1` to `MVP-15`, `R2-1` to `R2-8`, `S-1` to `S-6` |
| Topic | What the product is for, who it serves, what it must achieve, and what is in and out of scope. Everything else is in the numbered files linked from [README.md](README.md) |

## Document control

Version history and the list of corrections made while restructuring are in [30-change-log.md](30-change-log.md).

How the content was produced: the source files in `docs/reference/` were read in full (the information file, both schedule PDFs, the five logos, the generation prompt). Four interview rounds were completed and became decisions D1 to D17 ([26-decisions.md](26-decisions.md)). Most of the 40 interview questions were not asked. Each is recorded as an open item with a default, and nothing was invented. Defaults are labelled **ASSUMED**. Package and platform facts were researched on 2026-10-07 and installed versions were read from the lockfiles ([06-tech-stack.md](06-tech-stack.md) holds the date of the last read). In TB-2 the PRD was split into topic files and checked against the repository.

### Approvals needed

| Role | Approver | Status |
|---|---|---|
| Product owner | EHIBE (JPG) | Pending |
| Event owner | SSG | Pending |
| Verification owner | COA | Pending |
| Publication owner | TVP | Pending |
| Hosting owner | NDDU IT office | Not yet contacted |

## Executive summary

SEMS replaces group-chat score passing with one system that carries a result from the venue to SSG, COA and TVP within seconds and keeps COA as the single gate for official points.

| Surface | Technology | Users |
|---|---|---|
| JPG, SSG, COA, TVP panels | Laravel 13 and Filament 5 (four panels in one app) | Staff of each organisation |
| Volunteer app | Vue 3 PWA, standalone, offline-capable | SSG student volunteers |
| Judge app | Vue 3 PWA, standalone, offline-capable, PIN login | Judges |
| Public ranking page | Inertia (Vue 3) page, polled static snapshot | Anyone |
| Public schedule page | Inertia (Vue 3) page at `/schedule`, read-only, cached shell | Anyone |

Core rules:

1. Volunteers submit results. COA alone verifies, rejects or corrects. Every change is audited.
2. TVP sees every submission at once, labelled by status, and always has a head start. SSG sees a result once COA approves it (D216).
3. The public ranking page shows only verified results, released after a configurable delay (default 120 minutes).
4. Only the **final ranking** of an event moves department standings. Round results are stored, verified and shown to staff but carry no points.
5. Both PWAs queue submissions offline and sync with idempotency keys.

Three findings to read before approving:

- **Schedule risk is the main risk, not technology.** The sum of all module estimates is 346 hours. The MVP without reports is 334 hours and the core loop is 279 hours. A solo builder with about 160 productive hours cannot deliver even the core loop. [21-delivery-plan.md](21-delivery-plan.md) has the arithmetic and the team-size plans. The fallback ladder is in [22-risks-and-contingencies.md](22-risks-and-contingencies.md).
- **PHP 8.4 is the effective floor**, because Pest 5 and PHPUnit 13 require it. Laravel 13 itself needs 8.3 or higher. The university server must run PHP 8.4 or 8.5, or JPG uses the fallback VPS ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).
- **The source architecture sample needed corrections** before use. They are applied and listed in [04-architecture.md](04-architecture.md). The pattern itself is sound.

## Background and problem statement

### The event

NDDU Intramurals 2026 combines what used to be two events. Last academic year had SIDHI (University Intramurals, Oct 25 to 30, 2025) and FLORA (University Week, Mar 22 to 27, 2026). University Week was removed, so Intramurals now holds sports, academic, socio-cultural and Hiyas events together. Five departments compete: BC Red Lions, CEAS Black Manta Rays, CEAT Orange Foxes, CHS White Wolves and SHS Yellow Tamaraws.

### Current workflow

1. SSG assigns volunteers from its Volunteering Committee to events.
2. A hired referee or scoring-man fills a paper score sheet per event (winners, losers, ranks, scores).
3. The volunteer collects the sheet. Two copies exist. One goes to COA for tabulation. One stays with SSG as backup.
4. COA verifies and posts results in a group chat that includes TVP.
5. TVP makes pubmats and posts.

### Problems

| Problem | Evidence given |
|---|---|
| Slow handoff to COA | 1 to 2 hours after an event ends |
| Slow verification | About 30 minutes at COA |
| Stale news | Result arrives at TVP after the moment has passed |
| No tracking | Group chat messages get buried, nothing is auditable |
| Neglect under pressure | When people are tired or busy, the chain stalls |

### Size of the problem (from the reference schedules)

| Schedule | Days | Scoreable events | Notes |
|---|---|---|---|
| SIDHI 2025 | 6 (Day 0, 0.5, 1 to 4) | 24 | Sports 14 (4 of them esports), Academic 8, Socio-Cultural 1 (Socio Night), no colour 1 (Likas Teatro Play) |
| FLORA 2026 | 6 (Day 0 to 5) | 40, or 42 counting the 3 Hiyas segments separately | Sports 21, Academic 8, Socio-Cultural 9, Hiyas 1 contest with 3 segments, Partner Clubs 1. Since SEMS-71 Hiyas is two Socio-Cultural pageants (Binibini, Ginoo) with weighted segments (D157) |
| Intramurals 2026 (planning figure) | 8 (Dec 12 to 19) | 60 planned, 100 stress case | The union of both, plus possible gender or category splits |

The counts exclude masses, services, ceremonies and the awarding because they are probably unscored (OI-46). They are computed from the transcription in [29-reference-data.md](29-reference-data.md). Sizing uses 60 and 100 ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

## Rationale and strategic fit

### Why build

- The delay is a handoff problem, not a math problem. A shared system removes the walking and the chat typing.
- COA needs one place to verify, which also creates the audit trail it lacks today.
- TVP gains lead time. Under the target workflow TVP sees a result the moment it is submitted, while the public sees it two hours after verification.

### Why now

When this PRD was drafted on 2026-10-07 the event was 66 days away (to 2026-12-12, OI-43). A first real use at this event is also the only realistic way to find out what the process needs. The 2026 event has no University Week to share the load, so volume is higher than last year in one block.

### Why custom

| Option | Fit | Problem |
|---|---|---|
| Keep group chat | Zero effort | The problem we are solving |
| Google Sheets + Forms + a chat bot | Fast to stand up, free | No per-role visibility, weak audit, no verification gate, offline entry is poor, blind judging is awkward |
| Off-the-shelf tournament or bracket tools | Good for brackets | Event rules here are rank-point based with rubric judging and a COA gate. Fit is poor, and none solves role-based visibility and the delayed public release |
| Custom SEMS | Exact fit, reusable next year | Build effort, hosting needs, operational risk |

**Honest take:** custom is justified only if the team can finish the MVP and rehearse it. [22-risks-and-contingencies.md](22-risks-and-contingencies.md) defines **Fallback B**, a Google Sheets plus Forms workflow that can be prepared in about a day and used if the build is behind schedule at the Nov 20 checkpoint.

### Strategic fit

JPG gets a production reference project with real users. SSG, COA and TVP get a reusable system through the multi-edition design (decision D17).

## Goals, non-goals and success metrics

### Goals

| ID | Goal |
|---|---|
| G1 | Capture each event result digitally at the venue, with photo evidence of the paper sheet |
| G2 | Make every submission visible to COA and TVP within seconds, and every approved result to SSG (D216) |
| G3 | Give COA a single verification queue with approve, reject and correct, and a tamper-evident audit log |
| G4 | Compute department standings deterministically from verified final rankings |
| G5 | Run judged events with blind scoring and automatic tabulation |
| G6 | Publish verified standings to a public page after a configurable delay |
| G7 | Survive weak signal and a failed server without losing a result |

### Non-goals

| ID | Non-goal |
|---|---|
| NG1 | Replacing referees or the paper score sheet. Referees stay on paper |
| NG2 | Live in-game scoring (points per play). Only results per event and per round |
| NG3 | Ticketing, attendance, or schedule publishing for the audience. Superseded by D64 only for a read-only public schedule page (MVP-15, FR-PUB-015). Ticketing and attendance stay out |
| NG4 | Elimination bracket engines (decision D9). Amended by D148 (SEMS-70): SEMS now builds round robin, single elimination and double elimination brackets from the event's competition format. Off-the-shelf bracket tools stay out, and Final ranking only stays the default |
| NG5 | Student accounts. Only volunteers, judges and org staff log in |
| NG6 | Native mobile apps |
| NG7 | Automatic pubmat image generation in MVP (Stretch) |

### Success metrics

Baselines come from the information file. Targets are proposals for SSG and COA to accept.

| ID | Metric | Baseline | Target | Realistic with paper? |
|---|---|---|---|---|
| M1 | Event end to submission in system (median) | Not measured. Event end to COA receipt is 60 to 120 min | 15 min or less | Yes, if the referee finishes the sheet promptly. Referee speed is outside the system |
| M2 | Submission to visible in COA and TVP panels | Not applicable | 5 seconds or less at p95 | Yes |
| M3 | COA queue to verified (median) | About 30 min | 15 min or less | Yes, because COA no longer retypes data |
| M4 | Submission to visible to TVP | After COA verification (about 90 to 150 min) | Same as M2 | Yes |
| M5 | Verified to public (default) | Not applicable | Verification time + 120 min, configurable | By design |
| M6 | Lost submissions | Unknown | 0 | Yes, with the offline queue and idempotent replay |
| M7 | Volunteer submit success on first try, including offline | Not applicable | 99% or more | Yes |
| M8 | System availability in scheduled event hours | Not applicable | 99.5% or more. With 8 days at 12 hours per day, about 29 minutes of allowed downtime in total | Depends on hosting |
| M9 | COA corrections per 100 verified results | Unknown | Track only. Used to improve forms | Yes |
| M10 | Result changes after public release | Unknown | Track only, every one visible with a correction note | Yes |

## Stakeholders, personas and RACI

### Stakeholders

| Stakeholder | Interest | Influence |
|---|---|---|
| SSG officers | Run the event, own events, rules, points, volunteers | High |
| SSG Volunteering Committee | Collect and enter results | Medium |
| COA | Verification, standings, champion certification | High (sole verifier) |
| TVP | Publish quickly and accurately | Medium |
| JPG | Build and run the system | High |
| Judges | Score fairly with a simple interface | Medium |
| Referees | Fill paper sheets | Low (outside the system) |
| Departments and students | See rankings | Low |
| NDDU IT office | Hosting, domain, TLS | High for feasibility |
| NDDU administration | Approval, data privacy | Medium |

### Personas

| Persona | Context | Needs | Pain today |
|---|---|---|---|
| **Vic, SSG volunteer** | On the field, one hand on the phone, midday sun, 4G or weak Wi-Fi | Large buttons, minimal typing, photo of the sheet, clear "sent" state | Walks the sheet across campus. Gets asked on chat if it arrived |
| **Carla, COA member** | Desk or tablet at a command table, with two or three events pending | One queue, side-by-side photo and numbers, quick correction with a reason | Retypes from sheets, chases missing scores |
| **Tess, TVP writer** | Needs a caption fast | Copyable result text, clear badge for unverified | Waits for COA, news is stale |
| **Sam, SSG officer** | Runs the event, changes schedules | Create events fast, reassign volunteers, fix a wrong rule | Paper changes, chat edits |
| **Jun, JPG dev on call** | Event week | Health view, account reset, logs | No visibility |
| **Judge Reyes, external judge** | Guest, low patience with technology | PIN, a clear rubric, one tap to lock | Paper tally mistakes |
| **Ana, student** | On a phone, checking standings and when and where her college plays | Fast page, readable colors, last updated time, a schedule she can filter by team | Waits for a post |

### RACI

R = does the work, A = accountable, C = consulted, I = informed.

| Activity | JPG | SSG | COA | TVP | NDDU IT |
|---|---|---|---|---|---|
| Build and deploy | R, A | C | C | C | C |
| Define events, rules, points | C | R, A | C | I | I |
| Define judging rules | C | R, A | C | I | I |
| Account creation (volunteers, D63) | C | I | R, A | I | I |
| Account creation (judges) | C | R, A | I | I | I |
| Result entry | I | A | I | I | I |
| Verification | I | I | R, A | I | I |
| Publication of articles | I | I | I | R, A | I |
| Public release delay setting | C | R, A | C | C | I |
| Server, domain, TLS | R | I | I | I | A |
| Backups | R | I | I | I | C |
| Data privacy notice | C | A | C | C | C |
| Event-day support | R, A | C | C | C | C |

## Scope

### MVP (must be ready and rehearsed by the freeze)

| ID | Item |
|---|---|
| MVP-1 | Editions, departments, categories, venues, events, sessions, rank-based points tables |
| MVP-2 | Rounds (store and display, no standings effect) |
| MVP-3 | Volunteer PWA: login, assigned events, result entry for rank format, forfeit report, score-sheet photo, offline queue, finished-tasks list |
| MVP-4 | COA verification: queue, approve, reject with reason, correct with reason, audit log |
| MVP-5 | Standings engine: official (verified only) and projected (with unverified, labeled), configurable tie-break list |
| MVP-6 | TVP panel: live feed with status badges, copy summary |
| MVP-7 | SSG panel: events, points, volunteers, judges, settings |
| MVP-8 | Judge PWA with PIN login, weighted rubric, average method, lock and submit. The first item cut at the Nov 20 checkpoint |
| MVP-9 | Realtime in-app notifications (Reverb) and Filament database notifications |
| MVP-10 | Public ranking page (Inertia) with the release delay and the cached snapshot |
| MVP-11 | JPG panel: accounts, PIN reset, health cards |
| MVP-12 | Rehearsal edition and reset command |
| MVP-13 | Backups, HTTPS, deploy script, Pest tests for the scoring engine and verification |
| MVP-14 | Printed paper-only fallback kit |
| MVP-15 | Public schedule page at `/schedule` (read-only, allow-listed fields, SEMS-45, D64) |

### Release 2 (build if time remains before the freeze, otherwise after the event)

| ID | Item |
|---|---|
| R2-1 | Round-robin standings with in-event tie-breakers. Built in SEMS-70 as a league table on the bracket page: 3, 1 and 0 points, then points between the tied teams, score difference and scores for (D151). The final ranking is built from it for COA to approve (D152) |
| R2-2 | Rank-sum and trimmed-mean judging methods (average ships in MVP) |
| R2-3 | Telegram bot posting into groups. Built in SEMS-60: one group per staff role gets the staff alerts, and a bot answers read-only commands (D117, D118). Deploy waits for COA and the SSG liaison (D119) |
| R2-4 | Web push for PWAs, COA and TVP |
| R2-5 | CSV schedule import |
| R2-6 | Exports: official results PDF, standings Excel, audit export |
| R2-7 | Per-category champions |
| R2-8 | Multi-stage Hiyas model with cuts. The weighted segments were built in SEMS-71 as pageants (D157 to D160); cuts stay R2 |

### Stretch

| ID | Item |
|---|---|
| S-1 | Messenger group posting (platform limits likely block it, see [notifications](13-notifications.md)) |
| S-2 | Email notifications |
| S-3 | Pubmat data export or image templates |
| S-4 | Dual sign-off for COA |
| S-5 | Printable score sheet generator |
| S-6 | Tamper-evidence hash chain on the audit log (cheap, but not required for MVP) |

### Out of scope

Live scores per play, ticketing, attendance, student accounts, native apps, referee accounts.

### MVP cut line

One ladder, measured on MVP-1 to MVP-8 at the Nov 20 checkpoint, with the judge PWA (MVP-8) as the first item cut. The triggers and the fallback levels are in [22-risks-and-contingencies.md](22-risks-and-contingencies.md) (D30).

## Workflows

### Current state

```mermaid
sequenceDiagram
    participant R as Referee (paper sheet)
    participant V as SSG volunteer
    participant C as COA
    participant S as SSG
    participant T as TVP
    R->>V: Score sheet (2 copies)
    V->>C: Copy 1 walked over (60 to 120 min)
    V->>S: Copy 2 kept as backup
    C->>C: Tabulate and verify (about 30 min)
    C->>T: Result typed in group chat
    T->>T: Make pubmat and post
```

### Future state (rank-based event)

```mermaid
sequenceDiagram
    participant R as Referee (paper sheet)
    participant V as Volunteer PWA
    participant API as SEMS server
    participant C as COA panel
    participant S as SSG panel
    participant T as TVP panel
    participant P as Public page
    R->>V: Paper sheet stays as evidence
    V->>API: Submit ranks + photo (queued if offline)
    API-->>C: Realtime: new submission
    API-->>T: Realtime: new submission (Unverified)
    C->>API: Approve, reject, or correct
    API-->>V: Status update
    API-->>T: Status: Verified
    API-->>S: Realtime: approved result (D216, D217)
    Note over API,P: Release at verified time + delay (default 120 min)
    API->>P: New standings snapshot
```

### Future state (judged event)

```mermaid
sequenceDiagram
    participant J as Judge PWA (PIN)
    participant API as SEMS server
    participant C as COA panel
    participant T as TVP panel
    participant S as SSG panel
    J->>API: Scores per criterion, then Lock and submit
    API-->>S: Judge 3 of 5 done
    API-->>C: Judge 3 of 5 done
    API-->>T: Judge 3 of 5 done (no scores shown to judges)
    API->>API: All judges locked, tabulate by event method
    API-->>C: Tabulated result in verification queue
    C->>API: Approve, reject, or correct
    API-->>T: Verified
```

### Result lifecycle

The stages a result moves through, and the formal state machine of result versions, are in [11-verification-and-audit.md](11-verification-and-audit.md).

### Reschedule flow

SSG changes a session time or venue, the system writes a change-log entry, notifies the SSG officers, the assigned volunteers and judges, COA and TVP, and the volunteer app shows a "changed" badge. The public schedule page shows a Rescheduled tag on the session. Last year's schedules both state that a new file is issued after abrupt changes, so this flow replaces the new-file broadcast.

### Offline flow

The offline queue, sync triggers and conflict handling are in [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md).

## Detailed specifications

| Question | File |
|---|---|
| What must each module do | [02-functional-requirements.md](02-functional-requirements.md) |
| How fast, how available, how accessible | [03-non-functional-requirements.md](03-non-functional-requirements.md) |
| How is it built and where do files go | [04-architecture.md](04-architecture.md), [05-feature-map.md](05-feature-map.md) |
| Which versions and tools | [06-tech-stack.md](06-tech-stack.md) |
| Tables, columns, ERD | [07-data-model.md](07-data-model.md) |
| API endpoints and errors | [08-api.md](08-api.md) |
| How points, ties and standings work | [09-scoring-rules.md](09-scoring-rules.md) |
| How judging works | [10-judging-rules.md](10-judging-rules.md) |
| Result states and audit | [11-verification-and-audit.md](11-verification-and-audit.md) |
| Realtime and offline | [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md) |
| Notifications | [13-notifications.md](13-notifications.md) |
| Public page and release | [14-public-ranking.md](14-public-ranking.md) |
| Who may do what | [15-roles-and-permissions.md](15-roles-and-permissions.md) |
| Screens, colours, accessibility | [16-ux-and-ui.md](16-ux-and-ui.md) |
| Threats and controls | [17-security.md](17-security.md) |
| Personal data | [18-privacy.md](18-privacy.md) |
| Servers, backups, deploys, cost | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| Tests and gates | [20-testing.md](20-testing.md) |
| Plan, spikes, hours | [21-delivery-plan.md](21-delivery-plan.md) |
| Risks and fallbacks | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) |
| Event day | [23-runbook.md](23-runbook.md) |
| Training and handover | [24-training-and-handover.md](24-training-and-handover.md) |
| Why a decision was made | [25-adrs.md](25-adrs.md), [26-decisions.md](26-decisions.md) |
| What is still unknown | [27-open-items.md](27-open-items.md) |
| What a word means | [28-glossary.md](28-glossary.md) |
| Seed data and schedules | [29-reference-data.md](29-reference-data.md) |
