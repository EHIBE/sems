# Developer onboarding

For a new JPG developer joining SEMS. Read this first, then [README.md](../../README.md) to set up your machine.

## The shape of the code

SEMS is one Laravel 13 application, split by feature, not by layer.

```mermaid
flowchart TB
    subgraph Entry["Entry points: translate only"]
        API["API controllers"]
        FIL["Filament panels"]
        CLI["Console commands"]
    end
    subgraph Feature["A feature in app/Features"]
        ACT["Actions: decide, one transaction, audit row"]
        ENG["Engines: pure computation"]
        MOD["Models: persist"]
    end
    API -->|"call"| ACT
    FIL -->|"call the same"| ACT
    CLI -->|"call as system"| ACT
    ACT -->|"compute with"| ENG
    ACT -->|"read and write"| MOD
    ACT -->|"talk to other features through"| CON["Contracts, DTOs, public Actions"]
```

- **14 features** live in `app/Features` (Accounts, Editions, Directory, Events, Submissions, Verification, Scoring, Judging, Standings, PublicRanking, Notifications, Audit, Settings, Health). Each holds its own Actions, models, API, Filament screens, tests and provider.
- **`app/Shared`** holds what every feature needs and none owns: roles and actors, the audit recorder, settings, the clock, problem responses, HTTP middleware.
- **Four Filament panels**: `admin`, `organizer`, `tabulator`, `publication` (JPG, SSG, COA and TVP at NDDU). Panel screens live in `app/Filament/<Panel>`, shared panel parts in `app/Filament/Components`, and each feature's models carry the traits that build their forms and tables. The panel finds its own folder only.
- **Two Vue apps** for phones, in `frontend/apps/volunteer` and `frontend/apps/judge`, on shared packages in `frontend/packages`. They talk to `/api/v1` with tokens.
- **The public page** is one Inertia page at `/` that reads a static standings file.

A feature may use another feature only through its contracts, DTOs or public Actions, and only along an edge listed in `tests/Architecture/FeatureMap.php`. A test fails the build otherwise.

## Rules you will meet on day one

| Rule | Why |
|---|---|
| The panel and the API call the same Action | A rule lives in one place |
| Every privileged Action checks permission again inside, and writes an audit row | Hiding a button is not security |
| No `app()`, `config()` or `now()` inside Actions and engines | They take what they need through the constructor, and time through `Clock` |
| Points and scores are exact decimals, computed as integers | No rounding surprises |
| Results are never edited, only new versions are added | Every change stays traceable |
| No code comments | Names and tests explain the code |
| No new package, no destructive command, no new top-level folder without approval | The owners must agree |

The full list is in [../../CLAUDE.md](../../CLAUDE.md). It is binding.

## From commit to CI

```mermaid
flowchart LR
    A["git commit"] -->|"pre-commit"| B["Rector, model docblocks, Pint, vp check, re-stage"]
    B -->|"commit-msg"| C["Subject is type: [SEMS-n] Action item"]
    C -->|"git push, pre-push"| D["composer ci:check"]
    D -->|"push"| E["GitHub Actions: ci job on SQLite"]
    D -->|"push"| F["GitHub Actions: mysql job on MySQL 8.4"]
```

`composer ci:check` runs Rector in dry run, Pint, PHPStan at the strictest level, `vp check`, the TypeScript checks, Vitest and Pest. It takes 14 to 25 minutes locally. Never skip a hook. Fix what it reports.

## Your first week

1. Set up the machine with [README.md](../../README.md). On Windows, run `php`, `composer` and git commits from PowerShell.
2. Run `php artisan db:seed --class=DemoRehearsalSeeder` and click through every panel and both apps. For a live-looking event, run `php artisan db:seed --class=DemoIntramuralsSeeder` instead on a database with no real edition, then `php artisan sems:demo:advance` to move it one step at a time. Clean up with `php artisan sems:demo:purge --force`.
3. Read [docs/README.md](../README.md) and follow one task row of its task index end to end.
4. Read [31 Agent recipes](../31-agent-recipes.md) before you add an endpoint, a screen or a table. The same recipes serve people and AI agents.
5. Pick a ticket from the [plan to the event](../21-delivery-plan.md#plan-to-the-event). Commit as `type: [SEMS-#] Action item`.

## Where to ask

| Question | Look in |
|---|---|
| What is decided | [26 Decisions](../26-decisions.md) and [25 ADRs](../25-adrs.md) |
| What is not decided | [27 Open items](../27-open-items.md) |
| Where the docs and the code disagree | The drift list in [../../CLAUDE.md](../../CLAUDE.md). The code wins for what exists |
| What a word means | [28 Glossary](../28-glossary.md) |

Sources: [04-architecture.md](../04-architecture.md) (ARC rules), [05-feature-map.md](../05-feature-map.md), [20-testing.md](../20-testing.md) (TST-11, TST-12), D37, D49, ADR-32, ADR-33.
