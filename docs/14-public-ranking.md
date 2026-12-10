# 14 Public ranking

| Field | Value |
|---|---|
| Topic | The public standings page, the delayed release of verified results, the snapshot file and its caching |
| Answers | What the public sees and when. How a result is released. What the snapshot contains. How the page survives a traffic spike and a PHP or database outage. How long release takes |
| Owns IDs | Rules `PUB-01` to `PUB-18`. Requirements are `FR-PUB-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D7, D18, D64, D27, D29, D51, D52, D85, D89, D95, D150, D177 to D180, D197, D199, D205, ADR-18, ADR-20, ADR-27 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [09-scoring-rules.md](09-scoring-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [04-architecture.md](04-architecture.md) |
| Status | SEMS-82 (2026-12-05): the category filter and `categories[]` are removed, general view only (D233); the maintenance banner shows on the public pages while on (D252). The category filter (`categories[]`, `?category=`) and the Coming up TV slide as of 2026-12-03 (SEMS-80, D211 to D214), `schema_version` still 2. Category deductions in the released totals and `history[]` as of 2026-12-03 (SEMS-79, D205), with no new key. The end-of-day curtain schedule, the scheduled hide by the system actor, the follow link and the curtain drop as of 2026-12-01 (SEMS-73, D177 to D180, PUB-13 to PUB-18); `history[]` unchanged. Generated bracket rounds on the schedule page, without a reset that is not needed, and no change to the snapshot, as of 2026-11-30 (SEMS-70, D148, D150). Award winners in the snapshot, the latest results and the TV slide as of 2026-11-29 (SEMS-69, D145). Scheduled rounds, match sides and event spans on the schedule page as of 2026-11-28 (SEMS-67, D133, D137). TV mode is the SEMS-66 slideshow as of 2026-11-27 (D126 to D131, PUB-11 and PUB-12). Matches the page as of 2026-11-02, with the SEMS-17 race track and the SEMS-18 percentage mode, and as of 2026-11-03 with the SEMS-19 republish after a team or category change (D52). The schedule page, PUB-09, the footer wording, the `history` key, the race chart and the varsity programme look as of 2026-11-12 (SEMS-45, D64). Team fields, `schema_version` 2 and branding as of 2026-11-09 (SEMS-33, D56, D58). Adjusted totals after the final deliberation as of 2026-11-15 (SEMS-51, D85). Totals and history with COA additions as of 2026-11-18 (SEMS-52, D89, D95). The nginx behaviour has never run on a host (S5). History in [30-change-log.md](30-change-log.md) sections L, N (SEMS-18), O (SEMS-19), AM (SEMS-67), AP (SEMS-70), AS (SEMS-73), AU (SEMS-78) and AV (SEMS-79) |

## Purpose and rules

Show verified team standings to anyone, after the release delay, with no login and no sensitive data. The publication staff (NDDU: TVP) always have the earlier view in their panel, so they post first.

| ID | Rule |
|---|---|
| PUB-01 | Only data from official versions (state Approved or Locked) of a **final ranking** (`round_id` null) with `release_at` in the past and no `published_at` (D28). Round results are not public. This is the query `EloquentReleasableResults`. A final ranking the tabulator withheld has no `release_at`, so it is never due until the tabulator uses **Publish now**, which sets `release_at` to the current time for the next release run (D59). Since SEMS-71 a pageant segment and an event whose "Release results on the public page" is off are never released, and a manual publish of one is refused (D159, D163) |
| PUB-02 | The snapshot is built on the server. The browser never receives unreleased data, not even hidden. The snapshot is built from the **released** standings view, which counts published versions only. Numbers reach the public page only through a release. Since SEMS-19 a saved team identity or category name change republishes the last released standings with the new identity at once, and no number changes (FR-PUB-014, D52, [Republish after a team or category change](#republish-after-a-team-or-category-change)) |
| PUB-03 | No volunteer names, judge handles, photos or audit data. Teams only (OI-15). No deduction, deduction reason or officer of the final deliberation (D85), and since SEMS-72 no deduction report, note, guideline article, evidence photo or filer (D173). No addition title, note, place, removal reason or officer (D89). The snapshot has no user ids, and the page is rendered without any user |
| PUB-04 | The release delay default is 120 minutes (`editions.release_delay_minutes`). The organizer can change it, globally and per event (`events.release_delay_override`) (D7). The delay is applied when a result is approved: it sets `release_at` |
| PUB-05 | Only the single active real edition is released. After it is closed its last snapshot stays and the page shows it with a Final badge, and no new release runs. A real edition cannot be closed while an approved final ranking has not been published (D46), so the last snapshot holds every approved result. Rehearsal editions never reach the snapshot (`PublicSnapshotLocator` skips them) |
| PUB-06 | Fail closed. If the scheduler stops, the page freezes at the last release. It never leaks and never releases early |
| PUB-07 | The page shell is the same for everyone and carries no user data. The route has no session, no cookie encryption and no CSRF cookie. `HandleInertiaRequests` shares only the application name on it |
| PUB-08 | A correction after release is visible: a **Corrected** tag, the time, and the previous rank as a note for 24 hours. Public numbers never change silently |
| PUB-09 | The schedule page (D64) sends only the allow-listed fields of [Schedule page (SEMS-45)](#schedule-page-sems-45): never `participant_names`, staff, judge or volunteer names, user ids, result states, `schedule_changes.before`, `after` or `changed_by`, soft-deleted rows or a rehearsal edition. The server chooses the edition and reads no input. The page shows no result, so no unreleased result can reach it |
| PUB-10 | The standings curtain (SEMS-56, D101 to D107). While the organizer hides the standings, every stored version carries a `curtain` key and no team identity in `standings`, no `history` and no `notes`. The masking happens on the server in `SnapshotBuilder` before storage, so the page, TV mode, the file, the API and the `snapshot` prop of `/` all carry the same masked payload. The browser never holds the hidden standings and never reveals by itself. See [Standings curtain](#standings-curtain-sems-56) |
| PUB-11 | TV mode is a slideshow (SEMS-66, D126 to D131). The organizer manages the slides in the Organizer panel; built-in slides render from code, the branding and the existing masked snapshot, never from standings data of their own, so the curtain hides the standings slide exactly as it hides the board and Latest results is skipped while the curtain is up. Outside TV mode the page is unchanged. See [TV slideshow](#tv-slideshow-sems-66) |
| PUB-12 | The `slides` prop of `/` carries only the active slides in order, each with `kind`, `image_url`, `image_alt` and `duration_ms`. It never carries an id, a path, a disk, a timestamp or a user. Slide images are served by `GET /slides/{file}` only while their slide is on |
| PUB-13 | Scheduled hide (SEMS-73, D177). With the edition's `curtain_schedules` row on, `sems:release-due` hides the public standings once per Manila day, when Manila time reaches `hide_at` or today's Day points are Final (D175), with the saved mode, headline, message and follow link. Only the public edition while it is the active real edition; never a rehearsal or closed edition. It runs after the scheduled reveal and before the release in the same tick |
| PUB-14 | A scheduled hide never covers a curtain that is already up and never hides again on a day it already ran, so an organizer reveal that day stands. It records `last_hidden_on` under a lock in the same transaction as the hide. The scheduled curtain has no reveal time; it opens by Reveal now or a reveal time the organizer adds (D102) |
| PUB-15 | Only the system actor runs the scheduled hide (D178). Only the organizer saves the schedule; the system actor is refused |
| PUB-16 | The curtain may carry a follow link (D179): `https` on `facebook.com`, `www.facebook.com` or `fb.me` only, at most 255 characters, no user info, port, whitespace or control characters. Validated on save by `CurtainRules` and again on the page by `snapshot.ts`; an invalid link is not shown. The server never fetches it |
| PUB-17 | The curtain drops in with a CSS animation only under `prefers-reduced-motion: no-preference`, once when it first renders, not on each poll (D180) |
| PUB-18 | `history[]` still groups by release day (D95). The staff Day points report groups by the day of each event's last scheduled round (D174), so a result released after midnight sits on different days in the two (OI-269). The public page shows no day points |
| PUB-19 | The category filter (SEMS-80, D212). The organizer setting `public.category_filter`, off by default, decides whether the released snapshot carries `categories[]`. A change republishes the last released standings with no number changed (`SaveCategoryFilterAction`, reason `category_filter_changed`). Category views come from the same released standings as `standings[]`, so an unreleased result never reaches them, and the curtain hides the key in both modes **Removed in SEMS-82 (D233)**: the public page shows the general view only. |
| PUB-20 | The Coming up slide (SEMS-80, D214) reads the public schedule (`PublicSchedule`, the same allow-listed sessions as the schedule page, PUB-09) only on the slideshow reload, so a normal page load runs no schedule query. Event names and venues are text, never HTML |

## Release process

```mermaid
sequenceDiagram
    participant S as Scheduler, every minute
    participant R as ReleaseDueAction
    participant DB as MySQL, one transaction
    participant F as standings.json
    participant N as nginx
    participant B as Browser, polls every 30 s
    S->>R: sems:release-due, withoutOverlapping
    R->>DB: find official final versions, release_at passed, published_at empty, active real edition
    R->>DB: mark published, compute released standings, store standing snapshot and published snapshot version n, audit row
    DB-->>R: commit
    R->>F: write temp file, fsync, atomic rename
    R-->>R: dispatch ReleaseCompleted after commit
    B->>N: GET /board/standings.json with If-None-Match
    N->>F: serve file from disk, no PHP
    N-->>B: 200 with new ETag, or 304 if unchanged
```

1. A scheduler entry runs `sems:release-due` every minute with `withoutOverlapping` (`routes/console.php`).
2. `ReleaseDueAction` finds official versions of final rankings with `release_at <= now` and no `published_at`, in the active real edition.
3. In one transaction it marks them published (`MarkVersionsPublishedAction`, the Submissions public Action), recomputes the **released** standings from published versions only (`RecomputeStandingsAction`, the Standings public Action, which stores the `standing_snapshots` row), builds the document with the pure `SnapshotBuilder`, and stores a `published_snapshots` row with the next `version` and a `release.run` audit row.
4. After the commit it writes `storage/app/board/standings.json` with a temporary file in the same folder, `fsync`, mode 0644 and an atomic rename, then dispatches `ReleaseCompleted` (which Notifications and Health listen to) **only when the run released at least one version**. A repair of the file, or the final snapshot of a closed edition, dispatches nothing, so Health's last release time and the "Public release done" notification follow real releases only. The write refuses a document whose `version` differs from the version being written. A republish after a team or category change also releases no version and dispatches nothing (see below). Known limitation: when a release commits and the file write then fails, the next run repairs the file as a rewrite, and no `ReleaseCompleted` is sent for that release.
5. The command is idempotent. When nothing is due it compares the newest `published_snapshots` row with the file (its `edition.id`, `version` and `generated_at`) and rewrites the file when they differ, with an audit row `release.run` and the reason `snapshot_file_rewritten`. When no snapshot belongs to the current public edition (for example the active real edition has not released yet) and a file exists, the run removes the file with an audit row `release.run`, the reason `snapshot_file_removed` and the outcome `Cleared`, and prints `Removed the snapshot file because no snapshot belongs to the current edition.` nginx serves the file directly, so it can still serve an old file for up to one scheduler tick (60 s) before the removal. If the file write fails after the commit, the command prints the error and exits with failure, and the next run rewrites the file.
6. Closing an edition: when no real edition is active and the newest snapshot belongs to a closed real edition that is not yet final, the next run stores one more snapshot version with `final: true` (reason `edition_closed`) and writes it. After that nothing new is released.
7. Failure handling: if it fails it runs again the next minute. The Health feature raises a `health.alert` to the admins when the release lag passes the `health.release_lag_minutes` setting (5 minutes by default) and when the scheduler has not ticked for `health.scheduler_stale_minutes` (3 by default). Both alerts are evaluated by `sems:health:check` from its own cron line every 5 minutes, so a dead scheduler is still noticed ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)). These are two different measures: lag of a due release, and age of the last run.

### Republish after a team or category change

Since SEMS-19 (D52, FR-PUB-014) a second path stores a `published_snapshots` version: `RepublishSnapshotAction` (`app/Features/PublicRanking/Actions`). Only the Directory follow-up `RefreshAfterDirectoryChange` calls it, after it has recomputed the official and projected standings ([09-scoring-rules.md](09-scoring-rules.md#determinism-and-recalculation)). It runs when the organizer saves a real change to an existing team (`code`, `name`, `squad_name`, `color_fill`, `color_text` or `color_outline`) or renames an existing category.

1. It runs as the system actor only (ability `publicranking.release`, like the release Actions). Any other actor is refused and audited `auth.denied`.
2. It acts only on the active real edition, and only when that edition already has a published snapshot and released standings. Otherwise it writes nothing. A rehearsal edition never publishes, and a closed edition and its final snapshot are never touched.
3. It does not recompute the released standings and does not call `ReleaseDueAction`. It takes the latest stored released standings, exactly what was last published, and the pure engine `RefreshDirectoryIdentity` refreshes only the identity: team code, name, squad name and colours on each row, the codes in `recent[].ranks` and `previous_ranks`, and the category name in `recent[].category`. Points, overall score, ranks, medals, ties, counted events, corrections and the released set stay identical, so tie-break rules and tie decisions recorded after the last release do not reach the public page early.
4. It stores a new `published_snapshots` version (previous version plus 1, new `generated_at`, new ETag) with a `release.run` audit row by the system, `versions_released: 0` and the reason `team_identity_changed` (rows written before SEMS-33 say `department_identity_changed`) or `category_name_changed`. The released `standing_snapshots` row is not rewritten. The team or category save, the recomputes, the new row and every audit row are one transaction.
5. After the commit it writes the file on the same atomic path as a release. `versions_released` is 0, so no `ReleaseCompleted` is dispatched: no "Public release done" notification, no `release.completed` broadcast, no Health last release update.
6. If the file write fails after the commit, the error is reported and the save stays. The next `sems:release-due` run repairs the file (`snapshot_file_rewritten`).
7. If a release committed while the save ran, it refuses with `SnapshotConflictException` ("The public ranking was released while saving. Nothing was saved, try again.") and the whole save rolls back. A release and a republish of the same edition serialise on the locked read of the previous version. A release that computed its standings before the team save committed can still publish the next version with the old identity; the next release run or team save corrects it. Neither race is testable on SQLite.

`ReleaseOutcome::Republished` names this outcome. `sems:release-due` never returns it.

### After the final deliberation

Finalize (SEMS-51, D85, [11-verification-and-audit.md](11-verification-and-audit.md#final-deliberation)) recomputes the released standings with the finalized deductions in the same transaction. It stores no `published_snapshots` version and writes no file. There is no new publish path.

1. Before Finalize the public page never shows a deduction. Projected applies them during the deliberation, and the released view does not.
2. After Finalize the next release run that publishes a result carries the adjusted totals, or, when every result is already released, the final snapshot stored when SSG closes the edition (OI-187).
3. The republish after a team or category change above is unchanged. It copies the latest stored released standings, so a republish after Finalize also carries the adjusted totals.
4. Since SEMS-79 a category deduction (D204, D205) follows the same path. `points` is the total less it, and `history` takes it off on the Manila day of its report's infraction time, else the day it was recorded; a day with only a category deduction gets its own point. The document has no separate line, key or category name for it (OI-291), and `schema_version` stays 2.

### Additions (SEMS-52)

COA additions (special awards and daily rankings, D87) add to a team's total only (D90). An addition write recomputes the official and projected standings, not the released ones. The public page carries it from the next release run that publishes a result, through the existing path (D89, OI-190). There is no new key and `schema_version` stays 2 (D95).

1. `points` is the total with every active addition the released standings held when they were recomputed.
2. `history` adds each addition on its awarded Manila day. A day with only additions still gets a point. An addition whose day is after the generation day is left out until then. The last point equals the total once every result is released.
3. No title, note, place, removal reason or officer of an addition is in the document.

### Award winners (SEMS-69)

SSG sets up awards per event and COA assigns each winner in the final deliberation (D142, D144). The public document carries the winners from the first run that publishes after Finalize (D145). A winner with points is also an addition, so its points reach `points` and `history` exactly as an addition does (above).

1. `SnapshotPublisher` reads `DeliberationQuery::finalizedAwardees`, which is empty until the deliberation is Finalized, so nothing about a winner is public while COA deliberates. Only active winners of open awards are read, so a removed winner or an archived award leaves the next published snapshot.
2. The key `awards` is written after `recent` only when there is at least one awardee. Every earlier document is byte for byte as before and `schema_version` stays 2 (the D95 and D106 pattern). An old document without the key shows no Awards group.
3. Only the award title, the event name, the team code, the winner's name, the points and the day are in the document, never a reason, an officer or a removed winner. The name is public by design (D143, [18-privacy.md](18-privacy.md)).
4. Curtain mode leaves the key out. Anonymous mode keeps the award, event, name and points with `code` null.
5. Finalize itself does not publish, so the awardees usually first appear in the final snapshot stored when SSG closes the edition (OI-243).

### Standings curtain (SEMS-56)

During the final deliberation SSG hides the public standings for suspense and reveals them in a big reveal (D101). The organizer does it on the Public standings page of the organizer panel (D141, SEMS-68; the tabulator panel until then). Since SEMS-73 the system actor also hides, for the end-of-day schedule only (D177, D178, [End-of-day curtain](#end-of-day-curtain-sems-73)) ([16-ux-and-ui.md](16-ux-and-ui.md#standings-curtain-sems-56)).

1. Two modes. **Curtain**: the standings area shows the headline, the optional message and the optional reveal time, and `standings`, `history` and `notes` are empty. **Anonymous**: the lanes keep rank, points, overall score, medals, counted events and the tie flag, every `team` is null (a mystery bib on the page), and `history` and `notes` are empty. Anonymous rows are ordered by rank, then points, medals and counted events, never by team code. `recent` stays in both modes (OI-198).
2. Storage: one `standings_curtains` row per edition (D105). A row means hidden. The curtain acts on the public edition only: the edition of the newest public snapshot, else the first public candidate (`StandingsCurtainQuery::publicEdition()`). A rehearsal edition is never public, so it is refused. A closed public edition may be hidden, so the final snapshot can wait for the closing ceremony.
3. Hide or edit (`HideStandingsAction`, ability `publicranking.curtain`, the organizer (D141), and since SEMS-73 the system actor for the scheduled hide only (D178)): checks the copy limits again (headline 3 to 80 characters on one line, message up to 500, reveal time in the future), locks the row, stores it, and stores a new snapshot version through the D52 pattern (`SnapshotRepublisher`: the latest stored released standings with the identity refreshed, nothing recomputed, `versions_released: 0`, no `ReleaseCompleted`, the file written after commit). Audit rows `standings.hidden` or `standings.curtain_updated` (subject `standings_curtain`, before and after values with the new version) and `release.run` with the reason `standings_hidden` or `standings_curtain_updated`. Saving the same values again stores nothing. With no published snapshot yet only the row is stored, and the first release applies it.
4. Reveal (`RevealStandingsAction`, ability `publicranking.reveal`): by the organizer with **Reveal now**, or by the system actor in `sems:release-due` once `reveal_at` has passed (D102). It deletes the row and stores a new unmasked version, audited `standings.revealed` (reason `scheduled reveal` for the system) and `release.run` with the reason `standings_revealed`. A reveal of shown standings is refused ("The public standings are already shown."). The system never reveals a curtain without a reveal time.
5. Releases keep running behind the curtain (D104). `SnapshotPublisher` reads the curtain with a locking read after it has locked the previous version, so on MySQL it sees a curtain committed while the release ran, and the builder masks the new version. Hide and reveal lock the version first too, so every path locks in the same order. If the file write after a hide fails, the error is reported and the old file is removed, so nginx falls back to the app and the masked row, so a release, a republish after a team or category change, a file repair and the closed-edition final snapshot all stay hidden. If the curtain cannot be read, the release fails and runs again the next minute: an error never reveals early.
6. Races: a hide, edit or reveal and a release serialise on the locked read of the previous version, and a conflict refuses with `SnapshotConflictException` and rolls back (OI-199).
7. Lag: a hide or reveal reaches an open page within the 15 s file cache plus the 30 s poll, a new page load within the 60 s shell cache, and a scheduled reveal adds up to one 60 s scheduler tick. Each change is a new version, so `isNewer` accepts it and the ETag changes. A page bundle from before SEMS-56 cannot read an Anonymous document (OI-197).

### End-of-day curtain (SEMS-73)

The organizer schedules a daily hide with **Schedule the curtain** on the Public standings page (D177). The schedule is one `curtain_schedules` row per edition, off by default.

1. Triggers: "Hide after the last scored event of the day is final" (the Day points of today are Final, D175), and optionally "Or hide every day at" a Manila time (`HH:MM`). Whichever comes first hides.
2. `sems:release-due` (`ReleaseDueCommand`) runs the scheduled reveal, then `HideStandingsOnScheduleAction`, then the release, in the same minute tick. A failure is reported and retried the next minute.
3. Guards: system actor only, the public edition is the active real edition, the schedule is on, not yet run today. In one transaction it locks the schedule row, re-checks `last_hidden_on` and the trigger, stores today, and stops if a curtain is already up. Otherwise it calls `HideStandingsAction` with the saved curtain, audited `standings.hidden` with the system as actor.
4. Saving the schedule (`SaveCurtainScheduleAction`, organizer only) locks the row, writes nothing when unchanged, and audits `standings.curtain_schedule_updated` (subject `curtain_schedule`).
5. Reveal is unchanged: Reveal now, or a reveal time the organizer adds afterwards (D102).
6. Follow link (D179): the Hide form and the schedule take an optional "Link to the official results". The snapshot `curtain` line carries `follow_url` only when set. The page shows "See the official results on The Voice Publication" as an outlined 44 px control, new tab, `rel="noopener noreferrer"`, with "(opens in a new tab)" for screen readers.

Why a scheduled command and not a delayed queue job (ADR-18): the queue docs note delayed dispatch is supported, but a two-hour delay held in the database queue is fragile across restarts and cache loss. A timestamp plus a minute scheduler is simpler and recoverable.

**Release timing (D29).** After `release_at`, the worst case until a viewer sees the change is the scheduler tick (60 s) plus the nginx file cache (15 s) plus the browser poll (30 s), which is 105 s. The pass criterion for the load test is under 120 s. The load test has not run.

## Snapshot content

Target: under 8 KB gzip (NFR-PERF-005). SEMS-69 measured the local snapshot (5 standings, 20 recent results, no history) at 930 bytes gzip, and 1070 bytes with six awardees, about 23 bytes each (OI-245). The earlier estimate of about 20 KB uncompressed and about 5 KB gzip was made for 50 recent results. The snapshot now carries 20 (`sems.public_snapshot.recent_limit`), so it is smaller. The load test replaces the estimate with a measurement.

| Field | Content |
|---|---|
| `schema_version` | `2`, the first key (`SnapshotBuilder::SCHEMA_VERSION`, SEMS-33, D56). A document without it is the version 1 shape, with `department` and `team_name` |
| `edition` | `id`, `name`, `year`. The `id` ties the file to its edition: the board route serves the file only when this id is the current public edition's, and a snapshot read from the database always gets its row's `edition_id` here, also a row stored before the field existed |
| `generated_at` | ISO 8601 with `+08:00`. The "Last updated" time shown to viewers is this value. A republish after a team or category change sets a new value (D52) |
| `version` | Integer counter, equal to `published_snapshots.version`. Each edition counts from 1. A republish after a team or category change also takes the next version (D52) |
| `final` | Boolean. True only for the snapshot stored when the edition was closed |
| `scoring_method` | `"percentage"`, written after `final`, only when the edition uses the percentage method ([09-scoring-rules.md](09-scoring-rules.md#overall-standings), D51). Absent for an accumulated edition |
| `standings[]` | `rank`, `team` (`code`, `name`, `squad_name`, `colors` with `fill`, `text`, `outline`, and since SEMS-59 `logo`: `/images/teams/<code>.webp` or null, taken from the Directory team list when the snapshot is written, D116; the page keeps only a path of that shape), `points` (a number with one decimal, the points total in both methods: the adjusted total once the final deliberation is Finalized, D81, D85, plus the released additions, D90), `score_percent` (percentage editions only, after `points`: the overall score, a number with up to two decimals), `gold`, `silver`, `bronze`, `events_counted`, `tied` |
| `recent[]` | Last 20 released final rankings, newest first: `event`, `category`, `ranks[]` (`rank`, `code`), `released_at`, `corrected`, `previous_ranks[]` while the correction is less than 24 hours old (`sems.public_snapshot.correction_note_hours`) |
| `awards[]` | SEMS-69, only when there is an awardee, after `recent`: one entry per active winner of an open award once the final deliberation is finalized, newest first: `award`, `event`, `code` (null in anonymous mode), `name` (the winner names joined with commas, null when the team itself won, D147), `points` (the award points, 0 for a recognition only award), `awarded_on` (`YYYY-MM-DD`, Manila). Left out under the curtain (D145) |
| `history[]` | SEMS-45: one entry per Manila day with a release, oldest first: `day` (`YYYY-MM-DD`) and `points[]` (`code`, `points`), each team's running total of released points at the end of that day, summed from the counted final rankings by their release time. Each event adds its adjusted points, which equal the raw points until Finalize. Since SEMS-52 each released addition also adds on its awarded day, and a day with only additions has its own entry (D95). Since SEMS-79 each category deduction comes off on its report day the same way (D205). Empty in a percentage edition. A document published before SEMS-45 has no `history`; the page then hides the race chart |
| `curtain` | SEMS-56, only while the standings are hidden, after `notes`: `mode` (`curtain` or `anonymous`), `headline`, `message` (text or null, line breaks kept), `reveal_at` (ISO 8601 with `+08:00`, or null), and since SEMS-73 `follow_url` only when set (D179). `schema_version` stays 2 and a shown document has no `curtain` key (D106). With it, `standings` is empty (Curtain) or carries `team: null` on every row (Anonymous), and `history` and `notes` are empty |
| `categories[]` | SEMS-80 (D211, D212), after `awards` and before `history`, only while the organizer shows the category filter and the curtain is down, and only for categories with at least one counted released event: one entry per category in category sort order, `name`, `color` (the category colour token) and `rows[]` (`code`, `points` as a number with one decimal, `rank`, `tied`) in category rank order. Points are the category's event points after event deductions, less its category deductions, additions left out; ties break on that category's gold, silver and bronze. The same raw points in a percentage edition. Absent when the filter is off, so every earlier document is unchanged **Removed in SEMS-82 (D233).** |
| `notes[]` | One sentence per group of tied teams: "BC and CEAT are tied on points and every tie-break rule. COA will decide." In a percentage edition: "BC and CEAT are tied on the overall score and every tie-break rule. COA will decide." The deciding body is the tabulator panel label from branding (D58), COA in the NDDU deployment |

Backward compatibility (SEMS-33): the document renamed `department` to `team` and `team_name` to `squad_name` and added `schema_version` 2. The page's parser (`resources/js/components/public/snapshot.ts`) still reads a version 1 document with `department` and `team_name`, so a file or row published before the rename keeps working. `inputs_hash` of the stored standings is unchanged ([07-data-model.md](07-data-model.md#standings-and-publication)).

Backward compatibility (SEMS-18):

- An accumulated document was byte for byte what it was before SEMS-18 until the SEMS-33 rename above.
- Clients read a missing `scoring_method` as accumulated.
- Clients refuse a document with an unknown `scoring_method`, or a percentage document with a standing that has no `score_percent`. The page treats that as a fetch error and keeps the last data.
- As built the shared client schema `publicStandingsSchema` in `frontend/packages/api-client` (`src/schemas/public.ts`) is behind this document: its `edition` has `name` and `year` but no `id`, and it has no `scoring_method` and no `score_percent`. Zod drops the unknown keys rather than failing, so it would read a percentage document as an accumulated one. Only the client's `publicStandings` call uses it, and no app calls that today: the public page reads the document with its own parser (`resources/js/components/public/snapshot.ts`). Updating or removing it is OI-134.

The HTTP `ETag` is `"v{version}-{first 12 hex characters of the SHA-256 of the body}"`. The earlier PRD draft named the time field `updated_at` in one place and `generated_at` plus a body `etag` in another. `generated_at` and `version` are the canonical names. The `etag` is an HTTP header only.

Example (illustrative numbers consistent with EX-A to EX-D in [09-scoring-rules.md](09-scoring-rules.md), not official points):

```json
{
  "schema_version": 2,
  "edition": { "id": 3, "name": "NDDU Intramurals 2026", "year": 2026 },
  "generated_at": "2026-12-14T16:05:00+08:00",
  "version": 17,
  "final": false,
  "standings": [
    {
      "rank": 1,
      "team": {
        "code": "BC",
        "name": "Business College",
        "squad_name": "Red Lions",
        "colors": { "fill": "#C8102E", "text": "#C8102E", "outline": null },
        "logo": "/images/teams/bc.webp"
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
  "history": [
    {
      "day": "2026-12-14",
      "points": [
        { "code": "BC", "points": 27.0 },
        { "code": "CEAT", "points": 26.3 }
      ]
    }
  ],
  "notes": []
}
```

A percentage document differs only in these fields (illustrative, EX-H in [09-scoring-rules.md](09-scoring-rules.md)): `"final": false, "scoring_method": "percentage"` at the top, and each standing carries the overall score after the raw points, for example `"points": 55400.0, "score_percent": 43.75`.

## Routes

| Route | Name | What it serves |
|---|---|---|
| `GET /` | `home` | The Inertia page `Ranking` with the newest snapshot as a prop (or null before the first release), and `release_delay_minutes`, the released edition's delay, only once a snapshot is released (null before, D267). No session, no cookies. `Cache-Control: public, max-age=15, stale-while-revalidate=60` |
| `GET /board/standings.json` | `board.standings` | The file `storage/app/board/standings.json` as written when its `edition.id` is the current public edition's, otherwise the newest `published_snapshots` row of that edition. `404` with `{"message": "Standings will appear after the first verified result is released."}` when no snapshot belongs to the current edition. `ETag`, and `304` on `If-None-Match`. Same cache header |
| `GET /api/v1/public/standings` | `api.public.standings` | The newest `published_snapshots` payload from the database, with the same ETag and cache headers. `404` problem+json before the first release ([08-api.md](08-api.md)) |
| `GET /schedule` | `schedule` | The Inertia page `Schedule` with the public edition's sessions as a prop (or null before a real edition exists). No session, no cookies. Same `Cache-Control` as `/` |
| `GET /slides/{file}` | `slides.image` | A slide image from the private `local` disk (`slides/`), only while an active slide points at it, else `404`. `file` must match 40 letters and digits with `.png`, `.jpg` or `.webp`. The stored type, `nosniff`, `Cache-Control: public, max-age=300`, no session and no cookies. nginx rate limits it in the `sems_public` zone like `/branding/` |

The document the page shows, the file and the API all come from the same `published_snapshots` payload, so they never disagree. Which edition is served: the active real edition, else the closed real editions. Rehearsal editions are skipped. The edition is chosen by `PublicSnapshotLocator`, which does not follow the edition switcher or the rehearsal fallback of D45.

## Caching and spike control

| Layer | Setting |
|---|---|
| Browser | Poll every 30 s (plus or minus 10 percent) with `If-None-Match`. A 304 costs almost nothing. Pause when the tab is hidden and poll at once when it is shown again. A failure backs off to at most 5 minutes. A request times out at 10 s. The request omits credentials |
| nginx, snapshot | `deploy/nginx/sems.conf` serves `/board/standings.json` from `shared/storage/app/board/standings.json` with `Cache-Control: public, max-age=15, stale-while-revalidate=60` and an ETag, behind a request-rate zone, and passes to PHP only when the file is missing. The PHP app is not involved while the file exists, so nginx cannot check the edition of the file: an old file is served until the release run removes it, which is at most one scheduler tick (60 s) |
| nginx, page shell | Caches the HTML of `/` for 60 s in a FastCGI cache and serves it stale when PHP or MySQL errors, with a lock and a background update (D27). The shell is identical for everyone. A request with an Inertia header bypasses the cache and is not stored in it, so an Inertia JSON visit cannot replace the HTML a browser navigation reads |
| nginx, schedule shell | `location = /schedule` is a copy of `location = /`: the `sems_public` limit (burst 60), the `sems_shell` cache for 60 s, stale on error, and bypass on Inertia headers. A saved reschedule reaches viewers on reload within the 60 s shell cache plus the 15 s browser max-age. With PHP or the database down, the stale shell is served with the data of its last render, and there is no static JSON fallback. Query strings get their own cache entries, and the rate limit bounds cache busting |
| Static assets | The PWA assets under `/volunteer/assets/` and `/judge/assets/` have hashed filenames and a one-year `immutable` cache. The file has no cache rule for the Inertia build assets under `/build/` |
| Optional CDN | A free CDN in front, if NDDU IT allows DNS changes (OI-26). Not required |
| Fallback | If PHP or the database is down, nginx still serves the cached shell and the last snapshot file |

**The shell is cacheable.** Laravel's `web` middleware group starts a session and queues cookies, and a response with `Set-Cookie` is not cached by nginx's FastCGI cache by default. `App\Shared\Http\PublicPageRouteGroup` therefore puts `/` and `/schedule` in the `web` group with the shared cache header and removes `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession` and the request-forgery middleware from it. The page has no form, so none is needed. `HandleInertiaRequests` stays, shares only the application name, and only the Inertia asset version and the page component are in the response. A test (`tests/Feature/Shared/PublicPageTest.php`) asserts that the response has no cookie. Spike S5 must still prove on the real host that the cached shell survives a stopped `php-fpm` and records the nginx settings.

Load arithmetic is in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md).

## Page behaviour

The page is `resources/js/pages/Ranking.vue`, which renders `resources/js/components/landing/LandingPage.vue`. The standings are drawn by `resources/js/components/public/Leaderboard.vue` as the infield track of SEMS-15: one lane per team on the NDDU green field, each team a bib plate placed along its lane at its share of the leader's points, with the points and the gap to the leader ("Leads", "3.5 behind", "Level on points") at the lane end. The leader's lane is the only gold on the page. Released results are listed once by `RecentResults.vue` (code plus team name, the Corrected tag with its time, "Previous ranks: ..." for 24 hours), followed by `OrganisationsSection.vue` (the path a result takes: SSG volunteers enter, COA verifies, the release delay, TVP posts; NDDU hosts, JPG builds), `FaqSection.vue` and the footer. The ticker and the separate "By event" view were removed in SEMS-15 because the ticker made the whole page scroll sideways and the same results were shown three times. SEMS-17 made the field a live race track without bringing the ticker back: a points scale with dashed distance markers, team-coloured trails, a double finish line, a race-in on first load (bibs run to their places while the points count up from zero), a "+points" flag when a snapshot raises a team, a "Live" pill and one sentence that states the race. `RecentResults.vue` stands each result's first three places on podium steps on a release timeline and marks a release from the last 30 minutes "Just released" (`isFreshRelease`). The details and the reduced-motion path are in [DESIGN.md](../DESIGN.md). The snapshot is validated on arrival, and an older `version` never replaces a newer one. A republish after a team or category change (D52) reaches the page through the same 30 s poll and ETag. The "+points" flags and rank arrows compare team codes and points, which a colour or name change leaves alone, and the race-in plays only on first load, so the new colours and names appear without a flag or a race replay.

Since SEMS-74 (D263 to D267) the page follows the reference design: a green gradient by default and a pale mint light theme, Tinos italic headings and DM Sans text. The standings sit on a white card beside the title, the stamp, the Live pill, the race sentence and the KISLAP '26 block with its CSS prism. Each team is a horizontal bar holding its logo, name and medals, sized as a fixed floor plus its share of the scale above the low tick, with the points beside it and the gap, department and counted events below; phones hide the scale. Each released result draws its places as columns that fall with the rank on a two-column timeline. The organisations form a row of round marks joined by a line, and the FAQ is a card with numbered questions. The verification sentence and the first FAQ answer name the real release delay from `release_delay_minutes` (D267). Where this paragraph and the one above disagree, this one is current.

| State | Display |
|---|---|
| Before the first release | "No standings yet. Standings will appear after the first verified result is released" |
| Normal | Five lanes ordered by rank on the green infield (one lane per team at every width) under a points scale, the latest released results, an "Updated hh:mm Manila time. Checked just now." stamp, a "Live" pill and a sentence such as "Red Lions lead Yellow Tamaraws by 17.0 points." |
| Tie | Lanes show "Tied for 4th with CHS", and a note under the lanes says which teams are tied (FR-PUB-009) |
| Percentage edition | See [Percentage mode](#percentage-mode) |
| Corrected | Tag "Corrected" on the event and a line "Previous ranks: ..." while it is less than 24 hours old |
| Offline browser | Banner "You are offline. Showing last update 15:20" |
| Fetch error | Keep the last data, show "Could not refresh the standings. Showing the last update at 15:20. Trying again shortly.", retry with backoff |
| Closed edition | Final standings with a "Final" badge |
| Curtain (SEMS-56) | The standings area between double ink rules: "Standings hidden for the final reveal", the headline in Tinos italic, the message as plain text with its line breaks, and "Reveal at 16:00, Manila time. In 25 minutes" in tabular figures, "Revealing shortly" once the time has passed. No lane, rank, point, race chart or tie note. TV mode shows the curtain full height. The countdown changes once a minute and is not announced by screen readers. Since SEMS-73 the curtain drops in from the top (D180) and shows the follow link when set; TV mode sizes the link at 3vh |
| Anonymous (SEMS-56) | A short curtain above the lanes, then the lanes with ranks and points, each with a striped mystery bar showing "?" and "Mystery team". No race sentence, race chart or tie note |
| Revealed (SEMS-56) | The next poll brings the full standings and the race-in plays once |
| Category view (SEMS-80) | With `categories[]`, a button group "Rank the teams by category" sits above the lanes: "All categories" and one button per category, the chosen one pressed. A category view keeps the lanes and ranks but shows that category's points only, with the note "Ranked by released Sports points only, after deductions. Special awards and daily rankings are not counted here." The race chart, the movement flags and the events and medals text hide. The choice lives in `?category=` (replaced, not pushed); an unknown name shows all categories. TV mode shows all categories |
| Awards (SEMS-69) | Once the deliberation is finalized and published, an "Awards" group heads the latest results: each award title, its event, "+7.5 points" above 0 points, and the winner's name with the team chip and squad name (the name only in anonymous mode). The section shows when there are results or awards. All text goes through Vue interpolation, never `v-html` |

### Percentage mode

When the snapshot has `"scoring_method": "percentage"` (SEMS-18, D51), the page and TV mode run on the overall score instead of the points:

- The lanes, the bib positions and the scale run from 0 to the leader's overall score. The unit is `%` with two decimals.
- The count-up on first load and the "+" flags show percent.
- The gap at the lane end reads, for example, "6.25 % behind", and equal scores read "Level on score".
- The race sentence reads, for example, "Black Manta Rays lead Red Lions by 6.25 percentage points." A line under it says "Percentage-based standings. Each category is worth a set share of 100 percent, and the category winner earns all of it."
- The raw points stay in the lane meta, for example "554.0 points."
- A category view ranks by raw category points, not the percentage (SEMS-80, D211). The category score breakdown stays staff only.

### TV slideshow (SEMS-66)

TV mode (`?tv=1` or the toggle) plays the slides of the `slides` prop full screen in order and loops (D126 to D131). `resources/js/components/public/tvSlides.ts` parses the prop (unknown kinds, bad durations and image slides without a URL or alt text are dropped; without a Standings slide the Standings slide is added) and holds the skip and step rules; `useSlideshow.ts` times each slide from `performance.now()`, never from a repeating interval; `TvSlide.vue` renders every kind but Standings, and `TvControls.vue` holds the kiosk controls.

| Slide | Default | Content |
|---|---|---|
| Standings | 25 s, always on | The TV board as before: wordmark, title, updated stamp, live pill, race line, clock, lanes, curtain or empty state. The race-in replays each time it enters |
| Latest results | 15 s | The released results of the snapshot (`RecentResults`) and, since SEMS-69, up to two awardees after them (four rows in all). Skipped while there is neither or the curtain is up |
| Coming up | 15 s | SEMS-80 (D214): "Coming up" over up to 6 public sessions that have not ended, soonest first: the Manila start time (with the date when not today), the event name, the label and venue, and the tags "Under way" and "Closed to the public". "Nothing else is scheduled today." when none is left. Never skipped. Added at the end of the order for an existing database; the organizer moves or turns it off |
| SEMS introduction | 10 s | The wordmark, "SEMS, the Scoring and Event Monitoring System", the verification sentence with the tabulator label, the edition name (D130) |
| Official partnership | 10 s | "An official partnership of" over the logo, label and name of the admin, organizer, tabulator and publication panels, from the branding |
| Made by JPG | 8 s | The admin panel logo, "Made by" its label, its name and the credit line of the organisations section |
| Image | 10 s | An organizer graphic, letterboxed full bleed with its alt text. Skipped from then on if it fails to load |

| Event | Behaviour |
|---|---|
| A slide's time is up | The page turn to the next playable slide (D132): a 900 ms wipe behind a moving ink rule, the old slide sinking back, then the new content rising in order; a 300 ms fade under reduced motion |
| Snapshot poll (30 s) | Updates the standings and results in place; the timer and the slide do not change |
| Slide list refresh | `router.reload({ only: ['slides', 'upcoming'] })` every 5 minutes, when the tab returns and, when the list has a Coming up slide, once on entering TV mode (SEMS-80); the new list applies at the next slide and a session that has ended drops out the next time the slide shows. A failed refresh keeps the current list |
| Pointer move or focus | The controls show for 3 s: Previous, Pause or Play, Next, "Slide N of M", Full screen, Exit TV mode |
| Keys | Space pauses or plays, Left and Right step, Escape exits |
| A control has focus, or the tab is hidden | Rotation holds and resumes with the time that was left (WCAG 2.2.2) |
| TV mode starts or ends | Screen Wake Lock is requested or released, full screen is left on exit; a browser that refuses either keeps playing |
| Empty or invalid prop | Only the Standings slide plays |

## Schedule page (SEMS-45)

A read-only page at `GET /schedule` shows when and where each event is played (FR-PUB-015, D64). It is a second Inertia page beside the standings. It reads no results, so it is not tied to the release delay.

### Behaviour

- The route `schedule` renders the page `Schedule`. It is owned by Events (`app/Features/Events/Api/public-routes.php`, controller `SchedulePageController`) and has the same middleware as `/`: no session, no cookies, `Cache-Control: public, max-age=15, stale-while-revalidate=60`. `HandleInertiaRequests` shares only the application name.
- The edition is the first of `CurrentEdition::publicCandidates()`: the active real edition alone, else the closed real editions newest first, never a rehearsal edition. `PublicSnapshotLocator` reads the same method, so there is one rule. A closed edition shows a Final tag.
- `PublicScheduleQuery::forPublicEdition()` returns the `schedule` prop (or null) through the Events catalog and one read of `schedule_changes`. The query count is constant: 10 warm since SEMS-59 (one read of `event_session_entries` joined through `event_entries`), 11 since SEMS-67 (one read of the scheduled rounds through `RoundSchedule`, constant with size), test bound 11 (D61).
- Since SEMS-67 (D133) the scheduled rounds of the edition are listed beside the sessions, in the same order. A round row uses the round's name as its label and its own time, venue and day. A match round shows its two sides. A side that is not known yet shows its placeholder, such as "Winner of Round 1". Scores and round results are never shown. Rounds have no schedule-change history, so `rescheduled_at` is always null for a round and a moved round shows no "Rescheduled" tag (OI-234).
- Since SEMS-70 (D148, D150) the rounds of a generated bracket are listed as ordinary match rounds with their sides and placeholders, such as "Winner of Semifinal 1" or "Loser of Winners Final". A Grand Final Reset that is not needed, because the winners champion won the Grand Final, is left out (`SkippedRounds` in `EloquentRoundSchedule`). The schedule payload has no new field. The public snapshot is unchanged and `schema_version` stays 2: no bracket, league table or placing reaches the public side, only the approved final ranking after release (OI-230).
- Since SEMS-78 (D193, D197, D199) the Final of a round robin and final is listed with "League rank 1" and "League rank 2", or "Waiting for the league tie", until it resolves. A labelled entry is named "CODE (label)" in the matchup `sides`, so two entries of one college show apart. The `teams` list of a row stays the deduplicated team codes, because it is the filter and colour key (drift row 67). Match and period scores never reach the public side: the schedule, the snapshot, the bracket and the Telegram board carry no `raw_score`, `period_scores` or score line, and `EndToEndTest` asserts that the public standings JSON has no such key (D197). One place per college changes only the places used for points, so it reaches the public side through the released standings like any final ranking.
- Each row carries the span of its event (D137). The category line shows it only when the event spans several days, for example "Sports · Day 1 to Day 5".
- Times are UTC ISO 8601 strings and the browser shows Asia/Manila in 24-hour form. Sessions are ordered by start time, then event name, then session id. Days are grouped by Manila date, with "Day N" from `day_number` when it is set. The page opens on today, else the next day with sessions, else the first day.
- Each row shows the time, the duration (end minus start), the event, the category, the venue and the teams. Since SEMS-59 (D116) a session that lists the entries playing in it shows those teams, and a session of exactly two such teams is a matchup: both logos and codes facing each other across "vs", with the squad names, for example "Basketball (Men), Elimination Day 1 · Game 1: CEAT vs SHS". A session that lists none shows the teams entered in its event, as before.
- Markers are recomputed every 60 s from the clock, with no polling. Viewers reload to see changes. Now: started and not ended. Started: started, no end time, same Manila day. Done: the end time has passed, or there is no end time and its Manila day has passed. Up next: all sessions at the earliest upcoming start.
- Team and category filters run in the browser and are kept in the URL query (`day`, `team`, `category`). Unknown values are ignored and never echoed. The server reads no input. There is no venue filter, TV mode, calendar export or reminders.
- A "Rescheduled" tag shows the time of the latest `schedule_changes` row made on or after the first day of the edition (Manila time). Time and venue edits made while the schedule is still being drafted, before that day, do not count. There is no "Result released" tag, because Events may not read Submissions. The page links back to the standings.

### Prop allow-list

| Key | Fields |
|---|---|
| `schedule.edition` | `name`, `year`, `final` |
| `schedule.teams` | `code`, `name`, `squad_name`, `colors` (`fill`, `text`, `outline`), `logo` (a `/images/teams/<code>.webp` path or null, SEMS-59). Only the teams entered in an event that has a session |
| `schedule.sessions` | `starts_at`, `ends_at`, `label`, `day`, `venue`, `event`, `category`, `scored`, `teams` (codes: the session's own teams when it lists them, else the event's), `matchup` (true when the session lists its teams), `rescheduled_at` (null for a round), and since SEMS-67 `sides` (for a match round, two items of `team`, a code or null, and `label`, the code or a placeholder such as "Winner of Round 1"; empty otherwise) and `days` (the event span, such as "Day 1 to Day 5", or null), and since SEMS-71 `open_to_public` (the event's `is_open_to_public`; false shows a "Closed to the public" tag, a missing key counts as open). Sessions and scheduled rounds share this list |
| `branding` | The same as `/` |

### States

| State | What the page shows |
|---|---|
| No real edition yet (`schedule` null) | An empty state |
| Edition without sessions | An empty state |
| Filter with no match | A no-match message |
| Every team of the edition entered | Nothing on the row. A line above the list says "All N teams take part unless a session lists its teams." |
| Some teams entered | The team logo, a chip with the code, plus the squad name |
| Head-to-head session (`matchup` with two teams) | Both logos with code and squad name, home and away across "vs" ("against" for screen readers). Stacked under each logo below 640 px, side by side from 640 px |
| Match round (`sides`) | The same matchup as a head-to-head session. A side not known yet shows its placeholder ("Winner of Round 1") in muted text where the code goes, with no logo |
| Event over several days (`days`) | The span in the category line, for example "Day 1 to Day 5", or dates such as "Mar 23 to Mar 27" when the day numbers are missing |
| Logo missing or not loading | A plate with the team code in its place, the same size, so nothing shifts |
| Scored event with no entry | "Teams to be announced" |
| Unscored event | "Not scored", no teams |
| Null end time | "End time to be announced", no duration |
| Null venue | "Venue to be announced" |
| Closed edition | A Final tag |

## Layout and sharing

- Mobile first, single column on a narrow screen.
- Team colours only on small badges and bars, never as text on white without the accessible variant ([16-ux-and-ui.md](16-ux-and-ui.md)).
- The page sets a title (`{edition name} standings`), a description, `og:type`, `og:title`, `og:description`, the Twitter `summary` card and, since SEMS-15, `og:image` with its width, height and alt: `/images/brand/og-sems.png` (1200 x 630, the SEMS wordmark on the infield green). The owner confirmed OI-51 for the public page. The URL is absolute when `VITE_APP_URL` is set at build time (`.env.example` sets it from `APP_URL`), otherwise root-relative.
- No analytics scripts and no cookies. The only browser storage is the light or dark choice in `localStorage` under the shared key `sems.theme`, the same key and `data-theme` contract as the PWAs (`@sems/ui/theme`). A choice stored under the old key `sems.public.theme` is moved to the shared key once and the old key is removed. `/theme-init.js` (same origin, so it passes `script-src 'self'`) applies the stored choice and the matching `theme-color` before the first paint. If SSG wants counts, use server access logs only.
- Green by default whatever the system prefers, with a toggle to the light mint theme (D263), and WCAG 2.2 AA (FR-PUB-010) by design. TV mode (`?tv=1` or the toggle) is the slideshow of [TV slideshow](#tv-slideshow-sems-66): its Standings slide shows the standings card full screen with every lane, the clock and the updated stamp, and the controls stay hidden until the pointer moves or a control gets focus. The faces are the self-hosted Tinos and DM Sans under the OFL ([06-tech-stack.md](06-tech-stack.md)). No accessibility tool has been run against the page (axe is not installed, [20-testing.md](20-testing.md)).
- English only (OI-18).
- The page footer lists the public pages (Standings, Schedule) and states: "These pages show team standings, award winners and the event schedule only, set no cookies and collect no personal data." The schedule page sets its title (`{edition name} schedule`), description and the same `og:image` through the shared `PublicHead.vue`.
