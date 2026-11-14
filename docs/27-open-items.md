# 27 Open items and assumptions

| Field | Value |
|---|---|
| Topic | Everything that is not decided, with a default, an owner and a date, plus the assumptions the docs rely on |
| Answers | What is still unknown. What default the docs use meanwhile. Who must answer and by when. Which unknowns of the original brief map to which item. Where the docs and the repository differ (the drift list) |
| Owns IDs | `OI-01` to `OI-180`, assumptions `A1` to `A20`, drift rows 4 to 54 |
| Related | [26-decisions.md](26-decisions.md), [21-delivery-plan.md](21-delivery-plan.md) |
| Status | Updated 2026-11-14 in SEMS-53: OI-10 closed by D69 and D70, OI-76 narrowed, OI-173 to OI-180 added. Before that, 163 items, 159 open and 4 closed (OI-45, OI-69, OI-80, OI-148), updated 2026-11-12 in SEMS-45 (OI-156, drift row 54, and OI-157 to OI-163 from the repository audit added) and in SEMS-44 (OI-85 narrowed, OI-151 noted, OI-154 and OI-155 added, drift row 53). SEMS-43 moved the drift list here. Long entries have a detail section. No item is closed by guessing. History in [30-change-log.md](30-change-log.md) sections M, N, O, Q, R, V, W and X |

Priority: **P1** blocks build or go-live. **P2** is needed before the freeze. **P3** can wait. Status is Open unless stated. An open item is never closed by guessing. It is closed by an answer from its owner, which then becomes a decision in [26-decisions.md](26-decisions.md).

## Register

| ID | Item | Default used in these docs | Owner | Needed by | P | Status |
|---|---|---|---|---|---|---|
| OI-01 | How judge scores combine into a final rank per event (average, trimmed mean, rank sum) | SSG picks the method per event on the judging setup. `average` is built (TB-11) and `rank_sum` since SEMS-50 (D67): the COA 2026 workbooks use the average of the judge totals for the Hiyas segments and the sum of each judge's ranks for the academic, socio-cultural and booth events. A new setup starts `unset`, and tabulation is refused until an implemented method is set. `trimmed_mean` is listed and refused | SSG | Nov 10 | P1 | Open |
| OI-02 | Multi-stage contests such as Hiyas, and rubric weights per event | Per-event configuration, no default weights. [Detail](#oi-02) | SSG | Nov 10 | P1 | Open |
| OI-03 | League points for round-robin (win, draw, loss) | 3, 1, 0 (ASSUMED). Not built in TB-11: a round-robin event is entered as a final ranking like any rank-based event, and no league points are computed | SSG | Nov 10 | P2 | Open |
| OI-04 | Head-to-head and rubric tie-break defaults | Rule list empty until SSG sets it | SSG | Nov 10 | P2 | Open |
| OI-05 | Tie policy for points (average, share_higher, share_lower) | `average` (ASSUMED). As built `events.tie_policy` defaults to `average` and the engine supports the other two per event | SSG | Nov 10 | P1 | Open |
| OI-06 | Forfeit ranking (contiguous or leaving gaps) | Contiguous (ASSUMED). As built `events.forfeit_policy` defaults to `close_gap`, and `keep_rank` is available per event | SSG, COA | Nov 10 | P1 | Open |
| OI-07 | Per-event points tables | None defined. SSG enters them. As built no real points table is seeded. The rehearsal edition carries demonstration values (D41) | SSG | Nov 17 | P1 | Open |
| OI-08 | Number of scoreable events and gender splits (individual or team, men or women categories) | Count in the reference data is an upper bound | SSG | Oct 25 | P2 | Open |
| OI-09 | Does JPG or any role need a read-only audit view for department representatives | No | SSG | Nov 10 | P3 | Open |
| OI-10 | Export formats beyond PDF and Excel | CSV, XLSX and PDF, nothing else (no JSON, OI-10 default extended by the owner in SEMS-53) | SSG | R2 | P3 | Closed by D69 and D70 |
| OI-11 | Should departments have a logged-in representative role | No, departments are data only | SSG | Nov 10 | P3 | Open |
| OI-12 | Messenger or Telegram for group posts | Telegram. Messenger is stretch with no commitment | SSG, TVP | Nov 1 | P2 | Open |
| OI-13 | Volunteer to event assignment model (per venue, per event or per day) | Per event, with floaters | SSG | Nov 10 | P2 | Open |
| OI-14 | Volunteer edit window after submit | 10 minutes (ASSUMED). As built the setting `submissions.edit_window_minutes` defaults to 10 and JPG can change it | COA | Nov 10 | P2 | Open |
| OI-15 | Does the public page show placement names or departments only | Departments only. As built a released event lists ranks against department codes, and the standings carry the department code, name, team name and colours | SSG | Nov 10 | P2 | Open |
| OI-16 | Standings visibility for SSG, TVP, JPG, COA | All four see projected, labeled standings (ASSUMED, resolves a contradiction between the information file and the interview). As built the policy admits all four roles, and standings pages exist in the COA, SSG and TVP panels. The JPG panel has none, so JPG reads the public page | SSG, COA | Nov 1 | P1 | Open |
| OI-17 | Is a score-sheet photo mandatory per result | Optional | COA | Nov 10 | P2 | Open |
| OI-18 | Language of public page (English only or bilingual) | English | TVP | Nov 17 | P3 | Open |
| OI-19 | Accessibility requirements beyond WCAG 2.2 AA targets | AA target | JPG | Nov 17 | P3 | Open |
| OI-20 | Does COA see judge handles next to scores | Yes, with a setting to mask | COA | Nov 10 | P2 | Open |
| OI-21 | COA quorum (one member or two) for approval | One member | COA | Nov 10 | P2 | Open |
| OI-22 | Filipino labels in the UI | Not planned | SSG | R2 | P3 | Open |
| OI-23 | Official department color values | Proposal in [UX and UI](16-ux-and-ui.md) | SSG, TVP | Nov 10 | P3 | Open |
| OI-24 | Archive policy for closed editions | Read-only archive | SSG | Dec | P3 | Open |
| OI-25 | Retention period for audit rows and score-sheet photos | Until the edition is archived (period not set) | DPO, SSG | Nov 17 | P2 | Open |
| OI-26 | Domain name for the system | Example subdomain only | NDDU IT | Oct 25 | P2 | Open |
| OI-27 | SSG request to unlock a judge's scores | Request record, COA acts. As built SSG files a request with a reason (`unlock_requests`), COA answers it, and each step is audited | COA | Nov 10 | P2 | Open |
| OI-28 | Late-result policy after the daily lock | COA may reopen with reason | COA | Nov 10 | P2 | Open |
| OI-29 | Venue clash and rescheduling workflow | Out of scope. Schedule is edited by SSG | SSG | R2 | P3 | Open |
| OI-30 | Sponsor or partner display on the public page | None. As built since SEMS-15 the public page has no "Partners" section: the TB-11 section of that name, which listed SSG, COA and TVP, was replaced by an organisations section that shows the path a result takes ([14-public-ranking.md](14-public-ranking.md)). No sponsor is shown. SEMS-15 did not answer the question | TVP | R2 | P3 | Open |
| OI-31 | Email provider for staff mail | Not chosen. Email is last in channel order | JPG | Nov 17 | P3 | Open |
| OI-32 | Shared team accounts versus individual accounts for volunteers | Individual | SSG | Nov 10 | P2 | Open |
| OI-33 | Single sign-on with a university account | Not planned | NDDU IT | R2 | P3 | Open |
| OI-34 | Feedback channel during the event | Telegram group | SSG | Nov 27 | P3 | Open |
| OI-35 | University server specifications | Unknown. [infrastructure and deployment](19-infrastructure-and-deployment.md) minimum applies. As built `deploy/` assumes nginx with PHP-FPM on a Unix socket, supervisor, cron and Reverb on 127.0.0.1:8080 (ASSUMED, placeholder values, never run on a host, OI-70) | NDDU IT | Oct 14 | P1 | Open |
| OI-36 | PHP version and process permissions on the host | PHP 8.4 or 8.5 with long-lived processes. As built `deploy/` names the `php8.5-fpm` socket and runs two `queue:work` processes and `reverb:start` under supervisor as `www-data` (ASSUMED) | NDDU IT | Oct 14 | P1 | Open |
| OI-37 | Expected attendance and public viewers | 1,500 peak (ASSUMED) | SSG | Nov 1 | P2 | Open |
| OI-38 | DPO review of privacy notice and processors | Draft in [privacy](18-privacy.md) | NDDU DPO | Nov 17 | P1 | Open |
| OI-39 | Are participant photos allowed, and may score-sheet photos (which can show names and signatures) be stored | Participant photos are not collected. Score-sheet photos are stored (MVP). The DPO confirms | DPO, SSG | Nov 17 | P2 | Open |
| OI-40 | Are participant rosters supplied by SSG | No rosters. Entries are by department | SSG | Nov 1 | P2 | Open |
| OI-41 | Security defaults (PIN lockout 5, password length 12) | As stated. Two-factor applies to `admin`, `organizer`, `tabulator` at R2 (D34) | COA, JPG | Nov 10 | P2 | Open |
| OI-42 | Backup RPO and RTO targets | 15 and 30 minutes on event days. As built a 15-minute database dump exists behind the flag `flags.backup.frequent`, which is off by default, beside a nightly archive at 02:00 Manila time (ADR-40). No restore time was measured (OI-70) | JPG, SSG | Nov 17 | P2 | Open |
| OI-43 | Actual event dates. The information file says Dec 12 to 19 and notes it is not final | Dec 12 to 19, schedule logic tolerates changes | SSG | Oct 14 | P1 | Open |
| OI-44 | Builder capacity and team size | About 160 hours solo to Nov 27 (ASSUMED) | JPG | Oct 14 | P1 | Open |
| OI-45 | Duplicate of OI-15. Closed as a duplicate, the ID is kept for traceability | See OI-15 | SSG | Nov 10 | P2 | Closed (duplicate) |
| OI-46 | Whether non-competitive items (masses, services, ceremonies, parade, awarding) are scored | Not scored, may appear on the schedule with `is_scored = false` | SSG | Oct 25 | P2 | Open |
| OI-47 | Whether partner-club events such as Likas Teatro Play are scored | Not scored until SSG confirms | SSG | Oct 25 | P2 | Open |
| OI-48 | Who owns and maintains the system after the event | JPG, with a handover ([training and handover](24-training-and-handover.md)) | JPG, SSG | Dec | P2 | Open |
| OI-49 | Final 2026 event list | Last year's two schedules are reference data, events are fully data-driven. As built no 2026 event is seeded and there is no import (OI-75) | SSG | Oct 25 | P1 | Open |
| OI-50 | Which events derive their final ranking from rounds, and by which rule (`last_round_only`, `sum_of_round_scores`, `weighted_rounds`). The PRD cited OI-29, which is the venue-clash item, so this item did not exist | The final ranking is entered directly. Rounds are informational | SSG | Nov 10 | P2 | Open |
| OI-51 | Logo usage permission for the NDDU seal and each organisation logo, and the official brand assets | Each organisation logo appears only in its own panel. [Detail](#oi-51) | SSG, TVP, NDDU | Nov 17 | P3 | Open |
| OI-52 | End times, venues and times missing from the source schedules (FLORA lists only a start time per event. FLORA Likas Teatro Day 4 has no time. SIDHI Likas Teatro has no venue) | `ends_at` and `venue_id` are nullable (D33). SSG supplies them in the 2026 schedule. As built both columns of `event_sessions` are nullable, and the judge token expiry handles a last session with no end time (D42) | SSG | Oct 25 | P2 | Open |
| OI-53 | Where cross-feature tests live (architecture rules, the access-matrix dataset, browser tests) | Root `tests/`. Feature tests stay in `app/Features/<Feature>/Tests`. As built `tests/Architecture`, `tests/AccessMatrix`, `tests/Feature` and `tests/Spikes` exist. Browser tests do not (OI-71) | JPG | Oct 18 | P3 | Open |
| OI-54 | Duplicate event names: FR-EVT-018 says warn, the data model has a unique (`edition_id`, `name`) | The unique constraint wins. SSG disambiguates names, for example "Basketball (Men)" | SSG | Oct 25 | P3 | Open |
| OI-55 | Where evidence photos are stored for forfeit reports and for a COA paper-tally entry (FR-JDG-016). `attachments` is keyed to result versions only | Forfeit photos use `attachments.forfeit_report_id`. The paper-tally photo is decided when judging is built. As built the paper-tally photo of a COA entry for an absent judge is a row of `judge_tally_photos` (disk, path, size, SHA-256, revision, entered by), kept apart from `attachments` | JPG, COA | Nov 1 | P2 | Open |
| OI-56 | How roles are stored: a `users.role` column or `spatie/laravel-permission` tables (two sources of truth) | The `users.role` column. If the package is approved it becomes the source and the column is dropped. As built the column is indexed and cast to the shared `Role` enum, and the package is not installed | JPG | Oct 18 | P2 | Open |
| OI-57 | Rounding rule for `average` tie points and for displayed judging totals. `decimal(6,1)` cannot hold thirds and the "points conserved under ties" invariant fails for three-way ties | Round half up to one decimal (ASSUMED). The invariant is exact only when the mean is a multiple of 0.1. As built `ComputeEventPoints` averages the tied places in integer tenths and rounds half up, and example G stays a placeholder in the golden tests | SSG, COA | Nov 10 | P1 | Open |
| OI-58 | What "round opens" means for judging (first score saved, or an explicit SSG action). The [judging rules](10-judging-rules.md) allow removing a judge or adding an entry only before it | Undefined. COA enters a missing judge's scores from the paper tally (FR-JDG-016). As built (ASSUMED, A11) a round is open once any judge score exists for any judged round of the event. From then on a judge assignment cannot be removed and the scale or criteria cannot be changed. Adding an entry is not gated | SSG, COA | Nov 10 | P2 | Open |
| OI-59 | NFR-OFF-001 (200 items with 3 photos) cannot fit NFR-OFF-002 (50 MB iOS planning figure, about 41 items) | Plan for the lower figure on iOS. Spike S3 measures real devices. As built the offline queue asks for persistent storage, warns at 40 MB of queued bytes and when an item has waited 24 hours unsynced, and does not cap the number of items. S3 was not run on a device (OI-71) | JPG | Oct 18 | P2 | Open |
| OI-60 | Which panels `admin` (NDDU: JPG) may enter. The matrix gives JPG read and support access on many resources | The JPG panel only, with support and read screens inside it | JPG, SSG | Nov 1 | P3 | Open |
| OI-61 | Whether the PWA wipes its outbox and caches on sign-out or when the edition closes | Items stay until synced. No wipe beyond sync | JPG, DPO | Nov 17 | P3 | Open |
| OI-62 | How "percent of MVP-1 to MVP-8 complete" is measured at the Nov 20 checkpoint | Completed estimate hours over 284 h, counting a module only when it meets the definition of done. Since TB-11 every module is built, so the measure turns on the verification part of the definition of done ([20-testing.md](20-testing.md)), and the plan step NS-11 asks JPG to restate it ([21-delivery-plan.md](21-delivery-plan.md)) | JPG | Nov 13 | P2 | Open |
| OI-63 | Who may read the audit log. The PRD access matrix gave SSG read access while FR-AUD-004 and the screen inventory give the viewer to COA and JPG only | COA and JPG only (FR-AUD-004). The matrix row now shows SSG as none | SSG, COA | Nov 10 | P3 | Open |
| OI-64 | The phase plan disagrees with its own checkpoint: the Nov 20 exit expects the core loop end to end while the volunteer PWA starts on Nov 16, the judge PWA, notifications and the TVP, SSG and JPG panels have no phase row, and OI-05, OI-06 and OI-57 are due Nov 10 after the PH-1 exit on Nov 1 that expects the golden examples [Detail](#oi-64) | The Nov 20 decision uses the ladder percentage only (D30). Engines are built on the assumed defaults in PH-1 and re-run when the open items close. The plan is re-baselined once the team size is known (OI-44) | JPG | Oct 14 | P2 | Open |
| OI-65 | Six cross-feature dependencies from three features were added by the build and are not confirmed: Verification to Accounts (`ActorLookup`, for names in the queue and review), Notifications to Editions, Events and Judging (the rehearsal flag, event names and assignments, `JudgeSeats` for the judge channel) and Health to Submissions and Editions (`ReleasableResults`, `CurrentEdition`). Two others are approved (D39) | They stay as built and are marked in [05-feature-map.md](05-feature-map.md). A rejected edge needs a contract moved or a feature split | JPG | Oct 18 | P3 | Open |
| OI-66 | The nightly command that recomputes the standings and compares them with the stored snapshot ([09-scoring-rules.md](09-scoring-rules.md)) is not built | Standings are recomputed in the transaction of each approval, correction and tie decision, by the release run for the released view, and by the COA recompute button. Each snapshot stores an `inputs_hash`, and a recompute with unchanged inputs writes nothing. Nothing compares the stored rows with a fresh run, so drift would show only on the next change | JPG | Nov 27 | P2 | Open |
| OI-67 | Notification preferences (FR-NTF-008), web push (FR-NTF-004), Telegram and Messenger posting (FR-NTF-005, FR-NTF-006, OI-12), email (FR-NTF-007) and digest collapsing (FR-NTF-011) are not built. The channel enum names them and only `database` and `reverb` deliver | In-app delivery with the delivery log (`notification_log`). No `notification_preferences` or `push_subscriptions` table exists | JPG, SSG, TVP | R2 | P3 | Open |
| OI-68 | The judge PIN card is printed from a modal with the browser's print command (`window.print()`). It has no designed layout, no PDF and no batch print | The PIN is shown once and never stored in clear text. SSG prints the modal or copies the PIN before closing it | SSG | R2 | P3 | Open |
| OI-69 | The COA review queue shows at most 100 results and has no paging, and three reads query inside a loop. SEMS-17 measured the cost with the demo data. [Detail](#oi-69) | Fixed in SEMS-42 (D61): batch reads on `ResultVersions`, `EventCatalog` and `RoundCatalog`, and every page that read once per row reads once per page (event lifecycle 93 to 18 queries, result feed 53 to 9, activity pages 39 and 40 to 15 and 16). The queue already pages its rows at 25, 50 or 100. What is left is OI-152 | JPG | Nov 27 | P3 | Closed (fixed) |
| OI-70 | Nothing ran on a real host. [Detail](#oi-70) | The templates in `deploy/` were written from the docs. S5 and the restore drill are exit criteria of the Nov 27 freeze | JPG, NDDU IT | Nov 27 | P1 | Open |
| OI-71 | Nothing ran on a real device or in a real browser. Spike S3 (the outbox through an app kill and airplane mode on a real iPhone and a low-end Android), spike S7 (`pest-plugin-browser`), the install and offline flows, and the WCAG 2.2 AA checks (OI-19) are not done | The logic is covered by unit and feature tests. A manual sync button is always present ([22-risks-and-contingencies.md](22-risks-and-contingencies.md)) | JPG | Oct 18 for S3, Nov 27 for the rest | P2 | Open |
| OI-72 | In TB-11 MySQL 8.4 was exercised for the earliest migrations and one MySQL-only test. The suite runs on SQLite. The CHECK constraints of seven migrations are created behind `DB::getDriverName() === 'mysql'` guards that SQLite never runs, and the Actions validate the same rules on every engine | The first real run of the JPG Health page on MySQL found a reserved word used as an alias in raw SQL (CL-86), so MySQL-only faults exist that the SQLite suite cannot see. [Detail](#oi-72) | JPG | Nov 1 | P2 | Open |
| OI-73 | The first-route JavaScript of the volunteer PWA is above NFR-PERF-001 (150 KB gzipped): about 161 KB after SEMS-15, while the judge app is about 138 KB. [Detail](#oi-73) | Kept as built. [Detail](#oi-73) | JPG | Nov 27 | P2 | Open |
| OI-74 | The frontend Vitest suites (`npm test`, which runs `vp test run`) run inside `composer ci:check` and so in the CI workflow (added at the end of TB-11), but they run without a DOM environment (no `jsdom` or `happy-dom`), so components are rendered to a string and never mounted | None needed for the gate. A DOM environment package (`jsdom` or `happy-dom`) needs approval | JPG | Nov 1 | P2 | Open |
| OI-75 | The 2026 events are not seeded, and a rehearsal edition is not a copy of the real one. `DemoIntramuralsSeeder` now seeds a local demo edition from the reference schedules (D50), but no real 2026 edition is seeded. [Detail](#oi-75) | SSG enters the 2026 events in the SSG panel. A CSV import is Release 2 | JPG, SSG | Oct 25 | P2 | Open |
| OI-76 | Release 2 and stretch items are not built: two-factor sign-in for `admin`, `organizer` and `tabulator` (D34, FR-ACC-011), certification (FR-RPT-005) and the photo zip (FR-RPT-006). Exports and the audit export were built in SEMS-53 (D69 to D73), the log viewer and Pulse (FR-JPG-005, FR-JPG-010), the judging methods `trimmed_mean` and `rank_sum` (OI-01), and the audit hash chain with `sems:audit:verify` (S-6, FR-AUD-003) | Not built. `audit_log` has no hash columns and Filament's `multiFactorAuthentication()` is not enabled | JPG | R2 | P3 | Open |
| OI-77 | `spatie/laravel-data` and `intervention/image` are installed and no application class uses them: the DTOs are plain `final readonly` classes and `PhotoStore` uses GD | Keep them installed until a decision. Removing a package is a dependency change that needs approval | JPG | Oct 18 | P3 | Open |
| OI-78 | Three settings are stored and editable and nothing reads them: `accounts.idle_timeout_minutes`, `flags.maintenance_banner` and `maintenance.banner_text` (FR-ACC-012, FR-JPG-006) | The panel idle timeout is the session lifetime (`SESSION_LIFETIME`, 120 minutes), and no maintenance banner is shown. Wire the three keys or remove them | JPG | Nov 1 | P2 | Open |
| OI-79 | The off-server backup destination is not chosen. The `backups` disk is local (`storage/app/private/backups`). `SEMS_BACKUP_OFFSITE_DISK` names a second disk, and only the framework's `s3` disk is configured, with no S3 or SFTP driver package installed. Photos sit inside the archive, so they leave the server only when the archive does (NFR-BACK-003 asks for a daily copy) | Archives stay on the application host until a destination exists | NDDU IT, JPG | Nov 17 | P2 | Open |
| OI-80 | The rehearsal reset deleted photo files inside its transaction. Each purger removed its rows and then its files, so a failure in a later purger rolled the rows back and left the files gone | Fixed in the TB-11 review pass. `PurgeResultsAction` and `PurgeJudgingAction` now delete their files in a `Connection::afterCommit` callback, so a failing purger leaves both its rows and its files and the reset can be run again. If the process stopped after the commit and before the deletes, files would be left with no row, and nothing reads them | JPG | Nov 27 | P3 | Closed (fixed) |
| OI-81 | Should COA and TVP get an edition switcher like JPG and SSG? [05-feature-map.md](05-feature-map.md) lists the switcher for JPG and SSG only. [Detail](#oi-81) | No switcher. COA and TVP follow `CurrentEdition::resolve()` (D45, ASSUMED). A full rehearsal with COA and TVP accounts therefore runs while no real edition is active | COA, TVP, SSG | Nov 27 | P2 | Open |
| OI-82 | The forfeit workflow has two gaps. [15-roles-and-permissions.md](15-roles-and-permissions.md) lets `organizer` report a forfeit, and `no_show` is "SSG reports" in [09-scoring-rules.md](09-scoring-rules.md), but only a volunteer can: `ReportForfeitAction` is reached by the volunteer API alone and `ForfeitReportPolicy::report` admits volunteers only. `ForfeitReportStatus::Dismissed` has no producer. [Detail](#oi-82) | As built. Only volunteers report, and a report COA does not confirm stays `reported` | SSG, COA | Nov 27 | P2 | Open |
| OI-83 | An unencrypted backup archive is refused only where the application starts the run. With `APP_ENV=production` and an empty `SEMS_BACKUP_ARCHIVE_PASSWORD` the Last backup card is Critical "Not encrypted" and raises the `backup_late` alert, and `TriggerBackupAction`, `RunBackupJob` and `RunFrequentBackupAction` refuse (`BackupArchiveData`). The nightly scheduled `backup:run` and the restore point of `deploy.sh` still write an unencrypted archive in that case, against SEC-09 | As built. The card and the alert flag it. The options are to skip the nightly run while the password is empty in production, or to make the deploy fail | JPG | Nov 17 | P2 | Open |
| OI-84 | `RunBackupJob` calls `backup:run --isolated=75`. Exit code 75 means another backup holds the isolation lock, which is logged as a warning and is not a failure, and the queue marker is released. The expiry of that lock is Laravel's default of 1 hour, so a run that is killed hard can block every backup for up to an hour | As built. The lock clears by itself. A shorter expiry needs a change to the command | JPG | Nov 27 | P3 | Open |
| OI-85 | Three frontend stores have no protection against a response that resolves after a sign-out or a user switch. The judge `useSessionStore.rememberAssignment` can write the old session back if a sign-out lands during its await. The volunteer `useResultFormStore` and `useForfeitStore` had no generation guard and relied on `open()` resetting them; SEMS-44 added the guard to both (Vitest in `form.view.test.ts` and `forfeit.view.test.ts`), so only the judge store is left. The other Pinia loaders of both apps carry one ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) | As built. The window is narrow. Add the guard to the judge `useSessionStore` | JPG | Nov 27 | P3 | Open |
| OI-86 | FR-EVT-019 and the helper text on the event form say a COA reopen unlocks the points table and the scoring policy ("Request a reopen from COA to change it"). [Detail](#oi-86) | As built. Once the final ranking of an event is approved its points table, scoring policy and entries stay locked for the edition. The owners decide whether a reopen should lift the lock and what recalculation follows ([09-scoring-rules.md](09-scoring-rules.md)) | SSG, COA | Nov 10 | P2 | Open |
| OI-87 | Failed sign-ins on the staff panels write no audit row. [17-security.md](17-security.md) (A09) says failed logins are logged, and [11-verification-and-audit.md](11-verification-and-audit.md) lists `auth.login_failed`. Only `LoginVolunteerAction` writes `auth.login_failed`. A failed sign-in on a panel login (`SemsLogin`, which extends Filament's `Login`) is not recorded, and nothing in `app/` listens to Laravel's `Illuminate\Auth\Events\Failed` event | As built. The owner accepted this for SEMS-15 and asked for this item. A listener on the `Failed` event that writes `auth.login_failed` without the password is one way to close it | JPG | Not set | Not set | Open |
| OI-88 | The COA queue age band shows red at exactly the threshold. `App\Features\Verification\Support\QueueAge::band()` returns `danger` when the age in whole minutes is equal to or above the SLA setting `verification.sla_minutes` (default 30), so a result exactly 30 minutes old is red. FR-VER-001 says "over 30 red" ([02-functional-requirements.md](02-functional-requirements.md)) | As built: 30 minutes is red. The owner decides whether 30 is amber | COA | Not set | Not set | Open |
| OI-89 | Usage rules for the SEMS mark (D48) that the artwork does not set: a minimum clear space, a minimum size for the mark and for the wordmark, and a misuse list (for example stretching, outlines, effects, rotation, recolouring the middle segment) | None set. What the shipped files do (24 units above and below, none at the sides of the lockups, a 16 px favicon on a tile, a 14 px wordmark in the public footer) is listed in [16-ux-and-ui.md](16-ux-and-ui.md) | JPG | Not set | Not set | Open |
| OI-90 | The volunteer and judge apps cannot be used while the privacy notice is empty. [Detail](#oi-90) | As built. SSG writes the notice in the SSG panel (the `PrivacyNotice` setting) before volunteers and judges sign in | SSG | Not set | P1 | Open |
| OI-91 | Volunteers can send `disqualified` and `no_show` in a result. [09-scoring-rules.md](09-scoring-rules.md) says `disqualified` is COA only and `no_show` is reported by SSG and confirmed by COA. `ResultPayload` accepts every entry status and the volunteer form offers all four | As built. COA sees every status in the review and corrects it with a reason. The owners decide whether the volunteer form and the API should refuse the two statuses | COA, SSG | Nov 27 | P2 | Open |
| OI-92 | The event form lets SSG pick the round rules `sum_of_round_scores` and `weighted_rounds` and the `round_robin` format, and nothing uses them. Only `none` and `last_round_only` have an effect (`RoundScope`, in `app/Features/Scoring/Support/RoundScope.php` since SEMS-17) | As built. Hide the two rules and the format until OI-50 and OI-03 are answered and built, or build them | SSG, JPG | Nov 27 | P2 | Open |
| OI-93 | PRV-06 puts the SSG privacy notice in the public page footer. The footer shows a fixed statement (no cookies, no personal data) and does not read the `PrivacyNotice` setting | As built. The staff login and both PWAs show the SSG text. The DPO review (OI-38) decides whether the public footer needs the full notice | SSG, DPO | Nov 27 | P2 | Open |
| OI-94 | No date is set for switching to the fallback VPS when the university host is not answered (OI-35, OI-36). Spike S5, HTTPS, the restore drill and the load test all need a host before the Nov 27 freeze (OI-70) | None. [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) names the VPS as the fallback and gives no trigger date | JPG, SSG | Before S5 can start | P1 | Open |
| OI-95 | No rule says what happens when a Nov 27 freeze exit fails (the load test or the restore drill) while the core loop works. FB-2 triggers only when the core loop is not stable ([22-risks-and-contingencies.md](22-risks-and-contingencies.md)) | None | JPG, SSG | Nov 20 | P1 | Open |
| OI-96 | A COA correction (T5) made before the first release still shows the Corrected tag on the public page, with no previous ranks. Seen for Larong Pinoy Competition in the demo. [Detail](#oi-96) | As built. The tag shows for any released version with `corrected = true` | COA, TVP, SSG | Nov 27 | P3 | Open |
| OI-97 | A judge cannot sign in once the event's last session ended more than six hours ago (D42), so a demo or a rehearsal cannot show the judge app for a judged event in the past. [Detail](#oi-97) | As built (D42) | SSG, JPG | Before the rehearsal | P3 | Open |
| OI-98 | The demo seeder splits only Basketball and Volleyball into Men and Women events, because neither reference schedule shows gender splits (OI-08, OI-54) | ASSUMED for the demo only (D50, A16). The real split comes with the 2026 event list | SSG | With OI-49 | P3 | Open |
| OI-99 | Confirm the Percentage formula and its rounding (D51), and obtain the rule sheet of the earlier intramurals that used a percentage rule. [Detail](#oi-99) | M1, leader-relative, each contribution rounded half up to 0.01 percent, the overall score the sum of the rounded contributions (ASSUMED, A17 to A19) | SSG, COA | Nov 10 | P1 | Open |
| OI-100 | Who may change the overall scoring method or the category weights after the lock, and how. Nothing unlocks them today | Locked from the first approved final ranking of the edition, for every role (ASSUMED, A20). A refused save is audited as `auth.denied` | SSG, COA | Nov 10 | P2 | Open |
| OI-101 | Which categories carry a weight in 2026, and whether a weight of 0 should be allowed. Partner Clubs has no scored event yet (OI-47) | Every category that holds a scored event must carry a weight, a category without scored events may carry one, and a weight of 0 is refused (ASSUMED, A20). No weight is seeded: SSG enters them. 25, 25, 25, 25 and 40, 30, 20, 10 are illustrative values in [09-scoring-rules.md](09-scoring-rules.md) | SSG, COA | Nov 10 | P2 | Open |
| OI-102 | The tie-break rules have no lock. A change after a release moves the public order at the next release run that publishes a result (a department or category save republishes identity only and never the new order, D52). Since SEMS-18 a save of the rule list recomputes the official and projected standings at once | As built. No lock. The owners decide whether the rule list locks like the overall scoring method | SSG, COA | Nov 10 | P2 | Open |
| OI-103 | Whether a closed edition's standings and final public snapshot should show a department's new colours and names, and whether TVP wants a quiet note when the public page is republished after a department or category save (D52) | As built. Closed editions keep their old identity as the historical record, and a republish sends no notification | SSG, TVP | Nov 20 | P3 | Open |
| OI-104 | No risk appetite is written, and nobody is named who may accept a risk on behalf of the owners | None. Risks in [22-risks-and-contingencies.md](22-risks-and-contingencies.md) carry an owner but no acceptance level and no one who signs a residual risk off. Raised 2026-11-06 by SEMS-20 | SSG, JPG | Not set | P2 | Open |
| OI-105 | No cadence and no chair for reviewing the risk register | None. The register in [22-risks-and-contingencies.md](22-risks-and-contingencies.md) is updated only when a ticket touches it. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-106 | No incident severity levels are defined. The incident table INC-01 to INC-11 of [23-runbook.md](23-runbook.md) has no severity, and the Word Incident Response and Continuity Plan written in SEMS-20 (removed in SEMS-43) proposed S1 to S4 | None. Every incident is handled by its runbook row. Raised 2026-11-06 by SEMS-20 | JPG, SSG | Not set | P2 | Open |
| OI-107 | No defect severity scale exists, so the "no open critical defect" exit of the Nov 27 freeze (NS-29, [21-delivery-plan.md](21-delivery-plan.md)) has no definition | None. Without a definition the freeze exit cannot be judged. Raised 2026-11-06 by SEMS-20 | JPG, COA, SSG | Nov 27 (NS-29) | P2 | Open |
| OI-108 | No external uptime monitor and no error tracker exist, although NFR-OBS-001 asks for both, so a dead server raises no alert: the Health alerts run inside the application. NFR-MAINT-003 (coverage 90 percent for Scoring and Verification, 70 percent elsewhere) has no gate in `composer ci:check` | None. Sentry is not installed ([17-security.md](17-security.md) A09), and nothing measures coverage. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P2 | Open |
| OI-109 | No template and no storage place for the after-action notes (NS-35) and the incident log | None. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-110 | No place and no channel are fixed for the event-day control room. OI-34 covers only the feedback channel | None. [23-runbook.md](23-runbook.md) lists roles without a room or a channel. Raised 2026-11-06 by SEMS-20 | SSG, JPG | Dec 11 (NS-33) | P2 | Open |
| OI-111 | `departments.logo_path` and `event_entries.participant_names` exist, and no form, Action or seeder can set them | As built both stay NULL. Decide whether SSG needs department logos and rosters (OI-40, OI-51), or drop the two columns in a new migration. Raised 2026-11-06 by SEMS-20 | SSG, JPG | Not set | P3 | Open |
| OI-112 | DM-04 says `users` and `teams` (formerly `departments`) are soft deleted. `DeleteTeamAction` calls `forceDelete()` guarded by the foreign keys, and no Action deletes a user (accounts are deactivated) ([07-data-model.md](07-data-model.md)) | As built. Change DM-04 to match the code, or change the code. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-113 | Content-Security-Policy report-only violations go nowhere: neither the Laravel policy nor the nginx shell policy has a `report-uri` or `report-to`, so NS-16 relies on someone reading a browser console on each page | As built. Add a report endpoint or write down the manual console check for NS-16. Raised 2026-11-06 by SEMS-20 | JPG | Nov 27 (NS-16) | P2 | Open |
| OI-114 | `session.encrypt` is `false` (`SESSION_ENCRYPT=false` in `.env.example`, default `false` in `config/session.php`) and no decision records why | As built. Record a decision or turn it on. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-115 | Two fixes have no test: CL-66 (the queue `retry_after` default of 660 s and the Secure session cookie by default in production) and CL-83 (the guard against a response that resolves after a sign-out in the PWA Pinia loaders) | As built. Add the tests. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-116 | `composer audit` reported ten Symfony advisories published 2026-11-04, all fixed in 8.1.11, which NS-20 does not list. [Detail](#oi-116) | Not updated. An update needs approval and the full gate. Raised 2026-11-06 by SEMS-20 | JPG | Nov 27 (NS-20) | P2 | Open |
| OI-117 | FR-VOL-020 (R2): both apps already have an install prompt, and the one-page install guide for Android and iOS does not exist ([02-functional-requirements.md](02-functional-requirements.md)) | As built. Decide whether the guide is still needed. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-118 | FR-TVP-003 asks for a persistent banner "Unverified. Can change." The TVP result feed shows the text in a per-row "Note" column (`ResultFeedResource`) | As built. TVP confirms whether the column satisfies the requirement. Raised 2026-11-06 by SEMS-20 | TVP | Not set | P3 | Open |
| OI-119 | Nobody is named to pay for the fallback VPS, the domain, off-server backup storage or printing (the paper kit, cheat sheets), and no budget exists | None. P1 because the fallback VPS (OI-94) and the off-server copy (OI-79) cannot be bought without a payer, and both stand between the build and go-live. Raised 2026-11-06 by SEMS-20 | JPG, SSG | Not set | P1 | Open |
| OI-120 | Nobody is named to provide the real iPhone and the low-end Android that spike S3 (NS-13) needs | None. NS-13 lists "Devices" as its dependency. Raised 2026-11-06 by SEMS-20 | JPG | Nov 27 (NS-13) | P2 | Open |
| OI-121 | The project lead's authority (what the lead may decide alone and what needs SSG, COA or TVP) is not written down | None. Set it when the project charter is approved. Raised 2026-11-06 by SEMS-20 | SSG, COA, TVP | Not set | P2 | Open |
| OI-122 | Whether NDDU is registered with the National Privacy Commission, who its DPO is, and whether SEMS must be registered as a data processing system under NPC Circular 2022-04. OI-38 covers the review of the notice and processors and OI-25 the retention period, not registration | None. P1 because processing personal data without a required registration would block go-live. Raised 2026-11-06 by SEMS-20 | NDDU DPO | Nov 17 (NS-08) | P1 | Open |
| OI-123 | Which edition checks the public page and TV mode in acceptance. Rehearsal editions never publish, and the demo edition is local only (D50) | None. Raised 2026-11-06 by SEMS-20 | JPG, SSG | Not set | P2 | Open |
| OI-124 | No plan step checks that the PWAs and the public page are readable on phones in sunlight. OI-71 and NS-19 cover real devices and WCAG 2.2 AA, not sunlight | None. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-125 | The 3 Pest warnings of the full runs on 2026-11-01 and 2026-11-03, which the runner gave no detail for, were never investigated | None. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-126 | `ActivateEditionAction` has no guard on the starting status, so a closed real edition can be activated again (the SSG button shows for any edition that is not active), and releases would resume for it | As built. Decide whether reactivating a closed edition is allowed. Raised 2026-11-06 by SEMS-20 | SSG, COA | Not set | P2 | Open |
| OI-127 | SEC-07 asks for at least two JPG accounts so one lockout does not stop the event. Nothing checks it and no runbook step asks for it | None. Raised 2026-11-06 by SEMS-20 | JPG | The day before the event (NS-34) | P2 | Open |
| OI-128 | No release numbering and tagging scheme exists. `deploy/deploy.sh` expects "the unpacked tagged release", and the repository has no tags | None. The script does not check for a tag. Raised 2026-11-06 by SEMS-20 | JPG | Nov 27 (NS-15) | P2 | Open |
| OI-129 | Nobody is named who makes the go or no-go decision for a deploy | None. Raised 2026-11-06 by SEMS-20 | JPG, SSG | Not set | P2 | Open |
| OI-130 | The TVP row of the training table has no proof step, though OPS-02 requires one for every role ([24-training-and-handover.md](24-training-and-handover.md)) | None set. Raised 2026-11-06 by SEMS-20 | TVP, SSG | Nov 28 (NS-30) | P2 | Open |
| OI-131 | OPS-04 says the database snapshot is frozen after the event, and no procedure says which archive, kept where and by whom | None. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P2 | Open |
| OI-132 | No decommissioning procedure exists for the host, the domain, the off-server copies, the repository and the accounts. Related to ownership after the event (OI-48) | None. Raised 2026-11-06 by SEMS-20 | JPG, SSG | Dec (NS-36) | P3 | Open |
| OI-133 | Two framework routes that SEMS never uses are registered: the signed `/storage/{path}` routes (GET and PUT) over `storage/app/private`, which holds the photos and the backups, and `/sanctum/csrf-cookie`. [Detail](#oi-133) | As built. Both storage routes refuse every request without a valid signature, and SEMS signs none. Turn them off or record why they stay. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-134 | `publicStandingsSchema` in `@sems/api-client` is behind the D51 document: no `edition.id`, `scoring_method` or `score_percent` ([14-public-ranking.md](14-public-ranking.md)) | As built. No app calls it. Update it or remove it. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-135 | A failed volunteer sign-in stores the typed username, and a failed judge sign-in the typed handle, cut to 64 characters, in `audit_log`, so a password typed into the username field is kept there | As built (`LoginVolunteerAction`, `LoginJudgeAction`). Raised 2026-11-06 by SEMS-20 | JPG | Not set | P2 | Open |
| OI-136 | The privacy acknowledgement is stored only on the phone (the `meta` table of the PWA), so NDDU has no record of who saw the notice | As built. Raised 2026-11-06 by SEMS-20 | SSG, DPO | Not set | P2 | Open |
| OI-137 | No guidance says what staff and volunteers may type in the free-text fields (result remarks, forfeit reasons, verification, unlock and tie reasons), which are append-only and kept with the results ([18-privacy.md](18-privacy.md)) | None. Raised 2026-11-06 by SEMS-20 | DPO, JPG | Not set | P2 | Open |
| OI-138 | The backup clean-up keeps yearly archives for 2 years (`keep_yearly_backups_for_years` in `config/backup.php`), whatever OI-25 decides | As built: all backups 7 days, daily 16 days, weekly 8 weeks, monthly 4 months, yearly 2 years. Raised 2026-11-06 by SEMS-20 | DPO, SSG, JPG | Not set | P2 | Open |
| OI-139 | Fallback B (Google Forms and Sheets, FB-2 in [22-risks-and-contingencies.md](22-risks-and-contingencies.md)) would process personal data in a third-party service with no data-sharing note | None. Raised 2026-11-06 by SEMS-20 | DPO | Not set | P2 | Open |
| OI-140 | `sanctum:prune-expired` is not scheduled in `routes/console.php`, so expired token rows stay in `personal_access_tokens` | As built. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-141 | The audit action `auth.lockout` exists in `AuditAction` and nothing writes it, so a volunteer sign-in that hits the limiter leaves no lockout audit row. A judge PIN lockout writes `judge.lockout`. Related to OI-87 | As built. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-142 | The runbook's replay from volunteer outboxes (INC-06, R9) conflicts with restore step 8 of [23-runbook.md](23-runbook.md), where a phone that already got an answer for an item does not send it again | As built a sent item stays in the outbox, marked `sent` with the server's answer, for 7 days, and its photo is deleted when it is sent. The sync engine does not send a `sent` item again, so a replay covers unsent items only unless a tool resends the kept payloads. The rest come from paper. Raised 2026-11-06 by SEMS-20 | JPG | Dec 5 (NS-32) | P2 | Open |
| OI-143 | `tests/Architecture/FeatureMap.php` does not classify `Support`, `Console`, `Jobs` or `Broadcasting`, so Judging and Verification import `Scoring\Support\RoundScope` without failing the test, and nine allowed edges to Audit or Settings are unused (FEA-11) | As built. Move `RoundScope` to a public namespace or classify `Support` in the map, and decide whether to drop the unused edges. Raised 2026-11-06 by SEMS-20 | JPG | Not set | P3 | Open |
| OI-144 | Whether COA or SSG want judges to sign in before or after the D42 window (event's last session end plus 6 hours). SEMS-32 found that a judge whose window ended cannot sign in even with a fresh PIN | As built: D42 unchanged, the PIN card shows the window (D53). Raised 2026-11-08 by SEMS-32 | COA, SSG | Nov 20 | P3 | Open |
| OI-145 | On MySQL the foreign key constraints of the renamed columns keep their old names `users_department_id_foreign` and `event_entries_department_id_foreign` (D56). Renaming them needs a drop and a re-create of each constraint | Keep the names. They do not affect behaviour. Raised 2026-11-09 by SEMS-33 | JPG | Not set | P3 | Open |
| OI-146 | Database notifications stored before SEMS-33 link to the old panel paths (for example `/coa/review/502`), which now answer 404 because the old paths have no redirect (D55) | Leave them. Nothing is in production, and new notifications use the new paths. Raised 2026-11-09 by SEMS-33 | JPG | Not set | P3 | Open |
| OI-147 | The installed PWA names stay "SEMS Volunteer" and "SEMS Judge", because the manifests are built ahead of time and do not read the branding (D58) | Keep the names. Raised 2026-11-09 by SEMS-33 | JPG | Not set | P3 | Open |
| OI-148 | The two Word document sets of SEMS-20 still used JPG, SSG, COA and TVP as role names and said departments where the system now says teams (D55, D56) | Rebuild them after the event. Raised 2026-11-09 by SEMS-33 | JPG | After the event | P3 | Closed in SEMS-43: the Word sets were deleted and are not rebuilt |
| OI-149 | Two staff texts still read as if a withheld result (D59) waits for its release time: the edition close refusal says "N approved results are waiting for release", and the three-step result path marks Released as the current step | As built. Change the wording if the tabulator or organizer find it confusing. Raised 2026-11-10 by SEMS-34 | JPG | Not set | P3 | Open |
| OI-150 | The PWA laptop layout (D60) was seen only in headless Chrome screenshots. Not checked on real laptops, touch laptops, tablets or with a screen reader. The volunteer event detail, result form and forfeit screens were not seen with data, because the local volunteer has no assignment | Check on the rehearsal laptops (NS-13 to NS-19) | JPG | Before the freeze | P2 | Open |
| OI-151 | Left out of the laptop layout by the smaller scope the owner chose on 2026-11-10: the event detail in two columns, one-line queue and history rows, a sticky lock pane on review, the `Sheet` as a centred dialog. The side rail also comes after the page in the Tab order, and the sticky rail and side panes use a fixed offset under the header, so a tall offline or update banner can cover their top while the page scrolls. SEMS-44 left the offset as it is: measuring the header needs code in `AppShell`, on the first route, which may not grow (OI-73) | Build any of them if volunteers, judges or JPG ask | JPG | Not set | P3 | Open |
| OI-152 | After SEMS-42 every panel page reads a fixed number of queries, but some repeat the same lookup: each widget and the queue badge resolve the current edition and its events again (the tabulator dashboard 42 queries, the queue 25), the queue badge reads the queue twice per page, and the queue keeps only its 100 oldest results (it pages them at 25, 50 or 100 and the badge shows 100+) | As built. A request-scoped memo of the edition and its events would save about 5 to 15 small queries per page but can read stale data after a write in the same request, so the owner kept the constant lookups on 2026-11-10. Revisit if the load test on the host (OI-70) shows the panels near NFR-PERF-004 | JPG | After the load test | P3 | Open |
| OI-153 | The unfiltered newest-first lists of the admin audit log (`ORDER BY occurred_at DESC`) and notification log (`ORDER BY created_at DESC`) scan the table with a filesort. An index on the sort column was tried in SEMS-42 and dropped, because MySQL 8.0 kept the full scan at the local volume (537 and 1,330 rows), and the ticket rule adds an index only when `EXPLAIN` shows it chosen | Add `audit_log (occurred_at)` and `notification_log (created_at)` if `EXPLAIN` on the host or after the event shows the index chosen and the lists slow | JPG | After the event | P3 | Open |
| OI-154 | `AssignVolunteersAction` does not refuse an event of a closed edition. The tabulator event page lists only the selected edition, but a forged Livewire call with another event id is accepted for any event, open or closed. The SEMS-44 prompt asked to keep the rule only if the Action already had it (D63) | As built. Decide whether an assignment of a closed edition is refused, then add the check inside the Action with a test | COA, JPG | Nov 27 | P3 | Open |
| OI-155 | The RACI in [01-prd.md](01-prd.md) still makes SSG accountable for result entry, though D63 puts the volunteers under COA. SEMS-44 changed only the account creation row | Not decided. COA accountable would join the submitters and the verifier (AB18) | SSG, COA | Nov 27 | P3 | Open |
| OI-156 | The public pages were checked only in headless Chrome with device emulation, at every width from 320 to 2560 px, phone and tablet landscape, light and dark, 200% zoom, reduced motion and TV mode. Not checked: a screen reader, Safari and Firefox, real phones in sunlight, notched safe areas and the venue TV | Treat the layout as checked in Chrome only. Look on a real phone, an iPhone and the venue TV before the event | JPG | Nov 20 | P2 | Open |
| OI-157 | Reopening a result inside its release delay does not stop the release. `ReopenResultAction` leaves the Approved version with its `release_at`, and `EloquentReleasableResults::due` and `MarkVersionsPublishedAction::publish` do not look for a Reopened version of the same event and scope, so the wrong ranking goes public when the delay ends and the fix later shows as Corrected. Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. Exclude versions whose event and scope have a Reopened version from both queries, with a test that reopens before release | COA, JPG | Nov 20 | P1 | Open |
| OI-158 | A tie decision, new tie-break rules or a new overall scoring method do not reach the public page. `RecordTieDecisionAction` (line 82), `SaveTieBreakRulesAction` and `SaveOverallScoringAction` recompute only the Official and Projected views, and the snapshot is built from Released, so the page and the final snapshot keep showing a tie the COA decided. Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. Recompute Released as well and republish the snapshot, with a test that the snapshot changes | COA, JPG | Nov 20 | P1 | Open |
| OI-159 | Logins are limited to 5 per minute per IP in nginx (`sems_login`) and in `RateLimiters`. Phones on venue Wi-Fi share one public IP, so more than 5 volunteers and judges signing in within a minute get errors, and about 1,000 students polling over the same Wi-Fi can pass the 30 per second `sems_public` limit. Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. Keep the per-username limit, raise the per-IP login limit to about 60 per minute and `sems_public` to about 200 per second, then confirm in the load test | JPG | Nov 20 | P1 | Open |
| OI-160 | The Events write actions do not refuse an event of a closed edition, which widens OI-154: entries, points tables, sessions and reschedules of unlocked events stay editable after the edition closes, and a reschedule sends notices. Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. One closed-edition guard in `EventAuthorizer`, called inside each action's transaction, with a test | COA, JPG | Nov 27 | P2 | Open |
| OI-161 | When the snapshot file write fails after a release commits, the repair run rewrites the file with a released count of 0 and `ReleaseCompleted` is never dispatched, so that batch sends no release notice (`SnapshotDelivery` lines 162 to 168). Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. Dispatch `ReleaseCompleted` after the release transaction commits, not after the file write | JPG | Nov 27 | P2 | Open |
| OI-162 | Anyone who knows a judge handle can send 5 wrong PINs every 15 minutes and keep that judge from signing in (`LoginJudgeAction`). Tokens already issued keep working. Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. Staff unlock the judge with `UnlockJudgeAccountAction`. Decide whether the lock counts per handle and IP | COA, JPG | Nov 27 | P3 | Open |
| OI-163 | The release run and a republish write the snapshot file after their own commits without a shared lock, so an older version can overwrite a newer one in the file until the next run a minute later. Raised 2026-11-12 by the SEMS-45 repository audit, outside the schedule ticket (its prompt keeps the standings and staff screens unchanged). | As built. Skip a write when the file already holds a newer version | JPG | Nov 27 | P3 | Open |
| OI-164 | Bonus points (Best Debater, Speaker, Anchor, Field Reporter and Thumbnail 75 each, Best Float and Pabibo 150 each, Pickleball faculty 1000 to every college) are added by hand in the COA 2026 workbook. SEMS has no bonus points. Raised 2026-11-13 by SEMS-50 | None. Add them through a correction or a points table until SSG decides how they count | SSG, COA | Before the next edition | P2 | Open |
| OI-165 | Deductions per category with a reason (for example 30 points for no formal shoes, 50 for five absences) are subtracted by hand in the COA 2026 workbook. SEMS has no deduction. Raised 2026-11-13 by SEMS-50 | None. Record a deduction as a correction with its reason until SSG decides | SSG, COA | Before the next edition | P2 | Open |
| OI-166 | Attendance points per major event (stubs over population: 80 to 100 percent 400, 60 to 79 percent 350, 40 to 59 percent 300, below 40 percent 250) and WOW cleanliness points (300) are added by hand in the COA 2026 workbook. NG3 keeps attendance out of SEMS. Raised 2026-11-13 by SEMS-50 | None. Out of scope (NG3) until SSG decides otherwise | SSG | Before the next edition | P3 | Open |
| OI-167 | The COA 2026 Hiyas workbook ranks Ginoo and Binibini apart (Male and Female categories) and weights segments: pre-pageant 30, advocacy speech 15, production 10, sports attire 10, festival attire 15, evening gown and formal wear 20, minor total times 0.4 plus final Q and A 0.6. SEMS configures Hiyas as one rubric event with one stage (OI-02, OI-08). Raised 2026-11-13 by SEMS-50 | One event per category and segment, or the multi-stage model of FR-JDG-019 | SSG, COA | Before the next edition | P2 | Open |
| OI-168 | The judge app queues the lock with its revision, but the transport sends only the round, and `LockRoundAction` locks the revision the server holds. Raised 2026-11-13 by the SEMS-50 judging audit, not reproduced | As built. The queue sends one event's items in order and holds the lock behind scores that need fixing. Send the revision and refuse a mismatch with 409 | JPG | Nov 27 | P2 | Open |
| OI-169 | Two overlapping round refreshes in the judge app have no ordering guard, so a read that started before the lock and ends after it could show the round open again until the next refresh. Raised 2026-11-13 by the SEMS-50 judging audit, not reproduced | As built. Add a generation guard to `refreshServer` like the other loaders (OI-85) | JPG | Nov 27 | P3 | Open |
| OI-170 | After a COA unlock, `rebase` in the judge app carries draft values from the earlier revision into the new one and sends them, which could replace values COA entered from a paper tally while the judge was offline. Raised 2026-11-13 by the SEMS-50 judging audit, not reproduced | As built. Decide whether a rebase keeps only the server values | COA, JPG | Nov 27 | P2 | Open |
| OI-171 | A draft cell of an entry removed from the event makes every later score batch of that round fail with 422, and the lock waits behind it until the judge discards it on Unsent scores. Raised 2026-11-13 by the SEMS-50 judging audit, not reproduced | As built. Drop cells of unknown entries when the round reloads | JPG | Nov 27 | P3 | Open |
| OI-172 | `ProgressBoard::rows` marks a round tabulated when any tabulation ever existed, so after a COA unlock the progress and the consolidation board still say tabulated until the judge locks again. Raised 2026-11-13 by the SEMS-50 judging audit | As built. Compare the latest tabulation with the latest locks | JPG | Nov 27 | P3 | Open |
| OI-173 | Emoji in a team or event name print as a missing glyph in export PDFs, because DejaVu Sans has no emoji and DESIGN.md allows no other font. CSV and XLSX keep them | As built | JPG | R2 | P3 | Open |
| OI-174 | Export PDFs print team names as text, not as the coloured team chips of the screen | As built. Add chips only if COA asks | COA | R2 | P3 | Open |
| OI-175 | The result feed export has no projected band, because the feed mixes verified and unverified rows. Each row keeps the status column of the screen | As built | TVP | R2 | P3 | Open |
| OI-176 | The audit export covers the current edition only, so rows with no edition (sign-ins, lockouts, some denied attempts) are not in any export. The audit screen still shows them | As built (D72). Decide whether JPG needs an all-editions export | JPG, COA | R2 | P3 | Open |
| OI-177 | `barryvdh/laravel-dompdf` is installed as approved, but `PdfReportWriter` builds `Dompdf\Dompdf` itself to set its options in one place, so only `dompdf/dompdf` is used | Keep as approved. Replacing it with `dompdf/dompdf` alone needs an approval | JPG | R2 | P3 | Open |
| OI-178 | Livewire sends a download inside the action response (base64), so an export is held in memory once. The row caps keep it to a few megabytes | As built. Move to a signed download route if the caps rise | JPG | R2 | P3 | Open |
| OI-179 | The organizer result sheet (a row action on the result monitor) carries the ranking, raw scores and every verification decision with the tabulator's name and reason, which the monitor itself does not show. Organizers may read result versions (docs/15), and the clarify default gave them the sheet. Raised by the SEMS-53 security review | As built (D70). Confirm, or limit the organizer sheet to approved versions without the reasons | SSG, COA | R2 | P3 | Open |
| OI-180 | The rows of an export are counted (and a board's records built) before the `sems-export` limit is checked, so a throttled request still pays one count query. Raised by the SEMS-53 security review | As built. The caps bound the cost | JPG | R2 | P3 | Open |

## Traceability from the unknowns of the original brief

The unknowns U1 to U12 were flagged in the original project brief (section 8; removed in SEMS-43, in the git history).

| U | Open item |
|---|---|
| U1 Judging guidelines | OI-01 |
| U2 Hiyas structure | OI-02 |
| U3 Point values | OI-07 |
| U4 Final event list | OI-49 and OI-08 |
| U5 Event dates | OI-43 |
| U6 Team size and deadline | OI-44 and [21-delivery-plan.md](21-delivery-plan.md) |
| U7 Server specs | OI-35 and [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| U8 Non-competitive items scored | OI-46 |
| U9 Partner-club events scored | OI-47 |
| U10 Messenger or Telegram | OI-12 |
| U11 Data privacy | [18-privacy.md](18-privacy.md) and OI-38 |
| U12 Ownership after the event | OI-48 |

## Interview status

| Round | Topic | Status |
|---|---|---|
| 1 | Panels, notifications, offline, hosting, departments | Answered |
| 2 | Verification, public delay, visibility, formats | Answered |
| 3 | Points, tie-breaks, judging, PINs, branding | Answered, judging formula open |
| 4 | Timeline | Answered with "not sure" |
| Remaining | Most of the 40 questions in section 14 of the original project brief (removed in SEMS-43, in the git history), such as event counts, gender splits, rosters, venues, attendance, accessibility | Not asked. Each has a default and an open item above |
| TB-2 clarification | Documentation layout, data-model and planning conflicts, judge login, session end times, two-factor scope, PWA route calls, "round opens" | Answered 2026-10-09, recorded as D26 to D36 and OI-50 to OI-64 |
| TB-11 build | Shared kernel, two dependency edges, the rehearsal reset exception, rehearsal point values, judge token expiry, the `frontend/` and `deploy/` folders, the UI kit and zod | Answered during the build, recorded 2026-10-10 as D38 to D43. What the build left unverified or unbuilt is OI-65 to OI-80 |
| TB-11 review pass | The scoring lock, which edition COA and TVP see, closing an edition with unreleased results | Recorded 2026-10-10 as D44 to D46 from the fixed code, with no owner answer. What the pass left open is OI-81 to OI-86 |
| SEMS-15 design | Design direction, the SEMS mark, the public page font, the share image, the theme key, the COA and TVP landing pages, the behaviour fixes | Answered by the owner during SEMS-15, 2026-10-26. The mark is D48. What the ticket left open is OI-87 to OI-90 |
| SEMS-17 demo data | Edition kind, accounts, credentials, event list, timeline, points and judging, live mode, time control, privacy notice, photos, local database, scope of fixes | Owner chose all defaults, 2026-11-01. Recorded as D50. What the simulation left open is OI-96 to OI-98 |
| SEMS-18 overall scoring method | Accumulated or Percentage per edition, the Percentage formula (M1 to M4 shown), rounding, empty categories, ties, the lock, who saves, where the setting lives, the public display | Owner answered "all defaults", 2026-11-02. Recorded as D51 with A17 to A20 ASSUMED. Confirmation is OI-99 to OI-102 |
| SEMS-19 colour refresh | Wiring across the feature boundary, transaction and file write, which editions recompute, which edition republishes, what a republish contains, notifications, trigger fields, categories, audit, throttling, the local check | Owner answered "use defaults", 2026-11-03, which approved the edge PublicRanking to Directory. Recorded as D52. What the ticket left open is OI-103 |
| SEMS-20 system design documents | Gaps and doc versus code differences found while writing the Word system design documents: governance, risk and incident handling, monitoring, privacy records, release and deploy decisions, unused routes and columns, test gaps | Not asked. Recorded 2026-11-06 as OI-104 to OI-143, each with an owner and no answer |
| SEMS-32 judge sign-in | A right PIN after the sign-in window counted toward the lockout, the window itself, how the owner gets fresh demo PINs | Answered 2026-11-08 ("all defaults"): D53, OI-144 |
| SEMS-33 general names | The super administrator and who manages it, the Filament layout and model traits, generic role and panel names, departments to teams, branding keys, logos and accents, generic code defaults with the NDDU values as seed data | Answered 2026-11-09 ("all defaults"): D54 to D58, ADR-44. What the ticket left open is OI-145 to OI-148 |
| SEMS-43 docs cleanup | Removing the Word sets, the prompt files, the recipes file and the historical prompt, untracking the local tool files, where the drift list and the rules go, rewriting history | Answered 2026-11-11 ("use defaults"): D62. Nothing left open |

## Assumptions

| # | Assumption | Impact if wrong |
|---|---|---|
| A1 | Tie policy `average` | Standings change in tied events |
| A2 | Forfeit gives contiguous ranks (`close_gap`) | Points for lower places change |
| A3 | Volunteer edit window of 10 minutes | Policy only |
| A4 | Four roles see projected standings | Visibility rule change |
| A5 | Public peak of 1,500 viewers | Server sizing and bandwidth |
| A6 | Builder capacity of about 160 hours to Nov 27 | Scope and the fallback ladder |
| A7 | The event runs Dec 12 to Dec 19 | Schedule and buffer |
| A8 | The host runs PHP 8.4 or newer | Fallback VPS |
| A9 | Cross-feature tests live in root `tests/` (OI-53) | Test layout |
| A10 | The ladder measure is completed hours over 284 h (OI-62) | The Nov 20 decision |
| A11 | A judged round is open once any judge score exists for any judged round of the event (OI-58) | Removing a judge and changing the scale or criteria are refused from the wrong moment |
| A12 | An event with no session has no date of its own, so a judge token for it expires six hours after 23:59:59 (Asia/Manila) of the login day, stored in UTC (D42) | Judges are signed out too early or too late |
| A13 | The host values in `deploy/` (the domain `sems.example.edu.ph`, the `php8.5-fpm` socket, paths under `/var/www/sems`, Reverb on 127.0.0.1:8080, two queue workers) are templates (OI-26, OI-35, OI-36) | The files need host-specific edits before the first deploy |
| A14 | Tied points under `average` are rounded half up to one decimal in integer tenths (OI-57) | Points differ by 0.1 per tied entry and the conservation invariant changes |
| A15 | With no edition selected and no real edition active, COA and TVP work in the only open rehearsal edition (D45, OI-81) | COA and TVP see no edition, or the wrong one, during a rehearsal |
| A16 | The demo scenario values are demo only (D50): the union of the two schedules as the event list, the Basketball and Volleyball gender splits, the six judged events (Ballroom Dancing added for the score sheet, not in the schedules), the criteria Technique 30, Performance 40 and Overall impact 30, a default session length of 2 hours and a 15-minute result lag used for timing | None for a real edition. A demo shown as real data would mislead |
| A17 | In a Percentage edition a department's contribution from a category is the weight times its category points divided by the highest category points of any department in that category (formula M1, leader-relative, D51, OI-99). Departments tied on the top category points each get the full weight | The overall scores and the order of a Percentage edition change. Raw points and an Accumulated edition do not |
| A18 | Each contribution is rounded half up to 0.01 percent, computed in integers, and the overall score is the sum of the rounded contributions, so the staff breakdown always adds up (OI-99) | Overall scores differ by up to 0.01 per category, which can split or join a tie |
| A19 | A weighted category with no counted result, or whose leader has 0 points, gives 0 to every department, and the other categories are never rescaled, so scores only rise as results arrive (OI-99) | Early standings read differently. Rescaling would make scores fall as categories fill |
| A20 | The method and the weights lock at the first approved final ranking of the edition, a weight of 0 is not allowed, and only `organizer` saves them (OI-100, OI-101) | SSG cannot correct a wrong weight after the first approval, or a category it wants to exclude must still carry a weight |

## Repository drift

No known functional bug. TB-11 was verified locally on SQLite with the full gate, an end-to-end test and a judged-path test, and not on a host, real phones or MySQL (rows 25 to 28). These are differences between the docs and the repository. Code wins for what exists, so each is a task, not an error in the docs.

| # | Where | Docs say | Repo says |
|---|---|---|---|
| 4 | Dev machine | MySQL 8.4, Node 22 | MySQL 8.0.46 on PATH. The shell reported Node 25.9.0 in TB-2 and v22.23.3 on 2026-11-01. Local `.env` uses MySQL (`DB_DATABASE=sems` since SEMS-14), `database/database.sqlite` is left from earlier runs and the tests use in-memory SQLite |
| 6 | `boost.json` (generated by `laravel/boost`, gitignored) | Laravel Cloud is not the target (D20) | `"cloud": true`, so the generated Boost guidelines include Laravel Cloud deployment rules |
| 8 | `.github` | `composer audit`, `npm audit`, weekly dependency checks | CI runs `composer ci:check` on SQLite and a `mysql` job on MySQL 8.4. No audit steps. Dependabot covers GitHub Actions, Composer and npm |
| 12 | `AppServiceProvider`, Accounts | Password rule applies to staff and volunteers | `AppServiceProvider` sets the production default (12 characters, mixed case, symbols, `uncompromised()`) and `ChangePasswordAction` applies it. The breach check fails open without egress to `api.pwnedpasswords.com` |
| 13 | `laravel/boost` server | Its documentation search and schema tools are used before ecosystem API work | The Boost server failed to connect (`CONNECT_TIMEOUT`) in TB-2, TB-11, SEMS-32, SEMS-42 and SEMS-43. The installed package sources were read instead, and local data and `EXPLAIN` were read with the `mysql` client, read-only |
| 20 | `package.json`, `package-lock.json` | `npm audit` clean (A03) | 3 critical advisories in dev tooling: `vite-plus` 0.3.0 (pinned exactly) depends on `oxfmt`, which depends on `tinypool` 2.1.1 or older (GHSA-5gmw-xhrv-c9v3, GHSA-85c8-ppgw-ccpr). `npm audit --omit=dev` and `composer audit` are clean (2026-10-10). Fix: `vite-plus` 0.3.3 or newer, which needs approval |
| 21 | GitHub branch rules for `main` | The CI check is required, so a skipped local hook cannot merge (TST-11, ADR-32) | Not verifiable from the repository. The repository owner sets it. TB-11 does not change GitHub settings |
| 22 | Three starter migrations under `database/migrations` | `declare(strict_types=1)` in every file | `0001_01_01_000000` to `000002` lack it. Rector skips migrations, and an applied migration is never edited. Every other PHP file under `app/`, `bootstrap/`, `config/`, `routes/`, `tests/` and `database/` declares it |
| 23 | `composer.json` | Only approved, used packages | `spatie/laravel-data` and `intervention/image` are required and nothing under `app/` uses them (`PhotoStore` re-encodes with GD). Removing a dependency needs approval |
| 24 | `frontend/packages/ui/package.json` | Maintained packages | `lucide-vue-next` is deprecated upstream. See `docs/06-tech-stack.md` before replacing it |
| 25 | `frontend/apps/*`, public page | PWA first route 150 KB gzipped, public page 60 KB (NFR-PERF-001, NFR-PERF-005) | After SEMS-35 (gzip level 9, 2026-11-10): volunteer JS 161.6 KB and CSS 9.2 KB, judge JS 138.7 KB and CSS 9.2 KB (after SEMS-15: 161.1, 8.5, 138.4 and 8.6; the laptop classes live in the compiled templates) for the files `index.html` loads, public page JS 68.9 KB and CSS 7.1 KB plus the 35.4 KB font reported separately, panel theme CSS 69.7 KB. Cutting more needs zod/mini, a lazy Dexie or a lighter entry for `/` |
| 26 | Database | Migrations and tests run on MySQL 8.4 (D19) | The suite passes on MySQL 8.0 locally and CI has a MySQL 8.4 job, which was green on `main` on 2026-10-11 (run 38144677073). Local development and the main CI job use SQLite |
| 27 | `tests/Architecture/FeatureMap.php` | Feature edges follow `docs/05-feature-map.md` and ADR-33 | The user approved Accounts to Directory and Submissions to Scoring. The build added Verification to Accounts, Notifications to Editions, Events and Judging, and Health to Submissions and Editions, which are not yet confirmed |
| 28 | Vitest | Component tests exercise a DOM | Vitest runs in the Node environment and no DOM package is installed, so rendered interaction is untested |
| 29 | `EloquentCurrentEdition` | COA and TVP have no edition switcher (`docs/05`) | With no edition selected and no real edition active, any `resolve()` caller gets the only open rehearsal edition (D45, ASSUMED, OI-81). A rehearsal next to an active real edition still resolves the real edition for COA and TVP |
| 30 | Backups in production | Archives are encrypted off-server (SEC-09, INF-05) | With an empty `SEMS_BACKUP_ARCHIVE_PASSWORD` the Health card is Critical and the panel and queue paths refuse, but the nightly `backup:run` and the deploy restore point still write an unencrypted archive on the same disk (OI-83). No off-server adapter is installed (OI-79) |
| 31 | Forfeit reports | An SSG officer can report a forfeit (`docs/15`) | Only volunteers can, and a report that COA never resolves stays "Reported" (OI-82). FR-EVT-019 says a COA reopen unlocks the scoring policy, no code does (OI-86) |
| 33 | `docs/reference/`, git remote | One name everywhere (D47) | `docs/reference/` keeps TrackBase USS and the file name `trackbase-information.txt` (the second historical file was removed in SEMS-43), because it is historical input. `origin` still points to `.../trackbase-uss.git` until the owner renames the GitHub repository. The README already uses the new URL |
| 34 | `package-lock.json`, `composer.lock` | Written by the package manager | The SEMS-14 script renamed the workspace entries and dropped the `node_modules/@sems/*` links, so `npm ci` failed in the `mysql` CI job. Regenerated on 2026-10-26 with network by npm 11.21.1 (CL-97), which keeps the 84 `libc` fields that npm 10.9.9 drops. Use npm 11 (`npx npm@11 install --package-lock-only`) for lockfile changes until the team settles on one npm. In `composer.lock` only the content hash changed |
| 35 | PWA manifests | App names are SEMS Volunteer and SEMS Judge (D47) | `short_name` `SEMS Volunteer` is 14 characters, which some launchers truncate. The owner has not chosen a shorter one |
| 36 | `composer.lock`, `package-lock.json` | `composer audit` and `npm audit --omit=dev` clean (A03) | On 2026-11-01 `composer audit` also reports `symfony/mime` 8.1.7 (medium, email header injection, fixed in 8.1.10) and the dev package `phpunit/phpunit` 13.4.1 (medium, fixed in 13.4.4). On 2026-10-26: `livewire/livewire` 4.4.7 is inside an advisory for `#[Authorize]` (fixed in 4.4.8; nothing under `app/` or `resources/` uses `#[Authorize]` or `#[Json]`), and `zod` 4.6.5 has a high memory-exhaustion advisory (fixed in 4.6.6). Updating either needs approval. On 2026-11-05 `composer audit` also reported ten Symfony advisories published 2026-11-04, all fixed in 8.1.11 (OI-116); on 2026-11-06 the audit could not reach packagist, so it was not re-checked |
| 37 | `DESIGN.md`, `.impeccable/build/common.md` | Gold only for the leader or the next action, 16 px body on phones, motion transform-only | Recorded as built in `DESIGN.md`: the judge app's accent is gold, so the active tab and checked boxes are gold too; some public page secondary text on phones is 13 to 15 px; opacity and colour also animate (all under reduced motion). Panel tokens reuse kit names with different values (`--sems-lane`, `--sems-focus`), and nothing tests panel contrast |
| 38 | Dev machine | Herd serves the site (Boost guidelines) | Herd was stopped once during SEMS-15 and the owner restarted it. Screenshots taken while it was down were deleted |
| 39 | Numbered docs | Table cells short, long text in lists (docs/README conventions) | SEMS-16 split the long cells of 25, 26 and 27 only. Cells over 60 words remain in 04, 05, 07, 08, 12, 14, 16, 17 and 19 (the SEMS-16 audit lists them), and in this table |
| 40 | `docs/16-ux-and-ui.md` screen inventory | Every screen has an SC id | Built screens without an SC id are listed in a table under the inventory. Giving them ids is a docs task |
| 41 | `docs/guides/` | Guides repeat facts in plain words and own none | A change to a numbered file can leave a guide stale. Nothing checks it, so update the guide in the same commit |
| 42 | Husky `pre-commit` on Windows | The hook formats the staged files and re-stages them | `pint --parallel` failed once with "Failed to write file ... no reason available" and once hung with orphaned `pint worker` processes (SEMS-17). Both times `ide-helper:models -RW` had already rewritten model docblocks, so the working tree showed model diffs nobody made. Running `vendor/bin/pint` on those models restores them, then the commit succeeds. In SEMS-20 it failed on every attempt with "Failed to write file" on a model ide-helper had just written, and once hung; `vendor/bin/pint --parallel` alone passed in 5 s, so something briefly holds the freshly written files (an open editor or the virus scanner are candidates); on 2026-11-08 it passed and left no model diff, so the SEMS-20 work was committed |
| 43 | Demo data timestamps | History is backdated through the injected `Clock` (ARC-06) | `submitted_at`, `approved_at`, `release_at`, `published_at`, claims, judge locks, snapshot `generated_at` and audit `occurred_at` follow the `ScenarioClock`, but the Eloquent `created_at` and `updated_at` columns show the real seeding time (D50) |
| 44 | Demo edition clean-up | A purge path removes the demo (SEMS-17 CLARIFY) | `audit_log.edition_id` has a foreign key to `editions` and audit rows are append-only, so `sems:demo:purge` closes the edition and keeps its row. The seeder runs once per database, and `demo.jpg` must be deactivated by another JPG admin |
| 45 | Demo notifications | Notifications follow each event as it happens | The seeding dispatches every notification after its one commit (186 queued jobs in the local run), so the first `queue:work` delivers the whole history at once, stamped with the real time |
| 46 | `SaveOverallScoringAction` | The method and weights lock at the first approved final ranking (D51) | The Action locks the edition row and then asks Events whether an approved result exists, but the approval path does not lock the edition row, so an approval committing in the same instant as a save could pass the check. Untested; the window is a single transaction |
| 47 | `RepublishSnapshotAction`, release path | A department save shows its new identity on the public page at once (D52) | A release that computed its released standings before the department save committed waits on the locked version read and then publishes the next version with the old identity, until the next release run or department save. A release committing between the republish's reads and its lock is refused with `SnapshotConflictException` and SSG saves again. Neither race is tested, SQLite cannot reproduce it |
| 48 | `teams` colour columns | Every validation rule has a storage constraint | The six-digit hex rule lives in the Filament form only. The columns are plain strings with no check constraint, and the public page and the SSG chart ignore a value that is not hex |
| 49 | Word document sets | One owner per fact: the numbered files | Removed in SEMS-43: the Word sets and their build were deleted |
| 50 | Word build on the dev machine | The build is reproducible | Removed in SEMS-43: the Word sets and their build were deleted |
| 51 | MySQL constraint names | Names follow the tables (D56) | The foreign keys of the renamed columns keep `users_department_id_foreign` and `event_entries_department_id_foreign` on MySQL (OI-145) |
| 52 | `composer ci:check` on Windows | The gate runs after `php artisan optimize:clear` (`docs/20-testing.md`) | `optimize:clear` deletes `bootstrap/cache/services.php`, and the parallel PHPStan workers that boot Laravel then race to write it and fail with "rename ... Access is denied" (twice in SEMS-42). `php artisan package:discover` and one artisan boot after `optimize:clear` rebuild it, and the gate then passes |
| 53 | Branding descriptions | The organizer panel reads "Events, points and schedules." and the tabulator panel "Verify, correct and lock results, and manage volunteers." (D63, [29-reference-data.md](29-reference-data.md)) | `BrandingTextSeeder` never overwrites, so a database seeded before SEMS-44 keeps the old texts until a `super_admin` edits them on `/admin/branding` |
| 54 | `/` first-load bundle | `/` must not grow (NFR-PERF-005, drift 25) | `/` loads 75.9 KB of JS and 10.0 KB of CSS gzip (71.1 KB and 9.0 KB on `main` by the same method). The growth is the chunk shared with `/schedule`, the Schedule and footer links (+2.1 KB), the round points scale (+0.2 KB), and Inertia's `Link` for the instant page changes plus the varsity programme styles (+2.5 KB). The race chart is a separate chunk loaded after the first screen |

Row numbers are stable. Moved here from the project rules file in SEMS-43, which also removed 49 and 50. Added in SEMS-45: 54. Added in SEMS-44: 53. Added in SEMS-42: 52. Added in SEMS-33: 51. Added in SEMS-20: 49, 50. Added in SEMS-19: 47, 48. Added in SEMS-18: 46. Added in SEMS-17: 42 to 45. Added in SEMS-16: 39 to 41. Fixed in SEMS-15: former 32 (the organisation logo is in the panel header band, and `docs/16` records the built SSG accent `#FFC000` next to the TB-2 proposal). Fixed on 2026-10-09 by the CI fix: former 15, 16 and 19. Fixed in TB-10: former 1 and 2. Added in SEMS-14: 33 to 35. Fixed in TB-11: former 3 (`.env.example` is MySQL with `APP_NAME` "Scoring and Event Monitoring System"), 5 (`phpunit.xml` and `tests/Pest.php` cover the feature test folders), 7 (the pnpm file is gone and `package.json` has `workspaces`), 9 (`/` is session-less), 10 (no third-party font request), 11 (`User` is in Accounts with role, username and active, and four panels replace the skeleton `admin` panel), 14 (package name `jpg/scoring-and-event-monitoring-system`), 17 (`config/cors.php` allows no origin), 18 (`HandleInertiaRequests` shares only `name` besides the Inertia defaults).

## Details

The full text of each register row whose cells were too long for the table. The table keeps the first sentence.

### OI-02

Default and as built:

- Per-event configuration, no default weights.
- As built in TB-11 SSG enters criteria with weights that total 100.00 and a score scale (minimum, maximum, step) per judged event, and nothing is seeded for a real edition.
- A judged event with one judged round takes its final ranking from that round's tabulation.
- A multi-stage structure is not modelled beyond rounds.
- The rehearsal seed uses weights 30, 40 and 30 on a 0 to 10 scale in steps of 0.5 as demonstration values only

### OI-51

Default and as built:

- Each organisation logo appears only in its own panel.
- The NDDU seal appears on the public page.
- As built in TB-11 no seal or logo was shipped at first: the PWA icons were a generated placeholder mark, the public page showed no logo and omitted `og:image`, and `public/favicon.*` and `apple-touch-icon.png` were the starter kit's files.
- The owner confirmed permission for the public page logos on 2026-10-11 (TB-11).
- As built in SEMS-15: the favicon, the apple-touch icon and the PWA install icons are the SEMS mark (D48), not a seal or an organisation logo.
- The organisation logos (`public/images/brand/{nddu,ssg,coa,tvp,jpg}.png`) show in the organisations section of the public page, and each panel shows its own organisation logo on its login and in its header band.
- The volunteer and judge apps show no organisation logo. `og:image` is `/images/brand/og-sems.png` with the SEMS mark, which the owner confirmed for the public page.
- Not answered: the permission of SSG, TVP and NDDU for the logos in the panels, and the official brand assets

### OI-64

Item:

- The phase plan disagrees with its own checkpoint: the Nov 20 exit expects the core loop end to end while the volunteer PWA starts on Nov 16, the judge PWA, notifications and the TVP, SSG and JPG panels have no phase row, and OI-05, OI-06 and OI-57 are due Nov 10 after the PH-1 exit on Nov 1 that expects the golden examples

### OI-69

Item:

- The COA review queue shows at most 100 results and has no paging, and three reads query inside a loop.
- The event lifecycle page issues about three queries per event row (`ResultVersions::latestPerScope`, `ResultVersions::find` for the official version and `EventCatalog::sessions` for an event with no result), and a page holds up to 100 rows.
- The review queue reads round names once per event through `RoundCatalog`.
- The COA activity feed (`Decisions::feed`, shown to COA, SSG and TVP) reads the result version of each decision on the page one by one through `ResultVersions::find`.
- ARC-11 forbids queries in loops.
- SEMS-17 measured page loads in the feature tests with the demo data (52 scored events, 31 result versions): about 91 queries on the COA event lifecycle page, 72 on the COA dashboard, 56 on the TVP result feed, 37 to 40 on the COA activity pages and 18 to 19 on a COA review page. Every count is bounded by the page size. `EventLifecycle::row` calls `latestPerScope`, `find` and `sessions` for each row
- Closed by SEMS-42 on 2026-11-10. The numbers before and after and the query budgets that keep them are in [20-testing.md](20-testing.md) "Query budgets and stress runs"

### OI-70

Item:

- Nothing ran on a real host.
- Spike S5 (the stale shell with PHP-FPM stopped, the Reverb open-file limit, the websocket proxy, cron and queue workers), HTTPS with the HSTS header on a real certificate, `deploy.sh` and `rollback.sh`, a backup restore with its time recorded, and the load test are all unproven.
- The Content-Security-Policy ships in report-only mode, for Laravel responses (`sems.security.csp_report_only`) and for the PWA shells that nginx serves, until it is checked on the real pages

### OI-72

Default and as built:

- The first real run of the JPG Health page on MySQL found a reserved word used as an alias in raw SQL (CL-86), so MySQL-only faults exist that the SQLite suite cannot see.
- Since CL-93 the CI job `mysql` runs every migration and the whole suite on MySQL 8.4, green on `main` on 2026-10-11.
- What is left is the real host's MySQL (S5, OI-70).
- JPG can close this item

### OI-73

Item:

- The first-route JavaScript of the volunteer PWA is above NFR-PERF-001 (150 KB gzipped): about 161 KB after SEMS-15, while the judge app is about 138 KB.
- The TB-11 build report gave about 169 KB.
- A read of `public/volunteer/index.html` and `public/judge/index.html` on 2026-10-10 gives about 166 KB and 170 KB of gzipped JavaScript in the modules each page loads, before the first route's own chunk.
- The largest shared chunk, `useSessionStore`, is about 85 KB

Default and as built:

- Kept as built.
- Splitting the shared chunks is the first step.
- A read on 2026-10-26 of the PWA build made after the last SEMS-15 commit (gzip at level 9 of the JavaScript files each `index.html` loads, before the first route's own chunk) gives about 161 KB for the volunteer app and 138 KB for the judge app.
- On that measure the judge app is under the budget and the volunteer app is not.
- SEMS-15 did not change the chunking

### OI-75

Item:

- The 2026 events are not seeded, and a rehearsal edition is not a copy of the real one. `DatabaseSeeder` seeds departments, categories and venues, plus the fixed local accounts in `local` and `testing` only. `DemoRehearsalSeeder` creates an invented rehearsal edition: five rank events and one judged event, four staff accounts, one volunteer per department and three judges.
- Since SEMS-17, `DemoIntramuralsSeeder` seeds a local demo edition from the two reference schedules ([29-reference-data.md](29-reference-data.md#demo-schedule), D50). It runs only in `local` and `testing` and is not a real 2026 edition.
- FR-SET-004 and FR-SET-008 ask for a copy of events and entries and for sample events from the reference schedules

### OI-81

Item:

- Should COA and TVP get an edition switcher like JPG and SSG? [05-feature-map.md](05-feature-map.md) lists the switcher for JPG and SSG only.
- A COA or TVP user sees the active real edition or, when none is active and exactly one rehearsal edition is open and `flags.rehearsal_visible` is on, that rehearsal edition (D45).
- While a rehearsal runs beside an active real edition they still see the real one, so they cannot work in the rehearsal

### OI-82

Item:

- The forfeit workflow has two gaps. [15-roles-and-permissions.md](15-roles-and-permissions.md) lets `organizer` report a forfeit, and `no_show` is "SSG reports" in [09-scoring-rules.md](09-scoring-rules.md), but only a volunteer can: `ReportForfeitAction` is reached by the volunteer API alone and `ForfeitReportPolicy::report` admits volunteers only. `ForfeitReportStatus::Dismissed` has no producer.
- COA confirms a report by recording the entry as a forfeit in a correction, and nothing dismisses one, so a false volunteer report that COA does not act on stays `reported` and shows as a pending forfeit callout on every review of that event

### OI-86

Item:

- FR-EVT-019 and the helper text on the event form say a COA reopen unlocks the points table and the scoring policy ("Request a reopen from COA to change it").
- As built the lock is an official version pointer or `locked_at` on the event (D44).
- A reopen of a locked result clears `locked_at` and leaves the official pointer until the revision is approved, which moves it to the new version.
- No code outside the rehearsal reset clears the pointer, so nothing lifts the lock of a real event

### OI-90

Item:

- The volunteer and judge apps cannot be used while the privacy notice is empty.
- Since SEMS-15 both `PrivacyView.vue` screens show "The privacy notice is not available yet" and refuse to record an acknowledgement of a blank notice, so a volunteer or judge stops at that step after signing in.
- The staff login hides its notice block while the notice is empty.
- The local notice was empty until SEMS-17: `DemoIntramuralsSeeder` writes a demo placeholder when the notice is empty, and `sems:demo:purge` clears it again (D50). The real text is still missing.
- OI-38 covers the DPO review of the text, not this

### OI-96

Item:

- A COA correction (T5) made before the first release still shows the Corrected tag on the public page, with no previous ranks. The demo shows it for Larong Pinoy Competition.
- PUB-08 speaks of a correction after release. FR-PUB-005 says a corrected result shows the tag and does not restrict it.
- As built, the snapshot shows the tag for any released version with `corrected = true`.
- COA, TVP and SSG decide whether the public tag shows only for corrections made after a release

### OI-97

Item:

- A judge cannot sign in once the event's last session ended more than six hours ago (D42). When that session has no end time, the six hours count from 23:59:59 (Asia/Manila) on its date.
- A demo or a rehearsal therefore cannot show the judge app for a judged event in the past. In the demo only Sabayang Pagbigkas and Ballroom Dancing (today) and the scheduled Hiyas ng NDDU and Battle of the Bands can sign in.
- The owners decide whether a rehearsal needs a longer window

### OI-99

Item:

- Confirm the Percentage formula and its rounding (D51): M1, leader-relative, where the category leader earns the whole weight and every other department earns its share of the leader's points.
- The owner said an earlier intramurals used a percentage rule, and gave no year and no rule sheet. The sheet would show which formula that rule used.
- M2 (a share of the category total), M3 (the winner takes the whole category) and M4 (a rank-to-share table) were shown to the owner and not chosen. The owner answered "all defaults" on 2026-11-02, which confirms nothing for SSG or COA.
- The worked examples are EX-H and EX-I in [09-scoring-rules.md](09-scoring-rules.md). If SSG and COA pick another formula, the engine `ComputeOverallScores` and its golden tests change, and so does the Fallback B formula tab ([22-risks-and-contingencies.md](22-risks-and-contingencies.md))

### OI-116

Item:

- `composer audit` on 2026-11-05 (SEMS-20) reported ten Symfony advisories published 2026-11-04, all fixed in 8.1.11: `symfony/http-foundation` 4, `symfony/html-sanitizer` 3, `symfony/http-kernel` 1, `symfony/routing` 1 and `symfony/yaml` 1 (a dev-only package).
- NS-20 and drift 36 do not list them.
- A read-only `composer audit` on 2026-11-06 could not reach packagist.org (curl error 28, connection timed out), so the list was not re-checked that day.

### OI-133

Item:

- The private `local` disk in `config/filesystems.php` has `serve: true`, so Laravel registers `GET|HEAD /storage/{path}` (`storage.local`) and `PUT /storage/{path}` (`storage.local.upload`) over `storage/app/private`, which holds the score-sheet photos and the backup archives.
- Both routes answer `403` without a valid signature, and nothing in SEMS calls `temporaryUrl` or `temporaryUploadUrl`, so they refuse every request today. Photos reach users only through the authorised attachment routes ([08-api.md](08-api.md)).
- Sanctum also registers `GET /sanctum/csrf-cookie`, which nothing in SEMS calls: the PWAs use bearer tokens and the panels take their CSRF token from the page.
- Turning `serve` off removes the two storage routes. Setting `sanctum.routes` to `false` removes Sanctum's route (no such key exists in `config/sanctum.php` today). Either way, record the decision
