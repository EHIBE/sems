# TrackBase: Unified Scoring System (USS)
## Product Requirements Document

| Field | Value |
|---|---|
| Version | 0.9 (draft for review) |
| Date | 2026-10-07 |
| Prepared for | Junior Programmers Group (JPG), NDDU. Project lead: EHIBE |
| Stakeholders to approve | Supreme Student Government (SSG), Commission on Audit (COA), The Voice Publication (TVP) |
| Event served | NDDU Intramurals 2026, December 12 to 19, 2026 (dates not final) |
| Status | Draft. Open items in Section 36 need decisions before build starts |
| Verification date for all version numbers | 2026-10-07 |

## Table of contents

- [Product Requirements Document](#product-requirements-document)
- [1. Document control](#1-document-control)
  - [1.1 Change log](#11-change-log)
  - [1.2 How this draft was produced](#12-how-this-draft-was-produced)
  - [1.3 Approvals needed](#13-approvals-needed)
- [2. Executive summary](#2-executive-summary)
- [3. Background and problem statement](#3-background-and-problem-statement)
  - [3.1 The event](#31-the-event)
  - [3.2 Current workflow](#32-current-workflow)
  - [3.3 Problems](#33-problems)
  - [3.4 Size of the problem (from reference schedules)](#34-size-of-the-problem-from-reference-schedules)
- [4. Rationale and strategic fit](#4-rationale-and-strategic-fit)
  - [4.1 Why build](#41-why-build)
  - [4.2 Why now](#42-why-now)
  - [4.3 Why custom](#43-why-custom)
  - [4.4 Strategic fit](#44-strategic-fit)
- [5. Goals, non-goals and success metrics](#5-goals-non-goals-and-success-metrics)
  - [5.1 Goals](#51-goals)
  - [5.2 Non-goals](#52-non-goals)
  - [5.3 Success metrics](#53-success-metrics)
- [6. Stakeholders, personas and RACI](#6-stakeholders-personas-and-raci)
  - [6.1 Stakeholders](#61-stakeholders)
  - [6.2 Personas](#62-personas)
  - [6.3 RACI](#63-raci)
- [7. Scope](#7-scope)
  - [7.1 MVP (must be ready and rehearsed by the freeze)](#71-mvp-must-be-ready-and-rehearsed-by-the-freeze)
  - [7.2 Release 2 (build if time remains before the freeze, otherwise after the event)](#72-release-2-build-if-time-remains-before-the-freeze-otherwise-after-the-event)
  - [7.3 Stretch](#73-stretch)
  - [7.4 Out of scope](#74-out-of-scope)
  - [7.5 MVP cut line](#75-mvp-cut-line)
- [8. Current-state and future-state workflows](#8-current-state-and-future-state-workflows)
  - [8.1 Current state](#81-current-state)
  - [8.2 Future state (rank-based event)](#82-future-state-rank-based-event)
  - [8.3 Future state (judged event)](#83-future-state-judged-event)
  - [8.4 Event result lifecycle](#84-event-result-lifecycle)
  - [8.5 Reschedule flow](#85-reschedule-flow)
  - [8.6 Offline flow](#86-offline-flow)
- [9. Functional requirements by module](#9-functional-requirements-by-module)
  - [9.1 Accounts and authentication (FR-ACC)](#91-accounts-and-authentication-fr-acc)
  - [9.2 Edition, event and schedule management (FR-EVT)](#92-edition-event-and-schedule-management-fr-evt)
  - [9.3 Scoring engine (FR-SCR)](#93-scoring-engine-fr-scr)
  - [9.4 Volunteer PWA (FR-VOL)](#94-volunteer-pwa-fr-vol)
  - [9.5 Judging (FR-JDG)](#95-judging-fr-jdg)
  - [9.6 COA verification (FR-VER)](#96-coa-verification-fr-ver)
  - [9.7 TVP panel (FR-TVP)](#97-tvp-panel-fr-tvp)
  - [9.8 Public ranking page (FR-PUB)](#98-public-ranking-page-fr-pub)
  - [9.9 JPG technical admin panel (FR-JPG)](#99-jpg-technical-admin-panel-fr-jpg)
  - [9.10 Notifications (FR-NTF)](#910-notifications-fr-ntf)
  - [9.11 Reports and exports (FR-RPT)](#911-reports-and-exports-fr-rpt)
  - [9.12 Settings, rehearsal and misc (FR-SET)](#912-settings-rehearsal-and-misc-fr-set)
  - [9.13 Audit (FR-AUD)](#913-audit-fr-aud)
- [10. Non-functional requirements](#10-non-functional-requirements)
- [11. Roles, permissions and access matrix](#11-roles-permissions-and-access-matrix)
  - [11.1 Resolved contradictions](#111-resolved-contradictions)
  - [11.2 Matrix by resource and action](#112-matrix-by-resource-and-action)
  - [11.3 Enforcement design](#113-enforcement-design)
- [12. Scoring rules and calculation specification](#12-scoring-rules-and-calculation-specification)
  - [12.1 Concepts](#121-concepts)
  - [12.2 Rank-based events](#122-rank-based-events)
  - [12.3 Points assignment (single rank, no ties)](#123-points-assignment-single-rank-no-ties)
  - [12.4 Forfeit, disqualification and no show](#124-forfeit-disqualification-and-no-show)
  - [12.5 Ties inside an event](#125-ties-inside-an-event)
  - [12.6 Rounds](#126-rounds)
  - [12.7 Round-robin events (R2)](#127-round-robin-events-r2)
  - [12.8 Rubric events](#128-rubric-events)
  - [12.9 Overall standings](#129-overall-standings)
  - [12.10 Determinism and recalculation](#1210-determinism-and-recalculation)
  - [12.11 Corrections after publication](#1211-corrections-after-publication)
  - [12.12 Worked examples (illustrative numbers, not official points)](#1212-worked-examples-illustrative-numbers-not-official-points)
- [13. Judging specification](#13-judging-specification)
  - [13.1 Model](#131-model)
  - [13.2 Combine methods](#132-combine-methods)
  - [13.3 Blind judging rules](#133-blind-judging-rules)
  - [13.4 Lock and unlock](#134-lock-and-unlock)
  - [13.5 Tabulation flow](#135-tabulation-flow)
  - [13.6 Hiyas and multi-stage contests (R2, OI-02)](#136-hiyas-and-multi-stage-contests-r2-oi-02)
  - [13.7 Edge cases](#137-edge-cases)
- [14. Verification state machine and audit specification](#14-verification-state-machine-and-audit-specification)
  - [14.1 States of a result version](#141-states-of-a-result-version)
  - [14.2 Diagram](#142-diagram)
  - [14.3 Transition table](#143-transition-table)
  - [14.4 Versioning](#144-versioning)
  - [14.5 Audit specification](#145-audit-specification)
- [15. Notification specification](#15-notification-specification)
  - [15.1 Events and recipients](#151-events-and-recipients)
  - [15.2 Channels compared](#152-channels-compared)
  - [15.3 Payload](#153-payload)
  - [15.4 Retry, rate limits and fallback](#154-retry-rate-limits-and-fallback)
  - [15.5 Messenger and Telegram: findings and recommendation](#155-messenger-and-telegram-findings-and-recommendation)
- [16. Public page specification](#16-public-page-specification)
  - [16.1 Purpose and rules](#161-purpose-and-rules)
  - [16.2 Release process](#162-release-process)
  - [16.3 Snapshot content (target under 8 KB gzip)](#163-snapshot-content-target-under-8-kb-gzip)
  - [16.4 Caching and spike control](#164-caching-and-spike-control)
  - [16.5 Screens and states](#165-screens-and-states)
  - [16.6 Layout and sharing](#166-layout-and-sharing)
- [17. Information architecture and screen inventory](#17-information-architecture-and-screen-inventory)
  - [17.1 URL map](#171-url-map)
  - [17.2 Screen inventory](#172-screen-inventory)
  - [17.3 Navigation rules](#173-navigation-rules)
- [18. UX and UI specification](#18-ux-and-ui-specification)
  - [18.1 Principles](#181-principles)
  - [18.2 Brand extraction (method and results)](#182-brand-extraction-method-and-results)
  - [18.3 Design tokens](#183-design-tokens)
  - [18.4 Component list](#184-component-list)
  - [18.5 Wireframes (text)](#185-wireframes-text)
  - [18.6 Accessibility checklist](#186-accessibility-checklist)
- [19. System architecture](#19-system-architecture)
  - [19.1 Context diagram](#191-context-diagram)
  - [19.2 Container diagram (one server)](#192-container-diagram-one-server)
  - [19.3 Feature map](#193-feature-map)
  - [19.4 Module boundary rules](#194-module-boundary-rules)
  - [19.5 Panels and Filament placement](#195-panels-and-filament-placement)
  - [19.6 Backend structure per feature](#196-backend-structure-per-feature)
  - [19.7 Request flow example: COA approves](#197-request-flow-example-coa-approves)
- [20. Data model](#20-data-model)
  - [20.1 ERD (core)](#201-erd-core)
  - [20.2 Data dictionary (key columns, constraints, indexes)](#202-data-dictionary-key-columns-constraints-indexes)
  - [20.3 Enums](#203-enums)
  - [20.4 History and deletion policy](#204-history-and-deletion-policy)
  - [20.5 Multi-edition design](#205-multi-edition-design)
- [21. API specification outline](#21-api-specification-outline)
  - [21.1 Conventions](#211-conventions)
  - [21.2 Endpoints](#212-endpoints)
  - [21.3 Sample payloads](#213-sample-payloads)
  - [21.4 Authorization notes](#214-authorization-notes)
- [22. Realtime and offline sync design](#22-realtime-and-offline-sync-design)
  - [22.1 Realtime with Reverb](#221-realtime-with-reverb)
  - [22.2 Offline model for the PWAs](#222-offline-model-for-the-pwas)
  - [22.3 Conflict matrix](#223-conflict-matrix)
  - [22.4 Browser limits and honesty](#224-browser-limits-and-honesty)
- [23. Tech stack with verified version matrix](#23-tech-stack-with-verified-version-matrix)
  - [23.1 Runtime and platform](#231-runtime-and-platform)
  - [23.2 Backend packages](#232-backend-packages)
  - [23.3 Frontend packages](#233-frontend-packages)
  - [23.4 Architecture decision records](#234-architecture-decision-records)
  - [23.5 Spikes that must finish in Phase 0](#235-spikes-that-must-finish-in-phase-0)
- [24. Project and repository structure](#24-project-and-repository-structure)
  - [24.1 Repository layout](#241-repository-layout)
  - [24.2 Frontend feature layout](#242-frontend-feature-layout)
  - [24.3 Conventions](#243-conventions)
- [25. Security and threat model](#25-security-and-threat-model)
  - [25.1 Assets and trust boundaries](#251-assets-and-trust-boundaries)
  - [25.2 STRIDE table](#252-stride-table)
  - [25.3 Abuse cases](#253-abuse-cases)
  - [25.4 Controls checklist](#254-controls-checklist)
  - [25.5 Release and snapshot integrity](#255-release-and-snapshot-integrity)
- [26. Privacy and compliance](#26-privacy-and-compliance)
  - [26.1 Applicable law](#261-applicable-law)
  - [26.2 Data inventory](#262-data-inventory)
  - [26.3 Principles applied](#263-principles-applied)
  - [26.4 Breach response](#264-breach-response)
- [27. Infrastructure and server sizing](#27-infrastructure-and-server-sizing)
  - [27.1 Method and honesty note](#271-method-and-honesty-note)
  - [27.2 Workload model](#272-workload-model)
  - [27.3 Derived load](#273-derived-load)
  - [27.4 Memory budget](#274-memory-budget)
  - [27.5 Server specs](#275-server-specs)
  - [27.6 What breaks first](#276-what-breaks-first)
  - [27.7 Load test plan](#277-load-test-plan)
  - [27.8 University IT checklist and fallback VPS](#278-university-it-checklist-and-fallback-vps)
  - [27.9 Backups and restore](#279-backups-and-restore)
  - [27.10 Environments and deployment](#2710-environments-and-deployment)
- [28. Testing strategy](#28-testing-strategy)
  - [28.1 Test pyramid](#281-test-pyramid)
  - [28.2 Golden tests for scoring](#282-golden-tests-for-scoring)
  - [28.3 Critical flows to test by hand before every event](#283-critical-flows-to-test-by-hand-before-every-event)
  - [28.4 Rehearsal edition](#284-rehearsal-edition)
  - [28.5 Definition of done](#285-definition-of-done)
- [29. Feasibility assessment](#29-feasibility-assessment)
- [30. Risk register and contingencies](#30-risk-register-and-contingencies)
  - [30.1 Fallback ladder](#301-fallback-ladder)
- [31. Delivery plan](#31-delivery-plan)
  - [31.1 Calendar (dates are the user's assumption, event date is an open item OI-43)](#311-calendar-dates-are-the-users-assumption-event-date-is-an-open-item-oi-43)
  - [31.2 Spikes](#312-spikes)
  - [31.3 Staffing plans](#313-staffing-plans)
  - [31.4 Estimate by module (hours, rough)](#314-estimate-by-module-hours-rough)
  - [31.5 Milestone exit criteria](#315-milestone-exit-criteria)
- [32. Event-day runbook](#32-event-day-runbook)
  - [32.1 Roles](#321-roles)
  - [32.2 Timeline](#322-timeline)
  - [32.3 Incident table](#323-incident-table)
  - [32.4 Paper kit](#324-paper-kit)
- [33. Training plan](#33-training-plan)
- [34. Maintenance and handover](#34-maintenance-and-handover)
- [35. Cost estimate](#35-cost-estimate)
- [36. Decisions, open items and assumptions](#36-decisions-open-items-and-assumptions)
  - [36.1 Confirmed decisions (from the interview)](#361-confirmed-decisions-from-the-interview)
  - [36.2 Open items register](#362-open-items-register)
  - [36.3 Interview status](#363-interview-status)
  - [36.4 Assumptions summary](#364-assumptions-summary)
- [37. Glossary](#37-glossary)
- [38. Appendices](#38-appendices)
  - [Appendix A. Seed data](#appendix-a-seed-data)
  - [Appendix B. Sample payloads](#appendix-b-sample-payloads)
  - [Appendix C. Sample CSV (event import)](#appendix-c-sample-csv-event-import)
  - [Appendix D. Sample score sheet (paper kit)](#appendix-d-sample-score-sheet-paper-kit)
  - [Appendix E. Contrast and color data](#appendix-e-contrast-and-color-data)
  - [Appendix F. Research log and sources](#appendix-f-research-log-and-sources)
  - [Appendix G. Corrections to the Gemini architecture sample](#appendix-g-corrections-to-the-gemini-architecture-sample)
  - [Appendix H. Reference event dataset (from the schedule PDFs as transcribed in the prompt)](#appendix-h-reference-event-dataset-from-the-schedule-pdfs-as-transcribed-in-the-prompt)

---

## 1. Document control

### 1.1 Change log

| Version | Date | Change |
|---|---|---|
| 0.9 | 2026-10-07 | First full draft produced from the interview (4 rounds), the information file, both 2025/2026 schedules, the five logos, and live version research |

### 1.2 How this draft was produced

- Source files read in full: `trackbase-information.txt`, `flora-2026.pdf` (4 pages), `sidhi-2026.pdf` (3 pages), and the five logos in `assets`.
- Interview: 4 rounds were completed. Answers became decisions D1 to D17 (Section 36.1).
- Not yet asked: most of the 40 interview questions (Section 36.3 lists which). They are recorded as open items with a default assumption. Nothing was invented. Defaults are labeled **ASSUMED**.
- Research: every package and platform fact in Section 23 was checked on 2026-10-07 against Packagist, npm, official docs or vendor pages. Sources are in Appendix F.

### 1.3 Approvals needed

| Role | Approver | Status |
|---|---|---|
| Product owner | EHIBE (JPG) | Pending |
| Event owner | SSG | Pending |
| Verification owner | COA | Pending |
| Publication owner | TVP | Pending |
| Hosting owner | NDDU IT office | Not yet contacted |

---

## 2. Executive summary

TrackBase USS replaces group-chat score passing with one system that carries a result from the venue to SSG, COA and TVP within seconds and keeps COA as the single gate for official points.

| Surface | Technology | Users |
|---|---|---|
| JPG, SSG, COA, TVP panels | Laravel 13 + Filament 5 (four panels in one app) | Staff of each org |
| Volunteer app | Vue 3 PWA, offline-capable | SSG student volunteers |
| Judge app | Vue 3 PWA, offline-capable, PIN login | Judges |
| Public ranking page | Vue 3 static-style page, polled snapshot | Anyone |

Core rules:
1. Volunteers submit results. COA alone verifies, rejects or corrects. Every change is audited.
2. TVP and SSG see every submission at once, labeled by status. TVP always has a head start.
3. The public page shows only verified results, released after a configurable delay (default 120 minutes).
4. Only the **final ranking** of an event moves department standings. Round results are stored and shown but carry no points.
5. Both PWAs queue submissions offline and sync with idempotency keys.

Three findings the team must read before approving:
- **Schedule risk is the main risk, not technology.** Full scope is about 345 hours by my estimate. A solo builder with about 160 productive hours before the freeze cannot deliver it. Section 31 gives a cut line and a team-size plan.
- **PHP 8.4 is the effective floor**, because Pest 5 and spatie/laravel-activitylog 5 both require it, and Laravel 13 itself needs 8.3 or higher. The university server must run PHP 8.4 or 8.5, or JPG must use the fallback VPS (Section 27).
- **The Gemini architecture sample needs corrections** before use (Appendix G lists them). The pattern itself is sound.

---

## 3. Background and problem statement

### 3.1 The event

NDDU Intramurals 2026 combines what used to be two events. Last academic year had SIDHI (University Intramurals, Oct 25 to 30, 2025) and FLORA (University Week, Mar 22 to 27, 2026). University Week was removed, so Intramurals now holds sports, academic, socio-cultural and Hiyas events together. Five departments compete: BC Red Lions, CEAS Black Manta Rays, CEAT Orange Foxes, CHS White Wolves and SHS Yellow Tamaraws.

### 3.2 Current workflow

1. SSG assigns volunteers from its Volunteering Committee to events.
2. A hired referee or scoring-man fills a paper score sheet per event (winners, losers, ranks, scores).
3. The volunteer collects the sheet. Two copies exist. One goes to COA for tabulation. One stays with SSG as backup.
4. COA verifies and posts results in a group chat that includes TVP.
5. TVP makes pubmats and posts.

### 3.3 Problems

| Problem | Evidence given |
|---|---|
| Slow handoff to COA | 1 to 2 hours after an event ends |
| Slow verification | About 30 minutes at COA |
| Stale news | Result arrives at TVP after the moment has passed |
| No tracking | Group chat messages get buried, nothing is auditable |
| Neglect under pressure | When people are tired or busy, the chain stalls |

### 3.4 Size of the problem (from reference schedules)

| Schedule | Days | Scoreable events (my count) | Notes |
|---|---|---|---|
| SIDHI 2025 | 6 (Day 0, 0.5, 1 to 4) | About 24 | Sports 14, Academic 8, Socio-cultural 1 (Socio Night), partner 1 |
| FLORA 2026 | 6 (Day 0 to 5) | About 42 | Sports 21, Academic 8, Socio-cultural 9, Hiyas 3 segments, partner 1 |
| Intramurals 2026 (planning figure) | 8 (Dec 12 to 19) | 60 planned, 100 stress case | Union of both, plus possible gender or category splits |

The counts exclude masses, services, ceremonies and the parade because they are probably unscored (open item U8). Section 27.2 uses 60 and 100 for sizing.

---

## 4. Rationale and strategic fit

### 4.1 Why build

- The delay is a handoff problem, not a math problem. A shared system removes the walking and the chat typing.
- COA needs one place to verify, which also creates the audit trail it lacks today.
- TVP gains lead time. Under the target workflow TVP sees a result the moment it is submitted, while the public sees it two hours after verification.

### 4.2 Why now

The event is 66 days away (from 2026-10-07 to 2026-12-12). A first real use at this event is also the only realistic way to find out what the process needs. The 2026 event has no University Week to share the load, so volume is higher than last year in one block.

### 4.3 Why custom

| Option | Fit | Problem |
|---|---|---|
| Keep group chat | Zero effort | The problem we are solving |
| Google Sheets + Forms + a chat bot | Fast to stand up, free | No per-role visibility, weak audit, no verification gate, offline entry is poor, blind judging is awkward |
| Off-the-shelf tournament or bracket tools | Good for brackets | Event rules here are rank-point based with rubric judging and a COA gate. Fit is poor, and none solves role-based visibility and the delayed public release |
| Custom USS | Exact fit, reusable next year | Build effort, hosting needs, operational risk |

**Honest take:** custom is justified only if the team can finish the MVP and rehearse it. Section 30 defines **Fallback B**, a Google Sheets plus Forms workflow that can be prepared in about a day and used if the build is behind schedule by the Nov 20 checkpoint.

### 4.4 Strategic fit

JPG gets a production reference project with real users. SSG, COA and TVP get a reusable system through the multi-edition design (decision D17).

---

## 5. Goals, non-goals and success metrics

### 5.1 Goals

| ID | Goal |
|---|---|
| G1 | Capture each event result digitally at the venue, with photo evidence of the paper sheet |
| G2 | Make every submission visible to SSG, COA and TVP within seconds |
| G3 | Give COA a single verification queue with approve, reject and correct, and a tamper-evident audit log |
| G4 | Compute department standings deterministically from verified final rankings |
| G5 | Run judged events with blind scoring and automatic tabulation |
| G6 | Publish verified standings to a public page after a configurable delay |
| G7 | Survive weak signal and a failed server without losing a result |

### 5.2 Non-goals

| ID | Non-goal |
|---|---|
| NG1 | Replacing referees or the paper score sheet. Referees stay on paper |
| NG2 | Live in-game scoring (points per play). Only results per event and per round |
| NG3 | Ticketing, attendance, or schedule publishing for the audience |
| NG4 | Elimination bracket engines (decision D9) |
| NG5 | Student accounts. Only volunteers, judges and org staff log in |
| NG6 | Native mobile apps |
| NG7 | Automatic pubmat image generation in MVP (Stretch) |

### 5.3 Success metrics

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

---

## 6. Stakeholders, personas and RACI

### 6.1 Stakeholders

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

### 6.2 Personas

| Persona | Context | Needs | Pain today |
|---|---|---|---|
| **Vic, SSG volunteer** | On the field, one hand on the phone, midday sun, 4G or weak Wi-Fi | Large buttons, minimal typing, photo of the sheet, clear "sent" state | Walks the sheet across campus. Gets asked on chat if it arrived |
| **Carla, COA member** | Desk or tablet at a command table, with two or three events pending | One queue, side-by-side photo and numbers, quick correction with a reason | Retypes from sheets, chases missing scores |
| **Tess, TVP writer** | Needs a caption fast | Copyable result text, clear badge for unverified | Waits for COA, news is stale |
| **Sam, SSG officer** | Runs the event, changes schedules | Create events fast, reassign volunteers, fix a wrong rule | Paper changes, chat edits |
| **Jun, JPG dev on call** | Event week | Health view, account reset, logs | No visibility |
| **Judge Reyes, external judge** | Guest, low patience with technology | PIN, a clear rubric, one tap to lock | Paper tally mistakes |
| **Ana, student** | On a phone, checking standings | Fast page, readable colors, last updated time | Waits for a post |

### 6.3 RACI

R = does the work, A = accountable, C = consulted, I = informed.

| Activity | JPG | SSG | COA | TVP | NDDU IT |
|---|---|---|---|---|---|
| Build and deploy | R, A | C | C | C | C |
| Define events, rules, points | C | R, A | C | I | I |
| Define judging rules | C | R, A | C | I | I |
| Account creation (volunteers, judges) | C | R, A | I | I | I |
| Result entry | I | A | I | I | I |
| Verification | I | I | R, A | I | I |
| Publication of articles | I | I | I | R, A | I |
| Public release delay setting | C | R, A | C | C | I |
| Server, domain, TLS | R | I | I | I | A |
| Backups | R | I | I | I | C |
| Data privacy notice | C | A | C | C | C |
| Event-day support | R, A | C | C | C | C |

---

## 7. Scope

### 7.1 MVP (must be ready and rehearsed by the freeze)

| ID | Item |
|---|---|
| MVP-1 | Editions, departments, categories, venues, events, sessions, rank-based points tables |
| MVP-2 | Rounds (store and display, no standings effect) |
| MVP-3 | Volunteer PWA: login, assigned events, result entry for rank format, forfeit report, score-sheet photo, offline queue, finished-tasks list |
| MVP-4 | COA verification: queue, approve, reject with reason, correct with reason, audit log |
| MVP-5 | Standings engine: official (verified only) and projected (with unverified, labeled), configurable tie-break list |
| MVP-6 | TVP panel: live feed with status badges, copy summary |
| MVP-7 | SSG panel: events, points, volunteers, judges, settings |
| MVP-8 | Judge PWA with PIN login, weighted rubric, average method, lock and submit |
| MVP-9 | Realtime in-app notifications (Reverb) and Filament database notifications |
| MVP-10 | Public ranking page with the release delay and cached snapshot |
| MVP-11 | JPG panel: accounts, PIN reset, health cards |
| MVP-12 | Rehearsal edition and reset command |
| MVP-13 | Backups, HTTPS, deploy script, Pest tests for the scoring engine and verification |
| MVP-14 | Printed paper-only fallback kit |

### 7.2 Release 2 (build if time remains before the freeze, otherwise after the event)

| ID | Item |
|---|---|
| R2-1 | Round-robin standings with in-event tie-breakers |
| R2-2 | Rank-sum and trimmed-mean judging methods (average ships in MVP) |
| R2-3 | Telegram bot posting into groups |
| R2-4 | Web push for PWAs, COA and TVP |
| R2-5 | CSV schedule import |
| R2-6 | Exports: official results PDF, standings Excel, audit export |
| R2-7 | Per-category champions |
| R2-8 | Multi-stage Hiyas model with cuts |

### 7.3 Stretch

| ID | Item |
|---|---|
| S-1 | Messenger group posting (platform limits likely block it, see Section 15) |
| S-2 | Email notifications |
| S-3 | Pubmat data export or image templates |
| S-4 | Dual sign-off for COA |
| S-5 | Printable score sheet generator |
| S-6 | Tamper-evidence hash chain on the audit log (cheap, but not required for MVP) |

### 7.4 Out of scope

Live scores per play, ticketing, attendance, student accounts, native apps, referee accounts.

### 7.5 MVP cut line

If the Nov 20 checkpoint shows less than 60% of MVP-1 to MVP-8 complete, drop MVP-8 (judging) to paper plus a COA-entered total and keep the rest. If less than 40%, switch to Fallback B (Section 30).

---

## 8. Current-state and future-state workflows

### 8.1 Current state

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

### 8.2 Future state (rank-based event)

```mermaid
sequenceDiagram
    participant R as Referee (paper sheet)
    participant V as Volunteer PWA
    participant API as USS server
    participant C as COA panel
    participant S as SSG panel
    participant T as TVP panel
    participant P as Public page
    R->>V: Paper sheet stays as evidence
    V->>API: Submit ranks + photo (queued if offline)
    API-->>C: Realtime: new submission
    API-->>S: Realtime: new submission
    API-->>T: Realtime: new submission (Unverified)
    C->>API: Approve, reject, or correct
    API-->>V: Status update
    API-->>T: Status: Verified
    Note over API,P: Release at verified time + delay (default 120 min)
    API->>P: New standings snapshot
```

### 8.3 Future state (judged event)

```mermaid
sequenceDiagram
    participant J as Judge PWA (PIN)
    participant API as USS server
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

### 8.4 Event result lifecycle

| Stage | Meaning |
|---|---|
| Scheduled | Event and sessions exist, volunteers assigned |
| Awaiting result | Session end time passed, nothing submitted |
| Submitted | Volunteer or tabulated judging result is in the queue |
| Under review | COA opened it (soft claim to prevent double work) |
| Approved | Counted in official standings, release timer running |
| Published | Visible on the public page |
| Locked | Final. Needs a justified reopen to change |

The formal state machine for result versions is Section 14.

### 8.5 Reschedule flow

SSG changes a session time or venue, the system writes a change-log entry, notifies the assigned volunteers, COA and TVP, and the volunteer app shows a "changed" badge. Last year's schedules both state that a new file is issued after abrupt changes, so this flow replaces the new-file broadcast.

### 8.6 Offline flow

```mermaid
flowchart TD
    A[Volunteer fills result form] --> B{Online?}
    B -- Yes --> C[POST with Idempotency-Key]
    B -- No --> D[Save to IndexedDB queue with UUID]
    D --> E[Show Queued badge]
    E --> F{Connection back or app reopened?}
    F -- Yes --> C
    C --> G{Server answer}
    G -- 201 or replay 200 --> H[Mark Sent, remove from queue]
    G -- 409 newer version exists --> I[Show conflict screen, keep local copy]
    G -- 422 validation --> J[Show errors, keep in queue as Needs fix]
    G -- 5xx or timeout --> K[Backoff retry, keep queued]
```

---

## 9. Functional requirements by module

Priority labels: **M** = MVP, **R2** = Release 2, **S** = Stretch. Detail for data fields lives in Section 20. IDs follow `FR-<MODULE>-<number>`.

### 9.1 Accounts and authentication (FR-ACC)

**Purpose:** control who can enter which surface.
**Actors:** JPG, SSG officers, volunteers, judges, COA, TVP.

| ID | Requirement | Pri |
|---|---|---|
| FR-ACC-001 | JPG creates staff accounts for SSG, COA, TVP and JPG users and assigns exactly one role each | M |
| FR-ACC-002 | SSG creates and deactivates volunteer accounts (name, username, initial password or invite, optional department) | M |
| FR-ACC-003 | Judges are identity records, not user accounts. Each judge has a handle (for example `HYS-J03`) and a PIN per event | M |
| FR-ACC-004 | Panel access is decided by role in `canAccessPanel`. Roles: `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff` | M |
| FR-ACC-005 | Volunteers authenticate to the volunteer PWA and receive a Sanctum token with ability `volunteer` and expiry of 14 days | M |
| FR-ACC-006 | Judges authenticate with handle + PIN and receive a token with ability `judge:event:{id}` and expiry at event end plus 6 hours | M |
| FR-ACC-007 | Failed PIN attempts are limited to 5 per judge handle, then locked for 15 minutes. SSG can unlock and reset | M |
| FR-ACC-008 | Initial passwords are generated, shown once, and must be changed at first login | M |
| FR-ACC-009 | SSG and JPG can reset volunteer passwords without email. COA and TVP staff reset through JPG | M |
| FR-ACC-010 | Deactivating an account revokes all its tokens and ends its sessions | M |
| FR-ACC-011 | Filament built-in app-based two-factor sign-in is enabled for JPG, SSG and COA roles (Filament's package lists QR code and Google 2FA libraries. Confirm the exact setup in the Filament 5 docs at build time) | R2 |
| FR-ACC-012 | Idle session timeout for panels: 120 minutes | M |
| FR-ACC-013 | Bulk volunteer import from CSV | R2 |

**Acceptance criteria**

```gherkin
Scenario: Volunteer is locked out of other panels
  Given a user with role volunteer
  When they open /coa or /ssg in a browser
  Then they receive a 403 page and no panel data is loaded

Scenario: Judge PIN lockout
  Given judge handle HYS-J03 with 5 failed PIN attempts in 10 minutes
  When the judge submits a correct PIN
  Then the login is refused with a lockout message and an unlock time
  And an audit entry records the lockout
```

### 9.2 Edition, event and schedule management (FR-EVT)

**Purpose:** let SSG define the whole competition as data.
**Actors:** SSG (full), JPG (support), all others read.

| ID | Requirement | Pri |
|---|---|---|
| FR-EVT-001 | Edition record: name (editable), year, start date, end date, status (`draft`, `active`, `closed`), kind (`real`, `rehearsal`). Decision D17 | M |
| FR-EVT-002 | Only one `real` edition can be `active`. Any number of `rehearsal` editions can exist | M |
| FR-EVT-003 | Categories as data (name, slug, color token). Seeded: Sports, Academic, Socio-Cultural, Hiyas, Partner Clubs | M |
| FR-EVT-004 | Venues as data. Seeded from both schedules: Covered Area 1, Covered Area 2, Open Field, Takraw Court, Tennis Court, Fitness Center, Library, Auditorium, Conference Room C, NDDU Grounds, HRM Building, LS 409, LS 411, AVR 1, RB | M |
| FR-EVT-005 | Departments as data: code, name, team name, color tokens, logo. Seeded with the 5 departments | M |
| FR-EVT-006 | Event record: name, category, scoring format (`rank_points`, `round_robin`, `rubric`), is_scored, is_judged, points table, tie policy, forfeit policy, status | M |
| FR-EVT-007 | Event sessions: one event has many scheduled sessions (date, start, end, venue, label such as "Round 1"). A tournament across days is one event with many sessions | M |
| FR-EVT-008 | Event entries: by default one entry per department. SSG can exclude a department (no participant) or add several entries for one department | M |
| FR-EVT-009 | Points table per event: rank number to points. Validation: ranks contiguous from 1, points non-negative, non-increasing | M |
| FR-EVT-010 | Copy points table from another event | M |
| FR-EVT-011 | Assign one or more volunteers per event, one marked primary | M |
| FR-EVT-012 | Assign judges and set criteria for judged events (Section 13) | M |
| FR-EVT-013 | Marking an event `is_scored = false` keeps it on the schedule without result entry (ceremonies, masses) | M |
| FR-EVT-014 | Reschedule a session. Writes a change-log row and notifies assigned volunteers, COA and TVP | M |
| FR-EVT-015 | Schedule CSV import with a dry-run preview (format in Appendix C) | R2 |
| FR-EVT-016 | Clone events from a previous edition | R2 |
| FR-EVT-017 | A judged event automatically creates its judging setup record (decision from the information file) | M |
| FR-EVT-018 | Warn on duplicate event names within an edition | M |
| FR-EVT-019 | Once any result is Approved for an event, SSG cannot change its points table or scoring format. Only COA reopen (Section 14) can unlock, and a recalculation follows | M |

**Acceptance criteria**

```gherkin
Scenario: Locked points table
  Given Basketball has an Approved result
  When an SSG officer edits the points table
  Then the save is refused with the reason "Result already approved"
  And the officer sees a link to request a reopen from COA

Scenario: Change of venue
  Given a session of Volleyball at Covered Area 2 with two assigned volunteers
  When SSG changes the venue to Open Field
  Then a change-log row is saved with old and new values and actor
  And both volunteers, COA and TVP get a notification
```

### 9.3 Scoring engine (FR-SCR)

**Purpose:** turn entered results into points and standings, deterministically.
**Actors:** system, COA (corrections).
Full rules are in Section 12.

| ID | Requirement | Pri |
|---|---|---|
| FR-SCR-001 | Support three formats: `rank_points`, `round_robin`, `rubric` (decision D9) | M for `rank_points` and `rubric`, R2 for `round_robin` |
| FR-SCR-002 | An event has zero or more rounds. Round results are stored and shown but never change standings (D12) | M |
| FR-SCR-003 | The event's final ranking is the only input to standings | M |
| FR-SCR-004 | Points per entry = points table value for its final rank, after tie and forfeit policies | M |
| FR-SCR-005 | Tie policy per event: `average`, `share_higher`, `share_lower`. Default `average` (ASSUMED, open item OI-05) | M |
| FR-SCR-006 | Forfeit and disqualification: entry status `forfeit`, `disqualified` or `no_show`, points 0, ranked last. Remaining entries are re-ranked contiguously (ASSUMED, OI-06) | M |
| FR-SCR-007 | A volunteer can report a forfeit. The status becomes official only when COA approves (D10) | M |
| FR-SCR-008 | COA can set `disqualified` with a required reason | M |
| FR-SCR-009 | COA can change rank or score of a submitted result with a required reason (D11) | M |
| FR-SCR-010 | Standings are a pure function of Approved result versions. Recomputing twice gives the same output | M |
| FR-SCR-011 | Two standings views: official (Approved only) and projected (Approved plus Submitted, labeled) | M |
| FR-SCR-012 | Tie-break rule list per edition, ordered, set by SSG (D14). Rule types in Section 12.7 | M |
| FR-SCR-013 | Unresolved tie after the rule list is shown as "Tied" and flagged to COA for a manual decision | M |
| FR-SCR-014 | Round-robin: matches, W/D/L, league points, in-event tie-breakers, conversion to final ranks | R2 |
| FR-SCR-015 | Per-category standings in addition to overall | R2 |
| FR-SCR-016 | Per-event round combination rule for events whose final rank is derived from rounds (Section 12.6) | R2 |
| FR-SCR-017 | Rank validation: ranks must be a valid ordering with allowed ties, no gaps unless statuses explain them | M |
| FR-SCR-018 | Raw score is optional for rank events and stored for display | M |

### 9.4 Volunteer PWA (FR-VOL)

**Purpose:** fast, offline-safe result entry at the venue.
**Actors:** volunteers.

| ID | Requirement | Pri |
|---|---|---|
| FR-VOL-001 | Login with username and password. Stays signed in for the token lifetime | M |
| FR-VOL-002 | Home shows Today, Upcoming and Finished lists of the volunteer's assigned events | M |
| FR-VOL-003 | Event detail shows venue, time, entries, points table (read-only) and status | M |
| FR-VOL-004 | Result form adapts to the scoring format (rank entry with drag order or pick-per-rank, optional raw score, remarks) | M |
| FR-VOL-005 | Each round has its own form. Final ranking is a separate form step | M |
| FR-VOL-006 | Attach 1 to 3 photos of the paper score sheet. Client-side resize to 1600 px longest edge and JPEG quality 0.7. Target size 300 to 500 KB each | M |
| FR-VOL-007 | Review screen before submit. The volunteer must tick "I checked the names and ranks against the sheet" | M |
| FR-VOL-008 | Submit works offline. The item enters a local queue with a UUID and shows a **Queued** badge | M |
| FR-VOL-009 | Queue auto-syncs on reconnect and on app open. A manual **Sync now** button exists | M |
| FR-VOL-010 | Statuses shown: Draft, Queued, Sent, Under review, Approved, Rejected (with reason), Corrected | M |
| FR-VOL-011 | A rejected result returns to the volunteer with COA's reason. The volunteer edits and resubmits as a new version | M |
| FR-VOL-012 | After submit, the volunteer can edit within a window (default 10 minutes, ASSUMED, OI-14) unless COA opened it | M |
| FR-VOL-013 | Forfeit report: choose the department, reason, optional photo | M |
| FR-VOL-014 | Finished tasks history is read-only and available offline from cache | M |
| FR-VOL-015 | App shell caches for offline load. Storage can be evicted on iOS, so the app must warn when the queue is non-empty and the app has not synced for 24 hours | M |
| FR-VOL-016 | Persistent storage is requested with `navigator.storage.persist()` where supported | M |
| FR-VOL-017 | Large tap targets (44 px minimum), high contrast, works at 360 px width | M |
| FR-VOL-018 | If the same event is open by two volunteers, the second sees a "someone else submitted" notice | M |
| FR-VOL-019 | Schedule change badge on affected events | M |
| FR-VOL-020 | Install prompt and a one-page install guide for Android and iOS | R2 |

**Acceptance criteria**

```gherkin
Scenario: Offline submit and later sync
  Given a volunteer assigned to Futsal with no network signal
  When they complete the result form and tap Submit
  Then the item appears as Queued with a client UUID
  When the phone regains signal
  Then the item is sent exactly once with the Idempotency-Key equal to the UUID
  And the status changes to Sent without further action

Scenario: Replay after timeout does not duplicate
  Given a submission was sent and the server saved it but the response was lost
  When the client retries with the same Idempotency-Key
  Then the server returns the original result and creates no second version

Scenario: Rejection returns reason
  Given COA rejects a result with reason "Ranks 2 and 3 are swapped versus the sheet photo"
  Then the volunteer receives a notification and sees the reason on the event
  And the result is editable as a new draft version
```

### 9.5 Judging (FR-JDG)

**Purpose:** run judged events with blind scoring and automatic tabulation.
**Actors:** SSG (setup), judges, COA (verify), TVP and SSG (read).
The combining formulas are not decided (open item OI-01, OI-02). The engine must support several methods and SSG picks per event.

| ID | Requirement | Pri |
|---|---|---|
| FR-JDG-001 | SSG marks an event judged. The system auto-creates its judging setup (FR-EVT-017) | M |
| FR-JDG-002 | SSG sets the number of judges and creates judge records (name, handle, optional org). A random 6-digit PIN is generated per judge per event and shown once. A printable PIN card is available | M |
| FR-JDG-003 | SSG defines criteria: name, weight, scale minimum, maximum and step. Weights must total 100. Validation blocks save otherwise | M |
| FR-JDG-004 | Combine method per event: `average` (default), `rank_sum`, `trimmed_mean`. Every event shows "Method: TBD by SSG" until SSG sets it. `average` ships in MVP, the other two in R2 | M, R2 |
| FR-JDG-005 | Judge logs in with handle + PIN (FR-ACC-006) | M |
| FR-JDG-006 | Judge sees only events assigned to them and only their own scores (decision D8) | M |
| FR-JDG-007 | Entry list per round with order of performance (SSG sets the order) | M |
| FR-JDG-008 | Score entry per criterion with range validation and a running weighted total | M |
| FR-JDG-009 | Draft scores save locally and to the server when online | M |
| FR-JDG-010 | Review screen, then **Lock and submit**. After lock the judge cannot edit | M |
| FR-JDG-011 | Unlock only by COA, with a required reason and an audit entry. SSG may request an unlock through a request record (OI-27) | M |
| FR-JDG-012 | When all assigned judges have locked a round, the system tabulates it by the event's method and places it in the COA queue | M |
| FR-JDG-013 | Partial progress ("3 of 5 judges locked") is visible to SSG, COA and TVP. Judges never see progress of other judges | M |
| FR-JDG-014 | Judges cannot see other judges' scores at any time (decision D8). The API must not return them to a judge token | M |
| FR-JDG-015 | Per-judge scores are visible to SSG, COA and TVP, labeled by judge handle. This follows D8 ("TVP sees all, same as SSG"). Whether COA must see the handle next to the score is OI-20 | M |
| FR-JDG-016 | COA can enter or correct a judge's scores from a paper tally if a judge cannot use the app, with reason, photo and audit entry | M |
| FR-JDG-017 | Offline queue for judges, same rules as FR-VOL-008 | M |
| FR-JDG-018 | Tie in a judged result: show "Tied" to COA and apply the event tie policy (Section 12.5). A tie-breaking round can be added by SSG | M |
| FR-JDG-019 | Multi-stage contests such as Hiyas with categories, weights per stage and top-N cuts (Section 13.6) | R2 |
| FR-JDG-020 | Judge token expiry at event end + 6 hours | M |
| FR-JDG-021 | Judge conflict marker: a judge can be flagged as conflicted for a department so that department's entry is hidden from that judge | S |

**Acceptance criteria**

```gherkin
Scenario: Judge cannot read other judges
  Given judges J01 and J02 both locked scores for Talent Show
  When J01 requests GET /api/v1/judging/rounds/{round}/scores with their token
  Then the response contains only J01's scores
  And no field in the response references J02

Scenario: Weights must total 100
  Given an SSG officer defines criteria weights 40, 30 and 20
  When they save
  Then the save is refused with "Weights total 90, expected 100"

Scenario: Auto-tabulation
  Given 5 assigned judges and 4 have locked
  When the fifth locks
  Then the round is tabulated by the event method
  And a queue item appears for COA with status Submitted
  And SSG, COA and TVP get a notification
```

### 9.6 COA verification (FR-VER)

**Purpose:** one gate for official points.
**Actors:** COA members. Others read.

| ID | Requirement | Pri |
|---|---|---|
| FR-VER-001 | Queue of Submitted results, oldest first, with age timer and color (under 15 min green, 15 to 30 amber, over 30 red). Thresholds are settings | M |
| FR-VER-002 | Filters: category, event, status, volunteer | M |
| FR-VER-003 | **Open** puts a result in Under Review and shows who claimed it. A claim expires after 10 minutes without action | M |
| FR-VER-004 | Detail view shows submitted data next to the score-sheet photos with zoom and rotate | M |
| FR-VER-005 | **Approve** sets the result Approved, computes release time, recalculates standings, notifies | M |
| FR-VER-006 | **Reject** requires a reason of at least 10 characters. The result goes back to the volunteer | M |
| FR-VER-007 | **Correct and approve** lets COA edit ranks, scores and statuses. A required reason and a before/after diff are stored. The volunteer is notified of the change | M |
| FR-VER-008 | **Forfeit or disqualify** an entry with reason (D10) | M |
| FR-VER-009 | **Lock event** after all its results are final. Locked results need a reopen to change | M |
| FR-VER-010 | **Reopen** (COA only, justification required) creates a new revision. The previous Approved version stays official until the revision is approved (Section 14.4) | M |
| FR-VER-011 | Every action writes an audit entry (actor, time, before, after, reason, IP, user agent) | M |
| FR-VER-012 | Optimistic concurrency. If two COA members act at once, the second sees "already handled" and the current state | M |
| FR-VER-013 | No bulk approve | M |
| FR-VER-014 | Overall standings screen for COA with official and projected views and tie flags | M |
| FR-VER-015 | SLA alert when any queue item is older than the threshold (default 30 minutes). Alert goes to COA channels | M |
| FR-VER-016 | Champion certification view: final standings, per-category tables, audit summary, sign-off record | R2 |
| FR-VER-017 | Dual sign-off setting `require_second_approver` (default off) | S |
| FR-VER-018 | COA can attach a note visible to SSG and TVP on any result | M |

**Acceptance criteria**

```gherkin
Scenario: Approve starts the release timer
  Given a Submitted result for Basketball and release delay 120 minutes
  When a COA member approves at 14:05
  Then the result is Approved at 14:05
  And release_at equals 16:05
  And official standings include the result immediately for COA, TVP, SSG
  And the public page does not show it before 16:05

Scenario: Correction keeps history
  Given a Submitted result with ranks BC 1, CEAT 2, CEAS 3
  When COA swaps CEAT and CEAS with reason "Sheet photo shows CEAS second"
  Then a new version is saved as Approved with a corrected flag
  And the original submitted version stays readable
  And the audit log holds the diff and the reason

Scenario: Non-COA cannot verify
  Given a user with role tvp_staff
  When they POST to the approve endpoint or call the Filament approve action
  Then the server returns 403 and writes a denied-access audit entry
```

### 9.7 TVP panel (FR-TVP)

| ID | Requirement | Pri |
|---|---|---|
| FR-TVP-001 | Live feed of every submission and status change with badges: Submitted, Under review, Verified, Corrected after verification | M |
| FR-TVP-002 | Event result detail with a **Copy summary** button that produces caption-ready text (event, category, ranks, points if verified, status line) | M |
| FR-TVP-003 | A persistent banner on unverified results: "Unverified. Can change." | M |
| FR-TVP-004 | Filters by category, day and status | M |
| FR-TVP-005 | Read-only. No write endpoint is reachable from the TVP role except its own notification preferences and the posted marker | M |
| FR-TVP-006 | Overall projected standings view with a label that it includes unverified results | M |
| FR-TVP-007 | Posted marker: TVP flags an event "posted" with time and link. Visible to SSG and COA | S |
| FR-TVP-008 | Data export for pubmats (JSON) | S |

### 9.8 Public ranking page (FR-PUB)

| ID | Requirement | Pri |
|---|---|---|
| FR-PUB-001 | Shows overall standings per department: rank, points, gold, silver, bronze counts, events counted | M |
| FR-PUB-002 | Shows only results Approved and past `release_at`. Enforced when the snapshot is built, not in the browser | M |
| FR-PUB-003 | Shows "Last updated" in Asia/Manila time | M |
| FR-PUB-004 | Shows a list of recently released results (event, ranks, release time) | M |
| FR-PUB-005 | A corrected result shows a "Corrected" tag and time | M |
| FR-PUB-006 | Polls a small snapshot every 30 seconds with ETag. Pauses when the tab is hidden | M |
| FR-PUB-007 | Release delay is a setting (default 120 minutes) with per-event override (D7) | M |
| FR-PUB-008 | Per-category standings | R2 |
| FR-PUB-009 | Ties shown as ties with the tie-break explanation | M |
| FR-PUB-010 | Dark mode, WCAG 2.2 AA, readable white and yellow team colors (Section 18) | M |
| FR-PUB-011 | Share card meta tags (title, description, image) so links preview well in chat apps | M |
| FR-PUB-012 | No login, no personal data, no judge identities, no volunteer names | M |
| FR-PUB-013 | Works if the API is down by serving the last good snapshot from the web server | M |

### 9.9 JPG technical admin panel (FR-JPG)

| ID | Requirement | Pri |
|---|---|---|
| FR-JPG-001 | Manage staff users and roles | M |
| FR-JPG-002 | Reset volunteer passwords and judge PINs. A reset PIN is shown once | M |
| FR-JPG-003 | Health cards: queue depth, failed jobs, last release run time, release lag, Reverb connections, last backup time, disk free, PHP and app versions | M |
| FR-JPG-004 | Failed jobs list with retry | M |
| FR-JPG-005 | Read-only log viewer with level filter | R2 |
| FR-JPG-006 | Feature flags: notification channels on or off, rehearsal mode visibility, maintenance banner | M |
| FR-JPG-007 | System settings editor for values not owned by SSG (timeouts, thresholds) | M |
| FR-JPG-008 | No impersonation. Support uses password reset and a read-only "view as" screen if needed later. Reason: impersonation would let a developer act as COA, which breaks the audit meaning | M |
| FR-JPG-009 | Database and storage backup status, and a manual backup trigger | M |
| FR-JPG-010 | Pulse dashboard embedded or linked for performance and Reverb metrics | R2 |

### 9.10 Notifications (FR-NTF)

Detail in Section 15.

| ID | Requirement | Pri |
|---|---|---|
| FR-NTF-001 | Events: result submitted, result rejected, result approved, result corrected, forfeit reported, judge locked, round tabulated, public release done, schedule changed, SLA breach | M |
| FR-NTF-002 | Routing per role (Section 15.2) | M |
| FR-NTF-003 | In-app realtime through Reverb and Filament notifications in all four panels | M |
| FR-NTF-004 | Web push to PWAs, COA and TVP | R2 |
| FR-NTF-005 | Telegram bot posting into a group chat | R2 |
| FR-NTF-006 | Messenger group posting | S (likely blocked, Section 15.5) |
| FR-NTF-007 | Email | S |
| FR-NTF-008 | Per-user channel preferences, with COA SLA alerts not mutable | R2 |
| FR-NTF-009 | Delivery log with channel, status, attempts and error | M |
| FR-NTF-010 | Fallback order when a channel fails (Section 15.4) | M |
| FR-NTF-011 | Notification storms are collapsed: more than 5 events in 30 seconds to one channel become a digest line | R2 |
| FR-NTF-012 | Rehearsal editions never post to real external groups | M |

### 9.11 Reports and exports (FR-RPT)

| ID | Requirement | Pri |
|---|---|---|
| FR-RPT-001 | Official results PDF: standings, per-event results with verification stamps | R2 |
| FR-RPT-002 | Standings Excel workbook | R2 |
| FR-RPT-003 | Per-event result sheet PDF | R2 |
| FR-RPT-004 | Audit log export (CSV) | R2 |
| FR-RPT-005 | Champion certification page (Section 9.6, FR-VER-016) | R2 |
| FR-RPT-006 | Backup copy of all score-sheet photos as a zip per day | R2 |

### 9.12 Settings, rehearsal and misc (FR-SET)

| ID | Requirement | Pri |
|---|---|---|
| FR-SET-001 | Edition name and dates editable by SSG (D17) | M |
| FR-SET-002 | Release delay default (120) and per-event override | M |
| FR-SET-003 | Tie-break rule list editor with drag ordering | M |
| FR-SET-004 | Rehearsal edition: a copy of events and entries with fake accounts. Results never reach the public page and never post to real groups | M |
| FR-SET-005 | `uss:rehearsal:reset` command wipes rehearsal results and restarts the scenario | M |
| FR-SET-006 | Time zone Asia/Manila. Storage in UTC | M |
| FR-SET-007 | Privacy notice text editable by SSG and shown on volunteer and judge first login | M |
| FR-SET-008 | Seed data: departments, categories, venues, sample events from the reference schedules (Appendix A) | M |
| FR-SET-009 | English UI. Filipino labels are not planned (OI-22) | M |

### 9.13 Audit (FR-AUD)

| ID | Requirement | Pri |
|---|---|---|
| FR-AUD-001 | Append-only audit table. Application code has no update or delete path. The database user for the app has no UPDATE or DELETE grant on it where hosting allows | M |
| FR-AUD-002 | Fields: id, edition, actor type and id, action, subject type and id, before, after, reason, ip, user agent, created at | M |
| FR-AUD-003 | Hash chain: each row stores a hash of its content plus the previous row's hash. A nightly check command verifies the chain | S |
| FR-AUD-004 | Filterable audit viewer for COA and JPG, export for COA | M for viewer, R2 for export |
| FR-AUD-005 | Audit entries are written inside the same transaction as the change they describe | M |

---

## 10. Non-functional requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-PERF-001 | Performance | Volunteer and judge PWA first load under 150 KB gzip JavaScript for the first route. Interactive in under 4 s on a mid-range Android phone on 4G |
| NFR-PERF-002 | Performance | API p95 under 300 ms for result submission (excluding photo upload) at the peak in Section 27 |
| NFR-PERF-003 | Performance | Photo upload target 300 to 500 KB each after client resize. At 1 Mbps that is about 4 s per photo |
| NFR-PERF-004 | Performance | Filament panel page p95 under 1.5 s at 30 concurrent staff users |
| NFR-PERF-005 | Performance | Public page initial transfer under 60 KB gzip. Snapshot payload under 8 KB gzip |
| NFR-PERF-006 | Performance | Realtime event delivered to staff panels in under 2 s at p95 |
| NFR-AVAIL-001 | Availability | 99.5% during scheduled event hours (about 29 minutes of downtime allowed over 96 hours) |
| NFR-AVAIL-002 | Availability | Public page serves the last good snapshot if PHP or the database is down |
| NFR-BACK-001 | Recovery | Database backup every 15 minutes during event hours and nightly full backup. RPO 15 minutes |
| NFR-BACK-002 | Recovery | RTO 30 minutes. A restore is rehearsed before the freeze and the time is recorded |
| NFR-BACK-003 | Recovery | Score-sheet photos copied off the server daily to a second location (Section 27.7) |
| NFR-OFF-001 | Offline | Queue holds at least 200 items with up to 3 photos each |
| NFR-OFF-002 | Offline | Treat iOS storage as 50 MB for planning. One source reports a 50 MB cap and a 7-day eviction rule, another reports about 1 GB and no 7-day rule for installed PWAs. Keep the app shell under 5 MB, warn the user at 40 MB of queued data, and sync on every foreground event |
| NFR-OFF-003 | Offline | Background Sync is not supported on Safari or Firefox (caniuse reports 76.66% global support, Chrome and Edge yes). Sync therefore runs on app open, on the `online` event and on a visible timer. Background Sync is an enhancement for Chromium only |
| NFR-SEC-001 | Security | See Section 25 |
| NFR-PRIV-001 | Privacy | See Section 26 |
| NFR-A11Y-001 | Accessibility | WCAG 2.2 AA for the public page and both PWAs. Contrast at least 4.5 to 1 for text and 3 to 1 for UI components |
| NFR-A11Y-002 | Accessibility | Reduced motion respected. Touch targets at least 44 px in PWAs |
| NFR-BRW-001 | Compatibility | Latest two major versions of Chrome, Edge, Firefox and Safari. iOS 16.4 or newer for web push on installed PWAs |
| NFR-OBS-001 | Observability | Structured logs, Laravel Pulse (R2), Sentry error tracking, an external uptime check on the public page and the API health route |
| NFR-MAINT-001 | Maintainability | PHPStan level `max` (level 10) via Larastan on all code in `app/` |
| NFR-MAINT-002 | Maintainability | Pest architecture tests enforce feature isolation. CI fails on violations |
| NFR-MAINT-003 | Maintainability | Line coverage target 90% for `Scoring` and `Verification` features, 70% elsewhere |
| NFR-TIME-001 | Localization | All timestamps stored in UTC and displayed in Asia/Manila |
| NFR-RET-001 | Retention | Score-sheet photos and audit rows are kept until the edition is archived. Duration is OI-25 |

---

## 11. Roles, permissions and access matrix

### 11.1 Resolved contradictions

| Item | Source A | Source B | Resolution used in this PRD |
|---|---|---|---|
| Who sees overall standings with unverified totals | Information file: "only COA and TVP can see" | Interview answer: "TVP can see all unverified and verified scores, same as SSG" | JPG, SSG, COA and TVP see the projected view, labeled. Volunteers, judges and the public do not. **ASSUMED, confirm as OI-16** |
| Who can verify | Information file: COA verifies | Interview: COA is the only verifier | COA only. Enforced server-side (Section 11.3) |
| Panel count | Information file guessed 4 | Interview confirmed 4 Filament panels + 2 PWAs + 1 public page | D1 |

### 11.2 Matrix by resource and action

Legend: C create, R read, U update, D delete (soft), X execute a named action, `-` none. "own" means only records assigned to or created by the actor.

| Resource and action | JPG | SSG | COA | TVP | Volunteer | Judge | Public |
|---|---|---|---|---|---|---|---|
| Staff users (CRUD) | CRUD | - | - | - | - | - | - |
| Volunteer accounts | CRUD | CRUD | R | - | own R | - | - |
| Judge records | R | CRUD | R | - | - | own R | - |
| Judge PIN (generate, reset) | X | X | - | - | - | - | - |
| Judge PIN (view) | - (shown once) | - (shown once) | - | - | - | - | - |
| Edition and settings | CRU | CRU | R | R | - | - | active name only |
| Release delay setting | U | U | R | R | - | - | - |
| Tie-break rule list | R | CRUD | R | R | - | - | - |
| Departments, categories, venues | CRUD | CRUD | R | R | R | R | R (departments only) |
| Events, sessions, entries | CRU (support, audited) | CRUD (until a result is Approved) | R | R | own R | own R | - |
| Points tables | R | CRU (until Approved) | R | R | own R | - | - |
| Volunteer assignments | R | CRUD | R | R | own R | - | - |
| Judging setup, criteria | R | CRUD (until a round is locked) | R | R | - | own R | - |
| Result draft or version (create, edit) | - | - | correct only | - | C, U own assigned (inside edit window) | - | - |
| Result versions (read) | R | R | R | R | own R | - | - |
| Verify actions: approve, reject, correct, lock, reopen | - | - | X | - | - | - | - |
| Forfeit report | - | X (report) | X (official) | - | X (report) | - | - |
| Judge scores | R | R | R, plus U via FR-JDG-016 | R (ASSUMED, OI-20) | - | own CRU until lock | - |
| Judge unlock | - | request | X | - | - | - | - |
| Standings, official | R | R | R | R | - | - | R (released only) |
| Standings, projected | R | R | R | R | - | - | - |
| Public snapshot (released data) | R | R | R | R | R | R | R |
| TVP posted marker | R | R | R | CRU | - | - | - |
| Audit log | R | R | R, export | - | - | - | - |
| Reports and exports | - | R | R | R (standings) | - | - | - |
| Rehearsal edition | CRUD | CRUD | R | R | - | - | - |
| System health, jobs, logs | R, X | - | - | - | - | - | - |
| Notification preferences | own | own | own (SLA alerts fixed) | own | own | - | - |

JPG is read-only on scoring data and has write access only to support data. **ASSUMED**: developers may read pre-release scores because they operate the system. If SSG or COA object, the alternative is to hide result detail from JPG and give JPG only counts.

### 11.3 Enforcement design

1. **Four Filament panels** in one Laravel app, each with its own provider and path: `/jpg`, `/ssg`, `/coa`, `/tvp`. Each provider sets a unique `id`, `path`, shared `authGuard('web')` and discovers only its own resources with `discoverResources(in: ..., for: ...)`. These methods exist in Filament 5 source (`HasComponents`: `resources()`, `discoverResources(string $in, string $for)`). Panel entry is blocked by `canAccessPanel(Panel $panel)` on the user model, which checks role against `$panel->getId()`. The Filament docs show this pattern with a conditional on the panel id.
2. **Model policies** for every model. Filament resources call policies. API controllers call the same policies through `authorize`.
3. **Action classes re-check the actor.** Each privileged Action (`ApproveResultAction`, `RejectResultAction`, `CorrectResultAction`, `ReopenResultAction`, `LockEventAction`) calls `Gate::forUser($actor)->authorize(...)` inside `execute()`. A TVP user who forges a Livewire call or an API call is refused even if the UI hid the button.
4. **API abilities.** PWA tokens carry abilities (`volunteer`, `judge:event:{id}`). Verification endpoints are not routed for these tokens at all. They live under a COA-only route group that requires a session-authenticated COA user.
5. **Access matrix test.** One Pest dataset generated from the table in 11.2 runs every role against every protected action and asserts allow or deny. A change to the matrix without a test change fails CI.
6. **Denied attempts are logged** to the audit table with actor, route and result.
7. **Judge isolation.** Judge API resources are built by explicit allow-list serializers. They never serialize relations that can reach other judges.

---

## 12. Scoring rules and calculation specification

### 12.1 Concepts

| Term | Meaning |
|---|---|
| Event | A competition that earns points (for example Basketball). One event can have many sessions |
| Session | A scheduled occurrence (date, time, venue). Round 1 on Day 1 is one session |
| Entry | A competing unit in an event. Default one per department. Belongs to exactly one department |
| Round | A stage inside an event (for example Debate Round 1). Round results are stored and shown. They have no weight in standings |
| Result version | An immutable snapshot of the final ranking and statuses for an event, with state (Section 14) |
| Final ranking | The ranks per entry in the Approved result version. The only input to standings |
| Points table | Per event: rank to points |
| Standings | Per department: sum of points from Approved final rankings |

### 12.2 Rank-based events

1. The volunteer enters a rank for each entry (1 to n) with allowed ties and optional raw scores.
2. Entries with status `forfeit`, `disqualified` or `no_show` get no rank and 0 points (12.4).
3. Points come from the event's points table (12.3).
4. Raw scores never decide points. They are stored for display and for COA review.

### 12.3 Points assignment (single rank, no ties)

`points = table[rank]` where the table row exists, otherwise 0. If an event has more entries than table rows, the extra ranks score 0. SSG sets the table (D13). **No default point values are defined in this PRD.**

### 12.4 Forfeit, disqualification and no show

| Status | Who can set | Effect |
|---|---|---|
| `forfeit` | Volunteer reports, COA confirms in the result | 0 points. Ranked after all competing entries |
| `disqualified` | COA only (reason required) | 0 points. Ranked after all competing entries |
| `no_show` | SSG reports, COA confirms | 0 points. Treated as forfeit |

**ASSUMED, OI-06:** the remaining competing entries are ranked contiguously from 1, so no gap appears. Example in a 5-entry event where one entry forfeits: the 4 competing entries take ranks 1 to 4 and score points from the table rows 1 to 4. The forfeiting entry scores 0 even though row 5 may be positive. The alternative policy `keep_rank` leaves the rank empty and is available as an event setting.

### 12.5 Ties inside an event

Policy per event, default `average` (ASSUMED, OI-05).

| Policy | Rule | Example (illustrative table 10, 8, 6, 4, 2) |
|---|---|---|
| `average` | Tied entries share the mean of the points of the ranks they occupy. The next rank is skipped | Two entries tie for 2nd. They occupy ranks 2 and 3. Each gets (8 + 6) / 2 = 7. Next entry is 4th and gets 4 |
| `share_higher` | Tied entries each get the points of the best rank they occupy | Two tied for 2nd each get 8. Next is 4th and gets 4 |
| `share_lower` | Tied entries each get the points of the worst rank they occupy | Two tied for 2nd each get 6. Next is 4th and gets 4 |

Fractions are stored as decimals with one decimal place.

### 12.6 Rounds

- Each round stores its own result entries (rank or score).
- Round results appear in the volunteer app, COA queue and TVP feed for context.
- Round results never change standings (D12).
- Some events derive the final ranking from rounds. A per-event **round combination rule** says how: `last_round_only`, `sum_of_round_scores`, `weighted_rounds`. This does not contradict D12 because it still produces one final ranking per event. **OI-29** asks SSG which events need it. Default: the volunteer or the tabulation enters the final ranking directly, and rounds are informational.

### 12.7 Round-robin events (R2)

| Step | Rule |
|---|---|
| Matches | Each pairing is a match with a score for each side |
| League points | Win W, draw D, loss L. Values are event settings (ASSUMED 3, 1, 0, OI-03) |
| Table order | League points, then the in-event tie-breakers in the configured order: head-to-head, score difference, scores for |
| Final ranks | Table order becomes the final ranking, with the tie policy applied if still tied |
| Standings effect | Only after COA approves the final ranking |

### 12.8 Rubric events

See Section 13 for the formulas. The tabulated result produces a ranking per entry, then Sections 12.3 to 12.5 apply.

### 12.9 Overall standings

| Step | Rule |
|---|---|
| Input | Approved result versions (official view) or Approved plus Submitted (projected view) |
| Per department | Sum of points from all entries of that department in all counted events |
| Medal counts | Gold = entries ranked 1, silver = 2, bronze = 3 (shared ranks count for the shared rank number) |
| Ordering | Total points, then the tie-break rules in order |

**Tie-break rule types** (SSG orders the list, D14):

| Rule | Behavior |
|---|---|
| `total_points` | Higher total first. Always first in the list |
| `gold_count` | More gold first |
| `silver_count` | More silver first |
| `bronze_count` | More bronze first |
| `event_rank:{event}` | Better rank in a named event first |
| `category_points:{category}` | More points in a named category first |
| `fewer_forfeits` | Fewer forfeit or disqualified entries first |
| `manual` | COA decides. Stored decision with reason |

If every rule is exhausted and a tie remains, the department rows show "Tied" and COA must record a manual decision before the champion certification.

### 12.10 Determinism and recalculation

- Standings are never edited. They are recomputed from result versions by one pure function `ComputeStandings(edition, view)`.
- The function takes the set of counted versions, the points tables, the policies and the rule list, and returns rows. It has no clock and no random input.
- Recompute runs after each approval, correction, reopen and lock inside the same transaction as the state change. A nightly command recomputes and compares with the stored snapshot. A mismatch alerts JPG.
- Idempotent: running recompute twice yields the same rows and the same snapshot hash.

### 12.11 Corrections after publication

| Situation | Behavior |
|---|---|
| COA corrects a result before release | The new version replaces it. The public page never saw the old one |
| COA corrects or reopens after release | The new Approved version becomes official. The public snapshot changes at the next release run, with a **Corrected** tag, the correction time and the previous rank shown as a small note for 24 hours. History stays in the audit log. Public numbers never change silently |
| Reopen not yet re-approved | The previous Approved version stays official and public. The event shows "Under review" to staff only |

### 12.12 Worked examples (illustrative numbers, not official points)

Assume an illustrative table: rank 1 = 10, 2 = 8, 3 = 6, 4 = 4, 5 = 2.

**Example A. Clean basketball final ranking**

| Entry | Rank | Points |
|---|---|---|
| BC | 1 | 10 |
| CEAT | 2 | 8 |
| CEAS | 3 | 6 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

**Example B. Tie for 2nd (policy `average`)**

| Entry | Rank | Points |
|---|---|---|
| CEAT | 1 | 10 |
| BC | 2 (tied) | 7 |
| CEAS | 2 (tied) | 7 |
| SHS | 4 | 4 |
| CHS | 5 | 2 |

**Example C. CHS forfeits (assumed contiguous ranking)**

| Entry | Status | Rank | Points |
|---|---|---|---|
| BC | competing | 1 | 10 |
| CEAT | competing | 2 | 8 |
| CEAS | competing | 3 | 6 |
| SHS | competing | 4 | 4 |
| CHS | forfeit | none | 0 |

**Example D. Overall standings after three events (A, B, C above)**

| Department | A | B | C | Total | Rank |
|---|---|---|---|---|---|
| BC | 10 | 7 | 10 | 27 | 1 |
| CEAT | 8 | 10 | 8 | 26 | 2 |
| CEAS | 6 | 7 | 6 | 19 | 3 |
| SHS | 4 | 4 | 4 | 12 | 4 |
| CHS | 2 | 2 | 0 | 4 | 5 |

**Example E. Tie-break across the list `total_points`, `gold_count`, `event_rank:Basketball`**

Two departments both total 27. Department X has 2 golds and Y has 1. Rule 2 (`gold_count`) ranks X above Y. If both had 2 golds, rule 3 compares their Basketball ranks.

**Example F. Correction after release**

BC and CEAT were published as 1st and 2nd in a 10 and 8 table. COA finds the sheet photo shows CEAT first. COA reopens, corrects, approves. BC loses 2 points and CEAT gains 2. The next release run shows both rows changed, the **Corrected** tag on the event and the previous ranks as a note. The audit log holds the reopen justification and the diff.

---

## 13. Judging specification

### 13.1 Model

| Element | Rule |
|---|---|
| Judging setup | One per judged event. Auto-created |
| Judge | Identity with handle, name, optional affiliation. Not a login account |
| Assignment | Judge to event (and optionally to rounds) |
| PIN | 6 random digits, per judge per event. Hashed at rest. Shown once at creation or reset |
| Criteria | Name, weight, scale min, max, step. Weights total 100 |
| Round | A judging stage with its own entry order and optional criteria override |
| Score | Judge, round, entry, criterion, value |
| Lock | Judge locks per round. Locked scores are immutable until COA unlock |

### 13.2 Combine methods

All methods end in one ranking per round.

| Method | Formula | Status |
|---|---|---|
| `average` | For each entry and criterion take the mean across judges. Weighted total = sum(mean x weight / scale max). Rank by total, higher first | MVP default, still TBD by SSG |
| `trimmed_mean` | Like `average` but drop the highest and lowest judge value per entry and criterion when judges are 5 or more | R2, TBD |
| `rank_sum` | Each judge ranks entries by their own weighted total. The entry with the lowest sum of ranks wins. Ties broken by higher mean total, then by COA decision | R2, TBD |

**Do not choose for SSG.** Every judged event shows "Method: not set" until SSG picks one. The PRD only requires that the engine supports all three.

### 13.3 Blind judging rules

1. A judge token can read the judge's own scores and the round's entry list. Nothing else.
2. Staff views (SSG, COA, TVP) show scores per judge handle. This follows D8. OI-20 asks whether COA wants handles shown next to scores. If not, a setting can mask handles in COA and TVP views.
3. Judges are never shown ranks or totals before they lock, and never other judges' data after they lock.

### 13.4 Lock and unlock

| Step | Rule |
|---|---|
| Lock | Judge taps Lock and submit on a review screen. The server rejects later edits |
| Unlock | COA only, reason required, audit entry, judge notified. SSG can file an unlock request (OI-27) |
| Missing judge | COA can enter that judge's scores from the paper tally with photo and reason (FR-JDG-016) |

### 13.5 Tabulation flow

1. Count locked judges for the round. When all assigned judges are locked, run the method.
2. Store a tabulation record with inputs hash and outputs.
3. Create a result version in Submitted state for COA.
4. COA verifies the same way as any other result.

### 13.6 Hiyas and multi-stage contests (R2, OI-02)

Hiyas ng NDDU is a pageant with several segments. Last year's FLORA schedule shows Hiyas Closed-Door Interview (Day 1), Hiyas Talent Show (Day 2) and Hiyas Coronation Night (Day 4). Rules are unknown. The generic model:

| Element | Rule |
|---|---|
| Contest | One event with category Hiyas |
| Stage | Ordered stages (interview, talent, production, Q and A, and so on) |
| Stage weight | Percent of the final score. Weights total 100 |
| Criteria per stage | Own criteria and weights |
| Cut | Optional: top N advance to the next stage |
| Final score | Weighted sum of stage scores for finalists |
| Titles | Rank to title mapping (for example 1st = Hiyas ng NDDU) |
| Points to departments | Contestant belongs to a department. Points per title come from the event points table |

Open: whether contestants are tracked per person, how many per department, and whether special awards carry points. These need SSG answers. Until then Hiyas is configured as one rubric event with one stage.

### 13.7 Edge cases

| Case | Behavior |
|---|---|
| Judge loses connection mid-score | Draft stays local, resumes |
| Judge locks, then notices a mistake | Needs COA unlock |
| A judge never shows up | SSG removes them from the assignment. The tabulation uses the remaining judges. The audit log records the change. Allowed only before the round opens |
| Even number of judges and rank-sum tie | Fall back to higher mean total, then COA decision |
| Score outside range | Rejected at entry and at server |
| Entry added late | SSG adds the entry before the round opens. After that COA must reopen |

---

## 14. Verification state machine and audit specification

### 14.1 States of a result version

| State | Meaning | Editable by |
|---|---|---|
| Draft | Volunteer is composing. Exists on the device and, once synced, on the server | Volunteer |
| Submitted | In the COA queue | Nobody (COA acts on it) |
| Under review | A COA member opened it. Claim expires in 10 minutes | COA claimant |
| Rejected | Sent back with a reason | Nobody until the volunteer starts a new version |
| Approved | Counts in official standings. May carry a `corrected` flag, shown as "Corrected and approved" | Nobody |
| Locked | Final. Counts in standings | Nobody until a reopen |
| Reopened | A revision opened by COA with a justification. Previous Approved or Locked version stays official | COA |
| Superseded | History state. Replaced by a newer Approved version | Nobody |
| Discarded | History state. A reopen that COA cancelled | Nobody |

Superseded and Discarded are intentional history states, not dead ends. Each version row is immutable once it leaves Draft.

### 14.2 Diagram

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Submitted: volunteer submits or judging tabulation completes
    Submitted --> UnderReview: COA opens
    UnderReview --> Submitted: claim expires or COA releases
    UnderReview --> Approved: COA approves
    UnderReview --> Approved: COA corrects and approves
    Submitted --> Rejected: COA rejects
    UnderReview --> Rejected: COA rejects
    Rejected --> Draft: volunteer starts a new version
    Approved --> Locked: COA locks the event
    Approved --> Reopened: COA reopens with justification
    Locked --> Reopened: COA reopens with justification
    Reopened --> Approved: COA approves the revision
    Reopened --> Discarded: COA cancels the reopen
    Approved --> Superseded: a newer version is approved
    Locked --> Superseded: a newer version is approved
```

### 14.3 Transition table

| # | From | To | Actor | Guard | Side effects |
|---|---|---|---|---|---|
| T1 | Draft | Submitted | Volunteer, or system for judging | Validation passes. Event is scored. No newer version exists | Audit, notify SSG, COA, TVP |
| T2 | Submitted | Under review | COA member | Not claimed by another member | Claim timer starts, audit |
| T3 | Under review | Submitted | COA claimant or timer | Claim expired or released | Audit |
| T4 | Under review | Approved | COA member | Claimant, or anyone after expiry | Compute `release_at`, recompute standings, audit, notify |
| T5 | Under review | Approved (corrected) | COA member | Reason at least 10 characters, diff saved | New version row with `corrected = true`, old version to Superseded, recompute, audit, notify volunteer |
| T6 | Submitted or Under review | Rejected | COA member | Reason at least 10 characters | Notify volunteer, audit |
| T7 | Rejected | Draft | Volunteer | Assigned to the event | New version number, audit |
| T8 | Approved | Locked | COA member | All rounds and the final ranking approved | Audit, notify |
| T9 | Approved or Locked | Reopened | COA member | Justification at least 20 characters | New revision row, event marked "under review" for staff, audit |
| T10 | Reopened | Approved | COA member | Revision valid | Old official version to Superseded, recompute, audit, **Corrected** tag on next public release |
| T11 | Reopened | Discarded | COA member | Reason | Event returns to its previous state, audit |
| T12 | Approved or Locked | Superseded | System | A newer version reached Approved | None beyond T10 |

Every transition has an actor. A state with no outgoing transition is only Superseded or Discarded, both history states.

### 14.4 Versioning

- `result_versions` holds one row per version with a monotonically increasing `version_number` per event.
- `events.official_version_id` points to the single version used by standings. T4, T5 and T10 update it inside the transaction.
- `release_at` lives on the version. The public page shows the version that was official at the time of the last release run.
- Optimistic concurrency: every mutating call carries `expected_version_number`. A mismatch returns 409.

### 14.5 Audit specification

| Field | Type | Note |
|---|---|---|
| id | bigint | Auto-increment |
| edition_id | FK | Scope |
| occurred_at | datetime UTC | Server time |
| actor_type, actor_id | string, bigint | User, judge, system |
| action | string | For example `result.approved`, `result.corrected`, `judge.unlocked`, `auth.denied` |
| subject_type, subject_id | string, bigint | Result version, event, judge, setting |
| before, after | JSON | Changed fields only |
| reason | text, nullable | Required for reject, correct, reopen, unlock, disqualify |
| ip, user_agent | string | For staff and token requests |
| prev_hash, hash | char(64) | Stretch (S-6). SHA-256 of `prev_hash` + canonical JSON of the row |

Rules:
1. Rows are inserted in the same database transaction as the change.
2. The application has no code path that updates or deletes audit rows.
3. Where the host allows separate database users, the app user gets INSERT and SELECT only on the audit table.
4. Nightly `uss:audit:verify` walks the hash chain when S-6 is enabled and alerts JPG on a break.
5. COA can export the audit log for a date range as CSV (R2).

---

## 15. Notification specification

### 15.1 Events and recipients

| Event | SSG | COA | TVP | Volunteer (owner) | Judge | JPG |
|---|---|---|---|---|---|---|
| Result submitted | Yes | Yes | Yes | Confirmation | - | - |
| Result under review | - | Yes (claimant shown) | Yes | Yes | - | - |
| Result approved | Yes | Yes | Yes | Yes | - | - |
| Result corrected | Yes | Yes | Yes | Yes (with diff summary) | - | - |
| Result rejected | Yes | Yes | Yes | Yes (with reason) | - | - |
| Forfeit reported | Yes | Yes | Yes | Confirmation | - | - |
| Judge locked a round | Yes | Yes | Yes | - | Confirmation | - |
| Round tabulated | Yes | Yes | Yes | - | - | - |
| Judge unlocked | Yes | Yes | - | - | Yes | - |
| Public release done | Yes | Yes | Yes | - | - | - |
| Schedule changed | Yes | Yes | Yes | Assigned volunteers | Assigned judges | - |
| Queue age over threshold | Yes | Yes (cannot mute) | - | - | - | - |
| Release lag over 5 minutes | - | - | - | - | - | Yes |
| Failed jobs over threshold | - | - | - | - | - | Yes |

### 15.2 Channels compared

| Channel | MVP? | Cost | Setup difficulty | Failure modes | Notes |
|---|---|---|---|---|---|
| In-app realtime (Laravel Reverb 1.12.0) | MVP | Free | Low to medium | Server restart drops sockets. Needs a long-running process and open-file limits. Over 1,000 connections needs `ext-uv`. Staff and volunteer connections total about 120, so the default event loop is enough | Filament has built-in broadcast notification support through Laravel Echo (docs: install a websocket integration, enable the `broadcasting.echo` section in `config/filament.php`, add `VITE_*` env values) |
| Filament database notifications | MVP | Free | Low | Polling delay | Safe fallback when sockets fail |
| Web push (webpush channel 13.0.1 + minishlink/web-push 11.0.0) | R2 | Free | Medium | iOS needs iOS 16.4 or newer and an installed PWA. Not available in the EU on iOS 17.4 and newer (outside our users). Apple rejects requests with a missing or invalid `VAPID_SUBJECT` | Needs PHP extensions curl, mbstring, openssl, optional gmp or bcmath |
| Telegram bot (channel 8.0.0, Bot API 10.3) | R2 | Free | Low | Group limit 20 messages per minute. About 1 message per second per chat. 429 responses carry a retry hint. Bot must be added to the group by a member | Group chat id is a negative number. Privacy mode does not block bot sends |
| Messenger | S | Free API, effort high | High | Official overview says a person must start the conversation. The overview describes one-to-one messaging between a Page and a person and does not describe posting into group chats. Business verification is needed if people without an app role use it | Treat group posting as unavailable until proven (Section 15.5) |
| Email | S | Depends on the provider (not verified, OI-31) | Low | Spam folders, delays | Used for password resets only if ever enabled |

### 15.3 Payload

All channels derive from one notification object.

| Field | Example |
|---|---|
| type | `result.approved` |
| edition | `2026-intramurals` |
| event | `Basketball` |
| category | `Sports` |
| status | `Verified` |
| summary | `Basketball final ranking verified. 1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS` |
| url | Deep link to the panel page or PWA screen |
| occurred_at | ISO 8601 with offset +08:00 |

Web push payload stays under about 4 KB. Telegram text stays under the 4,096 character message limit (a long-standing Bot API limit, not re-read in this research pass, so check before build).

Telegram template:

```
[VERIFIED] Basketball (Sports)
1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS
Verified by COA at 14:05. Public release at 16:05.
```

### 15.4 Retry, rate limits and fallback

| Rule | Value |
|---|---|
| Broadcast and push jobs | `tries` 3, backoff 5 s then 15 s, queued with the after-commit option so nothing sends before the transaction commits |
| Telegram | Max 15 messages per minute per group (under the 20 limit). Respect `retry_after`. A queue rate limiter holds the rest |
| Web push | Expired subscriptions (404 or 410) are removed automatically by the channel package |
| Digest | More than 5 events to one channel in 30 seconds become one digest line (R2) |
| Fallback order for staff | Reverb socket, then Filament database notification polling, then Telegram, then email |
| Fallback order for volunteers | Reverb socket while the app is open, then web push (R2), then the app's own status polling every 60 seconds |
| Delivery log | One row per channel attempt with status and error |
| Rehearsal | Notifications from rehearsal editions never use real Telegram groups or push endpoints |

### 15.5 Messenger and Telegram: findings and recommendation

| Question | Finding | Source quality |
|---|---|---|
| Can a Telegram bot post into a group | Yes, if added to the group. Limits above | Official Bot FAQ |
| Can a Messenger Page bot post into an existing group chat | The Messenger Platform overview does not describe it. It says a person must initiate the conversation, and the standard window is 24 hours with the Human Agent tag extending to 7 days. One search result (an older news article title) mentions bots in groups, but it predates the current platform | Official overview, not conclusive for groups. I could not confirm group posting |
| Recommendation | Use Telegram for group posts. Keep Messenger as Stretch with no commitment | Needs a team decision (OI-12) |

**Challenge:** if SSG, COA and TVP use a Messenger group today, adopting Telegram means all three orgs must move to one Telegram group. That is a people change, not a code change. The system works without any chat app because in-app notifications and the TVP feed are the core path.

---

## 16. Public page specification

### 16.1 Purpose and rules

Show verified department standings to anyone, after the release delay, with no login and no sensitive data.

| Rule | Detail |
|---|---|
| R1 | Only data from Approved versions with `release_at` in the past |
| R2 | The snapshot is built on the server. The browser never receives unreleased data, even hidden |
| R3 | No volunteer names, judge handles, photos or audit data |
| R4 | The release delay default is 120 minutes and SSG can change it (global and per event) |
| R5 | TVP always has the earlier view (staff panel) |

### 16.2 Release process

1. A scheduler entry runs `uss:release-due` every minute (`withoutOverlapping`).
2. It finds Approved official versions with `release_at <= now` and no `published_at`.
3. In one transaction it marks them published and recomputes the **official released** standings from published versions only.
4. It writes `standings.json` to storage with a temp file and atomic rename, then updates a version counter.
5. Nginx serves the file directly.
6. Failure handling: the command is idempotent. If it fails it runs again the next minute. If release lag passes 5 minutes, JPG gets an alert.

Why a scheduled command and not a delayed queue job: the queue docs note delayed dispatch is supported, but a two-hour delay held in the database queue is fragile across restarts and cache loss. A timestamp plus a minute scheduler is simpler and recoverable.

### 16.3 Snapshot content (target under 8 KB gzip)

| Field | Content |
|---|---|
| `edition` | Name, year |
| `updated_at` | ISO 8601 +08:00 |
| `version` | Integer counter, used as ETag |
| `standings[]` | `rank`, `department` (code, name, team name, color tokens), `points`, `gold`, `silver`, `bronze`, `events_counted`, `tied` flag |
| `recent[]` | Last 20 released results: `event`, `category`, `ranks[]`, `released_at`, `corrected` flag, `previous_ranks[]` when corrected within 24 hours |
| `categories[]` | R2 per-category standings |
| `notes[]` | Tie explanations or correction notices |

### 16.4 Caching and spike control

| Layer | Setting |
|---|---|
| Browser | Poll every 30 s with `If-None-Match`. A 304 costs almost nothing. Pause when the tab is hidden |
| Nginx | Serve `standings.json` from disk with `Cache-Control: public, max-age=15, stale-while-revalidate=60` and ETag. The PHP app is not involved |
| Static assets | Hashed filenames with a one-year cache |
| Optional CDN | A free CDN in front, if NDDU IT allows DNS changes (OI-26). Not required |
| Fallback | If PHP or the database is down, Nginx still serves the last file |

The load arithmetic is in Section 27.2.

### 16.5 Screens and states

| State | Display |
|---|---|
| Before the first release | "Standings will appear after the first verified result is released" |
| Normal | Five department cards ordered by rank, a recent results list, a last updated line |
| Tie | Cards show "Tied" with a short explanation |
| Corrected | Tag "Corrected 15:20" on the event and a note about the previous ranks |
| Offline browser | Banner "You are offline. Showing last update 15:20" |
| Fetch error | Keep the last data, show a small error line, retry with backoff |
| Archived edition | Final standings with a "Final" badge |

### 16.6 Layout and sharing

- Mobile first, single column under 640 px.
- Team colors only on small badges and bars, never as text on white without the accessible variant (Section 18.3).
- Open Graph title, description and a static image so chat apps preview the link.
- No analytics scripts. If SSG wants counts, use server access logs only.

---

## 17. Information architecture and screen inventory

### 17.1 URL map

| Surface | Path on one domain (example `uss.nddu.edu.ph`, OI-26) |
|---|---|
| JPG panel | `/jpg` |
| SSG panel | `/ssg` |
| COA panel | `/coa` |
| TVP panel | `/tvp` |
| Volunteer PWA | `/volunteer` |
| Judge PWA | `/judge` |
| Public page | `/` (root) |
| API | `/api/v1` |
| Realtime | `/app` over WSS, proxied to Reverb (default Reverb port 8080 behind Nginx) |

One domain removes CORS problems and lets cookie sessions and tokens coexist.

### 17.2 Screen inventory

| ID | Surface | Screen | Roles | Pri |
|---|---|---|---|---|
| SC-JPG-01 | JPG | Dashboard with health cards | JPG | M |
| SC-JPG-02 | JPG | Users and roles | JPG | M |
| SC-JPG-03 | JPG | Volunteer and judge reset tools | JPG | M |
| SC-JPG-04 | JPG | Failed jobs | JPG | M |
| SC-JPG-05 | JPG | Settings and feature flags | JPG | M |
| SC-SSG-01 | SSG | Dashboard (today, awaiting results, queue size) | SSG | M |
| SC-SSG-02 | SSG | Edition settings and release delay | SSG | M |
| SC-SSG-03 | SSG | Departments, categories, venues | SSG | M |
| SC-SSG-04 | SSG | Events list and event form (format, points, entries) | SSG | M |
| SC-SSG-05 | SSG | Sessions calendar and reschedule | SSG | M |
| SC-SSG-06 | SSG | Volunteer accounts and assignments | SSG | M |
| SC-SSG-07 | SSG | Judging setup (judges, PINs, criteria, method) | SSG | M |
| SC-SSG-08 | SSG | Tie-break rule list | SSG | M |
| SC-SSG-09 | SSG | All results monitor | SSG | M |
| SC-SSG-10 | SSG | Rehearsal editions | SSG | M |
| SC-SSG-11 | SSG | CSV import preview | SSG | R2 |
| SC-COA-01 | COA | Verification queue | COA | M |
| SC-COA-02 | COA | Result review (photo side by side, actions) | COA | M |
| SC-COA-03 | COA | Standings (official and projected, tie flags) | COA | M |
| SC-COA-04 | COA | Judging progress and tabulation | COA | M |
| SC-COA-05 | COA | Audit log | COA | M |
| SC-COA-06 | COA | Champion certification | COA | R2 |
| SC-COA-07 | COA | Reports | COA | R2 |
| SC-TVP-01 | TVP | Live feed | TVP | M |
| SC-TVP-02 | TVP | Result detail with copy summary | TVP | M |
| SC-TVP-03 | TVP | Projected standings | TVP | M |
| SC-VOL-01 | Volunteer | Login | Volunteer | M |
| SC-VOL-02 | Volunteer | Home (Today, Upcoming, Finished) | Volunteer | M |
| SC-VOL-03 | Volunteer | Event detail | Volunteer | M |
| SC-VOL-04 | Volunteer | Result form (round or final) | Volunteer | M |
| SC-VOL-05 | Volunteer | Photo capture and review | Volunteer | M |
| SC-VOL-06 | Volunteer | Submit review | Volunteer | M |
| SC-VOL-07 | Volunteer | Outbox (Queued, Sent) | Volunteer | M |
| SC-VOL-08 | Volunteer | Finished tasks | Volunteer | M |
| SC-VOL-09 | Volunteer | Forfeit report | Volunteer | M |
| SC-JDG-01 | Judge | PIN login | Judge | M |
| SC-JDG-02 | Judge | Assigned events and rounds | Judge | M |
| SC-JDG-03 | Judge | Entry list for a round | Judge | M |
| SC-JDG-04 | Judge | Score entry per entry | Judge | M |
| SC-JDG-05 | Judge | Review and lock | Judge | M |
| SC-JDG-06 | Judge | My locked scores (read-only) | Judge | M |
| SC-PUB-01 | Public | Standings and recent results | Anyone | M |
| SC-PUB-02 | Public | Category tabs | Anyone | R2 |

### 17.3 Navigation rules

- COA panel opens on the queue. A badge on the menu shows the count and the oldest age.
- SSG panel opens on the dashboard with "awaiting results" highlighted.
- TVP panel opens on the live feed.
- Volunteer PWA opens on Today. A sticky banner shows the outbox count when above zero.
- Judge PWA opens on the one active round when only one exists.

---

## 18. UX and UI specification

### 18.1 Principles

1. **Venue first.** Large controls, little typing, one primary action per screen.
2. **Never lose work.** Every form autosaves locally.
3. **Status is always visible.** Badges use text plus icon plus color.
4. **Unverified is loud.** Staff screens mark it clearly. The public page never shows it.
5. **Team colors carry data only.** UI chrome is NDDU green and gold (D16).

### 18.2 Brand extraction (method and results)

Method: the seal `nddu-logo.jpg` (2048 x 2048) was resized to 256 x 256. Pixels with saturation or brightness below 0.25 were ignored (white, gray, black). Remaining pixels were binned at 16 levels per channel and the mean color of each bin was reported.

| Rank | Hex | Share of colored pixels | Reading |
|---|---|---|---|
| 1 | `#029347` | 23.8% | Seal green |
| 2 | `#D99625` | 22.0% | Rope gold |
| 3 | `#D9A547` | 3.0% | Lighter gold edge |
| 4 | `#179855` | 2.8% | Green edge |

Other org logos (same method, coarser bins): SSG yellow `#E6AF10` and blue `#348BCD`, COA navy `#243E64`, TVP maroon `#4F0315` to `#63041C`, JPG near-black `#0A0102` with dark red `#4F0202`. These are image means and may differ slightly from each org's official brand colors. Official hex values and logo permissions are OI-21 and OI-23.

### 18.3 Design tokens

Contrast ratios below were computed with the WCAG 2.x relative luminance formula. WCAG 2.2 uses the same contrast formula.

**Core colors, light theme**

| Token | Hex | Use | Contrast |
|---|---|---|---|
| `bg` | `#FFFFFF` | Page | |
| `surface` | `#F4F7F5` | Cards | |
| `text` | `#111827` | Body | 17.74 on white |
| `text-muted` | `#4B5563` | Secondary | 7.56 on white |
| `border` | `#6B7280` | Inputs and outlines | 4.83 on white |
| `brand-green` | `#029347` | Large fills, icons, focus rings | 3.99 on white. Passes 3:1 for UI and large text only |
| `brand-green-ink` | `#0B5D33` (derived darker shade) | Text links, primary button background | 7.99 on white, white text on it 7.99 |
| `brand-gold` | `#D99625` | Accent fills, selected highlights | Text `#111111` on it 7.50 |
| `brand-gold-ink` | `#8A5A0B` (derived) | Gold used as text | 5.92 on white |
| `danger` | `#B42318` | Errors, reject | 6.57 on white |
| `warning-bg` / `warning-ink` | `#FFF4DB` / `#8A5A0B` | Unverified banner | 5.42 |
| `success-bg` / `success-ink` | `#E6F4EC` / `#0B5D33` | Verified badge | 7.05 |

Brand gold on white as text is 2.52, so gold is never used as text on white. Brand green as small text on white is 3.99, so use `brand-green-ink`.

**Core colors, dark theme**

| Token | Hex | Contrast on `#0F1511` |
|---|---|---|
| `bg` | `#0F1511` | |
| `text` | `#E8EDE9` | 15.60 |
| `text-muted` | `#A7B3AB` | 8.52 |
| `brand-green` | `#3DBE7A` | 7.79 |
| `brand-gold` | `#E8B04A` | 9.46 |

**Panel identity cue (subtle, D16).** All panels keep NDDU green as the primary color. Each panel gets a 4 px top bar and its org logo in the sidebar.

| Panel | Bar color | Source | Contrast on white |
|---|---|---|---|
| SSG | `#348BCD` | Logo blue | 3.67 (passes 3:1 for UI) |
| COA | `#243E64` | Logo navy | 10.78 |
| TVP | `#63041C` | Logo maroon | 13.42 |
| JPG | `#6E0201` | Logo dark red | 12.56 |

**Department colors (data only).** The hex values below are my proposal from the color names given (red, black, orange, white, yellow). Official values are OI-23.

| Dept | Fill | Text on fill | Fill as text on white | Accessible text variant | Dark-theme treatment |
|---|---|---|---|---|---|
| BC Red Lions | `#C8102E` | White 5.88 | 5.88 | same | Fill `#C8102E` plus light outline. As text use `#FF6B7D` (6.74 on dark) |
| CEAS Black Manta Rays | `#111111` | White 18.88 | 18.88 | same | Fill `#111111` with a 2 px `#D4D4D4` outline (12.47 on dark). Plain black on dark is 1.01 and invisible |
| CEAT Orange Foxes | `#F26B0F` | Black 6.89 | 3.05 (fails) | `#B84A00` 5.23 | Fill works as is (6.06 on dark) |
| CHS White Wolves | `#FFFFFF` with 2 px `#6B7280` outline | Black 21.00 | 1.00 (invisible) | `#111827` | Fill white works (18.49 on dark) |
| SHS Yellow Tamaraws | `#FFD400` | Black 14.67 | 1.43 (fails) | `#8A6D00` 4.92 | Fill works as is (12.92 on dark) |

Rules:
1. Never use a department color as the only signal. Always show the short code (BC, CEAS, CEAT, CHS, SHS) and team name.
2. Department text on white uses the accessible text variant.
3. White and yellow chips always carry an outline.
4. Charts, if added, use pattern or label markers in addition to color.

**Type scale.** Base 16 px, line height 1.5. Scale 12, 14, 16, 18, 20, 24, 32. Minimum body text on mobile 16 px.

**Font.** System UI font stack for the PWAs and panels (no font download, instant on low-end phones, works offline). The public page may load one self-hosted variable sans font under 40 KB. Choice and licence are open for SSG and TVP. Reason: web fonts cost data on weak connections, and Filament already uses its own default.

**Spacing, radius, elevation.** 4 px base grid. Radius 8 px for controls, 12 px for cards. Elevation one shadow level for cards and one for dialogs. Touch targets at least 44 x 44 px.

**Motion.** Fades and 150 ms transitions only. Respect `prefers-reduced-motion`.

### 18.4 Component list

| Component | Where used |
|---|---|
| App shell with sync indicator | Volunteer, Judge |
| Status badge (Draft, Queued, Sent, Submitted, Under review, Approved, Corrected, Rejected, Locked) | Everywhere |
| Rank list editor (tap to assign rank, drag to reorder) | Volunteer |
| Photo capture and preview with retake | Volunteer |
| Score input with stepper and numeric keypad | Judge |
| Weighted total bar | Judge |
| Outbox list | Volunteer, Judge |
| Queue row with age timer | COA |
| Side-by-side compare viewer | COA |
| Diff view (before and after) | COA, audit |
| Standings card and table | Public, COA, TVP |
| Department chip | Everywhere |
| Release countdown | COA, TVP |
| Banner (Unverified, Offline, Maintenance) | Everywhere |
| Empty state and error state | Everywhere |

Component library for the Vue apps: **shadcn-vue 2.8.2** components on Reka UI 2.11.0 with Tailwind CSS 4.3.3 and lucide-vue-next 1.0.0. Reason and rejected options are in ADR-07 (Section 23.4).

### 18.5 Wireframes (text)

**SSG event form (SC-SSG-04)**

```
+--------------------------------------------------------------+
| Event: [ Basketball          ]  Category: [ Sports v ]       |
| Format: ( ) Rank points  ( ) Round robin  ( ) Rubric         |
| Scored: [x]   Judged: [ ]    Tie policy: [ average v ]       |
|--------------------------------------------------------------|
| Points table (rank -> points)                                |
|  1 [  ]   2 [  ]   3 [  ]   4 [  ]   5 [  ]   [Copy from..]  |
|--------------------------------------------------------------|
| Entries: [x] BC [x] CEAS [x] CEAT [x] CHS [x] SHS            |
| Sessions: Day 1 10:00 Covered Area 1 [Edit]  [+ Add session] |
| Volunteers: [Vic (primary)] [Dan]   [+ Assign]               |
|                                         [Cancel]  [Save]     |
+--------------------------------------------------------------+
```

**Volunteer result entry (SC-VOL-04, 360 px)**

```
+------------------------------+
| Basketball - Final ranking   |
| Status: Draft   [Outbox 0]   |
|------------------------------|
| Rank 1  [ BC            v ]  |
| Rank 2  [ CEAT          v ]  |
| Rank 3  [ CEAS          v ]  |
| Rank 4  [ SHS           v ]  |
| Rank 5  [ CHS           v ]  |
| [ ] Report a forfeit         |
| Remarks [                  ] |
|------------------------------|
| [ Add photo of score sheet ] |
|        [ Review ]            |
+------------------------------+
```

**Judge scoring (SC-JDG-04)**

```
+------------------------------+
| Talent Show - Entry 3 of 5   |
| CEAT Orange Foxes            |
|------------------------------|
| Stage presence (30)  [ 27 ]  |
| Technique (40)       [ 35 ]  |
| Audience impact (30) [ 26 ]  |
| Weighted total: 88.0         |
|------------------------------|
|  [ Back ]      [ Next ]      |
|  Lock round (after review)   |
+------------------------------+
```

**COA queue and review (SC-COA-01, SC-COA-02)**

```
Queue (oldest first)                       Review: Basketball final
 14:02  Futsal  Final     12 min  [Open]   +----------------+----------------+
 14:10  Chess   Final      4 min  [Open]   | Submitted      | Sheet photo    |
 14:12  Darts   Round 2    2 min  [Open]   | 1 BC           |   [ image ]    |
                                           | 2 CEAT         |   [zoom][rot]  |
                                           | 3 CEAS         +----------------+
                                           | Volunteer: Vic | Remarks: ...   |
                                           +----------------+----------------+
                                           [Reject]  [Correct]  [Approve]
```

**TVP live feed (SC-TVP-01)**

```
Live feed                       Filters: [All v] [Today v]
 [VERIFIED]    Basketball  1 BC 2 CEAT 3 CEAS...   [Copy summary]
 [UNVERIFIED]  Futsal      1 SHS 2 BC ...  (can change)
 [CORRECTED]   Chess       was 1 CHS, now 1 CEAS
```

**Public page (SC-PUB-01)**

```
NDDU Intramurals 2026               Updated 16:05
 1  BC   Red Lions      27 pts   G3 S1 B1
 2  CEAT Orange Foxes   26 pts   G2 S2 B1
 3  CEAS Black Manta... 19 pts
 ...
Recent results
 Basketball (Sports)  1 BC 2 CEAT 3 CEAS   16:05
 Chess (Sports)  Corrected 15:20
```

### 18.6 Accessibility checklist

- Semantic landmarks and headings, visible focus rings (brand green, 3:1 against adjacent colors).
- All status badges carry text.
- Form errors announced with `aria-live`.
- Numeric inputs use `inputmode="numeric"`.
- Photo capture has a keyboard-accessible file input fallback.
- Automated checks with axe via Playwright (`@axe-core/playwright` 4.13.0) on every PWA and public route in CI.

---

## 19. System architecture

### 19.1 Context diagram

```mermaid
flowchart LR
    subgraph People
      JPGU[JPG devs]
      SSGU[SSG officers]
      COAU[COA members]
      TVPU[TVP staff]
      VOL[Volunteers]
      JDG[Judges]
      PUB[Public]
    end
    subgraph USS[TrackBase USS]
      PAN[Filament panels]
      PWAV[Volunteer PWA]
      PWAJ[Judge PWA]
      BOARD[Public page]
      API[Laravel app and API]
      WS[Reverb]
      DB[(MariaDB)]
      FS[(Private file storage)]
    end
    TG[Telegram Bot API]
    JPGU --> PAN
    SSGU --> PAN
    COAU --> PAN
    TVPU --> PAN
    VOL --> PWAV
    JDG --> PWAJ
    PUB --> BOARD
    PAN --> API
    PWAV --> API
    PWAJ --> API
    BOARD --> API
    API --> DB
    API --> FS
    API --> WS
    WS --> PAN
    WS --> PWAV
    API --> TG
```

### 19.2 Container diagram (one server)

```mermaid
flowchart TB
    NGX[Nginx 1.30 stable: TLS, static, microcache, WebSocket proxy]
    FPM[PHP-FPM 8.4 or 8.5: Laravel 13 app, Filament 5, API]
    Q[Queue worker x2]
    SCH[Cron: schedule:run every minute]
    RVB[Reverb server on :8080]
    DB[(MariaDB 11.8 LTS)]
    CACHE[(Cache and sessions: database or Valkey)]
    ST[Static builds: /volunteer /judge /board]
    SNAP[standings.json snapshot file]
    NGX --> FPM
    NGX --> ST
    NGX --> SNAP
    NGX -->|wss| RVB
    FPM --> DB
    FPM --> CACHE
    Q --> DB
    SCH --> FPM
    FPM -->|broadcast| RVB
```

### 19.3 Feature map

Each feature is a vertical slice with its own actions, models, API, Filament resources, enums, DTOs, events and provider.

| Feature | Owns | Public contracts it exposes |
|---|---|---|
| Accounts | users, roles, tokens, volunteer profiles | `ActorData` DTO, `CreateVolunteerAction` |
| Editions | editions, settings, tie rules | `EditionData`, `CurrentEdition` query |
| Directory | departments, categories, venues | `DepartmentData`, `DepartmentList` query |
| Events | events, sessions, entries, points tables, assignments, schedule changes | `EventData`, `EventsForVolunteer` query, events `ScheduleChanged` |
| Submissions | result versions, result entries, attachments, forfeit reports, idempotency keys | `ResultVersionData`, `SubmitResultAction`, event `ResultSubmitted` |
| Verification | claims, verification decisions | `ApproveResultAction`, `RejectResultAction`, `CorrectResultAction`, `ReopenResultAction`, `LockEventAction`, events `ResultApproved`, `ResultRejected`, `ResultCorrected` |
| Scoring | rounds, round results, pure engines (rank points, ties, forfeit, round robin) | `ComputeEventPoints` service (pure), `RoundData` |
| Judging | judges, PINs, setups, criteria, scores, locks, tabulations | `TabulateRoundAction`, event `RoundTabulated` |
| Standings | standing rows, tie decisions | `ComputeStandings` service (pure), `StandingsData` |
| PublicRanking | published snapshots, release log | `ReleaseDueAction`, snapshot file |
| Notifications | delivery log, preferences, push subscriptions | `NotifyAction`, listeners for domain events |
| Audit | audit log | `RecordAudit` action |
| Reporting | report runs | Report actions |
| Settings | settings, feature flags | `SettingsReader` |
| Health | none (reads framework state) | JPG widgets |

### 19.4 Module boundary rules

1. **No Eloquent across features.** A feature may not import another feature's `Models` namespace. It may use another feature's `Contracts`, `DTOs`, `Enums`, `Events` and public `Actions`.
2. **Cross-feature reads go through query classes** that return DTOs, never models. Standings read official results through `Submissions\Contracts\OfficialResults`.
3. **Database foreign keys are allowed.** Integrity belongs in the database. Eloquent relationships do not cross features. Code uses ids.
4. **Controllers and Filament classes only translate HTTP or UI to an Action.** No business rule lives in them.
5. **Actions use guard clauses, one public `execute`, and one database transaction.** Events dispatch after commit (the Laravel `ShouldDispatchAfterCommit` interface exists for this, verified in the Laravel 13 events docs).
6. **Pure engines** (`ComputeEventPoints`, `ComputeStandings`, judging tabulators) take plain data and return plain data. They have no database, clock or randomness.
7. **Enforcement:** Pest architecture tests fail the build on violations (ADR-16). Deptrac 4.7.2 is the fallback if the arch tests prove too coarse.
8. **Reporting and Standings are read-side features.** They may read many features, only through contracts.

Example architecture test (illustrative):

```php
arch('scoring does not touch other feature models')
    ->expect('App\Features\Scoring')
    ->not->toUse([
        'App\Features\Submissions\Models',
        'App\Features\Judging\Models',
        'App\Features\Events\Models',
    ]);
```

### 19.5 Panels and Filament placement

- Provider files live in `app/Providers/Filament/` (`JpgPanelProvider`, `SsgPanelProvider`, `CoaPanelProvider`, `TvpPanelProvider`). They are listed in `bootstrap/providers.php`.
- A small helper `FeaturePanelDiscovery::register($panel, 'Coa')` loops over `app/Features/*/Filament/Coa/` and calls `discoverResources`, `discoverPages` and `discoverWidgets` with the directory and namespace for each match. These signatures exist in Filament 5 source: `discoverResources(string $in, string $for)`.
- A feature that serves two panels keeps one subfolder per panel: `app/Features/Events/Filament/Ssg/Resources/EventResource.php` and `app/Features/Events/Filament/Coa/Resources/EventReadOnlyResource.php`. This replaces the Gemini sample's single `Filament/Resources` folder.
- Actions in Filament classes are `Filament\Actions\Action`. Table registration uses `recordActions()`, `toolbarActions()` and `headerActions()` (confirmed in the Filament 5 docs).

### 19.6 Backend structure per feature

```text
app/Features/Verification/
  Actions/            ApproveResultAction.php, RejectResultAction.php, ...
  Api/                (empty in MVP, staff actions run in Filament)
  Contracts/          VerificationQueue.php
  DTOs/               DecisionData.php
  Enums/              VerificationDecision.php
  Events/             ResultApproved.php (implements ShouldDispatchAfterCommit)
  Filament/
    Coa/Pages/        VerificationQueuePage.php
    Coa/Resources/    ...
  Listeners/          NotifyOnApproved.php
  Models/             VerificationClaim.php
  Database/Migrations/
  Database/Factories/
  Providers/          VerificationFeatureProvider.php
  Tests/              (or tests/Features/Verification)
```

The feature provider loads migrations with `loadMigrationsFrom(__DIR__.'/../Database/Migrations')`. The Gemini sample referenced a `Database` folder that its own tree did not show. This structure includes it.

### 19.7 Request flow example: COA approves

1. COA clicks Approve in the Filament queue page.
2. Filament Livewire action resolves `ApproveResultAction` and calls `execute(actor, versionId, expectedVersion)`.
3. The Action authorizes the actor, loads the version, guards the state, then in one transaction: sets state, sets `events.official_version_id`, sets `release_at`, calls `ComputeStandings`, stores rows, writes audit.
4. After commit, `ResultApproved` fires. Listeners queue notifications.
5. The public snapshot changes only when `uss:release-due` runs after `release_at`.

---

## 20. Data model

### 20.1 ERD (core)

```mermaid
erDiagram
    EDITIONS ||--o{ EVENTS : has
    EDITIONS ||--o{ TIE_BREAK_RULES : orders
    EDITIONS ||--o{ AUDIT_LOG : scopes
    DEPARTMENTS ||--o{ EVENT_ENTRIES : competes
    CATEGORIES ||--o{ EVENTS : classifies
    VENUES ||--o{ EVENT_SESSIONS : hosts
    EVENTS ||--o{ EVENT_SESSIONS : schedules
    EVENTS ||--o{ EVENT_ENTRIES : includes
    EVENTS ||--o{ POINTS_TABLE_ROWS : defines
    EVENTS ||--o{ VOLUNTEER_ASSIGNMENTS : assigns
    EVENTS ||--o{ ROUNDS : has
    EVENTS ||--o{ RESULT_VERSIONS : versions
    EVENTS ||--o| JUDGING_SETUPS : judged_by
    USERS ||--o{ VOLUNTEER_ASSIGNMENTS : works
    RESULT_VERSIONS ||--o{ RESULT_ENTRIES : ranks
    RESULT_VERSIONS ||--o{ ATTACHMENTS : evidence
    RESULT_VERSIONS ||--o{ VERIFICATION_DECISIONS : decided
    ROUNDS ||--o{ ROUND_RESULTS : records
    JUDGING_SETUPS ||--o{ CRITERIA : defines
    JUDGING_SETUPS ||--o{ JUDGE_ASSIGNMENTS : uses
    JUDGES ||--o{ JUDGE_ASSIGNMENTS : assigned
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_SCORES : gives
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_ROUND_LOCKS : locks
    ROUNDS ||--o{ TABULATIONS : tabulated
    EDITIONS ||--o{ STANDING_SNAPSHOTS : computes
    EDITIONS ||--o{ PUBLISHED_SNAPSHOTS : publishes

    EDITIONS {
      bigint id PK
      string name
      smallint year
      date starts_on
      date ends_on
      string status
      string kind
      int release_delay_minutes
    }
    DEPARTMENTS {
      bigint id PK
      string code
      string name
      string team_name
      string color_fill
      string logo_path
    }
    EVENTS {
      bigint id PK
      bigint edition_id FK
      bigint category_id FK
      string name
      string scoring_format
      boolean is_scored
      boolean is_judged
      string tie_policy
      string forfeit_policy
      bigint official_version_id FK
      int release_delay_override
    }
    RESULT_VERSIONS {
      bigint id PK
      bigint event_id FK
      int version_number
      string state
      boolean corrected
      uuid client_uuid
      bigint created_by
      datetime submitted_at
      datetime approved_at
      datetime release_at
      datetime published_at
    }
    RESULT_ENTRIES {
      bigint id PK
      bigint result_version_id FK
      bigint event_entry_id FK
      string status
      int rank
      decimal raw_score
      decimal points_awarded
    }
    AUDIT_LOG {
      bigint id PK
      bigint edition_id FK
      string action
      string subject_type
      bigint subject_id
      json before
      json after
      text reason
      char hash
    }
```

### 20.2 Data dictionary (key columns, constraints, indexes)

All tables use `utf8mb4`, `created_at` and `updated_at` unless stated. Soft deletes only where noted. Identifiers are `bigint unsigned` auto-increment. Points use `decimal(6,1)`. Raw scores use `decimal(8,3)`.

| Table | Feature | Key columns | Constraints and indexes |
|---|---|---|---|
| `users` | Accounts | name, username (unique), email (nullable unique), password, role, department_id (nullable), active | Unique username. Index on role. Soft deletes |
| `personal_access_tokens` | Accounts | Sanctum standard columns, abilities, expires_at | Standard |
| `editions` | Editions | name, year, starts_on, ends_on, status, kind, release_delay_minutes (default 120) | Partial rule in app: one active real edition. Index on (kind, status) |
| `tie_break_rules` | Editions | edition_id, position, rule_type, param (event or category id, nullable) | Unique (edition_id, position) |
| `settings` | Settings | edition_id (nullable), key, value (json) | Unique (edition_id, key) |
| `departments` | Directory | code (unique), name, team_name, color_fill, color_text, color_outline, logo_path | Unique code |
| `categories` | Directory | slug (unique), name, color_token, sort | Unique slug |
| `venues` | Directory | name (unique), notes | Unique name |
| `events` | Events | edition_id, category_id, name, scoring_format, is_scored, is_judged, tie_policy, forfeit_policy, round_rule, release_delay_override, official_version_id, locked_at | Unique (edition_id, name). Index (edition_id, category_id). Soft deletes |
| `event_sessions` | Events | event_id, venue_id, starts_at, ends_at, label, day_number | Index (event_id, starts_at). Index (starts_at) |
| `event_entries` | Events | event_id, department_id, label (nullable), participant_names (nullable text) | Unique (event_id, department_id, label) |
| `points_table_rows` | Events | event_id, rank, points | Unique (event_id, rank). Check points >= 0 |
| `volunteer_assignments` | Events | event_id, user_id, is_primary | Unique (event_id, user_id) |
| `schedule_changes` | Events | event_session_id, changed_by, before (json), after (json) | Index (event_session_id) |
| `rounds` | Scoring | event_id, name, sequence, kind (`informational` or `judged`) | Unique (event_id, sequence) |
| `round_results` | Scoring | round_id, event_entry_id, rank, raw_score, status, result_version_id | Unique (round_id, event_entry_id, result_version_id) |
| `result_versions` | Submissions | event_id, version_number, state, corrected, client_uuid (unique), created_by, submitted_at, approved_at, release_at, published_at, locked_at, reopened_from_id | Unique (event_id, version_number). Unique client_uuid. Index (state, submitted_at). Index (release_at, published_at) |
| `result_entries` | Submissions | result_version_id, event_entry_id, status, rank, raw_score, points_awarded | Unique (result_version_id, event_entry_id) |
| `attachments` | Submissions | result_version_id, disk, path, mime, size, sha256, kind | Index (result_version_id). Private disk |
| `forfeit_reports` | Submissions | event_id, event_entry_id, reported_by, reason, status | Index (event_id) |
| `idempotency_keys` | Submissions | key (unique), actor_id, route, response_hash, expires_at | Unique key. Prune after 7 days |
| `verification_claims` | Verification | result_version_id, claimed_by, expires_at | Unique (result_version_id) |
| `verification_decisions` | Verification | result_version_id, decided_by, decision, reason | Append-only. Index (result_version_id) |
| `judges` | Judging | name, handle (unique), affiliation | Unique handle |
| `judging_setups` | Judging | event_id (unique), method, scale_min, scale_max, scale_step | Unique event_id |
| `criteria` | Judging | judging_setup_id, name, weight, sequence | Unique (judging_setup_id, sequence). App rule: weights total 100 |
| `judge_assignments` | Judging | judging_setup_id, judge_id, pin_hash, pin_issued_at, failed_attempts, locked_until | Unique (judging_setup_id, judge_id) |
| `judge_scores` | Judging | judge_assignment_id, round_id, event_entry_id, criterion_id, value | Unique (judge_assignment_id, round_id, event_entry_id, criterion_id). Immutable after lock |
| `judge_round_locks` | Judging | judge_assignment_id, round_id, locked_at, unlocked_at, unlock_reason | Unique (judge_assignment_id, round_id) |
| `tabulations` | Judging | round_id, method, inputs_hash, output (json), result_version_id | Index (round_id) |
| `standing_snapshots` | Standings | edition_id, view (`official`, `projected`), computed_at, rows (json), inputs_hash | Index (edition_id, view, computed_at) |
| `tie_decisions` | Standings | edition_id, department_ids (json), decided_order (json), decided_by, reason | Append-only |
| `published_snapshots` | PublicRanking | edition_id, version, payload (json), created_at | Unique (edition_id, version) |
| `audit_log` | Audit | see Section 14.5 | Insert only. Index (edition_id, occurred_at). Index (subject_type, subject_id) |
| `notification_log` | Notifications | notification_type, channel, recipient_type, recipient_id, status, attempts, error | Index (status, created_at) |
| `notification_preferences` | Notifications | user_id, channel, notification_type, enabled | Unique (user_id, channel, notification_type) |
| `push_subscriptions` | Notifications | subscribable_type, subscribable_id, endpoint (unique), keys | Package standard |
| `notifications` | Notifications | Laravel database notification table | Standard |
| `jobs`, `failed_jobs`, `cache`, `sessions` | Framework | Standard | Standard |

### 20.3 Enums

| Enum | Values |
|---|---|
| `ScoringFormat` | `rank_points`, `round_robin`, `rubric` |
| `TiePolicy` | `average`, `share_higher`, `share_lower` |
| `ForfeitPolicy` | `close_gap` (default), `keep_rank` |
| `EntryStatus` | `competing`, `forfeit`, `disqualified`, `no_show` |
| `VersionState` | `draft`, `submitted`, `under_review`, `rejected`, `approved`, `locked`, `reopened`, `superseded`, `discarded` |
| `JudgeMethod` | `average`, `trimmed_mean`, `rank_sum`, `unset` |
| `EditionKind` | `real`, `rehearsal` |
| `EditionStatus` | `draft`, `active`, `closed` |
| `Role` | `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`, `volunteer` |
| `TieRuleType` | see Section 12.9 |
| `RoundRule` | `none`, `last_round_only`, `sum_of_round_scores`, `weighted_rounds` |

Categories are data, not an enum, because the two reference schedules use different category sets (Section 15.3 of the source prompt, reflected in FR-EVT-003).

### 20.4 History and deletion policy

| Data | Policy |
|---|---|
| Result versions, result entries, verification decisions, judge scores after lock, audit rows, tie decisions | Never updated or deleted by the app. New rows supersede |
| Events, sessions, entries, departments, users | Soft delete. Blocked when results exist |
| Idempotency keys | Pruned after 7 days |
| Rehearsal edition data | Deleted by `uss:rehearsal:reset` |
| Photos | Kept for the retention period (OI-25), then deleted by a scheduled command for archived editions |

### 20.5 Multi-edition design

- Every business table that is edition-specific carries `edition_id` directly or through its parent.
- Global tables (`departments`, `categories`, `venues`) are shared. Per-edition overrides, such as a changed department color, go in `edition_departments` if needed. Default: not needed in MVP because departments are fixed (D2).
- A scope applies the current edition in all queries. Rehearsal editions use the same code path with `kind = rehearsal`.
- The public page reads only the single active real edition.
- Next year: clone events (R2) and start a new edition. Old editions stay readable and archived.

---

## 21. API specification outline

Style: REST over JSON at `/api/v1`. Used by the two PWAs and the public page. Staff actions run through Filament (Livewire), not through this API, which keeps the attack surface small. If a staff REST route is added later (for example for verification), it must live in a COA-only group behind session authentication and the same Action classes.

### 21.1 Conventions

| Topic | Rule |
|---|---|
| Auth | `Authorization: Bearer <Sanctum token>` for PWAs. Tokens carry abilities and an expiry (Sanctum docs: abilities and per-token expiration are supported) |
| Content type | `application/json`. Photos use `multipart/form-data` |
| Time | ISO 8601 with offset `+08:00` in responses. Requests accept any offset |
| Ids | Numeric ids in URLs. Client-generated UUID v4 for `client_uuid` and `Idempotency-Key` |
| Errors | RFC 9457 problem details (`application/problem+json`): `type`, `title`, `status`, `detail`, `errors` for validation |
| Pagination | Cursor pagination for lists that grow (history, feeds). Page size 25 default, 100 max |
| Versioning | Path version. Breaking changes need `/v2` |
| Idempotency | `Idempotency-Key` required on every POST that creates a result, forfeit report or attachment. Same key and same payload returns the stored response with 200. Same key with a different payload returns 422 |
| Concurrency | `expected_version_number` on update calls. Mismatch returns 409 with the current state |
| Rate limits | Login 5 per minute per IP and per username. Judge PIN 5 failed attempts per handle then 15 minute lock. Writes 60 per minute per token. Reads 240 per minute per token |
| Photos | Max 3 per result, max 1.5 MB each, `image/jpeg` or `image/webp`. Server re-checks the type and strips metadata |
| CORS | Not needed (same origin). Disabled |

### 21.2 Endpoints

| Method and path | Auth | Purpose |
|---|---|---|
| `POST /auth/volunteer/login` | None | Username + password. Returns token, expiry, profile |
| `POST /auth/judge/login` | None | Handle + PIN. Returns token scoped to the judge's events |
| `POST /auth/logout` | Token | Revoke current token |
| `GET /me` | Token | Actor profile and abilities |
| `GET /volunteer/assignments` | Volunteer | Query: `bucket=today\|upcoming\|finished` |
| `GET /volunteer/events/{event}` | Volunteer | Event, entries, sessions, points table, latest version state |
| `POST /volunteer/events/{event}/results` | Volunteer | Create a result version (round or final). Idempotent |
| `PUT /volunteer/results/{version}` | Volunteer | Edit inside the edit window. Needs `expected_version_number` |
| `POST /volunteer/results/{version}/attachments` | Volunteer | Upload one photo. Idempotent |
| `POST /volunteer/events/{event}/forfeit-reports` | Volunteer | Report a forfeit |
| `GET /volunteer/results` | Volunteer | History, cursor paginated |
| `GET /judge/assignments` | Judge | Events and rounds assigned |
| `GET /judge/rounds/{round}` | Judge | Entries, criteria, scale, lock state |
| `PUT /judge/rounds/{round}/scores` | Judge | Upsert draft scores. Idempotent by (round, entry, criterion) |
| `POST /judge/rounds/{round}/lock` | Judge | Lock the round |
| `GET /judge/rounds/{round}/my-scores` | Judge | Own scores only |
| `POST /broadcasting/auth` | Session or token | Channel authorization for Echo |
| `GET /board/standings.json` | None | Static released snapshot served by Nginx |
| `GET /api/v1/public/standings` | None | Same payload from the app, fallback |
| `GET /api/v1/health` | None | Minimal status. No versions or secrets |

### 21.3 Sample payloads

**Create result (request)**

```json
{
  "client_uuid": "0f8fad5b-d9cb-469f-a165-70867728950e",
  "round_id": null,
  "kind": "final",
  "client_created_at": "2026-12-14T14:02:11+08:00",
  "entries": [
    { "event_entry_id": 11, "status": "competing", "rank": 1, "raw_score": 78 },
    { "event_entry_id": 12, "status": "competing", "rank": 2, "raw_score": 71 },
    { "event_entry_id": 13, "status": "forfeit", "rank": null, "raw_score": null }
  ],
  "remarks": "Match ended on time",
  "photos_expected": 2
}
```

**Create result (response, 201)**

```json
{
  "id": 502,
  "version_number": 1,
  "state": "submitted",
  "photos_pending": true,
  "submitted_at": "2026-12-14T14:02:14+08:00"
}
```

**Conflict (409)**

```json
{
  "type": "https://uss.example/problems/version-conflict",
  "title": "Version conflict",
  "status": 409,
  "detail": "The result was already reviewed.",
  "current": { "version_number": 2, "state": "approved" }
}
```

### 21.4 Authorization notes

- Volunteer endpoints check the assignment (`volunteer_assignments`) for every event id.
- Judge endpoints check the judge assignment and return only allow-listed fields.
- Judge serializers never include `judge_id` of other judges, other scores or partial totals.
- API documentation is generated with Scramble 0.13.47 and exposed only to JPG in production.

---

## 22. Realtime and offline sync design

### 22.1 Realtime with Reverb

| Channel | Type | Who | Events |
|---|---|---|---|
| `role.coa.{edition}` | private | COA members | Submission, SLA breach, judge locked, round tabulated |
| `role.ssg.{edition}` | private | SSG officers | All result and schedule events |
| `role.tvp.{edition}` | private | TVP staff | All result events |
| `role.jpg` | private | JPG | Health alerts |
| `user.{id}` | private | One volunteer or staff user | Status of their results, rejection, schedule change |
| `judge.{assignment}` | private | One judge | Unlock, schedule change |
| `presence-coa-queue.{edition}` | presence (R2) | COA | Who is online and who claimed what |

Authorization lives in `routes/channels.php`. The Laravel docs show channel authorization callbacks and support multiple guards. PWAs authenticate the `/broadcasting/auth` request with the bearer token, panels with the session. **Spike S1** (Section 31.2) confirms that one route can accept both (`auth:web,sanctum`), or else two routes are used.

Client libraries: `laravel-echo` 2.5.0, `@laravel/echo-vue` 2.5.0 (composables `useEcho`, `useConnectionStatus`) and `pusher-js` 8.6.0 (Reverb speaks the Pusher protocol).

Broadcast events implement `ShouldBroadcast` so they queue. The queue worker must be running. They also implement `ShouldDispatchAfterCommit`.

**Reconnect:** Echo reconnects automatically. On reconnect the client fetches state since its last seen event id (`GET` with `since`), so a missed socket message never causes a missed status.

**Staff panels:** Filament has built-in Echo support for broadcast notifications. Enable it in `config/filament.php` and keep database notification polling as a fallback.

**Public page:** no websockets. Polling a cached snapshot avoids holding thousands of open sockets (arithmetic in Section 27.2).

### 22.2 Offline model for the PWAs

| Concern | Design |
|---|---|
| App shell | Service worker generated by `vite-plugin-pwa` 2.0.0 (peer requirements: Vite up to 8, Workbox 7.4.1) with the `injectManifest` strategy so custom sync code can live in the worker. Precache the shell and static assets |
| Update flow | `registerType: 'prompt'`. A banner offers "Update available." No silent reload during data entry |
| Local database | Dexie 4.4.6 over IndexedDB. Tables: `outbox`, `events_cache`, `results_cache`, `meta` |
| Outbox item | `uuid`, `owner_id`, `kind` (result, attachment, forfeit, judge_scores, judge_lock), `payload`, `blob_ref`, `state` (`queued`, `sending`, `sent`, `failed`, `needs_fix`), `attempts`, `last_error`, `created_at` |
| Photos | Stored as Blobs in IndexedDB, referenced by `blob_ref`. Resized client-side with canvas: longest edge 1600 px, JPEG 0.7 (FR-VOL-006). No extra dependency |
| Sync engine | Single flight, guarded by the Web Locks API where available so two tabs do not both send. FIFO per event. Backoff 2, 5, 15, 30, 60 s |
| Triggers | App open, `online` event, tab becomes visible, manual **Sync now**, a 30 s timer while visible. Chromium also registers Background Sync as an enhancement |
| Ordering of a result | 1) create result with `photos_expected = n`. 2) upload each photo with its own idempotency key. COA sees "photos pending" until all arrive |
| Photo failure | COA can approve only after photos arrive or after marking "no photo" with a reason |
| Owner binding | The outbox stores the owner id. Items only sync under the same user's token. Another login on the same device sees an empty outbox and the old items stay |
| Token expiry | A 401 during sync pauses the queue and asks the owner to sign in again. Keys stay valid |
| Conflicts | See the table below |
| Storage safety | Request persistent storage with `navigator.storage.persist()` (web.dev: persistent storage prevents eviction unless the user clears it). Warn at 40 MB queued and when unsynced for 24 hours (NFR-OFF-002) |
| Clock | `client_created_at` is display only. The server stamps `submitted_at` |

### 22.3 Conflict matrix

| Local action | Server state | Result |
|---|---|---|
| Create result | No version yet | 201, normal |
| Create result (replay) | Same key exists | 200 with original response |
| Create result | A version for the event is already Submitted or Approved by someone else | 409 `version-conflict`. The app shows "Already submitted by Dan at 14:03" and keeps the local copy as `needs_fix` |
| Edit result | Version still Submitted, `expected_version_number` matches, inside the edit window | 200 |
| Edit result | Under review or Approved | 409. The edit is kept as a note the volunteer can show COA, and a "Ask COA to correct" hint is shown |
| Edit result | Edit window closed | 403 with the reason |
| Judge scores | Round unlocked | 200 upsert |
| Judge scores | Round locked | 409. The app shows the round is locked |
| Attachment upload | Result already Approved | Accepted. Stored as late evidence and COA is notified |

### 22.4 Browser limits and honesty

- Background Sync has no support on Safari or Firefox (caniuse: 76.66% global support, Chrome and Edge yes). The design does not depend on it.
- iOS web push needs iOS 16.4 or newer and an installed PWA.
- iOS storage figures conflict across sources (about 50 MB planning figure from one, about 1 GB from another, and a 7-day eviction rule that does not apply to installed PWAs per web.dev). The design assumes the lowest figure and tells volunteers to install the app to the Home Screen.
- A dedicated test on a real iPhone and a real low-end Android phone is a Phase 0 spike (S3).

---

## 23. Tech stack with verified version matrix

All versions verified on **2026-10-07** against Packagist, npm, php.net, Node.js, endoflife.date or vendor pages. Source links are in Appendix F.

### 23.1 Runtime and platform

| Component | Verified version | Support window | Notes |
|---|---|---|---|
| PHP | **8.4 floor, 8.5 preferred**. php.net lists 8.4 active support to 31 Dec 2026 and security to 31 Dec 2028. 8.5 active to 31 Dec 2027 and security to 31 Dec 2029 | See left | Pest 5.3.0 and spatie/laravel-activitylog 5.1.1 need PHP 8.4. Laravel 13 supports 8.3 to 8.5 |
| Laravel | **13.34.0** (2026-09-29) | Bug fixes to Q3 2027, security to 2028-03-17 | Requires PHP ^8.3. Released 2026-03-17 |
| Livewire | **4.4.7** (2026-09-28) | | Filament 5 requires Livewire 4 |
| Filament | **5.10.0** (2026-10-06) | | Requires PHP ^8.2, Laravel 11.28+, Livewire 4, Tailwind 4 (Filament 5 upgrade guide). Launched 2026-01-16 with no functional change from v4 beyond Livewire 4 support |
| Node.js (build machines and CI only) | **24 LTS** (Krypton, Active LTS). 22 LTS also acceptable. 26 is Current and not for production | | Production does not need Node if assets are built in CI. Vite 8 needs Node 20.19+ or 22.12+ |
| MariaDB | **11.8 LTS** (community support to 2028-06-04) or **12.3 LTS** (released 2026-05-28, support to 2029-06-12) | | Laravel 13 minimum is MariaDB 10.3. Choose 11.8 for maturity, 12.3 if the host already has it |
| MySQL alternative | **8.4 LTS** (premier support to 2029-04-30) or 9.7 LTS (released 2026-04-21, premier to 2031-04-30) | | Laravel 13 minimum is MySQL 5.7 |
| Cache, queue, sessions | `database` driver by default. **Valkey 9.1.x** or **Redis 8.10** as an upgrade | | Redis 8.x is available under RSALv2, SSPLv1 or AGPLv3. Valkey is open source. Horizon needs Redis, so Horizon is not used in MVP |
| Web server | **nginx 1.30 stable** (1.30.5 at 2026-09-15) | Stable branch retires each April | Mainline 1.31.6 exists, not needed |
| OS | **Ubuntu 24.04 LTS** (standard support to 2029-05-31) or **26.04 LTS** (released 2026-04-23, to 2031-05-29) | | Check the PHP package source on the host |

### 23.2 Backend packages

| Package | Verified version | Date | Needs | Role | Decision |
|---|---|---|---|---|---|
| `laravel/framework` | 13.34.0 | 2026-09-29 | PHP ^8.3 | Core | Use |
| `filament/filament` | 5.10.0 | 2026-10-06 | PHP ^8.2, Laravel 11.28+, Livewire 4 | Panels | Use |
| `livewire/livewire` | 4.4.7 | 2026-09-28 | Laravel 10 to 13 | Filament base | Use |
| `laravel/sanctum` | 4.3.3 | 2026-06-23 | PHP 8.2+, Laravel 11 to 13 | PWA tokens | Use |
| `laravel/reverb` | 1.12.0 | 2026-09-22 | PHP ^8.2, Laravel 10.47, 11, 12, 13 | Realtime | Use |
| `spatie/laravel-permission` | 8.3.0 | 2026-07-03 | PHP 8.3+, Laravel 12 or 13 | Roles, permissions | Use |
| `bezhansalleh/filament-shield` | 4.3.1 | 2026-07-25 | Filament ^4 or ^5 | Policy generator | Optional, not default (ADR-10) |
| `spatie/laravel-data` | 4.23.0 | 2026-05-08 | PHP ^8.1, Laravel 10 to 13 | DTOs | Use |
| `spatie/laravel-activitylog` | 5.1.1 | 2026-09-08 | PHP ^8.4, Laravel 12 or 13 | Activity log | Not used for the audit trail (ADR-11). Custom table instead |
| `dedoc/scramble` | 0.13.47 | 2026-09-30 | PHP 8.1+, Laravel 10 to 13 | OpenAPI docs | Use, dev and JPG only |
| `barryvdh/laravel-dompdf` | 3.1.2 | 2026-02-21 | PHP 8.1+, Laravel 9 to 13 | PDF | Use (R2). Remote access is off by default in 3.x |
| `maatwebsite/excel` | 4.0.3 | 2026-09-14 | PHP ^8.3, Laravel 12 or 13 | Excel export | Use (R2) |
| `spatie/laravel-pdf` | 2.14.0 | 2026-10-05 | PHP 8.2+, Laravel 11 to 13 | PDF via Chromium | Rejected for MVP. Needs a browser driver (ADR-14) |
| `intervention/image` | 4.3.4 | 2026-10-04 | PHP >= 8.3, GD or Imagick or libvips | Thumbnails | Use (server side, small) |
| `laravel-notification-channels/telegram` | 8.0.0 | 2026-08-24 | PHP ^8.3, Laravel 12 or 13 | Telegram | Use (R2) |
| `laravel-notification-channels/webpush` | 13.0.1 | 2026-09-08 | PHP 8.2+, Laravel 12 or 13.13+ | Web push | Use (R2) |
| `minishlink/web-push` | 11.0.0 | 2026-07-23 | PHP 8.2+, curl, mbstring, openssl | Push library (pulled in by the channel) | Transitive |
| `spatie/laravel-backup` | 10.3.3 | 2026-09-14 | PHP 8.3+, Laravel 12.40+ or 13 | Backups | Use |
| `laravel/pulse` | 1.8.1 | 2026-08-20 | PHP ^8.1, Livewire 3.6.4 or 4 | Metrics | Use (R2) |
| `laravel/horizon` | 5.50.0 | 2026-09-15 | Redis required | Queue dashboard | Not used in MVP |
| `sentry/sentry-laravel` | 4.28.0 | 2026-09-23 | Laravel 6 to 13 | Error tracking | Use (free tier terms not verified) |
| `pestphp/pest` | 5.3.0 | 2026-10-01 | PHP 8.4+, PHPUnit 13.3.6 | Tests | Use |
| `pestphp/pest-plugin-laravel` | 5.0.1 | 2026-07-29 | PHP ^8.4, Laravel ^13.23.0, Pest ^5.0.1 | Laravel helpers | Use |
| `pestphp/pest-plugin-browser` | 5.1.1 | 2026-10-01 | PHP 8.4+, Pest ^5.2.1 | Browser tests | Use for panels |
| `larastan/larastan` | 3.12.3 | 2026-10-04 | PHP 8.2+, Laravel 11.44.2, 12.4.1 or 13+, PHPStan 2.2.14+ | Static analysis | Use |
| `phpstan/phpstan` | 2.3.0 | 2026-10-06 | PHP ^7.4 or ^8.0 | Static analysis | Use at level `max` (10) |
| `laravel/pint` | 1.32.1 | 2026-09-10 | PHP ^8.3 | Formatter | Use |
| `rector/rector` | 2.6.7 | 2026-09-13 | PHPStan ^2.2.14 | Refactor | Optional, manual runs |
| `deptrac/deptrac` | 4.7.2 | 2026-09-15 | PHP 8.2+ | Layer rules | Fallback to arch tests (ADR-16) |

**Compatibility resolution:** every package above is compatible with Laravel 13.34.0 and PHP 8.4 or 8.5. The only constraint that pushes the PHP floor to 8.4 is the Pest 5 line (and activitylog 5, which is not used). If the university host cannot offer PHP 8.4, the fallback is Pest 4 on PHP 8.3, which was not researched here. A PHP 8.3 host is accepted only if JPG pins a Pest version that supports it and re-verifies compatibility. The default plan is to use the fallback VPS rather than downgrade (Section 27.8).

### 23.3 Frontend packages

| Package | Verified version | Date | Peer or engine | Role | Decision |
|---|---|---|---|---|---|
| `vue` | 3.5.43 | 2026-09-30 | | Framework | Use |
| `vite` | 8.3.3 | 2026-10-06 | Node 20.19+ or 22.12+ | Build | Use |
| `@vitejs/plugin-vue` | 6.0.9 | 2026-09-14 | Vite 5 to 8 | SFC support | Use |
| `vue-router` | 5.3.1 | 2026-09-02 | Vue 3.5.34+, Vite 7.3 or 8 (for file routing) | Routing | Use |
| `pinia` | 4.0.3 | 2026-08-12 | Vue 3.5.11+, TypeScript 5.6+ | State | Use |
| `@tanstack/vue-query` | 5.104.1 | 2026-10-02 | Vue 3.3+ | Server state | Use |
| `typescript` | **6.0.3 pinned** | | | Types | Use 6.0.x. 7.0.2 exists, but vue-tsc 3.3.7 failed on it (GitHub discussion 2026-07-10). Re-check before freeze (ADR-13) |
| `vue-tsc` | 3.3.12 | 2026-10-02 | TypeScript >= 5.0.0 | Type check | Use |
| `vite-plugin-pwa` | 2.0.0 | 2026-10-03 | Vite up to 8, workbox 7.4.1, Node 20.19+ | PWA | Use |
| `workbox-window`, `workbox-build` | 7.4.1 | 2026-05-04 | | Service worker | Use |
| `@vite-pwa/assets-generator` | 2.0.0 | 2026-09-22 | | Icon generation | Dev |
| `dexie` | 4.4.6 | 2026-09-10 | | IndexedDB | Use |
| `tailwindcss`, `@tailwindcss/vite` | 4.3.3 | 2026-09-25 | Vite 5 to 8 | CSS | Use |
| `shadcn-vue` | 2.8.2 | 2026-08-08 | Tailwind 4.3.2+, Reka UI 2.10.1+ | Component source | Use (copied into the repo) |
| `reka-ui` | 2.11.0 | 2026-10-05 | | Accessible primitives | Use |
| `lucide-vue-next` | 1.0.0 | 2026-05-15 | | Icons | Use |
| `clsx` | 2.1.1 | 2026-09-18 | | Class helper | Use |
| `tailwind-merge` | 3.7.0 | 2026-09-13 | | Class merge | Use |
| `class-variance-authority` | 0.7.1 | 2024-11-26 | | Variants | Use (shadcn-vue standard, not updated since 2024) |
| `@vueuse/core` | 15.0.0 | 2026-09-16 | | Composables | Use |
| `zod` | 4.6.5 | 2026-10-02 | | Validation | Use |
| `vee-validate`, `@vee-validate/zod` | 4.15.1 | 2026-03-04 and 2025-06-07 | | Forms | Optional. `@vee-validate/zod` was last published 2025-06-07, so confirm Zod 4 support in a spike or skip it and use plain Zod |
| `laravel-echo` | 2.5.0 | 2026-09-08 | pusher-js | Realtime client | Use |
| `@laravel/echo-vue` | 2.5.0 | 2026-09-08 | | Vue composables | Use |
| `pusher-js` | 8.6.0 | 2026-07-23 | | Protocol client for Reverb | Use |
| `laravel-vite-plugin` | 3.2.0 | 2026-08-11 | Vite ^8 | Panel assets | Use for the Laravel side |
| `vitest` | 5.0.3 | 2026-09-30 | Vite 6.4, 7 or 8 | Unit tests | Use |
| `@vue/test-utils` | 2.5.1 | 2026-09-16 | | Component tests | Use |
| `@playwright/test` | 1.63.0 | 2026-10-06 | | E2E and PWA offline tests | Use |
| `@axe-core/playwright` | 4.13.0 | 2026-10-06 | | Accessibility checks | Use |
| `msw` | 3.0.2 | 2026-10-03 | | API mocks | Optional |
| `eslint` | 10.12.0 | 2026-10-02 | | Lint | Use |
| `chart.js`, `vue-chartjs` | 4.5.1, 5.3.4 | 2025-10-13, 2026-07-07 | | Charts | Stretch. MVP uses CSS bars. Chart.js has not changed since Oct 2025 |
| `compressorjs`, `browser-image-compression` | 1.4.0, 2.0.2 | 2026-10-01, 2023-03-06 | | Image resize | Not used. Native canvas instead (ADR-15). `browser-image-compression` is stale since 2023 |

Rejected UI libraries (ADR-07): PrimeVue 5.0.2, Nuxt UI 4.11.3 (large peer list aimed at Nuxt), Vuetify 4.2.4. `web-push` (npm) 3.6.7 from 2024 is not used because Laravel sends push from PHP.

### 23.4 Architecture decision records

| ADR | Decision | Reason | Rejected options |
|---|---|---|---|
| ADR-01 | One Laravel app as a modular monolith with Feature-Action slices | Small team, one deploy, strong boundaries without microservice cost | Microservices, a single flat app |
| ADR-02 | Laravel 13.34.0 on PHP 8.4 floor, 8.5 preferred | Current major with support to 2028. Pest 5 needs 8.4 | Laravel 12 (bug fixes end 2026-08-13 per support table), PHP 8.3 |
| ADR-03 | Four Filament 5 panels in one app | Verified: one provider per panel, `discoverResources`, per-panel `canAccessPanel` | One panel with role-based menus (weaker isolation) |
| ADR-04 | MariaDB 11.8 LTS, MySQL 8.4 LTS accepted | Your usual stack. Laravel 13 supports both. Row-level locking and JSON are enough | PostgreSQL (fine, but the host is unknown and your stack is MySQL family) |
| ADR-05 | `database` driver for queue, cache and sessions in MVP, Valkey optional | The host may not allow extra daemons. Load is low (Section 27.2). Laravel notes the database queue is not recommended for high volume, which this is not | Redis plus Horizon (needs a daemon) |
| ADR-06 | Reverb for staff and volunteers. Polling for the public page | About 120 sockets in total. Public traffic does not need sockets | Sockets for every public visitor |
| ADR-07 | shadcn-vue + Reka UI + Tailwind 4 for the three Vue apps | Small bundles, accessible primitives, tokens map to the design system, components live in the repo | PrimeVue, Vuetify, Nuxt UI |
| ADR-08 | npm workspaces monorepo: 3 apps (volunteer, judge, public) and shared packages | Shared offline queue and API client, small public bundle, one repo | One combined SPA (public page would carry PWA code), three separate repos |
| ADR-09 | Sanctum tokens for the PWAs, sessions for panels, PIN to token for judges | Verified in Sanctum docs: token abilities and expiry. Tokens suit offline replay | Cookie SPA auth for PWAs (needs the same site and CSRF handshake offline) |
| ADR-10 | `spatie/laravel-permission` 8.3.0 with explicit policies. Shield optional | Roles are few (5). Policies are tested by the access matrix test | Shield-generated policies as the only control |
| ADR-11 | Custom append-only `audit_log` table | Needs transaction-bound writes, reasons and diffs by design. Activitylog 5 needs PHP 8.4 and is built for model events | Spatie activitylog |
| ADR-12 | `vite-plugin-pwa` 2.0.0 with `injectManifest` and Dexie 4.4.6 | Custom sync logic in the worker and a typed IndexedDB layer | `generateSW` only (no custom sync), localStorage |
| ADR-13 | TypeScript 6.0.3, not 7.x | vue-tsc failed on 7.0.2 as of 2026-07-10. Re-check for newer vue-tsc before the freeze | TypeScript 7 |
| ADR-14 | DomPDF for PDFs, Laravel Excel for Excel | Pure PHP, no Chromium on a small server | Browsershot or `spatie/laravel-pdf` with Chromium (heavy) |
| ADR-15 | Client-side canvas resize. Intervention Image only for thumbnails | Saves bandwidth. No stale client library | `browser-image-compression` (last published 2023) |
| ADR-16 | Pest arch tests enforce feature isolation. Deptrac is the fallback | Already in the stack, no extra tool | Deptrac first |
| ADR-17 | Notification channels in layers: Reverb, database notifications, then Telegram and web push | Core path needs no outside service | Messenger first |
| ADR-18 | Public release by a minute scheduler and a timestamp | Survives restarts, easy to audit | Two-hour delayed queue job |
| ADR-19 | Pest 5 for PHP, Vitest 5 and Playwright 1.63 for the frontend | Matches stack | |

### 23.5 Spikes that must finish in Phase 0

| ID | Question | Pass condition |
|---|---|---|
| S1 | Can `/broadcasting/auth` serve both panel sessions and PWA tokens? | One test per guard passes |
| S2 | Do Filament 5 action closures inject our Action classes from the container? (The Gemini sample assumes yes.) | A table action calls `ApproveResultAction` with no manual `app()` call, or the fallback `app()` call is documented |
| S3 | Does the offline outbox survive app kill and airplane mode on a real iPhone and a low-end Android? | 20 queued items sync once each with no duplicates |
| S4 | Does `vue-tsc` 3.3.12 pass with TypeScript 6.0.3 on the three apps? | Clean type check |
| S5 | Does the target host run PHP 8.4 or 8.5 with extensions and allow queue worker, Reverb and cron? | Checklist in Section 27.6 answered |
| S6 | Is Filament 5 `discoverResources` with the feature-per-panel folders working with Livewire component discovery? | Panels load their resources |
| S7 | Do Pest 5 and `pest-plugin-browser` run on the dev machines and CI image? | Green sample test |

---

## 24. Project and repository structure

### 24.1 Repository layout

```text
trackbase/
  app/
    Features/                  (Section 19.6)
    Shared/
      Core/                    BaseAction.php, Result helpers
      Support/                 Money-free helpers, Clock interface
    Providers/
      AppServiceProvider.php
      Filament/                JpgPanelProvider.php, SsgPanelProvider.php, CoaPanelProvider.php, TvpPanelProvider.php
  bootstrap/providers.php      (lists feature providers)
  config/
  database/
    seeders/                   DepartmentSeeder, CategorySeeder, VenueSeeder, SampleEventSeeder
  public/
    volunteer/ judge/ board/   (built frontend output)
  resources/
    css/ filament themes
  routes/
    channels.php api.php console.php
  tests/
    Arch/ Feature/ Unit/ Browser/
  frontend/
    package.json               (npm workspaces)
    apps/
      volunteer/
        src/features/{auth,events,results,outbox,history}/
        src/shared/
      judge/
        src/features/{auth,rounds,scoring}/
      public/
        src/features/{standings,recent}/
    packages/
      api-client/              typed fetch, problem+json, idempotency
      offline-queue/           Dexie schema, sync engine
      ui/                      shadcn-vue components, tokens
      echo/                    Echo wrapper
  deploy/
    nginx.conf.example
    supervisor.conf.example
    deploy.sh
  .github/workflows/ci.yml
  docs/
    PRD (this file), runbook, training
```

### 24.2 Frontend feature layout

Each app follows the same pattern as the backend: `api/`, `components/`, `composables/`, `stores/`, `types/` inside each feature. Cross-feature imports go through the feature's `index.ts` only.

### 24.3 Conventions

| Topic | Rule |
|---|---|
| PHP | `declare(strict_types=1)`, `final` classes by default, readonly DTOs, guard clauses, no nested ifs beyond two levels |
| Naming | Actions end in `Action`. One public method `execute` |
| Events | Past tense (`ResultApproved`) |
| Branching | `main` protected. Short-lived feature branches. Squash merge |
| Commits | Conventional commits |
| CI gates | Pint, Larastan level max, Pest (unit, feature, arch), Vitest, vue-tsc, ESLint, Playwright smoke, axe |
| Releases | Tag per deployable build. Release notes in the repo |
| Secrets | `.env` only on the server. Nothing in the repo |

---

## 25. Security and threat model

### 25.1 Assets and trust boundaries

| Asset | Why it matters | Owner |
|---|---|---|
| Official standings and result history | The product's purpose. A wrong or forged result is the worst outcome | COA |
| Unreleased results (before the public delay ends) | Early leaks spoil the event | COA, SSG |
| Judge scores and PINs | Blind judging must hold | SSG |
| Staff accounts | Entry point to every panel | JPG |
| Audit log | Proof that COA decisions were honest | COA |
| Participant names | Personal data under the Data Privacy Act | SSG |

Trust boundaries: public internet to nginx, nginx to Laravel, Laravel to database, browser to Reverb, PWA offline store to server. The offline store on a volunteer phone is treated as untrusted input when it syncs.

### 25.2 STRIDE table

| Threat | Example | Control | Test |
|---|---|---|---|
| Spoofing | Volunteer shares a token or a judge shares a PIN | Per-user tokens, token expiry, PIN lockout after 5 failures (value is a default, OI-41), SSG can reset and revoke | Feature test on lockout and revoke |
| Spoofing | Panel login brute force | Laravel rate limiter on login, strong password rule, optional 2FA for COA and JPG (Filament supports multi-factor, verify in spike S6) | Throttle test |
| Tampering | Volunteer edits a result after approval | Approved and Locked versions are immutable, changes only create a new version through COA (Section 14) | State machine tests T1 to T12 |
| Tampering | Replayed offline request creates a duplicate | Idempotency key per submission with a unique index | Duplicate replay test |
| Tampering | Two COA members act at once | Optimistic concurrency with a version column, loser sees a conflict message | Concurrent approval test |
| Repudiation | COA denies a correction | Append-only audit rows with actor, reason, before and after, optional hash chain | Audit completeness test |
| Information disclosure | Judge sees other judges' scores | Judge API returns only own scores, scores stored per judge and never joined in judge endpoints | Access matrix test (Section 11) |
| Information disclosure | Public JSON reveals unreleased result | Snapshot builder reads only the official version whose release time has passed | Release boundary test |
| Information disclosure | Verbose errors | `APP_DEBUG=false` in production, Sentry scrubs request bodies | Config check in CI |
| Denial of service | Flood of public requests | nginx microcache and static JSON, rate limit on API zones | k6 plan (27.7) |
| Denial of service | Reverb overload | Public page never opens sockets | Architecture rule |
| Elevation of privilege | SSG user opens the COA panel | `canAccessPanel` per panel and policies per action | Access matrix test across all panels |
| Elevation of privilege | Mass assignment on role or department | Explicit DTOs, `$fillable` lists, no `unguarded` | Static check and review |

### 25.3 Abuse cases

| ID | Abuse | Response |
|---|---|---|
| AB1 | A department member bribes a volunteer to change a number | Volunteers cannot approve. COA sees the audit trail and the volunteer's edit window is short (10 minutes default, OI-14) |
| AB2 | A volunteer enters the wrong department | COA rejects or corrects with a reason. Correction is flagged on the version |
| AB3 | A judge tries to read other scores through the API | Endpoint does not exist. Test proves no cross-judge query |
| AB4 | A staff phone is lost | JPG or SSG revokes the token. Next sync fails with 401 and the device clears its queue after showing the user which items were unsent |
| AB5 | Someone screenshots the board early | Not preventable. The release delay applies to the system, not to people |
| AB6 | JPG impersonates a user for debugging | Not provided. Not recommended because it breaks the audit promise. JPG resets credentials instead |

### 25.4 Controls checklist

| Area | Control |
|---|---|
| Transport | HTTPS only, HSTS, TLS from the university or Let's Encrypt |
| Passwords | Hashing by Laravel default (bcrypt or Argon2 as configured), minimum length 12 for staff (default, OI-41) |
| Sessions | Secure and HttpOnly cookies, `SameSite=Lax`, session timeout configurable |
| Tokens | Sanctum tokens with abilities and expiry. Judge token scoped `judge:event:{id}` |
| Headers | CSP, `X-Content-Type-Options`, `Referrer-Policy`, frame protection |
| Input | Form requests, DTO validation, output escaping by Blade, Vue and Filament |
| Uploads | Images only, size cap, re-encoded server side, stored outside the web root or under a non-executable path |
| Secrets | `.env` on the server, rotated after the event |
| Dependencies | Composer audit and npm audit in CI, Dependabot or equivalent weekly |
| Logging | Request IDs, auth events, no PINs or tokens in logs |
| Backups | Encrypted, tested restore (27.9) |
| Admin | At least two JPG accounts so one lockout does not stop the event |

### 25.5 Release and snapshot integrity

The public snapshot is generated by one Action from the official versions, written atomically (temp file then rename), and carries `generated_at` and an `etag`. The scheduler `uss:release-due` runs every minute, publishes versions whose `release_at` has passed, and rebuilds the snapshot. If the scheduler stops, the board freezes and does not leak. Pulse or a health check pings `uss:release-due` last-run time and alerts JPG when it is older than 3 minutes.

---

## 26. Privacy and compliance

This section is engineering guidance, not legal advice. NDDU's data protection officer or legal office decides (OI-38).

### 26.1 Applicable law

| Item | Finding | Source |
|---|---|---|
| Statute | Republic Act 10173, Data Privacy Act of 2012 | Official Gazette, NPC site |
| Regulator | National Privacy Commission (NPC) | privacy.gov.ph |
| Breach notification | Notify the NPC and affected people within 72 hours of knowledge of a breach involving sensitive or likely harmful personal data (NPC Circular 16-03 as found in research, verify the current circular with the DPO) | Appendix F |
| Penalties | Criminal and civil liability exists in the Act. Details are for the DPO | Appendix F |

### 26.2 Data inventory

| Data | Subject | Purpose | Sensitivity | Retention (proposed) |
|---|---|---|---|---|
| Staff name, email, role, department | Staff and volunteers | Login and audit | Personal | Until the edition is archived plus the period set by OI-25 |
| Judge name, handle, PIN hash | Judges | Scoring access | Personal | Same |
| Participant name, department, category | Participants | Results and standings | Personal | Same |
| Scores and results | Participants | Official record | Personal | Permanent for official results, per SSG policy (OI-25) |
| Device push subscriptions, Telegram chat IDs | Staff | Notifications | Personal | Deleted when the user opts out or the edition closes |
| Audit log | Staff | Accountability | Personal | Same as results |
| Photos (if allowed) | Participants | Record | Personal, consent needed | Not in MVP unless OI-39 approves |

No grades, health, or government ID numbers are collected. The seeded student data stays out of MVP unless SSG supplies rosters (OI-40).

### 26.3 Principles applied

| Principle | Design response |
|---|---|
| Transparency | A short privacy notice on the staff login page and the public page footer |
| Legitimate purpose | Data is used for scoring and standings only |
| Proportionality | Participants are stored by name and department only. The public page shows department standings and, if SSG approves, placement names (OI-45) |
| Minimization | No birth dates, addresses or contact numbers for participants |
| Security | Section 25 controls |
| Access and correction | JPG processes requests through SSG. COA corrections follow Section 14 |
| Processors | The university server or VPS provider and Sentry are processors. A data sharing note is needed if a VPS abroad is used (OI-38) |

### 26.4 Breach response

| Step | Owner | Time |
|---|---|---|
| Detect and contain (revoke tokens, rotate secrets, take the site offline if needed) | JPG | Immediately |
| Assess scope from audit log and server logs | JPG, COA | Within 24 hours |
| Inform the DPO | SSG | Within 24 hours |
| NPC and data subject notice if required | DPO | Within 72 hours of knowledge |
| Post-incident review | All | Within one week |

---

## 27. Infrastructure and server sizing

### 27.1 Method and honesty note

The host is unknown (OI-35) and attendance numbers are not provided (OI-37). Every figure below is an **estimate from a stated workload model**. It has not been measured. The load test in 27.7 replaces these numbers with measurements before the event.

### 27.2 Workload model

| Input | Assumed value | Basis |
|---|---|---|
| Staff panel users online at peak | 30 | JPG 3, SSG 12, COA 5, TVP 10 (assumption) |
| Volunteers online at peak | 60 | Roughly one per active venue and a few floaters (assumption) |
| Judges online at peak | 30 | A few events judged at once (assumption) |
| Reverb sockets (staff and volunteers) | 120 | Sum with margin for second devices |
| Public viewers at peak | 1,500 | A student body check in the CHS context. The real number is unknown (OI-37) |
| Public snapshot size | about 20 KB uncompressed, about 5 KB gzip | 5 departments, standings, 50 recent results |
| Public polling interval | 15 s default (SSG setting) | Section 16 |
| Result submissions at peak | 2 per minute | 10 events finishing across an hour |
| Judge score entries at peak | 15 per minute | 30 judges, one entry every 2 minutes |
| Panel requests per active staff user | 1 per 5 seconds | Filament and Livewire chatter |

### 27.3 Derived load

| Metric | Arithmetic | Result |
|---|---|---|
| Public requests per second | 1,500 viewers / 15 s | 100 req/s |
| Public bandwidth, worst case no 304s | 100 req/s x 5 KB gzip | about 0.5 MB/s, about 4 Mbps |
| Public bandwidth without gzip | 100 x 20 KB | about 2 MB/s, about 16 Mbps |
| Public PHP load | Served by nginx from a static file with microcache | 0 PHP requests while the file exists |
| Panel and API requests per second | (30 + 60 + 30) / 5 s | 24 req/s |
| Busy PHP workers | 24 req/s x 0.15 s average | about 3.6 workers |
| Database writes | (2 + 15) per minute plus audit rows | under 1 write per second |
| Reverb messages | Each result event goes to 120 sockets | under 5 messages per second |

The public page is the largest request count but the cheapest to serve. The expensive part is Filament pages, and 24 req/s is modest for 4 workers.

### 27.4 Memory budget

| Component | Estimate |
|---|---|
| OS and agents | 400 MB |
| nginx | 50 MB |
| PHP-FPM, 12 workers at about 60 MB | 720 MB |
| MariaDB with a small buffer pool | 512 MB |
| Reverb process | 150 MB |
| Queue worker and scheduler | 150 MB |
| Cache (database driver, no daemon) | 0 MB |
| Headroom for spikes | about 1 GB |
| **Total** | about 3 GB |

### 27.5 Server specs

| Tier | vCPU | RAM | Disk | Bandwidth | Notes |
|---|---|---|---|---|---|
| **Absolute minimum** | 2 | 4 GB | 40 GB SSD | 10 Mbps up | Works for the model above with 8 PHP workers and a small database. No margin. Not for a stage-day with an unknown crowd |
| **Recommended** | 4 | 8 GB | 80 GB SSD | 50 Mbps up | Matches the common 4 GB to 8 GB cloud sizes and leaves headroom for backups and deploys |
| **Comfortable** | 4 | 16 GB | 160 GB SSD | 100 Mbps up | Allows Valkey, bigger buffer pool and a second queue worker |

A 2 GB machine is not recommended. It may survive with swap but swapping during the event is a failure mode.

Software needs: PHP 8.4 or 8.5 with extensions (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `pcntl` for Reverb), MariaDB 11.8 or MySQL 8.4, nginx, supervisor or systemd for the queue worker and Reverb, cron for the scheduler, outbound HTTPS for Telegram and push.

### 27.6 What breaks first

| Order | Bottleneck | Symptom | Mitigation |
|---|---|---|---|
| 1 | Open file limit on Reverb | New sockets refused above the limit | Raise `ulimit -n` and the service limit. Checked in S5 |
| 2 | PHP-FPM workers | Panel pages slow | Raise `pm.max_children` within RAM |
| 3 | Database connections | Errors under many workers | Keep workers under the connection limit |
| 4 | Upload bandwidth | Public page slow on a shared campus link | Microcache, gzip, 304s, longer public poll interval |
| 5 | Scheduler stops | Board freezes | Alert on last run time |
| 6 | Disk full | Writes fail | Log rotation, alerts at 80 percent |

### 27.7 Load test plan

| Item | Plan |
|---|---|
| Tool | k6 2.3.0 (verified on npm and GitHub release list, Appendix F) |
| Scenarios | (a) 1,500 virtual users polling `standings.json` at 15 s. (b) 120 websocket clients. (c) 60 volunteers submitting results and 30 judges submitting scores. (d) COA approval storm of 20 approvals in a minute |
| Pass criteria | Public p95 under 300 ms. API p95 under 800 ms. Error rate under 1 percent. Release to public in under 90 seconds after the scheduled time |
| When | Phase 3 on staging, again after the code freeze on the real host |
| Output | Results table in the Appendix, update 27.5 with measured numbers |

### 27.8 University IT checklist and fallback VPS

Questions for NDDU IT (OI-35, OI-36):

| # | Question | Needed answer |
|---|---|---|
| 1 | Is a VM or shared hosting offered | VM with root or sudo |
| 2 | vCPU, RAM, disk, bandwidth available | Meets 27.5 |
| 3 | PHP version available | 8.4 or 8.5 |
| 4 | Can we run long-lived processes (queue, Reverb) | Yes |
| 5 | Can we open a websocket port or proxy `/app` through nginx | Yes |
| 6 | Cron access | Yes |
| 7 | Domain and TLS | Subdomain such as the event site, TLS certificate |
| 8 | Outbound HTTPS to Telegram and push services | Allowed |
| 9 | Campus network upload and Wi-Fi capacity at venues | Stated |
| 10 | Backup and snapshot policy | Stated |
| 11 | Who is on call during the event | Named contact |
| 12 | Is data stored on campus required by policy | Yes or no |

Fallback VPS (verified 2026-10-07):

| Provider | Plan | vCPU | RAM | Disk | Price | Source status |
|---|---|---|---|---|---|---|
| DigitalOcean Basic | 4 GiB | 2 | 4 GiB | 80 GiB | $24 per month | Verified on pricing page |
| DigitalOcean Basic | 8 GiB | 4 | 8 GiB | 160 GiB | $48 per month | Verified on pricing page |
| DigitalOcean Basic | 2 GiB | 1 | 2 GiB | 50 GiB | $12 per month | Verified, below the minimum, not recommended |
| Hetzner CPX | CPX22 (EU), CPX32 (EU) | 2, 4 | 4 GB, 8 GB | 80 GB, 160 GB | Not verified, the page did not display prices | Check before use. The EU location adds latency for the Philippines |

DigitalOcean lists Singapore among its data centers (pricing page does not state per-region price differences). Per-second billing applies from 2026-01-01 so a one-month event costs less than the monthly figure if destroyed after.

### 27.9 Backups and restore

| Item | Rule |
|---|---|
| Tool | `spatie/laravel-backup` 10.3.3 |
| Frequency | Nightly before the event, every 15 minutes on event days (database only) |
| Destination | Off-server (campus storage or object storage) |
| Restore test | Full restore on staging in Phase 3 and again before the freeze |
| RPO and RTO targets | 15 minutes and 30 minutes on event days (proposal, OI-42) |
| Encryption | Encrypted archive, key held by JPG and SSG |

### 27.10 Environments and deployment

| Environment | Purpose |
|---|---|
| Local | Development, Sail or native |
| Staging | Mirror of production, used for Rehearsal edition and load tests |
| Production | Event use |

Deployment: pull the tagged release, `composer install --no-dev --optimize-autoloader`, run migrations, `php artisan optimize`, restart queue and Reverb through supervisor, swap frontend builds from CI artifacts. Rollback is the previous tag plus a database restore point taken before the migration. No deploys from the freeze (Nov 27) except fixes approved by COA and SSG liaison.

---

## 28. Testing strategy

### 28.1 Test pyramid

| Layer | Tool | What it covers | Target |
|---|---|---|---|
| Unit | Pest 5.3.0 | Standings function, tie policies, forfeit, judging methods, state machine guards | 100 percent of Section 12 and 13 worked examples |
| Feature | Pest with `pest-plugin-laravel` | Actions, policies, API endpoints, idempotency, release scheduler | Every FR with a Gherkin example |
| Architecture | Pest arch tests | Feature isolation, no cross-feature model imports, Actions only entry point | Section 19.5 rules all enforced |
| Static | Larastan 3.12.3 on PHPStan 2.3.0 level max | Types | Zero errors, no baseline growth |
| Browser (panels) | `pest-plugin-browser` 5.1.1 | Filament panels for COA approve, reject, correct | 5 key flows |
| Frontend unit | Vitest 5.0.3, Vue Test Utils 2.5.1 | Outbox logic, stores, formatters | Outbox state machine fully covered |
| E2E and offline | Playwright 1.63.0 | Volunteer and judge PWAs, offline submit, reconnect sync | S3 scenarios on real devices too |
| Accessibility | axe-core with Playwright | Contrast, labels, focus | No serious or critical issues |
| Load | k6 2.3.0 | Section 27.7 | Pass criteria met |

### 28.2 Golden tests for scoring

Section 12 examples A to F and Section 13 examples are stored as fixtures in Appendix H and run as data-driven tests. A scoring change cannot merge if any fixture fails. The standings function is pure, so property tests also check these invariants:

| Invariant | Statement |
|---|---|
| Determinism | Same inputs give the same output |
| Order independence | Shuffling input rows does not change standings |
| Conservation under ties | With `average` policy the sum of points awarded across tied places equals the sum of those places' configured points |
| Forfeit | A forfeit gets 0 points and ranks last, the others stay contiguous |
| Round isolation | Round results never change standings |

### 28.3 Critical flows to test by hand before every event

| # | Flow | Pass |
|---|---|---|
| 1 | Volunteer submits offline, reconnects, result appears once | Yes |
| 2 | COA approves, release delay passes, public board updates | Yes |
| 3 | COA corrects a score, audit shows before and after | Yes |
| 4 | Judge scores two events, cannot see other judges | Yes |
| 5 | SSG resets a judge PIN, old token fails | Yes |
| 6 | Scheduler stopped for 5 minutes, board did not leak and recovers | Yes |
| 7 | Restore from backup on staging | Yes |

### 28.4 Rehearsal edition

The Rehearsal edition kind (Section 20.7) runs a mock full day with fake events and fake departments, using real devices and real staff roles. Acceptance for go-live is a clean rehearsal at least one week before the freeze (Nov 20 checkpoint).

### 28.5 Definition of done

A story is done when its FR has passing feature tests, Pint and Larastan are clean, the access matrix test covers any new route, the audit rows exist for state changes, and the UI passes axe on the new screen.

---

## 29. Feasibility assessment

| Area | Verdict | Reason | Condition |
|---|---|---|---|
| Four Filament 5 panels in one Laravel 13 app | Feasible | Panel providers and `discoverResources` verified in Filament docs | Spike S6 |
| Feature-Action layout with Filament | Feasible with changes | Gemini sample needs corrections (Appendix G) | S2 |
| Reverb for 120 staff sockets | Feasible | Within a small server per Section 27 | Open file limit in S5 |
| Offline PWAs with outbox | Feasible, highest technical risk | Safari storage limits and eviction, background sync is not on iOS | S3 on real devices. Manual sync button always present |
| Judge blind scoring | Feasible | Per-judge scoping, no joins in judge endpoints | Access test |
| Public page from static JSON | Feasible and low risk | nginx microcache and polling | None |
| Release scheduler | Feasible | Laravel scheduler minute cadence | Cron access |
| Telegram notifications | Feasible | Official channel package 8.0.0 | Bot created, chat IDs captured |
| Messenger notifications | Not recommended | Group posting could not be confirmed, policies are restrictive | Use Telegram. OI-12 |
| Web push | Feasible with limits | iOS needs the PWA installed to the home screen | Document for volunteers |
| PHP 8.4 on the university host | Unknown | Host unknown | S5 and fallback VPS |
| Full MVP by Nov 27 solo | **Not feasible** | About 346 hours needed against about 160 hours available | Cut line (Section 7), solo-lite (about 212 hours) still exceeds capacity, so a second person or deeper cuts are needed |
| Solo-lite MVP by Nov 27 | **Risky** | About 212 hours vs about 160 | Needs scope cut to the MVP-1..8 core or extra help |
| Team of 2 to 3 | Feasible | Capacity matches the full MVP | Roles per 31.3 |
| Paper-only fallback | Always feasible | Printed score sheets and a spreadsheet | Section 30 |

Honest conclusion: the architecture is sound and the stack is current. The binding constraint is people and time, not technology. If the builder is alone, the realistic target is the core loop (volunteer submit, COA verify, standings, public page) with Filament panels only, and the judge PWA, notifications and exports move to later releases.

---

## 30. Risk register and contingencies

Scale: likelihood and impact L, M, H.

| ID | Risk | L | I | Mitigation | Contingency | Owner |
|---|---|---|---|---|---|---|
| R1 | Solo capacity is too small for scope | H | H | Cut line, weekly burn-down, Nov 20 checkpoint | Fallback A (core loop only), then Fallback B | JPG |
| R2 | Judging formula never decided | H | M | Method is configurable (average, trimmed mean, rank sum). Flagged per event as TBD | COA ranks by hand and enters final ranking | SSG |
| R3 | University host lacks PHP 8.4 or processes | M | H | S5 early, fallback VPS | Rent a VPS (27.8) | JPG |
| R4 | Wi-Fi is bad at venues | H | H | Offline PWAs, manual sync, small payloads | Paper sheets entered later by COA | Volunteers |
| R5 | iOS PWA offline quirks | M | M | S3 on real iPhones, sync button | Android devices for volunteers | JPG |
| R6 | Wrong result approved | L | H | Corrections with audit, reopen flow | Reopen, supersede, announce | COA |
| R7 | Early leak of results | M | M | Release delay and scheduler | Disable public page, post manually | SSG |
| R8 | Scheduler or queue dies on event day | M | H | Health alerts, supervisor restarts | Run `uss:release-due` manually, runbook step | JPG |
| R9 | Data loss | L | H | Backups every 15 minutes on event days, restore test | Restore, replay from volunteer outboxes | JPG |
| R10 | Privacy complaint | L | M | Minimal data, notice, DPO involved | Take down the page, follow 26.4 | SSG |
| R11 | Scope creep from late requests | H | M | Freeze Nov 27, change control by SSG and JPG | Defer to next edition | JPG |
| R12 | Key person unavailable | M | H | Two JPG accounts, runbook, handover doc | Fallback B | SSG |
| R13 | Dependency breaks (TypeScript 7, Filament minor) | M | L | Pin versions, lockfiles, CI | Roll back the pin | JPG |
| R14 | Training time too short | M | M | 20-minute volunteer drill, laminated cheat sheet | Floater volunteers coach | SSG |
| R15 | Disputes over tie rules | M | M | Tie policy configurable and recorded per event | COA ruling logged in audit | COA |

### 30.1 Fallback ladder

| Level | Trigger | What runs |
|---|---|---|
| Normal | Everything healthy | Full USS |
| Fallback A | Nov 20 checkpoint shows under 70 percent of core loop done | Core loop only (events, results, verification, standings, public page) |
| Fallback B | Nov 27 freeze and the core loop is not stable | Google Sheets and Google Forms. Volunteers submit through a Form, COA verifies in a Sheet, a formula tab computes standings, a published sheet is the board |
| Paper-only | Network or system down on the day | Printed score sheets, COA signs, standings entered later |

---

## 31. Delivery plan

### 31.1 Calendar (dates are the user's assumption, event date is an open item OI-43)

| Phase | Dates | Output |
|---|---|---|
| 0 Foundations and spikes | Oct 7 to Oct 18 | Repo, CI, panels skeleton, spikes S1 to S7 done, host answer |
| 1 Core data and scoring | Oct 19 to Nov 1 | Events, departments, results, versions, standings function with golden tests |
| 2 Verification and public | Nov 2 to Nov 15 | COA panel, release scheduler, public snapshot and page |
| 3 PWAs and hardening | Nov 16 to Nov 27 | Volunteer PWA, offline sync, load test, backup restore. **Checkpoint Nov 20**, **freeze Nov 27** |
| 4 Rehearsal and training | Nov 28 to Dec 5 | Rehearsal edition, volunteer and COA training, runbook drill |
| 5 Buffer and go-live prep | Dec 6 to Dec 11 | Final backup and restore check, device checks, bug fixes approved by COA and SSG liaison only |
| 6 Event and support | Dec 12 to Dec 19 (the date range given in the information file, not final, OI-43) | Event days, on-call, after-action notes |

R2 items (judge PWA, notifications beyond in-app, PDF and Excel, pulse) land only if the Nov 20 checkpoint is green.

### 31.2 Spikes

| ID | Question | Time box | Phase | Decision date |
|---|---|---|---|---|
| S1 | Broadcasting auth for sessions and tokens | 4 h | 0 | Oct 11 |
| S2 | Filament action injection | 3 h | 0 | Oct 11 |
| S3 | Offline outbox on real devices | 8 h | 0 and again in 3 | Oct 18 |
| S4 | vue-tsc with TypeScript 6.0.3 | 1 h | 0 | Oct 9 |
| S5 | Host capability checklist | 2 h plus waiting | 0 | Oct 14 |
| S6 | Feature-per-panel discovery and multi-factor in Filament | 4 h | 0 | Oct 14 |
| S7 | Pest 5 and browser plugin on CI | 2 h | 0 | Oct 11 |

### 31.3 Staffing plans

| Plan | People | Scope | Hours per person to Nov 27 | Verdict |
|---|---|---|---|---|
| Solo-lite | 1 (the user) | Core loop and panels, no judge PWA, in-app notifications only | about 212 needed vs about 160 available | Not enough without cutting more |
| Solo-core | 1 | MVP-1..8 only | about 150 | Fits |
| Pair | 2 | Full MVP | about 173 each | Fits at about 24 h per week each |
| Team 4+ | 4 | Full MVP and R2 items | about 90 each | Comfortable. Roles: backend, panels, PWAs, QA and training |

Capacity assumption: about 22 hours per week over 7.3 weeks gives about 160 hours. The real figure is the builder's to confirm (OI-44).

### 31.4 Estimate by module (hours, rough)

| Module | Hours |
|---|---|
| Foundations, auth, panels, CI | 40 |
| Events, departments, categories, venues | 30 |
| Results, versions, state machine, audit | 55 |
| Standings and tie rules with tests | 35 |
| COA panel flows | 30 |
| Public snapshot, scheduler and page | 30 |
| Volunteer PWA with offline | 50 |
| Judge PWA and judging methods | 35 |
| Notifications | 20 |
| Reports and exports | 12 |
| Testing, load test, hardening, docs | 9 (plus testing inside each module) |
| **Total full MVP** | about 346 |

Numbers are planning estimates, not commitments.

### 31.5 Milestone exit criteria

| Milestone | Exit |
|---|---|
| End of Phase 0 | All spikes answered, host decided |
| End of Phase 1 | All Section 12 examples pass |
| End of Phase 2 | COA can approve and the public board updates after the delay |
| Nov 20 checkpoint | Core loop works end to end on staging, go or fallback decision |
| Nov 27 freeze | Load test passes, restore tested, no open critical defects |
| Dec 5 | Clean rehearsal |

---

## 32. Event-day runbook

### 32.1 Roles

| Role | Person | Duty |
|---|---|---|
| Incident lead | JPG lead | Decides fallback |
| COA desk | COA members | Verify and correct results |
| SSG liaison | SSG officer | Announcements, changes to public delay |
| Floaters | Volunteers | Help volunteers with phones |

### 32.2 Timeline

| When | Action |
|---|---|
| T minus 1 day | Backup, restore check, scheduler and queue health green, devices charged, tokens checked, printed paper kit packed |
| T minus 2 hours | Smoke test of the seven flows (28.3), Wi-Fi check at each venue |
| Event start | Pulse and health page open on the incident lead's phone |
| During events | COA verifies in order, SSG watches board, JPG watches health |
| Event end | Final backup, standings export, lock the day's events |
| T plus 1 day | After-action notes, rotate secrets, archive the edition |

### 32.3 Incident table

| Incident | First action | Then |
|---|---|---|
| Board not updating | Check scheduler last run, run `uss:release-due` by hand | Restart scheduler, then queue |
| Volunteer cannot submit | Check outbox state on device, press sync | Move to paper kit, COA enters later |
| Judge locked out | SSG resets PIN | Issue a new token |
| Wrong result published | COA reopens and corrects | SSG announces the correction |
| Server down | Switch to fallback VPS if prepared | Paper-only if no network |
| Data suspect | Stop approvals | Restore to the last good backup, replay from outboxes |

### 32.4 Paper kit

Printed score sheets (Appendix D), pens, event lists, the department list, an offline copy of the standings spreadsheet, and phone numbers for COA, SSG and JPG.

---

## 33. Training plan

| Audience | Format | Length | Content | Proof |
|---|---|---|---|---|
| Volunteers | Hands-on drill on the Rehearsal edition | 20 minutes | Login, find event, submit, offline icon, sync button, edit window | Each volunteer submits one test result |
| Judges | Short demo | 15 minutes | Handle and PIN, scoring screen, blind rule | Each judge scores a sample |
| COA | Walkthrough | 45 minutes | Review queue, approve, reject, correct with reason, reopen, audit | Each member completes the three actions |
| SSG | Walkthrough | 30 minutes | Events, points, tie policy, public delay, PIN reset | SSG sets one event from scratch |
| TVP | Walkthrough | 15 minutes | Read-only views and labels | |
| JPG | Runbook drill | 60 minutes | Incident table, backup restore | One restore and one scheduler recovery |

Materials: a one-page laminated cheat sheet per role, a short screen recording per role (made during rehearsal), and a FAQ.

---

## 34. Maintenance and handover

| Topic | Plan |
|---|---|
| After the event | Archive the edition, export results, freeze the database snapshot |
| Updates | Monthly Composer and npm update window outside event periods, run the full test suite |
| Version policy | Laravel 13 receives bug fixes to Q3 2027 and security to 2028-03-17. Plan a Laravel 14 upgrade after that. Filament 5 and Livewire 4 follow their own pages |
| Docs | PRD, runbook, training and ADRs live in the repo |
| Handover | A successor JPG team gets repo access, `.env` template, host notes, a 2-hour walkthrough and one rehearsal |
| Next edition | Create a new `edition_id`, reseed departments and events, reuse configuration |

---

## 35. Cost estimate

| Item | Low | Recommended | Notes |
|---|---|---|---|
| University hosting | 0 | 0 | If NDDU provides a VM |
| Fallback VPS (4 GiB, DigitalOcean) | $24 per month | $48 per month (8 GiB) | Verified prices, billing is per second since 2026-01-01 |
| Domain | Depends on the registrar | | Not researched, university subdomain preferred |
| Telegram bot | 0 | 0 | Free |
| Web push | 0 | 0 | No fee for the standard protocol |
| Sentry | Free tier terms not verified | | Check before use |
| Off-site backup storage | Campus storage or small object storage | | Price not researched |
| Printing paper kit and cheat sheets | Local print cost | | Not estimated |
| Developer time | Student volunteer | | Not costed |

Software licenses: all stack packages listed in Section 23 are open source or free for this use. Filament 5 core is free. Paid Filament plugins and Livewire add-ons are not used. Filament's license terms were not re-checked for this section, so confirm if distribution changes.

---

## 36. Decisions, open items and assumptions

### 36.1 Confirmed decisions (from the interview)

| ID | Decision | Source |
|---|---|---|
| D1 | 4 Filament 5 panels (JPG, SSG, COA, TVP) + 2 PWAs (volunteer, judge) + 1 public page | Interview round 1 |
| D2 | Departments are the 5 CHS White Wolves, BC Red Lions, CEAS Black Manta Rays, CEAT Orange Foxes and SHS Yellow Tamaraws, and they are fixed | Interview |
| D3 | Hosting on a university server and domain. Specs unknown, so this PRD states the absolute minimum from estimates (Section 27) | Interview |
| D4 | Notifications through all four: in-app (Reverb), web push, Messenger or Telegram bot, email | Interview |
| D5 | Both PWAs are offline-capable | Interview |
| D6 | COA is the only verifier. COA can approve, reject, or correct, always with an audit trail | Interview |
| D7 | Public delay has a fixed default, SSG can configure it | Interview |
| D8 | Judges must not see other judges' scores. TVP sees all unverified and verified scores, same as SSG. COA is the only verifier. Volunteers see their finished tasks | Interview |
| D9 | Formats are round-robin, rubric and rank-based. Mostly no elimination | Interview |
| D10 | Disqualification only if guidelines are not followed or no participant, at COA discretion. A volunteer can also record a forfeit. Forfeit gets no points | Interview |
| D11 | COA can change a rank or score for emergencies | Interview |
| D12 | Events have different rounds. Only the final ranking affects standings. Round results carry no weight | Interview |
| D13 | Points per event are set by SSG. Only final placement counts | Interview |
| D14 | Tie-break rule list is configurable | Interview |
| D15 | Judge PIN is per judge per event and SSG can reset it | Interview |
| D16 | NDDU green and gold for the interface. Department colors are for data only | Interview |
| D17 | Multi-edition support with a Rehearsal edition kind | Prompt and interview |

Judging combination formula: the user said "I'm not sure in this part. No guidelines as of the moment." This is recorded as OI-01 and OI-02, not as a decision. Timeline was given as "not sure, think of me", so the plan assumes one builder (OI-44).

### 36.2 Open items register

Priority: P1 blocks build or go-live, P2 needed before the freeze, P3 can wait.

| ID | Item | Default used in this PRD | Owner | Needed by | P |
|---|---|---|---|---|---|
| OI-01 | How judge scores combine into a final rank per event (average, trimmed mean, rank sum) | Engine supports all three, SSG picks per event | SSG | Nov 10 | P1 |
| OI-02 | Multi-stage contests such as Hiyas, and rubric weights per event | Per-event configuration, no default weights | SSG | Nov 10 | P1 |
| OI-03 | League points for round-robin (win, draw, loss) | 3, 1, 0 (ASSUMED) | SSG | Nov 10 | P2 |
| OI-04 | Head-to-head and rubric tie-break defaults | Rule list empty until SSG sets it | SSG | Nov 10 | P2 |
| OI-05 | Tie policy for points (average, share_higher, share_lower) | `average` (ASSUMED) | SSG | Nov 10 | P1 |
| OI-06 | Forfeit ranking (contiguous or leaving gaps) | Contiguous (ASSUMED) | SSG, COA | Nov 10 | P1 |
| OI-07 | Per-event points tables | None defined. SSG enters them | SSG | Nov 17 | P1 |
| OI-08 | Number of scoreable events and gender splits (individual or team, men or women categories) | Count in Appendix H is an upper bound | SSG | Oct 25 | P2 |
| OI-09 | Does JPG or any role need a read-only audit view for department representatives | No | SSG | Nov 10 | P3 |
| OI-10 | Export formats beyond PDF and Excel | PDF and Excel only | SSG | R2 | P3 |
| OI-11 | Should departments have a logged-in representative role | No, departments are data only | SSG | Nov 10 | P3 |
| OI-12 | Messenger or Telegram for group posts | Telegram. Messenger is stretch with no commitment | SSG, TVP | Nov 1 | P2 |
| OI-13 | Volunteer to event assignment model (per venue, per event or per day) | Per event, with floaters | SSG | Nov 10 | P2 |
| OI-14 | Volunteer edit window after submit | 10 minutes (ASSUMED) | COA | Nov 10 | P2 |
| OI-15 | Does the public page show placement names or departments only | Departments only | SSG | Nov 10 | P2 |
| OI-16 | Standings visibility for SSG, TVP, JPG, COA | All four see projected, labeled standings (ASSUMED, resolves a contradiction between the information file and the interview) | SSG, COA | Nov 1 | P1 |
| OI-17 | Is a score-sheet photo mandatory per result | Optional | COA | Nov 10 | P2 |
| OI-18 | Language of public page (English only or bilingual) | English | TVP | Nov 17 | P3 |
| OI-19 | Accessibility requirements beyond WCAG 2.2 AA targets | AA target | JPG | Nov 17 | P3 |
| OI-20 | Does COA see judge handles next to scores | Yes, with a setting to mask | COA | Nov 10 | P2 |
| OI-21 | COA quorum (one member or two) for approval | One member | COA | Nov 10 | P2 |
| OI-22 | Filipino labels in the UI | Not planned | SSG | R2 | P3 |
| OI-23 | Official department color values | Proposal in Section 18 | SSG, TVP | Nov 10 | P3 |
| OI-24 | Archive policy for closed editions | Read-only archive | SSG | Dec | P3 |
| OI-25 | Retention period for audit rows and score-sheet photos | Until the edition is archived (period not set) | DPO, SSG | Nov 17 | P2 |
| OI-26 | Domain name for the system | Example subdomain only | NDDU IT | Oct 25 | P2 |
| OI-27 | SSG request to unlock a judge's scores | Request record, COA acts | COA | Nov 10 | P2 |
| OI-28 | Late-result policy after the daily lock | COA may reopen with reason | COA | Nov 10 | P2 |
| OI-29 | Venue clash and rescheduling workflow | Out of scope. Schedule is edited by SSG | SSG | R2 | P3 |
| OI-30 | Sponsor or partner display on the public page | None | TVP | R2 | P3 |
| OI-31 | Email provider for staff mail | Not chosen. Email is last in channel order | JPG | Nov 17 | P3 |
| OI-32 | Shared team accounts versus individual accounts for volunteers | Individual | SSG | Nov 10 | P2 |
| OI-33 | Single sign-on with a university account | Not planned | NDDU IT | R2 | P3 |
| OI-34 | Feedback channel during the event | Telegram group | SSG | Nov 27 | P3 |
| OI-35 | University server specifications | Unknown. Section 27.5 minimum applies | NDDU IT | Oct 14 | P1 |
| OI-36 | PHP version and process permissions on the host | PHP 8.4 or 8.5 with long-lived processes | NDDU IT | Oct 14 | P1 |
| OI-37 | Expected attendance and public viewers | 1,500 peak (ASSUMED) | SSG | Nov 1 | P2 |
| OI-38 | DPO review of privacy notice and processors | Draft in Section 26 | NDDU DPO | Nov 17 | P1 |
| OI-39 | Are score-sheet or participant photos allowed | No photos of participants in MVP | DPO, SSG | Nov 17 | P2 |
| OI-40 | Are participant rosters supplied by SSG | No rosters. Entries are by department | SSG | Nov 1 | P2 |
| OI-41 | Security defaults (PIN lockout 5, password length 12, 2FA for COA and JPG) | As stated | COA, JPG | Nov 10 | P2 |
| OI-42 | Backup RPO and RTO targets | 15 and 30 minutes on event days | JPG, SSG | Nov 17 | P2 |
| OI-43 | Actual event dates. The information file says Dec 12 to 19 and notes it is not final | Dec 12 to 19, schedule logic tolerates changes | SSG | Oct 14 | P1 |
| OI-44 | Builder capacity and team size | About 160 hours solo to Nov 27 (ASSUMED) | JPG | Oct 14 | P1 |
| OI-45 | Show placement names on the public page | Departments only | SSG | Nov 10 | P2 |
| OI-46 | Whether non-competitive items (masses, services, ceremonies, parade, awarding) are scored | Not scored, may appear on the schedule with `is_scored = false` | SSG | Oct 25 | P2 |
| OI-47 | Whether partner-club events such as Likas Teatro Play are scored | Not scored until SSG confirms | SSG | Oct 25 | P2 |
| OI-48 | Who owns and maintains the system after the event | JPG, with a handover (Section 34) | JPG, SSG | Dec | P2 |
| OI-49 | Final 2026 event list | Last year's two schedules are reference data, events are fully data-driven | SSG | Oct 25 | P1 |

Traceability from the unknowns flagged in the prompt (U1 to U12):

| U | Open item |
|---|---|
| U1 Judging guidelines | OI-01 |
| U2 Hiyas structure | OI-02 |
| U3 Point values | OI-07 |
| U4 Final event list | OI-49 and OI-08 |
| U5 Event dates | OI-43 |
| U6 Team size and deadline | OI-44 and Section 31.3 |
| U7 Server specs | OI-35 and Section 27 |
| U8 Non-competitive items scored | OI-46 |
| U9 Partner-club events scored | OI-47 |
| U10 Messenger or Telegram | OI-12 |
| U11 Data privacy | Section 26 and OI-38 |
| U12 Ownership after the event | OI-48 |

### 36.3 Interview status

| Round | Topic | Status |
|---|---|---|
| 1 | Panels, notifications, offline, hosting, departments | Answered |
| 2 | Verification, public delay, visibility, formats | Answered |
| 3 | Points, tie-breaks, judging, PINs, branding | Answered, judging formula open |
| 4 | Timeline | Answered with "not sure" |
| Remaining | Most of the 40 questions in the prompt (Section 14 of the prompt) such as event counts, gender splits, rosters, venues, attendance, accessibility | Not asked. Each has a default and an OI above |

### 36.4 Assumptions summary

| # | Assumption | Impact if wrong |
|---|---|---|
| A1 | Tie policy `average` | Standings change in tied events |
| A2 | Forfeit gives contiguous ranks | Points for lower places change |
| A3 | Volunteer edit window of 10 minutes | Policy only |
| A4 | Four roles see projected standings | Visibility rule change |
| A5 | Public peak 1,500 viewers | Server sizing and bandwidth |
| A6 | Solo capacity about 160 hours | Scope and fallback ladder |
| A7 | Event runs Dec 12 to 19 | Schedule and buffer |
| A8 | Host runs PHP 8.4 or newer | Fallback VPS |

---

## 37. Glossary

| Term | Meaning |
|---|---|
| USS | Unified Scoring System, the product |
| JPG | Junior Programmers Group, the builder and technical admin |
| SSG | Supreme Student Government, owns events, points and settings |
| COA | Commission on Audit, the sole verifier of results |
| TVP | The Voice Publication, the official student publication with read access |
| Edition | One run of an event such as FLORA 2026, with its own data |
| Rehearsal edition | A fake edition for training and testing |
| Event | A competition that earns points (for example Basketball) |
| Session or match | A scheduled occurrence of an event |
| Result version | One submitted or corrected set of placements for an event |
| Official version | The version pointed to by `events.official_version_id` |
| Release | Making an approved result visible on the public page after the delay |
| Standings | Department points derived only from official final rankings |
| Outbox | The offline queue of unsent submissions on a device |
| Idempotency key | A unique key that makes a replayed request safe |
| Blind judging | Judges cannot see each other's scores |
| PWA | Progressive Web App |
| ADR | Architecture decision record |
| OI | Open item |
| DPO | Data protection officer |
| NPC | National Privacy Commission of the Philippines |
| RPO, RTO | Recovery point objective and recovery time objective |

---

## 38. Appendices

### Appendix A. Seed data

Departments (fixed, D2):

| Code | Name | Team | Color (proposal, OI-23) |
|---|---|---|---|
| BC | Business College | Red Lions | `#C8102E` |
| CEAS | College of Education, Arts, and Sciences | Black Manta Rays | `#111111` |
| CEAT | College of Engineering, Architecture, and Technology | Orange Foxes | `#F26B0F` |
| CHS | College of Health Sciences | White Wolves | `#FFFFFF` with outline |
| SHS | Senior High School | Yellow Tamaraws | `#FFD400` |

Categories (data, not enum): FLORA 2026 used Academic, Sports, Socio-Cultural, Hiyas and Partner Clubs. SIDHI 2025 used Academic, Sports and Socio-Cultural.

Venues seen in FLORA 2026: Open Field, Covered Area 1, Covered Area 2, Takraw Court, Tennis Court, Fitness Center, Auditorium, Library, RB, LS 409, LS 411, Conference Room C, HRM Building, NDDU Grounds.

Roles: `jpg_admin`, `ssg_admin`, `coa_verifier`, `tvp_viewer`, `volunteer`, `judge` (judge is a handle and PIN, not a panel account).

### Appendix B. Sample payloads

Result submission (volunteer PWA to API):

```json
{
  "idempotency_key": "01JAXR6Q0K8W9T3M2N7H4B5Z1C",
  "event_id": 42,
  "base_version": null,
  "entries": [
    { "department_code": "BC",   "rank": 1, "status": "competing" },
    { "department_code": "CEAT", "rank": 2, "status": "competing" },
    { "department_code": "CHS",  "rank": 3, "status": "competing" },
    { "department_code": "SHS",  "rank": 4, "status": "competing" },
    { "department_code": "CEAS", "rank": null, "status": "forfeit" }
  ],
  "note": "CEAS no show at 2:15 PM",
  "client_created_at": "2026-11-24T14:20:11+08:00"
}
```

Public snapshot (`standings.json`):

```json
{
  "edition": "FLORA 2026",
  "generated_at": "2026-11-24T14:41:00+08:00",
  "etag": "w/9f2c1a",
  "delay_minutes": 120,
  "standings": [
    { "rank": 1, "code": "BC",   "points": 0 },
    { "rank": 2, "code": "CEAT", "points": 0 }
  ],
  "recent": []
}
```

Points above are zero placeholders. No point values are defined in this PRD.

### Appendix C. Sample CSV (event import)

```csv
event_name,category,venue,day,start,end,format,entry_type,scored
Basketball,Sports,Covered Area 1,Day 1,08:00,18:00,rank_points,team,TRUE
Debate,Academic,Auditorium,Day 1,09:00,17:00,rank_points,team,TRUE
Eucharistic Celebration,Academic,Covered Area 1,Day 1,08:00,09:00,none,none,FALSE
```

Times above are illustrative. Real times come from the schedule PDFs.

### Appendix D. Sample score sheet (paper kit)

| Field | Content |
|---|---|
| Header | Edition, event, venue, date, session |
| Table | Rank 1 to 5, department, remarks |
| Forfeit box | Department, time, reason |
| Signatures | Volunteer, venue head |
| COA stamp | Received at, verified by |

### Appendix E. Contrast and color data

All contrast ratios used for the design tokens, the org logo colors and the department colors are in Section 18 (tables with computed WCAG ratios). They were calculated with the WCAG relative luminance formula.

### Appendix F. Research log and sources

Date of verification for versions and prices: 2026-10-07. Tools: Packagist package pages, `npm view`, vendor documentation pages.

| Topic | Source |
|---|---|
| Laravel 13 release and support table | laravel.com/docs/13.x/releases |
| Filament 5 requirements and upgrade guide | filamentphp.com/docs/5.x |
| Filament panels, resource discovery | filamentphp.com/docs/5.x (panel configuration and resources) |
| Laravel Sanctum token abilities and expiry | laravel.com/docs/13.x/sanctum |
| Laravel Reverb | laravel.com/docs/13.x/reverb |
| PHP supported versions | php.net/supported-versions.php |
| Node.js release schedule | nodejs.org/en/about/previous-releases |
| MariaDB and MySQL lifecycles | mariadb.org and endoflife.date |
| Ubuntu lifecycle | ubuntu.com/about/release-cycle |
| nginx versions | nginx.org |
| PHP packages in Section 23.2 | packagist.org package pages |
| JavaScript packages in Section 23.3 | npm registry, queried with `npm view` |
| DigitalOcean droplet prices | digitalocean.com/pricing/droplets |
| Hetzner plans | hetzner.com/cloud/regular-performance (names and specs only, prices not shown) |
| Philippine Data Privacy Act and NPC breach rules | privacy.gov.ph, Baker McKenzie and ndvlaw summaries |
| k6 | npm and GitHub releases |
| Telegram and Messenger notification channels | Laravel notification channel packages, Meta and Telegram bot documentation |

Research limits: shell access to Packagist and GitHub APIs returned 403 behind the proxy, so versions were read through page fetches and `npm view`. Some Filament doc pages and NPC pages returned 404 or timed out, so other pages were used. Hetzner prices, Sentry free-tier terms, domain costs and backup storage prices were not verified and are marked so in the text.

### Appendix G. Corrections to the Gemini architecture sample

| # | Issue in the sample | Correction for this project |
|---|---|---|
| 1 | `Filament::registerResources` and `Filament::serving` are not in the Filament 5 docs | Register resources in each panel provider with `discoverResources(in:, for:)` |
| 2 | `Tables\Actions\Action` and `->actions()` | Use `Filament\Actions\Action` with `recordActions()`, `toolbarActions()` and `headerActions()` |
| 3 | One `Filament/Resources` folder per feature does not fit four panels | Use one subfolder per panel inside each feature (for example `Filament/Coa/`) |
| 4 | The provider references a `Database/Migrations` folder that is missing from the tree | Add `Database/Migrations` per feature or keep migrations central. Decision: central migrations in `database/migrations`, to keep ordering simple |
| 5 | Events fired inside a transaction | Use `ShouldDispatchAfterCommit` so listeners run after the commit |
| 6 | Sanctum cookie SPA auth for the PWAs | Needs the same top-level domain and CSRF handshake. Use tokens (ADR-09) |
| 7 | PHPStan "level 10" | Valid since PHPStan 2.0. `max` is an alias. Use `max` |
| 8 | Filament closure injection of Action classes | Unverified. Spike S2 |
| 9 | Feature isolation by convention only | Enforce with Pest arch tests, Deptrac as fallback |
| 10 | Feature providers not registered | List them in `bootstrap/providers.php` |

### Appendix H. Reference event dataset (from the schedule PDFs as transcribed in the prompt)

Counts are an upper bound of competitions that may earn points. They exclude ceremonies and religious services and treat each named competition as one event. Gender splits are unknown (OI-08), so the real count may be higher.

| Edition | Academic | Sports | Socio-Cultural | Hiyas | Partner Clubs | Total |
|---|---|---|---|---|---|---|
| FLORA 2026 | 8 | 21 | 9 | 1 (multi-stage) | 1 | about 40 |
| SIDHI 2025 | about 8 | about 11 | not named per event | 0 | 1 | about 22 (rough) |

FLORA 2026 distinct scoreable candidates:

- Sports: Alotanay, Basketball, Pickleball, Table Tennis, Darts, Softball, Volleyball, Dampa, Futsal, Takyan, Soccer, Badminton, Labay Tunga, Luksong Tinik, Chess, Lato-Lato, Patintero, Tug of War, Sepak Takraw, Chinese Garter, Bagoongay.
- Academic: Short Film Making, Debate, Lathalain, Campus Patrol, Tanghal Tula, Sabayang Pagbigkas, Talumpati, Tagisan ng Talino.
- Socio-Cultural: Departmental Parade, Larong Pinoy Competition, Barrio Fiesta, Vocal Solo, Narrative Duet, Marista Superstar, Pas de Deux, Dance Battle Rumble, Battle of the Bands.
- Hiyas: Closed-Door Interview, Talent Show and Coronation Night as one multi-stage contest.
- Partner Clubs: Likas Teatro Play.

SIDHI 2025 distinct candidates: Softball, Basketball, Badminton, Darts, Volleyball, Tekken 8, Stumble Guys, Debate, Mobile Legends, Futsal, Soccer, Trailer Making, Table Tennis, Chess, Sepak Takraw, Dramatic Skit, Campus Patrol, Extemporaneous Speaking, Valorant, Editorial Writing, Editorial Cartooning, Quiz Bowl, Likas Teatro Play.

Data quality issues in the source schedules (to fix or confirm with SSG):

| # | Issue |
|---|---|
| 1 | FLORA header says University Week 2025 while the title says 2026 |
| 2 | Luksong Tinik shows 2:00 AM, likely PM |
| 3 | FLORA Day 1 Short Film Making shooting time is earlier than the Eucharistic Celebration, so the list is not chronological |
| 4 | Title reads "T1FLORA", likely a typo |
| 5 | SIDHI Day 3 Darts shows 08:00 AM to 12:00 AM |
| 6 | Likas Teatro in SIDHI has no category color and no venue |
| 7 | Multi-day tournaments repeat across days, so the data model separates event from session |
| 8 | Eucharistic, Evangelical and Islamic services are blue (Academic color) but are not scored |

Section 27 uses a peak of 2 result submissions per minute as an assumption. It is not derived from these counts and the load test replaces it.
