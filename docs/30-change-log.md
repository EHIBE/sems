# 30 Change log and PRD critique

| Field | Value |
|---|---|
| Topic | What changed between PRD v0.9 and the current docs, which defects were found, and which findings are still open |
| Answers | What was wrong in v0.9. What was fixed and where it lives now. What was added. What was left open and why |
| Owns IDs | `CL-01` to `CL-97` |
| Related | [01-prd.md](01-prd.md), [26-decisions.md](26-decisions.md), [27-open-items.md](27-open-items.md) |
| Status | Written in TB-2, 2026-10-09. The original v0.9 text is in git history (`git show 9c9eddd:docs/01-prd.md`). Section F records the tooling follow-up of TB-10, 2026-10-09. Section G records the TB-11 build and the docs update that followed it, 2026-10-10. Section H records the defects of the TB-11 review pass and the docs update that followed it, 2026-10-10 Section J records the SEMS-14 rename, 2026-10-17. |

## Version history

| Version | Date | Change |
|---|---|---|
| 0.9 | 2026-10-07 | First full draft, one 3,347-line file, produced from four interview rounds, the information file, both schedules, the five logos and live version research |
| 0.10 | 2026-10-09 | TB-2. Split into 30 numbered topic files with a map, mechanical defects fixed, decisions already made applied, planning figures re-derived, the data model rebuilt, and open items extended from 49 to 64. Not yet approved by SSG, COA or TVP |

## How the critique was done

| Check | Result |
|---|---|
| Every file of `docs/` read in full | PRD, information file, prompt, the two PDFs (7 pages rendered as images, legend colours included), five logos, the older `.fuse_hidden` copy (a truncated earlier draft, nothing unique) |
| Every `Section N` reference checked against the real headings | No `Section N` reference to a missing section except 20.7. 5 pointed at the wrong section |
| Every `FR`, `NFR`, `ADR`, `OI`, `SC` reference checked against its definition | No undefined IDs. Two wrong `OI` citations (OI-29, OI-21), one duplicate `OI` (OI-45) |
| All 34 contrast ratios in the design tokens recomputed with the WCAG formula | 33 match to two decimals. One was off by 0.01 |
| Event counts recomputed from the transcribed schedules | The totals in the PRD were inconsistent with each other and with the schedules |
| Hours and weekly load recomputed | The module table sums to 346. The per-plan figures were not derivable |
| Installed versions read from `composer.lock`, `package-lock.json` and installed manifests | Several PRD versions and the TypeScript pin differ from what is installed |
| Filament and Laravel claims checked against installed source | `discoverResources`, `recordActions`, `ShouldDispatchAfterCommit`, `canAccessPanel`, `multiFactorAuthentication()`, the `broadcasting.echo` config and `NotPwnedVerifier` behaviour confirmed |
| Three independent read-only reviews | Repository facts: 5 wrong and 8 imprecise claims, all confirmed against source and fixed. Cross-document consistency: 14 substantive findings and a list of smaller ones, each checked against the text and fixed or recorded as an open item. Schedule transcription: FLORA 69 of 69 rows exact, SIDHI one cosmetic nit, and 4 derived rows now labelled |
| Project gates on the unchanged baseline | Pest 2 of 2. PHPStan level 7 passes with a larger memory limit. Pint fails on one pre-existing file. `vp check` fails on Markdown formatting (docs and `CLAUDE.md`, and the historical prompt was already failing). `npm run types:check` and `composer audit` pass. `npm audit` reports 3 critical advisories in dev tooling only |

## A. Mechanical defects fixed directly

| ID | Defect in v0.9 | Fix | Now in |
|---|---|---|---|
| CL-01 | Executive summary said 345 hours. The estimate table and the feasibility table said 346, and the table sums to 346 | 346 everywhere. Also stated that 346 includes R2 reports, so the MVP is 334 | [01-prd.md](01-prd.md), [21-delivery-plan.md](21-delivery-plan.md) |
| CL-02 | Decision ids D3, D4 and D5 were shuffled against the source prompt (hosting, notifications, offline) | Restored to notifications, offline, hosting. Nothing else cited them | [26-decisions.md](26-decisions.md) |
| CL-03 | Appendix A role names `ssg_admin`, `coa_verifier`, `tvp_viewer` and `judge` contradicted FR-ACC-004 and the enum | `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`, `volunteer`. A judge is a record | [15-roles-and-permissions.md](15-roles-and-permissions.md), [29-reference-data.md](29-reference-data.md) |
| CL-04 | Public poll interval was 30 s (FR-PUB-006, public page spec) and 15 s (sizing, load test) | 30 s baseline, 15 s as the stress case, sizing recomputed, release criterion 120 s (D29) | [14-public-ranking.md](14-public-ranking.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-05 | The judge PWA was MVP-8 and also listed among R2 items in the phase table and left out of the solo plans | MVP-8, and the first item cut at the checkpoint | [21-delivery-plan.md](21-delivery-plan.md) |
| CL-06 | Appendix B payloads contradicted the API spec: idempotency key in the body (a ULID) instead of the header (UUID v4), `event_id` instead of the path, `department_code` instead of `event_entry_id`, `base_version` instead of `expected_version_number`, `note` instead of `remarks`. The snapshot sample used other field names than the snapshot spec. The create payload had both `kind` and `round_id` | One canonical sample set. `kind` dropped because `round_id` carries it (D28) | [08-api.md](08-api.md), [14-public-ranking.md](14-public-ranking.md) |
| CL-07 | Cut-line thresholds: under 60 percent drops judging and under 40 percent is Fallback B (scope section), against under 70 percent of the "core loop" is Fallback A and Fallback B at the freeze (risk section) | One ladder (D30) | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) |
| CL-08 | The executive summary said "Section 31 gives a cut line" | The cut line is in the risk file and the team plan is in the delivery plan | [01-prd.md](01-prd.md) |
| CL-09 | FR-SCR-012 pointed to section 12.7 for tie-break rule types. They are in 12.9 | Pointer to the scoring rules | [02-functional-requirements.md](02-functional-requirements.md) |
| CL-10 | NFR-BACK-003 pointed to 27.7 (load tests) for backups, which are in 27.9 | Pointer to the infrastructure file | [03-non-functional-requirements.md](03-non-functional-requirements.md) |
| CL-11 | Spike S5 pointed to 27.6 (what breaks first) for the host checklist, which is 27.8 | Checklist in the infrastructure file | [21-delivery-plan.md](21-delivery-plan.md) |
| CL-12 | Section 28.2 said the scoring fixtures are stored in Appendix H, which is the event dataset. It also pointed to 19.5 for arch rules, which are in 19.4 | Fixtures sit next to the engine tests. Rules point to the feature map | [20-testing.md](20-testing.md) |
| CL-13 | Section 28.4 pointed to a non-existent section 20.7 | Pointer to FR-SET-004 and the data model | [20-testing.md](20-testing.md) |
| CL-14 | Section 12.6 cited OI-29 for the round combination rule. OI-29 is the venue-clash item | New OI-50 | [27-open-items.md](27-open-items.md) |
| CL-15 | Section 18.2 cited OI-21 (COA quorum) for official hex values and logo permission | OI-23 for colours, new OI-51 for logo permission | [16-ux-and-ui.md](16-ux-and-ui.md) |
| CL-16 | OI-45 duplicated OI-15 (placement names on the public page) | OI-45 closed as a duplicate. The id is kept | [27-open-items.md](27-open-items.md) |
| CL-17 | About 80 `Section N` cross-references pointed at section numbers that no longer exist after the split | Replaced with links to the owning file. IDs are the stable references | all files |
| CL-18 | The PRD cited "Section 15.3 of the source prompt" without naming the file | Reworded. The source prompt is a reference file | [07-data-model.md](07-data-model.md) |
| CL-19 | Event counts: section 3.4 said 24 (SIDHI) and 42 (FLORA). Appendix H said about 22 and about 40, with "about 11" SIDHI sports. The schedule has 14 SIDHI sports | Recomputed from the transcription: SIDHI 24, FLORA 40 (42 counting the three Hiyas segments) | [29-reference-data.md](29-reference-data.md), [01-prd.md](01-prd.md) |
| CL-20 | Public snapshot `recent[]` was 20 results in the spec and 50 in the sizing | 20. The 50-result size stays as a conservative upper bound | [14-public-ranking.md](14-public-ranking.md) |
| CL-21 | The judge scenario called `GET /api/v1/judging/rounds/{round}/scores`, which is not an endpoint | `GET /api/v1/judge/rounds/{round}/my-scores` | [02-functional-requirements.md](02-functional-requirements.md) |
| CL-22 | The lockout scenario said "5 failed attempts in 10 minutes". FR-ACC-007 and the API rule said 5 per handle with no window | 5 consecutive failures | [02-functional-requirements.md](02-functional-requirements.md) |
| CL-23 | Spike S6 was defined without the two-factor part in one place and with it in another | One spike | [21-delivery-plan.md](21-delivery-plan.md) |
| CL-24 | FR-JDG-004 said "Method: TBD by SSG" and the judging spec said "Method: not set" | "Method: not set" | [02-functional-requirements.md](02-functional-requirements.md) |
| CL-25 | Wireframes: the judge screen showed scores up to each criterion's weight with a total of 88.0, which fits no single scale. The public screen showed medals that disagree with worked example D | Scale 0 to 10 with total 86.5. Medals match EX-D | [16-ux-and-ui.md](16-ux-and-ui.md), [10-judging-rules.md](10-judging-rules.md) |
| CL-26 | One design-token contrast ratio was 1.01. The computed value is 1.02 | Corrected | [16-ux-and-ui.md](16-ux-and-ui.md) |
| CL-27 | First and second person ("my estimate", "your usual stack", "the user's assumption") in a shared document | Neutral voice | all files |
| CL-28 | The workload model said 2 submissions per minute, based on "10 events finishing across an hour", which is 0.17 per minute | Basis restated as a burst. The number is unchanged and still an assumption | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-29 | NFR-PERF-002 (300 ms for submission) and the load test (800 ms API p95) looked contradictory | Scopes stated: 300 ms for submission without the photo, 800 ms across the mixed scenario | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-30 | The rehearsal was due "one week before the freeze (Nov 20)" in the test section and on Dec 5 in the plan | One week before the event, Dec 5 | [20-testing.md](20-testing.md) |
| CL-31 | FR-SCR-006 said a forfeit is "ranked last" while example C shows no rank | No rank, listed after the competing entries | [02-functional-requirements.md](02-functional-requirements.md) |
| CL-32 | The soft-delete list in the dictionary (users, events) differed from the deletion policy (events, sessions, entries, departments, users) | The policy list (DM-04) | [07-data-model.md](07-data-model.md) |

## B. Fixes that apply a decision already made

| ID | v0.9 said | Decision | Now |
|---|---|---|---|
| CL-33 | MariaDB 11.8 in the container diagram, memory budget, server specs and ADR-04 | D19 MySQL 8.4 LTS, SQLite in memory for tests | [04-architecture.md](04-architecture.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [25-adrs.md](25-adrs.md) |
| CL-34 | TypeScript 6.0.3 pinned, vue-tsc 3.3.12, Vitest 5.0.3, ESLint 10, Node 24 preferred, spike S4 about the pin | D23 installed toolchain (TypeScript 5.9.3, vue-tsc 2.2.12, vite-plus 0.3.0 with oxlint, oxfmt and Vitest 4.1.11 as its dependencies), Node 22 | [06-tech-stack.md](06-tech-stack.md), [21-delivery-plan.md](21-delivery-plan.md) |
| CL-35 | A static Vue public app in the workspace, a `/board` build, and FR-PUB-013 resting on a static page | D18 Inertia public page, D27 nginx stale cache of the shell plus static JSON | [04-architecture.md](04-architecture.md), [14-public-ranking.md](14-public-ranking.md) |
| CL-36 | Per-feature `Database/Migrations` and `Factories` folders in the feature layout | D21 central migrations and factories, tests inside features | [04-architecture.md](04-architecture.md) |
| CL-37 | Laravel 13.34.0, Filament 5.10.0, Pest 5.3.0, Larastan 3.12.3 and others | Installed versions from the lockfiles are listed beside the research versions | [06-tech-stack.md](06-tech-stack.md) |
| CL-38 | Roles and panel access as in the PRD | D22 roles, D34 two-factor scope | [15-roles-and-permissions.md](15-roles-and-permissions.md) |
| CL-39 | Hosting "university server" only | D20 with VPS fallback, Laravel Cloud not the target | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-40 | "Append-only" result versions with mutable `state`, `approved_at` and `published_at` | D26 immutable content, mutable lifecycle | [07-data-model.md](07-data-model.md), [11-verification-and-audit.md](11-verification-and-audit.md) |
| CL-41 | Rounds in the queue but no round scope on versions, and public visibility undefined | D28 | [07-data-model.md](07-data-model.md), [09-scoring-rules.md](09-scoring-rules.md) |
| CL-42 | Judge token `judge:event:{id}` but plural assignments endpoint, and lockout counters per assignment | D32 | [08-api.md](08-api.md), [10-judging-rules.md](10-judging-rules.md) |

## C. Gaps filled while rebuilding

Details the PRD left thin or implicit, written down so a builder does not guess. Each is flagged in the file where it lives.

| ID | Gap | What was added | Where |
|---|---|---|---|
| CL-43 | The ERD covered 8 entities and the dictionary 40 rows | A full ERD (overview plus 5 clusters, 37 tables) and a full typed dictionary. `round_results` and `result_entries.points_awarded` removed. Columns added for `must_change_password`, `removed_at`, `revision`, `round_id`, `scope_key`, `photos_expected`, `official_version_id` on rounds, `forfeit_report_id` on attachments, request and response storage for idempotency, a `released` standings view. Stored generated keys for NULL-aware uniqueness. Circular foreign key and engine parity notes. `day_number` made decimal for Day 0.5, `venue_id` nullable | [07-data-model.md](07-data-model.md) |
| CL-44 | `idempotency_keys.response_hash` cannot be replayed | `request_hash`, `response_status`, `response_body` | [07-data-model.md](07-data-model.md) |
| CL-45 | FR-VOL-012 allowed an edit in a window, but the state machine had no transition for it | T13: an edit creates a new version and supersedes the old one | [11-verification-and-audit.md](11-verification-and-audit.md) |
| CL-46 | A lockout message reveals that a handle exists, against the rule that login failures never reveal it | Identical lockout response for real and unknown handles. Abuse case AB7 | [08-api.md](08-api.md), [17-security.md](17-security.md) |
| CL-47 | An Inertia shell behind a stale cache needs a cookie-free route, which the `web` group does not give | A session-less middleware group for the public route, proven by spike S5 | [14-public-ranking.md](14-public-ranking.md) |
| CL-48 | Cross-feature writes ("COA approves" touches four features) were undefined under the isolation rule | Public Actions called inside the caller's transaction (FEA-04, ADR-31). Layering of features | [05-feature-map.md](05-feature-map.md) |

Also added without an ID: ADR status column and ADR-20 to ADR-31 ([25-adrs.md](25-adrs.md)), decisions D18 to D36 ([26-decisions.md](26-decisions.md)), open items OI-50 to OI-64 ([27-open-items.md](27-open-items.md)), spike S8, risks R16 and R17, the OWASP Top 10:2025 control map ([17-security.md](17-security.md)), the audit action catalogue, the problem-type catalogue, the engine algorithm and integer arithmetic rule, the offline capacity arithmetic, the runbook procedures, the retrospective plan, the glossary additions, and the full schedule transcriptions.

## D. Findings left open

These need an owner's answer. They are recorded and not decided.

| Finding | Open item |
|---|---|
| `average` tie points cannot be stored exactly in `decimal(6,1)` for three-way ties, so the conservation invariant fails | OI-57 |
| NFR-OFF-001 (200 items with 3 photos) cannot fit NFR-OFF-002 (50 MB on iOS) | OI-59 |
| FR-EVT-018 says warn on duplicate event names but the data model has a unique constraint | OI-54 |
| Roles are stored in `users.role` and, if the permission package is approved, in its tables | OI-56 |
| The PRD never says which panels `jpg_admin` may enter | OI-60 |
| "Round opens" is used as a rule boundary and never defined | OI-58 |
| Where the paper-tally and forfeit photos are stored | OI-55 |
| Which events derive a final ranking from rounds | OI-50 |
| How completion is measured for the Nov 20 ladder | OI-62 |
| Logo usage permission, official brand colours, and the SSG panel colour (the SSG logo is blue, red and yellow while the schedule header is yellow and black) | OI-51, OI-23 |
| End times and venues missing from the source schedules | OI-52 |
| Device data wipe on sign-out | OI-61 |
| The module hour estimates themselves are unverified planning numbers | OI-44 |
| The production password rule's breach check fails open and needs outbound HTTPS | SEC-02 in [17-security.md](17-security.md) |
| CI has no `composer audit` or `npm audit`. Dependabot covered GitHub Actions only when this was written, and covers Composer and npm since TB-10 (CL-57) | [17-security.md](17-security.md), [../CLAUDE.md](../CLAUDE.md) |

## E. Corrections after independent review

The three review passes above found the items below. Each was verified against source before it was changed.

| ID | Finding | Fix | Now in |
|---|---|---|---|
| CL-49 | `vite-plus` was described as bundling Vitest, oxlint and oxfmt. They are its dependencies, and it bundles its own Vite 8.2.2, separate from the project's 8.3.4. The PHP floor reason named only Pest and PHPUnit, but the locked Symfony 8.1 components and Composer's platform check already require PHP 8.4.1 | Wording corrected. Both reasons stated | [06-tech-stack.md](06-tech-stack.md), [20-testing.md](20-testing.md), [25-adrs.md](25-adrs.md), [../CLAUDE.md](../CLAUDE.md) |
| CL-50 | "Needs" cells for installed packages did not match the lock (`laravel/tinker` `^8.1`, PHPUnit `^13.4.1`, PHPStan `^2.3.0`), and `@laravel/multiplex` is in the lock but not installed on Windows | Corrected from the lockfiles | [06-tech-stack.md](06-tech-stack.md) |
| CL-51 | The docs said CORS was disabled, but with no `config/cors.php` the framework default allows every origin on `api/*`. `HandleInertiaRequests` shares the whole user today. Filament's config is not published. The production password rule applies to nothing yet because no form calls it | Stated as design with the repo gap recorded | [04-architecture.md](04-architecture.md), [08-api.md](08-api.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [17-security.md](17-security.md), [../CLAUDE.md](../CLAUDE.md) |
| CL-52 | A judged event had no path to a final ranking, because tabulation was said to create a round version that carries no points. "Method: not set" had no defined behaviour. A re-tabulation after an unlock had no transition. FR-JDG-003 gave a scale per criterion while the model has one per event | The only judged round yields the final ranking. Tabulation refuses to run while the method is unset (JR-05). T13 widened and T14 added. FR-JDG-003 and FR-JDG-004 corrected | [09-scoring-rules.md](09-scoring-rules.md), [10-judging-rules.md](10-judging-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [02-functional-requirements.md](02-functional-requirements.md) |
| CL-53 | The approve sequence wrote other features' tables directly, against FEA-04. The round pointer, the event lock and the release delay had no owning Action or contract. Health was said to depend on nothing but listens to events | The sequence uses public Actions. Scoring, Events and Editions contracts named. Health dependency stated | [04-architecture.md](04-architecture.md), [05-feature-map.md](05-feature-map.md), [11-verification-and-audit.md](11-verification-and-audit.md) |
| CL-54 | Referenced but undefined: `client_created_at`, the performance order of entries, the change-password route, the forfeit photo upload, server-side drafts, and the unlock request record. The sample CSV used a `none` format and an `entry_type` column that do not exist | Added to the data model and API, or recorded (OI-27). CSV sample corrected | [07-data-model.md](07-data-model.md), [08-api.md](08-api.md), [11-verification-and-audit.md](11-verification-and-audit.md), [29-reference-data.md](29-reference-data.md) |
| CL-55 | Standings and release were said to use "Approved only", which drops Locked versions. The audit log readers differed between the matrix and FR-AUD-004. The public page both served only the active edition and showed an archived one. There are 25 NFRs, not 23 (two `A11Y` ids were skipped by a script pattern, since fixed). Volunteer and notification status lists were incomplete. Socket and worker counts, glossary prefixes, ADR-10 status, duplicate paragraphs in the matrix and several wording slips | Reconciled. OI-63 opened for the audit log. Counts and labels corrected | [02-functional-requirements.md](02-functional-requirements.md), [03-non-functional-requirements.md](03-non-functional-requirements.md), [14-public-ranking.md](14-public-ranking.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [25-adrs.md](25-adrs.md), [28-glossary.md](28-glossary.md) |
| CL-56 | The phase plan disagrees with its own checkpoint, and several modules have no phase row. Stale "Appendix A, C, H" references remained. The SIDHI transcription split two composite rows without saying so, and one printed time was normalised | Recorded as OI-64. References repointed. Derived rows labelled and the time copied as printed | [21-delivery-plan.md](21-delivery-plan.md), [27-open-items.md](27-open-items.md), [29-reference-data.md](29-reference-data.md) |

## F. Tooling follow-up (TB-10)

These are changes to the repository after the TB-2 baseline, not defects in PRD v0.9.

| ID | Finding | Fix | Now in |
|---|---|---|---|
| CL-57 | The baseline had no local checks: nothing ran before a commit or a push, so failures were found by CI. `composer.json` allowed PHP `^8.3` while the locked packages need 8.4. PHPStan ran at level 7 without strict rules and without `tests/`. Dependabot covered GitHub Actions only. The workflow had no run cancellation, no job timeout and no dependency caches | Husky 9 hooks (`commit-msg`, `pre-commit`, `pre-push`), Rector 2.7, `phpstan-strict-rules` 2.1 and ide-helper 3.7 added (D37, ADR-32). `composer ci:check` is the one gate, run by the pre-push hook and by CI. PHP floor `^8.4`. PHPStan at level `max` with the strict rules, the Pest extension and `tests/`. The existing code was fixed for Rector and the new level: `declare(strict_types=1)` and closure return types where Rector flagged them, the home route written as `Route::get` with `Inertia::render` (the `Route::inertia` macro is typed `mixed`), `array_filter` calls given a callback in `config/app.php` and `config/database.php`, the `@use HasFactory<UserFactory>` docblock kept on `User` after Rector split the trait imports, and the example feature test calling the typed `get()` function instead of `$this->get()`. The three starter migrations are unchanged, because an applied migration is never edited, so Rector skips `database/migrations`. Rector keeps its cache in `storage/framework/cache/rector`, because the shared temp cache made it fail when another project's Rector had run. Rector adds `declare(strict_types=1)` only where it can prove that safe, so 19 files still lack it (drift 22 in `CLAUDE.md`). Dependabot covers Composer and npm. The workflow cancels superseded runs outside `main`, times out at 20 minutes and caches Composer and npm downloads. Docs-only skipping was considered and not added, because a path filter would leave the required check pending | [06-tech-stack.md](06-tech-stack.md), [20-testing.md](20-testing.md), [25-adrs.md](25-adrs.md), [26-decisions.md](26-decisions.md), [03-non-functional-requirements.md](03-non-functional-requirements.md), [04-architecture.md](04-architecture.md), [17-security.md](17-security.md), [24-training-and-handover.md](24-training-and-handover.md), [../CLAUDE.md](../CLAUDE.md) |

## G. The TB-11 build (MVP #1)

These are changes to the repository after the TB-10 gate, not defects in PRD v0.9. The numbered docs were brought in line with the code on 2026-10-10. Where the TB-2 text and the code disagreed, the code won for what exists and the docs kept their intent.

| ID | Finding | Fix | Now in |
|---|---|---|---|
| CL-58 | The baseline described a repository with no feature. Contract and event names carried a `*` as proposals. The dependency map let Accounts, Settings, Audit and Directory depend on nothing while every feature needed their types. `routes/api.php`, `deploy/`, `frontend/`, the PWAs and the architecture tests were listed as not created. The behaviour of the rehearsal reset, the judge token expiry, idempotent replay, release and backups was not stated | TB-11 built 14 of the 15 features (Reporting is Release 2), the four panels, the two PWAs with four shared packages, the shared kernel, the architecture tests and the access matrix, the deployment templates, the backup configuration and two end-to-end tests. The docs now describe that structure: the real folder tree, the surfaces and routes, the complete dependency matrix with the three edges the build added and the two approved ones, the shared kernel, the corrected approve sequence (each called Action writes its own audit row), the 17 notified events, and the ASSUMED defaults of the open items the build touched. D38 to D43, ADR-33 to ADR-40 and OI-65 to OI-80 record what was settled and what was left. 40 migrations create 36 tables. The suite is 323 PHP test files and about 106 frontend test files (file counts, not results) | [04-architecture.md](04-architecture.md), [05-feature-map.md](05-feature-map.md), [25-adrs.md](25-adrs.md), [26-decisions.md](26-decisions.md), [27-open-items.md](27-open-items.md), [../CLAUDE.md](../CLAUDE.md) |

Build waves, from the commits of `feature/TB-11-mvp-1`:

| Wave | Scope | Commits |
|---|---|---|
| 0 | Foundation: backend packages and project identity, npm workspaces, starter leftovers cleared (env defaults, fonts, CORS, SSR, strict types), clock, problem+json, security headers and rate limits, `User` moved into Accounts and the public route made session-less, four panel providers with per-panel discovery, architecture tests and the access-matrix scaffold, the shared kernel | `deaddbe`, `8caf5c0`, `a78d006`, `98ecb02`, `eda11ea`, `949d0d3`, `63b6b9a`, `c20be74` |
| 1 | Directory, Accounts, Audit, Settings. Providers registered, access-matrix runners, the shared photo store, broadcasting config and audit cases for later waves | `3a8e0f3`, `1a4ec5a`, `800a3a7`, `b3ace3a`, `a1e15c0`, `60e3e15` |
| 2 | Editions, Events, Scoring with the pure points and ranking engines. Providers registered, edition switcher mounted, access matrix extended | `905196c`, `81afab2`, `9197097`, `95508f6` |
| 3 | Submissions (result versions, state machine, photos, idempotency, volunteer API) and Standings (pure engine, snapshots, tie decisions), after the event availability contract that makes a closed edition refuse results | `91e4e7c`, `7e72d97`, `9a57172`, `9f9261c` |
| 4 | Verification (COA queue, review, approve, correct, reject, reopen, lock) and Judging (PINs, scoring, locks, tabulation, judge API). Rounds, the rehearsal flag, retry hints and read contracts exposed, sign-out for any token holder, providers registered, dependency map extended, claim jobs scheduled | `2fc1c95`, `3ed58ff`, `84c8666`, `900e8b8`, `192a607` |
| 5 | PublicRanking (release command, atomic snapshot, session-less page), Notifications (Reverb and database delivery, delivery log, channel authorisation) and Health (cards, failed jobs, backups, heartbeat). Migrations `001100` to `001220`, `config/filament.php`, `routes/channels.php`, `Ranking.vue` | Not committed when this entry was written (working tree) |
| 6 | Frontend: shared packages (`api-client`, `offline-queue`, `echo`, `ui`), the volunteer PWA with result entry, photos, the offline queue and live status, the judge PWA with PIN login, blind scoring, lock and the offline queue. Alignment with the Wave 5 routes is in the working tree | `358bc1c`, `e084ddb`, `0dda51b` |
| 7 | The rehearsal reset and `sems:rehearsal:reset`, `DemoRehearsalSeeder`, backup configuration with the scheduler entries and staff 401 handling, the nginx, supervisor, cron and release scripts, the end-to-end tests (`tests/Feature/EndToEndTest.php`, `tests/Feature/JudgedPathTest.php`) and this docs update | `511692e`, `919e643`, `e819e09`, `50ca31b`. The seeder, the end-to-end tests and the docs are in the working tree |

Findings left open by the build. Each is recorded and not decided.

| Finding | Open item |
|---|---|
| The three dependency edges added by the build are not confirmed | OI-65 |
| Only the `average` judging method is implemented. Round-robin league points are not computed | OI-01, OI-03 |
| The nightly standings recompute-and-compare command is not built. [09-scoring-rules.md](09-scoring-rules.md) says standings are recomputed after approval, correction, reopen and lock. The code recomputes after approval, correction, tie decision and release, and a lock or a reopen does not change the official versions | OI-66 |
| Notification preferences, push and external channels are not built | OI-67 |
| The PIN card is a browser print. The review queue is capped at 100 rows and some verification reads are per item | OI-68, OI-69 |
| No run on a real host, a real device or a real browser. MySQL coverage is partial. The PWA first-route JavaScript is above target. Frontend tests run in the gate (added at the end of TB-11) but without a DOM | OI-70 to OI-74 |
| The 2026 events are not seeded and a rehearsal edition is not a copy of the real one | OI-75 |
| Release 2 and stretch items are not built, and two installed packages are unused | OI-76, OI-77 |
| Three settings are editable and read by nothing | OI-78 |
| Backups stay on the application host until an off-server destination is chosen | OI-79 |
| A failed rehearsal reset can leave photo files deleted | OI-80. Fixed in the review pass (CL-75) and closed |
| Rehearsal point values are kept out of real editions by what is seeded, not by a rule in `SavePointsTableAction` | D41 |
| Judge token expiry for an event with no session uses the login day | D42, A12 |

## H. The TB-11 review pass

These are defects that a review of the TB-11 code found on 2026-10-10 and that were fixed in the working tree, not defects in PRD v0.9. Each was checked against the code before the docs changed. The decisions the fixes made are D44 to D46 and ADR-41 to ADR-43, and what the pass left open is OI-81 to OI-86. Counts of test files are in [20-testing.md](20-testing.md).

| ID | Finding | Fix | Now in |
|---|---|---|---|
| CL-59 | A judge token expiry for a session with no end time, or for an event with no session, was worked out as Manila wall-clock time and stored as if it were UTC, so the server accepted the token 8 hours after the rule says | `TokenExpiry` converts the base instant to UTC before it adds the 6 hours (D42, `LoginJudgeTokenLifetimeTest`) | [07-data-model.md](07-data-model.md), [08-api.md](08-api.md), [17-security.md](17-security.md), [26-decisions.md](26-decisions.md) |
| CL-60 | The failure count of an unknown judge handle was forgotten after the 15-minute lock window, while `judges.failed_attempts` of a real handle never decays, so attempts spaced apart locked a real handle and never an unknown one | The count of an unknown handle is kept 30 days (ADR-29) | [08-api.md](08-api.md), [17-security.md](17-security.md), [25-adrs.md](25-adrs.md) |
| CL-61 | The guest redirect sent every path except `staff/*` to the login route, and no test asked a protected `api/*` route for a 401 without an `Accept: application/json` header | `redirectGuestsTo` returns null for `api/*`, `staff/*` and `broadcasting/*`, so a guest on `api/*` gets 401 problem+json with no `Accept` header (`GuestApiResponseTest`) | [04-architecture.md](04-architecture.md), [08-api.md](08-api.md), [25-adrs.md](25-adrs.md) |
| CL-62 | `/broadcasting/auth` and `/staff/attachments/{attachment}` answered an account that was deactivated, or had `must_change_password`, while its web session or remember cookie still worked | `EnsureUsableStaffAccount` and the `ActivityAware` interface that `User` implements answer 403 (ADR-41, `EnsureUsableStaffAccountTest`, `StaffAttachmentAccountStateTest`) | [04-architecture.md](04-architecture.md), [05-feature-map.md](05-feature-map.md), [08-api.md](08-api.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [17-security.md](17-security.md), [25-adrs.md](25-adrs.md) |
| CL-63 | Revoking an account deleted its sessions but left its remember token, and a password change from the panel left the account's other web sessions signed in | Revoking with `endSessions` rotates the remember token, and a panel password change ends the other sessions and keeps the current one (ADR-43, `AccountAccessRevokerTest`, `ChangePasswordSessionsTest`) | [08-api.md](08-api.md), [17-security.md](17-security.md), [25-adrs.md](25-adrs.md) |
| CL-64 | The nightly backup entries were times of day in the application timezone, which is UTC, so 02:00 ran at 10:00 on campus, and the scheduled run, a run started by JPG and the deploy restore point were not isolated from each other | Both entries set the timezone `sems.display_timezone`. `backup:run` takes `--isolated`, `RunBackupJob` takes `--isolated=75` so a held lock is a warning, and `deploy.sh` passes `--isolated` (ADR-40, OI-84, `ScheduleTest`) | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md), [25-adrs.md](25-adrs.md), [27-open-items.md](27-open-items.md) |
| CL-65 | `composer ci:check` ran `composer check` and `composer test` and left out the frontend Vitest suites, so the pre-push hook and CI passed with a failing frontend test | `ci:check` runs `npm test` between the two (TST-12) | [04-architecture.md](04-architecture.md), [06-tech-stack.md](06-tech-stack.md), [20-testing.md](20-testing.md), [27-open-items.md](27-open-items.md) |
| CL-66 | `DB_QUEUE_RETRY_AFTER` defaulted to 90 s in `config/queue.php` while `RunBackupJob` may run 600 s, so a second worker could take a backup that was still running, and `SESSION_SECURE_COOKIE` had no default outside the environment file | The queue default is 660. The session cookie is Secure by default when `APP_ENV` is `production` | [06-tech-stack.md](06-tech-stack.md), [17-security.md](17-security.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-67 | The nginx file lost HSTS and Referrer-Policy on the PWA locations (an `add_header` in a location replaces the server-level ones) and sent no frame, permissions or CSP header for the static PWA shells, so `SecurityHeaders` never covered them. The shell cache could store Inertia requests, the host came from the client, an unknown host name reached the application, and Reverb's open-file limit was set with `minfds`, which is not a program option | The PWA locations send HSTS and Referrer-Policy, and the shell location also sends `X-Frame-Options`, `Permissions-Policy` and a report-only CSP. The shell cache bypasses and does not store requests with Inertia headers, `HTTP_HOST` is `$host`, catch-all `default_server` blocks answer 444 on port 80 and refuse the TLS handshake on 443, and Reverb starts through `sh -c "ulimit -n 10000 && exec ..."` | [04-architecture.md](04-architecture.md), [17-security.md](17-security.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-68 | `DemoRehearsalSeeder` could leave a half-built rehearsal when a step failed, depended on a factory that a production install does not have, and did not say that its accounts survive `sems:rehearsal:reset` | The seeding runs in one transaction, creates the round with `Round::query()->create`, and prints a reminder to deactivate the accounts after the rehearsal | [23-runbook.md](23-runbook.md) |
| CL-69 | The scoring lock covered the points table and the scoring format only. The judged flag, the tie and forfeit policies, the round rule, a round's kind and the entries could change under existing results | The lock is widened (D44, FR-EVT-019) | [02-functional-requirements.md](02-functional-requirements.md), [09-scoring-rules.md](09-scoring-rules.md), [26-decisions.md](26-decisions.md) |
| CL-70 | `CurrentEdition::resolve()` returned no edition for COA and TVP while the only open edition was a rehearsal, because only JPG and SSG users can select one | It falls back to the only open rehearsal edition while `flags.rehearsal_visible` is on (D45, ASSUMED, OI-81) | [05-feature-map.md](05-feature-map.md), [07-data-model.md](07-data-model.md), [26-decisions.md](26-decisions.md), [27-open-items.md](27-open-items.md) |
| CL-71 | The event lock (T8) ignored a defined round that had no result at all | `LockReadiness` blocks with "Round X has no approved result" | [11-verification-and-audit.md](11-verification-and-audit.md) |
| CL-72 | The Verification Actions read the result version without a lock and checked its state, the expected version number and the claim afterwards, so a claim taken in between could be missed | The row lock comes first (ADR-42, `ClaimRaceTest`) | [05-feature-map.md](05-feature-map.md), [11-verification-and-audit.md](11-verification-and-audit.md), [25-adrs.md](25-adrs.md) |
| CL-73 | A `raw_score` that was not a plain decimal could be read as 0 and stored | The input is a non-negative decimal that matches `RawScore::INPUT_PATTERN`, and anything else is 422 on `entries.N.raw_score` (`ResultPayloadTest`) | [08-api.md](08-api.md) |
| CL-74 | A forfeit report did not check that the edition was open, and a photo or forfeit photo attachment checked ownership but neither the open edition nor the volunteer's assignment | `SubmissionPreconditions::event` and `::attachable` apply the assignment and the closed-edition guard | [08-api.md](08-api.md) |
| CL-75 | The rehearsal reset deleted photo files inside its transaction, so a failure could roll the rows back and leave the files gone | The two purgers that hold files delete them after the commit (OI-80, closed) | [05-feature-map.md](05-feature-map.md), [23-runbook.md](23-runbook.md), [25-adrs.md](25-adrs.md), [27-open-items.md](27-open-items.md) |
| CL-76 | A real edition could be closed while approved final rankings still waited for release, so they never reached the public page | `EditionCloseGuard` refuses the close with 409 (D46) | [05-feature-map.md](05-feature-map.md), [14-public-ranking.md](14-public-ranking.md), [23-runbook.md](23-runbook.md), [26-decisions.md](26-decisions.md) |
| CL-77 | The snapshot payload did not name its edition, so nothing tied the file to the current edition, and the file stayed after no snapshot belonged to the current edition | The payload carries `edition.id`. `/board/standings.json` serves the file only for the current edition, and a release run removes it when no snapshot belongs to that edition | [08-api.md](08-api.md), [14-public-ranking.md](14-public-ranking.md), [25-adrs.md](25-adrs.md) |
| CL-78 | `ReleaseCompleted` was dispatched on every run that wrote the file, including a repair that released nothing, so Health recorded a release and Notifications said "0 results released" | It is dispatched only when at least one version was released. A release that commits and then fails to write the file is repaired by the next run without a `ReleaseCompleted` | [13-notifications.md](13-notifications.md), [14-public-ranking.md](14-public-ranking.md) |
| CL-79 | The unauthenticated `/api/v1/health` probe wrote one shared cache key, so two probes at the same moment used the same key | A per-request key (`HealthCacheKeys::serviceProbe`) | [08-api.md](08-api.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| CL-80 | Health alerted JPG on release lag, failed jobs and a stale scheduler only. A late backup and a nearly full disk showed on their cards and nobody was told | The alert kinds `backup_late` and `disk_space_low` are raised from the Critical states of the two cards, with the 30-minute de-duplication | [13-notifications.md](13-notifications.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md) |
| CL-81 | In production an empty `SEMS_BACKUP_ARCHIVE_PASSWORD` produced an unencrypted archive with no signal | The Last backup card is Critical "Not encrypted", and the panel action, the queued job and the 15-minute queueing refuse. The nightly run and `deploy.sh` still write one (OI-83) | [17-security.md](17-security.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md), [27-open-items.md](27-open-items.md) |
| CL-82 | A request with a made-up bearer string was keyed on that string, so a rotating fake token got a fresh limit each time | `RateLimiters` keys on the token hash only when the request is authenticated, and on the address otherwise (ADR-38) | [08-api.md](08-api.md), [25-adrs.md](25-adrs.md) |
| CL-83 | A response that resolved after a sign-out or a user switch could be written into the Pinia loaders of the two apps | Each loader carries a generation counter and drops a late response. Three stores still have none (OI-85) | [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [27-open-items.md](27-open-items.md) |
| CL-84 | A cached record that failed its schema stayed in IndexedDB and was read again | `readValid` removes it and returns a miss, and the session vaults return null. The table layout did not change, so the Dexie version did not change | [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md) |
| CL-85 | The realtime authorisation path came from a stub of routes that did not exist yet, and the framework route is unnamed, so Wayfinder cannot generate it | `BROADCASTING_AUTH_PATH` in `packages/api-client` is a literal, and `BroadcastingAuthPathTest` compares it with the registered route | [04-architecture.md](04-architecture.md), [08-api.md](08-api.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md) |
| CL-86 | The Queue depth card of the JPG Health page failed with a syntax error on MySQL: the raw `select` used `delayed` as a column alias, which is a reserved word there and not in SQLite | The alias is `delayed_jobs`. `tests/Architecture/RawSqlTest.php` fails when a raw SQL string in `app/` or `database/` aliases a column to a MySQL reserved word. The first run of the Health page on MySQL found it. Every other raw SQL string was read and uses no reserved word | OI-72 |

Findings left open by the review pass. Each is recorded and not decided.

| Finding | Open item |
|---|---|
| COA and TVP have no edition switcher, so a rehearsal beside an active real edition is invisible to them | OI-81 |
| Only volunteers can report a forfeit, and a report COA does not confirm stays `reported` | OI-82 |
| The nightly backup and the deploy restore point can still be unencrypted in production | OI-83 |
| A backup isolation lock can block backups for up to an hour after a hard kill | OI-84 |
| Three frontend stores have no generation guard | OI-85 |
| Nothing lifts the scoring lock of an event after a reopen, against FR-EVT-019 | OI-86 |
| Three reads query inside a loop | OI-69 |

## I. Panel polish and dashboards (TB-11)

| ID | Change | Where |
|---|---|---|
| CL-87 | Shared Filament theme with per-panel accent variables, registered navigation groups with fixed order, one shared dashboard class | `resources/css/filament/panel/theme.css`, `app/Providers/Filament`, `app/Shared/Filament` |
| CL-88 | Role dashboards with stat, line and bar widgets and tables, live count badges on the review queue and unlock requests | feature `Filament/<Panel>/Widgets` |
| CL-89 | Forms regrouped in titled two-column Sections, enum-backed badges and icons, default sorts and empty states on every list | feature `Filament` folders |
| CL-90 | The event form laid its three Sections out side by side in the default two-column grid; the Sections now span the full width. Panel logos show on the login pages and in the sidebar from `public/images/brand`. `/volunteer` and `/judge` serve the built app shell without `index.html`. The public page `/` is a responsive landing page with partners, how it works, FAQ and the live standings | `EventResource`, `PanelAccent`, `PwaShellController`, `resources/js/components/landing` |
| CL-91 | Scoreboard redesign: shared kit tokens and components, public page as a leaderboard with TV mode, both PWAs rebuilt on the kit with a single sync pill, review and confirm dialogs, offline page and install prompt, distinct app icons. Partner logos re-encoded from 90-200 KB to 3-8 KB each. OI-51 logo permission confirmed by the owner for the public page | `frontend/packages/ui`, `frontend/apps/*`, `resources/js/components/{landing,public}` |
| CL-92 | CI failed in `composer setup` with `Connection refused` on MySQL: `.env.example` targets MySQL and the runner has none | The workflow creates a SQLite file and sets the SQLite connection for the setup and gate steps | `.github/workflows/tests.yml` |
| CL-93 | The suite had never run on MySQL: 39 tests failed there because MySQL JSON columns return object keys in another order than SQLite and the tests compared them with strict identity. CI had no MySQL job | A `mysql` CI job (MySQL 8.4 service) migrates, seeds and runs the whole suite. Tests compare decoded JSON through `CanonicalJson`. Production code was not changed | `.github/workflows/tests.yml`, `tests/Support/CanonicalJson.php` |
| CL-94 | The first GitHub run failed twice: `npm test` refused to start the Vite config in CI (laravel-vite-plugin blocks the dev server there), and on MySQL 8.4 six tests failed: four created a probe table with `Schema::create`, which MySQL commits implicitly, so the next nested transaction lost its savepoint; two inserted an unlock request answered by the hard-coded user id 1, which MySQL auto-increment does not guarantee | The gate step sets `LARAVEL_BYPASS_ENV_CHECK=1`. The four delete tests reference the record through a real event or session row. The unlock tests create the answering user | `.github/workflows/tests.yml`, `app/Features/Directory/Tests`, `UnlockRequestsPagesTest` |

## J. The SEMS-14 rename

| ID | Change | Where |
|---|---|---|
| CL-95 | The product was renamed from TrackBase USS to Scoring and Event Monitoring System, short name SEMS (D47). Identity only: no logic, schema or business rule changed. Every number, name and key below follows D47 | Repository wide, `docs/26-decisions.md` D47, `CLAUDE.md` |
| CL-96 | Persisted names changed with the rename, so nothing keeps the old value: the session cookie and the cache prefix (both derive from `APP_NAME`), the Sanctum token prefix (`sems_`, tokens issued with `uss_` stop working), the backup name (Health looks in `sems/` on the backup disk), the database name, the IndexedDB, localStorage and service worker cache names of both PWAs (an outbox row written by an old build is orphaned), the rate limiter names, and the problem type URIs. No build had run on a host, so there is no shim | `config/session.php`, `config/cache.php`, `config/sanctum.php`, `config/backup.php`, `frontend/apps`, `frontend/packages` |
| CL-97 | The `mysql` CI job failed on the SEMS-14 pull request at `npm ci` with `Missing: @sems/api-client@0.0.0 from lock file` for all six workspaces. The scripted lockfile rename had removed the `node_modules/@trackbase/*` link entries and added no `node_modules/@sems/*` ones. The `ci` job passed because `composer setup` runs `npm install`, which repairs the lockfile in place | The lockfile was regenerated with network by npm 11.21.1 (`npm install --package-lock-only`), which restores the six link entries and keeps the 84 `libc` fields. npm 10.9.9 drops those fields, so it was not used. `npm ci` with npm 10.9.9, the version Node 22 ships in CI, installs the result without changing it. The other additions are bundled-dependency entries of `@tailwindcss/oxide-wasm32-wasi` and a `dev` flag on `@emnapi/runtime`, which npm writes the same way from an empty folder. No version changed | `package-lock.json` |
