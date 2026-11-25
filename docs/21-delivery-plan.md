# 21 Delivery plan

| Field | Value |
|---|---|
| Topic | Phases, spikes, effort estimates by module, staffing plans and milestone exits, from the start of work to the event |
| Answers | What is built in which phase. Which spikes must finish first. How many hours the scope needs and what that means for team size. What proves a milestone |
| Owns IDs | Spikes `S1` to `S8`, phases `PH-0` to `PH-6`, plan steps `NS-01` to `NS-36` |
| Decisions | D29, D30, D31 in [26-decisions.md](26-decisions.md) |
| Related | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) (fallback ladder), [01-prd.md](01-prd.md) (scope), [20-testing.md](20-testing.md), [27-open-items.md](27-open-items.md) |
| Status | The calendar is the project lead's assumption (OI-43). "Built" means code and automated tests, not verified. The plan to the event was added 2026-11-01. The overall scoring method was added to NS-04, NS-10, NS-23, NS-26 and NS-28 on 2026-11-02 (SEMS-18). The S6 result names the SEMS-33 discovery test (2026-11-09). Telegram (R2) built in SEMS-60 on 2026-11-25 and gated for deploy (D119). History in [30-change-log.md](30-change-log.md) sections L, N and AJ |

## Calendar

| ID | Phase | Dates | Output |
|---|---|---|---|
| PH-0 | Foundations and spikes | Oct 7 to Oct 18 | Repo, CI, panel skeleton, spikes S1 to S8 done, host answer |
| PH-1 | Core data and scoring | Oct 19 to Nov 1 | Events, departments, results, versions, the standings function with golden tests |
| PH-2 | Verification and public | Nov 2 to Nov 15 | COA panel, release scheduler, public snapshot and page |
| PH-3 | PWAs and hardening | Nov 16 to Nov 27 | Volunteer PWA, offline sync, load test, backup restore. **Checkpoint Nov 20, freeze Nov 27** |
| PH-4 | Rehearsal and training | Nov 28 to Dec 5 | Rehearsal edition, volunteer and COA training, runbook drill |
| PH-5 | Buffer and go-live prep | Dec 6 to Dec 11 | Final backup and restore check, device checks, bug fixes approved by COA and the SSG liaison only |
| PH-6 | Event and support | Dec 12 to Dec 19 (the range in the information file, not final, OI-43) | Event days, on-call, after-action notes |

**State at TB-11.** The TB-11 ticket (MVP #1) built, in code and automated tests, the outputs of PH-1, PH-2, the PWAs of PH-3 and the rehearsal edition of PH-4, ahead of the calendar dates above. What those phases still need is the verification work: real devices, the real host, the load test, the backup restore, the training and the drill. Section [MVP status at TB-11](#mvp-status-at-tb-11) lists it per item.

The judge PWA is **MVP-8**. It is the first item cut at the Nov 20 checkpoint (see the cut-line ladder in [22-risks-and-contingencies.md](22-risks-and-contingencies.md)). Release 2 items (extra judging methods, Telegram, web push, CSV import, exports, per-category champions, multi-stage Hiyas) land only if the Nov 20 checkpoint is green. The earlier PRD draft listed "judge PWA" among the R2 items in this phase table, which contradicted MVP-8. That is corrected.

## Spikes

Each spike has a time box, a pass condition and a decision date. They are the Phase 0 risks that could change the architecture.

| ID | Question | Pass condition | Time box | Phase | Decision date | State at TB-11 |
|---|---|---|---|---|---|---|
| S1 | Can `/broadcasting/auth` serve both panel sessions and PWA tokens? | One test per guard passes. Otherwise two routes are used | 4 h | 0 | Oct 11 | **Passed in tests.** One route with `auth:web,sanctum` (`BroadcastAuthEndpointsTest`). Not tried from a real browser, where the CSRF middleware applies ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) |
| S2 | Do Filament 5 action closures inject our Action classes from the container? | A table action calls `ApproveResultAction` with no manual `app()` call, or the fallback is documented | 3 h | 0 | Oct 11 | **Passed** (`tests/Spikes/FilamentActionInjectionTest.php`) |
| S3 | Does the offline outbox survive an app kill and airplane mode on a real iPhone and a low-end Android? How many items fit on iOS (OI-59)? | 20 queued items sync once each with no duplicates. The iOS capacity is measured | 8 h, repeated in PH-3 | 0 and 3 | Oct 18 | **Not run.** The outbox and sync engine are tested with in-memory stores, and the Dexie stores never ran against IndexedDB |
| S4 | Does `npm run types:check` pass for the Inertia app now, and for each PWA once its app exists, on the installed toolchain (vue-tsc 2.2.12, TypeScript 5.9.3)? | Clean type check | 1 h | 0 | Oct 9 | **Passed**, and part of `composer check` for the Inertia app and every workspace |
| S5 | Does the target host run PHP 8.4 or 8.5 with the extensions, allow queue workers, Reverb, cron and the websocket proxy, and does the cached public shell survive a stopped PHP-FPM? | The checklist in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) is answered. The stale shell test passes. The Reverb open-file limit is raised and checked. Egress to `api.pwnedpasswords.com` is known | 2 h plus waiting | 0 | Oct 14 | **Not run.** The host is unknown (OI-35, OI-36). The nginx, supervisor, cron and deploy files exist and have never run |
| S6 | Does Filament 5 `discoverResources` work with the feature-per-panel folders and Livewire component discovery? Does `multiFactorAuthentication()` work for the three 2FA roles? | Each panel loads only its own resources. The factor can be set up | 4 h | 0 | Oct 14 | **Discovery passed** (`tests/Spikes/FeaturePanelDiscoveryTest.php`, replaced in SEMS-33 by `tests/Spikes/PanelFolderDiscoveryTest.php` for the `app/Filament` panel folders, ADR-44). **Two-factor not built**: D34 puts it at Release 2 |
| S7 | Do Pest 5 and `pest-plugin-browser` run on the dev machines and the CI image? | A green sample test | 2 h | 0 | Oct 11 | **Not run.** `pest-plugin-browser` is not installed (needs approval) |
| S8 | Do stored generated columns and the circular foreign keys create identically on MySQL 8.4 and SQLite through Laravel's schema builder? | The first migration set runs on both and a test proves the unique keys and pointers | 2 h | 0 | Oct 18 | **Passed** on SQLite (`tests/Spikes/SchemaPortabilityTest.php`) and on MySQL 8.4 in the CI job `mysql`, which runs all 43 migrations and the suite (green 2026-10-11). One MySQL-only constraint test is skipped on SQLite |

S6 was defined without the two-factor part in one place and with it in another in the PRD draft. Both parts are now one spike. S4 is rewritten because the TypeScript 6 pin was dropped (D23). S8 is new in TB-2 ([07-data-model.md](07-data-model.md)).

## MVP status at TB-11

Scope items are `MVP-1` to `MVP-14` in [01-prd.md](01-prd.md). Three words are used. **Built**: code and automated tests exist. **Not verified**: it has not been checked in the setting it is meant for. **Not built**: no code.

| Item | Built | Not verified, or not built |
|---|---|---|
| MVP-1 Editions, departments, categories, venues, events, sessions, points tables | Built (Editions, Directory, Events; SSG panel; reference seeders) | The import of the real schedules is not built (CSV import is R2). Events without end times and venues are allowed (OI-52) |
| MVP-2 Rounds | Built (rounds with an entry order, judged and informational) | Round results go through the same COA state machine and are not public (D28). Which events derive their final ranking from rounds is still OI-50 |
| MVP-3 Volunteer PWA | Built: login, assignments, result entry, forfeit, photos, edit window, history, offline queue, live status | Not verified on a real iPhone or Android (S3). The Dexie stores never ran on IndexedDB. First-route JavaScript about 161 KB gzipped against the 150 KB target after SEMS-15 (OI-73) |
| MVP-4 COA verification | Built: queue, claim, approve, reject, correct, reopen, lock, photo waiver, notes, audit log | Not run in a real browser. The audit hash chain (S-6) is not built |
| MVP-5 Standings engine | Built: official, projected and released views, tie-break list, tie decisions | The nightly recompute-and-compare job is not built. The rounding rule for average ties waits for OI-57 |
| MVP-6 TVP panel | Built: result feed with status badges and copy summary, events, standings, judging progress | Not run in a real browser |
| MVP-7 SSG panel | Built: events, points, volunteers, judges and judging setup, rounds, tie-break rules, unlock requests, result monitor, privacy notice | System settings are in the JPG panel (OI-60) |
| MVP-8 Judge PWA | Built: PIN login, blind weighted scoring, `average` method, lock and submit, offline queue, unlock | The other methods are R2. Not verified on a real device |
| MVP-9 Realtime and database notifications | Built (Reverb, Filament bell, delivery log) | Not verified against a real Reverb server and worker. Telegram (R2) is built in SEMS-60 and not checked with a real bot (OI-210); it is deployed only with the approval of COA and the SSG liaison (D119). Web push is R2 and not built |
| MVP-10 Public ranking page | Built: session-less page, snapshot file, release command and delay, final badge | nginx cache, stale shell and release timing not verified (S5, load test). `og:image` added in SEMS-15 (CL-101) |
| MVP-11 JPG panel | Built: staff accounts, judge PIN reset and unlock tools, health cards, backups, failed jobs, notification log, system settings | None known |
| MVP-12 Rehearsal edition and reset command | Built: rehearsal editions, `sems:rehearsal:reset`, `DemoRehearsalSeeder` | No rehearsal has been run with real devices and staff |
| MVP-13 Backups, HTTPS, deploy script, tests | Built: backup configuration and schedule, nginx file with TLS, deploy and rollback scripts, engine and verification tests | Backup restore never done. The only destination is on the same server. HTTPS, nginx, supervisor and the scripts never ran on a host |
| MVP-14 Printed paper-only fallback kit | Not built. The sample score sheet is in [23-runbook.md](23-runbook.md) | Not a code item |

Also not built, by decision: two-factor sign-in (D34, Release 2), the Release 2 items of [01-prd.md](01-prd.md) (extra judging methods, web push, CSV import, certification, per-category champions, multi-stage Hiyas), and notification preferences.

Not verified anywhere in TB-11: the offline behaviour on real phones (S3), the real host and its caching (S5), the load test, HTTPS, the backup restore drill, a real-browser run of the panels and the PWAs, an accessibility run, MySQL 8.4 on the real host (the CI job `mysql` runs every migration and the suite on MySQL 8.4), and the frontend suite against a DOM (it runs without one).

## Estimate by module

Planning estimates in hours, taken unchanged from the PRD. They are not commitments. They describe the plan made before the TB-11 build, which built MVP-1 to MVP-13. The work left is in [Plan to the event](#plan-to-the-event).

| Key | Module | Hours | State at TB-11 |
|---|---|---|---|
| A | Foundations, auth, panels, CI | 40 | Built: four panels, accounts, tokens, audit, settings, hooks and the gate. Two-factor sign-in not built (D34, R2) |
| B | Events, departments, categories, venues | 30 | Built |
| C | Results, versions, state machine, audit | 55 | Built |
| D | Standings and tie rules with tests | 35 | Built. The nightly recompute-and-compare job is not built. EX-G waits for OI-57 |
| E | COA panel flows | 30 | Built, tested with Livewire component tests, not in a real browser |
| F | Public snapshot, scheduler and page | 30 | Built. The nginx cache and stale shell are not verified (S5) |
| G | Volunteer PWA with offline | 50 | Built. Not verified on a real device (S3). First-route JavaScript about 161 KB gzipped after SEMS-15 against the 150 KB target of NFR-PERF-001 (OI-73) |
| H | Judge PWA and judging methods | 35 | Built with the `average` method. `trimmed_mean` and `rank_sum` are R2 and blocked by design |
| I | Notifications | 20 | The MVP channels (Reverb, database) are built. Telegram is built in SEMS-60 (R2, D117 to D119). Web push, preferences and the digest are not built (R2) |
| J | Reports and exports (Release 2) | 12 | Exports built in SEMS-53 (D69 to D73). Certification (FR-RPT-005) and the photo zip (FR-RPT-006) are not built |
| K | Testing, load test, hardening, docs (plus testing inside each module) | 9 | Tests and docs built. Load test, restore drill, accessibility and browser tests not done |
| | **Sum of all modules** | **346** | |

The 346 includes Reports and exports (J), which is Release 2, so it is not the MVP total. The notifications figure (I) is not split between the MVP in-app channels and the R2 channels. It is counted fully in the MVP rows below, which overstates the MVP slightly. The module table has no separate rows for the TVP, SSG and JPG panels, so they are taken to be inside A, B and E.

## Hours by scope (D31)

These sums are arithmetic on the table above. They replace the "solo-lite about 212" and "solo-core about 150" figures of the PRD draft, which could not be derived from it.

| Scope | Modules | Hours |
|---|---|---|
| All modules | A to K | 346 |
| MVP only (no reports) | A to I, K | 334 |
| MVP-1 to MVP-8 (core loop and judge PWA, no public page, no notifications) | A, B, C, D, E, G, H, K | 284 |
| Core loop (volunteer submit, COA verify, standings, public page) | A, B, C, D, E, F, G, K | 279 |
| Core loop with no volunteer PWA, results entered by staff in a panel (a workflow the PRD does not define) | A, B, C, D, E, F, K | 229 |

Capacity assumption (OI-44): about 22 hours per week over 7.3 weeks (Oct 7 to Nov 27, 51 days) gives about 160 hours per person. The real figure is the builder's to confirm.

## Staffing plans

Weekly load is the scope hours divided by the number of people and by 7.3 weeks.

| Plan | People | Scope | Hours per person | Hours per week per person | Verdict |
|---|---|---|---|---|---|
| Solo | 1 | Core loop | 279 | 38 | Does not fit the 22 hours per week assumption, and 279 exceeds 160 by 119 hours |
| Solo, reduced | 1 | Core loop with no volunteer PWA | 229 | 31 | Still over capacity, and it needs a staff-entry workflow that is not defined |
| Pair | 2 | MVP only | 167 | 23 | Fits only if each person gives about 23 hours per week, one hour above the assumption |
| Trio | 3 | MVP only | 111 | 15 | Fits with margin |
| Team of 4 | 4 | All modules | 87 | 12 | Comfortable. Roles: backend, panels, PWAs, QA and training |

**Conclusion (TB-2, before the build).** A solo builder cannot finish even the core loop in about 160 hours. The options are a second developer, an early Fallback B ([22-risks-and-contingencies.md](22-risks-and-contingencies.md)), or a deeper cut that the PRD has not defined. The architecture is sound and the stack is current. The binding constraint is people and time, not technology.

## Milestone exit criteria

| Milestone | Exit | State at TB-11 |
|---|---|---|
| End of PH-0 | All spikes answered, host decided | S1, S2, S4 and S8 passed in tests, S6 passed for discovery only. S3, S5 and S7 not run. Host not decided |
| End of PH-1 | Worked examples EX-A to EX-F in [09-scoring-rules.md](09-scoring-rules.md) pass. EX-G waits for OI-57 | Met in the golden tests. EX-G is a placeholder bound |
| End of PH-2 | COA can approve and the public page updates after the delay | Met in automated tests (`tests/Feature/EndToEndTest.php`). Not seen on staging, which does not exist |
| Nov 20 checkpoint | The ladder decides go, cut or fallback (D30). The earlier exit "core loop works end to end on staging" conflicts with the volunteer PWA starting on Nov 16 and is open item OI-64 | Not reached. The measure of OI-62 was not computed |
| Nov 27 freeze | Load test passes, restore tested, no open critical defects | Load test not run, restore never tested |
| Dec 5 | Clean rehearsal | The rehearsal edition, the seeder and the reset command exist. No rehearsal has been held |

Measure for the ladder (proposed in TB-2, OI-62): completed estimate hours over the 284 hours of MVP-1 to MVP-8, counting a module only when it meets the definition of done in [20-testing.md](20-testing.md).

## Plan to the event

Written 2026-11-01 (SEMS-16). The build is done: MVP-1 to MVP-13 exist in code and tests. What stands between the build and the event is owner decisions, verification on real hardware, a few approvals and some fixes. Each step has an ID `NS-nn`, an owner role, what it waits for, the check that ends it, and the latest safe date. A latest safe date comes from a "Needed by" date in [27-open-items.md](27-open-items.md) or a milestone in [Calendar](#calendar). Where neither gives one, the cell says so. No hour figure is given unless this file or [22-risks-and-contingencies.md](22-risks-and-contingencies.md) has one. The human view of this plan is [guides/roadmap.md](guides/roadmap.md).

Today against the calendar: PH-1 ends 2026-11-01. The Nov 20 checkpoint is 19 days away, the Nov 27 freeze 26 days, the rehearsal week starts Nov 28, and the event starts Dec 12 (not final, OI-43).

### Owner decisions

| ID | Step | Why it matters | Owner | Waits for | Exit check | Latest safe date |
|---|---|---|---|---|---|---|
| NS-01 | Confirm the event dates (OI-43) | Every later date in this plan hangs on them, and A7 is still an assumption | SSG | none | A decision row replaces A7 | Overdue since Oct 14 |
| NS-02 | Answer the host questions, or choose the fallback VPS and its trigger date (OI-35, OI-36, OI-26, OI-94) | S5, HTTPS, the restore drill and the load test cannot start without a host | NDDU IT, JPG, SSG | none | The checklist in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) is answered, or a VPS is ordered | Overdue since Oct 14 |
| NS-03 | Confirm who works on the project and for how many hours (OI-44) | Decides who runs NS-13 to NS-19 in parallel | JPG | none | Names per role in this table's owner column | Overdue since Oct 14 |
| NS-04 | Set the scoring rules: tie policy, forfeit ranking, rounding of tied points, standings visibility (OI-05, OI-06, OI-57, OI-16), and the overall scoring method of the 2026 edition: Accumulated or Percentage, and for Percentage the formula and its rounding, the lock, the weighted categories and the tie-break lock (OI-99, OI-100, OI-101, OI-102) | The engines run on ASSUMED defaults A1, A2, A14 and, for a Percentage edition, A17 to A20 (D51). EX-G stays a placeholder until OI-57. EX-H and EX-I use illustrative weights | SSG, COA | none | Answers recorded as decisions, the golden tests re-run (NS-23) | Nov 10. OI-16 was due Nov 1 |
| NS-05 | Set the points tables (OI-07) | No standings without them | SSG | NS-06 | A points table on every scored event (NS-26) | Nov 17 |
| NS-06 | Give the 2026 event list and schedule: events, splits, scored or not, times, venues (OI-49, OI-08, OI-46, OI-47, OI-52) | Nothing for 2026 is seeded and there is no import (OI-75) | SSG | NS-01 | The list is handed to the person entering it (NS-26) | Overdue since Oct 25 |
| NS-07 | Pick the judging method and rubric of each judged event (OI-01, OI-02) | Tabulation refuses `unset`, and only `average` is built | SSG | none | A method and criteria per judged event, or the R2 contingency: COA ranks by hand | Nov 10 |
| NS-08 | Write the privacy notice in the SSG panel and get the DPO review (OI-90, OI-38, OI-39, OI-25, OI-93) | Volunteers and judges stop at the privacy step while the notice is empty, so no rehearsal can run | SSG, DPO | none | The notice has text and both PWAs pass the privacy step | Nov 17 (OI-38), and before NS-30 at the latest |
| NS-09 | Answer the COA policy items (OI-14, OI-17, OI-20, OI-21, OI-28, OI-82, OI-86, OI-88, OI-91) | They change how the review screens and the locks behave | COA, SSG | none | Each item answered or kept as built in writing | Nov 10 for OI-86, Nov 27 for the rest |
| NS-10 | Confirm the three feature edges the build added and the ASSUMED defaults A1 to A16 (OI-65). A17 to A20 are confirmed through NS-04 | An unconfirmed edge may need code moved | JPG | none | OI-65 closed, or a fix ticket | Nov 27 |
| NS-11 | Restate the Nov 20 ladder measure (OI-62, OI-64). Every module is built, so "done" now turns on verification | D30 needs a number on Nov 20 | JPG | none | The measure written into OI-62 | Nov 13 (OI-62) |
| NS-12 | Approve v0.10 of the docs | The owners have not approved the scope or the as-built behaviour | SSG, COA, TVP | NS-04 to NS-09 | Written approval | Not set in the docs. Before the rehearsal (NS-30) at the latest |

### Verification the build could not do

| ID | Step | Why it matters | Owner | Waits for | Exit check | Latest safe date |
|---|---|---|---|---|---|---|
| NS-13 | Spike S3 on a real iPhone and a low-end Android: the outbox through an app kill and airplane mode, and the iOS capacity (OI-59, OI-71) | The offline outbox is the highest technical risk and never ran on IndexedDB | JPG | Devices | 20 queued items sync once each with no duplicates. The iOS capacity is measured | Nov 27. Time box 8 h ([Spikes](#spikes)) |
| NS-14 | Run the panels and the PWAs in real browsers, including the panel result path with real submitted results (OI-71). Spike S7 if Playwright and `pest-plugin-browser` are approved | No real browser has run them | JPG | NS-15 or a local build | CHK-01 to CHK-05 of [23-runbook.md](23-runbook.md) pass in a browser | Nov 27 |
| NS-15 | Deploy to staging or the host with `deploy/deploy.sh` and run spike S5: HTTPS with HSTS, the stale shell with PHP-FPM stopped, the Reverb open-file limit, cron, supervisor, egress to `api.pwnedpasswords.com`, MySQL 8.4 on the host (OI-70) | Nothing in `deploy/` has run. A freeze exit | JPG, NDDU IT | NS-02 | The S5 checklist is answered and the smoke checks of `deploy.sh` pass | Nov 27 (freeze exit, OI-70). Time box 2 h plus waiting |
| NS-16 | Check the Content-Security-Policy reports on the real pages and switch `sems.security.csp_report_only` off (OI-70) | The policy only reports today. The key is hard-coded to `true` in `config/sems.php` with no environment key, so switching it off is a code change and a deploy (and the nginx shell policy is a separate edit), not an `.env` edit. No report endpoint exists, so the check means reading a browser console on each page (OI-113) | JPG | NS-15 | No violation on the real pages with enforcement on | Nov 27 |
| NS-17 | Set `SEMS_BACKUP_ARCHIVE_PASSWORD`, choose the off-server destination, turn on `flags.backup.frequent` for event days, and run the restore drill CHK-07 with its time recorded (OI-79, OI-83, OI-42) | No restore has ever run, and the archives sit on the same server | JPG, NDDU IT | NS-15 | One restore done on staging, its time written into OI-42 | Nov 27 (freeze exit) |
| NS-18 | Run the load test of [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) on staging. k6 is not installed and needs approval (NS-21). SEMS-58 extended the local stress suite on Herd to the volunteer and judge reads, cross-role refusal and one duplicate-submission storm (D114, all requests answered as expected); Herd times are not host figures, so the host load test is still the owner's step and unchanged | A freeze exit. The 1,500-viewer figure is ASSUMED (OI-37) | JPG | NS-15, NS-21 | The pass criteria of the load test plan are met | Nov 27 (freeze exit) |
| NS-19 | Check the PWAs, the public page and the panels against WCAG 2.2 AA (OI-19, OI-71) | No screen reader, keyboard-only or 200 percent zoom run was done | JPG | NS-14 | Findings fixed or recorded as open items | Nov 27 |

### Approvals waiting

| ID | Step | Why it matters | Owner | Waits for | Exit check | Latest safe date |
|---|---|---|---|---|---|---|
| NS-20 | Approve the security updates `livewire/livewire` 4.4.8, `zod` 4.6.6 and `symfony/mime` 8.1.10, and `phpunit/phpunit` 13.4.4 for the dev tools (drift 36) | Advisories in packages the app ships, found by `composer audit` and `npm audit --omit=dev` on 2026-10-26 and 2026-11-01. Updates happen outside event periods (OPS-03) | JPG | none | Updated with the full gate green | Nov 27 |
| NS-21 | Decide on the tooling: k6 for NS-18, Playwright and `pest-plugin-browser` (S7), a DOM package for Vitest (OI-74), `vite-plus` 0.3.3 (drift 20), audit steps in CI (drift 8), the required check on `main` (drift 21). SEMS-58 ran `composer audit` and `npm audit --omit=dev` by hand on 2026-11-25 (OI-208); audit steps in CI are still to be decided | NS-18 needs k6. The rest narrows what the gate cannot see | JPG, repository owner | none | Each approved or deferred in writing | Nov 20 for k6, so NS-18 fits before the freeze. Nov 27 for the rest |
| NS-22 | Defer the rest of the tooling list to after the event: `lucide-vue-next` (drift 24), the unused packages (drift 23, OI-77), `boost.json` `cloud` (drift 6) | They carry no event risk, and changes after the freeze need approval (INF-10) | JPG | none | Recorded as after-event work | After the event |

### Remaining build work

| ID | Step | Why it matters | Owner | Waits for | Exit check | Latest safe date |
|---|---|---|---|---|---|---|
| NS-23 | Fix what the owners decide on the open gaps, one ticket each: OI-87 (panel login audit), OI-88, OI-82, OI-86, OI-78, OI-83, OI-85, OI-91, OI-92, OI-93, and re-run the golden tests after NS-04, including EX-H and EX-I if OI-99 changes the Percentage formula | Each is a known difference between the docs and the code | JPG | NS-04, NS-09 | Each closed with tests and the gate green | Nov 27 |
| NS-24 | Act on what NS-18 measures: the volunteer bundle (OI-73), the per-row queries (OI-69), the nightly recompute-and-compare (OI-66). SEMS-58 added the `audit_log (occurred_at)` index (OI-153) and re-measured the bundles on 2026-11-25: volunteer 165.4 KB, judge 142.5 KB, `/` 78.4 KB of JS (OI-73, drift 25 and 54) | Only the load test shows whether these matter | JPG | NS-18 | Budget met, or the cost accepted in writing | Nov 27 |
| NS-25 | Release 2 items: two-factor sign-in (D34), web push, `trimmed_mean`, certification (exports landed in SEMS-53, `rank_sum` in SEMS-50, Telegram in SEMS-60 with its deploy gated by COA and the SSG liaison, D119), CSV import, per-category champions, multi-stage Hiyas (OI-67, OI-76) | They land only if the Nov 20 checkpoint is green (D30) | JPG | NS-27 | Not started before the checkpoint | Recommended: defer to the next edition |
| NS-26 | Enter the 2026 edition in the SSG panel: events, sessions, entries, points tables, judging setups, judges with PINs, volunteer accounts and assignments, and on the Overall scoring page the method and, for Percentage, the category weights before the first result is approved (they lock then, D51) | The real edition is empty | SSG, JPG supports | NS-05, NS-06, NS-07, NS-15 | COA checks the event list and the points tables in the panel | Points tables Nov 17 (OI-07). Everything before PH-5 starts on Dec 6 |

### Checkpoint, freeze, rehearsal and training

| ID | Step | Why it matters | Owner | Waits for | Exit check | Latest safe date |
|---|---|---|---|---|---|---|
| NS-27 | Hold the Nov 20 checkpoint and record the ladder level (D30) | Decides FB-0, FB-1 or FB-2 | JPG, SSG | NS-11 | The level is written into [26-decisions.md](26-decisions.md) | Nov 20 |
| NS-28 | Prepare Fallback B (FB-2): the Form, the verification Sheet, the standings tab with the formula of the edition's overall scoring method, and the published board | It must be ready before a trigger fires | JPG, SSG | none | A dry run of one result through the Sheet | Before Nov 20. About one day ([22-risks-and-contingencies.md](22-risks-and-contingencies.md)) |
| NS-29 | Pass the Nov 27 freeze exits: load test, restore tested, no open critical defect | After the freeze only fixes approved by COA and the SSG liaison ship (INF-10) | JPG | NS-15, NS-17, NS-18, NS-23 | All three exits met | Nov 27 |
| NS-30 | Run the rehearsal and the training on the rehearsal edition with real devices and staff. Every person completes the proof step of their role (OPS-02). Decide OI-81 first, because COA and TVP see the rehearsal only while no real edition is active | Nobody works the event without the proof step | SSG, COA, TVP, JPG, volunteers, judges | NS-08, NS-29 | A clean rehearsal and a proof step per person ([24-training-and-handover.md](24-training-and-handover.md)) | Nov 28 to Dec 5 (PH-4) |
| NS-31 | Make the training materials: a one-page cheat sheet per role from [guides/](guides/), the FAQ, the screen recordings made during the rehearsal | Training time is short (R14) | JPG, SSG | Human guides | Printed and handed out | Before NS-30 starts on Nov 28 |
| NS-32 | Run the JPG runbook drill: one restore and one scheduler recovery | The incident table has never been practised | JPG | NS-17 | Both done and timed | Dec 5 (end of PH-4) |

### Event-day readiness

| ID | Step | Why it matters | Owner | Waits for | Exit check | Latest safe date |
|---|---|---|---|---|---|---|
| NS-33 | Fill the runbook: names and phone numbers per role, the paper kit printed (MVP-14) | The runbook roles are empty | SSG, JPG | none | [23-runbook.md](23-runbook.md) filled in, kit packed | PH-5, Dec 6 to Dec 11 |
| NS-34 | Go live: deactivate the rehearsal accounts, activate the real edition, set the release delay, turn the frequent backup on, final backup and restore check, device checks | The T minus 1 day list of the runbook | JPG, SSG | NS-30 | Every T minus 1 day item green | The day before the event |
| NS-35 | Run the event and close it: event days by the runbook, then the after-event steps (close the edition, rotate secrets, retrospective) | The event itself | All | NS-34 | After-action notes written | Dec 12 to 19, then T plus 1 day and within one week |
| NS-36 | Decide ownership after the event and the retention period (OI-48, OI-25) | Retention deletes nothing until it is set (OPS-05) | JPG, SSG, DPO | none | Both answered | Dec (OI-48) |

### Critical path

```mermaid
flowchart LR
    A["NS-02 host or VPS"] -->|"unblocks"| B["NS-15 deploy and S5"]
    B -->|"unblocks"| C["NS-17 restore drill"]
    B -->|"unblocks"| D["NS-18 load test"]
    E["NS-21 approve k6"] -->|"unblocks"| D
    C -->|"freeze exit"| F["NS-29 Nov 27 freeze"]
    D -->|"freeze exit"| F
    F -->|"opens"| G["NS-30 rehearsal Nov 28 to Dec 5"]
    H["NS-08 privacy notice"] -->|"lets PWAs sign in"| G
    I["NS-01, NS-06 dates and events"] -->|"feed"| J["NS-26 enter the 2026 edition"]
    K["NS-04, NS-05, NS-07 rules"] -->|"feed"| J
    G -->|"proof steps done"| L["NS-34 go live"]
    J -->|"real data ready"| L
    L -->|"starts"| M["Event Dec 12"]
```

The longest chain is the host: NS-02 is overdue, and NS-15, NS-17 and NS-18 cannot start without it. Three of the four first steps (NS-01, NS-02, NS-03) and NS-06 are already past their dates.

### What cannot fit, and what covers it

| Gap | What happens | Covered by |
|---|---|---|
| Release 2 items (NS-25) | Not built before the event | D30: they land only on a green checkpoint. Recommended to defer |
| No host answer in time for NS-15 | S5, the restore drill and the load test slip past the freeze | R3: the fallback VPS. Its trigger date is OI-94 |
| A freeze exit fails (load test or restore) while the core loop works | The docs give no rule for this case. FB-2 triggers only when the core loop is not stable | OI-95 asks JPG and SSG to set the rule |
| The judging method is not chosen by Nov 10 | Tabulation stays refused for that event | R2 contingency: COA ranks by hand and enters the final ranking |
| No points table for an event | That event earns no standings points | No fallback in the docs. SSG must enter it (NS-05) |
| iOS fails S3 | iPhones may lose queued results | R5 contingency: Android devices for volunteers |
| The privacy notice stays empty | Volunteers and judges cannot get past the privacy step | No fallback. NS-08 is a hard prerequisite of the rehearsal |
