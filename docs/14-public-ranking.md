# 14 Public ranking

| Field | Value |
|---|---|
| Topic | The public standings page, the delayed release of verified results, the snapshot file and its caching |
| Answers | What the public sees and when. How a result is released. What the snapshot contains. How the page survives a traffic spike and a PHP or database outage. How long release takes |
| Owns IDs | Rules `PUB-01` to `PUB-08`. Requirements are `FR-PUB-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D7, D18, D27, D29, ADR-18, ADR-20, ADR-27 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [09-scoring-rules.md](09-scoring-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [04-architecture.md](04-architecture.md) |
| Status | Rewritten in TB-2, 2026-10-09 |

## Purpose and rules

Show verified department standings to anyone, after the release delay, with no login and no sensitive data. TVP always has the earlier view in its panel, so TVP posts first.

| ID | Rule |
|---|---|
| PUB-01 | Only data from official versions (state Approved or Locked) of a **final ranking** with `release_at` in the past (D28). Round results are not public |
| PUB-02 | The snapshot is built on the server. The browser never receives unreleased data, not even hidden |
| PUB-03 | No volunteer names, judge handles, photos or audit data. Departments only (OI-15) |
| PUB-04 | The release delay default is 120 minutes. SSG can change it, globally and per event (D7) |
| PUB-05 | Only the single active real edition is released. After it is closed its last snapshot stays and the page shows it with a Final badge, and no new release runs. Rehearsal editions never reach the snapshot |
| PUB-06 | Fail closed. If the scheduler stops, the page freezes at the last release. It never leaks and never releases early |
| PUB-07 | The page shell is the same for everyone and carries no user data. `HandleInertiaRequests` shares no user on this route |
| PUB-08 | A correction after release is visible: a **Corrected** tag, the time, and the previous rank as a note for 24 hours. Public numbers never change silently |

## Release process

```mermaid
sequenceDiagram
    participant S as Scheduler, every minute
    participant R as ReleaseDueAction
    participant DB as MySQL, one transaction
    participant F as standings.json
    participant N as nginx
    participant B as Browser, polls every 30 s
    S->>R: uss:release-due, withoutOverlapping
    R->>DB: find official final versions, release_at passed, published_at empty, active real edition
    R->>DB: mark published, compute released standings, store standing snapshot and published snapshot version n
    DB-->>R: commit
    R->>F: write temp file, atomic rename
    R-->>R: broadcast ReleaseCompleted after commit
    B->>N: GET /board/standings.json with If-None-Match
    N->>F: serve file from disk, no PHP
    N-->>B: 200 with new ETag, or 304 if unchanged
```

1. A scheduler entry runs `uss:release-due` every minute with `withoutOverlapping`.
2. It finds official versions of final rankings with `release_at <= now` and no `published_at`, in the active real edition.
3. In one transaction it marks them published (through the Submissions public Action), recomputes the **released** standings from published versions only (through the Standings public Action), and stores a `standing_snapshots` row and a `published_snapshots` row with the next `version`.
4. After the commit it writes `standings.json` with a temporary file and an atomic rename, and broadcasts `ReleaseCompleted`.
5. The command is idempotent. If the file write fails after the commit, the next run compares the newest `published_snapshots.version` with the file's `version` and rewrites the file.
6. Failure handling: if it fails it runs again the next minute. If release lag passes 5 minutes, JPG gets an alert. A health check also alerts JPG when the last scheduler run is older than 3 minutes. These are two different measures: lag of a due release, and age of the last run.

Why a scheduled command and not a delayed queue job (ADR-18): the queue docs note delayed dispatch is supported, but a two-hour delay held in the database queue is fragile across restarts and cache loss. A timestamp plus a minute scheduler is simpler and recoverable.

**Release timing (D29).** After `release_at`, the worst case until a viewer sees the change is the scheduler tick (60 s) plus the nginx file cache (15 s) plus the browser poll (30 s), which is 105 s. The pass criterion for the load test is under 120 s.

## Snapshot content

Target: under 8 KB gzip (NFR-PERF-005). The earlier estimate of about 20 KB uncompressed and about 5 KB gzip was made for 50 recent results. The snapshot now carries 20, so it is smaller. The load test replaces the estimate with a measurement.

| Field | Content |
|---|---|
| `edition` | `name`, `year` |
| `generated_at` | ISO 8601 with `+08:00`. The "Last updated" time shown to viewers is this value |
| `version` | Integer counter, equal to `published_snapshots.version`. The HTTP `ETag` is derived from it |
| `standings[]` | `rank`, `department` (`code`, `name`, `team_name`, colour tokens), `points`, `gold`, `silver`, `bronze`, `events_counted`, `tied` |
| `recent[]` | Last 20 released final rankings: `event`, `category`, `ranks[]` (`rank`, `code`), `released_at`, `corrected`, `previous_ranks[]` when corrected within 24 hours |
| `categories[]` | R2 per-category standings |
| `notes[]` | Tie explanations or correction notices |

The earlier PRD draft named the time field `updated_at` in one place and `generated_at` plus a body `etag` in another. `generated_at` and `version` are the canonical names. The `etag` is an HTTP header only.

Example (illustrative numbers consistent with EX-A to EX-D in [09-scoring-rules.md](09-scoring-rules.md), not official points):

```json
{
  "edition": { "name": "NDDU Intramurals 2026", "year": 2026 },
  "generated_at": "2026-12-14T16:05:00+08:00",
  "version": 17,
  "standings": [
    {
      "rank": 1,
      "department": {
        "code": "BC",
        "name": "Business College",
        "team_name": "Red Lions",
        "colors": { "fill": "#C8102E", "text": "#C8102E", "outline": null }
      },
      "points": 27.0,
      "gold": 2,
      "silver": 1,
      "bronze": 0,
      "events_counted": 3,
      "tied": false
    }
  ],
  "recent": [
    {
      "event": "Basketball",
      "category": "Sports",
      "ranks": [
        { "rank": 1, "code": "BC" },
        { "rank": 2, "code": "CEAT" },
        { "rank": 3, "code": "CEAS" },
        { "rank": 4, "code": "SHS" },
        { "rank": 5, "code": "CHS" }
      ],
      "released_at": "2026-12-14T16:05:00+08:00",
      "corrected": false,
      "previous_ranks": []
    }
  ],
  "notes": []
}
```

## Caching and spike control

| Layer | Setting |
|---|---|
| Browser | Poll every 30 s with `If-None-Match`. A 304 costs almost nothing. Pause when the tab is hidden |
| nginx, snapshot | Serve `standings.json` from disk with `Cache-Control: public, max-age=15, stale-while-revalidate=60` and an ETag. The PHP app is not involved |
| nginx, page shell | Cache the HTML of `/` and serve it stale when PHP or MySQL errors (D27). The shell is identical for everyone |
| Static assets | Hashed filenames with a one-year cache |
| Optional CDN | A free CDN in front, if NDDU IT allows DNS changes (OI-26). Not required |
| Fallback | If PHP or the database is down, nginx still serves the cached shell and the last snapshot file |

**The shell must be cacheable.** Laravel's `web` middleware group starts a session and queues cookies, and a response with `Set-Cookie` is not cached by nginx's FastCGI cache by default. The public route therefore uses its own middleware group with no session, no cookie encryption and no CSRF cookie. The page has no form, so none is needed. The `HandleInertiaRequests` middleware stays, shares no user, and only the Inertia asset version and page component are in the response. Spike S5 proves the cached shell survives a stopped `php-fpm` and records the nginx settings. Today `bootstrap/app.php` appends `HandleInertiaRequests` to the `web` group and `routes/web.php` serves `/` as a `Welcome` page. Both change when this feature is built.

Load arithmetic is in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md).

## Page behaviour

| State | Display |
|---|---|
| Before the first release | "Standings will appear after the first verified result is released" |
| Normal | Five department cards ordered by rank, a recent results list, a last updated line |
| Tie | Cards show "Tied" with a short explanation (FR-PUB-009) |
| Corrected | Tag "Corrected 15:20" on the event and a note about the previous ranks |
| Offline browser | Banner "You are offline. Showing last update 15:20" |
| Fetch error | Keep the last data, show a small error line, retry with backoff |
| Archived edition | Final standings with a "Final" badge |

## Layout and sharing

- Mobile first, single column under 640 px.
- Team colours only on small badges and bars, never as text on white without the accessible variant ([16-ux-and-ui.md](16-ux-and-ui.md)).
- Open Graph title, description and a static image so chat apps preview the link (FR-PUB-011).
- No analytics scripts. If SSG wants counts, use server access logs only.
- Dark mode and WCAG 2.2 AA (FR-PUB-010).
- English only (OI-18).
