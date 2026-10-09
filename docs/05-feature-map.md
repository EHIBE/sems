# 05 Feature map and module boundaries

| Field | Value |
|---|---|
| Topic | The 15 features, what each owns, what each exposes, and what may call what |
| Answers | Which feature owns a table or rule. How features talk without sharing Eloquent models. How a multi-feature write such as "COA approves" stays inside the rules. How isolation is enforced |
| Owns IDs | Rules `FEA-01` to `FEA-10` |
| Related | [04-architecture.md](04-architecture.md), [07-data-model.md](07-data-model.md), [11-verification-and-audit.md](11-verification-and-audit.md) |
| Status | Baseline written in TB-2, 2026-10-09. Contract and event names marked `*` are proposals made in TB-2 and are finalised when the feature is built |

## Features

Each feature is a vertical slice with its own actions, models, API, Filament classes, enums, DTOs, events and provider.

| Feature | Purpose | Owns tables | Panels served | API surface (`/api/v1`) |
|---|---|---|---|---|
| Accounts | Staff and volunteer identities, roles, tokens | `users`, `personal_access_tokens`, volunteer profile data in `users` | JPG (users, roles, reset tools), SSG (volunteer accounts) | `auth/volunteer/login`, `auth/logout`, `me`, `me/password` |
| Editions | Editions, tie-break rule list, rehearsal editions | `editions`, `tie_break_rules` | SSG (edition settings, tie rules, rehearsal), JPG | none |
| Directory | Departments, categories, venues as data | `departments`, `categories`, `venues` | SSG | none |
| Events | Events, sessions, entries, points tables, volunteer assignments, schedule changes | `events`, `event_sessions`, `event_entries`, `points_table_rows`, `volunteer_assignments`, `schedule_changes` | SSG (full), COA and TVP (read-only) | `volunteer/assignments`, `volunteer/events/{event}` |
| Submissions | Result versions and entries, photos, forfeit reports, idempotency keys, version lifecycle | `result_versions`, `result_entries`, `attachments`, `forfeit_reports`, `idempotency_keys` | SSG monitor, COA review, TVP feed (read) | `volunteer/events/{event}/results`, `volunteer/results/{version}`, attachments, `forfeit-reports` and their attachments, history |
| Verification | COA decisions, claims, lock and reopen | `verification_claims`, `verification_decisions` | COA (queue, review, actions) | none in MVP |
| Scoring | Rounds and the pure points engines | `rounds` | SSG (round setup inside the event form) | none |
| Judging | Judges, PINs, setups, criteria, scores, locks, tabulations | `judges`, `judging_setups`, `criteria`, `judge_assignments`, `judge_scores`, `judge_round_locks`, `tabulations` | SSG (setup, PIN cards), COA (progress, tabulation, unlock, paper entry) | `auth/judge/login`, `judge/assignments`, `judge/rounds/{round}`, scores, lock, `my-scores` |
| Standings | Standings computation, tie decisions | `standing_snapshots`, `tie_decisions` | COA, TVP, SSG (views) | none |
| PublicRanking | Release of approved results, public snapshot | `published_snapshots` | JPG (release lag card) | `public/standings` (fallback copy of the snapshot) |
| Notifications | Domain-event fan-out to channels | `notification_log`, `notification_preferences`, `push_subscriptions`, `notifications` | All four panels (bell, preferences) | `broadcasting/auth` |
| Audit | Append-only audit log | `audit_log` | COA and JPG (viewer) | none |
| Reporting | Exports and certification (R2) | none in MVP | COA, SSG, TVP | none |
| Settings | Settings and feature flags | `settings` | SSG (release delay), JPG (system settings, flags) | none |
| Health | Operational cards from framework state | none | JPG | `health` |

Framework tables (`jobs`, `failed_jobs`, `cache`, `sessions`) belong to no feature. The column-level dictionary is in [07-data-model.md](07-data-model.md).

The `FR-SET` requirements in [02-functional-requirements.md](02-functional-requirements.md) are spread across features and are not all the Settings feature. The edition name, the release delay and the tie-break list belong to Editions. The per-event delay override belongs to Events. Rehearsal editions belong to Editions. The Settings feature owns only the `settings` table (feature flags and system thresholds such as the SLA minutes).

## Public contracts

What other features may import. Everything else in a feature is private to it.

| Feature | Exposes |
|---|---|
| Accounts | `Role` enum, `ActorData` DTO, `CreateVolunteerAction`, `RecipientsForRole` query* |
| Editions | `EditionData` (includes the release delay), `CurrentEdition` query, `TieBreakRules` query* |
| Directory | `DepartmentData`, `DepartmentList` query |
| Events | `EventData` (includes the release delay override), `EntryData`*, `PointsTableData`*, `EventsForVolunteer` query, `SetOfficialVersionAction`*, `MarkEventLockedAction`*, event `ScheduleChanged` |
| Submissions | `ResultVersionData`, `SubmitResultAction`, `TransitionResultVersionAction`*, `OfficialResults` query contract, `ReleasableResults` query*, event `ResultSubmitted`, event `ForfeitReported`* |
| Verification | `ApproveResultAction`, `RejectResultAction`, `CorrectResultAction`, `ReopenResultAction`, `LockEventAction`, events `ResultApproved`, `ResultRejected`, `ResultCorrected`, `ResultReopened`*, `ResultLocked`* |
| Scoring | `ComputeEventPoints` (pure), `RoundData`, `SetOfficialRoundVersionAction`* |
| Judging | `TabulateRoundAction`, events `JudgeRoundLocked`*, `RoundTabulated`, `JudgeUnlocked`* |
| Standings | `ComputeStandings` (pure), `RecomputeStandingsAction`*, `StandingsData`, event `StandingsRecomputed`* |
| PublicRanking | `ReleaseDueAction`, event `ReleaseCompleted`*, the snapshot file |
| Notifications | `NotifyAction`, listeners for domain events |
| Audit | `RecordAuditAction` (the PRD calls it `RecordAudit`) |
| Reporting | Report actions |
| Settings | `SettingsReader` |
| Health | JPG widgets only |

## Layering of dependencies

Dependencies point downward only. A feature may call the contracts of features in its own layer only if the arrow is listed in the table below.

```mermaid
flowchart TB
    subgraph L3[Orchestration and read side]
        VER[Verification]
        STD[Standings]
        PUB[PublicRanking]
        NTF[Notifications]
        RPT[Reporting]
        HLT[Health]
    end
    subgraph L2[Domain core]
        EVT[Events]
        SUB[Submissions]
        SCR[Scoring]
        JDG[Judging]
    end
    subgraph L1[Foundation]
        ACC[Accounts]
        EDN[Editions]
        DIR[Directory]
        SET[Settings]
        AUD[Audit]
    end
    L3 -->|contracts, DTOs, public Actions, events| L2
    L3 -->|contracts, DTOs, public Actions| L1
    L2 -->|contracts, DTOs, public Actions| L1
```

| Feature | May depend on (through contracts, DTOs, enums, events, public Actions) |
|---|---|
| Accounts, Settings, Audit, Directory | Nothing |
| Editions | Settings |
| Events | Accounts, Editions, Directory, Audit |
| Scoring | Events (round belongs to an event, by id only) |
| Submissions | Events, Accounts, Audit |
| Judging | Events, Scoring, Submissions (`SubmitResultAction` for the tabulated result), Accounts, Audit |
| Verification | Submissions, Events, Scoring (round pointer), Editions (release delay), Standings, Settings (SLA thresholds), Audit |
| Standings | Submissions (`OfficialResults`), Events (`PointsTableData`), Editions (`TieBreakRules`), Scoring (pure engine) |
| PublicRanking | Standings, Submissions (`ReleasableResults`), Editions, Settings, Audit |
| Notifications | Listens to events from every feature. Accounts (`RecipientsForRole`), Settings (feature flags) |
| Reporting | Reads many features, only through contracts |
| Health | Nothing in the domain. Reads framework state, and listens to `StandingsRecomputed` and `ReleaseCompleted` for the lag metrics |

Verification depends on Standings and Standings does not depend on Verification, so there is no cycle. Judging depends on Submissions to create the tabulated result version, and Submissions never depends on Judging.

## Rules

| ID | Rule |
|---|---|
| FEA-01 | A feature never imports another feature's `Models` namespace |
| FEA-02 | Eloquent relations never cross features. Code holds ids. Foreign keys across features are allowed in the database, because integrity belongs to the database |
| FEA-03 | Cross-feature reads return DTOs through query contracts, never models. Standings reads official results through `Submissions\Contracts\OfficialResults` |
| FEA-04 | Cross-feature writes go through the other feature's public Action, called inside the caller's `DB::transaction`. The called Action authorises, guards and records its own audit row |
| FEA-05 | Controllers, Filament classes and Vue code only translate input to an Action. No business rule lives in them |
| FEA-06 | Pure engines (`ComputeEventPoints`, `ComputeStandings`, judging tabulators) take plain data and return plain data. No database, clock or randomness |
| FEA-07 | Reporting and Standings are read-side features. They may read many features, only through contracts |
| FEA-08 | A feature's provider registers its policies, listeners, contract bindings, routes and Filament discovery. Migrations stay central. Providers are listed in `bootstrap/providers.php` |
| FEA-09 | Isolation is enforced by Pest `arch()` tests that fail the build. Deptrac 4.7.2 is the fallback if the arch tests prove too coarse (ADR-16) |
| FEA-10 | A feature that serves two panels keeps one `Filament/<Panel>` subfolder per panel |

## Multi-feature writes: "COA approves"

The rule set above has a consequence. `ApproveResultAction` (Verification) must change a result version (Submissions), the official-version pointer (Events), the standings (Standings) and write audit (Audit). It cannot touch those models, so it orchestrates public Actions inside one transaction (FEA-04, ARC-03):

| Step in `ApproveResultAction::execute` | Calls | Owner of the data |
|---|---|---|
| 1. Authorise the actor | `Gate::forUser($actor)->authorize(...)` | Verification policy |
| 2. Load and guard the version | `Submissions` query returning `ResultVersionData` | Submissions |
| 3. Move the version to Approved, set `release_at` from the release delay read through the Editions and Events contracts | `TransitionResultVersionAction`* (it enforces the state machine in [11-verification-and-audit.md](11-verification-and-audit.md)) | Submissions |
| 4. Point the event (final ranking) or the round at the new official version | `SetOfficialVersionAction`* (Events) or `SetOfficialRoundVersionAction`* (Scoring) | Events or Scoring |
| 5. Recompute standings | `RecomputeStandingsAction`* wrapping the pure `ComputeStandings` | Standings |
| 6. Append the decision | Verification's own model `verification_decisions` | Verification |
| 7. Write the audit row | `RecordAuditAction` | Audit |
| 8. Commit, then dispatch `ResultApproved` | `ShouldDispatchAfterCommit` | Verification event |

Laravel nests the callees' own transactions inside the caller's, so a failure at any step rolls back all of them. Each callee still authorises and guards on its own, so an Action is safe to call from any entry point.

## Domain events

| Event | Emitter | Typical listeners | Notification row in [13-notifications.md](13-notifications.md) |
|---|---|---|---|
| `ResultSubmitted` | Submissions | Notifications | Result submitted |
| `ResultOpenedForReview`* | Verification | Notifications | Result under review |
| `ResultApproved` | Verification | Notifications, PublicRanking (none until release) | Result approved |
| `ResultCorrected` | Verification | Notifications | Result corrected |
| `ResultRejected` | Verification | Notifications | Result rejected |
| `ResultReopened`*, `ResultLocked`* | Verification | Notifications | Staff feed only |
| `ForfeitReported`* | Submissions | Notifications | Forfeit reported |
| `JudgeRoundLocked`* | Judging | Notifications, Judging (tabulate when all locked) | Judge locked a round |
| `RoundTabulated` | Judging | Notifications | Round tabulated |
| `JudgeUnlocked`* | Judging | Notifications | Judge unlocked |
| `ScheduleChanged` | Events | Notifications | Schedule changed |
| `StandingsRecomputed`* | Standings | Health (lag metric) | none |
| `ReleaseCompleted`* | PublicRanking | Notifications | Public release done |
| `QueueAgeExceeded`* | Verification (scheduled check) | Notifications | Queue age over threshold |

All events implement `ShouldDispatchAfterCommit` (ARC-04).

## Enforcement with Pest architecture tests

Planned in [20-testing.md](20-testing.md). The shape of the rule, from the PRD:

```php
arch('scoring does not touch other feature models')
    ->expect('App\Features\Scoring')
    ->not->toUse([
        'App\Features\Submissions\Models',
        'App\Features\Judging\Models',
        'App\Features\Events\Models',
    ]);
```

One such test exists per feature against every other feature's `Models` namespace. Further architecture tests assert: Actions are `final`, end in `Action` and expose one public method `execute`; API controllers are invokable; Events implement `ShouldDispatchAfterCommit`; DTOs are `readonly`; pure engines use no `DB`, no `Date`, no `now()`, no random functions; Livewire and Filament classes do not import `Models` of features other than their own.
