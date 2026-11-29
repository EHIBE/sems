# 12 Realtime and offline sync

| Field | Value |
|---|---|
| Topic | Reverb channels, how staff and PWAs stay current, and how the two PWAs queue work offline and sync safely |
| Answers | Which channels exist and who may join. How a missed message is recovered. How the outbox, photos, retries and conflicts work. What browsers can and cannot do |
| Owns IDs | Rules `RT-01` to `RT-06`, `OFF-01` to `OFF-12` |
| Decisions | D4 (PWAs offline-capable), D26, D28, D32, ADR-06, ADR-09, ADR-12 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [08-api.md](08-api.md), [11-verification-and-audit.md](11-verification-and-audit.md), [13-notifications.md](13-notifications.md), [03-non-functional-requirements.md](03-non-functional-requirements.md) |
| Status | Checked against the code 2026-11-01. Verified with fakes only: not on a phone, IndexedDB, a real websocket or nginx (S3, S5). Channel names as of 2026-11-09 (SEMS-33, D55). The round fields of SEMS-67 parse in old and cached responses, and old queued items still sync, as of 2026-11-28 (D134, D135). The bracket page poll added to RT-05 on 2026-11-30 (SEMS-70, D155). History in [30-change-log.md](30-change-log.md) sections L, R, AM and AP |

## Realtime with Reverb

Reverb 1.12.0 runs as its own process (`php artisan reverb:start`, supervisor program `sems-reverb`, loopback port 8080). Browsers reach it through nginx at `/app` over WSS. Only private channels exist. The server publishes with the `reverb` broadcast driver (`BROADCAST_CONNECTION=reverb`), through `Illuminate\Broadcasting` and the Pusher protocol.

| Channel | Type | Who | Messages published |
|---|---|---|---|
| `role.tabulator.{edition}` | private | Tabulators (NDDU: COA members) | Every notification type except `health.alert` |
| `role.organizer.{edition}` | private | Organizers (NDDU: SSG officers) | Every type except `result.under_review`, `result.late_evidence` and `health.alert` |
| `role.publication.{edition}` | private | Publication staff (NDDU: TVP staff) | `result.submitted`, `result.under_review`, `result.approved`, `result.corrected`, `result.rejected`, `result.reopened`, `result.locked`, `forfeit.reported`, `judging.round_locked`, `judging.round_tabulated`, `schedule.changed`, `release.completed` |
| `role.admin` | private | Admins and super admins (NDDU: JPG) | `health.alert` |
| `user.{id}` | private | One staff user or volunteer | The messages for that user (a volunteer's confirmation, review, approval, correction, rejection, forfeit and schedule messages), and `database-notifications.sent`, an empty message that makes the Filament bell refetch |
| `judge.{assignment}` | private | One judge seat | `judging.round_locked` (confirmation), `judging.unlocked`, `schedule.changed` |
| `presence-coa-queue.{edition}` | presence (R2) | Tabulators | Who is online and who claimed what. Not built |

Until SEMS-33 the role channels were `role.coa.{edition}`, `role.ssg.{edition}`, `role.tvp.{edition}` and `role.jpg`. The message name is the notification type (`result.approved`). The payload is the notification object of [13-notifications.md](13-notifications.md): `type`, `edition`, `event`, `category`, `status`, `summary`, `url`, `occurred_at`. A judge message never carries scores, totals or other judges' progress (NTF-08).

| ID | Rule |
|---|---|
| RT-01 | Authorisation lives in `routes/channels.php`, which registers the six channel classes of `app/Features/Notifications/Broadcasting`. A role channel admits a signed-in staff user of that role when the edition exists. `role.admin` admits `admin` and `super_admin` (`ActorData::hasRole`, D57). `user.{id}` admits only that id, and only for a user (not a judge). `judge.{assignment}` admits only a judge token that holds `judge:event:{id}` for the event of that seat and belongs to the seat's judge. A volunteer token is refused on every staff channel. Tests: `app/Features/Notifications/Tests/Feature/BroadcastAuthEndpointsTest.php` |
| RT-02 | Panels authenticate `/broadcasting/auth` with the session and PWAs with the bearer token, on one route: `bootstrap/app.php` registers the route (`POST` and `GET`) with the middleware group `web`, `auth:web,sanctum` and `EnsureUsableStaffAccount`. The last one answers 403 for an account that is deactivated or must change its password, even while its session or remember cookie still works (ADR-41). Spike S1 therefore resolved to one route, and a test proves there is no second one under `/api`. The apps send to it through the literal `BROADCASTING_AUTH_PATH` of `@sems/api-client`, because the framework route has no name and Wayfinder cannot generate a function for it. `tests/Feature/Shared/BroadcastingAuthPathTest.php` reads the literal and fails when it is not a registered `POST` route. The route is in the `web` group, so the request-forgery middleware applies. A PWA POST that carries only a bearer token passes through the `Sec-Fetch-Site: same-origin` allowance of that middleware, which a browser sends for a same-origin fetch. The test suite cannot exercise this (the middleware skips itself under unit tests), and it was not checked in a real browser |
| RT-03 | `BroadcastNotification` implements `ShouldBroadcastNow` and is dispatched from a queued listener, so the publish happens in a worker and never in the request. `DatabaseNotificationsStored` implements `ShouldBroadcast` (queued, 3 tries, backoff 5 then 15 s). Both are `ShouldDispatchAfterCommit`. The queue worker must be running |
| RT-04 | Echo reconnects automatically. After a reconnect the client fetches state since its last seen cursor, so a missed socket message never causes a missed status. The history endpoint accepts a `since` date ([08-api.md](08-api.md)). While the socket is not connected the volunteer app also polls every 60 seconds |
| RT-05 | Staff panels use Filament's built-in Echo support: `config/filament.php` sets `broadcasting.echo` from the `REVERB_*` environment values (the block is null when `REVERB_APP_KEY` is empty) with `authEndpoint` `/broadcasting/auth`. Every panel also enables database notifications with polling every 30 seconds, which stays on as the fallback. Since SEMS-70 the bracket page of each panel polls every 10 seconds while the tab is visible (`wire:poll.10s.visible`) and shows "Updated hh:mm, Manila time". The poll pauses during a preview or what if and the page reads "Live updates paused". There is no broadcast channel for brackets (D155) |
| RT-06 | The public page opens no sockets. Polling a cached snapshot avoids holding thousands of open sockets ([14-public-ranking.md](14-public-ranking.md)) |

Client libraries: `laravel-echo` 2.6.1, `@laravel/echo-vue` 2.6.1 and `pusher-js` 8.6.0 (Reverb speaks the Pusher protocol), wrapped by the workspace package `@sems/echo`. The wrapper builds one Echo client per sign-in (`createEcho`), subscribes to private channels only (`subscribeUser`, `subscribeJudge`), exposes the connection state and a reconnect hook, and authorises each channel with its own handler: `POST /broadcasting/auth` with the bearer token, `credentials: 'omit'`, a 10 second timeout, and a typed error (`no-token`, `unauthenticated`, `forbidden`, `rejected`, `network`, `timeout`, `malformed`) for each failure. A `401` calls the app's sign-out hook. The connection comes from `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT` and `VITE_REVERB_SCHEME`, and a missing value puts the app in the `unavailable` state (it then relies on polling). The judge app loads the realtime module lazily. Sockets total about 120 (staff, volunteers and judges), so the default event loop is enough. Over 1,000 connections would need the `ext-uv` loop. Reverb allows only the host of `APP_URL` as an origin, pings every 60 seconds and has a 30 second activity timeout ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

## Offline model for the PWAs

Both apps are built on `@sems/offline-queue`. The volunteer app uses the database `sems-volunteer` and the judge app `sems-judge-offline`, so the two never share a store.

| ID | Concern | Design |
|---|---|---|
| OFF-01 | App shell | `vite-plugin-pwa` 2.0.0 with the `injectManifest` strategy. The worker is hand-written (`src/sw.ts`): it precaches the build manifest into a cache named after a hash of the manifest, answers navigations inside the app scope with the cached `index.html`, serves precached assets from the cache, and deletes older shell caches on activate. It caches no API response. API data lives in IndexedDB. Scopes are `/volunteer/` and `/judge/` |
| OFF-02 | Update flow | `registerType: 'prompt'`. `workbox-window` reports a waiting worker, the app shows an "Update available" banner, and the worker takes over only on the user's `SKIP_WAITING` message. No silent reload during data entry |
| OFF-03 | Local database | Dexie 4.4.6 over IndexedDB, schema version 1. Tables: `outbox` (`++seq`, unique `uuid`, `owner`, `[owner+state]`, `[owner+eventId]`), `blobs`, `events_cache`, `results_cache`, `meta`. The session is kept in `meta`, so a reload or an offline start keeps the user signed in until sign-out. As built the volunteer session holds the token, owner, expiry, user id and the profile (name, username, department code and name, the password-change flag), and the judge session holds the token, owner, expiry, handle, name, event and assignment. Sign-out removes the session and the active-owner pointer only: cached events and results, the privacy acknowledgement and the outbox items stay on the device. A sent item keeps its row and the server's answer for 7 days before the sync engine prunes it, and its photo blob is deleted when it is sent ([18-privacy.md](18-privacy.md), OI-61) |
| OFF-04 | Outbox item | `seq`, `uuid` (also the `Idempotency-Key`), `owner`, `kind` (`result`, `attachment`, `forfeit`, `forfeit_attachment`, `judge_scores`, `judge_lock`), `eventId`, `payload`, `blobRef`, `dependsOn` (the uuid of the parent item), `coalesceKey`, `state` (`queued`, `sending`, `sent`, `failed`, `needs_fix`), `attempts`, `lastError`, `lastErrorDetails`, `nextAttemptAt`, `response`, `createdAt`, `updatedAt`, `sentAt`. Every record read back from IndexedDB is validated with Zod and an invalid one is refused |
| OFF-05 | Photos | Stored as Blobs in the `blobs` table, referenced by `blobRef`. Resized client-side with a canvas: longest edge 1600 px, JPEG quality 0.7, then 0.6, 0.5 and 0.4 until the file is at most 1.5 MB (target 300 to 500 KB, FR-VOL-006). Only JPEG and WebP, at most 3 per result. No extra dependency |
| OFF-06 | Sync engine | Single flight per owner, guarded by the Web Locks API (`ifAvailable`, with an in-process lock where the API is missing) so two tabs do not both send. Items go FIFO per event, a child waits until its parent is `sent`, and a `judge_lock` waits while a `judge_scores` item of the same event needs a fix. Backoff 2, 5, 15, 30, 60 s with a random spread of plus or minus 20 percent. A `Retry-After` is honoured up to 900 s. At most 500 items per run |
| OFF-07 | Triggers | App open, the `online` event, tab becomes visible, manual **Sync now**, a 30 s timer while visible, and a wake-up at the next retry time. Background Sync is **not** registered. The design never depended on it |
| OFF-08 | Ordering of a result | 1) create the result with `photos_expected = n`. 2) upload each photo with its own idempotency key, as a child item of the result. The tabulator sees "photos pending" until all arrive |
| OFF-09 | Photo failure | A tabulator can approve only after the photos arrive, or after recording a photo waiver with a reason ([11-verification-and-audit.md](11-verification-and-audit.md)) |
| OFF-10 | Owner binding | The outbox stores the owner: `volunteer:{userId}` for a volunteer, `judge:{eventId}:{handle}` for a judge, because a judge token is per event (D32). Items sync only under the same owner's token. Another login on the same device sees an empty outbox and the old items stay |
| OFF-11 | Token expiry | A 401 during sync pauses the queue and asks the owner to sign in again. Idempotency keys stay valid, and the engine resumes after sign-in |
| OFF-12 | Clock | `client_created_at` is display only. The server stamps `submitted_at` |

How a failure is classed (`classifyFailure`): no connection, `408`, `425`, `429` and every `5xx` are retried with backoff and the item stays queued. `401` pauses the queue. Everything else (`403`, `404`, `409`, `413`, `415`, `422`) moves the item to `needs_fix` with the server's reason and field errors kept on the item, and the owner corrects or discards it.

Storage safety: the app calls `navigator.storage.persist()` at sign-in where supported (web.dev: persistent storage prevents eviction unless the user clears it). It warns at 40 MB of queued photos and when the queue is non-empty and unsynced for 24 hours (FR-VOL-015, NFR-OFF-002). The volunteer app checks every 60 seconds.

**Stale responses and cached records.** After the TB-11 review pass the Pinia loaders of both apps (volunteer: home, event, status and history. judge: rounds and round) carry a generation counter. `reset()` increases it, and a response that resolves after a sign-out or a user switch, or under another runtime, is dropped instead of written into the store. A cached record that fails its Zod schema is a cache miss: `readValid` in `@sems/offline-queue` removes the record and returns null, the listing of cached records removes an invalid one, and the two session vaults return null for a session record that fails its schema. The table layout did not change, so the Dexie schema version stays at 1. Three stores are outside the guard (OI-85). The judge `useSessionStore.rememberAssignment` can write the old session back if a sign-out lands during its await. The volunteer `useResultFormStore` and `useForfeitStore` have no generation counter, because their `open()` resets them first.

A volunteer edit inside the edit window sends `PUT /volunteer/results/{version}` with `expected_version_number`. The server creates a new version and returns it (D26). The client marks the old outbox item `sent` and replaces its local copy with the response. The window is 10 minutes. The app counts it from a constant, and the server's `submissions.edit_window_minutes` setting is authoritative, so a changed setting shows only as a refusal until the app is updated.

A result for a round carries `round_id`. A result for the final ranking carries `round_id: null` (D28).

**Round fields and old copies (SEMS-67).** The volunteer schemas in `@sems/api-client` give every new field a default (`whole_event`, `days`, the assigned `rounds` with `format`, schedule and `sides`), so a response from an older server and a copy cached before the update still parse. The cache is not wiped and the Dexie schema version stays at 1. A match result is queued in the same payload shape as any round result (D135), so items queued before the update still sync, and old drafts still load. A queued result for a round the volunteer is no longer assigned to gets `404` and goes to `needs_fix`, like an event that is no longer assigned (D134).

**Judge app.** Scores are drafted on the device (`draft:{round}` in `results_cache`) and saved to the outbox as one coalesced `judge_scores` item per round after an 800 ms pause. The round list and the lock state are refreshed every 30 seconds while online. The lock is a `judge_lock` item that runs after the scores. A locked round is read-only on the device until a tabulator unlocks it, which arrives as `judging.unlocked` on the judge channel and in the next refresh.

## Offline flow

```mermaid
flowchart TD
    A[Volunteer fills result form] --> B{Online?}
    B -- Yes --> C[POST with Idempotency-Key]
    B -- No --> D[Save to IndexedDB outbox with UUID]
    D --> E[Show Queued badge]
    E --> F{Connection back or app reopened?}
    F -- Yes --> C
    C --> G{Server answer}
    G -- 201 or replay 200 --> H[Mark Sent, remove from queue]
    G -- 409 version conflict --> I[Show conflict screen, keep local copy as Needs fix]
    G -- 422 validation --> J[Show errors, keep in queue as Needs fix]
    G -- 401 --> K[Pause queue, ask owner to sign in]
    G -- 5xx or timeout --> L[Backoff retry, keep queued]
```

## Conflict matrix

| Local action | Server state | Result | Problem type |
|---|---|---|---|
| Create result | No version yet in the scope | 201, normal | none |
| Create result (replay) | Same key exists | 200 with the original response and `Idempotency-Replayed: true` | none |
| Create result, new key, same `client_uuid` and content | A version with that `client_uuid` exists | 201 with the existing version, no second row | none |
| Create result, same key, different payload | Key exists | 422 | `idempotency-key-reused` (PT-04) |
| Create result | A version for the scope is already Submitted, Under review or Approved | 409 with `current`. The app keeps the local copy as `needs_fix` and shows the state from `current` | `version-conflict` (PT-03) |
| Create result | The event is locked or the edition is closed | 409 with `retryable: false` | `version-conflict` (PT-03) |
| Edit result | Version still Submitted, `expected_version_number` matches, inside the window | 200, a new version is returned | none |
| Edit result | Under review or Approved, or a newer version exists | 409 with `current`. The edit is kept as `needs_fix` | `version-conflict` (PT-03) |
| Edit result | Edit window closed | 403 with the detail `edit-window-closed` | `forbidden` (PT-02) |
| Forfeit report (replay) | Same key exists | 200 with the original response | none |
| Judge scores | Round unlocked, revision current | 200 upsert | none |
| Judge scores | Round locked, or the revision is older than the server's | 409. The app shows the round is locked | `round-locked` (PT-06) |
| Judge scores | The revision is ahead of the server | 422 on `revision` | `validation-failed` (PT-05) |
| Judge lock | A score is missing | 422 | `validation-failed` (PT-05) |
| Judge lock (replay) | Already locked at this revision | 200, no change | none |
| Attachment upload | Result already Approved or Locked | 201, accepted as late evidence, the tabulators are notified | none |
| Attachment upload | More than 3 photos, or the result is not awaiting review or official | 422 or 409 | `validation-failed` (PT-05) or `version-conflict` (PT-03) |
| Attachment upload | Over 1.5 MB, or not JPEG or WebP | 413 or 415. The item goes to `needs_fix` | `payload-too-large` (PT-09), `unsupported-media-type` (PT-10) |
| Forfeit report or attachment upload | The edition is closed, or the volunteer is no longer assigned | 409 with `retryable: false`, or 404. The item goes to `needs_fix` | `version-conflict` (PT-03), `not-found` (PT-07) |
| Any sync call | Token expired or revoked | 401. Queue pauses | `unauthenticated` (PT-01) |
| Any sync call | Event not assigned, or record not the owner's | 404. The item goes to `needs_fix` | `not-found` (PT-07) |
| Create or edit result | The volunteer is not assigned to that round, or not to the whole event for a final ranking (SEMS-67, D134) | 404. The item goes to `needs_fix` | `not-found` (PT-07) |
| Create result for a match round | A side is still unresolved, or the entries are not a win, a draw or a walkover of the two sides (D135) | 422. The item goes to `needs_fix` | `validation-failed` (PT-05) |

## Capacity, with the arithmetic

NFR-OFF-001 asks the queue to hold at least 200 items with up to 3 photos each. NFR-OFF-002 tells the team to plan iOS storage at 50 MB.

| Quantity | Value |
|---|---|
| One item with 3 photos at 300 to 500 KB | 0.9 to 1.5 MB, 1.2 MB at the midpoint |
| 200 items | 180 to 300 MB |
| Items that fit in the 50 MB iOS planning figure | about 41 at the midpoint, about 33 at the worst case |
| Warning threshold (NFR-OFF-002) | 40 MB, about 33 items |

The two requirements cannot both hold on iOS under the planning figure. The 200-item target is achievable on Chromium, where quotas are large. This is open item OI-59. Until it is decided, plan for the lower figure on iOS, warn at 40 MB, and let spike S3 measure real devices. The app implements the 40 MB warning and the 24 hour stale-queue warning. Neither the iOS capacity nor the real-device behaviour was measured in TB-11.

## Browser limits and honesty

- Background Sync has no support on Safari or Firefox (caniuse: 76.66% global support, Chrome and Edge yes). The design does not depend on it and the apps do not register it.
- iOS web push needs iOS 16.4 or newer and an installed PWA. Web push is Release 2 and not built.
- iOS storage figures conflict across sources: about 50 MB planning figure from one, about 1 GB from another, and a 7-day eviction rule that does not apply to installed PWAs per web.dev. The design assumes the lowest figure and tells volunteers to install the app to the Home Screen.
- A dedicated test on a real iPhone and a real low-end Android phone is the Phase 0 spike S3 ([21-delivery-plan.md](21-delivery-plan.md)). It has not been run. The frontend tests run without a DOM and without an IndexedDB implementation. The sync logic is tested against in-memory stores that pass a shared contract suite, while the Dexie-backed stores are tested only for their schema, row validation and error mapping. Their reads and writes have never run against a real IndexedDB.
