## Judging (FR-JDG)

Table: Traceability for FR-JDG {id=fr-jdg widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-JDG-001 | SSG marks an event judged; its setup is created | M | SDD 10 | `Events/Actions/SaveEventAction`, `Judging/Listeners/CreateJudgingSetupForEvent` | CreateJudgingSetupForEventTest, SaveEventActionTest | Built and tested |
| FR-JDG-002 | Judge records, a random 6-digit PIN per event shown once, a printable PIN card | M | SDD 5; SDD 9 | `Judging/Actions/AssignJudgeAction`, `Judging/Support/PinIssuer`, `Judging/Filament/Support/PinCard` | JudgeAssignmentActionsTest, JudgesRelationManagerTest | Built and tested |
| FR-JDG-003 | Criteria with weights totalling 100 and one scale per event | M | SDD 5; SDD 14 | `Judging/Actions/SaveJudgingSetupAction` | SaveJudgingSetupActionTest | Built and tested |
| FR-JDG-004 | Combine method per event; tabulation refused while unset | M, R2 | SDD 12 | `Judging/Enums/JudgeMethod`, `Judging/Actions/Engines/TabulateAverage` | TabulateRoundActionTest, TabulateAverageTest | Open decision |
| FR-JDG-005 | Judge logs in with handle and PIN | M | SDD 7; SDD 9 | `Judging/Actions/LoginJudgeAction`, `judge/features/auth/LoginView.vue` | JudgeLoginApiTest, auth.view.test (judge) | Built and tested |
| FR-JDG-006 | A judge sees only assigned events and own scores | M | SDD 7; ICD | `Judging/Actions/ListJudgeAssignmentsAction`, `Judging/Api/Middleware/EnsureJudgeToken` | JudgeTokenScopingApiTest, JudgeRoundsApiTest | Built and tested |
| FR-JDG-007 | Entry list per round in the order of performance SSG sets | M | SDD 7; SDD 9 | `Judging/Actions/ShowJudgeRoundAction`, `Scoring/Actions/SaveRoundAction` | JudgeRoundsApiTest, rounds.view.test (judge) | Built and tested |
| FR-JDG-008 | Score per criterion with range check and a running weighted total | M | SDD 9; SDD 12 | `Judging/Support/ScoreValidator`, `judge/features/scoring/weighted.ts` | SaveJudgeScoresActionTest, weighted.test (judge) | Built and tested |
| FR-JDG-009 | Drafts save on the device and to the server when online | M | SDD 13 | `judge/features/scoring/drafts.ts`, `Judging/Actions/SaveJudgeScoresAction` | scoring.flow.test (judge), SaveJudgeScoresActionTest | Built and tested |
| FR-JDG-010 | Review, then Lock and submit; no edit after lock | M | SDD 11; SDD 9 | `Judging/Actions/LockRoundAction`, `judge/features/rounds/lockFlow.ts` | LockRoundActionTest, lock.flow.test (judge) | Built and tested |
| FR-JDG-011 | Only COA unlocks, with reason and audit; SSG files a request | M | SDD 11; SDD 10 | `Judging/Actions/UnlockJudgeRoundAction`, `RequestUnlockAction` | UnlockJudgeRoundActionTest, UnlockRequestActionsTest | Built and tested |
| FR-JDG-012 | All judges locked: tabulate and queue for COA | M | SDD 10; SDD 12 | `Judging/Support/RoundTabulator`, `Judging/Actions/TabulateRoundAction` | TabulateRoundActionTest, LockRoundActionTest | Built and tested |
| FR-JDG-013 | "3 of 5 locked" visible to SSG, COA, TVP, never to judges | M | SDD 9 | `Judging/Support/ProgressBoard`, `Judging/Filament/Coa/Pages/JudgingProgressPage` | JudgingProgressPagesTest, JudgeResourcesTest | Built and tested |
| FR-JDG-014 | No judge ever reads another judge's scores | M | SDD 7; ICD | `Judging/Api/Resources/JudgeScoresResource`, `Judging/Actions/ShowJudgeScoresAction` | JudgeResourcesTest, blind.test (judge) | Built and tested |
| FR-JDG-015 | Per-judge scores visible to SSG, COA, TVP by handle | M | SDD 9 | `Judging/Support/ProgressBoard` | JudgingProgressPagesTest | Open decision |
| FR-JDG-016 | COA enters an absent judge's scores from the paper tally | M | SDD 10; SDD 14 | `Judging/Actions/EnterJudgeScoresForAbsentJudgeAction` | EnterJudgeScoresForAbsentJudgeActionTest | Built and tested |
| FR-JDG-017 | Offline queue for judges | M | SDD 13 | `judge/features/outbox/transport.ts`, `pkg/offline-queue/sync-engine.ts` | transport.test (judge), lock.flow.test (judge) | Built not yet verified on real hardware |
| FR-JDG-018 | A judged tie shows "Tied" and follows the event tie policy | M | SDD 12 | `Judging/Actions/Engines/TabulateAverage`, `Scoring/Actions/Engines/ComputeEventPoints` | TabulateRoundActionTest, TabulateAverageTest | Built and tested |
| FR-JDG-019 | Multi-stage contests with stage weights and top-N cuts | R2 | SDD 12 | None | None | Not built (Release 2 or Stretch) |
| FR-JDG-020 | Judge token ends at event end plus 6 hours | M | SDD 7; SDD 14 | `Judging/Support/TokenExpiry` | LoginJudgeTokenLifetimeTest, LoginJudgeActionTest | Built and tested |
| FR-JDG-021 | Conflict marker hides a department's entry from a judge | S | SDD 5 | None | None | Not built (Release 2 or Stretch) |

Notes:

- FR-JDG-002: the PIN card is the modal printed with the browser's print command. It has no designed layout, PDF or batch print (OI-68, SSG).
- FR-JDG-004: only `average` is implemented. `trimmed_mean` and `rank_sum` are listed and refused. Not decided yet (OI-01, SSG). A new setup starts as "not set" and tabulation waits for SSG to choose.
- FR-JDG-012: a judged event's only judged round yields the final ranking. A judged event with several judged rounds yields round results unless the `last_round_only` rule picks the last one.
- FR-JDG-015: COA sees the handle beside each score. Whether COA should see it, or have it masked, is not decided yet (OI-20, COA).
- FR-JDG-017: the judge outbox is tested in Vitest, never on a phone (OI-71, JPG). A judge whose event ended more than six hours ago cannot sign in, which limits rehearsals (OI-97).
- FR-JDG-018: a tie-breaking round is an ordinary round that SSG adds (`SaveRoundActionTest`).

## COA verification (FR-VER)

Table: Traceability for FR-VER {id=fr-ver widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-VER-001 | Queue oldest first with an age colour | M | SDD 9 | `Verification/Models/Queries/ReviewQueue`, `Verification/Support/QueueAge` | ReviewQueueTest, QueueAgeTest | Open decision |
| FR-VER-002 | Filters by category, event, status, volunteer | M | SDD 9 | `Verification/Filament/Support/QueueFilters` | ReviewQueuePageTest, ReviewQueueTest | Built and tested |
| FR-VER-003 | Open claims the result; the claim expires after 10 minutes | M | SDD 11 | `Verification/Actions/OpenResultAction`, `ExpireClaimsAction` | OpenResultActionTest, ClaimLifecycleActionsTest | Built and tested |
| FR-VER-004 | Detail view beside the photos, with zoom and rotate | M | SDD 9 | `Verification/Filament/Coa/Pages/ReviewPage` | ReviewPageTest | Built and tested |
| FR-VER-005 | Approve sets release time, recomputes standings, notifies | M | SDD 10; SDD 11 | `Verification/Actions/ApproveResultAction` | ApproveResultActionTest, EndToEndTest | Built and tested |
| FR-VER-006 | Reject needs a reason of 10 characters; result returns to the volunteer | M | SDD 11 | `Verification/Actions/RejectResultAction` | RejectResultActionTest | Built and tested |
| FR-VER-007 | Correct and approve with a reason and a before and after diff | M | SDD 10; SDD 11 | `Verification/Actions/CorrectResultAction`, `Verification/Support/CorrectionSummary` | CorrectResultActionTest, CorrectionSummaryTest | Built and tested |
| FR-VER-008 | Forfeit or disqualify an entry with a reason | M | SDD 10 | `Verification/Actions/CorrectResultAction` | ReviewPageTest, CorrectResultActionTest | Built and tested |
| FR-VER-009 | Lock an event once its results are final | M | SDD 11 | `Verification/Actions/LockEventAction`, `Verification/Support/LockReadiness` | LockEventActionTest | Built and tested |
| FR-VER-010 | Reopen with a justification; the old version stays official until approval | M | SDD 11 | `Verification/Actions/ReopenResultAction`, `DiscardReopenAction` | ReopenFlowActionsTest, CreateRevisionActionTest | Built and tested |
| FR-VER-011 | Every action writes a full audit entry | M | SDD 5; DBDD | `Audit/Actions/RecordAuditAction` | RecordAuditActionTest, ApproveResultActionTest | Built and tested |
| FR-VER-012 | Two COA members at once: the second sees "already handled" | M | SDD 11; SDD 14 | `Verification/Support/ConcurrencyGuard`, `Verification/Support/Claims` | ClaimRaceTest, ApproveResultActionTest | Built and tested |
| FR-VER-013 | No bulk approve | M | SDD 2 | `Verification/Actions/ApproveResultAction` (one version per call) | None, by inspection | Built and tested |
| FR-VER-014 | COA standings with official and projected views and tie flags | M | SDD 9 | `Standings/Filament/Coa/Pages/StandingsPage` | CoaStandingsPageTest, StandingsPagesTest | Built and tested |
| FR-VER-015 | Alert when a queue item is older than the threshold | M | SDD 10 | `Verification/Actions/CheckQueueAgeAction` | CheckQueueAgeActionTest, RecipientMatrixTest | Built and tested |
| FR-VER-016 | Champion certification view with sign-off | R2 | SDD 9 | None | None | Not built (Release 2 or Stretch) |
| FR-VER-017 | Dual sign-off setting | S | SDD 11 | None | None | Not built (Release 2 or Stretch) |
| FR-VER-018 | COA note visible to SSG and TVP | M | SDD 9 | `Verification/Actions/AddNoteAction` | AddNoteActionTest, VerificationActivityPageTest | Built and tested |

Notes:

- FR-VER-001: the colour bands come from one setting, `verification.sla_minutes` (30). Amber starts at half of it and red at it, so a result exactly 30 minutes old is red where the requirement says "over 30 red". The SLA alert of FR-VER-015 stays quiet at exactly 30 and fires one second later. Not decided yet (OI-88, COA).
- FR-VER-013: `ApproveResultAction` takes one version per call and no Filament page offers a bulk action on results. No test checks that absence.
- FR-VER-005: approval is refused while photos are pending unless COA waives them (`WaivePhotosActionTest`). Whether a photo is mandatory is OI-17 (COA).
- FR-VER-011: every Verification Action test checks its own audit row. No single test proves that every denied attempt writes one (`docs/20-testing.md`).

## TVP panel (FR-TVP)

Table: Traceability for FR-TVP {id=fr-tvp widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-TVP-001 | Live feed of every submission and status change with badges | M | SDD 9 | `Submissions/Filament/Tvp/Resources/ResultFeedResource` | ResultFeedResourceTest | Built and tested |
| FR-TVP-002 | Copy summary button with caption-ready text | M | SDD 9 | `Submissions/Support/SummaryText` | ResultFeedResourceTest, SummaryTextTest | Built and tested |
| FR-TVP-003 | Banner on unverified results: "Unverified. Can change." | M | SDD 9 | `Submissions/Filament/Tvp/Resources/ResultFeedResource` | ResultFeedResourceTest, SummaryTextTest | Open decision |
| FR-TVP-004 | Filters by category, day and status | M | SDD 9 | `Submissions/Filament/Tvp/Resources/ResultFeedResource` | ResultFeedResourceTest | Built and tested |
| FR-TVP-005 | Read-only: no TVP write endpoint | M | SDD 4; SDD 7 | `Shared/Authorization/Role`, feature policies | AbilityMatrixTest, RouteMatrixTest | Built and tested |
| FR-TVP-006 | Projected standings labelled as including unverified results | M | SDD 9 | `Standings/Filament/Tvp/Pages/StandingsPage` | StandingsPagesTest | Built and tested |
| FR-TVP-007 | Posted marker with time and link | S | SDD 9 | None | None | Not built (Release 2 or Stretch) |
| FR-TVP-008 | JSON export for pubmats | S | SDD 7 | None | None | Not built (Release 2 or Stretch) |

Notes:

- FR-TVP-003: the feed shows "Unverified. Can change." in a per-row Note column, not as a persistent banner (`ResultFeedResourceTest`). TVP confirms whether that satisfies the requirement. Not decided yet (OI-118, TVP).
- FR-TVP-005: the requirement allows two TVP writes, its notification preferences and the posted marker. Neither is built (OI-67), so TVP has no write at all. The access matrix grants `tvp_staff` only read abilities, and a forged Livewire write is refused in each feature's page tests.

## Public ranking page (FR-PUB)

Table: Traceability for FR-PUB {id=fr-pub widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-PUB-001 | Overall standings: rank, points, medals, events counted | M | SDD 9; SDD 12 | `PublicRanking/Actions/Engines/SnapshotBuilder`, `public/Leaderboard.vue` | SnapshotBuilderTest, Scoreboard.test (public) | Built and tested |
| FR-PUB-002 | Only approved results past `release_at`, enforced at build time | M | SDD 10; SDD 12 | `PublicRanking/Actions/ReleaseDueAction`, `Submissions/Contracts/ReleasableResults` | ReleaseDueActionTest, EndToEndTest | Built and tested |
| FR-PUB-003 | "Last updated" in Asia/Manila time | M | SDD 9 | `public/snapshot.ts`, `public/StatusBanners.vue` | Scoreboard.test (public), snapshot.test (public) | Built and tested |
| FR-PUB-004 | Recently released final rankings, no rounds | M | SDD 9; SDD 12 | `PublicRanking/Actions/Engines/SnapshotBuilder`, `public/RecentResults.vue` | SnapshotBuilderTest, MarkVersionsPublishedActionTest | Built and tested |
| FR-PUB-005 | A corrected result shows a "Corrected" tag and time | M | SDD 9 | `PublicRanking/Actions/Engines/SnapshotBuilder` | ReleaseDueActionTest, Scoreboard.test (public) | Built and tested |
| FR-PUB-006 | Poll every 30 s with ETag, pause when hidden | M | SDD 13; SDD 7 | `public/useSnapshotPolling.ts`, `PublicRanking/Api/Controllers/BoardStandingsController` | useSnapshotPolling.test (public), BoardStandingsTest | Built and tested |
| FR-PUB-007 | Release delay setting, default 120, per-event override | M | SDD 10 | `Verification/Support/ReleaseAt`, `Editions/Actions/SaveEditionAction` | ApproveResultActionTest, SaveEditionActionTest | Built and tested |
| FR-PUB-008 | Per-category standings | R2 | SDD 9 | None | None | Not built (Release 2 or Stretch) |
| FR-PUB-009 | Ties shown as ties with the tie-break explanation | M | SDD 9; SDD 12 | `PublicRanking/Actions/Engines/SnapshotBuilder` | SnapshotBuilderTest, Scoreboard.test (public) | Built and tested |
| FR-PUB-010 | Dark mode, WCAG 2.2 AA, readable white and yellow teams | M | SDD 9 | `public/useTheme.ts`, `public/colors.ts` | useTheme.test (public), colors.test (public) | Built not yet verified on real hardware |
| FR-PUB-011 | Share card meta tags | M | SDD 9 | `resources/js/pages/Ranking.vue` | Ranking.test (public) | Built and tested |
| FR-PUB-012 | No login, no personal data, no judge or volunteer names | M | SDD 7; SDD 12 | `PublicRanking/Api/Controllers/RankingPageController`, `SnapshotBuilder` | RankingPageTest, BoardStandingsTest | Built and tested |
| FR-PUB-013 | Works when PHP or the database is down | M | SDD 8; SDD 14 | `deploy/nginx/sems.conf` | None on a host | Built not yet verified on real hardware |
| FR-PUB-014 | A department or category save republishes identity only | M | SDD 10; SDD 12 | `PublicRanking/Actions/RepublishSnapshotAction`, `Engines/RefreshDirectoryIdentity` | RepublishSnapshotActionTest, DepartmentIdentityRefreshTest | Built and tested |

Notes:

- FR-PUB-005: a correction made before the first release also shows the tag, with no previous ranks (OI-96, COA, TVP and SSG).
- FR-PUB-010: dark mode and the outlined white and yellow team chips are tested. No WCAG 2.2 AA check has run with a real browser, screen reader or axe (OI-71, JPG).
- FR-PUB-013: the nginx template serves a stale cached shell (`fastcgi_cache_use_stale`) and the board file from disk. Spike S5, which stops PHP-FPM on a host, has not run (OI-70, JPG and NDDU IT). The PHP side falls back from a missing board file to the database (`BoardStandingsTest`).
- FR-PUB-014: two races are untested because SQLite cannot run two transactions at once (drift 47 in `CLAUDE.md`). Whether closed editions should show new colours is OI-103 (SSG and TVP).

## JPG technical admin panel (FR-JPG)

Table: Traceability for FR-JPG {id=fr-jpg widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-JPG-001 | Manage staff users and roles | M | SDD 9 | `Accounts/Filament/Jpg/Resources/UserResource`, `Accounts/Actions/UpdateStaffUserAction` | JpgUserResourceTest, UpdateStaffUserActionTest | Built and tested |
| FR-JPG-002 | Reset volunteer passwords and judge PINs, PIN shown once | M | SDD 9 | `Accounts/Actions/ResetVolunteerPasswordAction`, `Judging/Filament/Jpg/Pages/JudgeResetToolsPage` | ResetPasswordActionsTest, JudgeResetToolsPageTest | Built and tested |
| FR-JPG-003 | Health cards: queue, failed jobs, release, Reverb, backup, disk, versions | M | SDD 8; SDD 9 | `Health/Filament/Jpg/Pages/HealthPage`, `Health/Models/Queries/HealthReport` | HealthPageTest, HeartbeatAndAlertsTest | Built and tested |
| FR-JPG-004 | Failed jobs list with retry | M | SDD 9 | `Health/Filament/Jpg/Pages/FailedJobsPage`, `Health/Actions/RetryFailedJobAction` | FailedJobsPageTest, RetryFailedJobActionTest | Built and tested |
| FR-JPG-005 | Read-only log viewer | R2 | SDD 9 | None | None | Not built (Release 2 or Stretch) |
| FR-JPG-006 | Feature flags: notification channels, rehearsal visibility, maintenance banner | M | SDD 9 | `Settings/Filament/Jpg/Pages/SystemSettingsPage`, `Shared/Settings/SettingKey` | SystemSettingsPageTest, DeliveryPipelineTest | Partly built |
| FR-JPG-007 | System settings editor for values SSG does not own | M | SDD 9 | `Settings/Actions/UpdateSettingAction`, `SystemSettingsPage` | UpdateSettingActionTest, SystemSettingsPageTest | Built and tested |
| FR-JPG-008 | No impersonation | M | SDD 2 | None (no impersonation feature exists) | None, by inspection | Built and tested |
| FR-JPG-009 | Backup status and a manual backup trigger | M | SDD 8; SDD 9 | `Health/Filament/Jpg/Pages/BackupPage`, `Health/Actions/TriggerBackupAction` | BackupPageTest, BackupActionsTest | Built and tested |
| FR-JPG-010 | Pulse dashboard | R2 | SDD 8 | None | None | Not built (Release 2 or Stretch) |

Notes:

- FR-JPG-006: the two notification channel flags and `flags.rehearsal_visible` work. The maintenance banner flag and its text are stored and editable, and nothing shows a banner (OI-78, JPG).
- FR-JPG-008: we searched `app/`, `tests/` and `composer.json` for impersonation and found nothing. No test guards the absence.
- FR-JPG-009: the panel queues a backup and shows the last one. A real backup and restore on the host is NFR-BACK-002, and an unencrypted nightly archive is still possible (OI-83, JPG).

## Notifications (FR-NTF)

Table: Traceability for FR-NTF {id=fr-ntf widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-NTF-001 | Notify the twelve listed events | M | SDD 10 | `Notifications/Support/NotifiedEvents`, `Notifications/Enums/NotificationType` | NotificationTypeTest, RecipientMatrixTest | Built and tested |
| FR-NTF-002 | Routing per role | M | SDD 10 | `Notifications/Support/RecipientResolver` | RecipientMatrixTest | Built and tested |
| FR-NTF-003 | In-app realtime through Reverb and the bell in all four panels | M | SDD 13 | `Notifications/Actions/BroadcastRealtimeNotificationAction`, `StoreDatabaseNotificationsAction` | RealtimeDeliveryTest, DatabaseDeliveryTest | Built not yet verified on real hardware |
| FR-NTF-004 | Web push to PWAs, COA and TVP | R2 | SDD 13 | None | None | Not built (Release 2 or Stretch) |
| FR-NTF-005 | Telegram group posting | R2 | SDD 13 | None | None | Not built (Release 2 or Stretch) |
| FR-NTF-006 | Messenger group posting | S | SDD 13 | None | None | Not built (Release 2 or Stretch) |
| FR-NTF-007 | Email | S | SDD 13 | None | None | Not built (Release 2 or Stretch) |
| FR-NTF-008 | Per-user channel preferences | R2 | SDD 9 | None | None | Not built (Release 2 or Stretch) |
| FR-NTF-009 | Delivery log with channel, status, attempts, error | M | SDD 5; SDD 9 | `Notifications/Actions/RecordDeliveryAction`, `Filament/Jpg/Pages/NotificationLogPage` | DeliveryPipelineTest, NotificationLogPageTest | Built and tested |
| FR-NTF-010 | Fallback order when a channel fails | M | SDD 13; SDD 14 | `Notifications/Listeners/StoreDatabaseNotificationsOnPrepared`, `volunteer/features/realtime/feed.ts` | RealtimeDeliveryTest, flow.test (volunteer) | Partly built |
| FR-NTF-011 | Digest when more than 5 events in 30 s | R2 | SDD 13 | None | None | Not built (Release 2 or Stretch) |
| FR-NTF-012 | Rehearsal editions never post to external groups | M | SDD 10 | `Notifications/Support/ChannelPolicy` | RehearsalEditionTest, ChannelPolicyTest | Built and tested |

Notes:

- FR-NTF-001: the build notifies seventeen kinds, the twelve of the requirement plus late evidence, tabulation blocked, reopen, lock and system alerts.
- FR-NTF-003: delivery is tested with the broadcaster faked. No test has run against a live Reverb server, and the 2-second target of NFR-PERF-006 is not measured.
- FR-NTF-010: the first two steps of each fallback order are built. Staff get the database notification when the socket fails, and the volunteer app polls every 60 seconds while its socket is down. Telegram, email and web push, the later steps, are Release 2 (OI-67).

## Reports and exports (FR-RPT)

Table: Traceability for FR-RPT {id=fr-rpt widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-RPT-001 | Official results PDF | R2 | SDD 4 | None | None | Not built (Release 2 or Stretch) |
| FR-RPT-002 | Standings Excel workbook | R2 | SDD 4 | None | None | Not built (Release 2 or Stretch) |
| FR-RPT-003 | Per-event result sheet PDF | R2 | SDD 4 | None | None | Not built (Release 2 or Stretch) |
| FR-RPT-004 | Audit log export (CSV) | R2 | SDD 4 | None | None | Not built (Release 2 or Stretch) |
| FR-RPT-005 | Champion certification page | R2 | SDD 4 | None | None | Not built (Release 2 or Stretch) |
| FR-RPT-006 | Zip of score-sheet photos per day | R2 | SDD 4 | None | None | Not built (Release 2 or Stretch) |

The Reporting feature has no folder under `app/Features`. It is the one feature of the fifteen that is not built (OI-76, JPG).

## Settings, rehearsal and misc (FR-SET)

Table: Traceability for FR-SET {id=fr-set widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-SET-001 | SSG edits the edition name and dates | M | SDD 9 | `Editions/Actions/SaveEditionAction`, `Editions/Filament/Ssg/Resources/EditionResource` | SaveEditionActionTest, EditionResourceTest | Built and tested |
| FR-SET-002 | Release delay default 120 and per-event override | M | SDD 5 | `Editions/Actions/SaveEditionAction`, `Events/Actions/SaveEventAction` | SaveEditionActionTest, ApproveResultActionTest | Built and tested |
| FR-SET-003 | Tie-break rule list editor with drag ordering | M | SDD 9 | `Editions/Filament/Ssg/Pages/TieBreakRulesPage` | TieBreakRulesPageTest | Built and tested |
| FR-SET-004 | Rehearsal edition: a copy of events and entries with fake accounts, kept off public and external | M | SDD 4; SDD 10 | `Editions/Actions/CreateRehearsalEditionAction`, `database/seeders/DemoRehearsalSeeder` | CreateRehearsalEditionActionTest, DemoRehearsalSeederTest | Partly built |
| FR-SET-005 | `sems:rehearsal:reset` wipes results and keeps the scenario | M | SDD 8 | `Editions/Actions/ResetRehearsalEditionAction`, `Editions/Console/ResetRehearsalCommand` | ResetRehearsalEditionActionTest, ResetRehearsalCommandTest | Built and tested |
| FR-SET-006 | Asia/Manila display, UTC storage | M | SDD 2; SDD 5 | `Shared/Support/Clock`, `*/Support/DisplayTime` | RecordAuditActionTest, RescheduleSessionActionTest | Built and tested |
| FR-SET-007 | SSG privacy notice shown at first PWA login | M | SDD 9 | `Settings/Filament/Ssg/Pages/PrivacyNoticePage`, `volunteer/features/auth/PrivacyView.vue` | PrivacyNoticePageTest, auth.view.test (volunteer) | Built and tested |
| FR-SET-008 | Seed departments, categories, venues and sample events | M | SDD 8; DBDD | `database/seeders/DepartmentSeeder`, `DemoIntramuralsSeeder` | DepartmentSeederTest, DemoIntramuralsSeederTest | Built and tested |
| FR-SET-009 | English UI | M | SDD 2 | All screens (no translation layer) | None, by inspection | Built and tested |
| FR-SET-010 | SSG "Overall scoring" page, weights total 100.00, locks at first approval | M | SDD 9; SDD 14 | `Editions/Filament/Ssg/Pages/OverallScoringPage`, `Editions/Support/OverallScoringValidator` | OverallScoringPageTest, SaveOverallScoringActionTest | Open decision |

Notes:

- FR-SET-004: rehearsal results never reach the public page (`ReleaseDueActionTest`) or an external channel (`RehearsalEditionTest`). A rehearsal edition is not a copy of a real one: `DemoRehearsalSeeder` builds an invented scenario, and no Action copies events and entries (OI-75, JPG and SSG). COA and TVP reach a rehearsal only while no real edition is active (OI-81).
- FR-SET-006: `DisplayTime` exists in several features (Submissions, Judging, Health, Notifications), each converting UTC to Asia/Manila for display.
- FR-SET-007: the judge app has the same screen (`judge/features/auth/PrivacyView.vue`). While the notice is blank both apps stop at that screen, so SSG must write it before anyone signs in (OI-90, SSG). The DPO review of the text is OI-38.
- FR-SET-008: the sample events come from `DemoIntramuralsSeeder`, which runs only in `local` and `testing`. No 2026 event is seeded (OI-49, OI-75).
- FR-SET-010: the lock and the "no weight of 0" rule are ASSUMED (A20). Nothing unlocks the setting (OI-100, SSG and COA), and the tie-break list has no lock (OI-102).

## Audit (FR-AUD)

Table: Traceability for FR-AUD {id=fr-aud widths=11,24,5,10,22,18,10}
| ID | Requirement | Pri | Design | Code | Test | Status |
|---|---|---|---|---|---|---|
| FR-AUD-001 | Append-only audit table, no update or delete path | M | DBDD; SDD 5 | `Audit/Models/AuditLogEntry` | AuditLogEntryTest, AuditLogViewerTest | Built not yet verified on real hardware |
| FR-AUD-002 | Fields: actor, action, subject, before, after, reason, IP, user agent, time | M | DBDD | `Audit/Actions/RecordAuditAction` | RecordAuditActionTest | Built and tested |
| FR-AUD-003 | Hash chain with a nightly check | S | DBDD | None | None | Not built (Release 2 or Stretch) |
| FR-AUD-004 | Audit viewer for COA and JPG (M); export for COA (R2) | M, R2 | SDD 9 | `Audit/Filament/Coa/Resources/AuditLogResource`, `Audit/Filament/Jpg/Resources/AuditLogResource` | AuditLogViewerTest, AuditLogAccessTest | Partly built |
| FR-AUD-005 | Audit row in the same transaction as the change | M | SDD 10; SDD 14 | `Audit/Actions/RecordAuditAction` | RecordAuditActionTest | Built and tested |

Notes:

- FR-AUD-001: the model refuses every update and delete, and the viewer offers none. The database grant that would deny UPDATE and DELETE to the application user "where hosting allows" depends on the host (OI-70).
- FR-AUD-002: secret keys are replaced with a marker at any depth, and the actor's name is never stored.
- FR-AUD-004: the viewer is built for COA and JPG. The CSV export is Release 2 (OI-76). SSG has no audit view (OI-63).

# Non-functional requirements matrix

The 25 non-functional requirements need a different kind of proof. Most of them are about speed, hosts, devices or people, so the "How verified" column says what was measured or tested and what is still pending.

Table: Traceability for the non-functional requirements {id=nfr widths=13,30,10,32,15}
| ID | Requirement | Design | How verified | Status |
|---|---|---|---|---|
| NFR-PERF-001 | PWA first route under 150 KB gzip JS, interactive under 4 s | SDD 13; SDD 8 | Build read 2026-10-26: volunteer 161.1 KB, judge 138.4 KB. No phone timing | Partly built |
| NFR-PERF-002 | API p95 under 300 ms for result submission | SDD 8 | Not measured. The k6 load test needs approval and a host | Built not yet verified on real hardware |
| NFR-PERF-003 | Photos 300 to 500 KB after client resize | SDD 13 | `photos.test (volunteer)`: 1600 px, quality 0.7, 1.5 MB cap. No real photo sizes measured | Built not yet verified on real hardware |
| NFR-PERF-004 | Panel page p95 under 1.5 s at 30 users | SDD 8 | Not measured. Query counts per page were measured in SEMS-17 (OI-69) | Built not yet verified on real hardware |
| NFR-PERF-005 | Public page under 60 KB gzip, snapshot under 8 KB | SDD 9; SDD 8 | Build read 2026-10-26: 68.9 KB JS, 7.1 KB CSS, 35.4 KB font | Partly built |
| NFR-PERF-006 | Realtime event to staff panels under 2 s p95 | SDD 13 | Not measured. Delivery tested with a faked broadcaster | Built not yet verified on real hardware |
| NFR-AVAIL-001 | 99.5 percent during event hours | SDD 8 | Depends on the host (OI-35, OI-70) | Built not yet verified on real hardware |
| NFR-AVAIL-002 | Cached shell and last snapshot when PHP or the database is down | SDD 8; SDD 14 | nginx template written; spike S5 not run | Built not yet verified on real hardware |
| NFR-BACK-001 | Database backup every 15 min in event hours, nightly full | SDD 8 | `ScheduleTest`, `BackupActionsTest`. The 15-minute run sits behind a flag that is off by default (OI-42) | Built not yet verified on real hardware |
| NFR-BACK-002 | RTO 30 minutes, restore rehearsed and timed | SDD 8 | No restore has been done (OI-70) | Built not yet verified on real hardware |
| NFR-BACK-003 | Photos copied off the server daily | SDD 8 | No off-server destination exists (OI-79) | Partly built |
| NFR-OFF-001 | Queue holds 200 items with 3 photos each | SDD 13 | No item cap in code. Conflicts with NFR-OFF-002 on iOS (OI-59) | Open decision |
| NFR-OFF-002 | Plan for 50 MB on iOS, warn at 40 MB, sync on foreground | SDD 13 | `storage-guard.test (offline-queue)`, `sync-engine-triggers.test (offline-queue)`. Not run on iOS | Built not yet verified on real hardware |
| NFR-OFF-003 | Sync on open, online event and a visible timer | SDD 13 | `sync-engine-triggers.test (offline-queue)`: 30-second timer while visible. Not run on Safari or Firefox | Built not yet verified on real hardware |
| NFR-SEC-001 | Security per `docs/17-security.md` | SDD 2 | See the security control table | Partly built |
| NFR-PRIV-001 | Privacy per `docs/18-privacy.md` | SDD 2 | DPO review pending (OI-38). See the Privacy Impact Assessment (document 11) | Open decision |
| NFR-A11Y-001 | WCAG 2.2 AA for the public page and both PWAs | SDD 9 | No axe, screen reader or contrast check on real screens (OI-71) | Built not yet verified on real hardware |
| NFR-A11Y-002 | Reduced motion respected, 44 px targets | SDD 9 | `motion.test (public)`, `button.test (ui)` | Built and tested |
| NFR-BRW-001 | Latest two Chrome, Edge, Firefox, Safari; iOS 16.4 for push | SDD 2 | No real browser runs (OI-71) | Built not yet verified on real hardware |
| NFR-OBS-001 | Structured logs, Pulse (R2), Sentry, external uptime check | SDD 8 | `ShowHealthControllerTest` covers the health route. Sentry and Pulse are not installed | Partly built |
| NFR-MAINT-001 | PHPStan level `max` with strict rules | SDD 4 | `composer types:check`: 0 errors on 2026-11-03 | Built and tested |
| NFR-MAINT-002 | Pest architecture tests enforce feature isolation | SDD 6 | `FeatureIsolationTest`, `StructureTest`, `HygieneTest` | Built and tested |
| NFR-MAINT-003 | Line coverage 90 percent for Scoring and Verification, 70 elsewhere | SDD 4 | Not measured: CI runs without a coverage driver | Partly built |
| NFR-TIME-001 | Store UTC, show Asia/Manila | SDD 5 | `RecordAuditActionTest`, `snapshot.test (public)`, `ScheduleTest` | Built and tested |
| NFR-RET-001 | Photos and audit rows kept until the edition is archived | DBDD | Rows are append-only; the period is not set (OI-25, DPO and SSG) | Open decision |

Notes:

- NFR-PERF-001 and NFR-PERF-005 are known misses on the build measure (drift 25 in `CLAUDE.md`, OI-73). The fixes named so far are splitting the shared chunk of the volunteer app and a lighter entry for the public page.
- NFR-SEC-001 is "Partly built" because some controls in `docs/17-security.md` wait: the CSP is report-only, two-factor is Release 2, the dependency audits are not in CI and the backup archive can still be unencrypted. The security table below gives each control its own row.
- NFR-OBS-001: the health route is `/api/v1/health` and `/up`. The external uptime check is a hosting task. Not decided yet (OI-108, JPG).

# Security requirements matrix

## Security controls

The twelve controls SEC-01 to SEC-12 come from `docs/17-security.md` and are stated in full in the Security Requirements Specification (document 05). The ACL column names the access control rules of `docs/15-roles-and-permissions.md` that the control carries out. "None" means the control is about something other than access.

Table: Traceability for SEC-01 to SEC-12 {id=sec widths=8,22,11,23,22,14}
| ID | Control | ACL | Code | Test | Status |
|---|---|---|---|---|---|
| SEC-01 | Password rule: 12 characters, mixed case, symbols, breach check | None | `app/Providers/AppServiceProvider`, `Accounts/Actions/ChangePasswordAction` | StaffChangePasswordPageTest, CreateStaffUserActionTest | Built and tested |
| SEC-02 | Breach check fails open when the host blocks it | None | `app/Providers/AppServiceProvider` (framework `uncompromised()`) | None | Partly built |
| SEC-03 | CSP and security headers, report-only first | None | `Shared/Http/Middleware/SecurityHeaders`, `deploy/nginx/sems.conf` | SecurityHeadersTest | Built not yet verified on real hardware |
| SEC-04 | Token lifetimes: volunteer 14 days, judge event end plus 6 h | ACL-05 | `Accounts/Actions/LoginVolunteerAction`, `Judging/Support/TokenExpiry` | LoginVolunteerTest, LoginJudgeTokenLifetimeTest | Built and tested |
| SEC-05 | Login throttling and the judge PIN lockout | ACL-08 | `Shared/Http/RateLimiters`, `Judging/Actions/LoginJudgeAction` | RateLimitersTest, LoginJudgeActionTest | Built and tested |
| SEC-06 | Uploads: real type, re-encode, generated names | ACL-06 | `Shared/Media/PhotoStore`, `Submissions/Actions/AttachPhotoAction` | PhotoStoreTest, AttachPhotoActionTest | Built and tested |
| SEC-07 | At least two JPG accounts | None | None (`sems:staff:create` can make them). Nothing checks it (OI-127) | None | Partly built |
| SEC-08 | Secrets only in the server `.env`, rotated after the event | None | `config/`, `HygieneTest` rule on `env()` | HygieneTest | Built not yet verified on real hardware |
| SEC-09 | Backups encrypted and the restore tested | None | `Health/DTOs/BackupArchiveData`, `Health/Actions/TriggerBackupAction` | BackupActionsTest, BackupPageTest | Partly built |
| SEC-10 | Result content immutable after Draft | ACL-11 | `Submissions/Models/ResultVersion`, `ResultEntry` | ImmutabilityTest | Built and tested |
| SEC-11 | Sessions and tokens end on deactivation, role change and reset | ACL-01, ACL-02 | `Accounts/Support/AccountAccessRevoker`, `Shared/Http/Middleware/EnsureUsableStaffAccount` | AccountAccessRevokerTest, EnsureUsableStaffAccountTest | Partly built |
| SEC-12 | Overall scoring setting: who saves, validation, lock, audit | ACL-01, ACL-04, ACL-08, ACL-11 | `Editions/Actions/SaveOverallScoringAction`, `Editions/Support/EditionAuthorizer` | SaveOverallScoringActionTest, OverallScoringPageTest | Built and tested |

Notes:

- SEC-02: the breach check calls the Pwned Passwords range API, and by framework design a failed request counts as "not compromised". Nothing in the suite tests that path, and the host must allow the outbound call or accept the skip.
- SEC-03: all three Laravel policies and the nginx policy for the PWA shells are sent as report-only until checked on real pages (OI-70). The nginx headers have no automated check.
- SEC-07: nothing checks that two active JPG accounts exist, and no runbook step asks for a second one. Not decided yet (OI-127, JPG).
- SEC-08: `HygieneTest` proves `env()` appears only in `config/`. Rotating secrets after the event is a runbook step (`docs/23-runbook.md`, T plus 1 day), not code.
- SEC-09: with an empty archive password in production the panel, the job and the 15-minute run refuse, but the nightly `backup:run` and the restore point of `deploy.sh` still write an unencrypted archive (OI-83). No restore has been rehearsed (OI-70).
- SEC-11: no idle timeout of its own is wired; the 120-minute session lifetime does the job (OI-78).

## Access control rules

Table: Traceability for ACL-01 to ACL-12 {id=acl widths=9,27,30,22,12}
| ID | Rule | Code | Test | Status |
|---|---|---|---|---|
| ACL-01 | Deny by default, a policy at every entry point | `*/Policies`, `Shared/Authorization/RequiresAbility` | AbilityMatrixTest, AccessMatrixCoverageTest | Built and tested |
| ACL-02 | Four panels, entry by `canAccessPanel` | `Accounts/Models/User`, `app/Providers/Filament` | PanelAccessTest | Built and tested |
| ACL-03 | A policy for every model, used by Filament and the API | `*/Policies` | EventsPoliciesTest, SubmissionsPoliciesTest | Built and tested |
| ACL-04 | Privileged Actions re-check the actor with `Gate::forUser` | `*/Support/*Authorizer` | VerificationGateTest, ApproveResultActionTest | Built and tested |
| ACL-05 | PWA token abilities; no verification route for PWA tokens | `Shared/Authorization/TokenAbilities`, `Judging/Api/Middleware/EnsureJudgeToken` | RouteMatrixTest, JudgeTokenScopingApiTest | Built and tested |
| ACL-06 | Ownership on every record, scoped to the actor | `Submissions/Support/SubmissionPreconditions`, `Judging/Support/JudgeRoundGuard` | SubmitResultActionTest, JudgeTokenScopingApiTest | Built and tested |
| ACL-07 | Judge responses are explicit allow lists | `Judging/Api/Resources` | JudgeResourcesTest, blind.test (judge) | Built and tested |
| ACL-08 | Denied attempts audited | `*/Support/*Authorizer` (writes `auth.denied`) | ApproveResultActionTest, SaveOverallScoringActionTest | Built and tested |
| ACL-09 | Private channels authorised by role and edition | `routes/channels.php`, `Notifications/Broadcasting` | ChannelAuthorisationTest, BroadcastAuthEndpointsTest | Built and tested |
| ACL-10 | No impersonation | None (no such feature) | None, by inspection | Built and tested |
| ACL-11 | Explicit fillable lists, nothing filled from request roles | `#[Fillable]` on all models | ImmutabilityTest, ConstraintsTest | Built and tested |
| ACL-12 | Access matrix test fails on a missing row | `tests/AccessMatrix/AccessMatrix.php` | AccessMatrixCoverageTest, RouteMatrixTest | Built and tested |

Notes:

- ACL-08: each Action test checks the `auth.denied` row of its own refusals. No single test sweeps every denial (`docs/20-testing.md`).
- ACL-12: the dataset has 96 rows on 2026-11-06, 78 ability rows and 18 route rows, one per ability and one per authenticated API route. Filament table and page actions are outside it and are tested by each feature's Livewire tests.

## Abuse cases

The abuse cases AB1 to AB13 of `docs/17-security.md` are traced here too, so a threat with no test shows up next to the requirements. The Threat Model (document 09) explains each one.

Table: Traceability for the abuse cases {id=abuse widths=8,30,22,26,14}
| ID | Abuse | Answered by | Test | Status |
|---|---|---|---|---|
| AB1 | A bribed volunteer changes a number | Only COA approves; 10-minute edit window | ApproveResultActionTest, EditResultActionTest | Built and tested |
| AB2 | A volunteer enters the wrong department | COA rejects or corrects with a reason | CorrectResultActionTest, RejectResultActionTest | Built and tested |
| AB3 | A judge reads other judges' scores through the API | No such endpoint; allow-list resources | JudgeTokenScopingApiTest, JudgeResourcesTest | Built and tested |
| AB4 | A staff or volunteer phone is lost | Token revoke; the app pauses on 401 and keeps unsent items | DeactivateAccountActionTest, flow.test (volunteer) | Built and tested |
| AB5 | Someone screenshots the board early | The delay binds the system, not people | None | Not preventable |
| AB6 | JPG impersonates a user | Not provided (ACL-10) | None, by inspection | Built and tested |
| AB7 | Someone locks a judge out on purpose | Per-address limit; SSG or JPG unlock; audited lockout | LoginJudgeActionTest, JudgeLoginApiTest | Built and tested |
| AB8 | A judge PIN leaks | PIN per event, hashed, reset revokes tokens | JudgeAssignmentActionsTest, JudgeTokenScopingApiTest | Built and tested |
| AB9 | A scraper floods the public snapshot | File served from disk, nginx and Laravel rate limits | PublicStandingsApiTest, RateLimitersTest | Built not yet verified on real hardware |
| AB10 | A TVP user forges an approve call | `Gate::forUser` in the Action, `auth.denied` row | ApproveResultActionTest, ReviewPageTest | Built and tested |
| AB11 | A volunteer replays an old outbox item | Idempotency key, 409 version conflict | IdempotencyMiddlewareTest, SubmitResultActionTest | Built and tested |
| AB12 | SSG changes the overall scoring after approvals | Lock at first approved final ranking, audited refusal | SaveOverallScoringActionTest, OverallScoringPageTest | Built and tested |
| AB13 | A department save used to leak or rewrite results | System-only republish of identity | RepublishSnapshotActionTest, DepartmentIdentityRefreshTest | Built and tested |

Notes:

- AB5 is recorded in `docs/17-security.md` as not preventable, so it has no control and no test.
- AB9: the nginx rate-limit zones have never run on a host and the k6 load test has not run (OI-70).

# Summary

## Counts per module

Counted on 2026-11-05 from the tables above. A row with two priorities counts once, under its status.

Table: Functional requirements by module and status, 2026-11-05 {id=summary widths=12,8,13,15,11,13,12,16}
| Module | Total | Built and tested | Built, not verified on hardware | Partly built | Not built (R2 or S) | Open decision | M rows not fully built |
|---|---|---|---|---|---|---|---|
| ACC | 13 | 10 | 0 | 1 | 2 | 0 | 1 |
| EVT | 19 | 15 | 0 | 1 | 2 | 1 | 2 |
| SCR | 20 | 12 | 0 | 2 | 2 | 4 | 5 |
| VOL | 20 | 13 | 5 | 1 | 0 | 1 | 6 |
| JDG | 21 | 16 | 1 | 0 | 2 | 2 | 3 |
| VER | 18 | 15 | 0 | 0 | 2 | 1 | 1 |
| TVP | 8 | 5 | 0 | 0 | 2 | 1 | 1 |
| PUB | 14 | 11 | 2 | 0 | 1 | 0 | 2 |
| JPG | 10 | 7 | 0 | 1 | 2 | 0 | 1 |
| NTF | 12 | 4 | 1 | 1 | 6 | 0 | 2 |
| RPT | 6 | 0 | 0 | 0 | 6 | 0 | 0 |
| SET | 10 | 8 | 0 | 1 | 0 | 1 | 2 |
| AUD | 5 | 2 | 1 | 1 | 1 | 0 | 2 |
| **All** | **176** | **118** | **10** | **9** | **28** | **11** | **28** |

The last column counts the MVP rows (priority M, or M with R2) whose status is not "Built and tested". It is the list to clear or accept before the November 27 freeze.

Table: Non-functional requirements and controls by status, 2026-11-05 {id=summary-nfr widths=22,10,14,16,12,12,14}
| Set | Total | Built and tested | Built, not verified on hardware | Partly built | Not built | Open decision |
|---|---|---|---|---|---|---|
| NFR | 25 | 4 | 12 | 6 | 0 | 3 |
| SEC-01 to SEC-12 | 12 | 6 | 2 | 4 | 0 | 0 |
| ACL-01 to ACL-12 | 12 | 12 | 0 | 0 | 0 | 0 |

## What the numbers say

Every MVP functional requirement has code. Of the 146 MVP rows, 118 are built and proven by an automated test. The other 28 split three ways:

- Ten wait for a run on real phones, browsers or the host. The code and its logic tests exist; the proof on hardware does not.
- Eleven run on an assumed default or as built and wait for an answer from SSG, COA or TVP. The ones with the widest effect are the tie and forfeit policies (OI-05, OI-06), the judging method (OI-01) and the percentage formula (OI-99).
- Seven are partly built: the department logo, the idle timeout setting, round robin, the maintenance banner, the later notification channels, the rehearsal copy and the audit export. In three of them (round robin, the later channels, the audit export) the missing part is Release 2 work.

Among the non-functional requirements the picture turns around: most are built but unproven, because they are about speed, hosts and devices. The verification steps NS-13 to NS-19 of the delivery plan exist to close them.

# Gaps

## Requirements with no code

Rows marked R2 or S are not repeated here; they are tracked by OI-67 and OI-76. These are the MVP requirements, or parts of them, with no code at all.

Table: MVP requirements with missing code {id=gaps-code widths=16,50,34}
| Requirement | What is missing | Covered by |
|---|---|---|
| FR-EVT-005 | A way to set a department logo. The column exists and nothing writes it | OI-111 |
| SEC-07 | Any check or runbook step for a second JPG account | OI-127 |
| FR-ACC-012, FR-JPG-006 | A reader for `accounts.idle_timeout_minutes`, `flags.maintenance_banner` and `maintenance.banner_text` | OI-78 |
| FR-SET-004 | An Action that copies a real edition's events and entries into a rehearsal | OI-75 |
| FR-EVT-019 | A path that lifts the scoring lock after a COA reopen | OI-86 |
| NFR-BACK-003 | An off-server copy of photos and archives | OI-79 |
| NFR-OBS-001 | Sentry and an external uptime check | OI-108, a hosting task |
| NFR-MAINT-003 | A coverage driver and a coverage gate | OI-108 |
| NFR-OFF-001 | A queue size limit or a decision to drop the 200-item target on iOS | OI-59 |

## Code with no test

Table: Built code that no automated test proves {id=gaps-test widths=22,50,28}
| Where | What is untested | Why it matters |
|---|---|---|
| FR-VER-013, FR-JPG-008, ACL-10, FR-SET-009 | The absence of bulk approve, impersonation and a translation layer | Checked by reading only. A later change could add one without a failing test |
| SEC-02 | The fail-open path of the password breach check | Silent on a host without outbound access |
| `deploy/` (nginx, supervisor, cron, `deploy.sh`, `rollback.sh`) | Every line. They have never run on a host | FR-PUB-013, NFR-AVAIL-002, SEC-03 rest on them (OI-70) |
| Drift 47 races | A release committing during a department save | SQLite cannot run two transactions at once |
| Drift 46 race | An approval committing during an overall scoring save | Same reason |
| Hand-check flows 6 and 7 of `docs/20-testing.md` | Scheduler stop for 5 minutes, restore from backup | Never automated and never done |
| Vue components | Mounted behaviour in a DOM | Vitest renders to a string; no DOM package is installed (OI-74) |

## Tests with no requirement worth noting

These tests protect real behaviour that no FR, NFR or SEC id names. They are worth keeping, and a future requirement could adopt them.

Table: Tests that trace to no requirement {id=gaps-orphan widths=34,36,30}
| Tests | What they protect | Nearest anchor |
|---|---|---|
| `StructureTest`, `HygieneTest`, `RawSqlTest`, `FeatureIsolationTest` | Code shape, no `env()` outside config, no MySQL reserved word in raw SQL | NFR-MAINT-002 and the FEA rules of `docs/05-feature-map.md` |
| `SchemaPortabilityTest`, `FilamentActionInjectionTest`, `FeaturePanelDiscoveryTest` | The Phase 0 spikes S8, S2 and S6 | Design decisions, not requirements |
| `DemoIntramuralsSeederTest`, `DemoIntramuralsCommandsTest`, `DemoRehearsalSeederTest`, `LocalAccountsSeederTest` | The local demo and seed data | D50; only FR-SET-004 and FR-SET-008 touch them |
| `PruneIdempotencyKeysActionTest`, `IdempotencyMiddlewareTest` | Replay safety and the clean-up of stored keys | The Idempotency-Key constraint in `CLAUDE.md` and FR-VOL-008 scenarios |
| `PurgeResultsActionTest`, `PurgeJudgingActionTest`, `PurgeNotificationLogActionTest` and the other purgers | The rehearsal reset deleting only rehearsal data | FR-SET-005 covers the command, not each purger |
| Panel widget tests (`UsersByRoleWidgetTest`, `ResultsWidgetsTest`, `ReleaseWidgetsTest`, `CoaWidgetsTest`, `PanelWidgetsTest`) | Role dashboards added in SEMS-15 | No FR names the dashboards |
| `resources/js/components/landing/LandingPage.test.ts`, `motion.test (public)`, theme tests in `pkg/ui` | The Infield design and the race track of SEMS-15 and SEMS-17 | D48; no FR beyond FR-PUB-010 |
| `ClaimRaceTest`, `UnpublishedApprovedResultsTest` | Race and close-guard fixes of the TB-11 review | Partly FR-VER-012 and FR-EVT-002 |
| `ExampleTest` (two files) | The starter kit smoke tests | None |

## Open items raised from these gaps

The two gaps found while tracing, the department logo (FR-EVT-005) and the second JPG account (SEC-07), are now open items OI-111 and OI-127 in `docs/27-open-items.md`.
