# SEMS docs

Map of which file answers which question. The numbered files are written for AI readers first: one topic per file, stable IDs, tables, Mermaid, no duplicated facts. Link instead of repeating. Human readers start at [For human readers](#for-human-readers).

Status: map and read order checked 2026-11-01 (SEMS-16). Task index row for the overall scoring method added 2026-11-02 (SEMS-18), and for department and category identity 2026-11-03 (SEMS-19). The Word SSDLC set in `ssdlc/` and its map and reader rows added 2026-11-06 (SEMS-20). Panel code paths, generic role names, teams, branding and the renamed role guides 2026-11-09 (SEMS-33). History in [30-change-log.md](30-change-log.md) sections L, N, O and R.

## Read order for a task

1. [../CLAUDE.md](../CLAUDE.md): current state, pending queue, binding constraints, known drift.
2. This map, then the row of the task index below. Read only the files it names.
3. [27-open-items.md](27-open-items.md) for anything the task depends on that is not decided.

## Task index

Which files to read for a kind of task, in order. Code paths are the places to read before an edit. Recipes are in [31-agent-recipes.md](31-agent-recipes.md).

| Task | Docs to read | Code to read first |
|---|---|---|
| Add or change an API endpoint | [08-api.md](08-api.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md), [31-agent-recipes.md](31-agent-recipes.md) R-1 and R-7 | The feature's `Api/routes.php`, `Api/Requests`, `Api/Controllers`, `Api/Resources`, `tests/AccessMatrix/AccessMatrix.php`, `frontend/packages/api-client/src` |
| Add or change a panel screen or action | [16-ux-and-ui.md](16-ux-and-ui.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [../DESIGN.md](../DESIGN.md), [25-adrs.md](25-adrs.md) ADR-44, R-2 | `app/Filament/<Panel>`, `app/Filament/Components`, the feature's `Models/Traits/{Forms,Tables,Infolists}`, `app/Providers/Filament`, `resources/views/filament`, `resources/css/filament/panel/theme.css`, `tests/Architecture/FilamentLayoutTest.php` |
| Change branding (names, labels, logos, accents) or the super admin | [26-decisions.md](26-decisions.md) D57 and D58, [07-data-model.md](07-data-model.md), [17-security.md](17-security.md) SEC-13 and SEC-14, [15-roles-and-permissions.md](15-roles-and-permissions.md) | `app/Shared/Settings` (`SettingKey`, `Branding`, `BrandingLabel`), `app/Features/Settings`, `app/Filament/Admin/Pages/BrandingPage.php`, `app/Filament/Components/Concerns/EditsSettingGroups.php`, `database/seeders/BrandingSeeder.php`, `app/Features/Accounts/Policies/UserPolicy.php` |
| Change a business rule | [02-functional-requirements.md](02-functional-requirements.md), the rule file (09, 10 or 11), [26-decisions.md](26-decisions.md), R-3 | The feature's `Actions`, `Support/<Feature>Authorizer`, `Policies`, the `World` builder in `Tests/Support` |
| Change scoring, standings or tabulation | [09-scoring-rules.md](09-scoring-rules.md), [10-judging-rules.md](10-judging-rules.md), R-4 | `Actions/Engines` of Scoring, Standings, Judging and PublicRanking, and their `Tests/Unit/Engines` |
| Change the overall scoring method or percentage standings (Accumulated or Percentage, category weights) | [09-scoring-rules.md](09-scoring-rules.md), [26-decisions.md](26-decisions.md) D51, [27-open-items.md](27-open-items.md) OI-99 to OI-102, [14-public-ranking.md](14-public-ranking.md), [16-ux-and-ui.md](16-ux-and-ui.md), [guides/role-organizer.md](guides/role-organizer.md), R-4 | `app/Features/Editions/Actions/SaveOverallScoringAction.php`, `app/Features/Editions/Contracts`, `app/Features/Standings/Actions/Engines/ComputeOverallScores.php`, `app/Features/PublicRanking`, `resources/js/components/public` |
| Change how a team or category change reaches the standings and the public page (colours, names, republish) | [14-public-ranking.md](14-public-ranking.md), [26-decisions.md](26-decisions.md) D52, [05-feature-map.md](05-feature-map.md), [09-scoring-rules.md](09-scoring-rules.md), [guides/role-organizer.md](guides/role-organizer.md) | `app/Features/Directory/Actions`, `app/Features/Directory/Contracts/DirectoryChangeFollowUp.php`, `app/Features/PublicRanking/Support/RefreshAfterDirectoryChange.php`, `app/Features/PublicRanking/Actions/RepublishSnapshotAction.php` |
| Change the result lifecycle or verification | [11-verification-and-audit.md](11-verification-and-audit.md), [07-data-model.md](07-data-model.md) | `app/Features/Submissions`, `app/Features/Verification`, `tests/Feature/EndToEndTest.php` |
| Add a table or column | [07-data-model.md](07-data-model.md), [05-feature-map.md](05-feature-map.md), R-5 | `database/migrations`, the feature's `Models`, `database/factories`, `tests/Spikes/SchemaPortabilityTest.php` |
| Realtime, channels or offline sync | [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [13-notifications.md](13-notifications.md), R-6 | `routes/channels.php`, `app/Features/Notifications`, `frontend/packages/echo`, `frontend/packages/offline-queue` |
| Volunteer or judge app screen | [16-ux-and-ui.md](16-ux-and-ui.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [../DESIGN.md](../DESIGN.md), R-8 | `frontend/apps/<app>/src/router.ts`, `src/features`, `src/testing`, `frontend/packages/ui` |
| Public ranking page | [14-public-ranking.md](14-public-ranking.md), [../DESIGN.md](../DESIGN.md), [../PRODUCT.md](../PRODUCT.md) | `resources/js/pages/Ranking.vue`, `resources/js/components/public`, `resources/js/components/landing`, `app/Features/PublicRanking` |
| Roles, permissions, security | [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md), [18-privacy.md](18-privacy.md) | `app/Shared/Authorization`, the feature's `Policies`, `app/Shared/Http/Middleware`, `tests/AccessMatrix` |
| Scheduled command, health or backups | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md), R-9 | `routes/console.php`, the feature's `Console`, `app/Features/Health`, `config/backup.php`, `tests/Feature/Shared/ScheduleTest.php` |
| Deploy, host or nginx | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [23-runbook.md](23-runbook.md) | `deploy/` |
| Demo data or a simulation seeder | [23-runbook.md](23-runbook.md#demo-data), [26-decisions.md](26-decisions.md) D50, [29-reference-data.md](29-reference-data.md#demo-schedule), R-11 | `database/seeders/DemoIntramuralsSeeder.php`, `database/seeders/Demo/`, `routes/console.php` |
| Tests, hooks or CI | [20-testing.md](20-testing.md) | `tests/`, `.husky/`, `.github/workflows/tests.yml`, `composer.json` and `package.json` scripts, `phpstan.neon`, `rector.php` |
| Dependencies | [06-tech-stack.md](06-tech-stack.md), the drift list in [../CLAUDE.md](../CLAUDE.md) | `composer.json`, `composer.lock`, `package.json`, `package-lock.json` |
| Planning, status or next steps | [21-delivery-plan.md](21-delivery-plan.md) (plan to the event), [22-risks-and-contingencies.md](22-risks-and-contingencies.md), [27-open-items.md](27-open-items.md), [26-decisions.md](26-decisions.md) | none |
| Docs work | This map, [28-glossary.md](28-glossary.md), [30-change-log.md](30-change-log.md), [prompts/feature-prompt.md](prompts/feature-prompt.md) | none |
| Rebuild or change the Word SSDLC documents | [ssdlc/source/AUTHORING.md](ssdlc/source/AUTHORING.md), then the numbered file that owns the changed fact | `docs/ssdlc/source` (outlines, figures, `build.py`, `finalize.py`, `check.py`), `docs/format/document-format.docx` |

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
| What does the public page show, how is it released and cached | [14-public-ranking.md](14-public-ranking.md) |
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
| How to add an endpoint, a panel action, an Action, an engine, a migration, a channel, a matrix row, a PWA screen or a command, and which project agent (`.claude/agents`) fits a task | [31-agent-recipes.md](31-agent-recipes.md) |
| What were the original inputs | [reference/README.md](reference/README.md) |
| Which prompt template starts a ticket | [prompts/feature-prompt.md](prompts/feature-prompt.md) |
| Where the formal SSDLC documents are (charter, SRS, design, database, interfaces, threat model, risk, privacy, tests, operations) | [ssdlc/](ssdlc/), starting at `00-sems-document-register.docx` |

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
| Anyone who wants the short version: charter, system design, UI and UX, risk and contingency, tests, UAT | The six Word documents in [ssdlc-essentials/](ssdlc-essentials/), 278 pages in all. The charter, system design (150 pages, with screenshots) and risk plan follow the owner's model compilation in that folder |
| SSG, COA, TVP, NDDU IT, the Data Protection Officer and reviewers who want the formal documents | The 22 Word documents in [ssdlc/](ssdlc/), Arial on the JPG template, starting at `00-sems-document-register.docx`. They retell the numbered files and are rebuilt when one changes |

Everything else in this folder is written for AI agents and developers first: the numbered files `01` to `31`, the [prompts/](prompts/) template and [reference/](reference/) (historical input).

## Conventions

| Rule | Detail |
|---|---|
| One topic per file | Numbered `NN-topic.md`. Each file starts with a table: topic, answers, owned IDs, related files, status |
| Stable IDs | `FR`, `NFR`, `ADR`, `OI`, `D`, `SC`, `T`, `EX` and the rule prefixes are never renumbered or reused. A superseded item keeps its ID and gets a status. The prefix table is in [28-glossary.md](28-glossary.md) |
| No duplication | A fact lives in one file. Others link to it. Table ownership lives in [05-feature-map.md](05-feature-map.md) and column detail in [07-data-model.md](07-data-model.md) |
| Edit in place | Update the file that owns the fact, keep IDs, update this map when a file is added or removed, and update [../CLAUDE.md](../CLAUDE.md) state, queue and drift |
| Tables and Mermaid | Prefer tables to prose. Diagrams are Mermaid, one claim per diagram, every arrow labelled |
| Code and docs disagree | The code wins for what exists. The docs win for intent. Report the difference and record it in the drift list in [../CLAUDE.md](../CLAUDE.md) |
| Historical inputs | Everything in `reference/` is historical and never overrides a numbered file |
| Role and organisation names | Code, data and paths use the generic roles `super_admin`, `admin`, `organizer`, `tabulator`, `publication` and the word team (D55 to D57). Prose may use the NDDU labels JPG, SSG, COA and TVP and the word department for the same things, as the deployment does through its branding ([28-glossary.md](28-glossary.md)). Change-log and decision rows keep the names of their time |
| Human guides | Files in `guides/` explain, they never own a fact. A fact changes in its numbered file first, then the guide that repeats it in plain words. Internal IDs go in the closing "Sources" line only |
