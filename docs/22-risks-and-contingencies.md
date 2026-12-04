# 22 Risks and contingencies

| Field | Value |
|---|---|
| Topic | Whether the plan is feasible, what can go wrong, and what runs when it does |
| Answers | Is each part of the system feasible. Which risks exist, how likely and how bad, and what reduces them. Which fallback runs at which trigger |
| Owns IDs | Risks `R1` to `R20`, fallback levels `FB-0` to `FB-3` |
| Decisions | D30, D31, D51 in [26-decisions.md](26-decisions.md) |
| Related | [21-delivery-plan.md](21-delivery-plan.md), [23-runbook.md](23-runbook.md), [27-open-items.md](27-open-items.md) |
| Status | Updated for the as-built state 2026-11-01, and for the overall scoring method (R20, the Fallback B formula tab) on 2026-11-02, and for MariaDB in production (R16 and the feasibility rows) on 2026-12-04 in SEMS-81 (D223, ADR-47). History in [30-change-log.md](30-change-log.md) sections L, N and AX |

## Feasibility assessment

| Area | Verdict | Reason | Condition |
|---|---|---|---|
| Four Filament 5 panels in one Laravel 13 app | Feasible | Panel providers and `discoverResources` verified in Filament docs and in the installed 5.10.1 source | Spike S6 |
| Feature-Action layout with Filament | Feasible with changes | The source sample needed corrections ([04-architecture.md](04-architecture.md)) | Spike S2 |
| Reverb for 120 sockets (staff, volunteers and judges) | Feasible | Within a small server per [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) | Open file limit in S5 |
| Offline PWAs with an outbox | Feasible, highest technical risk | Safari storage limits and eviction. Background sync is not on iOS. 200 items with 3 photos do not fit the 50 MB iOS planning figure (OI-59) | S3 on real devices. A manual sync button is always present |
| Judge blind scoring | Feasible | Per-judge scoping, no joins in judge endpoints | Access test |
| Public page with static JSON | Feasible, low risk for the data path | nginx file cache and polling | None |
| Public page shell on Inertia surviving PHP down | Feasible with a condition | nginx stale cache works only if the shell has no `Set-Cookie` | Spike S5 (R17) |
| Release scheduler | Feasible | Laravel scheduler minute cadence | Cron access |
| Generated columns and circular foreign keys on both engines | Feasible | Spike S8 passed on SQLite, and the CI job `mysql` runs every migration on MySQL 8.4. Production is MariaDB 10.11 (D223), covered only by `MariaDbSyntaxTest` and replays on the QA database (OI-300) | The real host's MariaDB (S5, OI-300) |
| Telegram notifications | Feasible, built in SEMS-60 (D117 to D119) | Laravel's HTTP client against the Bot API, no channel package | Bot created, chat ids captured (OI-211), a check with a real bot (OI-210) |
| Messenger notifications | Not recommended | Group posting could not be confirmed, policies are restrictive | Use Telegram. OI-12 |
| Web push | Feasible with limits | iOS needs the PWA installed to the Home Screen | Document for volunteers |
| PHP 8.4 and the database on the university host | Database known: MariaDB 10.11 (D223, ADR-47). The rest unknown | Host unknown | S5 and the fallback VPS |
| Core loop by Nov 27, solo | **Not feasible** in the TB-2 estimate. Superseded: TB-11 built MVP-1 to MVP-13, and what is left is verification and owner decisions ([21-delivery-plan.md](21-delivery-plan.md#plan-to-the-event)) | 279 h needed against about 160 h available. MVP only is 334 h, and the sum of all modules is 346 h | A second developer, or an early Fallback B |
| MVP only by Nov 27, pair | Feasible with effort | 167 h each is about 23 h per week each | Roles per [21-delivery-plan.md](21-delivery-plan.md) |
| Team of 3 to 4 | Feasible | 111 h or 87 h each | Roles per [21-delivery-plan.md](21-delivery-plan.md) |
| Paper-only fallback | Always feasible | Printed score sheets and a spreadsheet | FB-3 below |

Honest conclusion: the architecture is sound and the stack is current. The binding constraint is people and time, not technology.

## Risk register

Scale: likelihood and impact L, M, H. Risks R1 to R15 are from the PRD. R16 and R17 are new in TB-2. R18 and R19 are new in SEMS-16. R20 is new in SEMS-18. Since TB-11 built the MVP, R1 describes the plan before the build.

| ID | Risk | L | I | Mitigation | Contingency | Owner |
|---|---|---|---|---|---|---|
| R1 | Solo capacity is too small for scope. Even the core loop needs 279 h against about 160 h ([21-delivery-plan.md](21-delivery-plan.md)) | H | H | Second developer, the cut-line ladder, weekly burn-down, Nov 20 checkpoint | Fallback A (core loop only), then Fallback B | JPG |
| R2 | Judging formula never decided | H | M | Method is configurable (average, trimmed mean, rank sum). Flagged per event as not set | COA ranks by hand and enters final ranking | SSG |
| R3 | University host lacks PHP 8.4 or processes | M | H | S5 early, fallback VPS | Rent a VPS ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)) | JPG |
| R4 | Wi-Fi is bad at venues | H | H | Offline PWAs, manual sync, small payloads | Paper sheets entered later by COA | Volunteers |
| R5 | iOS PWA offline quirks | M | M | S3 on real iPhones, sync button | Android devices for volunteers | JPG |
| R6 | Wrong result approved | L | H | Corrections with audit, reopen flow | Reopen, supersede, announce | COA |
| R7 | Early leak of results | M | M | Release delay and scheduler | Disable public page, post manually | SSG |
| R8 | Scheduler or queue dies on event day | M | H | Health alerts, supervisor restarts | Run `sems:release-due` manually, runbook step | JPG |
| R9 | Data loss | L | H | Backups every 15 minutes on event days, restore test | Restore, replay from volunteer outboxes. A synced item does not resend after a restore ([23-runbook.md](23-runbook.md) restore step 8), so the replay covers unsent items only (OI-142) | JPG |
| R10 | Privacy complaint | L | M | Minimal data, notice, DPO involved | Take down the page, follow the breach response in [18-privacy.md](18-privacy.md) | SSG |
| R11 | Scope creep from late requests | H | M | Freeze Nov 27, change control by SSG and JPG | Defer to next edition | JPG |
| R12 | Key person unavailable | M | H | Two JPG accounts, runbook, handover doc | Fallback B | SSG |
| R13 | Dependency breaks (a Vite+ or Filament minor release) | M | L | Pin versions, lockfiles, CI | Roll back the pin | JPG |
| R14 | Training time too short | M | M | 20-minute volunteer drill, laminated cheat sheet | Floater volunteers coach | SSG |
| R15 | Disputes over tie rules | M | M | Tie policy configurable and recorded per event | COA ruling logged in audit | COA |
| R16 | The local MySQL, the production MariaDB 10.11 (D223, ADR-47) and the SQLite test database behave differently (generated columns, circular foreign keys, decimals, JSON functions, CHECK constraints under the `mariadb` driver, OI-301) | M | M | Spike S8, a CI job that runs the migrations on MySQL 8.4, `MariaDbSyntaxTest`, a replay on the MariaDB QA database (OI-300), integer arithmetic in the engines | Fix forward in a new migration. Never edit an applied one | JPG |
| R17 | The public page shell is not cacheable, so the page goes down with PHP | M | H | A session-less middleware group for the public route, spike S5 proves the stale shell survives a stopped PHP-FPM | The static snapshot URL still works. Post results manually | JPG |
| R18 | Owner decisions and the host answer arrive too late. On 2026-11-01 OI-35, OI-36, OI-43, OI-44 and OI-49 are past their dates | H | H | The plan to the event lists each decision with its latest safe date (NS-01 to NS-12) | The defaults stay ASSUMED, the fallback VPS (OI-94), the R2 contingency for judging | JPG |
| R19 | The first run on real phones, browsers or the host finds defects late, because the build was verified only by automated tests | M | H | NS-13 to NS-19 before the freeze, the rehearsal on real devices | Fix under change control after the freeze (INF-10), or the fallback ladder | JPG |
| R20 | The overall scoring method, the formula or the category weights are not confirmed before the first approved result (OI-99, OI-101). The setting then locks with the ASSUMED defaults, and nothing unlocks it (OI-100) | M | H | Decide by Nov 10 with the points tables. SSG saves the method and weights before the first COA approval, and the rehearsal shows the standings it gives | The edition keeps the locked method. A change needs a code or data fix under change control, decided with COA (OI-100). Under Fallback B the formula tab computes either method | SSG |

## Fallback ladder (D30)

One ladder, measured on MVP-1 to MVP-8 at the Nov 20 checkpoint (the measure is proposed, OI-62). The earlier PRD draft had a 60 and 40 percent rule in the scope section and a separate 70 percent "core loop" rule here. They are merged.

| ID | Level | Trigger | What runs |
|---|---|---|---|
| FB-0 | Normal | At least 60 percent of MVP-1 to MVP-8 done at the Nov 20 checkpoint, and the core loop stable | Full SEMS |
| FB-1 | Fallback A | 40 to 59 percent at the Nov 20 checkpoint | Core loop only. Judging drops to paper plus a COA-entered total (MVP-8 is cut). Events, results, verification, standings and the public page stay |
| FB-2 | Fallback B | Under 40 percent at the Nov 20 checkpoint, or at the Nov 27 freeze the core loop is not stable | Google Sheets and Google Forms. Volunteers submit through a Form, COA verifies in a Sheet, a formula tab computes standings, a published sheet is the board |
| FB-3 | Paper-only | Network or system down on the day | Printed score sheets, COA signs, standings entered later |

Fallback B takes about a day to prepare ([01-prd.md](01-prd.md)). Prepare it before the checkpoint so it can start the day after a trigger. The first thing cut under pressure is the judge PWA.

### Fallback B formula tab

The formula tab follows the edition's overall scoring method (D51). It reads the verified points per department, event and category from the COA sheet.

| Method | Formula |
|---|---|
| Accumulated points | Overall = `SUM` of the department's points across every counted event |
| Percentage-based | Per category, `LEADER` = `MAX` of that category's points over the departments. Contribution = `IF(LEADER = 0, 0, ROUND(weight * points / LEADER, 2))`. Overall = `SUM` of the department's contributions |

Then, for both methods:

- rank by the overall value, highest first, then apply the edition's tie-break list in order;
- in Percentage mode a category with no verified result, or whose leader has 0 points, gives 0 to everyone, and the other categories are not rescaled;
- departments tied on the top points of a category each get the full weight.

The formula and its rounding are ASSUMED (A17 to A19) until SSG and COA confirm them (OI-99). The spreadsheet `ROUND` rounds half away from zero, which is half up for these non-negative values, so it matches the system to 0.01. Test the tab on EX-H and EX-I in [09-scoring-rules.md](09-scoring-rules.md) before the checkpoint.
