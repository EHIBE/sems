# 05 Feature map and module boundaries

| Field | Value |
|---|---|
| Topic | The 16 features, what each owns, what each exposes, and what may call what |
| Answers | Which feature owns a table or rule. How features talk without sharing Eloquent models. How a multi-feature write such as "a tabulator approves" stays inside the rules. How isolation is enforced |
| Owns IDs | Rules `FEA-01` to `FEA-13` |
| Related | [04-architecture.md](04-architecture.md), [07-data-model.md](07-data-model.md), [11-verification-and-audit.md](11-verification-and-audit.md) |
| Status | Matches the code as of 2026-11-01. SEMS-73 as of 2026-12-01: Standings owns the day points engine `ComputeDayPoints` and the contract `DayPointsQuery` (D174 to D176); PublicRanking owns `curtain_schedules` and the scheduled hide and reads `DayPointsQuery` over the existing PublicRanking to Standings edge (D177); no new edge. Earlier: and the SEMS-19 edge PublicRanking to Directory as of 2026-11-03 (D52). Panel code in `app/Filament`, teams and generic panel names as of 2026-11-09 (SEMS-33, ADR-44, D54 to D56). Volunteer accounts and assignments served by the tabulator panel as of 2026-11-12 (SEMS-44, D63). Public schedule route `/schedule` and `CurrentEdition::publicCandidates` as of 2026-11-12 (SEMS-45, D64). Final deliberation and deductions in Standings, with `DeliberationQuery` and the Editions contract `DeliberationCloseGuard`, as of 2026-11-15 (SEMS-51, D79 to D86), with no new edge. Additions (special awards and daily rankings) in Standings as of 2026-11-18 (SEMS-52, D87 to D96), with no new edge. Super admin impersonation in Accounts, with the shared `ImpersonationContext` contract, the `EndFailedImpersonation` middleware and the `audit_log.impersonator_id` stamp, as of 2026-11-22 (SEMS-57, D108 to D110), with no new edge. The Telegram feature, read-side and an event listener, with the Events contract `PublicSchedule` and the Verification contract `PendingReviews`, as of 2026-11-25 (SEMS-60, D117 to D119), with no write edge. Match rounds and per-round volunteer assignment (SEMS-67, D133 to D139) as of 2026-11-28: Scoring owns `round_sides`, with the contracts `RoundSchedule` and `EventSpans` (Events) and `RoundResults` (Scoring), and no new edge. Generated brackets (SEMS-70, D148 to D156) as of 2026-11-30: the Scoring contracts `MatchResults` (rebound by Submissions) and `BracketView` (read by the Verification listener `SubmitBracketRanking`), and no new edge (`tests/Architecture/FeatureMap.php` unchanged). Three feature edges wait for JPG (OI-65). History in [30-change-log.md](30-change-log.md) sections L, O, R, W, AJ, AM and AP |

## Features

Each feature is a vertical slice with its own actions, models, API, enums, DTOs, events and provider. Its models carry the traits that build their Filament forms, tables and infolists, and the panel classes that use them live in `app/Filament` (ADR-44). The "Panels served" column uses the panel ids; the NDDU deployment labels them JPG (admin), SSG (organizer), COA (tabulator) and TVP (publication). All sixteen are built.

| Feature | Purpose | Owns tables | Panels served | API surface (`/api/v1`) |
|---|---|---|---|---|
| Accounts | Staff and volunteer identities, tokens, password rules, super admin impersonation (D108, D110) | `users`, `personal_access_tokens` | admin (staff users), tabulator (volunteer accounts, D63), all four (change password) | `auth/volunteer/login`, `auth/logout` (any token holder), `me`, `me/password` |
| Editions | Editions, tie-break rule list, overall scoring method and category weights (D51), rehearsal editions, the rehearsal reset | `editions`, `tie_break_rules`, `edition_category_weights` | organizer (editions, tie-break rules, overall scoring, edition switcher), admin (edition switcher). tabulator and publication have no switcher (OI-81) | none |
| Directory | Teams, categories, venues as data | `teams`, `categories`, `venues` | organizer | none |
| Events | Events, sessions, entries, points tables, volunteer assignments per round or whole event (D134), schedule changes | `events`, `event_sessions`, `event_session_entries` (SEMS-59, D116), `event_entries`, `points_table_rows`, `volunteer_assignments`, `schedule_changes` | organizer (events, session calendar), tabulator (read-only events with the volunteer assignments, D63, and the volunteer View page with the assigned rounds, D134), publication (read-only events). Public route `/schedule`, outside `/api/v1` (D64) | `volunteer/assignments` |
| Submissions | Result versions and entries, photos, forfeit reports, idempotency keys, version lifecycle | `result_versions`, `result_entries`, `attachments`, `forfeit_reports`, `idempotency_keys` | organizer (result monitor), publication (live feed, the publication landing page at `/publication/result-feed`), admin (dashboard widget). The result path (`Enums/ResultPathStep`, `app/Filament/Components/Labels/ResultPath`) is drawn on both | `volunteer/events/{event}`, `volunteer/events/{event}/results`, `volunteer/results`, `volunteer/results/{version}` (edit), result attachments, `volunteer/events/{event}/forfeit-reports`, `volunteer/forfeit-reports/{report}/attachments`, `attachments/{attachment}` |
| Verification | Tabulator claims, decisions, notes, lock and reopen | `verification_claims`, `verification_decisions` | tabulator (review queue, which is the tabulator landing page at `/tabulator/queue`, review page, event lifecycle), organizer and publication (tabulator activity, `tabulator-activity`) | none in MVP |
| Scoring | Rounds (format, schedule and match sides, D133), generated brackets and their placement (D148 to D154), and the pure points, ranking and bracket engines | `rounds`, `round_sides` (SEMS-67) | organizer (rounds and brackets) | none |
| Judging | Judges, PINs, setups, criteria, scores, locks, tabulations, unlock requests, paper-tally photos | `judges`, `judging_setups`, `criteria`, `judge_assignments`, `judge_scores`, `judge_round_locks`, `tabulations`, `judge_tally_photos`, `unlock_requests` | organizer (judging setup, progress, unlock requests), tabulator (progress, unlock requests), publication (progress), admin (judge reset tools) | `auth/judge/login`, `judge/assignments`, `judge/rounds/{round}`, `judge/rounds/{round}/scores`, `judge/rounds/{round}/lock`, `judge/rounds/{round}/my-scores` |
| Standings | Standings computation, tie decisions, the final deliberation and its deductions (D79), SSG deduction reports and their evidence photos (D167), additions to the team total (D87), per-day points read from the stored snapshots (D174, no table) | `standing_snapshots`, `tie_decisions`, `deliberations`, `deductions`, `deduction_reports`, `deduction_report_photos`, `additions` | tabulator (with tie decisions, recompute, the deliberation dashboard widget, the deduction report review, the tally toggles on the consolidation board and the Additions page), organizer (deduction reports, views) and publication (views) | none (the staff session route `staff/evidence-photos/{photo}` streams evidence photos, D171) |
| PublicRanking | Release of approved results, the public snapshot, the public page, the standings curtain (D101) and its end-of-day schedule (D177), the TV slideshow (D126) | `published_snapshots`, `standings_curtains`, `curtain_schedules`, `public_slides` | admin, organizer, publication (release status and upcoming releases dashboard widgets), organizer (the Public standings page: hide, edit and reveal, D141; the TV slideshow resource) | `public/standings` (fallback copy of the snapshot), `local` disk `slides/` (slide images). Routes `/`, `/board/standings.json` and `/slides/{file}` outside `/api/v1` |
| Notifications | Domain-event fan-out to Reverb and database channels, delivery log, channel authorisation | `notification_log`, `notifications` | All four panels (bell), admin (notification log) | `/broadcasting/auth` (framework route, not under `/api/v1`) |
| Audit | Append-only audit log | `audit_log` | tabulator and admin (viewer) | none |
| Reporting | Exports (SEMS-53). Certification (FR-RPT-005) is not built | `ExportReportAction` | tabulator, organizer, publication | none. Writes only `report.exported`, `report.throttled` and `auth.denied` audit rows |
| Settings | Typed settings, feature flags, privacy notice, branding (D58) | `settings` | organizer (privacy notice), admin (system settings), super admin (Branding page) | `privacy-notice`, `branding`. Route `/branding/{file}` outside `/api/v1` |
| Health | Operational cards, failed jobs, backups, scheduler heartbeat | none (cache keys only) | admin (health, failed jobs, backups) | `health` |
| Telegram | Staff alerts to one Telegram group per staff role and the read-only bot commands (SEMS-60, D117, D118). Read-side and an event listener. Events consumed: `NotificationPrepared` | none (settings keys and cache keys only) | admin (the "Telegram groups" section of System settings, owned by Settings) | `telegram/webhook` (Telegram only, secret header) |

Framework tables (`jobs`, `failed_jobs`, `cache`, `sessions`) belong to no feature. The column-level dictionary is in [07-data-model.md](07-data-model.md). The tables `notification_preferences` and `push_subscriptions` listed in TB-2 do not exist: preferences and push are Release 2 (OI-67).

The `FR-SET` requirements in [02-functional-requirements.md](02-functional-requirements.md) are spread across features and are not all the Settings feature. The edition name, the release delay and the tie-break list belong to Editions. The per-event delay override belongs to Events. Rehearsal editions and the rehearsal reset belong to Editions. The Settings feature owns only the `settings` table (feature flags and system thresholds such as the SLA minutes). The release-lag card that TB-2 placed under PublicRanking is a Health card.

## Shared kernel

`app/Shared` is not a feature. It holds what every feature needs and none owns, and it never imports a feature (ADR-33, D38).

| Namespace | Holds | Implemented or bound by |
|---|---|---|
| `Authorization` | `Role`, `ActorKind`, `ActorData`, `Actor`, `TokenBearer`, `PasswordChangeAware`, `ActivityAware`, `TokenAbilities`, `RequiresAbility`, `ImpersonationContext` (`impersonatorId(): ?int`, SEMS-57) | `Accounts\Models\User` and `Judging\Models\Judge` implement `Actor`. `User` also implements `ActivityAware` and `PasswordChangeAware`, which `EnsureUsableStaffAccount` reads. Accounts binds `ImpersonationContext` to `PluginImpersonationContext` in `AccountsFeatureProvider`. `ActorData` carries an optional `impersonatorId` (`impersonatedBy(?int)`), which `PanelActor` and `CurrentActor` attach (D110) |
| `Audit` | `AuditAction`, `AuditSubject`, `AuditEntryData`, `AuditRecorder` | Audit binds `AuditRecorder` to `RecordAuditAction`, which stores `impersonator_id` from the actor or, as a backstop, from the shared `ImpersonationContext`. Audit does not import Accounts (D109, D110) |
| `Settings` | `SettingKey`, `SettingType`, `SettingsReader`, `Branding` (the branding reader, D58), `BrandingLabel` | Settings binds `SettingsReader` to `DatabaseSettingsReader`. `Branding` reads through `SettingsReader` |
| `Media` | `PhotoStore`, `StoredPhoto` and its two exceptions | `AppServiceProvider` |
| `Rehearsal` | `RehearsalPurger`, `PurgeOrder` | Each feature with edition-scoped result data tags its purger (FEA-13) |
| `Core` | Problem+json types and renderer (`ProblemType`, `ProblemException`, `ProblemJsonRenderer`, `ProvidesProblem`, `ProblemDetails`), `ImmutableRecordException`, `RecordInUseException`, `PasswordChangeRequiredException` | `bootstrap/app.php` registers the renderer for `api/*` |
| `Http` | `ApiRouteGroup`, `RateLimiters`, `PwaShellController` (the `/volunteer` and `/judge` shell routes in `routes/web.php`), `AssignRequestId`, `SecurityHeaders`, `EnsurePasswordChanged`, `EnsureUsableStaffAccount`, `EndFailedImpersonation` (SEMS-57) | `AppServiceProvider` and `bootstrap/app.php`. `EndFailedImpersonation` is on the plugin's leave route (`config/filament-impersonate.php` `leave_middleware`, D110). `EnsureUsableStaffAccount` is on `/broadcasting/auth` (through `withBroadcasting`) and on `GET /staff/attachments/{attachment}` (the Submissions provider) |
| `Support` | `Clock`, `SystemClock`, `ScenarioClock` | `AppServiceProvider` |

The kernel has no `Filament` namespace since SEMS-33. `StaffPanel`, `PanelAccent` and `PanelNavigationGroup` moved to `app/Filament/Components/Panel` with the rest of the panel code (ADR-44, [04-architecture.md](04-architecture.md)).

## Public contracts

What other features may import. Everything else in a feature is private to it.

| Feature | Exposes |
|---|---|
| Accounts | Contracts `ActorLookup`, `RecipientsForRole`, `VolunteerList` and their DTOs. `Role` and `ActorData` live in the shared kernel. `CreateStaffUserAction` and `CreateVolunteerAction` are called by the seeders and `sems:staff:create`, not by another feature. Impersonation (SEMS-57, D110): `UserPolicy::impersonateAny` and `UserPolicy::impersonate` behind `User::canImpersonate()` and `User::canBeImpersonated()`, `StartImpersonationAction` (ability `accounts.impersonate`) called only by the admin panel's "View as" row action, `Support\ImpersonationSession` (listens to the plugin's `EnterImpersonation` and `LeaveImpersonation` and to `CurrentDeviceLogout`), and the `ImpersonationContext` binding. No other feature calls them |
| Editions | Contracts `CurrentEdition` (`resolve()` returns the selected edition of an admin or organizer user, else the active real edition, else the only open rehearsal edition while `flags.rehearsal_visible` is on, D45. `activeReal()` is real-only. `publicCandidates()` returns the active real edition alone, else the closed real editions newest first, never a rehearsal edition, D64), `TieBreakRules`, `TieBreakParameterOptions` (implemented by Events), `OverallScoring`, `EditionScoringFacts` (implemented by Events), `StandingsRefresh` (implemented by Standings), `EditionCloseGuard` (null default `NoUnpublishedResults`, rebound by Verification) and `DeliberationCloseGuard` (null default `NoDeliberation`, rebound by Standings, D83). DTOs `EditionData` (includes the release delay), `TieBreakRuleData`, `OverallScoringData`, `CategoryWeightData`. Enums `EditionKind`, `EditionStatus`, `TieRuleType`, `OverallScoringMethod` |
| Directory | Contracts `TeamList`, `CategoryList`, `VenueList` and `DirectoryChangeFollowUp` (null default `NoDirectoryFollowUp`, rebound by PublicRanking, D52). DTOs `TeamData`, `CategoryData`, `VenueData` |
| Events | Contracts `EventCatalog` (with the batch reads `entriesForEvents`, `sessionsForEvents` and `pointsTablesForEvents`, D61), `EventsForVolunteer`, `EventAvailability`, `EventResultGuard` (implemented by Submissions), `PublicSchedule` (`forPublicEdition()`, implemented by `PublicScheduleQuery`, the same read as `/schedule`, SEMS-60), `EventSpans` (`forEvents`, the derived day span of each event, implemented by `EloquentEventSpans`, D137), `RoundSchedule` (`forEvents`, `findMany` and `spans`: the time, venue, day and resolved sides of rounds, null default `NoRoundSchedule`, rebound by Scoring with `EloquentRoundSchedule`, SEMS-67). DTOs `EventData` (includes the release delay override and the rehearsal flag), `EntryData`, `SessionData`, `PointsTableData`, `PublicScheduleData`, `PublicSessionData` (the `/schedule` page's read, and since SEMS-60 the Telegram schedule commands through `PublicSchedule`). Actions `SetOfficialVersionAction`, `MarkEventLockedAction`. Events `ScheduleChanged`, `JudgedEventSaved` |
| Submissions | Contracts `ResultVersions` (`findForUpdate` reads a version under the row lock, for the Verification Actions; the batch reads `findMany` and `latestPerScopeForEvents`, D61), `OfficialResults`, `ReleasableResults`, `PendingForfeitReports`, `VersionAttachments`, `RejectionReasons` (implemented by Verification). DTOs `ResultVersionData`, `ResultEntryData`, `TransitionData`. Actions `SubmitResultAction`, `TransitionResultVersionAction`, `CreateRevisionAction`, `ResolveForfeitReportAction`, `MarkVersionsPublishedAction`. Events `ResultSubmitted`, `ForfeitReported`, `LateEvidenceAttached`. Implements the Scoring contract `MatchResults` (`EloquentMatchResults`, SEMS-70) |
| Verification | Contract `PendingReviews` (`rows(ReviewQueueFilter)`, implemented by `ReviewQueue`, oldest waiting result first, SEMS-60) with the DTOs `ReviewQueueFilter` and `ReviewQueueRowData`. Implements `RejectionReasons` and `EditionCloseGuard` (`UnpublishedApprovedResults`, which counts the official final rankings with no `published_at`). Events `ResultOpenedForReview`, `ResultApproved`, `ResultCorrected`, `ResultRejected`, `ResultReopened`, `ResultLocked`, `QueueAgeExceeded`. Its Actions are called by the tabulator panel pages, its commands and its listener only. No other feature calls them. Since SEMS-70 the queued listener `SubmitBracketRanking` on `ResultApproved` reads the Scoring contract `BracketView` and calls `SubmitResultAction` as the system actor to submit the final ranking of a generated event (D152), within the existing edges. Since SEMS-71: the pure engine `ComputePageantRanking`, `PageantScores` (official and live segment scores of a pageant), the queued listener `SubmitPageantRanking` on `ResultApproved`, and the `OfficialPointer` guard `PageantCrownApprovedException` (D160, D161). Events adds `SaveSegmentsAction` and `CopyVolunteersToSegmentsAction`, Judging adds `CopyJudgesToSegmentsAction`, Accounts adds the `CredentialVault` contract with `ShowPasswordAction`, Judging `ShowJudgePinAction`; no new feature edge |
| Scoring | Contracts `RoundCatalog` (with the batch read `forEvents`, D61) and `RoundResults` (`outcomes` and `withResults`: the match outcome of official versions and which rounds have a result, null default `NoRoundResults`, rebound by Submissions with `EloquentRoundResults`, SEMS-67). Implements the Events contract `RoundSchedule`. DTOs `RoundData`, `RoundSideData`, `ResolvedSideData`, `MatchOutcomeData`. Enums `RoundFormat`, `SideOutcome`. Side resolution lives once in `Support\SideResolver` and `Support\RoundSides` (D133). Action `SetOfficialRoundVersionAction`. Pure engines `ComputeEventPoints` and `ValidateRanking` in `Actions/Engines`. Since SEMS-70: contracts `MatchResults` (`forVersions`: the ranks and scores of official match versions, null default `NoMatchResults`, rebound by Submissions with `EloquentMatchResults`), `BracketView` (`forEvent` and `preview`, each with optional what if picks, implemented by `EloquentBracketView`) and `BracketPlanner`. DTOs `BracketViewData`, `BracketMatchViewData`, `BracketSideViewData`, `BracketTeamViewData`, `LeagueRowData`, `GenerateBracketData`, `SwapBracketTeamsData`. Enums `BracketSide`, `MatchState`, `TeamStanding`. Actions `GenerateBracketAction` and `SwapBracketTeamsAction`. Pure engines `PlanRoundRobin`, `PlanSingleElimination`, `PlanDoubleElimination`, `ResolveBracket`, `DeriveBracketPlacings` and `ComputeLeagueTable`. `Support\SkippedRounds` finds a Grand Final Reset that is not needed |
| Judging | Contract `JudgeSeats`. Events `JudgeRoundLocked`, `RoundTabulated`, `JudgeUnlocked`, `TabulationBlocked`. Tabulation runs as the system actor through `RoundTabulator`, not through a listener: inside `LockRoundAction` when the last active judge locks, inside `EnterJudgeScoresForAbsentJudgeAction`, and again from `SaveJudgingSetupAction` when the organizer sets an implemented method |
| Standings | Contracts `StandingsQuery` and `DeliberationQuery` (`forEdition` returns `DeliberationData` with the active deductions). Implements `DeliberationCloseGuard` (`EloquentDeliberationCloseGuard`). DTO `StandingsData`. Action `RecomputeStandingsAction`. The deliberation Actions (`StartDeliberationAction`, `RecordDeductionAction`, `RemoveDeductionAction`, `FinalizeDeliberationAction`) and the addition Actions (`RecordAdditionAction`, `RecordAdditionRankingAction`, `RemoveAdditionAction`, ability `standings.award`) are called by the tabulator panel only. Shared addition checks live in `AdditionRules`, beside `DeliberationRules`, and reuse its edition, reason and official standings checks. Since SEMS-69 the award Actions (`SaveAwardAction`, `DeleteAwardAction`, ability `standings.manage_awards`, called by the organizer Awards resource) and the award winner Actions (`AssignAwardWinnerAction`, `RemoveAwardWinnerAction`, ability `standings.assign_award_winner`, called by the tabulator consolidation board) use `AwardRules`; a winner with points is recorded through `RecordAdditionAction` and removed through `RemoveAdditionAction`, so the engine is unchanged. `DeliberationQuery::finalizedAwardees` returns `AwardeeData` for PublicRanking, over the existing edge. Pure engines `ComputeStandings` and `ComputeOverallScores` (D51). Contract `DayPointsQuery` (`EloquentDayPointsQuery`, SEMS-73) with the pure engine `ComputeDayPoints`, the DTOs `DayPointsInput`, `DayPointsData`, `DayPointsRowData`, `DayOptionData` and the enum `DayStatus`; it reads the stored Official and Projected snapshots, `EventCatalog` and `EventSpans` (D174, D175). Event `StandingsRecomputed` |
| PublicRanking | Event `ReleaseCompleted`, the snapshot file and its two read routes. Implements `DirectoryChangeFollowUp` (`RefreshAfterDirectoryChange`). Pure engines `SnapshotBuilder` and `RefreshDirectoryIdentity` (D52). `ReleaseDueAction` is called only by `sems:release-due`. `RepublishSnapshotAction` is called only by the Directory follow-up (D52). `HideStandingsOnScheduleAction` is called only by `sems:release-due` and reads Standings `DayPointsQuery`; `SaveCurtainScheduleAction` is called by the organizer Public standings page (SEMS-73, D177) |
| Notifications | Nothing is called by another feature. It listens to the events in the domain events table and authorises the private channels (`routes/channels.php`) |
| Audit | Bound as the shared `AuditRecorder` through `RecordAuditAction`. No feature imports Audit. It reads the impersonator through the shared `ImpersonationContext` only, so impersonation adds no feature edge (D110) |
| Reporting | None. Panels call `ExportReportAction` with an `ExportReportData` DTO (D69) |
| Settings | Bound as the shared `SettingsReader` through `DatabaseSettingsReader`. No feature imports Settings |
| Health | Event `AdminAlertRaised`. Admin panel pages and the `health` route only |
| Telegram | None. It listens to `NotificationPrepared` and answers the webhook and its console commands |

## Layering of dependencies

Dependencies point downward only. A feature may use the public namespaces (`Actions`, `Contracts`, `DTOs`, `Enums`, `Events`, `Exceptions`) of the features listed for it in the table below, and never the internal ones (`Api`, `Listeners`, `Models`, `Policies`, `Providers`) of any feature. The list is `tests/Architecture/FeatureMap.php`, and a test per feature fails the build on any other import (FEA-11).

```mermaid
flowchart TB
    SHR[Shared kernel: actors, audit, settings, clock, problem+json]
    subgraph L3[Orchestration and read side]
        VER[Verification]
        STD[Standings]
        PUB[PublicRanking]
        NTF[Notifications]
        RPT[Reporting]
        HLT[Health]
        TLG[Telegram]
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
    L1 -->|actor, audit, settings and clock types| SHR
    L2 -->|actor, audit, settings and clock types| SHR
    L3 -->|actor, audit, settings and clock types| SHR
```

| Feature | Allowed by `FeatureMap.php` (through contracts, DTOs, enums, events, public Actions) | Imported today (`use` statements outside tests, re-checked 2026-11-01) |
|---|---|---|
| Settings, Audit, Directory | Nothing | Nothing |
| Accounts | Directory. Added in TB-11 and approved (D39) | None since SEMS-67: the volunteer team and the profile `team` were dropped (D140), so the edge is unused |
| Editions | Settings | Nothing. The shared `SettingsReader` is used |
| Events | Accounts, Editions, Directory, Audit | Accounts, Editions, Directory |
| Scoring | Events (a round belongs to an event, by id only) | Events |
| Submissions | Events, Accounts, Audit. Scoring was added in TB-11 and approved (D39): the `ValidateRanking` engine and `RoundCatalog` | Events, Accounts, Scoring |
| Judging | Events, Scoring, Submissions (`SubmitResultAction` for the tabulated result), Accounts, Audit | Events, Scoring, Submissions, Accounts |
| Verification | Submissions, Events, Scoring (round pointer), Editions (release delay, and the `EditionCloseGuard` contract it rebinds), Standings, Settings, Audit. **Accounts was added in TB-11 by the build, to confirm (OI-65)**: `ActorLookup` for names in the queue and review | Submissions, Events, Scoring, Editions, Standings, Accounts |
| Standings | Submissions (`OfficialResults`), Events (`PointsTableData`), Editions (`TieBreakRules`, `OverallScoring`, implements `StandingsRefresh` and `DeliberationCloseGuard`), Scoring (pure engine) | The same four |
| PublicRanking | Standings, Submissions (`ReleasableResults`, `MarkVersionsPublishedAction`), Editions, Settings, Audit. Directory added in SEMS-19 and approved (D52): `TeamList`, `CategoryList`, implements `DirectoryChangeFollowUp` | Standings, Submissions, Editions, Directory |
| Notifications | Accounts (`RecipientsForRole`, `ActorLookup`), Settings. **Editions, Events and Judging were added in TB-11 by the build, to confirm (OI-65)**: the rehearsal flag, event names and assignments, and `JudgeSeats` for the judge channel. It may import the `Events` namespace of every feature, because it listens to them | Accounts, Editions, Events, Judging, and the events of Health, PublicRanking, Submissions and Verification |
| Reporting | Public namespaces of every feature, never internal ones. As built it reads only `Editions` (`CurrentEdition`, `EditionData`) and the shared kernel | Built in SEMS-53. `tests/Architecture/FeatureMap.php` lists `Reporting => [Editions]` (D69) |
| Health | **Submissions and Editions were added in TB-11 by the build, to confirm (OI-65)**: `ReleasableResults` for the release lag and `CurrentEdition`. It may import the `Events` namespace of every feature, and listens to `StandingsRecomputed` and `ReleaseCompleted` | Editions, Submissions, and the events of PublicRanking and Standings |
| Telegram | Read-side and an event listener, like Reporting: public namespaces of every feature, never internal ones. `tests/Architecture/FeatureMap.php` lists `Telegram => []` and puts it in `READ_SIDE` and `EVENT_LISTENERS` (SEMS-60). It calls no other feature's write Action | Events (`PublicSchedule`, `EventCatalog`), PublicRanking (`ShowPublishedSnapshotAction`), Submissions (`ResultVersions`, `VersionState`), Verification (`PendingReviews`), Notifications (`NotificationPrepared`, its DTOs and enums, and the helpers `ChannelPolicy`, `DeliveryAttempt` and `DisplayTime` from its `Support` namespace, drift 60) |

The list is a ceiling, not a record of use. Audit and Settings appear in several lists and nobody imports them, because their contracts moved to the shared kernel (ADR-33). They can be removed from the map without a code change.

Verification depends on Standings and Standings does not depend on Verification, so there is no cycle. Judging depends on Submissions to create the tabulated result version, and Submissions never depends on Judging. Where a lower feature must ask a question that only a higher feature can answer, it declares the contract with a null default and the higher feature rebinds it (FEA-12): Events asks Submissions whether an event has results (`EventResultGuard`), Submissions asks Verification for rejection reasons (`RejectionReasons`), Editions asks Verification how many approved final rankings still wait for release before it closes an edition (`EditionCloseGuard`, D46), Editions asks Standings whether a final deliberation is in progress before it closes an edition (`DeliberationCloseGuard`, D83), Editions asks Standings to recompute after an overall scoring or tie-break save (`StandingsRefresh`, SEMS-18, no null default: only Standings binds it), Directory asks PublicRanking to refresh standings and the public snapshot after a department or category change (`DirectoryChangeFollowUp`, D52), Events asks Scoring for the schedule and sides of rounds (`RoundSchedule`, SEMS-67), and Scoring asks Submissions for the outcome of official round results (`RoundResults`, SEMS-67).

## Rules

| ID | Rule |
|---|---|
| FEA-01 | A feature never imports another feature's `Models` namespace |
| FEA-02 | Eloquent relations never cross features. Code holds ids. Foreign keys across features are allowed in the database, because integrity belongs to the database |
| FEA-03 | Cross-feature reads return DTOs through query contracts, never models. Standings reads official results through `Submissions\Contracts\OfficialResults` |
| FEA-04 | Cross-feature writes go through the other feature's public Action, called inside the caller's `DB::transaction`. The called Action authorises, guards and records its own audit row |
| FEA-05 | Controllers, Filament classes and Vue code only translate input to an Action. No business rule lives in them |
| FEA-06 | Pure engines (seven as built: `ComputeEventPoints`, `ValidateRanking`, `ComputeStandings`, `ComputeOverallScores`, `TabulateAverage`, `SnapshotBuilder`, `RefreshDirectoryIdentity`) take plain data and return plain data. No database, clock or randomness |
| FEA-07 | Reporting, Standings and Telegram (SEMS-60) are read-side features. They may read many features, only through contracts |
| FEA-08 | A feature's provider registers its policies, listeners, contract bindings and routes. Panel discovery is in `app/Providers/Filament/FeaturePanelProvider` (ADR-44). Migrations stay central. Providers are listed in `bootstrap/providers.php` |
| FEA-09 | Isolation is enforced by Pest `arch()` tests that fail the build (`tests/Architecture/FeatureIsolationTest.php`). Deptrac 4.7.2 is the fallback if the arch tests prove too coarse (ADR-16). It was not needed in TB-11 |
| FEA-10 | Panel code lives in `app/Filament/<Panel>` and `app/Filament/Components`, never in a feature (ADR-44, D54, replaces the TB-11 rule of one `Filament/<Panel>` subfolder per feature). A feature reaches `App\Filament` only from its `Models/Traits`, and `App\Filament` writes only through Actions (`tests/Architecture/FilamentLayoutTest.php`) |
| FEA-11 | The allowed cross-feature dependencies are the map in `tests/Architecture/FeatureMap.php`. Internal namespaces (`Api`, `Listeners`, `Models`, `Policies`, `Providers`) of another feature are never imported (`Filament` left the list in SEMS-33). Public namespaces (`Actions`, `Contracts`, `DTOs`, `Enums`, `Events`, `Exceptions`) are imported only from the features the map lists, except that Notifications and Health may import the `Events` of any feature. A new edge is a change to the map and a decision (D39). As built the map classifies only those twelve namespaces: `Support`, `Console`, `Jobs` and `Broadcasting` are in neither list, so the test does not check them, and Judging (`TabulateRoundAction`, `OfficialResultGuard`) and Verification (`LockReadiness`) import `App\Features\Scoring\Support\RoundScope` without failing it. Since SEMS-70 Submissions (`ShowVolunteerEventAction`, `SubmissionPreconditions`) and Verification (`LockReadiness`) also import `App\Features\Scoring\Support\SkippedRounds`. Ten allowed edges are unused: Accounts to Directory since D140, and Events, Submissions, Judging, Verification and PublicRanking to Audit, and Editions, Verification, PublicRanking and Notifications to Settings, because both features are reached through the shared `AuditRecorder` and `SettingsReader`. The fix is OI-143 |
| FEA-12 | Contract inversion. A lower feature that needs a fact only a higher feature knows declares a contract in its `Contracts` folder and binds a null default (`NoEventResults`, `NoRejectionReasons`, `NoUnpublishedResults`, `NoDeliberation`, `NoDirectoryFollowUp`). The higher feature rebinds it in its provider (`EloquentEventResultGuard`, `EloquentRejectionReasons`, `UnpublishedApprovedResults`, `EloquentDeliberationCloseGuard`, `RefreshAfterDirectoryChange`). The arrow stays downward. The contracts of this kind are `EventResultGuard` (Events, rebound by Submissions), `RejectionReasons` (Submissions, rebound by Verification), `EditionCloseGuard` (Editions, rebound by Verification), `DeliberationCloseGuard` (Editions, rebound by Standings, D83), `DirectoryChangeFollowUp` (Directory, rebound by PublicRanking, D52), `RoundSchedule` (Events, null default `NoRoundSchedule`, rebound by Scoring, SEMS-67), `RoundResults` (Scoring, null default `NoRoundResults`, rebound by Submissions, SEMS-67) and `MatchResults` (Scoring, null default `NoMatchResults`, rebound by Submissions, SEMS-70). `StandingsRefresh` (Editions, SEMS-18) points the same way but has no null default: only Standings binds it (`RecomputeAfterScoringChange`) |
| FEA-13 | Data that only a rehearsal edition may lose is deleted through the container tag `RehearsalPurger`. Each feature with edition-scoped result data implements a purger, tags it in its provider and orders it with `#[PurgeOrder]`. `Editions\ResetRehearsalEditionAction` receives the tagged purgers and imports no other feature (ADR-35, D40). A purger deletes its rows inside the one transaction and its photo files only after that transaction commits, through `Connection::afterCommit` (`PurgeResultsAction`, `PurgeJudgingAction`), so a purger that fails rolls the rows back and leaves the files (OI-80 is closed) |

## Multi-feature writes: "a tabulator approves"

The rule set above has a consequence. `ApproveResultAction` (Verification) must change a result version (Submissions), the official-version pointer (Events or Scoring), the standings (Standings) and write audit. It cannot touch those models, so it orchestrates public Actions inside one transaction (FEA-04, ARC-03):

| Step in `ApproveResultAction::execute` | Calls | Owner of the data |
|---|---|---|
| 1. Authorise the actor, and audit a denial | `VerificationAuthorizer`, which uses `Gate::forUser($actor)` | Verification policy |
| 2. Load the version under its row lock, and its event | `Subjects::lockedVersion`, which reads through `ResultVersions::findForUpdate` (`SELECT ... FOR UPDATE`), and `Subjects::event`, which reads `EventCatalog`. Both return DTOs (ADR-42) | Submissions, Events |
| 3. Guard the state, the expected version number, the claim and the photo count, under that lock | `ConcurrencyGuard`, `Claims` (`findForUpdate` locks the claim row), `PhotoGuard` | Verification |
| 4. Compute `release_at` from the event's delay override, else the edition's delay, added to the clock | `ReleaseAt`, which reads `CurrentEdition` | Editions, Events |
| 5. Move the version to Approved and set `approved_at` and `release_at`. The Action writes the `result.approved` audit row | `TransitionResultVersionAction` (it enforces the state machine in [11-verification-and-audit.md](11-verification-and-audit.md)) | Submissions |
| 6. Point the event (final ranking) or the round at the new official version | `SetOfficialVersionAction` (Events) or `SetOfficialRoundVersionAction` (Scoring). Each writes its own audit row | Events or Scoring |
| 7. Recompute standings, for a final ranking only | `RecomputeStandingsAction` wrapping the pure `ComputeStandings`. It writes `standings.recomputed` | Standings |
| 8. Append the decision | Verification's own model `verification_decisions` | Verification |
| 9. Commit, then dispatch `ResultApproved` | `ShouldDispatchAfterCommit` | Verification event |

Approving a reopened revision follows the same shape with `ApproveRevision`, and supersedes the previous official version. Laravel nests the callees' own transactions inside the caller's, so a failure at any step rolls back all of them. Each callee still authorises and guards on its own, so an Action is safe to call from any entry point.

## Domain events

| Event | Emitter | Listeners | Notification row in [13-notifications.md](13-notifications.md) |
|---|---|---|---|
| `ResultSubmitted` | Submissions | Notifications. Verification (`ReleaseClaimOnSupersede`) | Result submitted |
| `ResultOpenedForReview` | Verification | Notifications | Result under review |
| `ResultApproved` | Verification | Notifications | Result approved |
| `ResultCorrected` | Verification | Notifications | Result corrected |
| `ResultRejected` | Verification | Notifications | Result rejected |
| `ResultReopened`, `ResultLocked` | Verification | Notifications | Staff feed only |
| `ForfeitReported` | Submissions | Notifications | Forfeit reported |
| `LateEvidenceAttached` | Submissions | Notifications | Late evidence attached |
| `JudgeRoundLocked` | Judging | Notifications | Judge locked a round |
| `RoundTabulated` | Judging | Notifications | Round tabulated |
| `TabulationBlocked` | Judging | Notifications | Tabulation blocked |
| `JudgeUnlocked` | Judging | Notifications | Judge unlocked |
| `JudgedEventSaved` | Events | Judging (`CreateJudgingSetupForEvent`) | none |
| `ScheduleChanged` | Events | Notifications | Schedule changed |
| `StandingsRecomputed` | Standings | Health (`RecordStandingsRecomputed`, lag metric) | none |
| `ReleaseCompleted` | PublicRanking, only when a run released at least one version | Notifications. Health (`RecordReleaseCompleted`) | Public release done |
| `QueueAgeExceeded` | Verification (scheduled `sems:verification:check-queue-age`) | Notifications | Queue age over threshold |
| `AdminAlertRaised` | Health (`sems:health:check`), five kinds: release lag, failed jobs, scheduler stale, late backup, low disk space | Notifications | System alert |

All events implement `ShouldDispatchAfterCommit` (ARC-04). Notifications turns each of the 17 events it listens to into `NotificationPrepared` plans, and two listeners store the database notifications and broadcast the realtime ones (ADR-37). `StandingsRecomputed` and `JudgedEventSaved` are not notified.

## Enforcement with Pest architecture tests

Written in TB-11 under `tests/Architecture` ([20-testing.md](20-testing.md)). The isolation test is generated from the map, one per feature:

```php
foreach (FeatureMap::features() as $feature) {
    arch("{$feature} only depends on the features the map allows")
        ->expect('App\\Features\\'.$feature)
        ->not->toUse(FeatureMap::forbiddenNamespaces($feature));
}

arch('shared code never depends on a feature')
    ->expect('App\\Shared')
    ->not->toUse('App\\Features');
```

`StructureTest` asserts: Actions are `final`, end in `Action` and expose one public method `execute`; engines under `Actions/Engines` are `final` with one public `execute`; API controllers are `final` and invokable; Events implement `ShouldDispatchAfterCommit`; Listeners implement `ShouldQueue`; DTOs are `final` and `readonly`; every concrete class in a feature or in `app/Shared` is `final`; every `Providers` class is listed in `bootstrap/providers.php`; and the horizontal folders `app/Models`, `app/Http/Controllers`, `app/Services`, `app/Repositories`, `app/Actions`, `app/Jobs` and `app/Policies` hold no PHP (`app/Filament` left the list in SEMS-33, ADR-44); and no test file sits in a folder a panel discovers. `HygieneTest` asserts: no debug helpers, `env()` only in config, `declare(strict_types=1)` under `app`, and pure engines use no facade, database, clock, `Str`, Carbon, time or random function, `app()` or `config()`. The access matrix (`tests/AccessMatrix`) fails the build when a `#[RequiresAbility]` class or an authenticated API route is missing from `AccessMatrix.php`.

The TB-2 plan had a separate test that Livewire and Filament classes import no `Models` of other features. Since SEMS-33 panel code is outside the features, in `app/Filament`, and reads feature models through their traits; `FilamentLayoutTest` keeps it from writing except through Actions (ADR-44).
