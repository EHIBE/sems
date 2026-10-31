# 21 Delivery plan

| Field | Value |
|---|---|
| Topic | Phases, spikes, effort estimates by module, staffing plans and milestone exits, from the start of work to the event |
| Answers | What is built in which phase. Which spikes must finish first. How many hours the scope needs and what that means for team size. What proves a milestone |
| Owns IDs | Spikes `S1` to `S8`, phases `PH-0` to `PH-6` |
| Decisions | D29, D30, D31 in [26-decisions.md](26-decisions.md) |
| Related | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) (fallback ladder), [01-prd.md](01-prd.md) (scope), [20-testing.md](20-testing.md), [27-open-items.md](27-open-items.md) |
| Status | Rewritten in TB-2, 2026-10-09. Build status added in TB-11, 2026-10-10 ("State at TB-11" columns and the MVP status table). The dates are the project lead's assumption and the event date is open item OI-43. The calendar and the hour estimates are unchanged. "Built" means code and automated tests exist. It does not mean the item was verified on a device, on the real host or by a user |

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
| S6 | Does Filament 5 `discoverResources` work with the feature-per-panel folders and Livewire component discovery? Does `multiFactorAuthentication()` work for the three 2FA roles? | Each panel loads only its own resources. The factor can be set up | 4 h | 0 | Oct 14 | **Discovery passed** (`tests/Spikes/FeaturePanelDiscoveryTest.php`). **Two-factor not built**: D34 puts it at Release 2 |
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
| MVP-9 Realtime and database notifications | Built (Reverb, Filament bell, delivery log) | Not verified against a real Reverb server and worker. Web push and Telegram are R2 and not built |
| MVP-10 Public ranking page | Built: session-less page, snapshot file, release command and delay, final badge | nginx cache, stale shell and release timing not verified (S5, load test). `og:image` added in SEMS-15 (CL-101) |
| MVP-11 JPG panel | Built: staff accounts, judge PIN reset and unlock tools, health cards, backups, failed jobs, notification log, system settings | None known |
| MVP-12 Rehearsal edition and reset command | Built: rehearsal editions, `sems:rehearsal:reset`, `DemoRehearsalSeeder` | No rehearsal has been run with real devices and staff |
| MVP-13 Backups, HTTPS, deploy script, tests | Built: backup configuration and schedule, nginx file with TLS, deploy and rollback scripts, engine and verification tests | Backup restore never done. The only destination is on the same server. HTTPS, nginx, supervisor and the scripts never ran on a host |
| MVP-14 Printed paper-only fallback kit | Not built. The sample score sheet is in [23-runbook.md](23-runbook.md) | Not a code item |

Also not built, by decision: two-factor sign-in (D34, Release 2), the Release 2 items of [01-prd.md](01-prd.md) (extra judging methods, Telegram, web push, CSV import, exports and the Reporting feature, per-category champions, multi-stage Hiyas), and notification preferences.

Not verified anywhere in TB-11: the offline behaviour on real phones (S3), the real host and its caching (S5), the load test, HTTPS, the backup restore drill, a real-browser run of the panels and the PWAs, an accessibility run, MySQL 8.4 on the real host (the CI job `mysql` runs every migration and the suite on MySQL 8.4), and the frontend suite against a DOM (it runs without one).

## Estimate by module

Planning estimates in hours, taken unchanged from the PRD. They are not commitments.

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
| I | Notifications | 20 | The MVP channels (Reverb, database) are built. Web push, Telegram, preferences and the digest are not built (R2) |
| J | Reports and exports (Release 2) | 12 | Not built (R2) |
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

**Conclusion.** A solo builder cannot finish even the core loop in about 160 hours. The options are a second developer, an early Fallback B ([22-risks-and-contingencies.md](22-risks-and-contingencies.md)), or a deeper cut that the PRD has not defined. The architecture is sound and the stack is current. The binding constraint is people and time, not technology.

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
