# 23 Event-day runbook

| Field | Value |
|---|---|
| Topic | What each person does before, during and after the event, and what to do when something breaks |
| Answers | Who decides what. What to check at T minus 1 day and T minus 2 hours. What to do for each incident. When to declare a fallback. What the paper kit holds |
| Owns IDs | Incidents `INC-01` to `INC-12`, checks `CHK-01` to `CHK-07` |
| Related | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) (fallback ladder), [20-testing.md](20-testing.md) (the seven hand-checked flows), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [24-training-and-handover.md](24-training-and-handover.md) |
| Status | SEMS-82 operations added 2026-12-05: audit triggers and grants, reference events, rehearsal copy, help desk and the maintenance banner (D241 to D252). The category filter, the Coming up slide and the SSG audit log added 2026-12-03 (SEMS-80). Commands checked against the code 2026-11-01, the demo data section and commands added in SEMS-17, the overall scoring section and the paper kit tally added in SEMS-18 (2026-11-02), the department save row added in SEMS-19 (2026-11-03), the role values, the branding seed and the super administrator added in SEMS-33 (2026-11-09), volunteers under COA in INC-10 and the demo data in SEMS-44 (2026-11-12), the final deliberation in SEMS-51 (2026-11-15), additions in SEMS-52 (2026-11-18), View as another staff account and the wrong panel page updated 2026-11-22 in SEMS-57, the local stress run added 2026-11-25 in SEMS-58, the Telegram bot setup and its commands added 2026-11-25 in SEMS-60 (D117 to D119), the demo brackets, totals and the bracket check before the event updated 2026-11-30 in SEMS-70 (D148 to D152). The event-day close with Day points and the end-of-day curtain added 2026-12-01 in SEMS-73 (D174 to D179). The Hiyas pageant procedures, award places and the Quiz Bowl clincher added 2026-12-02 in SEMS-77 (D183 to D191). Match scores, Round robin and final, the league tie and the Grand Final Reset setting added 2026-12-03 in SEMS-78 (D192 to D200). Scoring out of the weight, category deductions and additions for every team added 2026-12-03 in SEMS-79 (D201 to D209). **No step has been rehearsed on a host.** Names and phone numbers are filled in before the event. The restore and outage steps name MariaDB 10.11, the production database, since 2026-12-04 (SEMS-81, D223, ADR-47). History in [30-change-log.md](30-change-log.md) sections L, M, N, O, AP, AS, AU, AV and AX |

## Roles

| Role | Person | Duty |
|---|---|---|
| Incident lead | JPG lead | Decides when to declare a fallback. Owns the technical response |
| COA desk | COA members | Verify and correct results. Decide result disputes |
| SSG liaison | SSG officer | Announcements, schedule changes, changes to the public delay |
| Floaters | Volunteers | Help volunteers with phones and the outbox |
| TVP lead | TVP staff | Posts first, then points followers to the board |

Decision rights: the incident lead alone declares a fallback level. COA alone rules on a result. SSG alone announces. Nobody changes standings by hand outside the system.

## Timeline

| When | Action |
|---|---|
| T minus 1 day | The overall scoring method and weights checked on the SSG "Overall scoring" page ([Overall scoring method](#overall-scoring-method)), the bracket of every event with a generated competition format built and its seeding checked on the Bracket page before its first match (SEMS-70, D154), backup, restore check (CHK-07 on staging), the scheduler stop test (CHK-06), scheduler and queue health green (a running queue worker also builds the final ranking of a bracket, OI-250), devices charged, tokens checked, printed paper kit packed |
| T minus 2 hours | Smoke test of the flows CHK-01 to CHK-05, Wi-Fi check at each venue |
| Event start | The health page is open on the incident lead's phone |
| During events | COA verifies in order, SSG watches the board, JPG watches health |
| Event end | Final backup, a PDF and an Excel export of the official standings and the consolidation board (**Export** on each page), lock the day's events. COA records the day's War on Waste ranking ([Additions](#additions)). TVP posts the day's points once the day is Final ([Day points and the end-of-day curtain](#day-points-and-the-end-of-day-curtain)) |
| T plus 1 day | COA runs and finalizes the final deliberation ([Final deliberation](#final-deliberation)). Check that every approved final ranking is published, then close the edition ([Closing the edition](#closing-the-edition)). After-action notes, rotate secrets, archive the edition ([24-training-and-handover.md](24-training-and-handover.md)) |

## Commands as built

Run from `/var/www/sems/current` as the web user (`sudo -u www-data php artisan ...`), so files such as the snapshot are written with the right owner. The Notes column says what runs each command: the scheduler, cron (`sems:health:check`) or a person ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

| Command | Arguments | What it does and prints | Notes |
|---|---|---|---|
| `sems:release-due` | none | First reveals hidden standings whose reveal time has passed and prints `Revealed the hidden public standings at their scheduled time.` (SEMS-56). A failed reveal is reported, prints `The scheduled reveal failed and runs again next minute: ...`, and the release still runs. Then publishes the final rankings whose release time has passed and rewrites the snapshot file. Prints `Nothing to release.`, `Released N result(s) as snapshot version V.`, `Rewrote the snapshot file for version V.`, `Marked snapshot version V as final.` or `Removed the snapshot file because no snapshot belongs to the current edition.`. Exits 1 with an error line when the file cannot be written | Every minute. By hand for INC-01. Safe to repeat. A removed file is expected when the active real edition has no snapshot yet |
| `sems:verification:expire-claims` | none | Returns results whose COA claim expired to the queue. Prints `Released X claims, dropped Y stale claims, skipped Z that changed meanwhile.` | Every minute |
| `sems:verification:check-queue-age` | none | Raises the queue age alert when the oldest waiting result is older than `verification.sla_minutes`. Prints `Raised N queue age alerts.` | Every 5 minutes |
| `sems:idempotency:prune` | none | Deletes expired idempotency keys. Prints `Pruned N idempotency keys.` | Daily |
| `sems:health:heartbeat` | none | Records the scheduler tick. Prints nothing | Every minute |
| `sems:health:check` | none | Raises JPG alerts for release lag, failed jobs, a stale scheduler, a late or unencrypted backup (`backup_late`) and low disk space (`disk_space_low`). Prints `Raised N health alerts.` | Cron, every 5 minutes. At most one alert per kind every 30 minutes |
| `sems:health:backup-frequent` | none | Queues a database-only backup when `flags.backup.frequent` is on. Prints `Queued a database backup.` or `No backup queued.` | Every 15 minutes |
| `backup:run` | `--only-db`, `--only-files`, `--disable-notifications`, `--isolated` (package options) | Writes an archive to every backup disk, encrypted when `SEMS_BACKUP_ARCHIVE_PASSWORD` is set. `--isolated` takes the command lock and exits at once when another backup holds it | Daily 02:00 Manila with `--isolated`, the deploy script with `--isolated`, and the JPG Backups page through `RunBackupJob` (`--isolated=75`, exit code 75 is a warning). By hand, use `--isolated` too |
| `backup:clean` | none | Applies the retention rules | Daily 02:30 Manila |
| `sems:rehearsal:reset` | `{edition?}` (id, optional when exactly one rehearsal edition exists), `--force` | Deletes every result of a rehearsal edition, including its final deliberation, deductions (SEMS-51) and additions (SEMS-52), and restarts its scenario. Asks for confirmation unless `--force`. Refuses an edition that is not a rehearsal. Photo files are deleted after the transaction commits, so a failure leaves rows and files together and the command can be run again. Prints `Rehearsal edition "..." was reset (N data groups cleared).` | By hand. What it clears is listed in [07-data-model.md](07-data-model.md). Accounts stay |
| `sems:demo:advance` | none | Moves the local demo edition one step through the real Actions: approves the oldest result under review, else opens the oldest submitted result, else lets the next judge of a judged round in progress score and lock, else submits the final ranking of the next scheduled event. Prints the step, or `The demo has nothing left to advance.` | Local only (`APP_ENV` `local` or `testing`), never scheduled. Needs the active demo edition ([Demo data](#demo-data)) |
| `sems:demo:purge` | `--force` | Deletes every result and published snapshot of the demo edition, closes it, clears the demo privacy notice and deactivates the demo accounts except `demo.jpg`. Asks for confirmation unless `--force`, then runs `sems:release-due` to remove the snapshot file | Local only. Writes one `demo.purged` audit row. Deactivate `demo.jpg` from another JPG account |
| `sems:staff:create` | `{role}` (`super_admin`, `admin`, `organizer`, `tabulator`, `publication`; `jpg_admin`, `ssg_officer`, `coa_member` and `tvp_staff` until SEMS-33), `{name}`, `{username}`, `{email}` | Creates a staff account and prints its generated password once. The user must change it at first sign-in. It is the only way to create the first `super_admin` on a host ([15-roles-and-permissions.md](15-roles-and-permissions.md#super-admin-rules)) | By hand, for the first admin account. Later accounts are made in the admin panel |
| `sems:telegram:webhook` | `--delete` | Points the bot at `api.telegram.webhook` on `APP_URL` with `TELEGRAM_WEBHOOK_SECRET` and the update kinds `message` and `callback_query`. Prints `Webhook set to <url>.`, or with `--delete` removes it and prints `Webhook removed.`. Refuses unless `APP_URL` is https, the secret is 16 to 256 characters of `A-Z a-z 0-9 _ -`, and `getMe` shows the token works and its username equals `TELEGRAM_BOT_USERNAME` (with or without `@`) | By a person after a deploy that changes the host or the secret (SEMS-60) |
| `sems:telegram:commands` | none | Publishes the bot command menu (`setMyCommands`) with every registered command. Prints `Registered N commands.` | By a person after a deploy that changes the commands (SEMS-60) |
| `sems:telegram:poll` | none | Reads waiting updates once (at most 10 batches), answers each and keeps the offset in the cache. Prints `Handled N updates.` Does not work while a webhook is set | Local and testing only, refused elsewhere. Run `sems:telegram:webhook --delete` first on a test bot (SEMS-60) |
| `sems:audit:verify` | not built | The audit hash chain check (stretch S-6) | Not built |

Framework commands the team uses: `php artisan migrate --force`, `php artisan db:seed` (reference data), `php artisan queue:restart`, `php artisan queue:retry {uuid}` (the Failed jobs page does the same with an audit row), `php artisan down` and `up`, and `sudo supervisorctl status`.

The password and the PINs that these commands and the seeder print are shown once and stored only as hashes (a password or PIN issued in a panel can be reopened there for 30 minutes, D166). Copy them to the person at once and do not paste them into chat.

## Branding

The names, labels, logos and accents on the panels, the login and the public page are branding settings (D58). `php artisan db:seed` (through `DatabaseSeeder`) runs `BrandingSeeder`: `BrandingTextSeeder` writes the NDDU texts and accents (JPG, SSG, COA, TVP, "NDDU Intramurals") and the seeder copies the logos from `public/images/brand` through the photo pipeline to the public disk. A key that already has a value is left alone, so a second run changes nothing and never overwrites what a super administrator saved. Without the seed the code defaults are generic ("Admin", "Organizer", "Tabulator", "Publication", no logos).

To change branding, a `super_admin` opens `/admin/branding` ([16-ux-and-ui.md](16-ux-and-ui.md)). Logos are served at `/branding/{file}`, so no `storage:link` is needed.

## View as another staff account

A `super_admin` can open SEMS as another active staff account to see their panel exactly as they do and help them (D108 to D111).

| Step | Action |
|---|---|
| 1 | Sign in to `/admin` as a super administrator and open **Staff users** |
| 2 | Choose **View as** on the person's row and confirm. You land on their panel home with the dark banner on top |
| 3 | Work as needed. Everything you do is recorded as them, with you as the impersonator |
| 4 | To return, choose **Return to <your name>** in the banner (or open `/filament-impersonate/leave`). You are back on **Staff users** with full rights |

Signing out while viewing as signs you out completely. If **View as** is greyed out on a row, hover it for the reason (own account, another super administrator, inactive, must change password, or a volunteer).

If a staff member says they see "This is the X panel", they opened another team's panel. The page has a button to their own panel (D113).

## Telegram bot

Optional (D117 to D119). SEMS works the same without it. Deploy it only with the approval of COA and the SSG liaison during the freeze (INF-10). The bot has never run against a real group (OI-210), so the first run is a test bot and a test group.

| Step | Action |
|---|---|
| 1 | In Telegram, open the chat with `@BotFather` (blue tick), send `/newbot`, give a display name (for example "SEMS Bot") and a username ending in `bot` (for example `nddu_sems_bot`). BotFather replies with the token. Leave privacy mode on (`/setprivacy` shows Enabled) and joining groups allowed (`/setjoingroups` shows Enabled) |
| 2 | Put `TELEGRAM_BOT_TOKEN` (the token from BotFather), `TELEGRAM_BOT_USERNAME` (the username, without `@`) and `TELEGRAM_WEBHOOK_SECRET` in the server `.env` only, and `TELEGRAM_AUTHORIZED_USERS` (comma list of the Telegram usernames allowed to run `/pending` and `/link`, `@` optional, D120). Make the secret with `php -r "echo bin2hex(random_bytes(32));"` (64 hex characters). Then run `php artisan optimize`. Never commit or paste them in chat |
| 3 | After the deploy, run `php artisan sems:telegram:webhook` and `php artisan sems:telegram:commands` as the web user |
| 4 | Add the bot to each staff group (COA, SSG, TVP, JPG). Send `/link` there. The bot answers with the group's chat id |
| 5 | An admin pastes each id on `/admin` System settings, section **Telegram groups**, then turns on **Telegram notifications** under **Feature flags** |
| 6 | Check: send `/standings` in a group and `/pending` in the COA group. Alerts of a rehearsal edition are skipped by design (NTF-04) and show as `skipped` in the Notification log |
| 7 | After the event, rotate the token with BotFather and set the new token in `.env` (INF-06) |

Never point a shared or production bot's webhook at a local machine. On a laptop, use a separate test bot with `sems:telegram:webhook --delete` and `sems:telegram:poll`.

| Symptom | Cause | Fix |
|---|---|---|
| "Telegram webhook refused" warnings with an IP in the log | A wrong or missing secret header, or no secret set | Check `TELEGRAM_WEBHOOK_SECRET`, then run `sems:telegram:webhook` again |
| A `failed_jobs` row that names a new chat id | The group was upgraded to a supergroup, so its chat id changed | Paste the new id in **Telegram groups**, then retry the job from the Failed jobs page |
| A failed job that says "bot was kicked" | The bot was removed from the group | Re-add the bot to the group |
| `skipped` rows "Telegram notifications are switched off." or "The Telegram bot token is not set." in the Notification log | The flag is off or the token is missing | Turn on the flag, or set the token in `.env` |
| Commands in a group get no answer, but private chats work | `TELEGRAM_BOT_USERNAME` does not match the bot, so `/command@bot` taps are ignored | Run `sems:telegram:webhook`: it names the right username |
| No row at all for a role | No chat id is set for that role | Paste the chat id, or leave it empty on purpose |
| `/pending` says "This command works only in the tabulator group linked to SEMS." | The chat is not the group set for COA. Since SEMS-81 the SSG group gets this answer too (D217) | Send it in the COA group, or check the chat id with `/link` |

## Rehearsal data

`php artisan db:seed` loads the branding (`BrandingSeeder`, D58) and the reference data (teams, categories, venues). `php artisan db:seed --class=DemoRehearsalSeeder` then builds the demo day through the same Actions the panels use. It needs the reference data first and refuses to run when a rehearsal edition already exists (use `sems:rehearsal:reset`). The whole seeding runs in one database transaction, so a failure leaves nothing half-built, and it creates the judged round with `Round::query()->create` and not a factory, so it also runs after `composer install --no-dev`.

`php artisan db:seed --class=LocalAccountsSeeder` creates fixed local logins for the four staff roles (`admin`, `organizer`, `tabulator`, `publication`) and four volunteers (emails `aa@aa.com` to `hh@hh.com`, usernames `jpg`, `ssg`, `coa`, `tvp`, `volunteer1` to `volunteer4`), and one `super_admin`, EHIBE (email `ehibe@ehibe.com`, username `ehibe`, D57). The password is read from `SEMS_LOCAL_ACCOUNTS_PASSWORD` in `.env` and the super administrator's from `SEMS_SUPERADMIN_PASSWORD` (through `config/sems.php`, `local_accounts.superadmin_password`), never from the repository. The seeder creates nothing when either is empty, and refuses to run unless `APP_ENV` is `local` or `testing`. Staff sign in to the panels with the email, volunteers to the app with the username. The `coa` login manages the volunteers on **Volunteer accounts** in the tabulator panel (D63). It skips an account whose username or email already exists.

| Created | Detail |
|---|---|
| Edition | `SEMS rehearsal`, kind rehearsal, three days from today, release delay 2 minutes |
| Staff | `rehearsal.jpg`, `rehearsal.ssg`, `rehearsal.coa`, `rehearsal.tvp`, each with a generated password |
| Volunteers | Five, `rehearsal.vol1` to `rehearsal.vol5`, with no department (D140), each assigned to one event by `rehearsal.coa` (D63) |
| Events | Five rank events (`Rehearsal Basketball`, `Volleyball`, `Chess`, `Quiz Bee`, `Dance Showdown`) with sessions and a demo points table, and one judged event `Rehearsal Hiyas` with a judged final round |
| Judges | `RHS-J01`, `RHS-J02`, `RHS-J03` with PINs and three criteria, Poise 30, Talent 40 and Delivery 30, scored out of the weight with the increment 0.5 (a 0 to 10 scale before SEMS-79, D209) |

The demo points table is a rehearsal convenience, not the official points of any edition. A rehearsal edition never reaches the public page or an outside channel. The generated passwords and PINs are printed once in a table when the seeder finishes, and nothing stores them in clear text. The seeder then prints a reminder: these accounts keep working after `sems:rehearsal:reset`, because the reset keeps accounts, so deactivate them when the rehearsal is over. While a real edition is active, the COA and TVP rehearsal accounts see the real edition and not the rehearsal (D45, OI-81).

## Schedule seeding

`php artisan db:seed --class=ScheduleSeeder` writes the VIVOMARISTA 2026 edition, its events, sessions, rounds, bracket matches, points tables, judging setups and the two Hiyas pageants (D271 to D275). It runs on any environment because it writes no result and no account. Run it once, after `ProductionSeeder` and after JPG has created an active organizer.

Guards. It refuses and changes nothing when no active organizer exists, when a team, category or venue is missing, or when another real edition is not closed. When the edition VIVOMARISTA 2026 already exists it prints that it is already seeded and changes nothing, so it is safe to run twice and it never overwrites an organizer edit.

After the run SSG still assigns the judges, the volunteers and the scorers, picks the Hiyas judges, and checks the items of OI-332 to OI-345. The run takes about four seconds and about 4400 queries on SQLite. A thrown step rolls the whole run back.

## Demo data

`php artisan db:seed --class=DemoIntramuralsSeeder` builds a live-looking Vivo Marista for a local demo (D50, D74). It plays the event through the same Actions the panels and apps use, as the actor each step needs: SSG sets up, COA assigns the volunteers (D63), the assigned volunteer submits, COA verifies, judges score and lock, and `sems:release-due` releases. A `ScenarioClock` stands in for the system clock while it runs, so the history is backdated through the Actions and the system clock is restored afterwards.

Guards. It refuses, and changes nothing, unless `APP_ENV` is `local` or `testing`, the reference data exists, no real edition exists and no `demo.*` account exists. It is never called by `DatabaseSeeder`. The whole seeding runs in one transaction. A second run refuses. Run it after 03:00 Manila time so today's results are stamped today. Each event's steps run in one go, so the clock can step back a few minutes between two events of the same day, and today's results are stamped minutes before now, so an evening event of today can show a result before its session starts. Today's round results are stamped six to four hours before now, before the final rankings of today. `sems:release-due` runs inside the seeding transaction: if a later step fails, the database rolls back but that run's snapshot file stays on disk until the next `sems:release-due` removes it.

| Created | Detail |
|---|---|
| Edition | `Vivo Marista 2026 (Demo)`, kind real, active, overall method accumulated, Day 0 to Day 5 with today as Day 3 (Asia/Manila), release delay 120 minutes, tie-break rules `total_points` then `manual` |
| Staff | `demo.jpg`, `demo.ssg1`, `demo.ssg2`, `demo.coa1` to `demo.coa3`, `demo.tvp1`, `demo.tvp2`, emails `<username>@demo.example.test`, generated passwords |
| Volunteers | Ten, `demo.vol1` to `demo.vol10`, with no department (D140). Since SEMS-67 (D134) each round that is not judged gets a primary volunteer, rotated by its day, and each scored event keeps one primary whole-event volunteer for the final ranking: 361 assignments, 302 of them per round (SEMS-70) |
| Events | 66 events: the 59 of the FLORA 2026 and SIDHI 2025 schedules plus Ballroom Dancing, with Basketball, Volleyball, Futsal, Badminton, Table Tennis, Sepak Takraw and Chess split into Men and Women and Hiyas ng NDDU split into Binibini and Ginoo (D75). 59 scored, 7 not scored, 30 sessions (production and other events without rounds; rounds create no session since SEMS-67, D133), 0 session team links, tie policy `average`, forfeit policy `close_gap` Since SEMS-71 (D157) there are 86 events: Binibini and Ginoo are Socio-Cultural pageants with ten segments each (the 2026 COA weights), so there is no Hiyas category |
| Points tables | The COA 2026 tier of each event (D76): Academic major 1000, 875, 750, 625, 500, Academic minor 500, 425, 350, 275, 200, Socio-Cultural 1000, 875, 750, 625, 500, Sports major 1000, 900, 800, 750, 700, Sports minor 500, 400, 300, 250, 200, Hiyas 2500, 2350, 2175, 1975, 1775. Fifth place is ASSUMED. 295 rows The Hiyas tier is the points table of each pageant; segments have none (D159) |
| Rounds | 323 rounds with their own schedule (SEMS-67, D133; 332 before SEMS-70): 266 match rounds, one per game, with 532 sides, 76 of them the winner or loser of an earlier round (Basketball (Women) Battle for Third is "Loser of Round 11 vs Loser of Round 12"), 36 other ranked rounds (heats, Swiss chess rounds, quiz rounds, traditional games) and 21 judged rounds. 24 of the match rounds are generated brackets (see Brackets below), the rest are named "Round N". The blueprint is in [29-reference-data.md](29-reference-data.md#demo-rounds) Since SEMS-81 (D230): 318 rounds, 255 match rounds with 510 sides, 111 of them the winner or loser of an earlier round, and 5 conditional resets, 3 of them unscheduled |
| Judged events | 9 events under `last_round_only` (D78): Vocal Solo, Dance Battle Rumble, Sabayang Pagbigkas, Extemporaneous Speaking and Talumpati (`rank_sum`, 3 judges), Battle of the Bands (`rank_sum`, 5 judges), Ballroom Dancing (`average`, 4 judges), Hiyas ng NDDU: Binibini and Ginoo (`average`, 5 judges, seven judged rounds each). Scale 0 to 100 in steps of 0.5, four criteria per event from the COA workbook labels, 36 criteria, 34 judges (`DMO-<code>-J<n>`) Since SEMS-71 the Hiyas titles are segments instead: each segment is a judged `average` event with one judged round, 3 judges for the pre-pageant and 5 on pageant night, seated with Copy judges; 27 judged events in all |
| Brackets | Since SEMS-70 (D148) three events are built through `GenerateBracketAction` from a seeding, with 24 generated rounds. Basketball (Men): single elimination of 5 teams with a Battle for Third (seeds CEAT, BC, CEAS, CHS, SHS): the Quarterfinal on Day 1 is a walkover, Semifinal 1 is approved and Semifinal 2 waits for approval on Day 3, the Battle for Third and the Final are on Day 5. Volleyball (Men): double elimination of 5 teams (seeds SHS, BC, CHS, CEAT, CEAS), 9 matches from Day 2 to Day 5; the Winners Quarterfinal and both Winners Semifinals are approved, and the script has the losers champion win the Grand Final, so the Grand Final Reset is played. Chess (Men): round robin of 5 teams (seeds CEAS, SHS, CEAT, BC, CHS), 10 matches in 5 rounds from Day 2 to Day 4, 7 approved, with two draws. None of the three has a typed final ranking: the system builds it when the last match is approved (D152). Since SEMS-78 Chess (Men) has one place per college, Volleyball (Women) has sets (3 a match, 5 in the final) and Basketball (Women) has 4 quarters, highest total, with Overtime; their seeded matches carry period scores. Pickleball and Debate are unchanged (D200, OI-285) Since SEMS-81 (D230) Basketball (Men) and (Women), Volleyball (Men) and (Women) and Soccer are double elimination brackets of 5 teams and Chess (Men) stays a round robin: 55 generated rounds. A Grand Final Reset is played only when the losers champion wins the Grand Final (Basketball (Women) and Volleyball (Men)); the other three leave the reset unscheduled. Each match result carries period scores that add up to its score: quarters with Overtime for basketball, sets of 25 (15 in a fifth set) for volleyball, halves for soccer |
| Days 0 to 2 | 20 final rankings approved and released, and every round of those days approved: the tournament elimination days, the Debate rounds, Hiyas Closed-Door Interview and Talent Show (judged, tabulated, approved). Covers a forfeit reported and confirmed, a rejection and resubmission, a COA correction, a reopen approved (Barrio Fiesta, Corrected tag) and a reopen discarded, a volunteer edit inside the window, a photo waiver, a COA note, two judged final rounds scored, locked and tabulated, two locked events (Alotanay locks its two rounds too), and a standings tie decided by COA after Tekken 8 Since SEMS-71 the four pre-pageant segments of each pageant are approved instead of the two Hiyas rounds; the crown waits for the other six segments |
| Today | Futsal (Men) approved and released after its Semifinals, Battle for Third and Championship; Futsal (Women), Labay Tunga and Luksong Tinik approved and waiting for release; Campus Patrol under review with a live claim; Tanghal Tula and Dramatic Skit submitted; 8 round results submitted (the Basketball Semifinals, the Volleyball, Softball and Soccer Elimination Day 2, the Badminton Elimination); Sabayang Pagbigkas with two of three judges locked; Ballroom Dancing in Covered Area 2 with no judge score yet, to show the judge score sheet empty |
| Days 4 and 5 | Scheduled with their rounds and no results: the Badminton Championship tomorrow, the Hiyas Coronation Night rounds, Chess rounds 1 to 5, the quiz rounds Since SEMS-71 the six pageant-night segments of each pageant; `sems:demo:advance` plays them, the system submits each crown and COA approves it |
| Category deduction and WOW (SEMS-79) | One pending SSG report of 50 points on the Socio-Cultural total of the team of the Departmental Parade, and the addition "WOW: 16 to 20 hearts" of 500 points for every team, with no place (D209) |
| TVP coverage (SEMS-81) | Six publication staff by `demo.tvp1`: Demo Writer One to Three, Demo Photojournalist One and Two, and Demo Writer Four deactivated. Every Day 3 round gets a writer and a photojournalist except every fourth, which shows on Needs coverage. The first two official rounds of today are Posted (with a link) and Pubmat created; the rest stay Pending (D230) |
| Privacy notice | A demo placeholder, only when the notice is empty |

Results, as counted by `DemoIntramuralsSeederTest` in SEMS-70 (2026-11-30): 226 result versions (179 approved, 4 locked, 1 under review, 37 submitted, 1 rejected, 3 superseded, 1 discarded), with 158 approved and 35 submitted round results. In SEMS-67 (2026-11-28) they were 235 (183 approved, 42 submitted), 202 of them round results (162 approved, 40 submitted), because every game is now its own round with its own result. The Days and Today rows above name the scenario; their round counts are from before SEMS-67. The published versions, snapshots, seeding time and notification jobs were not re-counted in SEMS-67 (before: 21 published versions, 4 public snapshots, one for each of Days 0 to 2 and one for today, about 30 seconds and 447 jobs). Round results are never published and never change the standings (D12, D28).

`sems:demo:advance` moves one step per run: it approves the result under review, opens the oldest submitted result, finishes a judged round in progress, plays the next round or final ranking in schedule order, and at the end locks every event.

`php artisan db:seed --class=DemoDeliberationSeeder` gets the demo ready for the final deliberation (D79): it seeds the demo edition when there is none, then advances it until every scored event is locked, so COA can start the final deliberation. It keeps the same guards and changes nothing outside `local` and `testing`.

To see the event live, run `php artisan queue:work` (notifications), `php artisan reverb:start` (realtime) and `php artisan schedule:work` (releases and claim expiry), then repeat `php artisan sems:demo:advance` during the demo. The seeding queues its notifications after commit, so the first worker run delivers them all at once. The PWAs need `npm run build:pwa` first. Demo accounts must change their password at first sign-in, and judges of an event whose last session or round ended more than six hours ago cannot sign in (D42, D138), even with a fresh PIN. The PIN card says when sign-in ends. Demo PINs are shown once at seeding: SSG resets a PIN in the judging setup of an event that has not ended yet, or the owner approves a fresh seed (pending queue item 7).

The generated passwords and PINs are printed once and never stored in clear text. To clean up, run `php artisan sems:demo:purge --force`. The demo edition itself stays, closed, because its audit rows keep it (D26, D50), so the seeder runs again only on a fresh local database. Starting fresh (`migrate:fresh --seed`) is destructive and needs the owner's approval.

## Stress run

The stress suite (`tests/Stress`, D61, D114) runs only against the local Herd site `https://scoring-and-event-monitoring-system.test` on the local demo edition. Never run it in CI or against a host: it signs in, writes a result, and its first run downloads k6 without a checksum. What each file covers is in [20-testing.md](20-testing.md#query-budgets-and-stress-runs).

1. `php artisan optimize:clear`, then `php artisan migrate:fresh --seed` and `php artisan db:seed --class=DemoIntramuralsSeeder`. The seeder prints the demo passwords and judge PINs once. Keep them out of the repo and out of chat.
2. Sign in once in the volunteer app as a demo volunteer (for example `demo.vol1`) and change the password. Demo volunteers must change it before any read (`403 password-change-required`).
3. Pick a judge of an event that is still open (for example `DMO-TLM-J1`, Talumpati). A judge of a past event is refused at sign-in.
4. In PowerShell set `$env:SEMS_STRESS_VOLUNTEER`, `$env:SEMS_STRESS_VOLUNTEER_PASSWORD`, `$env:SEMS_STRESS_JUDGE` and `$env:SEMS_STRESS_JUDGE_PIN`, run `php artisan view:cache` (a cold view cache makes a few public requests fail on Windows, see [20-testing.md](20-testing.md#query-budgets-and-stress-runs)), run `vendor/bin/pest tests/Stress`, then `Remove-Item Env:SEMS_STRESS_*`. Without the variables the signed-in tests are skipped.
5. Each storm uses up one result scope. When none is left the storm test fails with a message to reseed. Restore the local data afterwards with `composer reset`, or the `migrate:fresh --seed` and demo seed of step 1.

Each run prints one markdown row per path: path, clients, run length, requests, rate, success, then avg, med, p90 and p95 in ms. Paste the rows under a new dated benchmark in [20-testing.md](20-testing.md#benchmark-2026-11-25). The test passes on zero failed requests, never on a time. The two refused reads show 0.0 % success with every request answered 403, which is expected. Herd on Windows serves a single `/up` in 0.5 to 1.1 s, so the times measure the local Herd workers, not SEMS or the host.

## Overall scoring method

Each edition ranks departments by "Accumulated points" (the default) or "Percentage-based" (D51). SSG sets it on the SSG panel page "Overall scoring" (Edition group). The formula and its defaults are ASSUMED (A17 to A20) until SSG and COA confirm them (OI-99).

| Situation | What happens |
|---|---|
| SSG saves a method or weights | The official and projected standings on the staff pages are recomputed at once. One `edition.updated` audit row records before and after |
| The public page and TV mode | After a method, weight or tie-break save they change only at the next `sems:release-due` run that publishes a result. Such a save does not rewrite the snapshot, and running `sems:release-due` by hand with nothing due does not apply it. A department or category save is different (next row) |
| A changed tie-break list | Same: staff standings recompute at once, the public order moves at the next release run that publishes a result (OI-102) |
| SSG saves a department or renames a category | The staff standings are recomputed at once, and the public page and TV mode are republished at once once the active real edition has a released result (identity only, a new snapshot version, released numbers unchanged, no release notification) (D52). If the file write fails, the next `sems:release-due` run repairs it. If SSG sees "The public ranking was released while saving. Nothing was saved, try again.", they save again |
| After the first approved final ranking of the edition | The method and weights are locked. The page shows "Locked" and has no save button, and a forced save is refused (403) and audited as `auth.denied`. Nothing in the system unlocks it (OI-100) |
| Percentage mode and a new scored event | The event needs a category that carries a weight, or the save is refused (422). A weighted category cannot be deleted |

Set the method and weights before COA approves the first result, ideally before the rehearsal, so the rehearsal shows the standings the event will use (R20). A rehearsal edition starts as Accumulated and copies nothing from another edition.

## Scoring out of the weight

Since SEMS-79 (D201, D202) SSG may set a judged event so each criterion is scored from 0 up to its weight, as on the paper sheets where Technique is scored out of 40. The results are the same as on a 0 to 100 scale.

| Step | Action |
|---|---|
| 1 | In the organizer panel open the event's **Judging setup** before any judge scores. Turn on **Score out of the weight**. Maximum hides; the stored maximum becomes 100 |
| 2 | Set the **Score increment** (0.5 allows 8.5, not 8.3) and the criteria. The weights total 100 and each must be a multiple of the increment, else "Technique weight 33.33 is not a multiple of the score increment 0.5." Save. The list reads "0 to each weight, increment 0.5" |
| 3 | Judges see "Out of 40" on each sheet column and "Technique (out of 40)" on each field. A score above it is refused in the app and on the server ("The highest score for Technique is 40.") |
| 4 | COA paper tally entry shows "Technique (out of 40)" and caps the field. The progress pages total each sheet out of 100 |

Once a judge has saved a score the toggle freezes with the scale. Judges on an old app build should reload: the server still refuses any score above the criterion maximum.

## Final deliberation

COA counts guideline deductions per team and event once every scored event is locked (D79 to D86). Since SEMS-72 every deduction starts as an SSG deduction report with photos, and COA approves or rejects it under **Deduction reports**, before or during the deliberation (D167 to D169). Only a `tabulator` account can run it. Places never change, only totals.

| Step | Action |
|---|---|
| 1 | Lock every scored event. The Final deliberation widget on the COA dashboard names the first event that is not locked ("Chess is not locked. Lock every scored event first.") |
| 2 | Choose **Start final deliberation** on the widget or the consolidation board. It can run only once per edition |
| 3 | Open **Deduction reports** (the board header shows the pending count). For each Pending report read the note and photos, then **Approve** (it is deducted now; the deductions of one team in one event cannot exceed its points there) or **Reject** with a reason SSG will see. Reports approved before the start were deducted at Start; one that no longer fitted is back in Pending with the reason. A wrong approval is undone with **Return to pending** (say why). A category total report ("CEAS in Socio-Cultural total") is reviewed the same way; its deductions cannot exceed the team's points in that category |
| 4 | Check the Projected tab, which shows each cell as "1st, 10.0, less 2.5 = 7.5". Official and the public page do not change yet |
| 5 | Choose **Finalize deliberation**, read the list of deductions, type a note of at least 20 characters (who agreed and how) and choose **Finalize and lock**. Finalize is refused while an event is unlocked, a team's deductions exceed its points or a deduction report is still pending, and it cannot be undone. Use the **Apply deductions** and **Apply additions** toggles on the board to compare the tally without them; the preview is never saved |
| 6 | SSG closes the edition ([Closing the edition](#closing-the-edition)). The final snapshot carries the adjusted totals. Until then the public page shows them only from the next release run that publishes a result (D85, OI-187) |

With no deduction recorded, Finalize keeps every total as it is. A deliberation that was never started does not block the close.

File a deduction against a category total (SSG, since SEMS-79, D204 to D207). Use it when the guideline takes points from a team's category total and not from one event, for example a late delegation for the Socio-Cultural events of a day:

| Step | Action |
|---|---|
| 1 | In the organizer panel open **Deduction reports** and choose **File a deduction report** |
| 2 | Under **Take the points from** choose **Category total**, then the category (Socio-Cultural). Only teams entered in a scored event of the category are offered. There is no round and no kind: it is fixed points |
| 3 | Type the points (for example 50), the guideline article, what happened and the time, add 1 to 3 photos and save. COA gets "Deduction report for CEAS in Socio-Cultural total: 50.0 points, ..." |
| 4 | COA reviews it like any report. Approved in the deliberation, it comes off the team's Socio-Cultural points and total at once. It can never exceed the team's points in that category ("At most N more points can be deducted."). Event places, medals and lines do not change |
| 5 | The staff standings breakdown shows it under **Category deductions** by day. The public page shows only the lower total, after Finalize, counted on the day of the infraction |

COA cannot record a category deduction straight from the board: it always comes from an SSG report (OI-289).

## Additions

COA encodes the special awards and daily rankings SSG decides, on the **Additions** page of the tabulator panel (D87 to D96). Only a `tabulator` account can record or remove one. An addition adds to the team total and the overall order only, never to an event, a category, a place or a medal. Additions are recorded while the edition is active and until COA finalizes the final deliberation, which freezes them. They count in the Official and Projected standings at once, and on the public page from the next release run, as totals only (OI-190). SEMS never presets the points: COA types what SSG decided.

Record a special award (for example Best Debater):

| Step | Action |
|---|---|
| 1 | Open **Additions** and choose **Record addition** |
| 2 | Type the title (3 to 100 characters), choose the team, type the points (at most one decimal, up to 10,000.0) and the day it counts in (Manila, inside the edition, not after today) |
| 3 | For an award of an event, choose the event. The team must have a place in that event's official result. Add a place or a note when useful |
| 4 | Choose **Record addition**. It shows in the table, in the Additions row of the consolidation board and in the Additions column of the standings page at once |

Record the end-of-day War on Waste ranking:

| Step | Action |
|---|---|
| 1 | Choose **Record ranking** on the Additions page |
| 2 | Type the title (War on Waste) and the day |
| 3 | Type a place and the points for each team. Teams may share a place and points. Remove the row of a team that gets no points |
| 4 | Choose **Record ranking**. One addition per team is saved in one step. Nothing is saved if any row is refused, and the same title on the same day for the same team is refused (case and spaces do not matter) |

Record WOW points for every team (since SEMS-79, D208):

| Step | Action |
|---|---|
| 1 | Choose **Record ranking** on the Additions page. Every team of the edition is listed |
| 2 | Type the title (for example "WOW: 16 to 20 hearts") and the day |
| 3 | Type the points once in **Same points for every team** (for example 500). The points per row hide. Leave **Place** empty, or type a place where SSG gave one. Remove the row of a team that gets no points |
| 4 | Choose **Record ranking**. Every team gets one addition in one step, or none if any row is refused. The WOW heart bands in [29-reference-data.md](29-reference-data.md) are for reference only; COA types what SSG decided (OI-290) |

A wrong addition cannot be edited. Choose **Remove** on its row, say why (10 to 500 characters), and record it again. The removed row stays on record. No demo additions are seeded (D87). An addition that belongs to an award winner shows its winner and cannot be removed here (see [Awards](#awards)).

## Awards

Since SEMS-69 SSG sets up the one-winner awards of each event, and COA assigns each winner in the final deliberation (D142 to D146). The winner's points go to the team. Since SEMS-77 an award may have up to five places, may belong to the whole edition (Best Float), and a pageant award may be a Best in award built from segments (D189, D190). Pabibo and the Pickleball faculty points stay manual additions above (OI-244).

Create the awards (organizer, before or during the event days):

| Step | Action |
|---|---|
| 1 | In the organizer panel open **Results**, **Awards** and choose **New award** |
| 2 | Choose the event (for example Debate), type the title (Best Debater, 3 to 100 characters) and the points (75, at most one decimal; 0 for a recognition only award such as Best Speaker) and save. Leave the event empty for an award of the whole edition. Each title is used once in the edition: add Ginoo or Binibini to the pageant awards |
| 2a | For a ranked award add **More places** (place 2 to 5 with its points; a lower place never gets more points). For a Best in award of a pageant add **Best in segments** with weights that total 100. Ginoo and Binibini are two pageants, so each gets its own award |
| 3 | An award can be edited or deleted while it has no winner. Once it had a winner, Delete archives it. After Finalize or once the edition is closed nothing changes |

Assign the winners (COA, in the final deliberation):

| Step | Action |
|---|---|
| 1 | Start the final deliberation ([Final deliberation](#final-deliberation)) |
| 2 | On the consolidation board choose **Assign award winner**, choose the award, the place when it has more than one, the team (only the teams placed in that event are offered; every team for a whole-edition award) and type the winner's name. Each place becomes its own addition. SSG has the winner's consent to publish it: it is shown on the public page after release (D143) |
| 3 | A wrong winner is fixed with **Remove award winner** (say why, 10 to 500 characters) and assigned again. Its points are removed with it |
| 4 | **Award winners** lists every award and its winner. Finalize lists them too, with "no winner yet" for any left open, and freezes them |
| 5 | The public page and TV mode show the awardees from the next run that publishes after Finalize, usually the final snapshot when SSG closes the edition (OI-243). The curtain hides them |

## Match scores and bracket settings

Since SEMS-78 SSG sets the Grand Final Reset, the period scores and one place per college on each event (D192, D195, D198), a pickleball event can run as Round robin and final (D193), and COA settles a league tie that blocks its final (D194). Set everything before the bracket is built and before the first result: the reset and the periods lock once the event has a result, and the college rule once the final ranking is approved.

Set the period scores of an event:

| Step | Action |
|---|---|
| 1 | SSG opens the event form, section **Match scores**, and sets **Periods per match** (volleyball 3, basketball 4, pickleball 4; 0 keeps one score per side) |
| 2 | Set **Periods in the final**, used by the Final, the Grand Final and its reset (volleyball 5), the **Period name** (Set, Game, Quarter, Inning or Half) and, when the guideline has one, the **Extra period name** (DreamBreaker, Overtime, Extra inning) |
| 3 | Choose **Who wins the match**: Most periods won for sets and games, Highest total for quarters, halves and innings. Save. The event page shows the settings |
| 4 | Volunteers then enter a score per period. A volunteer on an old app build gets "Enter the score of every set played." and must update the app |

Run a round robin and final (pickleball):

| Step | Action |
|---|---|
| 1 | SSG sets the competition format to **Round robin and final** and builds the bracket on the bracket page. The league is built, then one **Final** with "League rank 1" and "League rank 2" |
| 2 | COA approves the league matches as usual. The Final gets its teams only once every league match is approved |
| 3 | If a tie leaves the finalists open, the Final reads "Waiting for the league tie". COA decides as the guideline or the event officials say, then on the bracket page chooses **Settle league tie**, picks Final, side 1 and Final, side 2 and types the reason (for example "Coin toss by both captains"). It is audited |
| 4 | The Final is played and approved. The system submits the final ranking: the winner 1, the loser 2, the rest in league order. COA approves it once |

Turn off the Grand Final Reset (debate):

| Step | Action |
|---|---|
| 1 | Before building the bracket, SSG turns off **Grand Final Reset** on the event form (double elimination only). The debate guideline gives no twice-to-beat advantage in the championship round |
| 2 | Build the bracket. It has no reset, and the Grand Final decides first and second. If the bracket was already built, rebuild it before the first result |

One place per college (chess):

| Step | Action |
|---|---|
| 1 | Enter each college's players as entries with labels, for example CEAT (A) and CEAT (B). Sides read "CEAT (A)" everywhere |
| 2 | SSG turns on **One place per college** before the final ranking is approved. Only each college's best entry keeps its place and points; the colleges below move up. The approved ranking stays as played |

## Hiyas pageant and clinchers

Since SEMS-77 a pageant segment may be judged or not judged (D183), SSG may file deductions on a segment (D184, D185), COA may reopen an approved crown to take a late change (D186) and break a crown tie with a tiebreaker round (D187). Only a `tabulator` account enters scores, approves deductions, reopens the crown and opens a tiebreaker. The same COA member may enter a score and approve it (D191).

Enter Hiyas on the Go (a segment that is not judged):

| Step | Action |
|---|---|
| 1 | SSG checks the segment is not judged: **Edit segments** on the pageant shows the **Judged** toggle off (the 2026 template sets Hiyas on the Go so) and the segments table says "Scored by: COA entry". The choice locks once the segment has results or judge scores |
| 2 | COA opens the pageant event page in the tabulator panel, the **Segments** table, and chooses **Enter scores** on the segment |
| 3 | Type every candidate's score from 0 to 100 as the tally sheet shows it (0 for NO SCORE), attach one photo of the tally sheet (JPEG or WebP, up to 1.5 MB) and choose **Submit scores** |
| 4 | The scores go to the review queue like any result. Review and approve them. Sending the same scores again returns the same version |

File and approve a segment deduction:

| Step | Action |
|---|---|
| 1 | SSG files a deduction report and chooses the segment as the event. Choose the **Kind of deduction**: Fixed points (for example talent overtime, OI-275), Points per judge (5 per judge for extra back-up performers, judged segments only) or Percent of the segment score (5 for an absence, 2 for tardy; add up per-day sanctions, 2 days at 2 percent is 4) |
| 2 | Attach the evidence photos and save. Filing never deducts |
| 3 | COA opens **Deduction reports** and approves it. It applies at once and lowers that segment score before the crown; the deliberation does not use it. **Return to pending** removes its effect |
| 4 | If the crown is already approved, approval is refused. Reopen the crown first (below) |

Reopen an approved crown to apply a late change:

| Step | Action |
|---|---|
| 1 | Open the review page of the crown (the pageant's final ranking) and choose **Reopen** with the reason. The reopen is audited |
| 2 | Approve the late segment result or segment deduction. The Pageant monitor shows "Reopened, waiting for COA" and the system rebuilds the reopened crown from the segment scores |
| 3 | Review the rebuilt revision and approve it. A crown typed in the reopen modal is replaced by the rebuilt one |

Run a crown tiebreaker:

| Step | Action |
|---|---|
| 1 | When the crown shows a tie that the guideline breaks, open the Pageant monitor and choose **Open tiebreaker**. The crown must not be approved, or must be reopened |
| 2 | Choose the tie and the segment (the Final Q and A, guideline VII.7). Only one tiebreaker waits at a time; a repeat for the same tie returns the same round |
| 3 | The judges of that segment score only the tied candidates on the same criteria in a new round, "Tiebreaker N". The absent-judge paper tally works the same way |
| 4 | Approve the tiebreaker result. It orders only the tied candidates; every total and every other place stays. If they tie again, open another tiebreaker |

Confirm Best in award places:

| Step | Action |
|---|---|
| 1 | On the Pageant monitor read the award's section: place, points, suggested team and weighted score after deductions. It waits until every linked segment has an approved score. "tied, COA picks" means COA decides that place |
| 2 | In the final deliberation choose **Assign award winner** on the consolidation board, choose the award, the place and the team, one place at a time |

Record a Quiz Bowl clincher (D188, no special screen):

| Step | Action |
|---|---|
| 1 | The volunteer enters each team's total of the 40 questions and the ranks after the sudden-death clincher. Teams level on points may be ranked 2 and 3 |
| 2 | The remarks name the clincher, for example "2nd and 3rd decided by clincher" |
| 3 | COA reviews and approves as usual |

## Hiding the standings for the final reveal

SSG hides the public standings during the final deliberation and reveals them at the closing programme, on the **Public standings** page of the organizer panel, under **Results** (D101 to D107, D141). Releases keep running behind the curtain, so the reveal shows the full current standings at once and Health stays quiet.

| Step | Action |
|---|---|
| 1 | Before the final day: make sure the release with SEMS-56 is deployed and the public page was reloaded on the venue TV (OI-197) |
| 2 | Open **Public standings** and choose **Hide standings** |
| 3 | Choose **Curtain** (only the headline and message) or **Anonymous** (ranks and points with mystery bibs). Type the headline, for example "Results at the closing programme", an optional message such as "Covered Court 1", and, if wanted, a reveal time in Manila time |
| 4 | Choose **Hide standings**. Open the public page and TV mode: within about 45 seconds an open page shows the curtain, and a new visit within 60 seconds. Tell TVP not to post the standings; their release status says "Hidden" |
| 5 | To change the text or the mode, choose **Edit curtain** and save |
| 6 | At the reveal, choose **Reveal now** and confirm, or let the reveal time pass: the next `sems:release-due` run (at most one minute) opens the curtain. Open pages show the full standings within about 45 seconds and play the race-in once |

If the page says "The public ranking was released while saving. Nothing was saved, try again.", save again. Who hid, edited and revealed, and when, is in the audit log (`standings.hidden`, `standings.curtain_updated`, `standings.revealed`). A closed edition can stay hidden until the closing ceremony.

## Day points and the end-of-day curtain

At the end of each event day TVP posts the points each team earned that day (D174 to D176), and the public standings can hide by themselves (D177).

| Step | Action |
|---|---|
| 1 | Once, before the first day: SSG opens **Public standings**, chooses **Schedule the curtain**, turns on "Hide after the last scored event of the day is final", optionally sets "Or hide every day at" (Manila time), the mode, headline, message and the TVP Facebook link (OI-271). The callout reads "End-of-day curtain scheduled" |
| 2 | TVP opens **Day points** under **Results**. The day defaults to today. Wait for the status **Final** ("Final as of ..."). While it says **Provisional**, the open events are listed; ask COA about them |
| 3 | Check "Events without a schedule": such an event counts on no day. SSG adds the round or session time |
| 4 | Choose **Copy for posting**, then **Copy text**, and post. **Export** gives CSV, XLSX or PDF |
| 5 | If scheduled, the curtain drops within a minute of the day turning Final or of the set time. It hides once a day and never covers a curtain SSG raised |
| 6 | Reveal by hand with **Reveal now**, or **Edit curtain** and add a reveal time. The scheduled curtain has no reveal time of its own |

If an event is reopened after posting, its day returns to Provisional; post a correction once it is Final again. The day report and the public race chart can place a result released after midnight on different days (OI-269).

## TV slideshow

SSG runs the venue TV slideshow in the Organizer panel under **Results**, **TV slideshow** (D126). Open the public page with `?tv=1` (or **TV mode** in the navigation) on the TV and choose **Full screen** in the controls, which show when the mouse moves.

| Step | Action |
|---|---|
| 1 | Before the event, check the six built-in slides are in the order you want and turned on. Standings always stays on. **Coming up** (SEMS-80) is added at the end of the order on an existing system; drag it where you want it or turn it off. It lists the next 6 public sessions that have not ended, from the event schedule, and says "Nothing else is scheduled today." when none is left. Fix a wrong time or venue in the event's sessions; the TV picks it up within 5 minutes |
| 2 | Add an advertisement or sponsor graphic with **New image slide**: a PNG, JPEG or WebP of at most 1.5 MB, designed at 1920 by 1080, with alt text that says what it shows. Leave the duration empty for 10 seconds |
| 3 | Drag the rows to change the order, and use the **On** toggle to take a slide off the TV without deleting it |
| 4 | A change reaches the TV within 5 minutes, at the next slide. To see it at once, reload the TV page |
| 5 | A wrong image: turn it off or delete it. Its link stops working at once; a TV that already loaded it drops it within 5 minutes |

"Too many uploads" means more than 10 images in a minute; wait a minute. "The slideshow already has 30 custom slides" means delete one first. Who changed what is in the audit log (`slideshow.updated`).

## Category filter on the public page

SSG decides whether viewers can rank the public standings by category (SEMS-80, D212). It is off by default.

| Step | Action |
|---|---|
| 1 | In the Organizer panel open **Public standings** and choose **Show the category filter**, then confirm. The released standings are published again at once with the category views; no number changes |
| 2 | Check the public page: "All categories" and a button per category with a released result appear above the standings. Each category ranks by its released points after deductions; special awards and daily rankings are left out |
| 3 | To take it away, choose **Hide the category filter**. While the standings curtain is up the filter is hidden anyway |

Staff can rank by one category at any time with the **Category** select on the standings pages of the Organizer, Tabulator and Publication panels. After this version is deployed, let the standings recompute once before showing the filter (the next release that releases a result, a team or category save, or any deduction or addition does it), so stored standings carry the category deductions (OI-295).

SSG reads its audit log in the Organizer panel under **Audit log** (D210): this edition's changes to events, rounds, sessions, results, deduction reports, judging setups, the curtain, standings, slides, teams, categories and venues. Accounts, sign-ins and settings stay with COA and JPG.

## Closing the edition

Closing stops releases for good (PUB-05), so the system refuses to close a real edition while an approved final ranking has not been published (D46).

| Step | Action |
|---|---|
| 1 | In the SSG panel, open Editions and choose Close on the edition's row. The confirmation dialog adds a sentence with the number of approved results that are waiting for release, when there are any |
| 2 | If any wait, do not close. Wait for the release delay, or run `sems:release-due` by hand (INC-01) and check that the Release lag card is green |
| 3 | Choose Close again. A refusal reads "N approved results are waiting for release, close the edition after they are published." (409). While the final deliberation is in progress, any edition, real or rehearsal, is refused with "The final deliberation is in progress, close the edition after COA finalizes it." (409). Ask COA to finalize first |
| 4 | After the close, the next release run stores one final snapshot with the Final badge, and the page keeps it |

A rehearsal edition is not checked for waiting results, but it cannot be closed while its final deliberation is in progress (D83).

## Backup and restore

What exists: the schedule and the JPG Backups page ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)). In production, check the Last backup card before the event: "Not encrypted" means `SEMS_BACKUP_ARCHIVE_PASSWORD` is empty. The JPG page then refuses to start a backup, and the nightly run and the deploy restore point would still write an unencrypted archive (OI-83). What does not exist: a restore command, a restore script, or any rehearsal of one. The steps below are the outline to rehearse on staging (CHK-07). The archive layout belongs to the backup package, so confirm it on the first real restore.

| Step | Action |
|---|---|
| 1 | Stop approvals (COA) and put the site in maintenance with `php artisan down` |
| 2 | Pick the newest good archive on the `backups` disk (`storage/app/private/backups`) or on the off-server disk if one was configured |
| 3 | Unzip it with the archive password held by JPG and SSG |
| 4 | Import the database dump from the archive into an empty MariaDB 10.11 database (production, ADR-47) with the `mysql` client, then point `.env` at it |
| 5 | For a full archive, copy the photo folder back under `storage/app/private` |
| 6 | Run `php artisan migrate --force` if the running release is newer than the dump, then `php artisan up` |
| 7 | Run `sems:release-due` and check the Health page cards. The snapshot file is rebuilt from `published_snapshots` |
| 8 | Tell COA what the restore point was. Anything after it is gone from the database. A device that already received an answer for an item will not send it again, so COA re-enters those results from the paper sheets with the audit reason "late entry from paper" |

The restore point that `deploy.sh` takes before a migration is a database-only archive, so a rollback of a bad migration is steps 1 to 4 and 6 with that archive.

## Deploy and rollback

The scripts are in `deploy/`. Neither has been run against a host, so the first use is on staging, not on event day. The steps they perform are listed in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md). There are no deploys from the code freeze (Nov 27) except fixes that COA and the SSG liaison approve (INF-10).

| Action | Command | Before | After |
|---|---|---|---|
| Deploy a release | `deploy/deploy.sh <unpacked release directory>` with `APP_ROOT` and `SMOKE_URL` set for the host | The release directory has `public/build`, `public/volunteer` and `public/judge`, and `shared/.env` exists. COA is told, because the queue workers and Reverb restart and sockets reconnect | The script prints the previous release path. Write it down. Open the Health page and check the cards, then run the manual smoke test (CHK-01 to CHK-07) that the script does not do |
| Roll back | `deploy/rollback.sh <previous release directory>` | Decide whether the migration of the failed release changed the schema. The script does not restore the database | Probes `/up` and `/api/v1/health`. If the schema changed, restore the restore point from the section above, then check the Health page |

### Test server

The QA test server is redeployed by Jenkins on every merge into `testing` ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md#test-server)). Live updates are off there (OI-194). After the SEMS-55 merge and after any change to the host:

- [ ] The secrets in the `Jenkinsfile` are test-only values, never reused on staging or production (D100, OI-193).
- [ ] The `Jenkinsfile` has `APP_ENV=local`, `APP_DEBUG=false` (D97), `APP_URL=https://test.sems-nddu.site` with no trailing slash, no `ASSET_URL`, `TRUSTED_PROXIES=172.16.0.0/12` and `SESSION_SECURE_COOKIE=true`.
- [ ] The host nginx proxies to port `14004` and sends `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port` and `X-Forwarded-Proto` (OI-195). No Cloudflare is in front. If one is ever added, its SSL/TLS mode is Full or Full (strict), never Flexible.
- [ ] The container runs `optimize` and `filament:optimize` on every boot. On a host without the container, run `php artisan optimize:clear`, then `php artisan optimize` and `php artisan filament:optimize`, and restart PHP-FPM and the queue worker.
- [ ] Open `https://test.sems-nddu.site/admin/login`: the browser console has no Mixed Content error, the Livewire script loads over `https://`, the response has `Strict-Transport-Security`, and each local account signs in.

## Health page

The JPG panel Health page shows nine cards. Each links to the incident that usually explains it.

| Card | Critical when | Go to |
|---|---|---|
| Queue depth | A job has waited over 15 minutes (warning after 5) | INC-09 |
| Failed jobs | At least `health.failed_jobs_threshold` (1) jobs failed | INC-09 |
| Scheduler | No heartbeat for `health.scheduler_stale_minutes` (3) | INC-01 |
| Release lag | An approved result is more than `health.release_lag_minutes` (5) past its release time | INC-01 |
| Last release run | Informational. Shows when the public board was last released (a run that released a result, not a file repair) and when standings were last recomputed | INC-01 |
| Reverb | The port does not answer | INC-08 |
| Last backup | The newest archive is more than three intervals old, a disk is unreachable, or in production the archive has no password ("Not encrypted"). JPG gets a `backup_late` alert. The card shows Warning once the newest archive is older than 1.5 intervals (`LastBackupQuery`) | INC-11, backup section above |
| Disk free | 90 percent used or more (warning at 80). JPG gets a `disk_space_low` alert | INC-11 |
| Versions | Informational. PHP, Laravel and application versions | none |

## Smoke test flows

The same seven flows as [20-testing.md](20-testing.md).

| ID | Flow |
|---|---|
| CHK-01 | A volunteer submits offline, reconnects, and the result appears once |
| CHK-02 | COA approves, the release delay passes, and the public page updates |
| CHK-03 | COA corrects a score, and the audit shows before and after |
| CHK-04 | A judge scores two events and cannot see other judges |
| CHK-05 | SSG resets a judge PIN and the old token fails |
| CHK-06 | The scheduler is stopped for 5 minutes, the page does not leak, and it recovers |
| CHK-07 | Restore from backup on staging |

## SEMS-82 operations (2026-12-05)

### Deploy steps

See [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) "SEMS-82 deployment steps" for VAPID, mail, HTTPS, the queue worker and the extensions.

### Audit log triggers and grants

1. Before `php artisan migrate --force` on MySQL or MariaDB with binary logging: `SET GLOBAL log_bin_trust_function_creators = 1;` as a privileged user, or run the migration as a user with SUPER (OI-316).
2. After it: `REVOKE UPDATE, DELETE ON <database>.audit_log FROM '<app user>'@'<host>';` then `FLUSH PRIVILEGES;`. If the app user holds the grant at database level, grant table by table instead, leaving UPDATE and DELETE off `audit_log`.
3. Check: `SHOW TRIGGERS LIKE 'audit_log';` lists the update and delete triggers. An `UPDATE audit_log ...` fails with "audit_log is append only".

### Reference events and rehearsal copy

- `php artisan db:seed` also runs `ReferenceEventsSeeder`: it adds the reference events to the active real edition only when that edition has no events and an active organizer account exists; otherwise it does nothing (OI-306). It never seeds results.
- To rehearse on the real setup, create a rehearsal edition from the Editions page and choose to copy the real edition (D249). It copies the setup, never results, creates `rehearsal.e<edition>.vNN` volunteer accounts and new judge PINs, and shows the credentials once. Print or save them then.

### Help desk during the simulation and the event

| Step | Who | What |
|---|---|---|
| 1 | JPG on duty | Keep the admin panel **Help desk** open. A new ticket also arrives as a `help_ticket.opened` notice in the bell |
| 2 | Staff (SSG, COA, TVP) | **Help desk**, **Need help?**: a short subject and what happened, with the event and round |
| 3 | JPG | Reply in the ticket. The requester gets `help_ticket.answered`. A ticket holds one reply, so put everything in it (OI-312) |
| 4 | JPG | Close the ticket when solved. Urgent problems still go by phone or in person; the ticket is the record |

### Maintenance banner

In the admin panel **System settings**, set `maintenance.banner_text` and turn on `flags.maintenance_banner`. Panels show it at once; the PWAs on their next start (OI-314); the public pages on the next load. Turn it off after the work.

## SEMS-74 operations (2026-12-10)

### First production seed

Run once on an empty production database, after `php artisan migrate --force`:

1. Put `SEMS_SUPERADMIN_PASSWORD` in `.env`. Never paste it into a ticket, a chat or a log.
2. Run `php artisan db:seed --class=ProductionSeeder --force --no-interaction`. It seeds the super admin `ehibe@ehibe.com`, the branding, the five teams, the four categories and the venues, and no edition, event or other account (D261).
3. Sign in as the super admin and create the edition.

Without the password the seeder stops and writes nothing. Running it again changes nothing: the super admin keeps the password, and teams or categories that already exist are left as the organizers edited them. The Docker image runs it by itself on its first boot when `APP_ENV` is `production`.

### PDF uploads up to 256 MB

Nginx allows 260 MB only on the Livewire upload path (`deploy/nginx/sems.conf`, `deploy/docker/nginx.conf`). The Docker image sets the PHP limits. On the bare-metal host set them in the PHP-FPM ini (OI-321), then reload FPM:

```ini
upload_max_filesize = 256M
post_max_size = 260M
max_input_time = 300
max_execution_time = 300
```

Behind the Cloudflare proxy a body over 100 MB is refused before it reaches the server (OI-327). Uploads need a signed-in session and allow 10 a minute.

### Merging SEMS-74

`deploy/docker/nginx.conf` and `deploy/nginx/sems.conf` conflict with `main`; keep both sides' changes. Drop `main`'s commit `513545b1` (it adds `production` to `LocalAccountsSeeder::ENVIRONMENTS`), because `ProductionSeeder` replaces it (OI-330).

## Incidents

| ID | Incident | First action | Then | Fallback if unresolved |
|---|---|---|---|---|
| INC-01 | The board is not updating | Check the Scheduler and Release lag cards. Run `sems:release-due` by hand as the web user | Check cron (`schedule:run` and `sems:health:check`), then restart the queue workers (`php artisan queue:restart`) | Post results manually (the TVP feed is unaffected) |
| INC-02 | A volunteer cannot submit | Check the outbox state on the device and press Sync now | Move to the paper kit. COA enters the result later | FB-3 for that venue |
| INC-03 | A judge is locked out | SSG resets the PIN in the judging setup, or JPG resets the PIN or unlocks the account on the Judge reset tools page. A reset revokes the judge's tokens for that event and lifts the lockout, so the new PIN works at once (D121). The Status badge on both tables shows the failed attempts and the lock within 5 seconds (D123) | Issue a new token by logging in again with the new PIN. If the PIN card says sign-in has ended, or the app says "Your sign-in window for this event has closed", the event's window is over (D42, D122) and no reset helps | COA enters the scores from the paper tally (with its photo) |
| INC-04 | A wrong result was published | COA reopens and corrects it | SSG announces the correction. The page shows the **Corrected** tag | None |
| INC-05 | The server is down | Switch to the fallback VPS if prepared | Paper-only if there is no network | FB-3 |
| INC-06 | Data looks suspect | Stop approvals | Restore to the last good backup and replay from the outboxes. Note: restore step 8 says a device that already got an answer for an item will not send it again, so only items still unsent replay from an outbox, and the rest come from the paper sheets. Which reading holds is OI-142 | FB-2 if the data cannot be trusted |
| INC-07 | PHP-FPM or the database (MariaDB) is down | The page still serves the cached shell and the last snapshot (D27). Confirm with a browser | Restart PHP-FPM, then MariaDB. Volunteers and judges keep queueing in their outboxes and sync when the API returns. Check `failed_jobs` after | FB-3 for COA tabulation if the outage lasts |
| INC-08 | Reverb is down | Panels fall back to database notification polling. Volunteers fall back to status polling every 60 seconds | Restart Reverb through supervisor | None needed for correctness |
| INC-09 | The queue is backed up or jobs are failing | Open the Failed jobs page in the JPG panel and retry. Each retry is audited | Check workers under supervisor (`sudo supervisorctl status`) and disk space | Run the release by hand for INC-01 |
| INC-10 | A phone is lost or a token is leaked | JPG or COA deactivates the volunteer account or resets the password on Volunteer accounts in the tabulator panel (D63), which revokes the tokens. The next sync fails with 401 | The volunteer signs in on another device. Unsent items stay on the lost phone and are re-entered from the paper sheet | None |
| INC-11 | The disk is nearly full (JPG gets a `disk_space_low` alert) | Rotate logs. Remove old backups only after a copy exists off the server. Until an off-server destination is configured the archives in `storage/app/private/backups` are the only copies | Check the photo directory growth (`storage/app/private`) | None |
| INC-12 | A security incident is suspected | Revoke tokens, rotate secrets, take the site offline if needed | Follow the breach response in [18-privacy.md](18-privacy.md) | FB-3 |

## Declaring a fallback

1. The incident lead names the level (FB-1, FB-2 or FB-3, see [22-risks-and-contingencies.md](22-risks-and-contingencies.md)) and the time.
2. The COA desk and the SSG liaison are told first. The SSG liaison tells the volunteers and judges.
3. Anything entered on paper during the fallback is entered into the system by the COA desk afterwards, with the audit reason "late entry from paper".
4. The incident lead writes the cause and the times down for the after-action notes.

## Paper kit

Printed score sheets, pens, event lists, the department list, an offline copy of the standings spreadsheet, a printed standings tally sheet, and the phone numbers for COA, SSG and JPG.

The tally sheet and the spreadsheet follow the edition's overall scoring method (D51), so COA can compute either by hand. The spreadsheet formulas are the Fallback B formula tab in [22-risks-and-contingencies.md](22-risks-and-contingencies.md#fallback-b-formula-tab).

| Method | By hand |
|---|---|
| Accumulated points | Add each department's verified points over every counted event. Highest total first |
| Percentage-based | For each category, find the leader's points (the highest of any department in that category). Each department's contribution = weight x its points / leader's points, rounded half up to 0.01. A category with no result, or whose leader has 0 points, gives 0 to everyone. Overall score = the sum of the contributions. Highest first |

Then apply the edition's tie-break list in order, as printed on the sheet. Print the category weights on the tally sheet. Check the hand result against EX-H in [09-scoring-rules.md](09-scoring-rules.md) during training (weights 25 each: CEAS 50.00, BC 43.75, CEAT 40.00, SHS 33.75, CHS 0.00).

Sample score sheet:

| Field | Content |
|---|---|
| Header | Edition, event, venue, date, session |
| Table | Rank 1 to 5, department, remarks |
| Forfeit box | Department, time, reason |
| Signatures | Volunteer, venue head |
| COA stamp | Received at, verified by |
