# 08 API

| Field | Value |
|---|---|
| Topic | The `/api/v1` REST API used by the two PWAs, its conventions, errors, endpoints and payloads |
| Answers | Which endpoints exist and who may call them. How errors look. How idempotency, concurrency, rate limits and pagination work. What a judge response may contain |
| Owns IDs | Rules `API-01` to `API-12`, problem types `PT-01` to `PT-11` |
| Decisions | D18, D28, D32, D35 in [26-decisions.md](26-decisions.md) |
| Related | [07-data-model.md](07-data-model.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md) |
| Status | Rewritten in TB-2, 2026-10-09. `routes/api.php` does not exist yet |

## Scope

REST over JSON at `/api/v1`, used by the volunteer PWA and the judge PWA. Staff actions run through Filament (Livewire), not this API, which keeps the attack surface small. If a staff REST route is added later (for example for verification), it must live in a COA-only group behind session authentication and call the same Action classes. Verification routes are never reachable with a PWA token.

The public page does not use the API for its normal path. It reads the static snapshot (see [14-public-ranking.md](14-public-ranking.md)). `GET /api/v1/public/standings` serves the same payload from the application as a fallback.

## Conventions

| ID | Topic | Rule |
|---|---|---|
| API-01 | Auth | `Authorization: Bearer <Sanctum token>`. Tokens carry abilities and an expiry (volunteer 14 days, judge event end plus 6 hours) |
| API-02 | Content type | `application/json`. Photos use `multipart/form-data` |
| API-03 | Time | ISO 8601 with offset `+08:00` in responses. Requests accept any offset. Storage is UTC |
| API-04 | Ids | Numeric ids in URLs. Client-generated UUID v4 for `client_uuid` and `Idempotency-Key` |
| API-05 | Errors | RFC 9457 problem details, `application/problem+json`, with `type`, `title`, `status`, `detail`, and `errors` for validation. Full detail goes to logs, never to the client |
| API-06 | Pagination | Cursor pagination for lists that grow (history, feeds). Page size 25 default, 100 maximum |
| API-07 | Versioning | Path version. A breaking change needs `/v2` and is never made without asking |
| API-08 | Idempotency | `Idempotency-Key` header is required on every POST that creates a result, a forfeit report or an attachment. Same key and same payload returns the stored response with 200. Same key with a different payload returns 422 `PT-04` |
| API-09 | Concurrency | `expected_version_number` is sent on update calls. A mismatch returns 409 `PT-03` with the current state |
| API-10 | Scoped binding | Route-model binding is scoped to the actor and to the parent. An id the actor is not assigned to returns 404, not 403, so ids cannot be probed |
| API-11 | Rate limits | See the table below |
| API-12 | CORS | Not needed, everything is one origin. Disabled. Laravel's default `HandleCors` and framework `config/cors.php` allow every origin on `api/*`, so a `config/cors.php` with no allowed origins is required |

Rate limits (named limiters keyed by token, IP or handle):

| Surface | Limit |
|---|---|
| Login | 5 per minute per IP and per username |
| Judge PIN | 5 consecutive failures per handle, then locked for 15 minutes. SSG or JPG can unlock and reset |
| Writes | 60 per minute per token |
| Reads | 240 per minute per token |

## Authentication flows

**Volunteer.** `POST /auth/volunteer/login` with username and password returns a token with ability `volunteer`, its expiry and the profile. A user with `must_change_password` can call only the change-password route until it is done (FR-ACC-008). Deactivation revokes all tokens (FR-ACC-010).

**Judge (D32).** `POST /auth/judge/login` with handle and PIN. The server finds the judge by handle, checks the PIN against each of that judge's active assignments, and on a match issues a token with ability `judge:event:{id}` for that one event. A judge assigned to two events logs in once per event with each event's PIN. There is no event picker on the login screen, so the login reveals nothing about events.

Lockout and enumeration:

1. Failed attempts are counted per handle. For a real handle the counter is persisted in `judges.failed_attempts` and `locked_until`. For an unknown handle the same count is kept by a rate limiter keyed on the handle.
2. After 5 failures the response is the same for real and unknown handles: `429` with `Retry-After` and one generic message. This satisfies FR-ACC-007 (a lockout and an unlock time) and the rule that login failures never reveal whether a handle exists.
3. A wrong credential always returns the same `401` message, whatever the cause.
4. A successful login resets the counter. An audit row is written for each lockout.

A lockout can be triggered by someone who knows a handle. SSG or JPG can unlock a judge, and the limiter also throttles per IP. This is recorded as abuse case AB7 in [17-security.md](17-security.md).

## Endpoints

Paths are relative to `/api/v1` unless noted.

| Method and path | Auth | Purpose | Idempotent |
|---|---|---|---|
| `POST /auth/volunteer/login` | None | Username and password. Returns token, expiry, profile | n/a |
| `POST /auth/judge/login` | None | Handle and PIN. Returns a token for the one matching event | n/a |
| `POST /auth/logout` | Token | Revoke the current token | yes |
| `GET /me` | Token | Actor profile and abilities | n/a |
| `POST /me/password` | `volunteer` | Change the password. It is the only call a user with `must_change_password` may make until it is done (FR-ACC-008). Staff change theirs in the panel | yes |
| `GET /volunteer/assignments` | `volunteer` | Query `bucket=today\|upcoming\|finished` | n/a |
| `GET /volunteer/events/{event}` | `volunteer`, assigned | Event, entries, sessions, points table (read-only), latest version state per scope | n/a |
| `POST /volunteer/events/{event}/results` | `volunteer`, assigned | Create a result version. `round_id` set means a round result, null means the final ranking (D28) | `Idempotency-Key` |
| `PUT /volunteer/results/{version}` | `volunteer`, owner | Edit inside the edit window. Needs `expected_version_number`. It creates a **new** version that supersedes the old Submitted one and returns it (D26) | by `expected_version_number` |
| `POST /volunteer/results/{version}/attachments` | `volunteer`, owner | Upload one photo | `Idempotency-Key` |
| `POST /volunteer/events/{event}/forfeit-reports` | `volunteer`, assigned | Report a forfeit | `Idempotency-Key` |
| `POST /volunteer/forfeit-reports/{report}/attachments` | `volunteer`, owner | Upload the optional photo of a forfeit report (FR-VOL-013) | `Idempotency-Key` |
| `GET /volunteer/results` | `volunteer` | History, cursor paginated, own results only. Optional `since` cursor returns changes after it, used to catch up after a Reverb reconnect | n/a |
| `GET /judge/assignments` | `judge:event:{id}` | The event bound to the token and its rounds (D32) | n/a |
| `GET /judge/rounds/{round}` | `judge:event:{id}` | Entries, criteria, scale, lock state | n/a |
| `PUT /judge/rounds/{round}/scores` | `judge:event:{id}` | Upsert draft scores of the current revision. Idempotent by (round, entry, criterion) | yes |
| `POST /judge/rounds/{round}/lock` | `judge:event:{id}` | Lock the round for this judge | yes |
| `GET /judge/rounds/{round}/my-scores` | `judge:event:{id}` | Own scores only | n/a |
| `POST /broadcasting/auth` (outside `/api/v1`) | Session or token | Channel authorisation for Echo | n/a |
| `GET /board/standings.json` (outside `/api/v1`) | None | Static released snapshot served by nginx | n/a |
| `GET /public/standings` | None | The same payload from the application, fallback | n/a |
| `GET /health` | None | Minimal status. No versions or secrets | n/a |

Drafts live on the device. The server creates a version only at submit, directly in state Submitted. After a rejection the volunteer's new submission is a new version ([11-verification-and-audit.md](11-verification-and-audit.md)).

Every endpoint that takes an event, round or version id checks assignment or ownership through scoped binding (API-10). Judge endpoints check the judge assignment and return only allow-listed fields.

## Problem types

The `type` URI is a stable identifier. `https://uss.example/problems/...` is a placeholder until the domain is known (OI-26).

| ID | `type` slug | Status | When |
|---|---|---|---|
| PT-01 | `unauthenticated` | 401 | Missing, invalid or expired token. The PWA pauses its queue and asks the owner to sign in again. Idempotency keys stay valid |
| PT-02 | `forbidden` | 403 | Missing ability, wrong role, or the edit window is closed (`edit-window-closed` as a `detail`) |
| PT-03 | `version-conflict` | 409 | `expected_version_number` mismatch, or a version for the event is already Submitted, Under review or Approved by someone else. Body has `current` with `version_number` and `state` |
| PT-04 | `idempotency-key-reused` | 422 | Same key, different payload |
| PT-05 | `validation-failed` | 422 | Field errors in `errors`. Also invalid rank order, score out of range, weights not 100 |
| PT-06 | `round-locked` | 409 | Judge scores sent to a locked round |
| PT-07 | `not-found` | 404 | Unknown id, or an id outside the actor's scope (API-10) |
| PT-08 | `rate-limited` | 429 | Limiter hit. `Retry-After` is set. Lockout of a judge handle uses the same type |
| PT-09 | `payload-too-large` | 413 | Photo above 1.5 MB |
| PT-10 | `unsupported-media-type` | 415 | Photo is not `image/jpeg` or `image/webp` after real content-type detection |
| PT-11 | `server-error` | 500, 503 | Generic body with a request id. 503 carries `Retry-After` during maintenance |

`bootstrap/app.php` already renders JSON for `api/*` requests. Rendering exceptions as problem+json is added when the API is built.

## Photos

At most 3 per result, each at most 1.5 MB, `image/jpeg` or `image/webp`. The server detects the real content type, re-encodes, strips metadata, renames on save and stores on the private disk. Files are served only through an authorised route. A photo for an already Approved result is accepted as late evidence and COA is notified.

## Resource shapes and allow lists

API Resources are explicit allow lists. They never serialise a model or a relation that was not named.

| Resource | Fields |
|---|---|
| Volunteer event | `id`, `name`, `category`, `sessions[]` (`id`, `starts_at`, `ends_at`, `venue`), `entries[]` (`id`, `department_code`, `department_name`, `team_name`, `label`), `points_table[]` (`rank`, `points`), `latest[]` (`round_id`, `version_number`, `state`, `rejection_reason`) |
| Result version (volunteer) | `id`, `version_number`, `round_id`, `state`, `corrected`, `entries[]` (`event_entry_id`, `status`, `rank`, `raw_score`), `remarks`, `photos_expected`, `photos_pending`, `submitted_at`, `rejection_reason` |
| Judge round | `id`, `name`, `entries[]` (`id`, `department_code`, `department_name`, `order`), `criteria[]` (`id`, `name`, `weight`), `scale` (`min`, `max`, `step`), `lock` (`locked`, `locked_at`) |
| Judge own scores | `scores[]` (`event_entry_id`, `criterion_id`, `value`), `revision`, `locked` |

A judge token never receives: another judge's id, handle, scores, totals or progress, any rank or tabulated total, or any verification state. A Pest test serialises every judge resource and fails if a forbidden key appears.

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
  "version_number": 1,
  "round_id": null,
  "state": "submitted",
  "photos_pending": true,
  "submitted_at": "2026-12-14T14:02:14+08:00"
}
```

A retry with the same key and payload returns `200` with this same body. `client_created_at` is display only. The server stamps `submitted_at`.

**Version conflict** (`409`)

```json
{
  "type": "https://uss.example/problems/version-conflict",
  "title": "Version conflict",
  "status": 409,
  "detail": "The result was already reviewed.",
  "current": { "version_number": 2, "state": "approved" }
}
```

**Validation failure** (`422`)

```json
{
  "type": "https://uss.example/problems/validation-failed",
  "title": "Validation failed",
  "status": 422,
  "detail": "The result cannot be saved.",
  "errors": {
    "entries.1.rank": ["Ranks must be a valid ordering with no gaps."]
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
  "judge": { "handle": "HYS-J03", "name": "Judge Reyes" }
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

The public snapshot payload is specified in [14-public-ranking.md](14-public-ranking.md).

## Authorization notes

- Volunteer endpoints check the assignment (`volunteer_assignments`) for every event id and the ownership of every version.
- Judge endpoints check the judge assignment and return only allow-listed fields.
- Judge serialisers never include the `judge_id` of other judges, other scores or partial totals.
- API documentation is generated with Scramble 0.13.47 (planned, needs approval) and exposed only to JPG in production.
- Policies are shared with Filament. The API controller calls the same Action and the same policy as the panel ([04-architecture.md](04-architecture.md)).
