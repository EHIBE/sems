# SEMS: FEATURE PROMPT (SEMS-32 Fix judge account not working)

Scoring and Event Monitoring System for NDDU Intramurals 2026. JPG builds it. SSG, COA and TVP use it. This prompt finds out why a judge cannot sign in to the judge PWA and fixes the cause. The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE BUG (read this first, it is the bulk of the task)

What the owner saw: "When I try to login as a judge, in the judge PWA, it ain't working. Why? Please fix."

The owner wants two things, in this order:
1. Why. Prove the cause with evidence (code, a failing test, read-only queries on the local data) before changing anything. Explain it in plain words.
2. A fix. A judge with a valid handle and PIN for a live assignment signs in, and a judge who cannot sign in is told why in a way that does not leak whether a handle exists.

Read, analyse and understand all the documentation first, without missing a detail (section 1). The judge sign-in touches Judging, Events, Accounts (privacy notice), Settings, Shared Http, the API, the PWA and the demo seeders.

What a first look found (2026-11-08, read-only, re-check every claim before relying on it):
- The path: `LoginView.vue` posts handle and PIN through `frontend/apps/judge/src/api/gateway.ts` to `POST /api/v1/judge/login` (`LoginJudgeController`, `LoginJudgeRequest`, `LoginJudgeAction`). The Action upper-cases the handle, finds the judge, checks the PIN against each active `judge_assignments.pin_hash`, and issues a Sanctum token with ability `judge:event:{id}` that expires at `TokenExpiry::forEvent` (the event's last session end, or that session's day at 23:59:59 Manila when `ends_at` is null, plus `GRACE_HOURS` 6).
- Lead suspect, expiry: `matchingEvent` skips an assignment whose PIN matches but whose expiry is already past. The Action then treats it as a wrong PIN: it answers 401 with the generic "The handle or the PIN is not correct." (`messages.ts` `SIGN_IN_FAILED`), writes `auth.login_failed` with reason `wrong_pin`, and adds a failed attempt toward the 5-failure, 15-minute lockout. A correct PIN for a finished event therefore looks exactly like a wrong PIN and can lock the judge out.
- Local data supports it: the local MySQL `sems` has 15 demo judges (`DMO-VSO-J1` to `DMO-BOB-J3`, SEMS-17 demo edition, Day 0 is 2026-10-29). Their events' last sessions are 2026-11-05 to 2026-11-08, so on 2026-11-08 every demo judge except the `DMO-BOB-*` seats is past expiry. `DMO-VSO-J1` has 2 and `DMO-DBR-J1` has 3 failed attempts, which fits repeated refused sign-ins. No other judges exist locally.
- Other suspects to rule in or out: the PIN was shown once at seeding (`DemoIntramuralsSeeder`, `PinIssuer`, `PinCard`) and may be lost or mistyped, a lockout in `judges.locked_until` or the `judge-login:*` limiter keys, the privacy notice (OI-90, a blank notice cannot be accepted, `PrivacyView.vue`, `privacy.ts`) blocking the step after sign-in, a stale `public/judge` build (built 2026-11-02, git-ignored) or a service worker serving an old shell, `PIN_LENGTH` in `frontend/apps/judge/src/shared/config.ts` not matching `PinIssuer`, the `sems-login` rate limiter, `EnsureJudgeToken` refusing the token on the first call after sign-in, the Herd URL or the API base, Reverb or the session-less shell route `pwa.judge` in `routes/web.php`.
- "Not working" is not yet precise. Reproduce it: which handle, which message on screen, which HTTP status and problem type in the network log (or `storage/logs`, `audit_log` rows with `auth.login_failed` or `judge.lockout`). Ask the owner what they saw if the evidence does not settle it.

Boundaries that shape the fix:
- Judges are records with a per-event PIN, not users. Tokens carry `judge:event:{id}` only. Judge responses are explicit allow lists that never contain other judges' data.
- One generic message for every login and PIN failure. Never reveal whether a handle exists, including through timing or lockout behaviour (`docs/17-security.md`, A07). A distinct message for "assignment finished" leaks that the handle and PIN are right, so it needs an owner decision in CLARIFY.
- Judging reaches Events only through `EventCatalog` (`tests/Architecture/FeatureMap.php`).
- If the cause is stale local demo data and not code, say so plainly. A data-only fix (for example `sems:demo:advance`, a PIN reset in the panel, or the re-seed in pending queue item 7) still gets a test for any code gap it exposes, and destructive commands need approval.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding and win over this prompt where they are stricter.
- Read every doc fully, every line: `docs/01` to `docs/31`, `docs/README.md`, every file in `docs/guides/`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents split by file range, then read yourself every file you will edit or depend on. Never claim a read an agent did without saying so. Must-read: `docs/10-judging-rules.md`, `docs/08-api.md` (judge login, problem types, tokens), `docs/12-realtime-and-offline-sync.md`, `docs/15-roles-and-permissions.md`, `docs/17-security.md` (A07, abuse cases), `docs/18-privacy.md`, `docs/16-ux-and-ui.md` (judge screens), `docs/23-runbook.md` (demo data, PIN reset), `docs/27-open-items.md` (OI-90 and every judge item), `docs/guides/role-judge.md`.
- Read the code fully before any edit:
  - Judging: `Actions/{LoginJudgeAction,ResetJudgePinAction}.php`, `Api/{Controllers/LoginJudgeController,Requests/LoginJudgeRequest,Resources/JudgeTokenResource,Middleware/EnsureJudgeToken}.php`, `Api/routes.php`, `DTOs/{LoginJudgeData,IssuedJudgeTokenData,IssuedPinData}.php`, `Exceptions`, `Models/{Judge,JudgeAssignment,JudgingSetup}.php`, `Support/{TokenExpiry,PinIssuer,JudgeToken,JudgeTokens,JudgingAuthorizer}.php`, `Filament/Support/PinCard.php`, and every test under `Tests`, especially `LoginJudgeActionTest`, `LoginJudgeTokenLifetimeTest`, `JudgeLoginApiTest`, `JudgeTokenScopingApiTest`.
  - Events: `Contracts/EventCatalog.php` and `SessionData`. Shared: `Http` rate limiters and API route group, `Authorization/TokenAbilities.php`, `Core/Problems`. Settings and Accounts for the privacy notice endpoint.
  - Frontend: `frontend/apps/judge/src/features/auth/*` (`LoginView`, `PinInput`, `PrivacyView`, `guards`, `session`, `useSessionStore`, `usePrivacyStore`, `vault`, `messages`, `privacy`), `api/{gateway,authFetch}.ts`, `shared/{config,problems,runtime,services}.ts`, `router.ts`, `bootstrap.ts`, `sw.ts`, `sw-scope.ts`, `vite.config.ts`, `frontend/packages/api-client`, and their tests.
  - Seeders: `database/seeders/DemoIntramuralsSeeder.php`, `database/seeders/Demo/{DemoJudge,DemoSchedule,DemoAdvancer,DemoScenario}.php`, `DemoRehearsalSeeder`, `LocalAccountsSeeder`.
  - `routes/web.php`, `app/Shared/Http/PwaShellController.php`, `tests/AccessMatrix/AccessMatrix.php`, `tests/Feature/JudgedPathTest.php`.
- Docs and code disagree: code wins for what exists, docs win for intent. Report the difference and record it in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- List all available skills. Read fully every skill relevant to the task before using it.
- Laravel Boost MCP: `search-docs` before any Laravel, Sanctum or Filament API, `database-query` for read-only checks of the local data, `last-error` and `read-log-entries` for server errors. If it fails to connect (drift 13), say so and fall back to `vendor/` source.
- Confirm the branch with `git branch --show-current` (expected `bug/SEMS-32-fix-judge-account-not-working`) and `git log --oneline main..HEAD`. Check `git status`, leave any change you did not make unstaged and untouched, and report it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

Report the proven cause first. Then ask numbered questions, each with a recommended default. Skip what the evidence answers:

1. Exact symptom. Recommended: confirm the handle used, the message on screen and the status seen. Default if no answer: the lead suspect in section 0.
2. A correct PIN for a finished assignment. Recommended: keep the generic 401 and message, but stop counting it as a failed attempt toward the lockout and audit it with its own reason (for example `assignment_expired`), so a judge is never locked out for a right PIN. Alternative: a distinct message ("Your judging for this event has ended"), which reveals that the handle and PIN are right and needs owner approval.
3. Token lifetime. Recommended: keep `TokenExpiry` (last session plus 6 hours) as the documented rule. Ask whether COA or SSG want judges to sign in before or after that window, and record the answer as an OI or D row. Never invent a new window.
4. Local demo data. Recommended: refresh it through the existing non-destructive path (`sems:demo:advance` or a COA PIN reset), or ask the owner to approve the re-seed in pending queue item 7. Ask how the owner should get fresh demo PINs, since they are shown once.
5. Lockout recovery. Recommended: use the existing unlock or PIN reset path. Ask whether COA needs a visible "unlock judge" action if none exists.
6. Any other cause found (privacy notice, stale build, PIN length, token guard): fix it in this ticket with its own test and commit, or record it as an OI row if it needs an owner decision.

- Ticket ID missing from FEATURE DETAILS: ask for it.
- Never invent PINs, windows, rules or dates.
- Any change that needs approval (a dependency, a destructive command, a breaking API change, a new feature edge, a message that reveals account existence): list it and ask.
- Give a proposed approach, no code: the cause, files to edit, units to add, tests, docs, skills and agents, planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. Judge PWA: pinia, vue-router, workbox, vite-plugin-pwa 2, Dexie 4, zod 4, laravel-echo, reka-ui. Local MySQL `sems`, SQLite in memory for tests. Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Key paths: `app/Features/Judging/{Actions,Api/{Controllers,Requests,Resources,Middleware},DTOs,Exceptions,Filament,Models,Support,Tests/{Unit,Feature}}`, `app/Features/Events/Contracts`, `app/Shared/{Authorization,Http,Core/Problems,Audit,Support}`, `frontend/apps/judge/src`, `frontend/packages/{api-client,offline-queue,ui}`, `database/seeders/Demo`, `routes/web.php`, `tests/{AccessMatrix,Feature}`, `docs/`, `docs/guides/`.
- Commands: test `composer test` (or `php artisan test --compact` if Composer's 300 s timeout stops it) | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | frontend tests `npm test` | PWA build `npm run build:pwa` | full gate `composer ci:check` | audit `composer audit` and `npm audit --omit=dev`.
- Environment: Windows with Herd, site `scoring-and-event-monitoring-system.test`, judge app at `/judge/`. Run `php`, `composer`, `artisan` and git commits from PowerShell. Composer scripts hang when piped, so redirect their output to a file. After `composer reset`, run `php artisan optimize:clear` before tests.
- Conventions: `declare(strict_types=1)`, `final` classes, constructor promotion, explicit types, curly braces always. Actions `<Verb><Noun>Action` with one public `execute`. Invokable API controllers. `readonly` DTOs. Enum cases TitleCase with snake_case values. Errors RFC 9457 problem+json through `ProvidesProblem`. Times stored UTC, ISO 8601 with `+08:00` in responses, shown Asia/Manila. Wayfinder imports in the frontend. Zero code comments. Doc IDs stable, next free ids from the files (re-check D, OI, CL and change-log section).
- Agents: `Explore` for parallel read-only reading, `Plan` for the implementation plan, `general-purpose` for multi-step research, `impeccable-finish-reviewer` only if a judge screen's look changes.
- Skills:
  - `laravel-best-practices`: the Action, request, exception and rate limiter work.
  - `testing-best-practices`: before writing any test.
  - `wayfinder-development`: any PWA code that calls a backend route.
  - `run`: launch the app and sign in as a judge in the judge PWA.
  - `code-review` and `security-review`: review the branch diff before the final report.
  - `simplify`: quality pass on changed code.
  - `impeccable` and `tailwindcss-development`: only if the login screen's look or copy changes.
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, mapped to ids in `docs/02-functional-requirements.md` (judge sign-in FRs), `docs/10-judging-rules.md` and `docs/17-security.md`. At least:
  - A judge with the right handle and PIN for an assignment that is not removed and not past expiry gets a token with ability `judge:event:{id}` only, in any letter case of the handle.
  - A wrong PIN, an unknown handle and an expired assignment all give the same status, problem type and message, in comparable time.
  - The decided rule for a right PIN on an expired assignment holds (CLARIFY 2), and the audit row records the agreed reason.
  - Five real failures lock the judge for 15 minutes with 429 and `Retry-After`. A right PIN on an expired assignment does not count, if CLARIFY 2 says so.
  - After sign-in the PWA reaches the privacy step or home, and the first authenticated call succeeds.
  - Every other cause proven in section 0 has its own failing-first test.
- Place every responsibility in its layer:
  - Entry point: `LoginJudgeController` stays thin and calls `LoginJudgeAction` only.
  - Validation: `LoginJudgeRequest` and `LoginJudgeData`. Client checks in `messages.ts` and `PinInput.vue` are convenience only.
  - Authorization: the login route stays public and rate limited. `EnsureJudgeToken` and Sanctum abilities guard every judge route after it.
  - Business logic: `LoginJudgeAction` decides match, expiry, failure counting and lockout inside its transaction with the audit row. `TokenExpiry` owns the window.
  - Persistence: `judges.failed_attempts`, `judges.locked_until`, `judge_assignments.pin_hash`, `personal_access_tokens`. No schema change expected. If one is needed, a new reversible migration.
  - Presentation: `JudgeTokenResource` allow list, `LoginView.vue` and `messages.ts` copy, problem mapping in `shared/problems.ts`.
- Reuse existing units first: `TokenExpiry`, `PinIssuer`, `ResetJudgePinAction`, `EventCatalog`, `AuditRecorder`, `Clock`, `TokenAbilities`, the Judging test builders and factories, `frontend/apps/judge/src/testing/{backend,world}.ts`. Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: the controller translates, the Action decides, `TokenExpiry` computes the window, the PWA shows the outcome.
- Open/Closed: fix the rule where it lives. Do not change how judges score, lock or tabulate.
- Liskov Substitution: exceptions keep the `ProvidesProblem` shape the boundary already renders. No surprise exception types.
- Interface Segregation: no new contract unless a feature boundary needs one.
- Dependency Inversion: constructor injection and provider bindings. No `app()`, `resolve()`, `config()` or `now()` inside Actions. Time from `Clock`.

### 4.3 Code quality

- DRY: one place decides expiry (`TokenExpiry`) and one place decides failure counting (`LoginJudgeAction`).
- KISS and YAGNI: the smallest change that fixes the proven cause. No new login flow, no new screen unless CLARIFY asks for one.
- Guard clauses and early returns. At most two nesting levels. No else after return.
- Small functions with few parameters. Typed DTOs across features.
- Names use the glossary terms (judge, handle, PIN, assignment, judging setup, lockout). Booleans read as questions.
- Strict types: no `mixed`, enums for fixed sets, no magic strings or numbers.
- Throw typed exceptions that implement `ProvidesProblem`. Never swallow.
- Return empty collections, never null. Make optional values explicit.
- Frontend: typed props, zod at the API edge, no `any`, Wayfinder routes.

### 4.4 Data and persistence

- One `DB::transaction` per sign-in attempt with the audit row and the attempt counter inside it, with the judge row locked as today.
- Audit rows stay append-only. Locked judge scores are untouched.
- Hash PINs with Laravel `Hash`. Keep the dummy hash on unknown handles and empty assignments so timing does not leak.
- No per-item queries in loops beyond the judge's own short assignment list.
- Local data: read-only queries only, unless the owner approves a command that changes it.

### 4.5 Interfaces and integration

- Keep `POST /api/v1/judge/login` and its response shape unchanged. Keep status codes 401, 422 and 429 with `Retry-After`, and the problem types in `docs/08-api.md`.
- If PWA copy changes, update `messages.ts` and its tests together.
- Wire every point touched: the Judging API routes, the `sems-login` limiter, the access-matrix dataset if any route or ability is added (none expected), `npm run types:check` for the generated client.
- Rebuild the PWA with `npm run build:pwa` before checking it in a browser, and clear the service worker if an old shell is served.
- No new `env()` and no new config key unless needed. Then add it to `.env.example` with a placeholder.

### 4.6 Completion

- Build the fix completely, end to end. No stubs, TODOs or placeholders.
- Edit files in place. No parallel copies. New files only inside the established structure.
- Fix every related bug, inconsistency and misalignment found on the way, each with a failing-first test and its own commit. Record what needs an owner decision as an OI row.
- Agents: read-only explorers in parallel, one writer per file, verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases AB1 to AB11 live in `docs/17-security.md`. Read it before changing the sign-in.

### A01 Broken Access Control

- Deny by default. The token carries `judge:event:{id}` for the matched assignment only. `EnsureJudgeToken` and the ability check guard every judge route.
- A judge never reaches another event, another judge's scores or a verification route. Never trust a client-supplied event, assignment or judge id.
- A removed assignment never signs in.
- No outbound requests.

### A02 Security Misconfiguration

- Change no header, CORS rule, CSP or session setting. `config/cors.php` allows no origin. The PWA shell route stays session-less.
- Return minimal error detail in problem+json. Full detail goes to logs only.

### A03 Software Supply Chain Failures

- No new dependency. Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the fix touches (drift 36 lists the known ones).

### A04 Cryptographic Failures

- PINs from `PinIssuer` with a secure random source, stored as `pin_hash`, checked with `Hash::check` only. Show a new PIN once. Never store or return a plain PIN.
- Tokens from Sanctum only, with an expiry.

### A05 Injection

- Eloquent and bindings only. The handle is normalised and length-limited before any lookup or log.
- Vue interpolation only. Never `v-html`.
- Validate handle and PIN on the server in `LoginJudgeRequest`. Client checks are convenience only.

### A06 Insecure Design

- Abuse cases to test: PIN guessing past the lockout, handle enumeration through message, status, timing or lockout difference, lockout of a real judge by a third party typing wrong PINs, replay of an expired token, a removed assignment signing in, a right PIN on a finished event used to confirm a handle.
- Keep the per-judge lockout, the unknown-handle limiter and the `sems-login` limiter.

### A07 Authentication Failures

- Use the existing judge handle and PIN login with Sanctum tokens only.
- One generic message for every failure unless the owner approves otherwise in CLARIFY 2.
- Token API routes carry no cookies and need no CSRF. The PWA shell route never gains a state-changing route.

### A08 Software or Data Integrity Failures

- PWA updates are offered by a prompt, never applied silently.
- Never `unserialize` untrusted data. The PWA vault and caches are parsed through zod schemas.

### A09 Security Logging and Alerting Failures

- Audit every failed sign-in (`auth.login_failed` with its reason) and every lockout (`judge.lockout`).
- Never log PINs, tokens or the full request. Handles are truncated as today.

### A10 Mishandling of Exceptional Conditions

- Fail closed. A missing session, an unknown event or an expiry error never grants a token.
- A failed attempt rolls back nothing it should keep: the counter and the audit row commit together.

### Always

- Expose only the judge's own handle, name, assignment and token in responses.
- Keep PINs and tokens out of code, logs, errors and responses.
- Stack traps to avoid: a message or status that tells a right PIN from a wrong one without approval, counting a right PIN as a failure, raising the lockout limit to "fix" it, lengthening the token window without an owner rule, a token without an ability, skipping `EnsureJudgeToken`, a test that relies on the real clock, fixing local data with tinker instead of an existing command or Action.

## 6. VERIFY

- Tests first: a failing test that reproduces the proven cause, then the fix. Cover the right PIN, wrong PIN, unknown handle, expired assignment, removed assignment, lockout and its expiry, handle letter case, the generic response, the audit reasons, and the PWA message mapping in Vitest. Deterministic only: fixed `Clock`, factories, the test builders.
- Regression: `LoginJudgeActionTest`, `LoginJudgeTokenLifetimeTest`, `JudgeLoginApiTest`, `JudgeTokenScopingApiTest`, `JudgedPathTest`, the access-matrix tests, `DemoIntramuralsSeederTest`, the judge app tests.
- Pest rules: typed `Pest\Laravel` functions, `->run()` on `artisan()` before asserting, datasets hold plain values only.
- Run the narrowest tests first, then the full suite, `npm test`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `npm run types:check`, then `composer ci:check` as one command or ask the user to run it. Zero new failures or violations.
- Sign in as a judge in the judge PWA on the local site with the `run` skill or a browser when available. Say plainly what was not seen (real phones, offline sign-in).
- Never weaken, skip or delete a test, and never suppress an error to pass. Report every failure with its output.

## 7. DOCUMENT

- `docs/10-judging-rules.md` and `docs/08-api.md` for the sign-in and expiry rule, `docs/17-security.md` for the lockout and message rule, `docs/23-runbook.md` for unlocking a judge and refreshing demo PINs, `docs/26-decisions.md` and `docs/27-open-items.md` for owner choices, `docs/30-change-log.md` for every doc change.
- `docs/guides/role-judge.md` and `docs/guides/role-coa.md` in plain words, in the same commit as the numbered doc they follow.
- `CLAUDE.md` in place: state with today's date and gate results, pending queue, drift rows fixed or added.

## 8. REPORT

- The cause in plain words, with the evidence. Then, per changed block, short prose on the core logic and control flow.
- Files changed, skills and agents used, verification results with counts, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `fix: [SEMS-32] Stop counting a right PIN on a finished assignment as a failure`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each (the failing test with its fix, each related bug fix, each doc change), in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent PINs, windows, rules or dates.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh`, `composer reset` and `sems:demo:purge`). Local environment only. Never touch a non-local database or a host.
- No new base folders without approval.
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. Judge scoring, locking, tabulation and the volunteer sign-in behave exactly as before.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-32
- Bug: Fix judge account not working
- Branch: `bug/SEMS-32-fix-judge-account-not-working` (already checked out)
- Goals:
  - Read, analyse and understand all documentation and the code paths in section 0 first, without missing a detail.
  - Find out why signing in as a judge in the judge PWA does not work, prove it, and explain it plainly.
  - Fix the cause so a judge with a valid handle and PIN signs in, without weakening the generic failure message or the lockout.
  - Fix every related bug, inconsistency and misalignment found, each tested.
  - Make every gate pass.
