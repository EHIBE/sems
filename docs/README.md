# SEMS docs

Map of which file answers which question. Written for AI readers first: one topic per file, stable IDs, tables, Mermaid, no duplicated facts. Link instead of repeating.

Status: map and read order checked 2026-11-01 (SEMS-16). History in [30-change-log.md](30-change-log.md) section L.

## Read order for a task

1. [../CLAUDE.md](../CLAUDE.md): current state, pending queue, binding constraints, known drift.
2. This map, then only the files that cover the task.
3. [27-open-items.md](27-open-items.md) for anything the task depends on that is not decided.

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
| Which departments, venues and schedules seed the system | [29-reference-data.md](29-reference-data.md) |
| What changed from the first PRD draft and why | [30-change-log.md](30-change-log.md) |
| What were the original inputs | [reference/README.md](reference/README.md) |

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
