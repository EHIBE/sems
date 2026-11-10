# 13 Notifications

| Field | Value |
|---|---|
| Topic | Which events notify whom, through which channels, with what payload, retry and fallback |
| Answers | Who is told when a result changes. Which channels are MVP, R2 or Stretch and what each costs and risks. What happens when a channel fails. Why Telegram and not Messenger |
| Owns IDs | Rules `NTF-01` to `NTF-08`. Requirements are `FR-NTF-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D3 (notifications through all four channels), ADR-17 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md) (domain events), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [18-privacy.md](18-privacy.md) |
| Status | Reverb and database notifications are built. Web push, Telegram, Messenger, email, preferences and the digest are not (OI-67). Checked 2026-11-01, the SEMS-19 republish on 2026-11-03, channel names, recipient groups and deep links on 2026-11-09 (SEMS-33, D55). History in [30-change-log.md](30-change-log.md) sections L and O (SEMS-19) |

## Rules

| ID | Rule |
|---|---|
| NTF-01 | One notification object feeds every channel. A channel adapter only formats and sends |
| NTF-02 | Notifications are produced by listeners on domain events ([05-feature-map.md](05-feature-map.md)). The Notifications feature never reaches into another feature's models. It reads other features through contracts and listens to their public events |
| NTF-03 | Listeners are queued. Events dispatch after commit, so nothing is sent before the transaction commits |
| NTF-04 | Notifications from a rehearsal edition never use real Telegram groups, push endpoints or email (FR-NTF-012). In-app delivery inside the rehearsal is allowed. `ChannelPolicy` allows the two in-app channels in a rehearsal and refuses every channel whose `isExternal()` is true. A refused adapter writes a `skipped` row. No external adapter exists yet |
| NTF-05 | The core path needs no outside service: Reverb, the database notification, and the publication live feed. A chat app is an enhancement |
| NTF-06 | Tabulator queue-age (SLA) alerts cannot be muted by tabulators (FR-NTF-008). No mute exists, because `notification_preferences` is not built |
| NTF-07 | Every channel attempt writes `notification_log` rows with status, attempts and error (FR-NTF-009). The log never stores secrets or message bodies beyond the type and the subject id |
| NTF-08 | Judges and volunteers receive only notifications about their own work. Judges never receive scores, totals or other judges' progress |

## Pipeline as built

```mermaid
flowchart LR
    E[Domain event after commit] --> P[PrepareNotificationsOnDomainEvent, queued]
    P --> C[NotificationComposer, one plan per audience]
    C --> N[NotificationPrepared]
    N --> D[StoreDatabaseNotificationsOnPrepared, queued]
    N --> B[BroadcastRealtimeOnPrepared, queued]
    D --> I[notifications rows, then DatabaseNotificationsStored on user.id]
    B --> R[BroadcastNotification on role, user or judge channels]
    D --> L[notification_log]
    B --> L
```

1. A domain event of another feature is dispatched after its transaction commits. `NotificationsFeatureProvider` listens to the 17 classes in `NotifiedEvents`: `ResultSubmitted`, `ForfeitReported`, `LateEvidenceAttached` (Submissions), `ResultOpenedForReview`, `ResultApproved`, `ResultCorrected`, `ResultRejected`, `ResultReopened`, `ResultLocked`, `QueueAgeExceeded` (Verification), `JudgeRoundLocked`, `RoundTabulated`, `JudgeUnlocked`, `TabulationBlocked` (Judging), `ScheduleChanged` (Events), `ReleaseCompleted` (PublicRanking) and `AdminAlertRaised` (Health).
2. `PrepareNotificationsOnDomainEvent` (queued after commit) calls `NotifyAction`. The composers (`ResultComposer`, `JudgingComposer`, `OperationsComposer`) load the edition and event through contracts and build one `PlannedNotification` for each audience: the staff roles, the owning volunteer, the assigned volunteers, the judge seat or the assigned judges. An audience with no recipients is dropped. A plan carries a random delivery key, the message, the audience, whether the edition is a rehearsal, and the subject id.
3. `NotifyAction` dispatches `NotificationPrepared` for each plan. Two queued listeners handle it independently, so a failure of one channel does not block the other:
   - `StoreDatabaseNotificationsOnPrepared` writes a Filament database notification for each user in the audience (`notifications` table, one row per user, an id derived from the delivery key and the user so a retry cannot duplicate), then dispatches `DatabaseNotificationsStored` to each `user.{id}` channel so open panels refetch the bell.
   - `BroadcastRealtimeOnPrepared` publishes `BroadcastNotification` to the private channel of the audience: `role.{tabulator|organizer|publication}.{edition}` or `role.admin` for staff (the `RecipientGroup` values `tabulator`, `organizer`, `publication`, `admin`), `user.{id}` for volunteers, `judge.{assignment}` for judges. Up to 100 channels go in one call ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)).
4. Each channel step goes through `DeliveryAttempt`, which writes the `notification_log` rows: `sent`, `failed` (then the exception is rethrown so the queue retries) or `skipped` with the reason.
5. The three listeners and the `DatabaseNotificationsStored` broadcast are queued after commit with `tries` 3 and `backoff` 5 s then 15 s. A job that fails all three times lands in `failed_jobs`, where the admin panel lists it and a retry action puts it back ([23-runbook.md](23-runbook.md)).

The feature flags `flags.notifications.database` and `flags.notifications.reverb` (settings, default on) switch each channel off per edition or globally. A switched-off channel writes `skipped` rows.

## Events and recipients

"Yes" means the role is notified. The NDDU labels of the staff columns are SSG (organizer), COA (tabulator), TVP (publication) and JPG (admin). A `super_admin` gets what an admin gets. The domain event that triggers each row is in [05-feature-map.md](05-feature-map.md). The type column is the `NotificationType` value that appears in `notification_log` and in the realtime message name.

| Event | Type | Organizer | Tabulator | Publication | Volunteer (owner) | Judge | Admin |
|---|---|---|---|---|---|---|---|
| Result submitted | `result.submitted` | Yes | Yes | Yes | Confirmation | - | - |
| Result under review | `result.under_review` | - | Yes (claimant shown) | Yes | Yes (the owner, or the assigned volunteers when there is none) | - | - |
| Result approved | `result.approved` | Yes | Yes | Yes | Yes | - | - |
| Result corrected | `result.corrected` | Yes | Yes | Yes | Yes (with the changed fields, up to 5, and the reason) | - | - |
| Result rejected | `result.rejected` | Yes | Yes | Yes | Yes (with reason) | - | - |
| Result reopened | `result.reopened` | Yes | Yes | Yes | - | - | - |
| Result locked | `result.locked` | Yes | Yes | Yes | - | - | - |
| Late evidence attached | `result.late_evidence` | - | Yes | - | - | - | - |
| Forfeit reported | `forfeit.reported` | Yes | Yes | Yes | Confirmation | - | - |
| Judge locked a round | `judging.round_locked` | Yes | Yes | Yes | - | Confirmation | - |
| Round tabulated | `judging.round_tabulated` | Yes | Yes | Yes | - | - | - |
| Tabulation blocked | `judging.tabulation_blocked` | Yes | Yes | - | - | - | - |
| Judge unlocked | `judging.unlocked` | Yes | Yes | - | - | Yes | - |
| Public release done (only when the run released at least one result) | `release.completed` | Yes | Yes | Yes | - | - | - |
| Schedule changed | `schedule.changed` | Yes | Yes | Yes | Assigned volunteers | Assigned judges | - |
| Queue age over threshold | `verification.queue_age_exceeded` | Yes | Yes (cannot mute) | - | - | - | - |
| Release lag, failed jobs, scheduler stale, late backup or low disk space | `health.alert` | - | - | - | - | - | Yes |

The queue-age and health alerts repeat at most every 30 minutes while the condition lasts. Their thresholds are the settings `verification.sla_minutes` (30), `health.release_lag_minutes` (5), `health.failed_jobs_threshold` (1) and `health.scheduler_stale_minutes` (3) ([07-data-model.md](07-data-model.md)).

`health.alert` has five kinds (`AlertKind`): `release_lag`, `failed_jobs`, `scheduler_stale`, `backup_late` and `disk_space_low`. `sems:health:check` raises a kind when its card is Critical, and the 30-minute de-duplication is per kind. The late-backup kind comes from the Last backup card, which is Critical when the newest archive is more than three intervals old, when a backup disk is unreachable, and in production when the archive has no password ("Not encrypted"). The disk kind comes from the Disk free card, which is Critical at 90 percent used. All five go to JPG only, through the same `AdminAlertRaised` event and the same `System alert` notification ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

`ReleaseCompleted` is dispatched only when a release run released at least one version. A run that only repairs the snapshot file, or stores the final snapshot of a closed edition, sends nothing. Since SEMS-19 the same holds for the republish after a department or category change (`RepublishSnapshotAction`, D52): it releases no version (`versions_released` 0), so it dispatches no `ReleaseCompleted`, no "Public release done" notification and no `release.completed` broadcast. In both cases nothing is sent, so there is no "0 results released" message and Health's last release time moves only on a real release. Known limitation: when a release commits and the file write then fails, the next run repairs the file and no `ReleaseCompleted` is sent for that release ([14-public-ranking.md](14-public-ranking.md)).

## Channels compared

Priority: MVP is in-app realtime and Filament database notifications, both built. R2 is web push and Telegram. Stretch is Messenger and email. The `NotificationChannel` enum already names all six, so a later adapter adds a listener and not a schema change.

| Channel | MVP? | Cost | Setup difficulty | Failure modes | Notes |
|---|---|---|---|---|---|
| In-app realtime (Laravel Reverb 1.12.0) | MVP, built | Free | Low to medium | Server restart drops sockets. Needs a long-running process and open-file limits. Over 1,000 connections needs `ext-uv`. Staff and volunteer connections total about 120, so the default event loop is enough | Panels use Filament's Echo support (`config/filament.php` `broadcasting.echo`, from the `REVERB_*` values). The PWAs use `@sems/echo` |
| Filament database notifications | MVP, built | Free | Low | Polling delay (30 s) | Safe fallback when sockets fail. Every panel has the bell |
| Web push (webpush channel 13.0.1 + minishlink/web-push 11.0.0) | R2, not built | Free | Medium | iOS needs iOS 16.4 or newer and an installed PWA. Not available in the EU on iOS 17.4 and newer (outside the project's users). Apple rejects requests with a missing or invalid `VAPID_SUBJECT` | Needs PHP extensions curl, mbstring, openssl, optional gmp or bcmath. Not installed |
| Telegram bot (channel 8.0.0, Bot API 10.3) | R2, not built | Free | Low | Group limit 20 messages per minute. About 1 message per second per chat. 429 responses carry a retry hint. Bot must be added to the group by a member | Group chat id is a negative number. Privacy mode does not block bot sends. Not installed |
| Messenger | S | Free API, effort high | High | Official overview says a person must start the conversation. The overview describes one-to-one messaging between a Page and a person and does not describe posting into group chats. Business verification is needed if people without an app role use it | Treat group posting as unavailable until proven (see Messenger and Telegram below) |
| Email | S | Depends on the provider (not verified, OI-31) | Low | Spam folders, delays | Used for password resets only if ever enabled. `MAIL_MAILER=log` in `.env.example` |

## Payload

All channels derive from one notification object (`NotificationMessage`). The realtime message carries exactly these fields (`toPayload()`):

| Field | Example |
|---|---|
| type | `result.approved` |
| edition | `2026-intramurals` (the edition name) |
| event | `Basketball` |
| category | `Sports` |
| status | `Verified` |
| summary | One sentence, for example `Basketball final ranking verified. Public release at 16:05.` The event is named by its event name. A final ranking the tabulator withheld (D59) reads `Basketball final ranking verified. Not scheduled for public release.` |
| url | Deep link to the panel page or PWA screen, for example `/tabulator/review/502` for a tabulator, `/volunteer/events/42` for a volunteer, `/judge/rounds/7` for a judge. As built `DeepLinks` turns the path into an absolute URL on the application URL (`UrlGenerator::to`), so the stored value is the full address, not the bare path. Notifications stored before SEMS-33 keep links to the old paths (`/coa/...`), which now answer 404 (OI-146) |
| occurred_at | ISO 8601 with offset +08:00 |

Summaries are one line and never list scores. Reasons are cut at 200 characters, correction changes at 5 lines of 60 characters, and a health alert at 280. The `status` is a short label of the type (Submitted, Under review, Verified, Corrected, Rejected, Reopened, Late evidence, Forfeit reported, Locked, Tabulated, Blocked, Unlocked, Rescheduled, Released, Overdue, or the alert severity). The Filament database notification stores the title, body, status, icon and an Open button built from the same message, with the text escaped.

Web push payload stays under about 4 KB. Telegram text stays under the 4,096 character message limit (a long-standing Bot API limit, not re-read in this research pass, so check before build). Both are planned and not built.

Telegram template (planned):

```
[VERIFIED] Basketball (Sports)
1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS
Verified by COA at 14:05. Public release at 16:05.
```

## Retry, rate limits and fallback

| Rule | Value |
|---|---|
| Prepare, database and broadcast listeners | `tries` 3, backoff 5 s then 15 s, queued with the after-commit option so nothing sends before the transaction commits. Built |
| Telegram | Max 15 messages per minute per group (under the 20 limit). Respect `retry_after`. A queue rate limiter holds the rest. Planned, not built |
| Web push | Expired subscriptions (404 or 410) are removed automatically by the channel package. Planned, not built |
| Digest | More than 5 events to one channel in 30 seconds become one digest line (R2). Not built |
| Fallback order for staff | Reverb socket, then Filament database notification polling (30 s), then Telegram, then email. The first two are built |
| Fallback order for volunteers | Reverb socket while the app is open, then web push (R2), then the app's own status polling every 60 seconds. The socket and the polling are built |
| Delivery log | One row per target and channel attempt with status and error, listed in the admin panel (Notification log) and deleted with the rehearsal edition on reset |
| Rehearsal | Notifications from rehearsal editions never use real Telegram groups or push endpoints (`ChannelPolicy`) |

## Not built

| Item | Where it stays |
|---|---|
| `notification_preferences` and per-user mute | Release 2. The table has no migration ([07-data-model.md](07-data-model.md)) |
| Web push and `push_subscriptions` | Release 2 |
| Telegram adapter and its rate limiter | Release 2 |
| Messenger, email | Stretch |
| Digest line | Release 2 |
| Presence channel `presence-coa-queue.{edition}` | Release 2 |

## Messenger and Telegram: findings and recommendation

| Question | Finding | Source quality |
|---|---|---|
| Can a Telegram bot post into a group | Yes, if added to the group. Limits above | Official Bot FAQ |
| Can a Messenger Page bot post into an existing group chat | The Messenger Platform overview does not describe it. It says a person must initiate the conversation, and the standard window is 24 hours with the Human Agent tag extending to 7 days. One search result (an older news article title) mentions bots in groups, but it predates the current platform | Official overview, not conclusive for groups. Group posting could not be confirmed |
| Recommendation | Use Telegram for group posts. Keep Messenger as Stretch with no commitment | Needs a team decision (OI-12) |

**Challenge:** if SSG, COA and TVP use a Messenger group today, adopting Telegram means all three orgs must move to one Telegram group. That is a people change, not a code change. The system works without any chat app because in-app notifications and the TVP feed are the core path.
