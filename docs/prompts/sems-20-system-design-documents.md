# SEMS: FEATURE PROMPT (SEMS-20 Create System Design Documents)

Scoring and Event Monitoring System (SEMS) for NDDU Intramurals 2026. JPG builds it. SSG, COA and TVP use it. This prompt produces the full set of Secure Software Development Life Cycle (SSDLC) documents for SEMS as Microsoft Word files, built on the JPG document template, written for human readers. The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE TASK (read this first, it is the bulk of the work)

What the owner asked for (binding, in their words where it matters):
- "Read, analyze and understand all the documentation to get the full and complete context of the project. Do it without missing any details."
- "Research fully, completely and extensively about the different system design documents and project charter etc, like in the proper SSDLC format."
- "Make me a comprehensive system design document about the entire project and other documents related to SSDLC. Really finalize everything. Do not limit the output to just these documents. Include risk management, threat modeling, and everything else needed for a proper SSDLC."
- "Make sure all of these documents are human genuine and human authentic. No em dash. Really make them sound human since they are for human eyes. Include technical details like database schema, ERD, architecture, etc."
- "Do everything in Microsoft Word docx. Arial 12 pt. 2.0 spacing. 1 inch margin all sides. Add diagrams, figures and such and everything."
- "Use `docs/format/document-format.docx` as the format for the document. Follow strictly. It is minimal, so that is the header. Include the JPG logo."
- "The name is SEMS, not TrackBase anymore."

What the template contains (inspected on 2026-11-05, re-check before relying on it):
- US Letter (12240 x 15840 twips), margins 1440 twips (1 inch) on all sides, header and footer distance 720 twips, page numbering starts at 1.
- `word/header1.xml`: one paragraph with the JPG logo `word/media/image1.png` (2048 x 945 px, the "Junior Programmers Group" lockup), anchored, no wrap, offset -914398 EMU horizontal and -457197 EMU vertical, size 2274599 x 1049572 EMU. This header is the whole house style. Keep it byte for byte.
- `word/footer1.xml`: one empty centred paragraph.
- `word/styles.xml`: default run font Times New Roman 12 pt, so every style the documents use must be set to Arial explicitly. Heading 1 to 3, Title and Subtitle exist with Google-Docs style sizes.
- `docProps/core.xml`: creator "Junior Programmers Group".
- `docs/format/` is untracked in git today.

Research the SSDLC document set before writing (use `WebSearch` and `WebFetch`, record every source with its URL and access date in each document's References section). Cover at least:
- Project management: PMI PMBOK project charter, stakeholder register, communication plan, work breakdown and schedule, RACI.
- Requirements: ISO/IEC/IEEE 29148 (SRS structure), use cases, security requirements with OWASP ASVS 5.0.
- Design: IEEE 1016 Software Design Description, the C4 model (context, container, component), database design and data dictionary conventions, interface control documents.
- Secure development: NIST SP 800-218 SSDF (PO, PS, PW, RV practices), Microsoft SDL, OWASP SAMM, OWASP Top 10:2025.
- Threat modelling: STRIDE per element on data flow diagrams with trust boundaries, the OWASP Threat Modeling Process, abuse cases, a stated risk rating method (OWASP Risk Rating Methodology recommended).
- Risk: ISO 31000 and NIST SP 800-30 (likelihood, impact, matrix, treatment, residual risk, register).
- Privacy: Republic Act 10173 (Data Privacy Act of 2012) and the NPC Privacy Impact Assessment guidance, NPC breach rules (`docs/18-privacy.md` owns what SEMS already says).
- Testing: ISO/IEC/IEEE 29119-3 test documentation (test plan, test cases, completion report), security testing, UAT and acceptance sign-off.
- Operations: deployment and release plan, configuration and change management, incident response (NIST SP 800-61), business continuity and disaster recovery (RTO and RPO), training, handover, maintenance and decommissioning.

Recommended document set (confirm in CLARIFY, one `.docx` per document, numbered so they sort):
1. `00-sems-document-register.docx`: what each document is, who reads it, version, status, the SSDLC phase it belongs to, and a phase-to-document diagram.
2. `01-sems-project-charter.docx`: purpose, background, objectives, scope in and out, deliverables, milestones, stakeholders, roles and RACI, budget and resources only as the docs state them, constraints, assumptions A1 to A20, high-level risks, success criteria, approval block.
3. `02-sems-feasibility-study.docx`: technical, operational, schedule and economic feasibility from `docs/22-risks-and-contingencies.md`, `docs/19-infrastructure-and-deployment.md` and `docs/21-delivery-plan.md`.
4. `03-sems-stakeholder-and-communication-plan.docx`: stakeholder register, influence and interest grid, channels, cadence, escalation.
5. `04-sems-software-requirements-specification.docx`: 29148 structure, user classes, use case diagrams, all 176 FR and 25 NFR with priorities and acceptance criteria, constraints, open items that shape them.
6. `05-sems-security-requirements-specification.docx`: SEC-01 to SEC-12, ASVS mapping, ACL rules, authentication, session, input, output, upload, audit and privacy requirements.
7. `06-sems-system-design-document.docx`: the main document. IEEE 1016 viewpoints: context, composition (vertical slices, 15 features, shared kernel), logical (Actions, engines, contracts, DTOs), dependency (the FeatureMap edges), information (data design summary), interface (panels, `/api/v1`, public page, channels), interaction (sequence diagrams), state dynamics (result lifecycle T1 to T14), algorithm (scoring, standings, overall scoring, tabulation with worked examples EX-A to EX-I), resource and deployment, UI design (screens, design tokens, the Infield direction), realtime and offline design, error handling (problem+json PT-01 to PT-11), design decisions (ADR and D summary), traceability.
8. `07-sems-database-design-document.docx`: full ERD plus one ERD per feature, the data dictionary for every table and column (type, null, default, key, index, constraint, owner feature, personal data flag), immutability rules DM-01 to DM-13, edition scoping, MySQL 8.4 and SQLite differences, retention.
9. `08-sems-interface-control-document.docx`: every `/api/v1` endpoint (method, path, ability, request, response, errors, idempotency, rate limit), the public endpoints, Reverb channels, the snapshot JSON schema.
10. `09-sems-threat-model.docx`: scope, assets, actors, DFD level 0 and level 1 with trust boundaries, STRIDE per element, abuse cases AB1 to AB13, rated threats, mitigations mapped to SEC and ACL ids and to tests, residual risk, open findings OI-81 to OI-86.
11. `10-sems-risk-management-plan-and-register.docx`: method, scales, heat map, R1 to R20 with owner, trigger, response and status, fallback ladder FB-0 to FB-3, review cadence.
12. `11-sems-privacy-impact-assessment.docx`: personal data inventory, data flow, purpose and basis as the docs state them, processors, retention, data subject rights, breach response and the 72-hour clock, residual privacy risks, PRV-01 to PRV-08.
13. `12-sems-secure-development-standard.docx`: SSDF practice mapping, coding conventions, the commit, pre-commit, pre-push and CI gates, dependency and audit policy, code review, secrets handling.
14. `13-sems-test-plan.docx`: levels, tools, golden scoring tests, access matrix, state machine tests, architecture tests, security tests, entry and exit criteria, the latest gate results with their date from `CLAUDE.md`, what is not verified yet (S3, S5, S7, HTTPS, restore drill, k6, WCAG 2.2 AA).
15. `14-sems-requirements-traceability-matrix.docx`: every FR and NFR to design section, code location, test and status.
16. `15-sems-configuration-and-change-management-plan.docx`: branching, commit format, pull requests, versioning, ADR and decision process, drift tracking, dependency approvals.
17. `16-sems-deployment-and-release-plan.docx`: environments, server requirements, processes, deploy and rollback steps, release command and delay, go-live checklist, backup and restore.
18. `17-sems-incident-response-and-continuity-plan.docx`: INC-01 to INC-12, CHK-01 to CHK-07, severity, roles, escalation, fallback ladder, paper kit, RTO and RPO from the NFRs.
19. `18-sems-user-acceptance-test-plan.docx`: UAT scenarios per role, rehearsal, acceptance criteria, sign-off sheet.
20. `19-sems-training-handover-and-maintenance-plan.docx`: OPS-01 to OPS-06, training per role, handover, maintenance, after-event steps, archive, retention and decommissioning.
21. `20-sems-security-review-and-risk-acceptance.docx`: what the security review found and fixed (change-log section H), open findings, known advisories (drift 36), residual risk statement and acceptance block.

Required figures (each one a real diagram drawn from the docs and the code, numbered "Figure N." with a caption that says what it shows):
- SSDLC phases mapped to the documents.
- System context (C4 level 1): SSG, COA, TVP, JPG, volunteers, judges, public, the server.
- Containers (C4 level 2): four Filament panels, `/api/v1`, two PWAs, the public Inertia page, Reverb, queue worker, scheduler, MySQL, the snapshot file, nginx.
- Components (C4 level 3) for one feature and the shared kernel.
- Feature dependency map from `tests/Architecture/FeatureMap.php`.
- Layer diagram: entry points, Actions, engines, models.
- Full ERD and per-feature ERDs from the migrations.
- Result state machine T1 to T14.
- Sequence diagrams: volunteer submit with the offline outbox, COA verify and approve, judge PIN login, score, lock and tabulate, release to the public snapshot, the department identity republish (D52).
- DFD level 0 and level 1 with trust boundaries for the threat model.
- Risk heat map.
- Deployment topology and the backup flow.
- Gate pipeline from commit to CI.
- Gantt of phases and milestones against today from `docs/21-delivery-plan.md`.
- Fallback ladder decision tree and incident triage flow.
- Role to screen map, and real screenshots of the panels, PWAs and public page if the local site can be captured (Herd at `scoring-and-event-monitoring-system.test`, headless Chrome), with no personal data in them.

Writing voice (binding):
- Write like a person on the JPG team explaining their own system to SSG, COA, TVP, NDDU IT and the next developer. Plain words, short sentences, active voice, "we" for JPG.
- No em dash (U+2014) and no en dash (U+2013) anywhere, including tables, captions and file properties. Use a comma, a colon, a full stop or "to".
- No filler and none of these: "delve", "seamless", "robust", "leverage", "cutting-edge", "game-changer", "in today's", "it is worth noting", "plays a crucial role", "a testament to", "navigate the complexities", "furthermore" at the start of every paragraph, rhetorical questions, emojis, marketing tone, empty groups of three.
- Vary sentence length. Say a thing once. Put the answer first in each section.
- Internal IDs (FR, NFR, SEC, D, ADR, OI, R, INC) appear in tables and in a short "Sources" line, not packed into every sentence.
- SEMS everywhere. "TrackBase" or "TrackBase USS" appears only where a document explains the rename (D47).

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding and win over this prompt where they are stricter.
- Read every doc fully, every line: `docs/01` to `docs/31`, `docs/README.md`, every file in `docs/guides/`, `docs/reference/README.md`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents split by file range for the first pass, then read yourself every doc a document is built from. Never claim a read an agent did without saying so.
- Read the code that the technical documents describe: `database/migrations` (every file, the ERD and data dictionary come from here, not only from `docs/07-data-model.md`), `app/Features/*/Models`, `tests/Architecture/FeatureMap.php`, `tests/AccessMatrix/AccessMatrix.php`, each feature's `Api/routes.php`, `routes/{web.php,channels.php,console.php}`, `bootstrap/{app.php,providers.php}`, `config/sems.php`, `app/Shared`, `deploy/`, `.github/workflows`, `.husky/`, `composer.json`, `package.json`.
- Inspect the template: unzip a copy of `docs/format/document-format.docx` into the scratchpad and read `word/document.xml`, `word/header1.xml`, `word/footer1.xml`, `word/styles.xml`, `word/_rels`, `[Content_Types].xml`.
- Brand assets: `docs/reference/brand/jpg-logo.jpg` and `docs/brand/organisations/{jpg,nddu,ssg,coa,tvp}.png`, `docs/brand/sems-lockup.png`, `docs/brand/sems-mark.png`. OI-51 and OI-89 cover logo permission and use.
- Docs and code disagree: code wins for what exists, docs win for intent. Report the difference, write the document from the code, and record the difference in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- List all available skills. Read fully every skill relevant to the task before using it (at least `docx`, `dataviz`, `deep-research`).
- Laravel Boost MCP: `database-schema` to confirm every table and column for the data dictionary. If it fails to connect (drift 13), say so and fall back to the migrations and `php artisan db:show` and `db:table` on the local database.
- Work on the checked-out branch. Confirm it with `git branch --show-current` and report it. On 2026-11-05 it was `story/SEMS-20-create-system-design-documents`, while the owner wrote "I am already in the main branch". If the branch is `main`, ask before committing. Check `git status` and leave any change you did not make untouched, and report it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

Ask numbered questions, each with a recommended default. Skip what the files answer:

1. Document set. Recommended: the 21 documents in section 0. Ask whether to add, merge or drop any (for example merge 02 into 01, or 08 into 06).
2. Output folder. Recommended: `docs/ssdlc/` for the `.docx` files, `docs/ssdlc/figures/` for the rendered PNG figures, `docs/ssdlc/source/` for the diagram SVG sources and the build script, so the set can be rebuilt. A new folder inside `docs/` needs this confirmation. Alternative: only the `.docx` files, with the build script kept in the scratchpad.
3. Build tooling. Recommended, needs no install: a Python 3.13 standard library script (`zipfile`, `xml`) that copies the template and writes WordprocessingML into `word/document.xml`, keeping the template header, footer, theme and settings, with hand-written SVG diagrams rendered to PNG at 2x by the installed headless Chrome, and Microsoft Word (installed) driven through PowerShell COM to update the table of contents, list of figures and list of tables and to export a PDF for checking. Not installed on this machine: `python-docx`, the npm `docx` package, pandoc, LibreOffice, Poppler, matplotlib, Mermaid CLI. Installing any of them needs approval, even in the scratchpad.
4. Strict format reading. Recommended: Arial 12 pt for every run (body, headings, tables, captions, header and footer text), hierarchy by bold, numbering ("1.", "1.1", "1.1.1") and capitals instead of larger sizes, line spacing exactly double (`w:line="480"`, `w:lineRule="auto"`) for body paragraphs. Ask whether table cells, code listings, figure captions and the data dictionary may be single spaced so tables stay readable. Default if no answer: double everywhere.
5. Page furniture. Recommended: keep the template header with the JPG logo unchanged on every page, add a centred page number in the template's empty footer paragraph, a cover page (SEMS, document title, version 1.0, date, "Prepared by Junior Programmers Group", "Prepared for SSG, COA and TVP, Notre Dame of Dadiangas University"), a document control page (version history, distribution, approval block), a table of contents, a list of figures and a list of tables. Ask whether the cover also carries the NDDU, SSG, COA and TVP logos (OI-51 logo permission is open). Default: JPG logo only.
6. Names and signatures. Recommended: roles only (Project Lead, JPG, SSG President, COA Chair, TVP Editor-in-Chief, NDDU IT, DPO) with blank name, signature and date lines. The only name the docs give is the project lead EHIBE (`docs/01-prd.md`). Never invent a person's name, phone number or email.
7. Unknown facts. Recommended: write "Not decided yet" with the OI id and owner wherever a fact is open (event dates OI-43, host OI-35 and OI-36, team size OI-44, scoring rules, points tables, judging formulas, retention OI-25, budget). Never fill a gap with a guess.
8. Version and status. Recommended: version 1.0, status "Draft for review", date of the build, product version 0.10 not yet approved by SSG, COA or TVP.
9. Screenshots. Recommended: capture the public page, TV mode, one screen per panel and the volunteer and judge apps from the local site with demo data, at 1440 px and 390 px, after checking each image has no personal data. Skip if the site is not reachable, and say so.
10. Format of record. Recommended: the `.docx` files are the deliverable. The Markdown docs stay the owners of every fact for agents, and each `.docx` says on its control page which Markdown files it was built from and on which commit.
11. Template file. Recommended: commit `docs/format/document-format.docx` in this ticket, since the set depends on it.
12. Branch. Recommended: keep working on the checked-out `story/SEMS-20-create-system-design-documents` branch. If it turns out to be `main`, ask whether to commit on `main` or have the owner create the branch.

Then give a proposed approach, no code: the document list with page estimates, the figure list, the build steps, the checks, the docs to update and the planned commits. STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10 panels, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, spatie/laravel-backup 10, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. PWAs use pinia, vue-router, workbox, vite-plugin-pwa, Dexie 4, zod 4, laravel-echo, reka-ui. MySQL 8.4 in production, SQLite in memory for tests. Queue, cache and sessions on the `database` driver. Host: university server or VPS with nginx, supervisor and cron (open, OI-35, OI-36). Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Document tooling on this machine (checked 2026-11-05): Python 3.13, Node 22, Microsoft Word (`C:\Program Files\Microsoft Office\root\Office16\WINWORD.EXE`), Google Chrome and Microsoft Edge. Nothing else listed in CLARIFY 3.
- Key paths: `docs/` (numbered files 01 to 31), `docs/guides/`, `docs/prompts/`, `docs/format/document-format.docx`, `docs/brand/`, `docs/reference/brand/`, `docs/ssdlc/` (proposed), `app/Features/<Feature>/{Actions,Actions/Engines,Api,Contracts,DTOs,Enums,Events,Filament/<Panel>,Models,Policies,Providers,Support,Tests}`, `app/Shared`, `database/migrations`, `routes/`, `config/sems.php`, `deploy/`, `.github/workflows`, `.husky/`, `tests/{Architecture,AccessMatrix,Feature}`, `frontend/apps/{volunteer,judge}`, `frontend/packages/{api-client,offline-queue,echo,ui}`, `resources/js/pages`, `PRODUCT.md`, `DESIGN.md`. Scratchpad for every temporary file.
- Commands: test `composer test` | single `php artisan test --compact --filter=Name` | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | audit `composer audit` and `npm audit --omit=dev` | full gate `composer ci:check`. A docs-only change runs none of the PHP or JS gates, but the pre-commit hook still runs on every commit.
- Environment: Windows with Herd. Run `php`, `composer`, `artisan` and git commits from PowerShell, because the hooks need `php` and it is not on the Bash PATH.
- Conventions: SEMS, never TrackBase. Glossary terms from `docs/28-glossary.md` (result version, edition, rehearsal edition, release, snapshot, standings, tabulation). Doc IDs are stable and never renumbered. Times in the documents are Asia/Manila. Points `decimal(6,1)`, raw scores `decimal(8,3)`.
- Agents: `Explore` for parallel read-only reads of the docs and code, `general-purpose` for multi-step web research per document family, `Plan` for the document outline. One writer per file. Verify every agent result against the source before it goes into a document.
- Skills:
  - `docx`: building and checking Word files (its gotchas on tables, lists, headings, TOC, images).
  - `deep-research`: the SSDLC standards research with subagents.
  - `dataviz`: the risk heat map, the Gantt and any chart.
  - `artifact-diagramming`: guidance for clear diagrams that show the real mechanism, applied to the SVG figures.
  - `run`: only to capture screenshots of the local site.
  - `security-review` and `code-review`: not needed unless code changes.
  - `laravel-best-practices`, `testing-best-practices`, `inertia-vue-development`, `wayfinder-development`, `tailwindcss-development`: only to read the code correctly when describing it. No code is written in this ticket.
  - `deploying-to-cloud`: does not apply. Hosting is a university server (D20).
  - `anthropic-skills:docs` and the Claude Docs connector: do not use. The owner named Word and a `.docx` template.

## 4. IMPLEMENT

### 4.1 Design first

- Restate the acceptance criteria as checks before building anything:
  - Every agreed document exists as a `.docx` in the agreed folder and opens in Word without a repair prompt.
  - Every page has the template header with the JPG logo, 1 inch margins and a page number.
  - Every run is Arial 12 pt and every body paragraph is double spaced (or the CLARIFY 4 answer).
  - No em dash or en dash and no word from the banned list in any `word/*.xml` or `docProps/*.xml`.
  - Every figure and table is numbered, captioned and listed, and the TOC is current.
  - Every fact traces to a doc line or a code file, and every open fact names its OI id.
  - The ERD and data dictionary match the migrations table for table and column for column.
  - "TrackBase" appears only in the rename explanation.
- Place each responsibility in its layer:
  - Content: one source outline per document (headings, paragraphs, tables, figure references), written from the docs and code.
  - Figures: one SVG per figure, rendered to PNG at 2x, inserted at 6.5 inch width or less.
  - Build: one script that takes the outlines and figures and writes each `.docx` from a fresh copy of the template.
  - Checks: one script that unzips every output and asserts the format rules, plus Word COM for TOC update and PDF export, then a page-by-page read of the PDF.
- Reuse what exists: the Mermaid diagrams already in `docs/` (redraw them as SVG with the same claims), the tables in the numbered docs, the human guides in `docs/guides/` for the plain-language voice, the latest gate numbers in `CLAUDE.md`.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID (for the build script and any code touched)

- Single Responsibility: content outlines, figure rendering, document assembly and format checks are separate units. Business facts never live inside the build script.
- Open/Closed: add a document by adding an outline, not by editing the assembler.
- Liskov Substitution: every block type (paragraph, heading, table, figure, caption, page break, field) renders through the same interface with no special cases.
- Interface Segregation: small helpers per block type. No helper takes options it does not use.
- Dependency Inversion: paths, the template and the output folder are passed in, never hard-coded inside helpers.

### 4.3 Code and writing quality

- DRY: one source per fact. A fact that appears in several documents comes from the same outline data, so the documents never disagree. Leave coincidental similarity alone.
- KISS and YAGNI: the simplest build that meets the format rules. No plugin system, no themes, no options nobody asked for.
- Guard clauses and early returns. At most two nesting levels. No else after return.
- Small functions with one purpose. Names reveal intent.
- Strict typing in the build script (type hints on every function). No magic numbers: name the twip and EMU constants (1440 per inch, 914400 EMU per inch, 480 double spacing, 24 half-points for 12 pt).
- Zero code comments.
- Fail loudly: a missing figure, an unknown block type, a banned character or a style mismatch stops the build with a clear error. Never skip silently.
- Writing: answer first, short paragraphs, tables for anything with more than three attributes, one claim per figure, every arrow labelled, no colour that carries meaning on its own, readable in black and white print.

### 4.4 Data and persistence (content accuracy)

- Build the ERD and data dictionary from `database/migrations` and the live local schema (`database-schema`, or `php artisan db:table <name>` read-only). Cross-check against `docs/07-data-model.md` and report every difference.
- For each table record owner feature, columns, types, nullability, defaults, primary and foreign keys, unique and check constraints, indexes, append-only status (D26, DM rules), edition scoping and whether it holds personal data (`docs/18-privacy.md`).
- Describe transactions, idempotency (`idempotency_keys`, `client_uuid`, `expected_version_number`), exact decimals and UTC storage as built.
- Never run a write against any database. Never run `migrate`, `migrate:fresh`, `db:seed` or `composer reset` for this ticket.
- Numbers (counts of FRs, tables, tests, open items) come from the files on the day of the build, with that date.

### 4.5 Interfaces and integration

- Describe every interface exactly as built: response shapes, status codes, problem types PT-01 to PT-11, abilities, rate limiters (`sems-login`, `sems-api-write`, `sems-api-read`), channels in `routes/channels.php`, the public snapshot document and its ETag.
- Integrate the set into the repository docs: a row in the `docs/README.md` map and a "For human readers" entry, a CL row section in `docs/30-change-log.md`, and the `CLAUDE.md` state line.
- Word files: embed images inside the package, no linked files, no macros, no external templates, no tracked changes, no comments, no hidden text. Set `docProps/core.xml` title and subject per document, keep creator "Junior Programmers Group", set last modified by to the git user (EHIBE) only if the owner agrees, otherwise leave it as the build writes it.
- Network use is limited to the research (`WebSearch`, `WebFetch`). Diagrams render offline. No CDN script in the build.

### 4.6 Completion

- Finish every agreed document completely. No "TBD" without an OI id, no lorem ipsum, no empty sections, no placeholder figures.
- Edit in place. No parallel copies of a document. Regenerate a document by rebuilding it, never by keeping "v2" files.
- Agents: research and reading in parallel, writing by one agent per document, verify every agent claim against its source before it goes in.
- Before the report, open every `.docx` through Word COM, update all fields, save, export PDF, and read every page of every PDF with the `Read` tool. Fix what looks wrong: overlapping header logo, broken tables, cut-off figures, orphan headings, empty pages.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

These apply twice: to what the documents say (they must describe the controls in `docs/17-security.md` truthfully) and to the work itself (the documents and the build must not leak or weaken anything).

### A01 Broken Access Control

- Describe access control exactly as built: deny by default, policies at every entry point, `Gate::forUser($actor)->authorize` inside every privileged Action through the feature authorizer, `#[RequiresAbility]`, `canAccessPanel` through `Role::panelId()`, Sanctum abilities (`volunteer`, `judge:event:{id}`), channel authorisation by role and edition, 404 with an audit row for another actor's id.
- State that only `coa_member` approves, rejects, corrects, locks, reopens or unlocks, and that verification routes are never reachable with PWA tokens.
- Document the access matrix (`tests/AccessMatrix/AccessMatrix.php`) as the proof, with its coverage test.
- Never write a working bypass, a forged request example or an exploit step into a document.

### A02 Security Misconfiguration

- Document `APP_DEBUG=false` outside local, the `SecurityHeaders` middleware, the CSP in report-only mode (`sems.security.csp_report_only`) and that enforcement is pending (NS-13 to NS-19), `config/cors.php` allowing no origin, session cookie flags, minimal problem+json detail.
- Never copy `.env` values, hostnames, IP addresses, keys or passwords into a document. `.env.example` placeholders only.

### A03 Software Supply Chain Failures

- Document the dependency approval rule, the lockfiles, `.npmrc` `ignore-scripts=true`, Dependabot, and the known advisories (drift 20 and 36) honestly with their fix versions and approval status.
- Install nothing for the build without approval (CLARIFY 3).

### A04 Cryptographic Failures

- Document Laravel `Hash`, the `hashed` cast and `Crypt`, hashed PINs (`pin_hash`) and passwords, secrets shown once, secrets only from the environment, the backup archive password gap (drift 30, OI-83).
- No real secret, token or PIN in any example. Use obviously fake values only where an example is required.

### A05 Injection

- Document parameterised queries, output encoding (no `{!! !!}`, `v-html` or Filament `->html()` on user content), explicit `#[Fillable]` lists, server-side validation in Form Requests and DTOs, the untrusted PWA outbox.
- The build script never passes document text to a shell. XML-escape every string written into WordprocessingML (`&`, `<`, `>`, quotes).

### A06 Insecure Design

- The threat model lists abuse cases AB1 to AB13 with their controls and tests, and adds any new abuse case found while reading, as an OI row rather than an invented control.
- Document the business limits as built: valid rankings, score ranges, weights totalling 100, transitions T1 to T14, the scoring policy lock, no bulk approve, no impersonation, the release delay, rehearsal isolation.
- Document rate limiting and the judge PIN lockout with their default values and the OI ids that make them provisional.

### A07 Authentication Failures

- Document Filament session auth on the `web` guard, Sanctum tokens with abilities and expiry, judge handle and PIN login, `PreventRequestForgery` and `AuthenticateSession` on panels, the XSRF cookie on Inertia, the session-less public page, session regeneration, `AccountAccessRevoker`, `must_change_password`, one generic login failure message, the password rule and its fail-open breach check (drift 12, SEC-02).

### A08 Software or Data Integrity Failures

- Document `PhotoStore` (JPEG or WebP by real content type, 1.5 MB, 3 per result, re-encode, strip metadata, private disk, authorised route), the atomic snapshot write, PWA update prompts, append-only rows (D26), and that no webhooks or signed URLs exist today.
- Insert only images you produced or the repository already holds. Strip metadata from screenshots before inserting them.

### A09 Security Logging and Alerting Failures

- Document the audit trail (AUD-01 to AUD-08, `auth.denied`, `auth.login_failed`, `judge.lockout`), what is logged and what is never logged, and the Health checks.
- No personal data, volunteer names, judge identities, tokens or PINs in any document, figure or screenshot.

### A10 Mishandling of Exceptional Conditions

- Document fail-closed behaviour: a stopped scheduler freezes the public page and never leaks, partial writes roll back, conflicts return 409, the fallback ladder FB-0 to FB-3.
- The build fails closed: any check failure stops the commit of that document.

### Always

- Collect and expose only what the documents need. The public page shows no personal data, judge identities, volunteer names or photos, and neither do the documents.
- Keep secrets out of documents, figures, file properties, commit messages and the build script.
- Do not describe an unbuilt control as built, a pending verification as done, or an ASSUMED default as decided. Label each one.
- Stack traps the documents must describe correctly and never contradict: Filament actions that skip the Action's own authorization, forged Livewire calls, unscoped route-model binding, Inertia shared props leaking user fields, rehearsal data reaching the snapshot or public channels, results visible before `release_at`, judge endpoints joining other judges' scores, `env()` outside `config/`, `DB::prohibitDestructiveCommands` bypassed.

## 6. VERIFY

- Format check script over every output: page size and margins from `w:sectPr`, header and footer references present, header XML identical to the template, every `w:rFonts` Arial, every `w:sz` 24, body `w:spacing w:line="480"`, no U+2014 or U+2013, no banned word, every image inside `word/media`, every relationship target present, `[Content_Types].xml` covers every part.
- Word check: open each file through PowerShell COM (`Word.Application`, `Documents.Open`, `Fields.Update`, `TablesOfContents(1).Update`, `SaveAs2`, `ExportAsFixedFormat` to PDF in the scratchpad), close without a repair prompt or error.
- Visual check: read every page of every PDF with the `Read` tool (20 pages per call). Report the page count of each document.
- Accuracy check: for a sample of at least 30 facts per technical document (06, 07, 08, 09, 13, 14), trace the doc line or code file and confirm. The ERD and data dictionary are checked in full against the migrations.
- Voice check: read the opening page of each document aloud in your head. If it sounds like a template or a chatbot, rewrite it.
- No PHP or JS changes are expected. If any code changes, run the narrowest tests, then the gates in `CLAUDE.md`.
- Never claim a check you did not run. Say plainly what was not checked (for example rendering in LibreOffice or Google Docs, printing).

## 7. DOCUMENT

- `docs/README.md`: map row for the SSDLC set and a "For human readers" row.
- `docs/30-change-log.md`: a new section (P) with one CL row per document and per repository doc fixed on the way.
- `docs/27-open-items.md`: new OI rows for every gap the documents expose that no OI covers, with owner and date.
- Fix any contradiction found in the numbered doc that owns the fact, keep IDs, and log it.
- `CLAUDE.md` in place: state line for SEMS-20 with today's date, the folder, the document count and the checks run, the pending queue, drift rows fixed or added (for example the untracked template, the docx set needing a rebuild when a numbered doc changes).

## 8. REPORT

- Per document: what it covers, its page count, its figures, and the sources it was built from.
- The research sources used, grouped by standard.
- Files changed, skills and agents used, verification results, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `docs: [SEMS-20] Add the SEMS system design document`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else. Use `docs` for documents and `build` or `chore` only if the owner agrees to commit the build script.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each (the template, the build sources, each document or document family, each repository doc fix, the `CLAUDE.md` and change-log update), in the order the work was done.
  - The owner is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent point values, formulas, rules, dates, names, phone numbers, budgets, server specs or approvals.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The owner is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes, no tool installs and no destructive commands without approval. Local environment only. Never write to any database or touch a host.
- No new base folders without approval. Folders inside `docs/` are confirmed in CLARIFY.
- Zero code comments. Exception: type annotations the analyser needs.
- No debug code, commented-out blocks, verification scripts left in the repository unless agreed in CLARIFY 2, or test data.
- No regressions. No numbered doc loses a fact, and no ID is renumbered.
- No em dash and no en dash in any output.
- Never claim a read, a search, a check or a render you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-20
- Feature: Create System Design Documents
- Branch: confirm with `git branch --show-current` (the owner said `main`, the repository showed `story/SEMS-20-create-system-design-documents` on 2026-11-05)
- Mode: documentation, section 0 in full
- Goals: see section 0
