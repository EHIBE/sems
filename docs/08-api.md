# 08 API

| Field | Value |
|---|---|
| Topic | The `/api/v1` REST API used by the two PWAs, its conventions, errors, endpoints and payloads |
| Answers | Which endpoints exist and who may call them. How errors look. How idempotency, concurrency, rate limits and pagination work. What a judge response may contain |
| Owns IDs | Rules `API-01` to `API-12`, problem types `PT-01` to `PT-11` |
| Decisions | D18, D28, D32, D35, D134, D135, D150, D152, D153, D193, D195 to D197, D199, D201 in [26-decisions.md](26-decisions.md) |
| Related | [07-data-model.md](07-data-model.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md) |
| Status | SEMS-82 added five routes on 2026-12-05 (section "SEMS-82 routes"): push key, push subscribe and unsubscribe, maintenance banner and staff documents (D241, D247, D252); `categories[]` left the snapshot (D233). Matches the 23 `/api/v1` routes and the routes outside it as of 2026-11-09. SEMS-80 added no route on 2026-12-03: the released snapshot may carry `categories[]` and `/` has the optional prop `upcoming` (D212, D214). (SEMS-33 added `GET /branding` and `GET /branding/{file}`, and renamed department fields to team fields, D56, D58). SEMS-45 added `GET /schedule` on 2026-11-12 (D64). SEMS-60 added `POST /telegram/webhook` on 2026-11-25 (D119). SEMS-67 added fields only on 2026-11-28: the assigned rounds and day span in the volunteer assignments and event, and the match result rules (D134, D135). SEMS-70 added refusals only on 2026-11-30: a typed final ranking of a generated event (`403`), a draw in an elimination match and a result for a Grand Final Reset that is not needed (`422`), with no new route or field (D150, D152, D153). SEMS-77 on 2026-12-02 added no route or field: a tiebreaker round lists only its tied entries (D187). SEMS-78 on 2026-12-03 added no route: the optional `period_scores` on result entries, `periods` on the volunteer event and `is_deciding_match` on its rounds, and labelled sides read "CODE (label)" (D195, D196, D199). SEMS-79 on 2026-12-03 added no route: the optional criterion `maximum` in the judge round and a 422 per criterion over it (D201). History in [30-change-log.md](30-change-log.md) sections L, R, AJ, AM, AP, AU and AV |

## Scope

REST over JSON at `/api/v1`, used by the volunteer PWA and the judge PWA. Staff actions run through Filament (Livewire), not this API, which keeps the attack surface small. There is no verification route in the API at all, so verification is never reachable with a PWA token. If a staff REST route is added later (for example for verification), it must live in a tabulator-only group behind session authentication and call the same Action classes.

One route is called by Telegram, not by a PWA: `POST /api/v1/telegram/webhook` (SEMS-60, D119). It takes no token and is guarded by the secret header instead (see [Public and operations](#public-and-operations)).

The public pages do not use the API. The page `/` does not use it for its normal path. It reads the static snapshot at `/board/standings.json` (see [14-public-ranking.md](14-public-ranking.md)). `GET /api/v1/public/standings` serves the same payload from the application as a fallback.

Besides the public pages, two routes sit outside `/api/v1` by design: `/broadcasting/auth`, which Echo calls, and the staff photo route `GET /staff/attachments/{attachment}`, which uses the panel session. The `api/*` paths render exceptions as problem+json, and a guest on a protected one gets `401` problem+json even when the request has no `Accept` header (the guest redirect is off for `api/*`, `staff/*` and `broadcasting/*`). The `staff/*` and `broadcasting/*` paths answer a guest with a plain `401`. Both outside routes also run `EnsureUsableStaffAccount`: an account that is deactivated, or that must change its password, gets `403` there even while its web session or remember cookie still answers (ADR-41).

## Conventions

| ID | Topic | Rule |
|---|---|---|
| API-01 | Auth | `Authorization: Bearer <Sanctum token>`. Tokens carry abilities and an expiry (volunteer 14 days, judge the latest end over the event's sessions and rounds plus 6 hours, D42, D138). The expiry is worked out in Asia/Manila and persisted in UTC, so the server ends a judge token at the instant D42 names. The token text starts with `sems_` |
| API-02 | Content type | `application/json`. Photos use `multipart/form-data` with the file in the field `photo` |
| API-03 | Time | ISO 8601 with offset `+08:00` in responses (Asia/Manila). Requests accept any offset (`client_created_at`, `since`). Storage is UTC |
| API-04 | Ids | Numeric ids in URLs (the route patterns accept digits only). Client-generated UUID v4 for `client_uuid` and `Idempotency-Key` |
| API-05 | Errors | RFC 9457 problem details, `application/problem+json`, with `type`, `title`, `status`, `detail`, and the extensions listed under [Problem types](#problem-types). Full detail goes to logs, never to the client. Every response carries an `X-Request-Id` header, and a 500 body repeats it as `request_id` |
| API-06 | Pagination | Cursor pagination for lists that grow (the volunteer result history). `limit` defaults to 25 and is at most 100. The page carries `meta.next_cursor`. Short lists (assignments, rounds) are not paginated |
| API-07 | Versioning | Path version. A breaking change needs `/v2` and is never made without asking |
| API-08 | Idempotency | `Idempotency-Key` header (UUID v4) is required on every POST that creates a result, a forfeit report or an attachment. A missing or malformed key is `422` `PT-05` with the error on `Idempotency-Key`. Same key, same actor, same route and same payload returns the stored response with `200` and the header `Idempotency-Replayed: true`. Same key with a different payload, actor or route returns `422` `PT-04`. Only successful JSON responses are stored, so a failed request can be retried with the same key. Two requests with the same key at the same moment queue on a lock for up to 5 seconds, then the second gets `409` `PT-03` with `retryable: true`. Keys are kept 7 days |
| API-09 | Concurrency | `expected_version_number` is sent on `PUT /volunteer/results/{version}`. A mismatch returns `409` `PT-03` with `current` (`version_number`, `state`). Judge scores carry a `revision` that must equal the server's current revision |
| API-10 | Scoped binding | Records are looked up through the actor. An event the volunteer is not assigned to, a result version or attachment that is not theirs, and a round that is not in the judge's event return `404`, not `403`, so ids cannot be probed. The denied attempt is written to the audit log |
| API-11 | Rate limits | See the table below. A limited request returns `429` `PT-08` with `Retry-After` and `retry_after` |
| API-12 | CORS | Not needed, everything is one origin. `config/cors.php` covers `api/*` with no allowed origins, methods or headers, and `supports_credentials` off |

Rate limits (named limiters in `App\Shared\Http\RateLimiters`, values in `config/sems.php`):

| Surface | Limiter | Limit |
|---|---|---|
| Login (volunteer and judge) | `sems-login` | 5 per minute per IP and 5 per minute per lowercase username or handle |
| Judge PIN | `LoginJudgeAction` | 5 consecutive failures per handle, then locked for 15 minutes (900 s). An organizer or an admin can unlock and reset, and a PIN reset also clears the lockout (D121) |
| Writes | `sems-api-write` | 60 per minute per token hash once the request is authenticated, per IP otherwise (a bearer string that does not authenticate gets no bucket of its own) |
| Reads | `sems-api-read` | 240 per minute per token hash once the request is authenticated, per IP otherwise |
| Telegram webhook | `sems-telegram-webhook` (`RateLimiters::TELEGRAM_WEBHOOK`, SEMS-60) | 300 per minute per IP |

nginx adds its own request-rate zones in front ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

## Authentication flows

**Volunteer.** `POST /auth/volunteer/login` with `username` and `password` returns a token with ability `volunteer`, its expiry, its abilities and the profile (`user`). The username is lower-cased before the lookup. An unknown username, a wrong password, an inactive account and a non-volunteer role all give the same `401` and the same message, and each writes a failed-login audit row. A user with `must_change_password` can call only `GET /me`, `POST /me/password` and `POST /auth/logout`. Every other volunteer route answers `403` with the detail `password-change-required` until the password is changed (FR-ACC-008). Changing the password revokes the user's other tokens and keeps the current one, and leaves web sessions alone because the API path carries no session id (a panel password change ends the other web sessions, ADR-43). Deactivation revokes all tokens and ends the web sessions (FR-ACC-010).

**Judge (D32).** `POST /auth/judge/login` with `handle` and `pin`. The handle is upper-cased. The server finds the judge by handle, checks the PIN against each of that judge's active assignments, and on a match issues a token with ability `judge:event:{id}` for that one event. A judge assigned to two events logs in once per event with each event's PIN. There is no event picker on the login screen, so the login reveals nothing about events. The response carries the `assignment_id` of the seat, which the judge app needs for its realtime channel (`judge.{assignment}`).

Lockout and enumeration:

1. Failed attempts are counted per handle. For a real handle the counter is persisted in `judges.failed_attempts` and `locked_until`, under a row lock. For an unknown handle the same count is kept in the cache, keyed on a hash of the handle and remembered for 30 days, so it does not decay sooner than the persisted counter of a real handle, which never decays on its own.
2. After 5 failures the response is the same for real and unknown handles: `429` with `Retry-After` and one generic message. This satisfies FR-ACC-007 (a lockout and an unlock time) and the rule that login failures never reveal whether a handle exists.
3. A wrong credential always returns the same `401` message, whatever the cause. A handle with no active assignment is answered like a wrong PIN. A right PIN whose event's sign-in window has ended gets `403` `forbidden` with the `detail` `sign-in-window-closed` (D122); only the holder of the right handle and PIN can reach that answer. It does not count toward the lockout and is audited with reason `assignment_expired`, so a judge is never locked out for a right PIN (D53).
4. A successful login resets the counter, and so do an unlock and a PIN reset (D121). An audit row is written for each failure and for each lockout.

A lockout can be triggered by someone who knows a handle. An organizer or an admin can unlock a judge, and the limiter also throttles per IP. This is recorded as abuse case AB7 in [17-security.md](17-security.md).

## Endpoints

Paths are relative to `/api/v1` unless noted. "Password changed" means the `EnsurePasswordChanged` middleware (`403` `password-change-required` otherwise). Every route is behind the `api` middleware group and a named rate limiter. All endpoints in the tables exist.

### Authentication and profile

| Method and path | Route name | Auth | Success | Purpose |
|---|---|---|---|---|
| `POST /auth/volunteer/login` | `api.auth.volunteer.login` | None | `200` | Username and password. Returns token, expiry, abilities and profile |
| `POST /auth/judge/login` | `api.auth.judge.login` | None | `200` | Handle and PIN. Returns a token for the one matching event |
| `POST /auth/logout` | `api.auth.logout` | Any valid token | `204` | Delete the current token. `403` if the token belongs to another actor |
| `GET /me` | `api.me` | Any valid token | `200` | Actor profile and the abilities of the token. A judge token returns `kind: judge` |
| `POST /me/password` | `api.me.password` | `volunteer` | `204` | Body `current_password` and `password`. The only call besides `/me` and logout that a user with `must_change_password` may make (FR-ACC-008). Staff change theirs in the panel |

### Volunteer

All need the `volunteer` ability and a changed password.

| Method and path | Route name | Success | Purpose | Idempotency |
|---|---|---|---|---|
| `GET /volunteer/assignments` | `api.volunteer.assignments` | `200` | Assigned events, each with its assigned rounds. Optional `bucket=today\|upcoming\|finished`. Since SEMS-67 the server buckets each assigned round by its own start, and an event is in a bucket when its whole-event scope or any assigned round falls there. Body `{ "data": [...] }` | n/a |
| `GET /volunteer/events/{event}` | `api.volunteer.events.show` | `200` | Event, entries, sessions, rounds, points table (read-only), latest version state per scope. Since SEMS-67 `rounds` and `latest` hold only the rounds assigned to the volunteer, plus the judged rounds when the volunteer covers the whole event (D134). `404` when not assigned | n/a |
| `POST /volunteer/events/{event}/results` | `api.volunteer.results.store` | `201` | Create a result version directly in state Submitted. `round_id` set means a round result, null means the final ranking (D28) | `Idempotency-Key`, plus the unique `client_uuid` |
| `PUT /volunteer/results/{version}` | `api.volunteer.results.update` | `200` | Edit inside the edit window. Needs `expected_version_number`. It creates a **new** version that supersedes the old Submitted one and returns it (D26) | `expected_version_number`, and `client_uuid` when sent |
| `POST /volunteer/results/{version}/attachments` | `api.volunteer.results.attachments.store` | `201` | Upload one photo (`photo`). Owner only | `Idempotency-Key` |
| `POST /volunteer/events/{event}/forfeit-reports` | `api.volunteer.forfeit-reports.store` | `201` | Report a forfeit (`event_entry_id`, `reason`) | `Idempotency-Key` |
| `POST /volunteer/forfeit-reports/{report}/attachments` | `api.volunteer.forfeit-reports.attachments.store` | `201` | Upload the optional photo of a forfeit report (FR-VOL-013). Owner only | `Idempotency-Key` |
| `GET /volunteer/results` | `api.volunteer.results.index` | `200` | History, cursor paginated, own results only, newest change first. With `since` (a date) it lists the versions changed at or after that moment, oldest first, which the app uses to catch up after a Reverb reconnect. `limit` defaults to 25 and is at most 100. Versions in staff-only states (draft, reopened, discarded) are never listed. Body `{ "data": [...], "meta": { "next_cursor", "latest" } }` | n/a |
| `GET /attachments/{attachment}` | `api.attachments.show` | `200` | Stream the photo (`Cache-Control: private, no-store`, `nosniff`). The owner only, `404` otherwise | n/a |

Rules the create call enforces, in this order: the event exists and the volunteer is assigned to the exact scope, that is the round for a round result or the whole event for the final ranking (`404`, with an `auth.denied` audit row, reason `submissions.not_assigned`, D134; the edit call checks the same), the event is scored (`422` on `event_id`), the event is not locked and the edition is not closed (`409`, `retryable: false`), a round belongs to the event (`422` on `round_id`), since SEMS-70 a Grand Final Reset that is not needed is refused (`422` on `round_id`, "This match is not needed: the winners bracket champion already won the grand final.", D150), a typed final ranking of an event with a generated competition format is refused (`403` `forbidden`, "The final ranking of a bracket or round robin event is built from its approved matches.", with an `auth.denied` audit row, reason `submissions.bracket_ranking_is_automatic`, D152; only the system actor submits it), judged events and judged rounds are refused (`403`, they are produced by the tabulation), the content validates (`422`, which for a match round adds the match rules below), and no other version holds the scope (`409` with `current`). A repeat of the same `client_uuid` and content returns the existing version. The forfeit report call runs the first three checks of that list (`SubmissionPreconditions::event`), so a closed edition refuses it with `409` like a result. A photo upload for a result or for a forfeit report (`SubmissionPreconditions::attachable`) checks the assignment again (`404`) and then that the edition is open (`409`, `retryable: false`). It does not check the event lock, so late evidence for a locked event still arrives.

A match round (SEMS-67, D135) takes the same payload with exactly two entries, one per side. A win: the competing ranks 1 and 2. A draw: both rank 1. A walkover: the winner competing with rank 1, and the absent side `forfeit`, `no_show` or `disqualified` with no rank and no score. `raw_score` is the optional score per side (0.5 for chess, set counts for volleyball), and set detail goes in `remarks`. `ResultContentValidator` refuses with `422` any entry that is not one of the two sides, an outcome that is none of the three, and any submission while a side is unresolved ("This match waits for winner of Round 1 before it takes a result."). Since SEMS-70 a draw in an elimination match (a generated round of the winners, losers, grand final or Battle for Third bracket) is refused with `422` on `entries`: "An elimination match needs a winner. Enter who won, or a walkover." A round robin match still takes a draw (D153). The create and edit calls run the same checks. Generated rounds reach the volunteer as ordinary match rounds, and the payload has no new field. Round results never change standings (D12).

Since SEMS-78 (D195, D196) each entry may carry `period_scores`, a list of whole numbers 0 to 999, at most 10. The key is optional and backward compatible: it is required only when the event has periods (`periods` is not null on the volunteer event). On such an event a match result is refused with `422` on `entries` when a side has no periods ("Enter the score of every set played."), when the sides have a different number of periods, a level period, a period after the match was decided, a missing period, or a `raw_score` that is not the total ("The match score is the number of sets each side won." or "The match score is the total of the quarters."). A walkover sends no periods ("A walkover has no period scores."), and an event without periods refuses them. A winner that differs from the periods is `422` on `remarks` ("The result differs from the set scores. Give the reason in the remarks.") unless the remarks say why. A round whose `is_deciding_match` is true uses `final_count`. An older PWA build without periods gets the same `422` on a period event.

### Judge

All need `Authenticate:sanctum` and a token whose ability matches `judge:event:{id}` (`EnsureJudgeToken`). A volunteer token on these routes is refused and the attempt is audited. Judge tokens on volunteer routes fail the `volunteer` ability check.

| Method and path | Route name | Success | Purpose | Idempotent |
|---|---|---|---|---|
| `GET /judge/assignments` | `api.judge.assignments` | `200` | The seat, the event bound to the token and its rounds (`id`, `name`, `sequence`, `locked`) (D32) | n/a |
| `GET /judge/rounds/{round}` | `api.judge.rounds.show` | `200` | Entries, criteria, scale, lock state. A pageant crown tiebreaker round has the same shape and lists only the tied entries; scores and the lock cover only them (D187) | n/a |
| `PUT /judge/rounds/{round}/scores` | `api.judge.rounds.scores.update` | `200` | Upsert draft scores of the current revision. Body `revision` and `scores[]`, at most 500. Idempotent by (round, entry, criterion, revision). A value above its criterion maximum is `422` per criterion, for example "The highest score for Technique is 40." (D201) | yes |
| `POST /judge/rounds/{round}/lock` | `api.judge.rounds.lock` | `200` | Lock the round for this judge. `422` while a score is missing. A repeat on a locked round returns the same lock. When the last active judge locks, the round is tabulated | yes |
| `GET /judge/rounds/{round}/my-scores` | `api.judge.rounds.my-scores` | `200` | Own scores only | n/a |

### Public and operations

| Method and path | Route name | Auth | Success | Purpose |
|---|---|---|---|---|
| `GET /privacy-notice` | `privacy-notice.show` | None | `200` | `{ "notice": "..." }`, the text the organizer maintains |
| `GET /branding` | `branding.show` | None | `200` | The branding names and logo URLs (D58): `organisation` (`name`, `short_name`, `location`, `logo_url`), `public` (`title`, `logo_url`), `panels` keyed by panel id (`label`, `name`, `description`, `logo_url`) and `roles` keyed by role value (the label). No personal data, no accents. Throttle `sems-api-read` |
| `GET /public/standings` | `api.public.standings` | None | `200` | The released snapshot, with `ETag` and `Cache-Control: public, max-age=15, stale-while-revalidate=60`. `404` `PT-07` before the first release. Fallback for the static file |
| `POST /telegram/webhook` | `api.telegram.webhook` | The header `X-Telegram-Bot-Api-Secret-Token`, compared with `TELEGRAM_WEBHOOK_SECRET` by `hash_equals` | `200`, `403` or `429` | Telegram updates (SEMS-60, D119). A missing or wrong secret, and any request while no secret is configured, gets `403` with an empty body, a warning with the IP in the log, and nothing queued. Accepted: `message` and `callback_query` updates from private, group and supergroup chats with text of at most 200 characters. Anything else gets `200` and is ignored. Each `update_id` is handled once (cache, 24 hours). It answers `200` with an empty body and queues `HandleTelegramUpdateJob`. Throttle `sems-telegram-webhook`, whose `429` is `PT-08` |
| `GET /health` | `api.health` | None | `200` or `503` | `{ "status": "ok" }` or `{ "status": "degraded" }`. Checks the database and the cache, and the cache check uses a key that is unique to the request (`HealthCacheKeys::serviceProbe`), so two probes never share one. No versions or secrets. `Cache-Control: no-store` |

### Outside `/api/v1`

| Method and path | Route name | Auth | Purpose |
|---|---|---|---|
| `GET /` | `home` | None | The Inertia page `Ranking`, session-less and cacheable ([14-public-ranking.md](14-public-ranking.md)). Props `snapshot`, `branding` and `slides`. The optional prop `upcoming` (SEMS-80, D214) is sent only on a partial reload that asks for it (the TV slideshow reload of `slides` and `upcoming`): a list of at most 12 public sessions that have not ended, soonest first, each `{event, label, starts_at, ends_at, venue, open_to_public}` with times in UTC ISO 8601. An empty list when there is no public edition. The snapshot fields, `categories[]` included, are in [14-public-ranking.md](14-public-ranking.md) |
| `GET /schedule` | `schedule` | None | The Inertia page `Schedule`, session-less and cacheable |
| `GET /board/standings.json` | `board.standings` | None | The released snapshot. nginx serves the file from disk, and the application answers when the file is missing. The application serves the file only when its `edition.id` is the current public edition's, and otherwise answers from the newest `published_snapshots` row. `404` with a JSON message when no snapshot belongs to the current edition. nginx can still serve an old file for up to one scheduler tick (60 s) until the release run removes it ([14-public-ranking.md](14-public-ranking.md)) |
| `GET\|POST /broadcasting/auth` | none | Session or bearer token (`auth:web,sanctum`), then `EnsureUsableStaffAccount` | Channel authorisation for Echo ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)). One route serves panel sessions and PWA tokens, so spike S1 resolved to a single route. The apps call it through the literal `BROADCASTING_AUTH_PATH` of `@sems/api-client`, because the framework route is unnamed and Wayfinder cannot generate it. `BroadcastingAuthPathTest` compares the literal with the registered route |
| `GET /branding/{file}` | `branding.logo` | None | A branding logo from the public disk (D58). `file` must match 40 letters and digits with `.png`, `.jpg` or `.webp`, else `404`. Sent with its real content type, `X-Content-Type-Options: nosniff` and `Cache-Control: public, max-age=31536000, immutable`, session-less like `/`. No `storage:link` is needed |
| `GET /slides/{file}` | `slides.image` | None | A TV slide image from the private `local` disk (D128), only while an active slide points at it, else `404`. `file` must match 40 letters and digits with `.png`, `.jpg` or `.webp`. Sent with its stored content type, `X-Content-Type-Options: nosniff` and `Cache-Control: public, max-age=300`, session-less like `/`, rate limited by the nginx `sems_public` zone. The `Ranking` page of `/` also gets the `slides` prop: a list of `kind`, `image_url`, `image_alt` and `duration_ms` (PUB-12) |
| `GET /staff/attachments/{attachment}` | `staff.attachments.show` | Staff panel session (`web`, `auth`), then `EnsureUsableStaffAccount` | The same photo stream for the tabulator and the other panels. `403` for a deactivated account or one that must change its password |
| `GET /up` | none | None | Laravel's framework health route. nginx and the deploy script probe it |
| `GET /sanctum/csrf-cookie` | `sanctum.csrf-cookie` | None | Registered by Sanctum. Nothing in SEMS calls it: the PWAs use bearer tokens and the panels get their CSRF token from the page. Whether it stays is OI-133 |
| `GET\|HEAD /storage/{path}`, `PUT /storage/{path}` | `storage.local`, `storage.local.upload` | A valid signed URL only | Registered by the framework because the private `local` disk (`storage/app/private`, which holds the photos and the backups) has `serve: true`. Both answer `403` without a valid signature, and SEMS never signs one (no `temporaryUrl` or `temporaryUploadUrl` call), so they refuse every request. Photos reach users only through the authorised attachment routes. Whether they stay is OI-133 |
| `GET /volunteer/{path?}`, `GET /judge/{path?}` | `pwa.volunteer`, `pwa.judge` | None, session-less | The PWA shell (`index.html`) served by `PwaShellController` from `routes/web.php` when nginx does not serve it |

Drafts live on the device. The server creates a version only at submit, directly in state Submitted. After a rejection the volunteer's new submission is a new version ([11-verification-and-audit.md](11-verification-and-audit.md)).

Every endpoint that takes an event, round, version or attachment id checks assignment or ownership (API-10). Judge endpoints check the judge assignment and return only allow-listed fields.

## Problem types

The `type` URI is `{base}/{slug}`. The base is `config('sems.problem_base_url')`, from `SEMS_PROBLEM_BASE_URL`, and defaults to the placeholder `https://sems.example/problems` until the domain is known (OI-26). The slugs are the cases of `App\Shared\Core\Problems\ProblemType`.

| ID | `type` slug | Status | When | Extensions |
|---|---|---|---|---|
| PT-01 | `unauthenticated` | 401 | Missing, invalid or expired token, or wrong credentials at login. The PWA pauses its queue and asks the owner to sign in again. Idempotency keys stay valid | none |
| PT-02 | `forbidden` | 403 | Missing ability, wrong role, or a rule refusal. The `detail` is a stable code in these cases: `edit-window-closed`, `password-change-required`, `sign-in-window-closed` (judge login with a right PIN after the sign-in window, D122). Judged results are refused with a sentence | none |
| PT-03 | `version-conflict` | 409 | `expected_version_number` mismatch, a version already holds the scope, the result is not in a state that allows the change, the event is locked, the edition is closed, a forfeit report is already resolved, a duplicate request is still in progress, or (panel only) a correction would change the winner of a match round whose winner or loser already plays in a later round with a result (`DependentRoundPlayedException`, D136) | `current` (`version_number`, `state`) when a version is involved, and `retryable` (`false` when retrying cannot help, `true` for an in-progress duplicate) |
| PT-04 | `idempotency-key-reused` | 422 | Same key with a different payload, actor or route, or the same `client_uuid` with different content | none |
| PT-05 | `validation-failed` | 422 | Field errors. Also invalid rank order, score out of range, weights not 100, a missing or malformed `Idempotency-Key`, a round that is not ready to lock, a match result that breaks the match rules, and a round save refused by `InvalidRoundException` (D133). The framework's own HTTP exceptions with another 4xx status are rendered here with that status | `errors`, a map of field to messages |
| PT-06 | `round-locked` | 409 | Judge scores sent to a locked round, or with a revision older than the server's | `revision` |
| PT-07 | `not-found` | 404 | Unknown id, or an id outside the actor's scope (API-10) | none |
| PT-08 | `rate-limited` | 429 | Limiter hit. `Retry-After` is set. Lockout of a judge handle uses the same type | `retry_after` (seconds) |
| PT-09 | `payload-too-large` | 413 | Photo above 1.5 MB (1,572,864 bytes), or a body above the server limit | `limit_bytes` for a photo |
| PT-10 | `unsupported-media-type` | 415 | Photo is not `image/jpeg` or `image/webp` after real content-type detection | none |
| PT-11 | `server-error` | 500, 503 | Generic body with a request id. 503 carries `Retry-After` during maintenance | `request_id` |

`bootstrap/app.php` renders every exception on `api/*` through `ProblemJsonRenderer`. Domain exceptions implement `ProvidesProblem` and carry their own type, detail and extensions. The health endpoint is the one exception that returns a non-problem 503.

## Photos

At most 3 per result, each at most 1.5 MB, `image/jpeg` or `image/webp`. The server detects the real content type, rejects images above 25 million pixels, applies the EXIF orientation, re-encodes with GD at quality 85, then 70, then 55 until it fits, which drops all metadata, renames to a random name, and stores on the private disk (`config/sems.php` `photos.disk`, which is `local`, rooted at `storage/app/private`). Files are served only through an authorised route. A photo for an already Approved or Locked result is accepted as late evidence (`kind: late_evidence`) and the tabulators are notified. A result in any other state refuses photos with `409`. A forfeit report takes photos while it is still `reported`. An upload for an event of a closed edition is refused with `409`, late evidence included.

## SEMS-82 routes (2026-12-05)

| Route | Name | Auth | Result | Notes |
|---|---|---|---|---|
| `GET /api/v1/volunteer/push-key` | `api.volunteer.push-key.show` | Sanctum, volunteer token, password changed | `200` | The VAPID public key, empty when push is not set up. Throttle `sems-api-read` (D247) |
| `POST /api/v1/volunteer/push-subscriptions` | `api.volunteer.push-subscriptions.store` | Same | `2xx` | Saves the browser subscription (endpoint and keys). Audited `push.subscribed`. Throttle `sems-push-subscription`, 10 a minute per token |
| `DELETE /api/v1/volunteer/push-subscriptions` | `api.volunteer.push-subscriptions.destroy` | Same | `2xx` | Removes it. Audited `push.unsubscribed`. Called on sign-out |
| `GET /api/v1/maintenance-banner` | `maintenance-banner.show` | None | `200` | The banner text while `flags.maintenance_banner` is on, else none. Read once by each PWA at start (D252, OI-314) |
| `GET /staff/documents/{document}` | `staff.documents.show` | Staff session, `documents.view` and the document's panel | `200` PDF, `403`, `404` | Streams a document from the private disk (D241) |

The volunteer event resource carries `side_labels` (D232). The public snapshot no longer carries `categories[]` (D233).

## Resource shapes and allow lists

API Resources are explicit allow lists. They never serialise a model or a relation that was not named. Single resources are not wrapped. A collection is wrapped in `data`.

| Resource | Fields |
|---|---|
| Token (volunteer) | `token`, `expires_at`, `abilities[]`, `user` (profile without abilities) |
| Token (judge) | `token`, `expires_at`, `abilities[]`, `judge` (`handle`, `name`, `assignment_id`) |
| Profile | `kind` (`user` or `judge`), `id`, `name`, `username`, `role`, `must_change_password` (the `team` field was dropped in SEMS-67, D140; it was named `department` until SEMS-33, D56), and on `GET /me` the `abilities[]` |
| Volunteer assignment | `id` (the event id), `name`, `category`, `is_primary`, `next_starts_at`, `venue`, `locked`, `rehearsal`, and since SEMS-67 `whole_event` (boolean), `days` (the event span, such as "Day 1 to Day 5", or null) and `rounds[]` (`id`, `name`, `sequence`, `format`, `is_primary`, `starts_at`, `ends_at`, `day`, `venue`, `sides[]` (`side`, `entry_id`, `team_code`, `label`)). Since SEMS-78 a labelled entry's `team_code` reads "CODE (label)" (D199) |
| Volunteer event | `id`, `name`, `category`, `rehearsal`, `sessions[]` (`id`, `starts_at`, `ends_at`, `venue`), `entries[]` (`id`, `team_code`, `team_name`, `squad_name`, `label`), `points_table[]` (`rank`, `points`), `rounds[]` (`id`, `name`, `sequence`, `kind`, and since SEMS-67 `format`, `starts_at`, `ends_at`, `day`, `venue`, `sides[]` (`side`, `entry_id`, `label`)), `latest[]` (`round_id`, `version_number`, `state`, `rejection_reason`), and since SEMS-67 `whole_event` (boolean). A side's `label` is the team code, or a placeholder such as "Winner of Round 1" while the side is unresolved. Since SEMS-78 `periods` (null, or `label`, `count`, `final_count`, `extra_label`, `winner_rule` of `most_periods_won` or `highest_total`), `rounds[].is_deciding_match` (boolean), a labelled side reads "CODE (label)", and the Final of a round robin and final reads "League rank 1", "League rank 2" or "Waiting for the league tie" until it resolves (D193, D195, D199) |
| Result version (volunteer) | `id`, `event_id`, `version_number`, `round_id`, `state`, `corrected`, `entries[]` (`event_entry_id`, `status`, `rank`, `raw_score`, and since SEMS-78 `period_scores`, a list or null), `remarks`, `photos_expected`, `photos_pending` (boolean), `submitted_at`, `rejection_reason` |
| Attachment | `id`, `result_version_id`, `forfeit_report_id`, `kind`, `mime`, `size`, `created_at` |
| Forfeit report | `id`, `event_id`, `event_entry_id`, `reason`, `status`, `created_at` |
| Judge event | `assignment_id`, `event` (`id`, `name`), `rounds[]` (`id`, `name`, `sequence`, `locked`) |
| Judge round | `id`, `name`, `entries[]` (`id`, `team_code`, `team_name`, `order`), `criteria[]` (`id`, `name`, `weight`, and `maximum` only when the setup scores out of the weight, D201), `scale` (`min`, `max`, `step`), `lock` (`locked`, `locked_at`) |
| Judge own scores | `scores[]` (`event_entry_id`, `criterion_id`, `value`), `revision`, `locked` |
| Judge lock | `locked` (always true), `revision`, `locked_at` |

A judge token never receives: another judge's id, handle, scores, totals or progress, any rank or tabulated total, or any verification state. A Pest test serialises every judge resource and fails if a forbidden key appears (`app/Features/Judging/Tests/Feature/Api/JudgeResourcesTest.php`), and the judge app checks login and round responses against an allow list of paths (`frontend/apps/judge/src/blind.test.ts`).

## Sample payloads

All dates are inside the event window and the numbers are illustrative.

**Create a final ranking** (`POST /volunteer/events/42/results`, header `Idempotency-Key: 0f8fad5b-d9cb-469f-a165-70867728950e`)

```json
{
  "client_uuid": "0f8fad5b-d9cb-469f-a165-70867728950e",
  "round_id": null,
  "client_created_at": "2026-12-14T14:02:11+08:00",
  "entries": [
    { "event_entry_id": 11, "status": "competing", "rank": 1, "raw_score": 78 },
    { "event_entry_id": 12, "status": "competing", "rank": 2, "raw_score": 71 },
    { "event_entry_id": 13, "status": "forfeit", "rank": null, "raw_score": null }
  ],
  "remarks": "Match ended on time",
  "photos_expected": 2
}
```

Response `201`:

```json
{
  "id": 502,
  "event_id": 42,
  "version_number": 1,
  "round_id": null,
  "state": "submitted",
  "corrected": false,
  "entries": [
    { "event_entry_id": 11, "status": "competing", "rank": 1, "raw_score": 78 },
    { "event_entry_id": 12, "status": "competing", "rank": 2, "raw_score": 71 },
    { "event_entry_id": 13, "status": "forfeit", "rank": null, "raw_score": null }
  ],
  "remarks": "Match ended on time",
  "photos_expected": 2,
  "photos_pending": true,
  "submitted_at": "2026-12-14T14:02:14+08:00",
  "rejection_reason": null
}
```

A retry with the same key and payload returns `200` with this same body and the header `Idempotency-Replayed: true`. `client_created_at` is display only. The server stamps `submitted_at`. `raw_score` is returned as a number with at most three decimals and is stored as `decimal(8,3)`. It is sent as a JSON number or a string and must be a plain non-negative decimal that matches `^(\d{1,5})(\.\d{1,3})?$` (`RawScore::INPUT_PATTERN`, shared by the request rule and the parser). Anything else, such as `-1`, `12.3456`, `abc`, `"1e3"` or a value above 99999.999, is `422` on `entries.N.raw_score` and is never stored as 0. An empty string or `null` means no score.

**A volleyball match with sets** (SEMS-78, `POST /volunteer/events/42/results`, an event with 3 sets, Most periods won)

```json
{
  "client_uuid": "6f1c2a9e-3b7d-4c55-9a40-2d8e1f6b7c31",
  "round_id": 310,
  "entries": [
    { "event_entry_id": 11, "status": "competing", "rank": 1, "raw_score": 2, "period_scores": [25, 22, 15] },
    { "event_entry_id": 12, "status": "competing", "rank": 2, "raw_score": 1, "period_scores": [20, 25, 13] }
  ],
  "remarks": null
}
```

`raw_score` is the sets won. Volunteers and staff see the score line "CEAS 2 – 1 BC · 25-20, 22-25, 15-13". The public schedule, snapshot and bracket never carry it (D197).

**Version conflict** (`409`)

```json
{
  "type": "https://sems.example/problems/version-conflict",
  "title": "Version conflict",
  "status": 409,
  "detail": "The result was already changed.",
  "current": { "version_number": 2, "state": "approved" },
  "retryable": false
}
```

**Validation failure** (`422`)

```json
{
  "type": "https://sems.example/problems/validation-failed",
  "title": "Validation failed",
  "status": 422,
  "detail": "The result cannot be saved.",
  "errors": {
    "entries.1.rank": ["Ranks must be a valid ordering with no gaps."]
  }
}
```

**Volunteer login** (`POST /auth/volunteer/login`)

```json
{ "username": "bc.volunteer", "password": "<password>" }
```

Response `200`:

```json
{
  "token": "<plain text token, shown once>",
  "expires_at": "2026-12-28T14:00:00+08:00",
  "abilities": ["volunteer"],
  "user": {
    "kind": "user",
    "id": 17,
    "name": "Volunteer Name",
    "username": "bc.volunteer",
    "role": "volunteer",
    "team": { "id": 1, "code": "BC", "name": "Business College", "squad_name": "Red Lions" },
    "must_change_password": false
  }
}
```

**Judge login** (`POST /auth/judge/login`)

```json
{ "handle": "HYS-J03", "pin": "482913" }
```

Response `200`:

```json
{
  "token": "<plain text token, shown once>",
  "expires_at": "2026-12-14T23:59:00+08:00",
  "abilities": ["judge:event:42"],
  "judge": { "handle": "HYS-J03", "name": "Judge Reyes", "assignment_id": 9 }
}
```

**Judge draft scores** (`PUT /judge/rounds/7/scores`)

```json
{
  "revision": 1,
  "scores": [
    { "event_entry_id": 31, "criterion_id": 1, "value": 27 },
    { "event_entry_id": 31, "criterion_id": 2, "value": 35 }
  ]
}
```

Response `200`:

```json
{
  "scores": [
    { "event_entry_id": 31, "criterion_id": 1, "value": 27 },
    { "event_entry_id": 31, "criterion_id": 2, "value": 35 }
  ],
  "revision": 1,
  "locked": false
}
```

**Criterion maximum** (SEMS-79, D201). When the setup scores out of the weight, each criterion of `GET /judge/rounds/{round}` carries `maximum`, a number like `weight`, and `scale.max` reads 100:

```json
"criteria": [
  { "id": 1, "name": "Technique", "weight": 40, "maximum": 40 },
  { "id": 2, "name": "Delivery", "weight": 35, "maximum": 35 }
]
```

Without the setting the key is missing and the scale maximum applies to every criterion. The server checks each score against the maximum it computes itself and never against a value from the client.

The public snapshot payload is specified in [14-public-ranking.md](14-public-ranking.md). Since SEMS-18 a document of an edition that uses the percentage method adds the optional fields `scoring_method` and `score_percent`, and an accumulated document is unchanged (D51).

## Authorization notes

- Volunteer endpoints check the assignment (`volunteer_assignments`) for every event id and the ownership of every version, attachment and forfeit report. Since SEMS-67 a result submit or edit also checks the exact scope: a round assignment covers that round only, and a whole-event assignment covers the final ranking and no round (D134).
- Judge endpoints check the judge assignment and the event of the token, and return only allow-listed fields.
- Judge serialisers never include the `judge_id` of other judges, other scores or partial totals.
- Every authenticated route and every privileged ability is a row of the access matrix test (`tests/AccessMatrix`, [20-testing.md](20-testing.md)), and a guest gets `401` on each.
- API documentation generated with Scramble 0.13.47 is planned and not installed (needs approval). This file is the contract until then.
- Policies are shared with Filament. The API controller calls the same Action and the same policy as the panel ([04-architecture.md](04-architecture.md)).
