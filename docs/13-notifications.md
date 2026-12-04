# 13 Notifications

| Field | Value |
|---|---|
| Topic | Which events notify whom, through which channels, with what payload, retry and fallback |
| Answers | Who is told when a result changes. Which channels are MVP, R2 or Stretch and what each costs and risks. What happens when a channel fails. Why Telegram and not Messenger |
| Owns IDs | Rules `NTF-01` to `NTF-08`. Requirements are `FR-NTF-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D3 (notifications through all four channels), D117 to D119 (Telegram), D217 and D219 (SEMS-81), ADR-17 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md) (domain events), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [18-privacy.md](18-privacy.md) |
| Status | SEMS-82 (2026-12-05): fallback order, web push for volunteers, email for staff, assignment and help desk notices (section "SEMS-82 delivery", D242, D246 to D248). Reverb and database notifications are built. Telegram staff group alerts and the read-only bot are built in SEMS-60 on 2026-11-25 (D117 to D119), not checked with a real bot (OI-210), and deployed only with the approval of COA and the SSG liaison (INF-10). Web push, Messenger, email, preferences and the digest are not (OI-67). Checked 2026-11-01, the SEMS-19 republish on 2026-11-03, channel names, recipient groups and deep links on 2026-11-09 (SEMS-33, D55). Updated 2026-12-04 in SEMS-81: SSG gets no notice of a result that is not approved, `/pending` answers in the tabulator group only (D217), and result alerts on Telegram carry a status tag and a result block (D219). History in [30-change-log.md](30-change-log.md) sections L, O (SEMS-19), AJ (SEMS-60) and AX (SEMS-81) |

## Rules

| ID | Rule |
|---|---|
| NTF-01 | One notification object feeds every channel. A channel adapter only formats and sends |
| NTF-02 | Notifications are produced by listeners on domain events ([05-feature-map.md](05-feature-map.md)). The Notifications feature never reaches into another feature's models. It reads other features through contracts and listens to their public events |
| NTF-03 | Listeners are queued. Events dispatch after commit, so nothing is sent before the transaction commits |
| NTF-04 | Notifications from a rehearsal edition never use real Telegram groups, push endpoints or email (FR-NTF-012). In-app delivery inside the rehearsal is allowed. `ChannelPolicy` allows the two in-app channels in a rehearsal and refuses every channel whose `isExternal()` is true. A refused adapter writes a `skipped` row. Telegram is the one external adapter (SEMS-60, D117) |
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
    N --> T[SendTelegramAlertOnPrepared, queued, Telegram feature]
    T --> G[Telegram group of each staff role with a chat id]
    D --> L[notification_log]
    B --> L
    T --> L
```

1. A domain event of another feature is dispatched after its transaction commits. `NotificationsFeatureProvider` listens to the 17 classes in `NotifiedEvents`: `ResultSubmitted`, `ForfeitReported`, `LateEvidenceAttached` (Submissions), `ResultOpenedForReview`, `ResultApproved`, `ResultCorrected`, `ResultRejected`, `ResultReopened`, `ResultLocked`, `QueueAgeExceeded` (Verification), `JudgeRoundLocked`, `RoundTabulated`, `JudgeUnlocked`, `TabulationBlocked` (Judging), `ScheduleChanged` (Events), `ReleaseCompleted` (PublicRanking) and `AdminAlertRaised` (Health).
2. `PrepareNotificationsOnDomainEvent` (queued after commit) calls `NotifyAction`. The composers (`ResultComposer`, `JudgingComposer`, `OperationsComposer`) load the edition and event through contracts and build one `PlannedNotification` for each audience: the staff roles, the owning volunteer, the assigned volunteers, the judge seat or the assigned judges. An audience with no recipients is dropped. A plan carries a random delivery key, the message, the audience, whether the edition is a rehearsal, and the subject id.
3. `NotifyAction` dispatches `NotificationPrepared` for each plan. Three queued listeners handle it independently, so a failure of one channel does not block another:
   - `StoreDatabaseNotificationsOnPrepared` writes a Filament database notification for each user in the audience (`notifications` table, one row per user, an id derived from the delivery key and the user so a retry cannot duplicate), then dispatches `DatabaseNotificationsStored` to each `user.{id}` channel so open panels refetch the bell.
   - `BroadcastRealtimeOnPrepared` publishes `BroadcastNotification` to the private channel of the audience: `role.{tabulator|organizer|publication}.{edition}` or `role.admin` for staff (the `RecipientGroup` values `tabulator`, `organizer`, `publication`, `admin`), `user.{id}` for volunteers, `judge.{assignment}` for judges. Up to 100 channels go in one call ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)).
   - `SendTelegramAlertOnPrepared` (Telegram feature, SEMS-60) posts the same message to the Telegram group of each staff audience that has a chat id. See [Telegram as built](#telegram-as-built).
4. Each channel step goes through `DeliveryAttempt`, which writes the `notification_log` rows: `sent`, `failed` (then the exception is rethrown so the queue retries) or `skipped` with the reason.
5. The three Notifications listeners and the `DatabaseNotificationsStored` broadcast are queued after commit with `tries` 3 and `backoff` 5 s then 15 s. The Telegram listener has its own limits ([Retry, rate limits and fallback](#retry-rate-limits-and-fallback)). A job that fails all three times lands in `failed_jobs`, where the admin panel lists it and a retry action puts it back ([23-runbook.md](23-runbook.md)).

The feature flags `flags.notifications.database` and `flags.notifications.reverb` (settings, default on) and `flags.notifications.telegram` (default off, D117) switch each channel off per edition or globally. A switched-off channel writes `skipped` rows.

## Events and recipients

"Yes" means the role is notified. The NDDU labels of the staff columns are SSG (organizer), COA (tabulator), TVP (publication) and JPG (admin). A `super_admin` gets what an admin gets. The domain event that triggers each row is in [05-feature-map.md](05-feature-map.md). The type column is the `NotificationType` value that appears in `notification_log` and in the realtime message name. Since SEMS-60 every "Yes" in a staff column also goes to that role's Telegram group when an admin has set its chat id and the Telegram flag is on (D117). The volunteer and judge columns never reach Telegram (NTF-08). Since SEMS-81 the Organizer column is "-" for every result that is not approved, and for the forfeit, round tabulated and queue age rows, on every channel (`NotificationType::reachesOrganizer()`, D217). SSG keeps approved, corrected and locked results and the judging alerts.

| Event | Type | Organizer | Tabulator | Publication | Volunteer (owner) | Judge | Admin |
|---|---|---|---|---|---|---|---|
| Result submitted | `result.submitted` | - (D217) | Yes | Yes | Confirmation | - | - |
| Result under review | `result.under_review` | - | Yes (claimant shown) | Yes | Yes (the owner, or the assigned volunteers when there is none) | - | - |
| Result approved | `result.approved` | Yes | Yes | Yes | Yes | - | - |
| Result corrected | `result.corrected` | Yes | Yes | Yes | Yes (with the changed fields, up to 5, and the reason) | - | - |
| Result rejected | `result.rejected` | - (D217) | Yes | Yes | Yes (with reason) | - | - |
| Result reopened | `result.reopened` | - (D217) | Yes | Yes | - | - | - |
| Result locked | `result.locked` | Yes | Yes | Yes | - | - | - |
| Late evidence attached | `result.late_evidence` | - | Yes | - | - | - | - |
| Forfeit reported | `forfeit.reported` | - (D217) | Yes | Yes | Confirmation | - | - |
| Judge locked a round | `judging.round_locked` | Yes | Yes | Yes | - | Confirmation | - |
| Round tabulated | `judging.round_tabulated` | - (D217) | Yes | Yes | - | - | - |
| Tabulation blocked | `judging.tabulation_blocked` | Yes | Yes | - | - | - | - |
| Judge unlocked | `judging.unlocked` | Yes | Yes | - | - | Yes | - |
| Public release done (only when the run released at least one result) | `release.completed` | Yes | Yes | Yes | - | - | - |
| Schedule changed | `schedule.changed` | Yes | Yes | Yes | Assigned volunteers | Assigned judges | - |
| Queue age over threshold | `verification.queue_age_exceeded` | - (D217) | Yes (cannot mute) | - | - | - | - |
| Release lag, failed jobs, scheduler stale, late backup or low disk space | `health.alert` | - | - | - | - | - | Yes |

The queue-age and health alerts repeat at most every 30 minutes while the condition lasts. Their thresholds are the settings `verification.sla_minutes` (30), `health.release_lag_minutes` (5), `health.failed_jobs_threshold` (1) and `health.scheduler_stale_minutes` (3) ([07-data-model.md](07-data-model.md)).

`health.alert` has five kinds (`AlertKind`): `release_lag`, `failed_jobs`, `scheduler_stale`, `backup_late` and `disk_space_low`. `sems:health:check` raises a kind when its card is Critical, and the 30-minute de-duplication is per kind. The late-backup kind comes from the Last backup card, which is Critical when the newest archive is more than three intervals old, when a backup disk is unreachable, and in production when the archive has no password ("Not encrypted"). The disk kind comes from the Disk free card, which is Critical at 90 percent used. All five go to JPG only, through the same `AdminAlertRaised` event and the same `System alert` notification ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

`ReleaseCompleted` is dispatched only when a release run released at least one version. A run that only repairs the snapshot file, or stores the final snapshot of a closed edition, sends nothing. Since SEMS-19 the same holds for the republish after a department or category change (`RepublishSnapshotAction`, D52): it releases no version (`versions_released` 0), so it dispatches no `ReleaseCompleted`, no "Public release done" notification and no `release.completed` broadcast. In both cases nothing is sent, so there is no "0 results released" message and Health's last release time moves only on a real release. Known limitation: when a release commits and the file write then fails, the next run repairs the file and no `ReleaseCompleted` is sent for that release ([14-public-ranking.md](14-public-ranking.md)).

## Channels compared

Priority: MVP is in-app realtime and Filament database notifications, both built. R2 is web push and Telegram. Telegram is built (SEMS-60), web push is not. Stretch is Messenger and email. The `NotificationChannel` enum already names all six, so a later adapter adds a listener and not a schema change.

| Channel | MVP? | Cost | Setup difficulty | Failure modes | Notes |
|---|---|---|---|---|---|
| In-app realtime (Laravel Reverb 1.12.0) | MVP, built | Free | Low to medium | Server restart drops sockets. Needs a long-running process and open-file limits. Over 1,000 connections needs `ext-uv`. Staff and volunteer connections total about 120, so the default event loop is enough | Panels use Filament's Echo support (`config/filament.php` `broadcasting.echo`, from the `REVERB_*` values). The PWAs use `@sems/echo` |
| Filament database notifications | MVP, built | Free | Low | Polling delay (30 s) | Safe fallback when sockets fail. Every panel has the bell |
| Web push (webpush channel 13.0.1 + minishlink/web-push 11.0.0) | R2, not built | Free | Medium | iOS needs iOS 16.4 or newer and an installed PWA. Not available in the EU on iOS 17.4 and newer (outside the project's users). Apple rejects requests with a missing or invalid `VAPID_SUBJECT` | Needs PHP extensions curl, mbstring, openssl, optional gmp or bcmath. Not installed |
| Telegram bot (Bot API 10.5, through Laravel's HTTP client, D119) | R2, built in SEMS-60 (D117). Off until the flag is on and a chat id is set | Free. Paid broadcasts are never used | Low | About 1 message per second per chat, 20 per minute per group, about 30 per second overall. 429 responses carry `retry_after`. A member must add the bot to the group. A group upgraded to a supergroup gets a new chat id | Group chat id is a negative number. Privacy mode stays on: groups deliver only commands, replies to the bot and service messages, and it does not block bot sends. No channel package is installed |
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

Summaries are one line and never list scores. The Telegram result block is built apart from the summary and does list them (D219, below). Reasons are cut at 200 characters, correction changes at 5 lines of 60 characters, and a health alert at 280. The `status` is a short label of the type (Submitted, Under review, Verified, Corrected, Rejected, Reopened, Late evidence, Forfeit reported, Locked, Tabulated, Blocked, Unlocked, Rescheduled, Released, Overdue, or the alert severity). The Filament database notification stores the title, body, status, icon and an Open button built from the same message, with the text escaped.

Web push payload stays under about 4 KB (planned, not built). Telegram text stays within the 4,096 character message limit (Bot API 10.5, checked in SEMS-60): a reply drops whole lines and ends with "More not shown." when it would pass 4,096 bytes.

Telegram alert as built (D117). The template planned before SEMS-60 listed the ranks and was not used. Since SEMS-81 this three-line form is kept for alerts that are not about a result (schedule, judging, release, health):

```
<b>[VERIFIED]</b> Basketball (Sports)
Basketball final ranking verified. Public release at 16:05.
2026-intramurals, 14:05
```

Line 1 is the status label in capitals, the event and the category. Line 2 is the summary. Line 3 is the edition and the time in Manila. An **Open** button carries the deep link. The text is sent in HTML parse mode with link previews off, and every stored text is escaped.

Telegram result alerts as built in SEMS-81 (D219), in all four groups. Every alert starts with `<b>[STATUS]</b>`. A submitted, approved or corrected result adds a result block built by `MessageFormatter` from the same `SummaryInput` as the copy summary (`ResultSummaries::forVersion`, D218): `🎯 <b>CATEGORY EVENTS</b>`, the event in capitals (with "FINAL RESULTS" for the final ranking), the round, then for a match the two teams over their scores in a `<pre>` block, "Winner: <b>BC</b> ❤️" (or "Draw") and the periods, or for a ranking one place line per team with its heart. The heart comes from the team fill colour by hue; grey fills give 🤍 or 🖤. Every other result alert is one line: `<b>[REJECTED]</b> Basketball (Men) · Championship Game` (the round, or "Final ranking"). The block names no volunteer or judge. Worked example: EX-N in [09-scoring-rules.md](09-scoring-rules.md).

## Retry, rate limits and fallback

| Rule | Value |
|---|---|
| Prepare, database and broadcast listeners | `tries` 3, backoff 5 s then 15 s, queued with the after-commit option so nothing sends before the transaction commits. Built |
| Telegram | Built (D117). `SendTelegramAlertOnPrepared`: `tries` 10, `maxExceptions` 3, backoff 5 s then 15 s, queued after commit. At most 1 message per second and 15 per minute per chat (`ChatThrottle`, a cache rate limiter, under the 20 limit). A hold or a Telegram 429 releases the job for the `retry_after` seconds. A permanent 4xx (bot removed or blocked, group upgraded to a supergroup) fails the job at once into `failed_jobs`; for an upgrade the error names the new chat id. Other errors are retried |
| Web push | Expired subscriptions (404 or 410) are removed automatically by the channel package. Planned, not built |
| Digest | More than 5 events to one channel in 30 seconds become one digest line (R2). Not built |
| Fallback order for staff | Reverb socket, then Filament database notification polling (30 s), then Telegram, then email. The first three are built. Telegram sends only with the flag on and a chat id set |
| Fallback order for volunteers | Reverb socket while the app is open, then web push (R2), then the app's own status polling every 60 seconds. The socket and the polling are built |
| Delivery log | One row per target and channel attempt with status and error, listed in the admin panel (Notification log) and deleted with the rehearsal edition on reset |
| Rehearsal | Notifications from rehearsal editions never use real Telegram groups or push endpoints (`ChannelPolicy`) |

## Not built

| Item | Where it stays |
|---|---|
| `notification_preferences` and per-user mute | Release 2. The table has no migration ([07-data-model.md](07-data-model.md)) |
| Web push and `push_subscriptions` | Built for volunteers in SEMS-82 (D247), see "SEMS-82 delivery" |
| Telegram per-user linking, private-chat alerts, a Telegram panel page, `/me`, `/alerts`, `/unlink`, `/events`, `/event`, `/team`, `/brackets`, paging by editing a message, an automatic move to a supergroup's new chat id, per-scope command menus | Not built, by decision (D117, D118) |
| Messenger, email | Stretch |
| Digest line | Release 2 |
| Presence channel `presence-coa-queue.{edition}` | Release 2 |

## SEMS-82 delivery (2026-12-05)

The database row is always written. Then `FallbackPlan` gives steps in order; channels of one step go out together, and the next step runs only when none of them delivered. Each attempt is a `notification_log` row (D246).

| Recipients | Step 1 | Step 2 | Last |
|---|---|---|---|
| Staff | Reverb | Email (skipped with the `log` or `array` mailer or no address) | none |
| Volunteers | Reverb and web push | none | The app polls the inbox |
| Judges | Reverb | none | none |

| Topic | As built | Decision |
|---|---|---|
| Telegram | Unchanged and separate: staff group alerts per role (D117) | D246 |
| Web push | `minishlink/web-push` with `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`. Missing keys skip push without an error. A 404 or 410 deletes the subscription. Rehearsal editions never push (`ChannelPolicy`). Payload: title, short body and deep link. The volunteer service worker shows it and opens the link on click | D247 |
| Email | `SendEmailNotificationAction` with `NotificationMail` to the user's address | D246 |
| Assignment notices | `volunteer.assigned` and `volunteer.unassigned`: one per save, listing the rounds | D248 |
| Help desk notices | `help_ticket.opened` to admin, `help_ticket.answered` to the requester | D242 |

## Telegram as built

SEMS-60 (D117 to D119). The Telegram feature (`app/Features/Telegram`) is a read-side feature and an event listener. It owns no table. Its only write is the `notification_log` row, through the Notifications helper `DeliveryAttempt`, which calls `RecordDeliveryAction` ([05-feature-map.md](05-feature-map.md)).

| Part | As built |
|---|---|
| Alerts | One group per staff role. The chat ids are the settings `telegram.chat.tabulator`, `telegram.chat.organizer`, `telegram.chat.publication` and `telegram.chat.admin`, set by an admin on System settings, section "Telegram groups". With no chat id for a role nothing is sent and no log row is written |
| Log rows | Channel `telegram`, `recipient_type` `telegram.<role>`, no `recipient_id`. `skipped` with the rehearsal reason (NTF-04, FR-NTF-012), "Telegram notifications are switched off." or "The Telegram bot token is not set.", else `sent` or `failed` through `DeliveryAttempt` (NTF-07) |
| `health.alert` | Goes to the admin group only, like the in-app alert |
| Bot API client | `TelegramClient`: fixed host `https://api.telegram.org`, connect timeout 3 s, total timeout 10 s, no redirects, JSON POST. Methods used: `sendMessage`, `answerCallbackQuery`, `setWebhook`, `deleteWebhook`, `setMyCommands`, `getUpdates`. A connection failure becomes "Telegram could not be reached for <method>." without the original message, so the token in the URL never reaches a log, `failed_jobs` or `notification_log` |
| Updates | Webhook `POST /api/v1/telegram/webhook` ([08-api.md](08-api.md)), then the queued `HandleTelegramUpdateJob` (`tries` 5, `maxExceptions` 2, backoff 5 s then 15 s; a 429 releases, a permanent 4xx fails). On local machines `sems:telegram:poll` reads updates instead ([23-runbook.md](23-runbook.md#telegram-bot)) |
| Command parsing | Names match `[a-z0-9_]{1,32}`. A mention of another bot is ignored. Arguments are cut at 64 characters. Button data is `v1:<command>[:<argument>]`, at most 64 bytes, and every button press is answered. Each chat may send 20 commands a minute; more are ignored. An unknown command gets "Unknown command. Send /help to see what I can do." |

Commands (registry `TelegramFeatureProvider::COMMANDS`, so `/help`, `/start` and the published menu read one list):

| Command | Answer |
|---|---|
| `/start`, `/help` | A welcome and the command list, with menu buttons |
| `/standings` | Rank, a tie mark, team code and points (the overall score in a percentage edition), "Last updated" in Manila time and one button per team |
| `/medals` | Teams by gold, then silver, then bronze |
| `/department <code or name>` | A team found by its code or a unique part of its name: rank, points, medals, events counted and its placings in the recent results |
| `/results [event]` | The snapshot's `recent` list (the last 20 released final rankings). With no argument, one button each. With an argument, the exact event name first, then a unique part, with buttons when several match. A button carries the snapshot version and answers "This button expired. Send /results again." once a newer version is published. Older results are not reachable from the bot (OI-212) |
| `/schedule [today\|tomorrow\|YYYY-MM-DD]` | The sessions of a Manila day with Previous day and Next day buttons |
| `/live` | Sessions started and not ended, or started today with no end time |
| `/upcoming` | The next 10 sessions, grouped by day |
| `/pending` | Only in the chat set as the tabulator group, checked on every call (D217, SEMS-81; the organizer group lost it). The results in the review queue (event, category, scope, state, age in minutes) and today's scored, non-judged events of the current edition whose session started today and that have no final ranking yet, or only a draft, rejected or discarded version. Elsewhere: "This command works only in the tabulator group linked to SEMS." Only for a sender on `TELEGRAM_AUTHORIZED_USERS` (D120) |
| `/link` | The chat id, the chat kind, the roles whose alerts the chat gets, and how an admin links it. Only for a sender on `TELEGRAM_AUTHORIZED_USERS` (D120) |

The standings, medal, department and result commands read only the newest released public snapshot through PublicRanking's `ShowPublishedSnapshotAction`, the same document as the public page. While the standings curtain is on (D101 to D106) they answer "Standings are hidden" with the headline, the message and the reveal time; `/results` still lists `recent`, which stays public under the curtain (OI-198). Before the first release they answer "No standings yet. Standings appear after the first verified result is released." The schedule commands read the Events contract `PublicSchedule`, the same source as `/schedule`. Session lines show the time, event, category, round or session label, venue and teams, and a two-team session as "A vs B". Since SEMS-67 the scheduled rounds are listed beside the sessions, a match round reads "CEAT vs SHS" or "Winner of Round 1 vs Winner of Round 2" while a side is not known, and the category carries the event span only for a multi-day event, for example "Basketball (Men) (Sports, Day 1 to Day 5)" (D133, D137). Scores and round results are never shown.

## Messenger and Telegram: findings and recommendation

| Question | Finding | Source quality |
|---|---|---|
| Can a Telegram bot post into a group | Yes, if added to the group. Limits above | Official Bot FAQ |
| Can a Messenger Page bot post into an existing group chat | The Messenger Platform overview does not describe it. It says a person must initiate the conversation, and the standard window is 24 hours with the Human Agent tag extending to 7 days. One search result (an older news article title) mentions bots in groups, but it predates the current platform | Official overview, not conclusive for groups. Group posting could not be confirmed |
| Recommendation | Use Telegram for group posts. Keep Messenger as Stretch with no commitment | Built in SEMS-60 (D117). Whether SSG, COA and TVP use Telegram groups is still OI-12 |

**Challenge:** if SSG, COA and TVP use a Messenger group today, adopting Telegram means each org must create or join its own Telegram group with the bot in it (one group per role, D117). That is a people change, not a code change. The system works without any chat app because in-app notifications and the TVP feed are the core path.
