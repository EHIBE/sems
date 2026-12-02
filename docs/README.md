# SEMS docs

Map of which file answers which question. The numbered files are the specification: one topic per file, stable IDs, tables, Mermaid, no duplicated facts. Link instead of repeating. Plain-language guides are listed under [For human readers](#for-human-readers).

Status: map and read order checked 2026-11-01 (SEMS-16). Task index row for match scores, the Grand Final Reset setting, Round robin and final and one place per college added 2026-12-03 (SEMS-78). Task index row for pageant corrections, tiebreakers and award places added 2026-12-02 (SEMS-77). Task index row for day points and the end-of-day curtain added 2026-12-01 (SEMS-73). Task index row for deduction reports added 2026-12-01 (SEMS-72). Task index row for pageants, round view and credentials added 2026-11-30 (SEMS-71). Task index row for awards added 2026-11-29 (SEMS-69). Task index row for the overall scoring method added 2026-11-02 (SEMS-18), and for department and category identity 2026-11-03 (SEMS-19). Panel code paths, generic role names, teams, branding and the renamed role guides 2026-11-09 (SEMS-33). Reworded for developers, with the Word document sets, the prompt files and the recipes file removed, 2026-11-11 (SEMS-43). Public schedule page task row and D64 added 2026-11-12 (SEMS-45). View as and wrong panel code paths in the roles, permissions and security row updated 2026-11-22 in SEMS-57. The Telegram feature added to the realtime and channels row 2026-11-25 in SEMS-60. Rounds, match sides and per-round assignment task row added 2026-11-28 in SEMS-67. Competition formats and brackets task row added 2026-11-30 in SEMS-70. History in [30-change-log.md](30-change-log.md) sections L, N, O, R, V, X, AJ, AM, AP and AS.

## Read order for a task

1. [Project rules](guides/developer-onboarding.md#project-rules): the rules every change follows.
2. This map, then the row of the task index below. Read only the files it names.
3. [27-open-items.md](27-open-items.md) for anything the task depends on that is not decided, and its [drift list](27-open-items.md#repository-drift) for where the docs and the code differ.

## Task index

Which files to read for a kind of task, in order. Code paths are the places to read before an edit. Step-by-step lists for each kind of change are in [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things).

| Task | Docs to read | Code to read first |
|---|---|---|
| Add or change an API endpoint | [08-api.md](08-api.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | The feature's `Api/routes.php`, `Api/Requests`, `Api/Controllers`, `Api/Resources`, `tests/AccessMatrix/AccessMatrix.php`, `frontend/packages/api-client/src` |
| Add or change a panel screen or action | [16-ux-and-ui.md](16-ux-and-ui.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [../DESIGN.md](../DESIGN.md), [25-adrs.md](25-adrs.md) ADR-44, [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `app/Filament/<Panel>`, `app/Filament/Components`, the feature's `Models/Traits/{Forms,Tables,Infolists}`, `app/Providers/Filament`, `resources/views/filament`, `resources/css/filament/panel/theme.css`, `tests/Architecture/FilamentLayoutTest.php` |
| Change branding (names, labels, logos, accents) or the super admin | [26-decisions.md](26-decisions.md) D57 and D58, [07-data-model.md](07-data-model.md), [17-security.md](17-security.md) SEC-13 and SEC-14, [15-roles-and-permissions.md](15-roles-and-permissions.md) | `app/Shared/Settings` (`SettingKey`, `Branding`, `BrandingLabel`), `app/Features/Settings`, `app/Filament/Admin/Pages/BrandingPage.php`, `app/Filament/Components/Concerns/EditsSettingGroups.php`, `database/seeders/BrandingSeeder.php`, `app/Features/Accounts/Policies/UserPolicy.php` |
| Change a business rule | [02-functional-requirements.md](02-functional-requirements.md), the rule file (09, 10 or 11), [26-decisions.md](26-decisions.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | The feature's `Actions`, `Support/<Feature>Authorizer`, `Policies`, the `World` builder in `Tests/Support` |
| Change scoring, standings or tabulation | [09-scoring-rules.md](09-scoring-rules.md), [10-judging-rules.md](10-judging-rules.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `Actions/Engines` of Scoring, Standings, Judging and PublicRanking, and their `Tests/Unit/Engines` |
| Change the overall scoring method or percentage standings (Accumulated or Percentage, category weights) | [09-scoring-rules.md](09-scoring-rules.md), [26-decisions.md](26-decisions.md) D51, [27-open-items.md](27-open-items.md) OI-99 to OI-102, [14-public-ranking.md](14-public-ranking.md), [16-ux-and-ui.md](16-ux-and-ui.md), [guides/role-organizer.md](guides/role-organizer.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `app/Features/Editions/Actions/SaveOverallScoringAction.php`, `app/Features/Editions/Contracts`, `app/Features/Standings/Actions/Engines/ComputeOverallScores.php`, `app/Features/PublicRanking`, `resources/js/components/public` |
| Change how a team or category change reaches the standings and the public page (colours, names, republish) | [14-public-ranking.md](14-public-ranking.md), [26-decisions.md](26-decisions.md) D52, [05-feature-map.md](05-feature-map.md), [09-scoring-rules.md](09-scoring-rules.md), [guides/role-organizer.md](guides/role-organizer.md) | `app/Features/Directory/Actions`, `app/Features/Directory/Contracts/DirectoryChangeFollowUp.php`, `app/Features/PublicRanking/Support/RefreshAfterDirectoryChange.php`, `app/Features/PublicRanking/Actions/RepublishSnapshotAction.php` |
| Change rounds, match sides or volunteer assignment per round | [09-scoring-rules.md](09-scoring-rules.md) (Rounds), [07-data-model.md](07-data-model.md) (`rounds`, `round_sides`, `volunteer_assignments`), [26-decisions.md](26-decisions.md) D133 to D139, [05-feature-map.md](05-feature-map.md) (`RoundSchedule`, `RoundResults`, `EventSpans`), [08-api.md](08-api.md) | `app/Features/Scoring/Actions/SaveRoundAction.php`, `app/Features/Scoring/Support/{SideResolver,RoundSides}.php`, `app/Features/Events/Actions/AssignVolunteersAction.php`, `app/Features/Submissions/Support/{SubmissionPreconditions,ResultContentValidator}.php`, `app/Features/Verification/Support/OfficialPointer.php` |
| Change competition formats, brackets, placings, the league table or the bracket page | [09-scoring-rules.md](09-scoring-rules.md) (Brackets), [07-data-model.md](07-data-model.md) (`events.competition_format`, the bracket columns of `rounds`), [26-decisions.md](26-decisions.md) D148 to D156, [25-adrs.md](25-adrs.md) ADR-45, [11-verification-and-audit.md](11-verification-and-audit.md) (T1, T8), [16-ux-and-ui.md](16-ux-and-ui.md) (Brackets and infolists), [17-security.md](17-security.md) SEC-19 | `app/Features/Scoring/Actions/Engines/{PlanRoundRobin,PlanSingleElimination,PlanDoubleElimination,ResolveBracket,DeriveBracketPlacings,ComputeLeagueTable}.php`, `app/Features/Scoring/Actions/{GenerateBracketAction,SwapBracketTeamsAction}.php`, `app/Features/Scoring/Support/{BracketDraft,BracketNames,SkippedRounds}.php`, `app/Features/Scoring/Models/Queries/EloquentBracketView.php`, `app/Features/Verification/Listeners/SubmitBracketRanking.php`, `app/Filament/Components/Pages/EventBracketPageBase.php`, `resources/views/filament/bracket` |
| Change pageants, segments, the pageant ranking, event visibility, the round Matchup and View, or the credential modal | [10-judging-rules.md](10-judging-rules.md) (Hiyas), [09-scoring-rules.md](09-scoring-rules.md) (Pageants), [07-data-model.md](07-data-model.md) (`events`), [26-decisions.md](26-decisions.md) D157 to D166, [25-adrs.md](25-adrs.md) ADR-46, [17-security.md](17-security.md) SEC-20 | `app/Features/Events/Actions/{SaveSegmentsAction,CopyVolunteersToSegmentsAction}.php`, `app/Features/Judging/Actions/CopyJudgesToSegmentsAction.php`, `app/Features/Verification/{Actions/Engines/ComputePageantRanking,Listeners/SubmitPageantRanking,Support/PageantScores}.php`, `app/Features/Accounts/Support/EncryptedCredentialVault.php`, `app/Filament/Tabulator/Pages/PageantMonitorPage.php`, `app/Filament/Components/Infolists/{PageantBreakdown,CredentialModal}.php` |
| Change deduction reports, evidence photos or the tally toggles (SEMS-72) | [11-verification-and-audit.md](11-verification-and-audit.md) (Deduction reports beside the deliberation), [07-data-model.md](07-data-model.md) (`deduction_reports`), [16-ux-and-ui.md](16-ux-and-ui.md) (SC-SSG-19, SC-COA-13), [17-security.md](17-security.md) (SEC-21), [26-decisions.md](26-decisions.md) (D167 to D173) |
| Change day points, the Day points page, Copy for posting, the end-of-day curtain, the follow link, resource widgets or the table column and action rule (SEMS-73) | [09-scoring-rules.md](09-scoring-rules.md) (Day points), [14-public-ranking.md](14-public-ranking.md) (End-of-day curtain), [16-ux-and-ui.md](16-ux-and-ui.md) (Day points, curtain schedule, widgets and tables), [17-security.md](17-security.md) (SEC-22, SEC-23), [26-decisions.md](26-decisions.md) (D174 to D182) | `app/Features/Standings/{Actions/Engines/ComputeDayPoints,Contracts/DayPointsQuery,Models/Queries/EloquentDayPointsQuery,Support/DayPointsText}.php`, `app/Filament/Components/Pages/DayPointsPageBase.php`, `app/Filament/Components/Widgets/{TodaysPointsWidgetBase,ReadingRowsWidget}.php`, `app/Features/PublicRanking/Actions/{SaveCurtainScheduleAction,HideStandingsOnScheduleAction}.php`, `app/Features/PublicRanking/Support/CurtainRules.php`, `app/Filament/Organizer/Pages/PublicStandingsPage.php`, `resources/js/components/public/{snapshot.ts,StandingsCurtain.vue,public-theme.css}` |
| Change pageant segments that are not judged, COA score entry, segment deductions, the crown reopen and rebuild, crown tiebreakers, award places, edition-wide awards or Best in awards (SEMS-77) | [10-judging-rules.md](10-judging-rules.md) (Hiyas and multi-stage contests), [09-scoring-rules.md](09-scoring-rules.md) (EX-J), [11-verification-and-audit.md](11-verification-and-audit.md) (Deduction reports, Award winners), [16-ux-and-ui.md](16-ux-and-ui.md) (SC-COA-17, SC-COA-18, SC-SSG-24, SC-SSG-25), [17-security.md](17-security.md) (AB118 to AB125), [26-decisions.md](26-decisions.md) (D183 to D191) | `app/Features/Submissions/Actions/EnterSegmentScoresAction.php`, `app/Features/Verification/Actions/Engines/{ApplySegmentDeductions,ComputePageantRanking,SuggestAwardPlaces}.php`, `app/Features/Verification/Actions/OpenTiebreakerAction.php`, `app/Features/Verification/Listeners/SubmitPageantRanking.php`, `app/Features/Scoring/Actions/AddTiebreakerRoundAction.php`, `app/Features/Standings/Actions/{SaveAwardAction,AssignAwardWinnerAction}.php`, `app/Features/Standings/Support/DeductionReportRules.php`, `app/Filament/Tabulator/Pages/{PageantMonitorPage,ConsolidationPage}.php` |
| Change the Grand Final Reset setting, the Round robin and final format, the league tie decision, period scores, who sees match scores, one place per college or labelled entries (SEMS-78) | [09-scoring-rules.md](09-scoring-rules.md) (Brackets, Period scores, One place per college, EX-K), [08-api.md](08-api.md) (match payload, volunteer event), [07-data-model.md](07-data-model.md) (`events`, `result_entries`), [14-public-ranking.md](14-public-ranking.md) (no scores on the public side), [16-ux-and-ui.md](16-ux-and-ui.md) (SC-SSG-26, SC-COA-19, SC-TVP-08, SC-VOL-10), [17-security.md](17-security.md) (SEC-24, AB126 to AB132), [26-decisions.md](26-decisions.md) (D192 to D200) | `app/Features/Scoring/Actions/Engines/{PlanDoubleElimination,PlanRoundRobinFinal,ResolveBracket,DeriveBracketPlacings,ComputePeriodTotals}.php`, `app/Features/Scoring/Support/{DecidingMatch,LeagueFinal}.php`, `app/Features/Scoring/Actions/SettleLeagueTieAction.php`, `app/Features/Submissions/Support/ResultContentValidator.php`, `app/Features/Standings/Actions/Engines/ApplyOnePlacePerCollege.php`, `app/Features/Events/{Actions/SaveEventAction,DTOs/MatchSettingsData}.php`, `frontend/apps/volunteer/src/features/results/{match.ts,MatchFields.vue}` |
| Change awards, award winners, additions or the final deliberation | [11-verification-and-audit.md](11-verification-and-audit.md) (Final deliberation, Award winners), [09-scoring-rules.md](09-scoring-rules.md) (Additions), [14-public-ranking.md](14-public-ranking.md) (Award winners), [18-privacy.md](18-privacy.md) PRV-02, [26-decisions.md](26-decisions.md) D79 to D96 and D142 to D146 | `app/Features/Standings/Actions`, `app/Features/Standings/Support/{AwardRules,AdditionRules,DeliberationRules}.php`, `app/Filament/Organizer/Resources/Awards`, `app/Filament/Tabulator/Pages/ConsolidationPage.php`, `app/Features/PublicRanking/Actions/Engines/SnapshotBuilder.php` |
| Change the result lifecycle or verification | [11-verification-and-audit.md](11-verification-and-audit.md), [07-data-model.md](07-data-model.md) | `app/Features/Submissions`, `app/Features/Verification`, `tests/Feature/EndToEndTest.php` |
| Add a table or column | [07-data-model.md](07-data-model.md), [05-feature-map.md](05-feature-map.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `database/migrations`, the feature's `Models`, `database/factories`, `tests/Spikes/SchemaPortabilityTest.php` |
| Realtime, channels or offline sync | [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [13-notifications.md](13-notifications.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `routes/channels.php`, `app/Features/Notifications`, `app/Features/Telegram` (the Telegram alerts and bot, D117 to D119), `frontend/packages/echo`, `frontend/packages/offline-queue` |
| Volunteer or judge app screen | [16-ux-and-ui.md](16-ux-and-ui.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [../DESIGN.md](../DESIGN.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `frontend/apps/<app>/src/router.ts`, `src/features`, `src/testing`, `frontend/packages/ui` |
| Public ranking and schedule pages | [14-public-ranking.md](14-public-ranking.md), [26-decisions.md](26-decisions.md) D64, [../DESIGN.md](../DESIGN.md), [../PRODUCT.md](../PRODUCT.md) | `resources/js/pages/Ranking.vue`, `resources/js/pages/Schedule.vue`, `resources/js/components/public`, `resources/js/components/landing`, `resources/js/components/schedule`, `app/Features/PublicRanking`, `app/Features/Events/Api/Controllers/SchedulePageController.php` |
| Roles, permissions, security | [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md), [18-privacy.md](18-privacy.md) | `app/Shared/Authorization`, the feature's `Policies`, `app/Shared/Http/Middleware`, `tests/AccessMatrix`, `app/Features/Accounts/Support/ImpersonationSession.php`, `app/Filament/Components/Auth/WrongPanelPage.php`, `resources/views/errors` |
| Scheduled command, health or backups | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `routes/console.php`, the feature's `Console`, `app/Features/Health`, `config/backup.php`, `tests/Feature/Shared/ScheduleTest.php` |
| Deploy, host or nginx | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md) | `deploy/` |
| Demo data or a simulation seeder | [23-runbook.md](23-runbook.md#demo-data), [26-decisions.md](26-decisions.md) D50, D74 to D78, [29-reference-data.md](29-reference-data.md#demo-schedule), [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) | `database/seeders/DemoIntramuralsSeeder.php`, `database/seeders/Demo/`, `routes/console.php` |
| Tests, hooks or CI | [20-testing.md](20-testing.md) | `tests/`, `.husky/`, `.github/workflows/tests.yml`, `composer.json` and `package.json` scripts, `phpstan.neon`, `rector.php` |
| Dependencies | [06-tech-stack.md](06-tech-stack.md), the [drift list](27-open-items.md#repository-drift) | `composer.json`, `composer.lock`, `package.json`, `package-lock.json` |
| Planning, status or next steps | [21-delivery-plan.md](21-delivery-plan.md) (plan to the event), [22-risks-and-contingencies.md](22-risks-and-contingencies.md), [27-open-items.md](27-open-items.md), [26-decisions.md](26-decisions.md) | none |
| Docs work | This map, [28-glossary.md](28-glossary.md), [30-change-log.md](30-change-log.md) | none |

## Which file answers which question

| Question | File |
|---|---|
| What is this product, for whom, and what is in scope | [01-prd.md](01-prd.md) |
| What must each module do (FR) | [02-functional-requirements.md](02-functional-requirements.md) |
| How fast, available, recoverable, accessible (NFR) | [03-non-functional-requirements.md](03-non-functional-requirements.md) |
| How is the code structured, where does a file go | [04-architecture.md](04-architecture.md) |
| What does each feature own, what may call what | [05-feature-map.md](05-feature-map.md) |
| Which versions are installed, planned or rejected | [06-tech-stack.md](06-tech-stack.md) |
| Which tables and columns exist, what is immutable | [07-data-model.md](07-data-model.md) |
| Which endpoints and error types exist | [08-api.md](08-api.md) |
| How do ranks become points, ties, standings | [09-scoring-rules.md](09-scoring-rules.md) |
| How does judging, locking and tabulation work | [10-judging-rules.md](10-judging-rules.md) |
| Which states can a result be in, who moves it, what is audited | [11-verification-and-audit.md](11-verification-and-audit.md) |
| How do channels, the outbox and sync work | [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md) |
| Who gets notified, through which channel | [13-notifications.md](13-notifications.md) |
| What do the public pages show (standings and schedule), how are they released and cached | [14-public-ranking.md](14-public-ranking.md) |
| Who may do what | [15-roles-and-permissions.md](15-roles-and-permissions.md) |
| What do screens look like, which colours and tokens | [16-ux-and-ui.md](16-ux-and-ui.md) |
| Who the product is for and what design work must respect (product record for design work) | [../PRODUCT.md](../PRODUCT.md) |
| Which design system the shipped screens use, derived from the build | [../DESIGN.md](../DESIGN.md) |
| What are the threats and controls | [17-security.md](17-security.md) |
| Which personal data is held and for how long | [18-privacy.md](18-privacy.md) |
| What server, processes, backups, deploys and costs | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| How is it tested, what runs before each commit and push, what are the CI gates | [20-testing.md](20-testing.md) |
| What is built when, how many hours, which spikes | [21-delivery-plan.md](21-delivery-plan.md) |
| What can go wrong, which fallback runs | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) |
| What to do on event day and during an incident | [23-runbook.md](23-runbook.md) |
| How are people trained, how is it handed over | [24-training-and-handover.md](24-training-and-handover.md) |
| Why was a technology or structure chosen | [25-adrs.md](25-adrs.md) |
| What is decided, and under which ID | [26-decisions.md](26-decisions.md) |
| What is not decided yet | [27-open-items.md](27-open-items.md) |
| What does a word or an ID prefix mean | [28-glossary.md](28-glossary.md) |
| Which teams, venues, branding and schedules seed the system | [29-reference-data.md](29-reference-data.md) |
| What changed from the first PRD draft and why | [30-change-log.md](30-change-log.md) |
| Where the docs and the repository differ | [27-open-items.md](27-open-items.md#repository-drift) |
| Which rules every change follows | [guides/developer-onboarding.md](guides/developer-onboarding.md#project-rules) |
| How to add an endpoint, a panel action, an Action, an engine, a migration, a channel, a matrix row, a PWA screen, a command or a seeder | [guides/developer-onboarding.md](guides/developer-onboarding.md#how-to-add-things) |
| What were the original inputs | [reference/README.md](reference/README.md) |

## For human readers

Plain-language guides in [guides/](guides/). Each names its reader in the first line and links back to the numbered files, which stay the owners of every fact.

| Reader | Guide |
|---|---|
| Anyone new | [guides/overview.md](guides/overview.md) |
| SSG, COA and TVP leads, JPG | [guides/roadmap.md](guides/roadmap.md) |
| Organizers (NDDU: SSG officers) | [guides/role-organizer.md](guides/role-organizer.md) |
| Tabulators (NDDU: COA members) | [guides/role-tabulator.md](guides/role-tabulator.md) |
| Publication staff (NDDU: TVP staff) | [guides/role-publication.md](guides/role-publication.md) |
| Volunteers | [guides/role-volunteer.md](guides/role-volunteer.md) |
| Judges | [guides/role-judge.md](guides/role-judge.md) |
| Event-day operators | [guides/event-day-checklist.md](guides/event-day-checklist.md) |
| Anyone asking how a score reaches the board | [guides/result-journey.md](guides/result-journey.md) |
| New JPG developers | [guides/developer-onboarding.md](guides/developer-onboarding.md) |
| Whoever deploys or restores | [guides/deploy-and-restore.md](guides/deploy-and-restore.md) |

Everything else in this folder is written for developers: the numbered files `01` to `30`, [brand/](brand/) (logos and app icons) and [reference/](reference/) (historical input).

## Conventions

| Rule | Detail |
|---|---|
| One topic per file | Numbered `NN-topic.md`. Each file starts with a table: topic, answers, owned IDs, related files, status |
| Stable IDs | `FR`, `NFR`, `ADR`, `OI`, `D`, `SC`, `T`, `EX` and the rule prefixes are never renumbered or reused. A superseded item keeps its ID and gets a status. The prefix table is in [28-glossary.md](28-glossary.md) |
| No duplication | A fact lives in one file. Others link to it. Table ownership lives in [05-feature-map.md](05-feature-map.md) and column detail in [07-data-model.md](07-data-model.md) |
| Edit in place | Update the file that owns the fact, keep IDs, and update this map when a file is added or removed |
| Tables and Mermaid | Prefer tables to prose. Diagrams are Mermaid, one claim per diagram, every arrow labelled |
| Code and docs disagree | The code wins for what exists. The docs win for intent. Report the difference and record it in the [drift list](27-open-items.md#repository-drift) |
| Historical inputs | Everything in `reference/` is historical and never overrides a numbered file |
| Role and organisation names | Code, data and paths use the generic roles `super_admin`, `admin`, `organizer`, `tabulator`, `publication` and the word team (D55 to D57). Prose may use the NDDU labels JPG, SSG, COA and TVP and the word department for the same things, as the deployment does through its branding ([28-glossary.md](28-glossary.md)). Change-log and decision rows keep the names of their time |
| Human guides | Files in `guides/` explain, they never own a fact. A fact changes in its numbered file first, then the guide that repeats it in plain words. Internal IDs go in the closing "Sources" line only |
