# 26 Decisions

| Field | Value |
|---|---|
| Topic | Product and process decisions that are made and binding, with where each came from |
| Answers | What was decided and by whom. Which ID a decision has. Which decisions were added after the PRD draft |
| Owns IDs | `D1` to `D156` |
| Related | [25-adrs.md](25-adrs.md) (architecture decisions), [27-open-items.md](27-open-items.md) (what is not decided) |
| Status | D1 to D166, updated 2026-11-30 in SEMS-71 (D157 to D166) and in SEMS-70 (D148 to D156), 2026-11-29 in SEMS-69 (D142 to D147), 2026-11-29 in SEMS-68 (D141), 2026-11-29 (D140), 2026-11-28 in SEMS-67 (D133 to D139), 2026-11-27 in SEMS-66 (D126 to D132) and in SEMS-65 (D121 to D125), 2026-11-25 in SEMS-60 (D117 to D120) and in SEMS-59 (D116), 2026-11-24 in SEMS-58 (D114, D115), 2026-11-22 in SEMS-57 (D108 to D113), 2026-11-22 in SEMS-56 (D101 to D107), 2026-11-19 in SEMS-55 (D97 to D100), 2026-11-18 in SEMS-52 (D87 to D96) and 2026-11-15 in SEMS-51 (D79 to D86). Long entries have a detail section. History in [30-change-log.md](30-change-log.md) sections M, N, O, Q, R, V, W, Y, AI, AJ, AK, AM, AO, AP and AQ |

A decision is changed only by a new decision that names the one it replaces. Unknowns are open items, not decisions.

## From the PRD interview (D1 to D17)

The numbering follows the original project brief (section 7; removed in SEMS-43, in the git history). The PRD draft had swapped D3, D4 and D5. They are restored here.

| ID | Decision | Source |
|---|---|---|
| D1 | 4 Filament 5 panels (JPG, SSG, COA, TVP) + 2 PWAs (volunteer, judge) + 1 public page | Interview round 1 |
| D2 | Departments are the 5 CHS White Wolves, BC Red Lions, CEAS Black Manta Rays, CEAT Orange Foxes and SHS Yellow Tamaraws, and they are fixed | Interview |
| D3 | Notifications through all four: in-app (Reverb), web push, Messenger or Telegram bot, email | Interview |
| D4 | Both PWAs are offline-capable | Interview |
| D5 | Hosting on a university server and domain. Specs unknown, so the docs state the absolute minimum from estimates ([infrastructure and deployment](19-infrastructure-and-deployment.md)) | Interview |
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

Renumbering map: the PRD draft's D3 (hosting) is now D5. Its D4 (notifications) is now D3. Its D5 (offline PWAs) is now D4. Nothing else in the PRD cited D3, D4 or D5.

Not decisions: the judging combination formula ("I'm not sure in this part. No guidelines as of the moment") is OI-01 and OI-02. The timeline answer "not sure, think of me" led to the one-builder planning assumption in OI-44.

## From TB-2 (D18 to D36)

| ID | Decision | Source |
|---|---|---|
| D18 | The volunteer and judge apps are standalone Vue PWAs on `/api/v1` with Sanctum tokens. The public page uses Inertia | TB-2 feature details |
| D19 | MySQL 8.4 LTS in production and local. SQLite in memory for tests | TB-2 feature details |
| D20 | University server with a VPS fallback. Laravel Cloud is not the target | TB-2 feature details |
| D21 | Migrations and factories are central in `database/`. Tests live inside `app/Features/<Feature>/Tests` | TB-2 feature details |
| D22 | Roles are `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`, `volunteer`. Judges are records with a per-event PIN. The role values were renamed by D55 and `super_admin` was added by D57 | TB-2 feature details |
| D23 | The documented JS toolchain is the installed one: TypeScript 5.9, vue-tsc 2.2, Vite 8 through vite-plus 0.3, Node 22 | TB-2 feature details |
| D24 | PHPStan runs at level `max` | TB-2 feature details |
| D25 | PHPDoc is used for analyser types only. No other code comments | TB-2 feature details |
| D26 | Result versions have immutable content and a mutable lifecycle. Each lifecycle change is audited, and from the first COA action also recorded as an append-only decision | TB-2 clarification, 2026-10-09 |
| D27 | The public page survives PHP or MySQL being down through an nginx stale cache of the shell plus the static JSON snapshot | TB-2 clarification, 2026-10-09 |
| D28 | Round results are verified through the same COA state machine. `round_id` is on `result_versions`. `events.official_version_id` points to the final ranking only. The public page shows final rankings only | TB-2 clarification, 2026-10-09 |
| D29 | The public poll interval is 30 s with 15 s as the stress case. The release-to-public criterion is 120 s | TB-2 clarification, 2026-10-09 |
| D30 | One cut-line ladder on MVP-1 to MVP-8 at the Nov 20 checkpoint: 60 percent or more continue, 40 to 59 percent Fallback A, under 40 percent Fallback B. An unstable core loop at the Nov 27 freeze also triggers Fallback B | TB-2 clarification, 2026-10-09 |
| D31 | Staffing hours are re-derived from the module table. The unsupported 212 h and 150 h figures are dropped | TB-2 clarification, 2026-10-09 |
| D32 | Judge login is one login per event. Lockout counters live on `judges`. The lockout response is identical for real and unknown handles | TB-2 clarification, 2026-10-09 |
| D33 | `event_sessions.ends_at` is nullable. SSG is asked for end times (OI-52) | TB-2 clarification, 2026-10-09 |
| D34 | Two-factor sign-in applies to `admin`, `organizer` and `tabulator`, at Release 2 | TB-2 clarification, 2026-10-09 |
| D35 | The PWAs call routes through Wayfinder output shared by a `frontend/packages/api-client` package | TB-2 clarification, 2026-10-09 |
| D36 | Docs live in numbered topic files `docs/NN-topic.md` with `docs/README.md` as the map. The PRD is `01-prd.md`. Historical inputs live in `docs/reference/` and never override the numbered docs | TB-2 clarification and feature details |

## From TB-10 (D37)

| ID | Decision | Source |
|---|---|---|
| D37 | Every code check runs locally before each commit and before each push, through Husky git hooks, so bad code does not reach GitHub and CI minutes are not spent on what a hook can catch. [Detail](#d37) | TB-10 feature details and clarification, 2026-10-09 |

## From TB-11 (D38 to D43)

| ID | Decision | Source |
|---|---|---|
| D38 | The shared kernel `app/Shared` holds the types every feature needs: roles, actors and token abilities, audit entry types and the recorder contract, settings keys and the reader contract, the clock, problem+json, HTTP middleware and limiters, the photo store and the rehearsal purge contract. [Detail](#d38) | TB-11 approval, recorded 2026-10-10 |
| D39 | The allowed cross-feature dependencies are exactly the map in `tests/Architecture/FeatureMap.php`, and a test fails the build on any other import. [Detail](#d39) | Approval of two edges in TB-11, recorded 2026-10-10. Six edges from three features added by the build |
| D40 | `sems:rehearsal:reset` (`ResetRehearsalEditionAction`) may delete the rows of a rehearsal edition and no other edition. It runs the purgers of the features in `PurgeOrder` inside one transaction and writes one audit row. A real edition is refused. This is the one documented exception to the append-only rule for result data (D26). The scenario, accounts and audit rows stay | TB-11 approval, recorded 2026-10-10 |
| D41 | Rehearsal point values are allowed in rehearsal editions only. `DemoRehearsalSeeder` gives each of its events a points table of 10.0, 8.0, 6.0, 4.0 and 2.0 for places 1 to 5. [Detail](#d41) | TB-11 user answer, recorded 2026-10-10 |
| D42 | A judge token expires six hours after the end of the event's last session. [Detail](#d42) | TB-11 user answer, recorded 2026-10-10. The UTC storage was corrected in the TB-11 review pass |
| D43 | Two top-level folders were added: `frontend/` (npm workspaces `apps/volunteer`, `apps/judge`, `packages/api-client`, `packages/offline-queue`, `packages/echo`, `packages/ui`) and `deploy/` (`nginx`, `supervisor`, `cron`, `deploy.sh`, `rollback.sh`). The deploy files are templates and were not executed in TB-11. A UI kit in the style of shadcn-vue and `zod` for runtime validation were approved for the frontend | TB-11 approval, recorded 2026-10-10 |

## From the TB-11 review pass (D44 to D46)

| ID | Decision | Source |
|---|---|---|
| D44 | The scoring policy and the structure of an event lock as results arrive. [Detail](#d44) | TB-11 review pass, recorded 2026-10-10 |
| D45 | **ASSUMED.** The current edition is chosen in this order: the edition a JPG or SSG user picked in the switcher (a rehearsal edition only while the setting `flags.rehearsal_visible` is on), else the active real edition, else the only rehearsal edition that is not closed (Draft and Active both count) while that flag is on. [Detail](#d45) | TB-11 review pass, recorded 2026-10-10. Default chosen so a rehearsal with no active real edition shows COA and TVP the rehearsal. Not confirmed by the owners |
| D46 | A real edition cannot be closed while approved final rankings wait for release. `CloseEditionAction` asks the `EditionCloseGuard` contract how many official final rankings of the edition have no `published_at`, and refuses with 409 `version-conflict` (`ResultsWaitingForReleaseException`) when the count is above zero. [Detail](#d46) | TB-11 review pass, recorded 2026-10-10 |

## From the rename (D47)

| ID | Decision | Source |
|---|---|---|
| D47 | The product is named Scoring and Event Monitoring System, short name SEMS. [Detail](#d47) | SEMS-14, 2026-10-17 |
| D48 | SEMS has a mark of its own, the Segment S: the S of SEMS drawn as a scoreboard digit (it also reads as 5, one segment per department), with the middle segment in gold. [Detail](#d48) | SEMS-15, approved by the owner on 2026-10-26 (logo checkpoint, concept A) |

## From SEMS-16 (D49)

| ID | Decision | Source |
|---|---|---|
| D49 | The commit subject is `type: [SEMS-#] Action item`, where type is one of feat, fix, docs, style, refactor, perf, test, build, ci, chore or revert. It replaces the subject rule of D37. The rest of D37 stands | The `commit-msg` hook changed with the SEMS-14 rename (D47). Recorded in SEMS-16, 2026-11-01, from the hook |

## From SEMS-17 (D50)

| ID | Decision | Source |
|---|---|---|
| D50 | A local demo edition (named `Vivo Marista 2026 (Demo)` since D74) of kind real is allowed, built only by `DemoIntramuralsSeeder` through the real Actions, only when `APP_ENV` is `local` or `testing` and no other real edition exists. It scopes D41 and PRV-08 to allow it. [Detail](#d50) | SEMS-17 clarification, defaults approved by the owner on 2026-11-01 |

## From SEMS-18 (D51)

| ID | Decision | Source |
|---|---|---|
| D51 | Each edition has an overall scoring method: Accumulated points (the default, the behaviour before SEMS-18) or Percentage-based, where each category carries a weight and the weights total 100 percent. **The Percentage formula is ASSUMED** (M1, leader-relative, A17 to A20, OI-99). [Detail](#d51) | SEMS-18 clarification. The owner answered "all defaults" on 2026-11-02. Not confirmed by SSG or COA |

## From SEMS-19 (D52)

| ID | Decision | Source |
|---|---|---|
| D52 | A saved change to a department's code, name, team name or colours, or to a category name, recomputes the staff standings and republishes the public snapshot at once, identity only. It relaxes the rule that only the release command rebuilds the public snapshot, and adds the feature edge PublicRanking to Directory (FEA-11). [Detail](#d52) | SEMS-19 clarification. The owner asked "the color should change" and answered "use defaults" on 2026-11-03, which approved the edge and this decision |

## From SEMS-32 (D53)

| ID | Decision | Source |
|---|---|---|
| D53 | A right PIN for an assignment whose sign-in window (D42) has ended gets the same generic `401` as a wrong PIN (replaced by D122), but does not count toward the PIN lockout, and its audit row has reason `assignment_expired`. The PIN card at assignment and at a PIN reset shows until when sign-in works, or that it has ended. The window itself is unchanged (OI-144) | SEMS-32 clarification. The owner reported that judge sign-in did not work and answered "all defaults" on 2026-11-08 |

## From SEMS-33 (D54 to D58)

The owner answered "all defaults" on 2026-11-09 to the SEMS-33 clarification, whose decisions 1 to 9 are recorded here.

| ID | Decision | Source |
|---|---|---|
| D54 | Panel code moves to `app/Filament`, one folder per panel plus `app/Filament/Components`, and Filament forms, tables and infolists are built by traits on the feature models, following the team's payment-gateway layout (ADR-44). [Detail](#d54) | SEMS-33 decisions 3 and 4, 2026-11-09 |
| D55 | The staff roles and panels get generic names: `admin` (`/admin`), `organizer` (`/organizer`), `tabulator` (`/tabulator`) and `publication` (`/publication`), replacing `admin`, `organizer`, `tabulator` and `tvp_staff` and the paths `/jpg`, `/ssg`, `/coa` and `/tvp`. The old paths get no redirect. [Detail](#d55) | SEMS-33 decision 5, 2026-11-09 |
| D56 | Departments become teams and the team name becomes the squad name, in the schema, the API, the public document and the standings. Readers accept the old shapes. [Detail](#d56) | SEMS-33 decision 6, 2026-11-09 |
| D57 | A `super_admin` role ("Super administrator") signs in to the admin panel, has every admin right plus branding, and is the only role that grants, changes, removes or manages a `super_admin`. The last active one cannot be removed. [Detail](#d57) | SEMS-33 decisions 1 and 2, 2026-11-09 |
| D58 | Organisation, public page, panel and role names, the logos and the panel accents are branding settings that only a `super_admin` edits. The code defaults are generic, and the NDDU values are seed data. Panel paths stay fixed. [Detail](#d58) | SEMS-33 decisions 7, 8 and 9, 2026-11-09 |
| D59 | The tabulator can verify a final ranking without publishing it: the approve, correct and approve, and forfeit or disqualify modals have **Publish after the release delay**, ticked by default, and unticked the version is Approved with `release_at` null. Ticked is exactly the behaviour before (release after the event's or edition's delay). **Publish now**, an optional secondary action for the tabulator only (ability `verification.approve`), sets `release_at` to now on a withheld Approved or Locked final ranking, audited `result.release_scheduled`. No new column, no unpublish, no re-withhold. A withheld result keeps blocking the edition close (D46). Staff see Published, Release at or Not published | SEMS-34 "use defaults", 2026-11-10 |
| D60 | The volunteer and judge PWAs have a laptop layout from 1024 px (`lg`, the side rail from 768 px since D124): content at 72rem with 40 px gutters, a left side rail with the same navigation items in place of the bottom bar (one `nav` element), two-column home lists, the volunteer result form and the judge score entry in two panes with a sticky action pane, sign-in and privacy screens as centred cards. Below 1024 px nothing changes. The rail stays after the page in the DOM. The active rail row has an outline, not a side stripe | SEMS-35 "all defaults", then the smaller scope, 2026-11-10 |
| D61 | Speed is proven by measurement. An index is added only when a named query filters, joins or sorts on its columns and `EXPLAIN` on MySQL shows the index chosen; SEMS-42 found none that qualifies, and SEMS-58 found one, `audit_log (occurred_at)` (OI-153). A page, read or command whose work grows with its rows reads across features through batch contract methods (`forEvents`, `entriesForEvents`, `sessionsForEvents`, `pointsTablesForEvents`, `latestPerScopeForEvents`, `findMany`), and the single read is implemented through the batch. Each hot read has a Pest query budget that stays the same with one row and with many. Stress runs use `pest-plugin-stressless` against the local Herd site only, on read paths only, outside `composer ci:check`, and no rate limit is raised for them. No cache is added without a written invalidation rule. The stress scope is widened by D114 | SEMS-42 owner answers, 2026-11-10 |

## From SEMS-43 (D62)

| ID | Decision | Source |
|---|---|---|
| D62 | The repository tracks no instruction files for coding tools, generated prompt files or generated document sets. Ticket prompts are saved in `docs/prompts/`, which git ignores, and a ticket's prompt file is deleted once the owner says the work is good for push. `CLAUDE.md` and `.claude/` stay local and ignored, except `.claude/agents/` (D65). The drift list lives in [27-open-items.md](27-open-items.md#repository-drift), and the rules for developers and the steps for each kind of change live in [guides/developer-onboarding.md](guides/developer-onboarding.md#project-rules). The removed files stay in the git history, which is not rewritten | Owner answers to the SEMS-43 clarification ("use defaults"), 2026-11-11 |

## From SEMS-44 (D63)

| ID | Decision | Source |
|---|---|---|
| D63 | Volunteers are under COA. The `tabulator` and the `admin` create, edit, deactivate and reactivate volunteer accounts and reset their passwords (`UserPolicy::manages`, `createVolunteer`, `viewAnyVolunteer`), on **Volunteer accounts** in the tabulator panel (`/tabulator/volunteers`). Only the `tabulator` assigns volunteers to events (`VolunteerAssignmentPolicy`), on the Volunteers tab of the tabulator event page. The `organizer` loses every volunteer write and screen, and `/organizer/volunteers` answers 404 with no redirect. A tabulator never manages a staff or `super_admin` account. COA now verifies results sent by volunteers it manages: accepted, with the audit trail as the control (AB18). The volunteer app takes the tabulator navy as its accent (`#243E64`, dark `#7FA6DB`) and keeps the green header band. It replaces the SSG ownership of volunteer accounts and assignments in FR-ACC-002, FR-ACC-009 and FR-EVT-011 and in PRD v0.9; no earlier decision held it | SEMS-44, the owner: "The volunteer is under the tabulator." Clarification answered "use defaults" on 2026-11-12 |

## From SEMS-45 (D64, D65)

| ID | Decision | Source |
|---|---|---|
| D64 | The public site has a read-only schedule page at `GET /schedule`, session-less and cacheable like `/`. It supersedes NG3 ([01-prd.md](01-prd.md)) only for a read-only public schedule. Ticketing and attendance stay out of scope | SEMS-45, the owner: "on the public site there should be a schedule page so NDDU students can see the schedule of each event". Clarification answered "use defaults" on 2026-11-12 |
| D65 | The project agents in `.claude/agents/` are tracked again. `.gitignore` ignores `/.claude/*` except `!/.claude/agents/`. It supersedes D62 only for `.claude/agents/`. `CLAUDE.md`, `.claude/settings.local.json` (personal permissions) and `.claude/skills` (generated by Laravel Boost on each machine) stay local and ignored. Opus 5.5, medium effort: `sems-planner` (plans, read-only), `sems-frontend`, `sems-auth-data`, `sems-bug-fixer`, `sems-security` (read-only). Sonnet 5.5, medium effort: `sems-builder`, `sems-tests`. Haiku 4.5, low effort: `sems-navigator` (read-only lookups); the owner asked for "Haiku 5.5", which does not exist. `sems-auth-data` replaces the asked "Authentication & Payments" expert, because SEMS takes no payments. Subagents never commit. Descriptions stay one short line because every session loads them | SEMS-45, the owner: "remove their corresponding paths or directories from the .gitignore file", 2026-11-12 |

## From SEMS-49 (D66)

| ID | Decision | Source |
|---|---|---|
| D66 | Project skills named `sems-*` live in `.claude/skills/sems-*/` and are tracked in git. `.gitignore` adds `!/.claude/skills/`, `/.claude/skills/*` and `!/.claude/skills/sems-*/`. It supersedes D65 only for `sems-*` skills: the Laravel Boost skills in `.claude/skills` stay generated, ignored and never edited, and `boost:update` removes only skills listed in `boost.json`. Two skills: `sems-quality-gate` and `sems-security-review`. Recipes stay in [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things), so no recipe skill is added. Each agent description is one line of at most about 200 characters, "Does X. Use for A. Not for B (owner)", so no two agents claim the same work; this replaces the D65 rule "one short line". Agents name their tools as an allow list, which already excludes `Agent`, and carry `maxTurns` (navigator 8, read-only 25, writers 40). Writers drop Bash, because `php` and `composer` are not on its PATH. Models and effort stay as D65 set them | SEMS-49, the owner: "Add the necessary skills related to this project". Clarification answered "use defaults" on 2026-11-12 |

## From SEMS-50 (D67, D68)

| ID | Decision | Source |
|---|---|---|
| D67 | The judge round opens on a score sheet: every entry of the round in one table, one row per entry and one column per criterion with the judge's own total, on every width, with spreadsheet keys (Enter down, Tab across, arrows, Escape undoes). The one-entry screen stays behind each team name. A judge sees only that judge's own totals, never a rank or a cross-judge total. `rank_sum` is built as `TabulateRankSum` (lowest sum of each judge's ranks, tie to the higher mean total, then tied) and SSG can pick it; `trimmed_mean` stays not built. COA gets a consolidation board at `/tabulator/consolidation` (tabulator panel only, official and projected, 10 second poll, no export) with each event's status, each team's place and points, category totals, the overall standing and each judge's totals. Bonus points, deductions, attendance, WOW points, Hiyas segment weighting and gender categories stay out (OI-164 to OI-167) | SEMS-50, the owner: judges "can judge all 5 departments or teams at once", "a table similar to MS Excel", and "a table or custom page for every consolidate". Clarification answered "use defaults" on 2026-11-13 |
| D68 | The COA workbooks in `docs/coa-excel` stay out of git (`/docs/coa-excel` in `.gitignore`) because they hold judge names and private sheet links. No name or link from them goes into code, tests, fixtures or docs | SEMS-50 clarification 11, "use defaults", 2026-11-13 |

## Decisions added in SEMS-53

The owner answered the SEMS-53 clarify questions on 2026-11-14 with "use defaults and recommendations": the recommendations for the engine and the row source, the defaults for the rest.

| ID | Decision | Source |
|---|---|---|
| D69 | One export engine. `ExportReportAction` in the new `app/Features/Reporting` feature writes CSV (`fputcsv`, UTF-8 byte order mark, CRLF), XLSX (openspout, a direct dependency) and PDF (DomPDF) as a synchronous download for every exportable table. Filament's queued `ExportAction` is not used, so there is no `exports` table, queue job, stored file or download route. The rows come from the screen itself: `TableReport` walks the visible columns of the table's own query (with its filters, search and sort) or records, and `ResultSheetReport` reads the review detail. Reporting reads only `Editions` (FeatureMap `Reporting => [Editions]`). It amends ADR-14 (openspout, not Laravel Excel) and replaces D67's "no export" for the consolidation board | Owner, SEMS-53 clarify answers 1, 2 and 8, 2026-11-14 |
| D70 | What exports and who may. `organizer` and `tabulator`: standings, consolidation board (tabulator screen), judging progress, the per-event result sheet, events, the session schedule, rounds, teams, categories and venues where their panel shows the table. `publication`: standings and the result feed. `tabulator` only: the audit log. `admin` and `super_admin`: nothing new. Never exported: users, volunteers, the notification log, failed jobs, judge PINs, tokens, passwords. Each report has the ability `reports.export.<report>` and a matrix row | Owner, SEMS-53 clarify answers 2 and 3 |
| D71 | An export holds what the screen shows its viewer: the visible columns, rows, order, filters and search, in the current edition read on the server. A result sheet of another edition is refused. Projected data gets a "PROJECTED, NOT OFFICIAL" band in the PDF and a Status column in CSV and XLSX. A rehearsal edition gets a "REHEARSAL" band and the same column. The result sheet leaves out the volunteer's name | Owner, SEMS-53 clarify answers 4, 5 and 3 (default) |
| D72 | Export limits: 5,000 rows, 10,000 for the audit log, 1,000 for any PDF (the security review in SEMS-53), an audit date range of at most 31 days in the current edition, 10 exports a minute per user (`sems-export`). Every export writes `report.exported`, every limit hit `report.throttled`, every refusal `auth.denied`. The audit export carries the columns of the audit screen and not the user agent or the before and after values | Owner, SEMS-53 clarify answers 7 and 4 (defaults) |
| D73 | Spreadsheet safety and names. A text cell or header that starts with `=`, `+`, `-`, `@`, tab or carriage return gets a leading `'`. A plain number stays a number, and a code with a leading zero stays text. A consolidation board cell such as "1st, 12.5" stays text. Files are named `sems-<edition slug>-<report>-<yyyymmdd-hhmm>.<ext>` in Asia/Manila time | Owner, SEMS-53 clarify answer 6 (default) and the feature prompt |

## Decisions added in SEMS-48

The owner answered the SEMS-48 clarify questions on 2026-11-15 with "use defaults": the prompt's answers 1 to 12 and the recommended defaults for the open points 1 to 8.

| ID | Decision | Source |
|---|---|---|
| D74 | The demo edition is named `Vivo Marista 2026 (Demo)`, the name of the real event, and demo copy says Vivo Marista, never Intramurals. It amends D50. The FLORA 2026 and SIDHI 2025 events stay the catalogue, the `BrandingSeeder` public title stays, and class, command and file names (`DemoIntramuralsSeeder`, `sems:demo:*`) stay | Owner, SEMS-48 clarify answer 1 |
| D75 | Demo gender splits: Basketball, Volleyball, Futsal, Badminton, Table Tennis, Sepak Takraw and Chess are Men and Women events, and Hiyas ng NDDU is two events, Binibini and Ginoo, so no team takes two places in one event. No event is invented that neither schedule names (OI-49). ASSUMED for the demo only (A16, OI-98) Amended by D157: Hiyas is a Socio-Cultural pageant. | Owner, SEMS-48 clarify answer 7 and open points 1 and 2 |
| D76 | Demo points tables follow the COA 2026 tier of each event's category (major or minor as the COA workbook scores the event, one tier for Socio-Cultural and Hiyas), with an ASSUMED fifth place: 500 (Academic major, Socio-Cultural), 700 (Sports major), 200 (minors), 1775 (Hiyas). The edition stays `accumulated`. It replaces the single 10, 8, 6, 4, 2 demo table that D50 scoped from D41. Merit and demerit adjustments are not seeded: SEMS has none (OI-164, OI-165) Amended by D157: the Hiyas tier is the pageant points table. | Owner, SEMS-48 clarify answers 4 and 5 and open point 4 |
| D77 | Demo matchups are named informational rounds. A bracket is a sequence of rounds whose results rank every entry of the event, the pairings and scores live in the result remarks, each round has a session labelled with its name, and no schema or engine change is made (OI-92). Round results go through the same COA state machine and never change standings (D12, D28) | Owner, SEMS-48 clarify answer 3 |
| D78 | Demo judging: criteria per event from the COA workbook labels (one balanced set for the seven Hiyas segments, since round-level criteria are R2), scale 0 to 100 in steps of 0.5, three to five judges per panel, `rank_sum` for Academic and Socio-Cultural events as COA does and `average` for Hiyas and Ballroom Dancing, all judged events under `last_round_only`. Hiyas plays seven judged rounds; every other judged event plays one, as the workbook judges a single performance once (owner-approved pushback on clarify answer 6). The Day 0 to Day 2 events keep their outcomes, and only Extemporaneous Speaking and Talumpati become newly judged Amended by D157 and D158: each Hiyas segment is its own judged event with its own criteria. | Owner, SEMS-48 clarify answers 2, 6 and 8 and open points 3, 5, 6 and 8 |

## Decisions added in SEMS-51

The owner answered the SEMS-51 clarify questions on 2026-11-15 with "use defaults", both the generator's eleven and the twelve asked after reading the code. They close OI-165 and amend D67 and D76 for deductions only (bonus points, attendance and WOW stay out, OI-164, OI-166).

| ID | Decision | Source |
|---|---|---|
| D79 | COA Final Deliberation and Deductions (SEMS-51): one deliberation per edition, lifecycle Not started, In deliberation, Finalized. Start needs an active edition whose scored events are all locked and refuses with the first reason ("Chess is not locked"). Finalized is permanent with no override. Only `tabulator` runs it (ability `standings.deliberate`, D59), from the tabulator dashboard widget and the consolidation board. It amends D67 and D76: SEMS now has deductions. No demo deductions are seeded | Owner, SEMS-51 generator answers 1, 3 to 6, 10 and 11 |
| D80 | A deduction targets one team in one event, both required, in integer tenths greater than 0, with a trimmed reason of 10 to 500 characters. Several per team and event are allowed, and their active sum never exceeds the team's official raw points in that event. Removal is soft (who, when, why) and only while In deliberation. There is no edit: remove and record again (owner-approved pushback on generator answer 5). A workbook deduction with no event (late music files) is recorded against the related event (OI-186) | Owner, SEMS-51 generator answers 2, 5 and 7, clarify answers 9 and 11 |
| D81 | Raw event points never change. Adjusted points are raw less active deductions and feed the team total, category points, the `accumulated` total and the `percentage` overall score, and the `category_points` tie-break rule. Places, medals and tie decisions never change. The engine subtracts exactly, so adjusted points can go below zero after a reopen, and the board flags the cell "deductions exceed points". A deduction for an event a view does not count yet is left out of that view | Owner, SEMS-51 generator answer 8, clarify answers 4 and 12 |
| D82 | Views: Projected applies every active deduction live while In deliberation. Official and Released apply them only once Finalized. The board shows "Deliberation in progress, deductions not yet official" on Projected and "N deductions pending, not yet official" on Official instead of a pending column | Owner, SEMS-51 clarify answer 1 |
| D83 | Closing an edition, real or rehearsal, is refused while its deliberation is In deliberation (409, `DeliberationInProgressException`), through the Editions contract `DeliberationCloseGuard` (null default `NoDeliberation`, rebound by Standings, the FEA-12 pattern). Not started and Finalized do not block. A COA reopen stays allowed during deliberation; Finalize then refuses until every event is locked again and lists each team and event whose deductions exceed its official points | Owner, SEMS-51 clarify answers 2 and 3 |
| D84 | Finalize asks for a note of at least 20 characters, stored on the deliberation and its `deliberation.finalized` audit row, in a modal that lists every active deduction. No typed confirmation word (owner-approved pushback on clarify answer 5) | Owner, SEMS-51 clarify answer 5 |
| D85 | The public page shows adjusted totals only after Finalize and never a reason or an officer. Finalize recomputes the released standings, and the public snapshot carries them from the next release run that publishes a result, or from the final snapshot when SSG closes the edition. A team or category save after Finalize triggers the identity republish (D52), which copies the latest released standings and so also carries the adjusted totals: accepted, because they are final by then. No new publish path is added | Owner, SEMS-51 generator answer 9, clarify answer 8 |
| D86 | Deduction writes get no rate limiter: they are tabulator-only, audited and few, and no panel write limiter exists. The board export carries the adjusted cells through the existing export, with no new report kind | Owner, SEMS-51 clarify answers 6, 7 and 10 |

## Decisions added in SEMS-52

The owner answered the SEMS-52 clarify questions on 2026-11-18 with "use defaults", both the generator's twelve and the eight asked after reading the code (a ninth, on commit dates, is process only). They close OI-164, narrow OI-166 to attendance and amend D67 and D76 for additions (attendance stays out, NG3).

| ID | Decision | Source |
|---|---|---|
| D87 | COA Additions (SEMS-52): special awards and daily rankings are positive additions to a team's overall tally. SSG decides an award or a ranking off-system and COA encodes it. Only `tabulator` records or removes one (ability `standings.award`, D59). No award catalogue and no preset point tiers: COA types the points. No demo additions are seeded | Owner, SEMS-52 generator answers 1, 2 and 11 |
| D88 | Window: an addition is recorded or removed only while the edition is Active and its final deliberation is Not started or In deliberation (`DeliberationStatus::canChangeAdditions()`). Finalize freezes additions as it freezes deductions. A Draft or Closed edition refuses every addition action. The Finalize modal also lists the active additions (team, title, day, points), and the `deliberation.finalized` audit row gains the active addition count | Owner, SEMS-52 generator answer 3, clarify answer 2 |
| D89 | Views: Projected and Official apply every active addition at once, and every addition write recomputes them in its transaction (as a tie decision does). Released carries additions from the next release run that publishes a result, through the existing path (the OI-187 pattern, OI-190). The public page shows totals only, never a title, a note, a place, a reason or an officer | Owner, SEMS-52 generator answer 4, clarify answer 4 |
| D90 | An addition counts toward the team total and the `accumulated` overall order only, shown as a separate Additions figure. It never changes event points, adjusted event points, category points, category rank, places, medals or tie decisions. The `total_points` tie-break compares the total with additions, the `category_points` tie-break ignores them. In a `percentage` edition additions show beside the overall score and do not change it (OI-189) | Owner, SEMS-52 generator answer 5 |
| D91 | One addition: a team that has an entry in a scored event of the edition (the teams the standings already hold; any other team is refused), points in integer tenths from 1 to 100000 (a typo guard), a title trimmed to 3 to 100 characters, an optional event of the edition in whose official final ranking the team has a place, an awarded day that is a Manila date inside the edition's start and end and not after today, an optional place of 1 or more and an optional note up to 500 characters. Several per team are allowed and stack | Owner, SEMS-52 generator answer 6, clarify answer 7 |
| D92 | Record ranking takes a title and a day, then a place and points per team, and saves one addition per team in one transaction. Ties are allowed. An active addition with the same edition, team, day and title (trimmed and case folded) is refused, backed by the unique nullable `active_key` column, which removal clears. There is no separate title key column | Owner, SEMS-52 generator answer 7, clarify answers 1 and 8 |
| D93 | Removal is soft, with a trimmed reason of 10 to 500 characters (who, when, why kept). There is no edit: remove and record again (the D80 pattern) | Owner, SEMS-52 generator answer 8 |
| D94 | Screens: a tabulator Additions page (table, filters by day, title, team and event, Record addition, Record ranking, Remove and a tabulator-only Additions export), an Additions row on the consolidation board above the overall row and an Additions column and breakdown on the standings page. The breakdown order is raw points, deductions, adjusted points, Additions, then the total. The figure shows without a plus sign so an export keeps it a number. Addition writes get no rate limiter (as D86) | Owner, SEMS-52 generator answer 9, clarify answer 3 |
| D95 | Public `history`: a released addition counts on its awarded Manila day. Each standings row carries its additions by day (`additions_by_day` in the snapshot, missing in an old snapshot reads as none), so the last history point equals the total. No public key is added and `schema_version` stays | Owner, SEMS-52 generator answer 10, clarify answer 6 |
| D96 | Rehearsal editions: additions work the same under the rehearsal band, and the rehearsal reset and the demo purge delete them | Owner, SEMS-52 clarify answer 5 |

## Decisions added in SEMS-55

The owner answered the SEMS-55 clarify questions on 2026-11-19: the proxy that ends TLS runs on the same host, no Cloudflare is in front ("only nginx"), the test server is a QA server and stays `local`, and "use defaults" for the merge, the secrets, broadcasting and the bare-metal nginx file.

| ID | Decision | Source |
|---|---|---|
| D97 | The Jenkins test server (`https://test.sems-nddu.site`) runs `APP_ENV=local` with `APP_DEBUG=false`. The app treats every environment other than `production` alike, so `local` keeps the fixed-password seeders working for QA, and `APP_DEBUG=false` is the control that keeps stack traces and config off a reachable host. No `staging` allow list was added to the seeders | Owner, SEMS-55 clarify answer 4 |
| D98 | Proxy trust: `bootstrap/app.php` trusts only `X-Forwarded-For`, `-Host`, `-Port` and `-Proto`, and the trusted addresses come from `TRUSTED_PROXIES` (a comma list, trimmed, empty entries dropped, empty trusts nobody) through `config/trustedproxy.php`, the key Laravel's `TrustProxies` middleware reads on every request. It is not in `config/sems.php` because `withMiddleware()` runs before config is loaded on a real request. No `*`. The test server trusts `172.16.0.0/12` (the Docker bridge range), and the container stays published on port `14004` as the DevOps engineer set it up. A direct client on that port keeps its real address, which is not in the range, so its forwarded headers are ignored | Owner, SEMS-55 clarify answers 1 and 2 |
| D99 | `AppServiceProvider` forces the `https` scheme when `APP_URL` starts with `https://`, so `APP_URL` alone drives it on every host and the tests keep `http://localhost`. No `ASSET_URL` and no Livewire `asset_url`: Livewire 4 serves its script from a route, so the URL generator decides its scheme | Owner, SEMS-55 clarify answer 3 |
| D100 | The test deploy files from `testing` are merged into the fix branch once. The `Jenkinsfile` keeps its secrets as literals, the way the DevOps engineer runs it, because Jenkins credentials would complicate his setup; they are test-only values (OI-193). The test server keeps `BROADCAST_CONNECTION=log` (OI-194), and `deploy/nginx/sems.conf` is unchanged | Owner, SEMS-55 clarify answers 1, 7 and 8, and the owner's follow-up on secrets, 2026-11-19 |
| D101 | Anonymous rankings, the standings curtain (SEMS-56). During the final deliberation COA hides the public standings for suspense and reveals them in a big reveal, for example at the closing programme. Two modes, chosen each time: **Curtain** (the standings area shows a headline and an optional message, no lane, rank or point) and **Anonymous** (lanes, ranks and points stay, every team is a mystery bib with no code, name, squad name or colour). In both modes the team lanes, the race chart (`history`) and the tie notes (`notes`) hide. The recent released results (`recent`) stay visible by the owner's choice (OI-198). The schedule page, organisations, FAQ and footer do not change | Owner, SEMS-56 clarify answers 1 to 3, 2026-11-22 |
| D102 | The curtain opens by **Reveal now** or at an optional reveal time. `sems:release-due` opens a due curtain first, through `RevealStandingsAction` as the system actor, then releases, so a reveal and a release serialise and no scheduler line is added. The system actor may reveal only when `reveal_at` has passed; it never reveals a curtain without one. The page counts down in whole minutes ("Reveal at 16:00, Manila time. In 25 minutes", then "Revealing shortly") and never reveals by itself | Owner, SEMS-56 clarify answer 4 and defaults 5 and 6, 2026-11-22 |
| D103 | Only `tabulator` hides, edits and reveals (abilities `publicranking.curtain` and `publicranking.reveal`; the system actor holds `publicranking.reveal` for the scheduled reveal only). Every change is audited in its transaction: `standings.hidden`, `standings.curtain_updated`, `standings.revealed` on the subject `standings_curtain`, and every refusal as `auth.denied`. The page actions are limited to 6 changes a minute per tabulator by the new key `RateLimiters::STANDINGS_CURTAIN` (`sems-standings-curtain`). The reveal confirms in a modal that names the mode and the edition, with no typed word | Owner, SEMS-56 clarify answer 5, the rate limit answer and defaults 9 and 10, 2026-11-22 |
| D104 | Releases keep running behind the curtain. `SnapshotPublisher` reads the edition's curtain inside its transaction and the pure `SnapshotBuilder` masks the document, so a release, a republish after a team or category change and the final snapshot of a closed edition all honour it. Each hide, edit and reveal stores a new `published_snapshots` version through the D52 pattern (`SnapshotRepublisher`): the latest stored released standings with the identity refreshed, nothing recomputed, `versions_released: 0`, no `ReleaseCompleted`, the file written after commit. This is the second exception, beside D52, to "only the release command rebuilds the public snapshot". A curtain saved before the first release is stored alone and the first release applies it | Owner, SEMS-56 clarify answer 6 and default 2, 2026-11-22 |
| D105 | PublicRanking owns the table `standings_curtains`, one row per edition, in its lean shape: `edition_id` (unique), `mode`, `headline`, `message`, `reveal_at`, timestamps. A row means hidden. A reveal deletes the row, and who hid, edited and revealed, and when, is read from the audit log. Settings are not used: they are global, have no date-time type and may not call PublicRanking | Owner, SEMS-56 storage answer (lean) and default 1, 2026-11-22 |
| D106 | The document carries a `curtain` key (`mode`, `headline`, `message`, `reveal_at` in Manila time) only while hidden, and `schema_version` stays 2 (the D95 pattern). A shown document is byte for byte as before. Curtain: `standings`, `history` and `notes` are empty. Anonymous: each standing keeps `rank`, `points`, `score_percent`, `gold`, `silver`, `bronze`, `events_counted`, `tied` with `team` null, ordered by rank and then by points, medals and events counted, never by team code; `history` and `notes` are empty | Owner, SEMS-56 default 3, 2026-11-22 |
| D107 | Headline required, trimmed, one line of 3 to 80 characters, suggested "Standings are hidden for the final reveal". Message optional, trimmed, plain text up to 500 characters with line breaks kept. Reveal time optional, entered in Manila time, stored UTC, in the future when saved. The curtain acts on the public edition only (the edition of the newest public snapshot, else the first public candidate); a rehearsal edition is never public, and a closed public edition may be hidden so the final snapshot waits for the closing ceremony. The publication and admin release status shows "Hidden (Curtain or Anonymous)", the reveal time and "Do not post the standings until they are revealed". No other staff screen changes | Owner, SEMS-56 defaults 4, 7 and 8, 2026-11-22 |

## Decisions added in SEMS-57

The owner answered the SEMS-57 questions on 2026-11-22: reverse FR-JPG-008, ACL-10 and AB6 so the super admin can impersonate staff, full act-as with the real impersonator on every audit row, the `stechstudio/filament-impersonate` plugin wrapped to fit SEMS, a friendly page instead of a bare Forbidden on the wrong panel with styled 403, 404, 419 and 500 pages, and auto-commit with the owner as the only author. At the clarify gate the owner kept the full prompt scope (rate limit, `ActorData` impersonator, banner on error pages, fail-closed return), chose a valid login on another panel to sign in and show the wrong-panel page, refused rows disabled with the reason as a tooltip, and the audit label `user #1 as user #7`.

| ID | Decision | Source |
|---|---|---|
| D108 | Impersonation ("View as") is allowed, reversing FR-JPG-008, ACL-10, AB6 and the A06 "No impersonation" line. Only a `super_admin` impersonates, and only an active `admin`, `organizer`, `tabulator` or `publication` account. Never another `super_admin`, the own account, a `volunteer` (Sanctum token PWA) or a judge (not a user). Inactive, removed and must-change-password accounts are refused with a plain reason (`UserPolicy::impersonate`). The reason: the owner runs SEMS as the EHIBE super admin and must see each panel exactly as its users do, to support them during the intramurals, and signing in with other people's passwords is slow and unsafe. The audit promise is kept by D109 | Owner, SEMS-57 answers 1 and 2 and default 5, 2026-11-22 |
| D109 | Full act-as. While impersonating every action runs as the target with the target's rights only; no super admin power leaks, and a second start is refused because the actor is the target. Every audit row written in an impersonated session stores the real impersonator in the new nullable `audit_log.impersonator_id` (foreign key to `users`, no cascade, indexed), filled from `ActorData::impersonatorId` or the `ImpersonationContext`. Start (`account.impersonation_started`) and stop (`account.impersonation_ended`) each write one row; a forced end (the target's password changed, the super admin's password changed, or the super admin cannot be restored) writes `account.impersonation_ended` with a reason; a target deactivated mid-session ends with the normal end row before the sign-out. The audit viewer and export show `user #1 as user #7`. [Detail](#d109) | Owner, SEMS-57 answer 2 and the audit label answer, 2026-11-22 |
| D110 | The plugin `stechstudio/filament-impersonate` ^5.7 (v5.7.0) is used and wrapped, never forked: the SEMS policy behind `User::canImpersonate()` and `canBeImpersonated()`, `StartImpersonationAction` (ability `accounts.impersonate`) that authorises with `auth.denied` on refusal and writes the start row before the user is swapped, `ImpersonationSession` that rotates the session id and the CSRF token on start and on return and writes the end rows, `EndFailedImpersonation` on the leave route, and `SemsLogoutController` that ends an impersonation before signing out. Starts are limited to 10 a minute per super admin (`RateLimiters::IMPERSONATION`, `sems-impersonation`). [Detail](#d110) | Owner, SEMS-57 answer 3 and defaults 4, 6 and 7, 2026-11-22 |
| D111 | "View as" is a row action on the admin Staff users table, shown only to a `super_admin`, disabled with the policy's reason as a tooltip on refused rows, with a confirmation that names the person, the role label and the panel. It lands on the target's panel home (`StaffPanel::forRole()`, then `PanelLanding`), and "Return" goes back to Staff users at `/admin/staff-users`. No topbar picker, history page, time limit or view-only mode | Owner, SEMS-57 defaults 1 and 2 and the refused rows answer, 2026-11-22 |
| D112 | The plugin banner is replaced by a SEMS view (`resources/views/vendor/filament-impersonate/components/banner.blade.php`): fixed on top, an ink bar with a 1 px gold rule, "Viewing as Maria Santos" with a "COA member" pill and one gold "Return to EHIBE" button, first in the tab order, never dismissible, no script, names escaped. It shows on every panel page and on the error and wrong-panel pages while the session is live | Owner, SEMS-57 default 3, 2026-11-22 |
| D113 | A signed-in user who opens a panel they cannot enter gets a 403 page that names the panel and their own role label, with "Go to the SSG panel" and "Sign out", never a bare Forbidden; an inactive account or a volunteer is signed out at once with a plain reason. Styled 403, 404, 419 and 500 pages share one layout and link to the viewer's own panel when signed in, or to the public page. JSON, Livewire, `api/*`, `staff/*` and `broadcasting/*` answers are unchanged, and a guest still gets the panel login. Valid credentials on another panel's login sign active staff in and show that page. [Detail](#d113) | Owner, SEMS-57 answer 4, default 9 and the login answer, 2026-11-22 |

## Decisions added in SEMS-58

The owner answered the SEMS-58 gate on 2026-11-24 with "use defaults", and left anything that needs Jenkins or the real server as it is (no Jenkinsfile, nginx or host change; OI-193 and D100 stay as they are).

| ID | Decision | Source |
|---|---|---|
| D114 | SEMS-58 widens D61's "read paths only" for stress runs. The local stress suite (`tests/Stress`) also signs in as a demo volunteer and a demo judge (credentials from `SEMS_STRESS_*` shell variables, never committed), stresses every volunteer and judge read, proves each role is refused the other's reads under load (every request answered 403), and storms one result submission with one `Idempotency-Key` from 2 clients for 3 s, then checks the scope still has version 1. Stress writes run only on the local demo edition. Panels are not stressed (the Filament sign-in is a Livewire form; the panel query budgets cover them), and the approval race stays a feature test (`ClaimRaceTest`, `ApproveResultActionTest`). Everything else in D61 stands: Herd only, outside `composer ci:check`, no timing assertion, no rate limit raised | Owner chose the defaults (default 1, 2 and 4), SEMS-58, 2026-11-24 |
| D115 | The PHP suite runs with `--parallel` locally: `composer test` is `php artisan test --parallel`, also in the pre-push gate through `composer ci:check`. GitHub CI has a `check` job (`composer setup`, `composer check`, `npm test`) and two matrices, `tests` (SQLite) and `mysql` (MySQL 8.4 service), each `fail-fast: false` with `shard: [1, 2, 3, 4]`, running `./vendor/bin/pest --parallel --shard=N/4`. The MySQL `migrate:fresh --seed` step runs on shard 1 only. Pinned SHAs, `contents: read`, `persist-credentials: false`, the concurrency group and the caches are kept. Job timeouts: `check` 30 min, `tests` 45, `mysql` 45 (was 90). The reason: the serial suite took 28 min locally | Owner chose the defaults (default 5), SEMS-58, 2026-11-24 |
| D116 | Sessions can list the entries that play in them (`event_session_entries`, owned by Events), set by the organizer on the session form through `SaveSessionAction` (only the event's own entries, audited with the session). The public schedule shows a session's own teams when it lists them, and a two-team session as a matchup with both logos across "vs"; scores stay out of the schedule. The demo splits every round played as games into one session per game with its two teams ("Elimination Day 1 · Game 1"). The five department logos are 256 px WebP files in `public/images/teams`, seeded into `teams.logo_path` and published as `logo` in the schedule prop and the standings snapshot. This amends D77 (no schema change for matchups) without a match table or bracket engine (NG4, D9), and records the owner's permission for the department logos on the public pages (OI-51) | Owner, SEMS-59 clarify answers on 2026-11-25 |

## Decisions added in SEMS-60

The owner answered the SEMS-60 clarify step on 2026-11-25. Telegram (FR-NTF-005, R2-3) is built as staff group alerts and a read-only bot, two days before the Nov 27 freeze.

| ID | Decision | Source |
|---|---|---|
| D117 | Staff alerts go to one Telegram group per staff role: tabulator (COA), organizer (SSG), publication (TVP) and admin (JPG). An admin pastes each group's chat id into System settings, section "Telegram groups" (`telegram.chat.<role>`), and turns on the flag `flags.notifications.telegram` (default off). An empty chat id means that role gets nothing on Telegram. Volunteers and judges never get Telegram alerts (NTF-08). This replaces the prompt default of per-user one-time link codes, a `telegram_chats` table, a page in four panels and private-chat alerts, because [18-privacy.md](18-privacy.md) already treats the group chat id as configuration and not personal data, and to keep the scope small before the freeze. An alert carries the one-line summary only, never scores or ranks (the Payload rule of [13-notifications.md](13-notifications.md)), so the planned template that listed ranks is not used. Not built: per-user linking, private-chat alerts, a Telegram panel page, a mute (NTF-06 stands) and an automatic move to a supergroup's new chat id. [Detail](#d117) | Owner, SEMS-60 clarify answers on 2026-11-25 |
| D118 | The bot answers the owner's command list: `/start`, `/help`, `/link`, `/standings`, `/results [event]`, `/schedule [today\|tomorrow\|YYYY-MM-DD]`, `/live`, `/upcoming`, `/department <code or name>`, `/medals` and `/pending`, with inline keyboard buttons. The standings, medal, department and result commands read only the newest released public snapshot, never a rehearsal edition or an unreleased version, and respect the standings curtain (D101). `/pending` answers only in the chat set as the tabulator or organizer group. There is no `/brackets`: SEMS has no bracket engine or match table (NG4, D9, D77) and round results are never public (D28). Not built: `/me`, `/alerts`, `/unlink`, `/events`, `/event`, `/team`, paging by editing a message, and per-scope command menus | Owner, SEMS-60 clarify answers on 2026-11-25 |
| D119 | No new package: SEMS calls the Telegram Bot API with Laravel's HTTP client, and `laravel-notification-channels/telegram` and `irazasyed/telegram-bot-sdk` stay out. Updates arrive by webhook in production (`POST /api/v1/telegram/webhook`, guarded by a secret header); `sems:telegram:poll` reads updates on local machines without public HTTPS. No new daemon (INF-01). The work is built and merged on its branch now, and deployed only with the approval of COA and the SSG liaison because of the Nov 27 freeze (INF-10). The flag stays off by default | Owner, SEMS-60 clarify answers on 2026-11-25 |
| D120 | The staff commands `/pending` and `/link` also need the sender's Telegram username on `TELEGRAM_AUTHORIZED_USERS` (`services.telegram.authorized_users`), a comma list compared without case and with or without `@`, as in the owner's payment-gateway bot. A sender without a username, or any sender while the list is empty, gets "You are not allowed to run this command." The public commands of D118 stay open to everyone. The local and test-server list is `artoria_910` | Owner, SEMS-60 answer on 2026-11-25 |

## Decisions added in SEMS-65

The owner answered the SEMS-65 clarify step on 2026-11-27 with "use defaults". These decisions fix seven QA reports from the test server.

| ID | Decision | Source |
|---|---|---|
| D121 | A PIN reset also clears the judge's lockout: `failed_attempts` goes to 0 and `locked_until` to null in the reset transaction, with the judge row locked, through the same `JudgeLockout` unit the unlock uses. The `judge.pin_reset` audit row carries the cleared state in `before` and `lockout_cleared` in `after`. The new PIN works at once and the old one fails. Extends D32 | Owner, SEMS-65 answer on 2026-11-27 (QA Table 6 No. 5) |
| D122 | A right PIN for an assignment whose sign-in window (D42) has ended is answered `403` `forbidden` with the stable `detail` `sign-in-window-closed`, and the judge PWA says "Your sign-in window for this event has closed. Ask the event staff." A wrong PIN, an unknown handle and a removed assignment keep the generic `401`. Only a caller who already holds the right handle and PIN can see the new answer, so it tells a guesser nothing. The attempt still does not count toward the lockout and is still audited as `assignment_expired`. Replaces the generic `401` of D53; the rest of D53 stands | Owner, SEMS-65 answer on 2026-11-27 (QA Table 6 No. 5) |
| D123 | The organizer Judges table and the admin Judge reset tools show one Status badge: Removed, "Locked out until HH:MM (N min left)" in Asia/Manila, "Failed attempts N of 5" while the count is above 0 and no lock is set, or Active (an expired lock shows Active). Both tables poll every 5 seconds, so a wrong PIN on another device shows within one poll. Polling, not a realtime channel | Owner, SEMS-65 answer on 2026-11-27 (QA Table 6 No. 5) |
| D124 | The volunteer and judge PWAs switch the bottom bar to the left side rail from 768 px (`md`) instead of 1024 px, so a laptop at 125 to 150 percent display scaling gets the rail. Only the rail moves; the two-pane and two-column page layouts stay at 1024 px. Replaces the 1024 px threshold of D60 for the rail | Owner, SEMS-65 answer on 2026-11-27 (QA Table 5 No. 7) |
| D125 | The panel session cookie ends when the browser closes (`SESSION_EXPIRE_ON_CLOSE=true`, the config default). Only a checked Remember me keeps a staff user signed in across a browser restart, through the remember cookie. A browser that restores its last session on start-up (for example Chrome's "Continue where you left off") keeps session cookies by its own design; that limit is recorded in [17](17-security.md) SEC-11. The volunteer and judge PWAs use tokens and are unchanged | Owner, SEMS-65 answer on 2026-11-27 (QA CL-FTR-0004) |
| D126 | TV mode is an automatic full-screen slideshow that the organizer manages. It lives in the PublicRanking feature (it owns `/` and TV mode), so no new feature and no new FeatureMap edge. The slides are global, not per edition, like branding. Only the `organizer` role manages them, in the Organizer panel, through the ability `publicranking.manage_slides`. Admin and super admin cannot open the Organizer panel (`User::canAccessPanel`), so they get no copy of the screen; they can view as an organizer. The landing page outside TV mode is unchanged | Owner, SEMS-66 answer "use defaults" on 2026-11-27 |
| D127 | Slide kinds are the enum `SlideKind`. Five built-in slides render from code and live data: Standings 25 s, Latest results 15 s, SEMS introduction 10 s, Official partnership (JPG, SSG, COA, TVP from the branding) 10 s and Made by JPG 8 s, in that order, then the organizer's slides. A built-in slide can be reordered, turned off and given a duration, but never deleted or edited in content, and Standings can never be turned off. Organizer slides are `Image` only: an advertisement, sponsor graphic or full-page artwork designed elsewhere at 1920 by 1080, 10 s by default. The `Text` kind of the prompt default was not built (the clarify step recommended Image only); see OI-226. A slide may override its duration with 5 to 120 whole seconds | Owner, SEMS-66 answer "use defaults" on 2026-11-27 |
| D128 | Slide images go through `PhotoStore` with the logo types (PNG, JPEG, WebP), the 1.5 MB and 25 megapixel caps and the re-encode, under a random 40-character name in `slides/` on the private `local` disk, served only by `GET /slides/{file}` and only while its slide is on. Alt text is required, one line of at most 200 characters. An organizer may upload at most 10 images a minute, and the slideshow holds at most 30 organizer slides. No HTML, SVG, PDF, video or link is accepted | Owner, SEMS-66 answer "use defaults" on 2026-11-27 |
| D129 | The built-in slides are inserted by the migration that creates `public_slides`, not by a seeder, because the container seeds only on its first boot (`deploy/docker/entrypoint.sh`), so a seeder would never reach a running server. A second run creates nothing because the migration runs once | SEMS-66 build, 2026-11-27 |
| D130 | Slide copy. SEMS introduction: "SEMS, the Scoring and Event Monitoring System", then "Volunteers submit results. COA alone verifies them. The public ranking shows only verified results, released after a delay." (from docs/01, with the tabulator label from the branding), then the edition name. Partnership: "An official partnership of" over the four panel logos, labels and names. Credit: "Made by JPG" (the admin panel label), the admin panel name and the existing credit line "Builds and operates SEMS, the Scoring and Event Monitoring System behind this page.". Organizer graphics may appear on the public page in TV mode only: the "no photos" rule of PUB-03 and PRV-02 means photos of people and evidence. Organizers may upload sponsor graphics; SEMS seeds and invents none. Closes OI-30 | Owner, SEMS-66 answer "use defaults" on 2026-11-27 |
| D131 | TV playback. Each slide stays for its duration, timed from a monotonic clock, then crossfades for 700 ms to the next playable slide, looping; under reduced motion it cuts. Latest results is skipped while there is no released result or the curtain is up, an image that fails to load is skipped, and Standings always plays, so the loop is never empty. The race-in replays when Standings enters. A thin progress bar shows the time left. Controls appear on pointer move or focus: Previous, Pause or Play, Next, the slide counter, Full screen and Exit TV mode; Space pauses, the arrow keys step and Escape exits. Rotation pauses while a control has focus and while the tab is hidden (WCAG 2.2.2). Screen Wake Lock is requested in TV mode and released on exit. The `slides` prop is refreshed by a partial reload every 5 minutes and when the tab returns, and a change applies at the next slide; the 30 s snapshot poll is unchanged. Replaces, for TV mode only, the rule that the race is the public page's single long moment | Owner, SEMS-66 answer "use defaults" on 2026-11-27 |
| D132 | The TV slide transition is a page turn: the next slide wipes in from the left in 900 ms behind a moving ink rule while the outgoing slide sinks back, then the new page's content rises in one item after another; under reduced motion it is a 300 ms fade. Every slide but Standings and an image carries the board's masthead (wordmark, edition, clock). Replaces the 700 ms crossfade of D131 | Owner request on 2026-11-27 ("add more animation between slides", "fix the design") |

## Decisions added in SEMS-67

The owner asked to change every event that plays rounds from sessions to rounds (Round 1, Round 2, Round 3 and so on), to assign volunteers per round, and to let a volunteer enter a round's score and who won. At the clarify step on 2026-11-28 the owner answered "use defaults".

| ID | Decision | Source |
|---|---|---|
| D133 | A round is the scheduled competitive unit of an event: one specific time (`starts_at`, `ends_at`), venue and day number, an optional name (blank reads "Round {sequence}") and a format, `match` or `ranked` (`RoundFormat`). A match round is one head-to-head game between side 1 and side 2, and is not a ranking. A side is a team of the event, or the winner or loser of an earlier round of the same event (`round_sides`, owned by Scoring), resolved on read from that round's official result, never stored resolved. Only formats that rank a field (heats, Swiss, quiz, judged shows) are ranked rounds, and a judged round is never a match. An event may have no rounds (for example Hip hop): one whole event with a final ranking only. An event is a range of days, and each round is one time. Sessions stay for events without rounds and for production sessions. This amends D77 and D116 and the "no match table" reason of D118: matches and sides now exist, but there is still no bracket engine and no placing engine (NG4, D9), and round results never change standings (D12) | Owner, SEMS-67 clarify answers on 2026-11-28 (use defaults) |
| D134 | Volunteers are assigned per scope: a round, or the whole event (`volunteer_assignments.round_id` null), with one primary per scope. A round assignment covers only that round. A whole-event assignment covers the final ranking and an event without rounds, and no longer covers rounds. A result submit or edit outside the actor's scope is `404` with an `auth.denied` audit row, reason `submissions.not_assigned`. COA assigns on the event's Volunteers tab (any number of rounds per row, none for the whole event), and each volunteer's View page lists the assigned rounds. The assignment audit row lists `{user_id, round_id, is_primary}` before and after. Replaces the per-event model of D63 and the default of OI-13 for rounds; who assigns (COA, D63) is unchanged | Owner, SEMS-67 clarify answers on 2026-11-28 (use defaults) |
| D135 | A match result reuses `result_versions` and `result_entries` and the existing volunteer payload, with no new table or field: two entries, one per side. A win ranks the sides 1 and 2, a draw ranks both 1, and a walkover gives the winner rank 1 and the absent side `forfeit`, `no_show` or `disqualified` with no rank and no score. The score per side is the optional `raw_score` (chess 0.5, set counts), and set detail goes in the remarks. Entries other than the two sides, any other outcome, and any submission while a side is unresolved are refused (`422`). A draw leaves the winner and loser of that round unresolved; a walkover counts the absent side as loser. The COA state machine, idempotency, photos and the outbox are unchanged | Owner, SEMS-67 clarify answers on 2026-11-28 (use defaults) |
| D136 | Correction guard: COA cannot approve a new official version of a match round that changes its winner or loser while a later round that takes that winner or loser has a result that is submitted, under review, approved or locked. The refusal is `409` `version-conflict` (`DependentRoundPlayedException`): "The winner of Round 1 cannot change while Round 2 has a result. Reopen Round 2 first." A correction that keeps the same winner passes | Owner, SEMS-67 clarify answers on 2026-11-28 (use defaults) |
| D137 | An event's span is derived on read from its rounds and sessions (the first start or day to the last end or start or day) and never stored. It reads "Day 1 to Day 5", "Day 1" for one day, or dates such as "Mar 23 to Mar 27" when day numbers are missing. It shows in the organizer and tabulator event lists ("Days"), the volunteer app, the public schedule (inside the category line, only for a multi-day event) and the Telegram schedule lines (only for a multi-day event). Rounds are listed on the public schedule and in the bot beside sessions, with both sides of a match and a placeholder for a side not known yet; scores and round results are never shown | Owner, SEMS-67 clarify answers on 2026-11-28 (use defaults) |
| D138 | The judge token expiry base is the latest end over the event's sessions and rounds, where a slot with no end counts as the end of its Manila day, then plus 6 hours as before. It was the session that starts last. Amends D42 | Owner, SEMS-67 clarify answers on 2026-11-28 (use defaults) |
| D139 | Storage detail of D134: `volunteer_assignments.scope_key` is `coalesce(round_id, 0)`, a stored generated column on MySQL and a virtual one on SQLite, because SQLite cannot add a stored generated column with `ALTER TABLE`. The unique keys are (`event_id`, `scope_key`, `user_id`) and (`event_id`, `scope_key`, `primary_slot`). `volunteer_assignments.round_id` has no cascade, because MySQL forbids a cascading foreign key on the base column of a stored generated column, so deleting a round that has assignments is refused as in use. A rollback folds round rows into one whole-event row per volunteer and event and drops the primary flag of a round row | SEMS-67 build, 2026-11-28 |
| D140 | A volunteer has no department. Every volunteer is a COA member and every COA member is a BS Accountancy student of the BC department, so a department says nothing. `users.team_id` and its foreign key are dropped (rollback brings back an empty column), the team field leaves the volunteer form, the volunteer table, the create and edit Actions, the volunteer list contract, the profile (`GET /api/v1/me`, the volunteer login) and the volunteer app's account screen. The demo and rehearsal volunteers are renamed `demo.vol1` to `demo.vol10` and `rehearsal.vol1` to `rehearsal.vol5`, with no department in their names | Owner request on 2026-11-29 ("remove the department field in volunteers"), drop and rename confirmed |
| D141 | Amends D103 (SEMS-68): only `organizer` hides, edits and reveals the public standings, no longer `tabulator`. The abilities `publicranking.curtain` and `publicranking.reveal` move to the organizer in `PublicRankingAccess`, and the Public standings page moves from the tabulator panel to the organizer panel (`/organizer/public-standings`, Results group, after the Standings). The tabulator keeps no page, navigation item or ability, and `/tabulator/public-standings` is 404. Unchanged: the system actor holds `publicranking.reveal` for the scheduled reveal only (D102); `admin` and `publication` keep the read-only release status line (D107), which now names the organizer panel; the six changes a minute per actor, the audit actions and the subject; a curtain raised before the move stays valid and the organizer can edit or reveal it. D101, D102 and D104 to D107 stay | Owner, SEMS-68 feature details and clarify answers on 2026-11-29 (use defaults) |

## Decisions added in SEMS-69

The owner asked for an organizer award catalogue per event with the points each award adds, and for COA to set each winner in the final deliberation, with the individual winner shown on the public page. At the clarify step on 2026-11-29 the owner answered "use defaults".

| ID | Decision | Source |
|---|---|---|
| D142 | Amends D87 (SEMS-69): an award catalogue now exists. Only `organizer` creates, edits, archives and deletes awards (ability `standings.manage_awards`, organizer panel Awards resource, Results group). An award belongs to exactly one event of the edition and has a title (trimmed, 3 to 100 characters on one line, unique per event while not archived, case folded) and preset points in integer tenths from 0 to 100000. An award is editable only while it has no active winner, its final deliberation is not finalized and its edition is not closed. It is deleted when it never had a winner, else archived. There are no award categories, tiers or templates, no edition copy and no edition-wide award: Best Float, Pabibo, Pickleball faculty points and the four-place Hiyas special awards stay manual additions where COA types the points (D87 to D96 stay) | Owner, SEMS-69 feature details and clarify answers 9, 15, 16, 17, 22 on 2026-11-29 (use defaults) |
| D143 | Amends PRV-02 (SEMS-69): the individual name of an award winner is public by design, next to the award, the event and the team. It is the only personal data on the public pages. SSG gets the winner's consent off-system, and the privacy notice says award winner names are published. COA sees "Shown on the public page after release." under the name field. Closes OI-15 for award winners only: placements stay department codes | Owner, SEMS-69 clarify answer 2 on 2026-11-29 (use defaults) |
| D144 | Award winners (SEMS-69): one winner per award while active (no ties, no multiple recipients), a team plus the individual's typed name (trimmed, 3 to 100 characters on one line). The points always go to the team. Only `tabulator` assigns or removes a winner (ability `standings.assign_award_winner`), only while the final deliberation is In deliberation, from the consolidation board. The team must have a place in the official result of the award's event (the D91 rule). A winner of an award with points records one addition linked to it, with the award's title, event and points read from storage, so the tally, history and exports reuse the additions path and D90 holds (total and `accumulated` order only). A 0-point award records the winner and no addition. The day counted is the Manila day of assignment held inside the edition dates. Removal needs a reason of 10 to 500 characters and removes the linked addition in the same transaction; there is no edit (the D80 and D93 pattern). The Additions page shows award-linked additions read-only with their winner and refuses to remove them. Finalize is allowed with unassigned awards, lists every award with its winner or "no winner yet", freezes the winners and counts them on `deliberation.finalized` (`award_winners`) | Owner, SEMS-69 generator answers A1 to A7 and clarify answers 1, 10 to 14, 18 |
| D145 | Public awardees (SEMS-69): the snapshot gains an optional key `awards` (`award`, `event`, `code`, `name`, `points`, `awarded_on`), newest first, only once the final deliberation is finalized, from the next run that publishes (the D89 pattern, so usually the final snapshot at close), never while In deliberation. The key is left out when there is no awardee, so every earlier document stays byte for byte as before, and `schema_version` stays 2 (the D95 and D106 pattern). Curtain mode leaves the key out. Anonymous mode keeps award, event, name and points with `code` null. `/board/standings.json` and `/api/v1/public/standings` carry the same key. The public page shows an Awards group in the latest results and the TV Latest results slide shows up to two awardees. A 0-point award shows no points. Telegram shows nothing new. A removed winner or an archived award leaves the next published snapshot | Owner, SEMS-69 clarify answers 3 to 8 |
| D146 | Awards elsewhere (SEMS-69): no notification and no new report. The Additions table and its export gain an Award winner column. The rehearsal reset and the demo purge delete award winners with their additions and keep the award catalogue. The demo seeds Best Debater (75 points) and Best Speaker (0 points) for Debate, with no winner and no name | Owner, SEMS-69 clarify answers 19 to 21 |
| D147 | Amends D144 (SEMS-69): an award winner is the team itself, one person or several people. COA picks one of the three on Assign award winner. The row stores `winner_names`, a list of 0 to 10 names (each trimmed, 3 to 100 characters on one line): empty for the team, one name, or 2 to 10 names for a group. The points still go to the team. The public `name` is the names joined with commas, or null for the team, so `schema_version` stays 2. The key ships in the same release as this change, so no earlier client reads a null name | Owner, after SEMS-69 |

## Decisions added in SEMS-70

The owner asked to revamp the competition: keep every existing way of running an event, add generated round robin, single elimination and double elimination brackets, put a Rounds relation manager on each event, draw each format on a page with simulation and match edits, show it live to every staff panel, and replace the plain-text screens with Filament layouts. At the clarify step on 2026-11-30 the owner answered the questions. These rows record what was built from the answers.

| ID | Decision | Source |
|---|---|---|
| D148 | Amends NG4, D9 and D133 (SEMS-70): SEMS generates round robin, single elimination and double elimination brackets from a per-event competition format (`events.competition_format`, `CompetitionFormat`), which is separate from the scoring format. The competition format says how teams reach their place, and the scoring format (rank points or rubric) says how a place becomes points. Final ranking only is the default for every event and keeps today's behaviour: no rounds, hand-made rounds, ranked rounds or a judged round, with the final ranking entered or tabulated. A judged event must stay Final ranking only. The format locks once the event has a result version or a forfeit report. `ScoringFormat::RoundRobin` stays for old rows and is hidden from the event form | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D149 | Seeding and byes (SEMS-70): the organizer orders the seeds on the build step, prefilled from the entry order. Seeds take the standard slots, so seeds 1 and 2 meet only in the final, and the byes go to the top seeds. A bye has no round row: the team is written into its next match as a team side. Until the event has any result the organizer can swap two teams across the opening slots in the diagram. Later rounds follow the format and are never rewired by hand. A bracket takes 2 to 64 entries | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D150 | Third place and the grand final (SEMS-70): single elimination has an optional Battle for Third between the semifinal losers, on by default and added only when there are two semifinals; without it both semifinal losers place 3. Double elimination drops each winners loser into the losers bracket with the standard crossover (the drops reversed on every other major round, starting with the first), then plays a Grand Final and a conditional Grand Final Reset. When the winners champion wins the Grand Final, the reset is Not needed: it is skipped by the event lock, left out of the volunteer rounds and the public schedule, and a result for it is refused | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D151 | Placings and the league table (SEMS-70): placings follow the bracket and never total wins, because in double elimination the champion can have fewer wins than the runner-up. Single elimination: 1 and 2 from the final, 3 and 4 from the Battle for Third or both semifinal losers 3, then ties by the round of elimination. Double elimination: 1 and 2 from the Grand Final, 3 the losers final loser, 4 the losers semifinal loser, then ties by losers round. Round robin: a league table from approved matches with 3 points for a win, 1 for a draw and 0 for a loss, ordered by points, points between the tied teams, score difference and scores for; level teams share a rank. Closes OI-03 and OI-229 | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D152 | Amends D12 and D28 (SEMS-70): for a generated format the system builds the final ranking from the bracket placings once the last needed match is approved, and submits it as the system actor with the remarks "Built from the approved matches of the bracket.". COA approves it once through the normal review. A typed final ranking for a generated event is refused with an `auth.denied` row, reason `submissions.bracket_ranking_is_automatic`. Match results still never change standings by themselves: only the approved final ranking does. Final ranking only events are unchanged. Closes OI-228 Extended by D160 to the pageant ranking. | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D153 | An elimination match needs a winner (SEMS-70): a draw in a winners, losers, grand final or Battle for Third match is refused when a match result is submitted, edited or revised ("An elimination match needs a winner. Enter who won, or a walkover."). A walkover still counts the absent side as loser (D135). A round robin match allows a draw | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D154 | Structure lock and rebuild (SEMS-70): building, rebuilding and removing a bracket is allowed only while the event has no result version and no forfeit report. It runs in one transaction under a row lock on the event's rounds, replaces only the generated rounds and their sides, numbers them after the hand-made rounds, and writes one `bracket.generated` audit row with the rounds and sides before and after, the seeding and the third-place choice. A replay that hits the unique bracket key is refused. A swap writes `bracket.teams_swapped`. A generated round keeps its format, sides and bracket place (`InvalidBracketException::structureLocked`) and cannot be deleted on its own; its name, schedule, venue and day stay editable through `SaveRoundAction` | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D155 | Bracket page (SEMS-70): one page per event at `/{panel}/events/{record}/bracket` in the organizer, tabulator and publication panels (`EventBracketPageBase`), opened by a "Bracket" action on event rows and View pages. The organizer builds, rebuilds and removes the bracket, previews it, plays what if picks and edits matches; COA and TVP read it, and COA opens "Review result" from a match card. Preview and what if live in Livewire state only and are never saved. No result is typed in the diagram. The page polls every 10 s while visible and shows "Updated hh:mm". Abilities are reused: `scoring.manage_rounds` for every change and round read access for the page. The organizer Events resource gains a View page with a Rounds relation manager, and the tabulator and publication View pages a read-only one. Amends OI-230: the staff diagrams are done, the public page and the volunteer and judge apps stay open | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D156 | Plain-text staff screens become Filament infolists with the same facts (SEMS-70): the standings Breakdown modal, the consolidation board, the deliberation actions, the judging progress pages, the COA review page, and the admin Health and Backup pages. Hints and empty states stay plain sentences, so the overall scoring and tie-break pages are left alone, and the results chart and the PIN card are unchanged | Owner, SEMS-70 clarify answers on 2026-11-30 |
| D157 | Hiyas is a Socio-Cultural pageant with weighted segments (SEMS-71): Hiyas ng NDDU is no longer a category. Each title (Binibini, Ginoo) is one pageant event in Socio-Cultural with its own segments and its own crown points, because the COA 2026 tally adds both crowns and an event has one final ranking. `CategorySeeder` no longer seeds `hiyas`; an existing edition keeps its data, SSG moves the events on the event form and archives the empty category, no data migration. Amends FR-EVT-003, D75, D76 (the Hiyas tier stays as the pageant's points table) and D78 (each segment has its own criteria). Closes OI-02, OI-167 and OI-181 for the crown | Owner, SEMS-71 clarify answers 2, 3 and 4 on 2026-11-30 |
| D158 | Pageant and segment (SEMS-71): the event form has a "Pageant (has segments)" toggle. A segment is an ordinary event with `parent_event_id` and `segment_weight`, one level only (a segment is never a pageant or a parent), named "{pageant}, {segment}" so the edition's unique event name holds; renaming the pageant renames its segments. A segment is judged with the `average` method (rank sum refused) and reuses criteria, judges, PINs, rounds, sessions, volunteers, results and the COA state machine. The pageant is not judged, uses Final ranking only and has no rounds or sessions of its own. The COA workbook's nesting (pre-pageant inside the minor awards inside the crown) flattens to exact weights, so there are no groups, cuts or per-round criteria | Owner, SEMS-71 clarify answers 1, 5 and 6 |
| D159 | One tally rule (SEMS-71): `EventData::countsTowardStandings()` is scored and not a segment. Standings, the deliberation, the consolidation board, the scoring facts of the overall scoring check, the release run, the public snapshot and the Telegram pending list use it. A segment has no points table (refused) and its results never reach the public side. Only the pageant's approved final ranking scores, through its points table (2500, 2350, 2175, 1975). This overrides the segment award points of the COA POINT SYSTEM sheet and docs/29 line 131 (those stay manual additions, OI-244) | Owner, SEMS-71 clarify answers 4 and 10 |
| D160 | The pageant ranking (SEMS-71, amends D152): flat weights per segment in percent with two decimals, totalling exactly 100, prefilled with the flattened 2026 COA weights (Hiyas on the Go 1.20, Closed-Door Interview 4.20, Advocacy Campaign Video 2.40, Talent 4.20, Advocacy Campaign Speech 6, Production Number 4, Sports Attire 4, Festival Attire 6, Evening Gown and Formal Wear 8, Final Q and A 60). A segment's score is its approved final ranking `raw_score` (the mean of the judges' weighted totals on 0 to 100). An entry with `forfeit`, `no_show` or `disqualified` in a segment scores 0 there. The weighted total is rounded half up at three decimals; equal totals share the place and the event's tie policy applies. The queued listener `SubmitPageantRanking` submits the ranking once, as the system actor, when every segment has an approved result; COA approves it through the normal review. A typed final ranking on a pageant is refused with `auth.denied`, reason `submissions.pageant_ranking_is_automatic`. Hiyas on the Go is a judged segment scored by one SSG judge who converts the raw points to 0 to 100 (OI-257) | Owner, SEMS-71 clarify answers 5 to 9 |
| D161 | Pageant locks (SEMS-71): the segment list and weights lock once any segment has an approved result; the pageant flag locks like the other policy fields. The pageant locks only after every segment is locked. Deleting a pageant that still has segments is refused. A segment whose pageant ranking is approved cannot get a new official result (409, `PageantCrownApprovedException`, the D136 pattern) | Owner, SEMS-71 clarify answer 16 ("make it secure") |
| D162 | Segment workflow (SEMS-71): entries live on the pageant and `SaveEntriesAction` syncs them to every segment in the same transaction; a segment's entries are read-only. Judges are assigned per segment (3 for pre-pageant, 5 for pageant night); "Copy judges" (organizer) assigns chosen judges to chosen segments in one transaction and shows every new PIN in one credential card. Volunteers are assigned per segment; "Copy volunteers" (COA, D134) adds chosen volunteers to chosen segments. Segment results come from tabulation as today | Owner, SEMS-71 clarify answers 11 to 13 |
| D163 | Event visibility (SEMS-71, owner's addition): every event has "Open to the public" (default on). An event that is not open stays on the public schedule with its day, time and venue and a "Closed to the public" tag. Every event has "Release results on the public page" (default on). When off, the release time field hides, the approved result is withheld and never released, a manual publish is refused, and its points still count toward the standings and the final deliberation. A segment is never released | Owner, SEMS-71 clarify answer 14 and the follow-up answers on 2026-11-30 |
| D164 | Pageant screens (SEMS-71): the organizer pageant View page has a full-width Segments relation manager (weight with a total, schedule, judges, volunteers, result state) with Edit segments and Copy judges, and a Pageant breakdown of approved results (entries by weighted total, each segment's contribution, place). Tabulator and Publication show both read-only, and Tabulator adds Copy volunteers. COA has a live "Pageant monitor" page (5 second poll) with each segment's newest result in any state, judging progress and a provisional crown. SSG and TVP see approved results only | Owner, SEMS-71 clarify answer 15 and the follow-up answer on the live view |
| D165 | Rounds table and View round (SEMS-71): the round table drops the Kind and Format badges and shows a Matchup column ("CEAT vs BC", the placeholder "Winner of Round 1 vs Loser of Round 2" while unresolved, "6 entries" for a ranked round), resolved in one batch per page. Every Rounds relation manager (organizer, tabulator, publication) and the organizer Rounds resource get a read-only View round slide-over: matchup with codes, squad names and logos, kind and format, schedule, status, the official result per side and its state, judging progress, and the rounds it feeds and is fed by. Publication does not see unreleased scores | Owner, SEMS-71 clarify answers 17 and 18 |
| D166 | Credentials are shown to the issuer for 30 minutes (SEMS-71, amends FR-ACC-008, FR-JDG-002, FR-JPG-002, docs/07, A04, AB8): every password or PIN issued in a panel (staff creation and reset, volunteer creation and reset, judge PIN assign and reset) opens a credential modal with the username or handle, the value with a copy button, the expiry and a countdown, and print for PINs. The plain value is `Crypt`-encrypted in the cache under a key built on the server from the target, for exactly 30 minutes by `Clock`, never in a table, log, audit row, notification or Livewire property. The issuer reopens it in the same panel while holding the reset ability, and `admin` and `super_admin` open it from the Admin panel for tech support; nobody opens it during an impersonation. Each open writes `credential.viewed` without the value. A new issue replaces it; the target's own password change, a PIN reset and a judge removal clear it. A short confirmation toast stays, without the value. The CLI `sems:create-staff` and Sanctum tokens stay shown once | Owner, SEMS-71 clarify answers 19 to 23 and the follow-up answer on admin access |

## Details

The full text of each decision whose cell was too long for its table. The table keeps the first sentence.

### D37

Decision:

- Every code check runs locally before each commit and before each push, through Husky git hooks, so bad code does not reach GitHub and CI minutes are not spent on what a hook can catch.
- The hooks call project scripts for every code check, and hold only the commit message check and the staging guard. `composer ci:check` is the one gate, and it runs unchanged in the pre-push hook and in CI.
- A hook is never skipped and a check is never weakened to pass.
- The commit subject must be `type: [TB-#] Action item` (replaced by D49)

### D38

Decision:

- The shared kernel `app/Shared` holds the types every feature needs: roles, actors and token abilities, audit entry types and the recorder contract, settings keys and the reader contract, the clock, problem+json, HTTP middleware and limiters, the photo store and the rehearsal purge contract.
- It never imports a feature.
- Features still never import another feature's `Models`, `Policies`, `Api`, `Filament` or `Listeners`.
- Cross-feature reads use contracts and DTOs, and cross-feature writes call the other feature's public Action inside the caller's transaction (ADR-31 stands)

### D39

Decision:

- The allowed cross-feature dependencies are exactly the map in `tests/Architecture/FeatureMap.php`, and a test fails the build on any other import.
- Two extensions to the TB-2 map are approved: Accounts to Directory and Submissions to Scoring.
- Six more edges from three features were added by the build and are **not yet confirmed**: Verification to Accounts, Notifications to Editions, Events and Judging, and Health to Submissions and Editions (OI-65)

### D41

Decision:

- Rehearsal point values are allowed in rehearsal editions only. `DemoRehearsalSeeder` gives each of its events a points table of 10.0, 8.0, 6.0, 4.0 and 2.0 for places 1 to 5.
- These are demonstration values, not SSG's. `DatabaseSeeder` seeds no points table, so a real edition has none until SSG enters it (OI-07).
- The rule is kept by what is seeded: `SavePointsTableAction` does not distinguish a rehearsal event from a real one

### D42

Decision:

- A judge token expires six hours after the end of the event's last session.
- When that session has no end time, it expires six hours after 23:59:59 (Asia/Manila) on the date of that session.
- When the event has no session, it expires six hours after 23:59:59 (Asia/Manila) of the login day (ASSUMED: an event without a session has no date of its own).
- The instant is worked out in Asia/Manila and persisted in UTC (`TokenExpiry`), so the server ends the token at the moment the rule names.
- A PIN whose expiry has already passed matches no seat and counts as a failed attempt

### D44

Decision:

- The scoring policy and the structure of an event lock as results arrive.
- Once the final ranking of the event has been approved (`events.official_version_id` is set, or the event is locked), `scoring_format`, `is_scored`, `is_judged`, `tie_policy`, `forfeit_policy` and `round_rule` cannot change, and neither can the points table or the entries: the refusal is 403 `Result already approved` (`PointsTableLockedException`).
- Once the event has any result version or forfeit report, `is_judged` cannot change and a round's `kind` cannot change, and entries cannot be added, restored, relabelled or removed: the refusal is 422.
- The release delay override is not locked.
- The SSG forms disable the locked fields.
- This widens FR-EVT-019, which named the points table and the scoring format only

### D45

Decision:

- **ASSUMED.** The current edition is chosen in this order: the edition a JPG or SSG user picked in the switcher (a rehearsal edition only while the setting `flags.rehearsal_visible` is on), else the active real edition, else the only rehearsal edition that is not closed (Draft and Active both count) while that flag is on.
- With two or more open rehearsal editions, or the flag off, there is none.
- This is `CurrentEdition::resolve()`. `activeReal()` stays real-only, so the public page, the release run and Health never see a rehearsal edition.
- During a rehearsal that runs beside an active real edition, COA and TVP still resolve the real edition.
- Whether COA and TVP get an edition switcher is OI-81

### D46

Decision:

- A real edition cannot be closed while approved final rankings wait for release. `CloseEditionAction` asks the `EditionCloseGuard` contract how many official final rankings of the edition have no `published_at`, and refuses with 409 `version-conflict` (`ResultsWaitingForReleaseException`) when the count is above zero.
- A rehearsal edition is exempt.
- The close dialog in the SSG panel shows the count.
- Editions declares the contract with the null default `NoUnpublishedResults`, and Verification rebinds it (`UnpublishedApprovedResults`, FEA-12).
- Closing stops releases (PUB-05), so a result approved but not yet released would never reach the public page

### D47

Decision:

- The product is named Scoring and Event Monitoring System, short name SEMS.
- It replaces TrackBase USS and the long form Unified Scoring System. `APP_NAME` is the full name, and the wordmark, the panel brand and the PWA names (SEMS Volunteer, SEMS Judge) use the short name.
- Long slug `scoring-and-event-monitoring-system` for the repository, the folder, the Herd host and the Composer package `jpg/scoring-and-event-monitoring-system`.
- Short slug `sems` for machine-facing names: database `sems` and `sems_ci`, backup name, `/var/www/sems`, the files in `deploy/`, the npm scope `@sems/*`, browser storage keys, rate limiter and nginx zone names, CSS tokens `--sems-*`.
- Env prefix `SEMS_`, command prefix `sems:`, config file and key `sems`, Sanctum token prefix `sems_`, problem type base `https://sems.example/problems`.
- The Jira key is `SEMS`: new tickets are `SEMS-#`, and tickets up to TB-14 keep their `TB-#` id. `docs/reference/` keeps the old name as historical input

### D48

Decision:

- SEMS has a mark of its own, the Segment S: the S of SEMS drawn as a scoreboard digit (it also reads as 5, one segment per department), with the middle segment in gold.
- It is the favicon, the apple-touch icon, the PWA install icons (green tile for SEMS Volunteer, gold tile for SEMS Judge), the wordmark and the panel brand.
- The NDDU seal and the SSG, COA, TVP and JPG logos stay organisation marks: the organisations section of the public page, each panel's login page and each panel's header band (`resources/views/filament/panel/band.blade.php`).
- This supersedes the line in [16-ux-and-ui.md](16-ux-and-ui.md) that kept the NDDU seal as the browser favicon.
- The mark is hand-built SVG (paths only), its path data has one source (`frontend/packages/ui/src/components/brand/artwork.ts`), and the usage rules are in [16-ux-and-ui.md](16-ux-and-ui.md)

### D50

Decision:

- A local demo edition (named `Vivo Marista 2026 (Demo)` since D74) of kind real is allowed, built only by `DemoIntramuralsSeeder` through the real Actions, only when `APP_ENV` is `local` or `testing` and no other real edition exists. The seeder refuses otherwise and changes nothing.
- It scopes D41: the demo points table 10.0, 8.0, 6.0, 4.0 and 2.0 is also allowed in this local demo edition. It scopes PRV-08: fake accounts and fake data are also allowed in this local demo edition, never real personal data.
- Its results reach the local public page only through `sems:release-due`, like a real edition.
- A `ScenarioClock` (`app/Shared/Support`) is bound in place of the system clock while the seeder runs, so the history is backdated through the Actions. The system clock is restored afterwards.
- `sems:demo:advance` and `sems:demo:purge` are local-only commands in `routes/console.php`. They add no feature edge, no route and no ability.
- The purge deletes the demo results and published snapshots, which extends the D40 exception to D26 to this local edition only. It closes the edition, clears the demo privacy notice and deactivates the demo accounts except `demo.jpg`.
- The edition row stays after a purge, because `audit_log` has a foreign key to `editions` and audit rows are append-only

### D51

Decision:

- Each edition has an overall scoring method, `editions.overall_scoring_method`: Accumulated points (`accumulated`, the default and exactly the behaviour before SEMS-18) or Percentage-based (`percentage`). The method of each edition is its own. A new rehearsal edition starts as Accumulated, and the demo editions stay Accumulated.
- In a Percentage edition each category carries a weight, the weights total exactly 100.00 percent, and every category that holds a scored event of the edition carries one. A weight of 0 is not allowed (A20, OI-101).
- **ASSUMED** formula M1, leader-relative (A17): per category, a department's contribution is the weight times its category points divided by the highest category points of any department in that category. Each contribution is rounded half up to 0.01 percent, and the overall score is the sum of the rounded contributions (A18). A category with no counted result, or whose leader has 0 points, gives 0 to everyone, and the other categories are never rescaled (A19). Departments tied on the top category points each get the full weight. The rules and examples are in [09-scoring-rules.md](09-scoring-rules.md) (EX-H, EX-I).
- The always-first tie-break rule `total_points` compares the overall score in a Percentage edition. Every other tie-break rule is unchanged. Raw points, medals and events counted are still computed and shown.
- Only SSG sets the method and the weights, on its own SSG page "Overall scoring" (FR-SET-010). The edition create and edit form does not carry them, so one entry point writes the setting. This deviates from the clarification default "edition form plus page".
- **ASSUMED** lock (A20): once any event of the edition has an approved final ranking, the method and the weights cannot change (403). Nothing unlocks them (OI-100).
- A save recomputes the official and projected standings. The public page changes only at the next release run that publishes a result, as before.
- Alternatives shown to the owner and not chosen: M2, a share of the category total (the contributions split the weight, with rounding drift such as a category summing to 25.01); M3, the winner takes the whole category (ties and second places are lost); M4, a rank-to-share table (a new table SSG would have to enter). The owner answered "all defaults" on 2026-11-02, so M1 stays ASSUMED until SSG and COA confirm it and the rule sheet of the earlier intramurals that used a percentage rule is found (OI-99)

### D52

Decision:

- Saving a department in the SSG panel with a changed `code`, `name`, `team_name`, `color_fill`, `color_text` or `color_outline`, or renaming a category, refreshes every place that shows that identity in the same transaction. A new department, a new category, a save with no change, and a category change that keeps the name refresh nothing.
- Staff standings: the official and projected standings of every edition that is not closed and already has standings are recomputed (FR-SCR-010 still holds, they are a pure function of their inputs, which include the identity). Closed editions and their final snapshot never change, because they are the historical record (OI-103).
- Public snapshot: only the active real edition, and only when it already has a published snapshot, gets a new version built from its last released standings with only the department code, name, team name and colours and the category names refreshed (FR-PUB-014). Points, overall scores, ranks, medals, ties, counted events and corrections stay exactly as released, so no unreleased result, future `release_at` or later tie decision can appear. A rehearsal edition never publishes. The audit row is `release.run` with `versions_released` 0 and reason `department_identity_changed` or `category_name_changed`.
- A republish is not a release: it dispatches no `ReleaseCompleted`, so no "Public release done" notification and no broadcast. The public page picks the new version up through its polling and ETag.
- This relaxes the rule "the public snapshot is rebuilt only by the release command" ([Project rules](guides/developer-onboarding.md#project-rules), [14-public-ranking.md](14-public-ranking.md)). Every number on the public page still changes only at a release run.
- Wiring: the contract `DirectoryChangeFollowUp` in Directory (null default, FEA-12), implemented by PublicRanking, which reaches Standings. That needs the new edge PublicRanking to Directory, limited to Contracts and DTOs.
- Alternatives shown to the owner and not chosen: a chain of three contracts (Directory to Events to Standings to PublicRanking) with no new edge; recomputing the released view on a department save, which could publish tie-break changes and tie decisions made after the last release (OI-102); writing the snapshot file inside the transaction instead of after the commit.

### D54

Decision:

- Panel code lives in `app/Filament/{Admin,Organizer,Tabulator,Publication}/{Resources,Pages,Widgets,Livewire}` and `app/Filament/Components/<Kind>`. Each resource keeps its form in `Schemas/<Name>Form.php` and its table in `Tables/<Name>Table.php`, which call static methods of model traits in `app/Features/<Feature>/Models/Traits/{Forms,Tables,Infolists}`. The full rule set is ADR-44.
- It replaces FEA-10 (one `Filament/<Panel>` subfolder per feature, TB-11). Duplicate panel helpers were merged.
- The move changed no route, schema or ability

### D55

Decision:

- Role values: `jpg_admin` to `admin`, `ssg_officer` to `organizer`, `coa_member` to `tabulator`, `tvp_staff` to `publication`. `volunteer` is unchanged. Labels in code: Administrator, Organizer, Tabulator, Publication staff.
- Panel ids and paths: `jpg` to `admin` (`/admin`, still the default panel), `ssg` to `organizer`, `coa` to `tabulator`, `tvp` to `publication`. The providers are `AdminPanelProvider`, `OrganizerPanelProvider`, `TabulatorPanelProvider` and `PublicationPanelProvider`; the `StaffPanel` cases and the route names `filament.<panel>.*` follow.
- Broadcast channels `role.admin`, `role.organizer.{edition}`, `role.tabulator.{edition}` and `role.publication.{edition}`, and the matching `RecipientGroup` values. The verification activity page slug `coa-activity` became `tabulator-activity`.
- Migration `2026_11_08_181246_rename_staff_role_values_in_users_table` moves the stored `users.role` values and is reversible. Before it rolls back, `2026_11_09_141827` turns every `super_admin` into `admin`, because the older code has no super administrator. Audit rows keep the values they were written with (append-only). `Role::fromStored` maps the old values, and the audit viewer shows role labels.
- The old paths `/jpg`, `/ssg`, `/coa` and `/tvp` answer 404, and so do the deep links of database notifications stored before the change (OI-146). Nothing was in production.
- The NDDU deployment keeps calling the roles JPG, SSG, COA and TVP through the branding labels (D58)

### D56

Decision:

- Table `departments` to `teams`, column `team_name` to `squad_name` (labelled "Squad name"), `users.department_id` and `event_entries.department_id` to `team_id`, `tie_decisions.department_ids` to `team_ids`, in migration `2026_11_08_183750_rename_departments_to_teams`, which is reversible. On MySQL the foreign key constraints keep their names `users_department_id_foreign` and `event_entries_department_id_foreign` (OI-145).
- API v1, the public JSON and the snapshot use `team` and `squad_name`. The public document carries `schema_version` 2 (`SnapshotBuilder::SCHEMA_VERSION`), and the public page's parser still reads a document with `department` and `team_name`.
- `StandingsSnapshotCodec` writes version 3 with team keys and reads versions 1 and 2 with department keys. `StandingsInputHasher` keeps its canonical keys (`departments`, `team_name`, `department_by_entry`, `department_ids`), so a stored `inputs_hash` stays valid.
- Audit: new rows use the subject `team`, and `AuditSubject::LegacyDepartment` (`department`) stays for old rows. A republish after a team change has the reason `team_identity_changed`, and old rows keep `department_identity_changed`.
- The volunteer PWA still reads queued forfeit reports stored with `display.department`.
- The NDDU deployment's teams are its academic departments, so its people may keep saying "department"

### D57

Decision:

- Role `super_admin`, label "Super administrator", panel `admin`. `ActorData::hasRole` treats a `super_admin` as an `admin`, so it has every admin ability, receives what admins receive and joins `role.admin`. Only it edits branding (D58).
- `UserPolicy::grantSuperAdmin`: only a `super_admin` or the system actor grants, changes or removes the role. Only a `super_admin` manages a `super_admin` account. `SuperAdminGuard` refuses to deactivate or demote the last active `super_admin`, with 403 and an `auth.denied` audit row.
- Locally `LocalAccountsSeeder` creates EHIBE (`ehibe@ehibe.com`, username `ehibe`) with the password from `SEMS_SUPERADMIN_PASSWORD` (`config/sems.php`, `local_accounts.superadmin_password`), and creates nothing when it is empty. How the first `super_admin` is made on a real host is not written down; as built `sems:staff:create` accepts the role

### D58

Decision:

- The Settings feature holds the branding keys `branding.*`: organisation name, short name, location and logo; public page title and logo; per panel label, name, description, logo and four accents; six role labels. New setting types `colour` (six-digit hex, validated, and the reader falls back to the default on a bad stored value) and `image` (a path `branding/<40 characters>.(png|jpg|webp)`, set only by an upload).
- Six branding setting groups, edited only by a `super_admin` on the Branding page `/admin/branding` (`BrandingPage` through `EditsSettingGroups`). A denied open is audited.
- Logos are uploaded by `UploadSettingImageAction` through `PhotoStore`, which accepts PNG for logos, re-encodes with GD, stores under a random name on the public disk and removes the old file after the commit, at most 10 uploads per minute per person. `GET /branding/{file}` serves them with the real content type and `nosniff`, and no `storage:link` is needed.
- One reader, `App\Shared\Settings\Branding`, with `BrandingLabel`. `GET /api/v1/branding` publishes the names, labels, descriptions and logo URLs, and no personal data.
- The code defaults are generic ("Host organisation", "Admin", "Organizer", "Tabulator", "Publication", no logos). The NDDU values are seeded by `BrandingSeeder` (texts through `BrandingTextSeeder`, logos copied from `public/images/brand` through the photo pipeline), which `DatabaseSeeder` calls. Running it twice changes nothing, and it never overwrites a value. Tests run with `BrandingTextSeeder` applied (`tests/TestCase.php`).
- The panel URL paths stay fixed whatever the labels say

### D109

Decision:

- `audit_log.impersonator_id` is added by `2026_11_22_073540_add_impersonator_id_to_audit_log_table` (nullable, `foreignId()->constrained('users')`, no cascade, indexed by the foreign key). Old rows stay null. `AuditLogEntry` lists it in `#[Fillable]`; no relation is defined, because the Audit feature imports no other feature.
- `ActorData` gains an optional last parameter `impersonatorId` (null default, every caller compiles) and `impersonatedBy(?int)`, which stamps a user actor only and never a user as their own impersonator. `PanelActor::current()` and `CurrentActor::data()` attach the impersonator from `ImpersonationContext`.
- `RecordAuditAction` stores `actor->impersonatorId`, or the context impersonator when the actor is a user other than the impersonator, so a row written through any other actor builder in an impersonated request is still stamped. System and judge rows are never stamped.
- Start: `StartImpersonationAction` writes `account.impersonation_started` (actor the super admin, subject the target user, after `role`) in a transaction before the plugin swaps the user, so a failed audit write refuses the start. Stop: `ImpersonationSession::left` writes `account.impersonation_ended` (actor the super admin, subject the target). Forced end: `ImpersonationSession::signedOut` (on `CurrentDeviceLogout`, raised by `AuthenticateSession` when the target's password changed) and `EndFailedImpersonation` write it with the target as actor, the impersonator stamped and a reason. `ImpersonationSession::left` compares a SHA-256 fingerprint of the super admin's password hash taken at the start; if the password changed or was reset meanwhile, it writes the end row with a reason and signs the session out, because the session row carried the target's id and escaped the revocation. On database sessions, revoking the target (deactivation, password reset, role change) deletes the session row, so that end writes no row (OI-206).
- The viewer and export show `user #1 as user #7` through `AuditLogLabels::actor`.

### D110

Decision:

- Installed `stechstudio/filament-impersonate` v5.7.0 (2026-11-04, `filament/filament ^4.0|^5.0`, own engine). No open GitHub issue and no published security advisory on 2026-11-22.
- Read in the installed source: `ImpersonateManager::enter()` and `leave()` write the plugin session keys without rotating the session id; the service provider forgets `password_hash_*` on enter and leave, so `AuthenticateSession` stores the new user's hash on the next request; its Logout listener clears the impersonation keys; the leave route `GET /filament-impersonate/leave` runs the `leave_middleware`.
- SEMS adds: `UserPolicy::impersonateAny` and `impersonate` (a deny reason per refused target), `User::canImpersonate()` and `canBeImpersonated()` that only ask the policy, `StartImpersonationAction` with `#[RequiresAbility('accounts.impersonate')]` and `AccountAuthorizer`, `ImpersonationSession` (session id `migrate(true)` and a new CSRF token on start and on return), `ImpersonationContext` bound to `PluginImpersonationContext`, `EndFailedImpersonation` (leave middleware: if the super admin cannot be restored the session is signed out, invalidated and audited), `SemsLogoutController` bound over Filament's `LogoutController` (leave first, then sign out), and `RateLimiters::IMPERSONATION`.
- Config `config/filament-impersonate.php`: `redirect_to` `/admin/staff-users`, `leave_middleware` `['web', EndFailedImpersonation::class]`, `route_prefix` from env, `allow_soft_deleted` false, banner hook `panels::body.start`.

### D113

Decision:

- `WrongPanelPage::render()` is registered in `bootstrap/app.php` for `HttpExceptionInterface`. It answers only a 403 on a request inside a Filament panel, from a signed-in `User` who cannot enter that panel, and never a JSON or Livewire request. View `errors/wrong-panel`, status 403, the refused panel's accent on the band.
- Active staff: "This is the <panel> panel", "You are signed in as <role label>, and this panel belongs to another team. Your work is in the <own> panel.", "Go to the <own> panel" and "Sign out" (POST to the own panel's logout route). Inactive account or volunteer: an impersonation is left first, then the session is signed out, with "This account is not active" or "Volunteers use the volunteer app".
- `errors/{403,404,419,500}` extend `errors/layout` (inline styles, no script, light and dark by `prefers-color-scheme`, the banner, one primary action from `ErrorPageHome`, "Error <code>. Reference <request id>"). A GET fallback route for paths outside `api/`, `staff/` and `broadcasting/` answers 404 inside the web session.
- `SemsLogin::isUserAllowedToAccessPanel()` admits any active user whose role has a panel, so valid credentials on another panel's login sign in and land on the wrong-panel page. Inactive accounts and volunteers still get the one failure message.

### D117

Decision:

- Settings: the flag `flags.notifications.telegram` (boolean, default off, "Telegram notifications", Feature flags group, admin edits, per edition like the other notification flags) and the group `telegram` ("Telegram groups", admin edits, on the admin System settings page) with the string keys `telegram.chat.tabulator`, `telegram.chat.organizer`, `telegram.chat.publication` and `telegram.chat.admin`. A valid value is empty or a Telegram chat id matching `-?[1-9][0-9]{0,15}`; the reader falls back to empty for a malformed stored value.
- Delivery: the queued listener `SendTelegramAlertOnPrepared` handles `NotificationPrepared` (NTF-01) and calls `SendTelegramAlertAction`. Only the staff audiences are considered. With no chat id for the role nothing is sent and no row is written. Otherwise it writes `notification_log` rows with channel `telegram`, `recipient_type` `telegram.<role>` and no `recipient_id`: `skipped` for a rehearsal edition (`ChannelPolicy`, NTF-04), `skipped` while the flag is off or the bot token is not set, else `sent` or `failed` (NTF-07).
- Message: line 1 `<b>[STATUS]</b> Event (Category)`, line 2 the summary, line 3 the edition and the time in Manila, and an Open button to the deep link. HTML parse mode, link previews off, every stored text escaped.
- Limits: 1 message per second and 15 per minute per chat (`ChatThrottle`). A hold or a Telegram 429 releases the job for the `retry_after` seconds. A permanent 4xx (bot removed or blocked, group upgraded to a supergroup) fails the job at once into `failed_jobs`; for an upgrade the error names the new chat id so an admin updates the setting.
