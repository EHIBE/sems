# 19 Infrastructure and deployment

| Field | Value |
|---|---|
| Topic | Server sizing, hosting options, processes, backups, environments, deployment and cost |
| Answers | What server is the minimum. What breaks first. What to ask NDDU IT. Which processes run. How backups and restores work. How a release is deployed and rolled back. What it costs |
| Owns IDs | Rules `INF-01` to `INF-10` |
| Decisions | D19, D20, D29, D223, ADR-05, ADR-21 (superseded), ADR-22, ADR-27, ADR-47 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [06-tech-stack.md](06-tech-stack.md), [14-public-ranking.md](14-public-ranking.md), [17-security.md](17-security.md), [23-runbook.md](23-runbook.md) |
| Status | SEMS-82 (2026-12-05): VAPID keys, mailer, HTTPS, queue worker, PHP extensions, the trigger privilege and the `audit_log` grants (section "SEMS-82 deployment steps"). Matches `deploy/` as of 2026-11-01, with `location = /schedule` added on 2026-11-12 (SEMS-45, D64). The Jenkins test server and `TRUSTED_PROXIES` added on 2026-11-19 (SEMS-55, D97 to D100). The Telegram keys, egress and webhook added on 2026-11-25 (SEMS-60, D119). The production database corrected to MariaDB 10.11 on 2026-12-04 (SEMS-81, D223, ADR-47). **Nothing has run on a host**, the host is unknown (OI-35) and every capacity figure is an estimate. History in [30-change-log.md](30-change-log.md) section L |

## Hosting decision

The target is a **university server** with a **VPS fallback** (D20, ADR-22). Laravel Cloud is not the target. The university provides the domain and TLS when possible (OI-26). If the host cannot give PHP 8.4 or 8.5, long-lived processes, or the websocket route, the fallback VPS is used. The load test in [Load test plan](#load-test-plan) replaces these estimates with measurements before the event.

## Rules

| ID | Rule |
|---|---|
| INF-01 | One server, one deploy. The only daemons are nginx, PHP-FPM, MariaDB 10.11 (ADR-47), supervisor (which runs the queue workers and Reverb), the queue workers, Reverb and cron. Anything else needs approval |
| INF-02 | Public traffic does not reach PHP while the cached shell and the snapshot file are valid |
| INF-03 | Queue, cache and sessions use the `database` driver until the load test shows a need for Valkey or Redis (ADR-05) |
| INF-04 | The open-file limit for Reverb is raised and checked in spike S5 |
| INF-05 | Database backups run every 15 minutes on event days and nightly before them, off the server and encrypted. A restore is rehearsed. As built: nightly `backup:run` is scheduled, the 15-minute database backup is gated by the setting `flags.backup.frequent` (off by default), the archive is encrypted when `SEMS_BACKUP_ARCHIVE_PASSWORD` is set (an empty value in production is flagged and refused where the application starts the run, OI-83), and the only destination that exists without more work is a folder on the same server. See [Backups and restore](#backups-and-restore) |
| INF-06 | Secrets live only in the server `.env` and are rotated after the event. The Jenkins test server is the exception: its secrets are literals in the `Jenkinsfile` (D100, OI-193) |
| INF-07 | A database restore point is taken before every migration on a deploy. `deploy.sh` runs `backup:run --only-db --disable-notifications --isolated` from the currently live release before it migrates, so the very first deploy has none |
| INF-08 | The release artefact excludes dev dependencies and every `Tests` folder under `app/`. `deploy.sh` runs `composer install --no-dev` and then removes the feature and panel test folders |
| INF-09 | Production sets `APP_DEBUG=false`. The session cookie is Secure by default when `APP_ENV` is `production` (`config/session.php`), and `SESSION_SECURE_COOKIE=true` in the server `.env` says it outright. The session cookie ends when the browser closes (`SESSION_EXPIRE_ON_CLOSE=true`, D125) |
| INF-10 | No deploys from the code freeze (Nov 27) except fixes approved by COA and the SSG liaison |

## Workload model

| Input | Assumed value | Basis |
|---|---|---|
| Staff panel users online at peak | 30 | JPG 3, SSG 12, COA 5, TVP 10 (assumption) |
| Volunteers online at peak | 60 | Roughly one per active venue and a few floaters (assumption) |
| Judges online at peak | 30 | A few events judged at once (assumption) |
| Reverb sockets (staff, volunteers and judges) | 120 | Sum of 30 staff, 60 volunteers and 30 judges, with margin for second devices |
| Public viewers at peak | 1,500 | Assumption. The real number is unknown (OI-37) |
| Public snapshot size | About 20 KB uncompressed, about 5 KB gzip | Upper bound, sized for 50 recent results. The snapshot carries 20 ([14-public-ranking.md](14-public-ranking.md)) |
| Public polling interval | 30 s baseline. 15 s as the stress case | D29 |
| Result submissions at peak | 2 per minute | A burst of about 10 events finishing within 5 minutes. The earlier basis "10 events across an hour" would be 0.17 per minute and did not match the number. The number is an assumption and the load test replaces it |
| Judge score entries at peak | 15 per minute | 30 judges, one entry every 2 minutes |
| Panel requests per active staff user | 1 per 5 seconds | Filament and Livewire chatter |

## Derived load

| Metric | Arithmetic (30 s baseline) | Result | Stress (15 s) |
|---|---|---|---|
| Public requests per second | 1,500 viewers / 30 s | 50 req/s | 100 req/s |
| Public bandwidth, worst case with no 304s | 50 req/s x 5 KB gzip | About 0.25 MB/s, about 2 Mbps | About 0.5 MB/s, about 4 Mbps |
| Public bandwidth without gzip | 50 req/s x 20 KB | About 1 MB/s, about 8 Mbps | About 2 MB/s, about 16 Mbps |
| Public PHP load | Static file and cached shell from nginx | 0 PHP requests while the files are cached | same |
| Panel and API requests per second | (30 + 60 + 30) / 5 s | 24 req/s | same |
| Busy PHP workers | 24 req/s x 0.15 s average | About 3.6 workers | same |
| Database writes | (2 + 15) per minute plus audit rows | Under 1 write per second | same |
| Reverb messages | Each result event goes to 120 sockets | Under 5 messages per second | same |

The public page has the most requests and costs the least to serve. The expensive part is the Filament pages, and 24 req/s is modest for the 8 to 12 workers in the server specs.

## Memory budget

| Component | Estimate |
|---|---|
| OS and agents | 400 MB |
| nginx | 50 MB |
| PHP-FPM, 12 workers at about 60 MB | 720 MB |
| MariaDB 10.11 with a small buffer pool (ADR-47) | 512 MB |
| Reverb process | 150 MB |
| Queue worker and scheduler | 150 MB |
| Cache (database driver, no daemon) | 0 MB |
| Headroom for spikes | About 1 GB |
| **Total** | About 3 GB |

## Server specs

| Tier | vCPU | RAM | Disk | Bandwidth | Notes |
|---|---|---|---|---|---|
| **Absolute minimum** | 2 | 4 GB | 40 GB SSD | 10 Mbps up | Works for the model above with 8 PHP workers and a small database. No margin. Not for a stage day with an unknown crowd |
| **Recommended** | 4 | 8 GB | 80 GB SSD | 50 Mbps up | Matches the common 4 GB to 8 GB cloud sizes and leaves headroom for backups and deploys |
| **Comfortable** | 4 | 16 GB | 160 GB SSD | 100 Mbps up | Allows Valkey, a bigger buffer pool and a second queue worker |

A 2 GB machine is not recommended. It may survive with swap, but swapping during the event is a failure mode.

Software needs: PHP 8.4 or 8.5 with extensions (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` for photo re-encoding, `exif` for photo orientation when present, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` for the backup archive, `pcntl` for Reverb), MariaDB 10.11 LTS (ADR-47, D223; the app SQL also runs on MySQL 8.4), nginx, supervisor or systemd for the queue worker and Reverb, cron for the scheduler, outbound HTTPS for Telegram, push and the password breach check ([17-security.md](17-security.md)), and the `mysqldump` client for backups (`DB_DUMP_BINARY_PATH` names its folder when it is not on the PATH).

## Processes

| Process | Run by | Notes |
|---|---|---|
| nginx | systemd | TLS, static files, page cache, WebSocket proxy, rate-limit zones (`deploy/nginx/sems.conf`) |
| PHP-FPM | systemd | `pm.max_children` sized to RAM. The nginx file names the socket `/run/php/php8.5-fpm.sock`, which must be changed if the host runs 8.4 |
| Queue worker x2 | supervisor, program `sems-queue` with `numprocs=2` | `queue:work database --sleep=1 --tries=3 --backoff=5 --max-time=3600`, stops after 3600 s so it picks up new code, `stopwaitsecs=3600`. Restarted on deploy |
| Reverb | supervisor, program `sems-reverb` | `reverb:start --host=127.0.0.1 --port=8080`, behind nginx at `/app`. The command is `/bin/sh -c "ulimit -n 10000 && exec php ... reverb:start ..."`, because `minfds` is an option of the supervisord section and a program section does not take it. The hard limit of the OS still has to allow 10,000 (spike S5) |
| Scheduler | cron, every minute | `schedule:run`, which runs the entries below |
| Health check | cron, every 5 minutes | `sems:health:check`, outside the scheduler on purpose, so a stopped scheduler is still noticed |

Telegram adds no process (INF-01, D119). The queue workers send the alerts and answer the updates. Telegram calls the webhook through nginx, and the Telegram console commands are run by hand after a deploy, not scheduled ([23-runbook.md](23-runbook.md#telegram-bot)).

The cron file is `deploy/cron/sems` (user `www-data`, for `/etc/cron.d`). The supervisor file is `deploy/supervisor/sems.conf`. Both assume the layout `/var/www/sems/{current,shared}`.

### Scheduler entries

Defined in `routes/console.php`. Times are in the application timezone, which is UTC (DM-02), except the two backup entries, which set the timezone to `sems.display_timezone` (Asia/Manila) so that they run at night on campus. `tests/Feature/Shared/ScheduleTest.php` holds that.

| Command | When | Purpose |
|---|---|---|
| `sems:release-due` | every minute, without overlap | Reveal hidden standings whose reveal time has passed (SEMS-56, D102), then publish due final rankings and rewrite the snapshot file ([14-public-ranking.md](14-public-ranking.md)) |
| `sems:verification:expire-claims` | every minute, without overlap | Send results whose COA claim expired back to the queue |
| `sems:verification:check-queue-age` | every 5 minutes, without overlap | Raise the queue age alert to SSG and COA |
| `sems:idempotency:prune` | daily, without overlap | Delete idempotency keys older than 7 days |
| `sems:health:heartbeat` | every minute | Record that the scheduler ticked, for the Scheduler health card |
| `sems:health:backup-frequent` | every 15 minutes, without overlap | Queue a database-only backup when `flags.backup.frequent` is on |
| `backup:run --isolated` | daily at 02:00 Manila, without overlap | Full backup (database and `storage/app/private`, which holds the TV slide images under `slides/` on the `local` disk, D128). `--isolated` makes it take the package's command lock, so it does not run beside a backup that JPG started or that the deploy script took |
| `backup:clean` | daily at 02:30 Manila, without overlap | Apply the retention rules |

## nginx responsibilities

| Concern | Requirement | In `deploy/nginx/sems.conf` |
|---|---|---|
| TLS and HSTS | HTTPS only | Port 80 redirects to 443. TLS 1.2 and 1.3. `Strict-Transport-Security: max-age=15552000`. Certificate paths `/etc/ssl/sems/*.pem` are placeholders. Behind a proxy that ends TLS (the test server), Laravel adds HSTS only when the request comes from an address in `TRUSTED_PROXIES` with `X-Forwarded-Proto: https` (D98) |
| Unknown host names | Only the event's host reaches the application | Two catch-all `default_server` blocks come first: port 80 answers `444` (closes the connection) and port 443 refuses the TLS handshake (`ssl_reject_handshake on`) for any other host name. The host name `sems.example.edu.ph` is a placeholder (OI-26) |
| Snapshot | Serve `/board/standings.json` from disk with `Cache-Control: public, max-age=15, stale-while-revalidate=60` and an ETag | An `alias` to `shared/storage/app/board/standings.json`, `etag on`, the header above, zone `sems_public` (30 r/s, burst 60). A missing file falls to PHP |
| Page shell | Cache `/` and `/schedule` and serve them stale when PHP-FPM or MySQL errors (D27). Prove it with spike S5 | `fastcgi_cache sems_shell`, `fastcgi_cache_valid 200 60s`, `fastcgi_cache_use_stale error timeout invalid_header updating http_500 http_502 http_503 http_504`, lock and background update, and an `X-Cache-Status` header. A request that carries an Inertia header (`X-Inertia` or an `X-Inertia-Partial-*` header) bypasses the cache and is not stored (`fastcgi_cache_bypass` and `fastcgi_no_cache`), so a JSON visit never fills the slot that a browser navigation reads. `HTTP_HOST` is passed as the normalised `$host`, not the client's header. The `Cache-Control: max-age=15` that the application sends is expected to take precedence over the 60 s value in nginx, which S5 should confirm |
| Static builds | `/volunteer` and `/judge` PWA builds and hashed assets with a one-year cache | `assets/` is `immutable` for one year. The worker, its registration script, the Workbox files and the manifest are `no-cache`. Other paths fall back to the app's `index.html`. Since SEMS-15 the Inertia build under `/build/assets/` is `immutable` for one year, and the root favicons, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `theme-init.js` and `/images/brand/` are cached for 7 days (CL-111) |
| WebSocket | Proxy `/app` to Reverb over WSS | `location /app` with the upgrade headers to `127.0.0.1:8080`, `proxy_read_timeout 120s` |
| Headers | Security headers set here and in Laravel middleware ([17-security.md](17-security.md)) | `server_tokens off`, and `nosniff`, `Referrer-Policy` and HSTS at server level. nginx serves the PWA shells and the snapshot file itself, so Laravel's `SecurityHeaders` never runs for them. Every location that sets its own `add_header` repeats HSTS and `Referrer-Policy`, because a location's `add_header` replaces the server-level ones. The `/volunteer` and `/judge` shell location also sends `X-Frame-Options: DENY`, `Permissions-Policy` and a `Content-Security-Policy-Report-Only` policy. The headers of the public page, the panels and the API (CSP, frame and permissions) come from `SecurityHeaders` in Laravel (`Content-Security-Policy-Report-Only` while `sems.security.csp_report_only` is true). As built `config/sems.php` hard-codes `csp_report_only => true` with no environment key, so enforcing the CSP is a code change and a deploy, not an `.env` edit. Neither the Laravel policy nor the nginx shell policy has a `report-uri` or `report-to`, so violations show only in a browser console (OI-113) |
| Rate limits | Zones for the API and the public snapshot | `sems_api` 10 r/s burst 40 on `/api/`, `sems_login` 5 r/min burst 5 on the two login routes, `sems_public` on `/`, `/schedule` and the snapshot |
| Compression | gzip on JSON, HTML, JS, CSS | gzip level 5 for JSON, the manifest, CSS, JS and SVG. HTML is covered by the nginx default |
| Upload size | Photos are at most 1.5 MB. PDF documents are at most 256 MB (D262), streamed from the temporary file | `client_max_body_size 6m` server-wide. Only the Livewire upload path (`location ~ ^/livewire(-[^/]+)?/upload-file$`) allows `260m` with `client_body_timeout 300s` and `fastcgi_read_timeout 300s`. PHP needs `upload_max_filesize=256M`, `post_max_size=260M`, `max_input_time=300` and `max_execution_time=300`: set in the Docker image, and by hand in the host FPM ini (OI-321) |

## Health and monitoring

Built in TB-11 (`app/Features/Health`). Nothing is sent to an outside monitor.

| Surface | What it does |
|---|---|
| `GET /api/v1/health` | Public, minimal. `{ "status": "ok" }` with 200 when the database answers `select 1` and the cache returns what was written under a key unique to the request (`HealthCacheKeys::serviceProbe`), otherwise `{ "status": "degraded" }` with 503. No versions or secrets. The deploy script and an uptime monitor can poll it. `GET /up` is Laravel's own liveness route |
| JPG panel, Health page | Nine cards: queue depth (warning after 5 minutes of waiting, critical after 15), failed jobs (critical at the `health.failed_jobs_threshold` setting), scheduler (critical after `health.scheduler_stale_minutes` without a heartbeat), release lag (critical past `health.release_lag_minutes`), last release run (the time of the last run that released a result, not of a file repair), Reverb reachability (a TCP probe of the loopback address, reused for 30 s), last backup (Critical when the newest archive is more than three intervals old, a disk is unreachable, or in production the archive has no password: "Not encrypted"), disk free (warning at 80 percent used, critical at 90, for the application and storage paths), and the PHP, Laravel and application versions |
| JPG panel, Backups and Failed jobs pages | Start a backup, and list and retry failed jobs. Both write an audit row |
| JPG panel, Notification log | The delivery log ([13-notifications.md](13-notifications.md)) |
| `sems:health:check` | Every 5 minutes from cron. Raises a `health.alert` to the JPG channel and bell for a critical release lag, failed jobs, a stale scheduler, a late or unencrypted backup (`backup_late`, from the Critical state of the Last backup card) or low disk space (`disk_space_low`, from the Critical state of the Disk free card), at most once every 30 minutes per kind |

## What breaks first

| Order | Bottleneck | Symptom | Mitigation |
|---|---|---|---|
| 1 | Open file limit on Reverb | New sockets refused above the limit | Raise `ulimit -n` and the service limit. Checked in spike S5 |
| 2 | PHP-FPM workers | Panel pages slow | Raise `pm.max_children` within RAM |
| 3 | Database connections | Errors under many workers | Keep workers under the connection limit |
| 4 | Upload bandwidth | Public page slow on a shared campus link | File cache, gzip, 304s, a longer public poll interval |
| 5 | Scheduler stops | The board freezes | Alert on last run time (built: the heartbeat card and the `scheduler_stale` alert) |
| 6 | Disk full | Writes fail | Log rotation, alerts at 80 percent |

## Load test plan

| Item | Plan |
|---|---|
| Tool | k6 2.3.0 (verified on npm and GitHub releases in the PRD research). Planned, not installed |
| Scenarios | (a) 1,500 virtual users polling `standings.json` at 30 s, and again at 15 s as the stress case. (b) 120 websocket clients. (c) 60 volunteers submitting results and 30 judges submitting scores. (d) A COA approval storm of 20 approvals in a minute |
| Pass criteria | Public p95 under 300 ms. API p95 under 800 ms across all endpoints in the mixed scenario, including photo upload (the 300 ms in NFR-PERF-002 applies to result submission without the photo). Error rate under 1 percent. Release to public in under 120 seconds after the scheduled time (D29) |
| When | Phase 3 on staging, before the Nov 27 freeze (a freeze exit in [21-delivery-plan.md](21-delivery-plan.md)), and again on the real host in Phase 5 |
| Output | A results table here. Update the server specs with measured numbers |

## University IT checklist and fallback VPS

Questions for NDDU IT (OI-35, OI-36):

| # | Question | Needed answer |
|---|---|---|
| 1 | Is a VM or shared hosting offered | VM with root or sudo |
| 2 | vCPU, RAM, disk and bandwidth available | Meets the server specs above |
| 3 | PHP version available | 8.4 or 8.5 |
| 4 | Is MariaDB 10.11 LTS provided | Yes. The owner confirmed the server runs it (D223, ADR-47) |
| 5 | Can we run long-lived processes (queue, Reverb) | Yes |
| 6 | Can we open a websocket port or proxy `/app` through nginx | Yes |
| 7 | Can nginx page caching be configured | Yes |
| 8 | Cron access | Yes |
| 9 | Domain and TLS | A subdomain such as the event site, with a TLS certificate |
| 10 | Outbound HTTPS to Telegram (`api.telegram.org`, used since SEMS-60), push services and `api.pwnedpasswords.com` | Allowed |
| 11 | Campus network upload and Wi-Fi capacity at the venues | Stated |
| 12 | Backup and snapshot policy | Stated |
| 13 | Who is on call during the event | A named contact |
| 14 | Is data stored on campus required by policy | Yes or no |

Fallback VPS (verified 2026-10-07 in the PRD research):

| Provider | Plan | vCPU | RAM | Disk | Price | Source status |
|---|---|---|---|---|---|---|
| DigitalOcean Basic | 4 GiB | 2 | 4 GiB | 80 GiB | $24 per month | Verified on the pricing page |
| DigitalOcean Basic | 8 GiB | 4 | 8 GiB | 160 GiB | $48 per month | Verified on the pricing page |
| DigitalOcean Basic | 2 GiB | 1 | 2 GiB | 50 GiB | $12 per month | Verified, below the minimum, not recommended |
| Hetzner CPX | CPX22 (EU), CPX32 (EU) | 2, 4 | 4 GB, 8 GB | 80 GB, 160 GB | Not verified, the page did not display prices | Check before use. The EU location adds latency for the Philippines |

DigitalOcean lists Singapore among its data centres (the pricing page does not state per-region price differences). Per-second billing applies from 2026-01-01, so a one-month event costs less than the monthly figure if the droplet is destroyed after.

## Backups and restore

| Item | Rule | As built |
|---|---|---|
| Tool | `spatie/laravel-backup` 10.3.3 | Installed. `config/backup.php`, backup name `sems` |
| Content | The database and the photos (NFR-BACK-003) | The database connection of `DB_CONNECTION` (a `mysqldump` dump) and the folder `storage/app/private`, which holds the photos. The folders `storage/app/private/backups` and `storage/app/backup-temp` are excluded. The snapshot file under `storage/app/board` is not included, and it is rebuilt from `published_snapshots` |
| Frequency | Nightly before the event. Every 15 minutes on event days (database only) | `backup:run --isolated` daily at 02:00 Manila (18:00 UTC the day before). `sems:health:backup-frequent` every 15 minutes queues `RunBackupJob` (`--only-db`) only while `flags.backup.frequent` is on. One backup job may be queued at a time (a 15-minute marker), the job runs at most 600 s with one try, and `DB_QUEUE_RETRY_AFTER` (660 s, in `.env.example` and as the default in `config/queue.php`) keeps the queue from handing it to a second worker. The job calls `backup:run --isolated=75`: exit code 75 means another backup holds the command lock, which is logged as a warning, releases the marker and is not a failure. That lock expires after Laravel's default of 1 hour, so a run that is killed hard can block backups for up to an hour (OI-84) |
| Manual | JPG can start a backup | The JPG panel Backups page starts a full or a database-only backup through `TriggerBackupAction`, with an audit row |
| Destination | Off-server (campus storage or object storage) | The disk `backups`, a local folder at `storage/app/private/backups` **on the same server**. A second, off-server disk is added when `SEMS_BACKUP_OFFSITE_DISK` names a disk that exists in `config/filesystems.php`. The only extra disk defined there is `s3`, and no Flysystem adapter package (S3 or SFTP) is installed, so no off-server destination works yet |
| Encryption | Encrypted archive. The key is held by JPG and SSG | `SEMS_BACKUP_ARCHIVE_PASSWORD` sets the archive password with the package's default encryption. An empty value writes an unencrypted archive. In production with an empty value the Last backup card is Critical ("Not encrypted") and `TriggerBackupAction`, `RunBackupJob` and `RunFrequentBackupAction` refuse to run (`BackupArchiveData`). The nightly `backup:run` of the scheduler and the restore point of `deploy.sh` do not go through them and still write an unencrypted archive in that case (OI-83) |
| Retention | Of backups and photos is OI-25 | Backups: keep all for 7 days, then one per day to 16 days, one per week to 8 weeks, one per month to 4 months, one per year to 2 years, and delete the oldest above 5,000 MB (`backup:clean`). Photos have no retention job. The numbers are package settings that nobody has approved as the retention policy |
| Monitoring | An alert when a backup is late | The Health page card "Last backup" compares the newest archive on each destination with the expected interval (a day, or 15 minutes when the flag is on) and shows Warning or Critical. A Critical card raises a `backup_late` alert to JPG through `sems:health:check`, at most once every 30 minutes. The package's own notifications are switched off (`notifications` is empty), so no email or chat message is sent |
| Restore test | A full restore on staging in Phase 3 and again before the freeze, with the time recorded | **Never done.** No restore command or script exists in the repository. See [23-runbook.md](23-runbook.md) |
| Targets | RPO 15 minutes and RTO 30 minutes on event days (proposal, OI-42) | Not measured |

## Environments and deployment

| Environment | Purpose |
|---|---|
| Local | Development. PHP 8.5 (Herd), Node 22, MySQL 8.4 (a container or a local install), while production runs MariaDB 10.11, so SQL stays portable to both (D223, `MariaDbSyntaxTest`). Tests run on SQLite in memory |
| Staging | Mirror of production, used for the Rehearsal edition and the load tests |
| Production | Event use |
| Test (Jenkins) | QA at `https://test.sems-nddu.site`. One Docker container (nginx, PHP-FPM, supervisor) built and run by the `Jenkinsfile` on the merge into `testing`, behind the host nginx that ends TLS. See [Test server](#test-server) |

Local drift: `.env.example` uses `mysql` since TB-11, so the sqlite default is gone. The dev PATH had MySQL 8.0.46 and the shell Node 25.9.0 when TB-2 looked, and neither was re-checked. These are tracked in the [drift list](27-open-items.md#repository-drift).

`deploy/deploy.sh <unpacked release directory>` does the following, in this order. It stops at the first failing step (`set -euo pipefail`). `APP_ROOT` (default `/var/www/sems`) and `SMOKE_URL` (default `https://sems.example.edu.ph`, a placeholder for OI-26) can be overridden.

| Step | Detail |
|---|---|
| 0 | Build the frontends outside the script: `npm run build` for the Inertia app and `npm run build:pwa` for the two PWAs, then unpack the tagged release with `public/build`, `public/volunteer` and `public/judge` in it. **CI does not package or publish this artefact yet**: `.github/workflows/tests.yml` runs `composer setup`, which does build the three folders inside the CI workspace, and then `composer ci:check`, and nothing uploads the result. Its second job, `mysql`, runs the migrations and the suite on MySQL 8.4 |
| 1 | Check that the release has `artisan`, that `shared/.env` exists, and that the three build folders exist |
| 2 | Link `shared/.env` and `shared/storage` into the release |
| 3 | `composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist` |
| 4 | Remove every `Tests` folder under `app/` |
| 5 | If a `current` release exists, take a database restore point with `backup:run --only-db --disable-notifications --isolated` from it |
| 6 | `php artisan migrate --force` |
| 7 | `php artisan optimize` and `php artisan filament:optimize` |
| 8 | Switch `current` to the new release with an atomic symlink rename |
| 9 | `php artisan queue:restart`, then `sudo supervisorctl restart "sems-queue:*" sems-reverb` |
| 10 | Smoke checks with `curl --fail`: `/up`, `/api/v1/health` and `/` |
| 11 | Print the previous release path, which is the argument of the rollback script |

`deploy/rollback.sh <previous release directory>` switches `current` back, restarts the workers and Reverb, and probes `/up` and `/api/v1/health`. **It does not restore the database.** The restore point taken in step 5 is restored by hand ([23-runbook.md](23-runbook.md)), and the script says so when it ends. Both scripts are executable in git and have never been run. There are no deploys from the freeze (Nov 27) except fixes approved by COA and the SSG liaison. The starter `composer.json` runs `filament:upgrade` after autoload dump and `boost:update` after update. Production installs use `--no-dev`, and `composer install --no-dev` was not run with these hooks in TB-11, so confirm they do not need dev packages when the first deploy is built. The seven critical flows ([20-testing.md](20-testing.md)) are still a manual smoke test that the script does not perform.

### Test server

The `testing` branch carries `Jenkinsfile`, `Dockerfile`, `.dockerignore`, `.Dockerfile.check` and `deploy/docker/` (`entrypoint.sh`, `nginx.conf`, `supervisor.conf`). Jenkins builds the image, keeps the `sems-data` volume, runs the container and waits for `/api/v1/health` inside it. The entrypoint links storage into the volume, runs `migrate --force`, seeds once per fresh volume (the `.seeded` marker; `ProductionSeeder` when `APP_ENV` is `production`, D261), then `optimize` and `filament:optimize` on every boot, so the cached config always holds the values of that run. Supervisor runs PHP-FPM, nginx, one `queue:work database` worker and `schedule:work`.

The host nginx ends TLS and proxies plain HTTP to the container, which Jenkins publishes on port `14004`, as the DevOps engineer set it up. The container sees the Docker bridge gateway as the client, so `TRUSTED_PROXIES=172.16.0.0/12` lets Laravel read the forwarded scheme, host, port and client address (D98, OI-196). `APP_URL` is `https://` without a trailing slash, so URLs are `https` even without the forwarded headers (D99).

| Key | Value | Source |
|---|---|---|
| `IMAGE_REPO`, `CONTAINER`, `VOLUME`, `DATA_DIR` | `sems`, `sems`, `sems-data`, `/data` | Literal |
| `HOST_PORT` | `14004` | Literal |
| `APP_NAME`, `APP_LOCALE` | `Scoring and Event Monitoring System`, `en` | Literal |
| `APP_ENV`, `APP_DEBUG` | `local`, `false` | Literal (D97) |
| `APP_KEY` | | Literal, a test-only value (D100) |
| `APP_URL` | `https://test.sems-nddu.site` | Literal. No `ASSET_URL` |
| `TRUSTED_PROXIES` | `172.16.0.0/12` | Literal (D98) |
| `LOG_CHANNEL`, `LOG_LEVEL` | `stack`, `info` | Literal |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_FOREIGN_KEYS` | `mysql`, `host.docker.internal`, `3306`, `sems-db-testing`, `laravel`, `true` | Literal. MariaDB 10.11 runs on the host (OI-298); the `mysql` driver connects to it |
| `DB_PASSWORD` | | Literal, a test-only value (D100) |
| `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`, `SESSION_EXPIRE_ON_CLOSE` | `database`, `true`, `true` | Literal |
| `CACHE_STORE`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK` | `database`, `database`, `local` | Literal |
| `BROADCAST_CONNECTION`, `MAIL_MAILER` | `log`, `log` | Literal. Live updates are off (OI-194) |
| `SEMS_LOCAL_ACCOUNTS_PASSWORD`, `SEMS_SUPERADMIN_PASSWORD` | | Literals, test-only values (D100) |
| `SEMS_SEED_ON_FIRST_BOOT` | `true` | Literal |
| `TELEGRAM_AUTHORIZED_USERS` | `artoria_910` | Literal, not a secret (D120) |
| `TELEGRAM_BOT_USERNAME` | `SEMSDevBot` | Literal. The test bot, never the production bot |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET` | | Literals, test-only values (D100). Once the test server sets its webhook, `sems:telegram:poll` with the same bot stops working on laptops |
| `BUILD_NUMBER` | The Jenkins build | Derived, tags the image |

The secrets are literals in the `Jenkinsfile`, as the DevOps engineer set it up (D100). Anyone who can read the repository can read them, so they are test-only values and are never reused elsewhere (OI-193). The `sh` blocks are single-quoted and nothing echoes the environment. The post-deployment checklist is in [23-runbook.md](23-runbook.md#test-server).

## Configuration keys

Placeholders only. Values are never committed, and `env()` is read only inside `config/` files. The upper rows are in `.env.example` today. The lower rows are planned and not added.

| Area | Keys | Status |
|---|---|---|
| Reverb (MVP) | `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`, and the `VITE_REVERB_*` copies | In `.env.example`. The id, key and secret are empty placeholders. Local values are `localhost`, `8080` and `http`. Production uses the site host, 443 and `https` behind nginx |
| Queue | `QUEUE_CONNECTION=database`, `DB_QUEUE_RETRY_AFTER=660` | In `.env.example`. 660 is also the default in `config/queue.php`, so a server `.env` without the key still keeps a 600 s backup job from being retried |
| Backups | `SEMS_BACKUP_OFFSITE_DISK`, `SEMS_BACKUP_ARCHIVE_PASSWORD`, `SEMS_BACKUP_NOTIFY_TO`, `DB_DUMP_BINARY_PATH` | In `.env.example`, empty. `SEMS_BACKUP_NOTIFY_TO` is read by `config/backup.php` and no notification currently uses it |
| Problem types | `SEMS_PROBLEM_BASE_URL` | In `.env.example`, a placeholder URL (OI-26) |
| Database | `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | In `.env.example` |
| Proxies | `TRUSTED_PROXIES` | In `.env.example`, empty, which trusts nobody. A comma list of addresses or CIDRs read by `config/trustedproxy.php`. Set it to the reverse proxy's address when a proxy in front of PHP ends TLS (D98). The bare-metal `deploy/nginx/sems.conf` ends TLS itself and needs none |
| Session | `SESSION_SECURE_COOKIE=true` in production, `SESSION_EXPIRE_ON_CLOSE=true` everywhere (D125), `APP_DEBUG=false` | `.env.example` carries the local values (`false` for the cookie flag, `true` for expire on close, `true` for debug). `config/session.php` defaults expire on close to `true`. `config/session.php` defaults the cookie to Secure when `APP_ENV` is `production`. Production sets both (INF-09) |
| Telegram (SEMS-60, D119, D120) | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`, `TELEGRAM_AUTHORIZED_USERS`, read by `config/services.php` (`services.telegram.token`, `username`, `webhook_secret`, `authorized_users`) | In `.env.example`, empty. Set them in the server `.env` only and rotate the token after the event (INF-06). The webhook needs `APP_URL` on public HTTPS (Telegram allows ports 443, 80, 88 and 8443). The group chat ids are settings, not keys (D117) |
| Web push (SEMS-82, D247) | `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`, read by `config/services.php` (`services.webpush.*`) | In `.env.example`, empty. Empty keys skip push; the rest of the chain still runs |
| Error tracking | Sentry DSN | Planned, not added |
| Off-server backup | The keys of the chosen disk (for `s3`: `AWS_*`) and its Flysystem adapter package | Not added. The `s3` disk in `config/filesystems.php` reads `AWS_*` values that `.env.example` does not list |

## SEMS-82 deployment steps (2026-12-05)

New environment keys: `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` (empty in `.env.example`). `MAIL_MAILER` now matters (default `log`).

| Step | What | Why |
|---|---|---|
| 1 | PHP extensions `curl`, `mbstring`, `openssl`, and `gmp` or `bcmath` | Needed by `minishlink/web-push` (D247) |
| 2 | Generate VAPID keys once: `php -r "require 'vendor/autoload.php'; print_r(Minishlink\WebPush\VAPID::createVapidKeys());"` and set `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` and `VAPID_SUBJECT` (`mailto:` an admin address or the site URL). Keep the private key secret; changing the keys drops every subscription. Without keys push is skipped | `config/services.php` reads them |
| 3 | `MAIL_MAILER` to a real mailer (for example `smtp` with `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`). With `log` or `array` the email fallback is skipped | D246 |
| 4 | HTTPS on the site. Browsers allow push and service workers only over HTTPS | D247 |
| 5 | The queue worker runs (`php artisan queue:work` under the process manager). Notices, push and email go through the queue | D246 |
| 6 | On MySQL or MariaDB with binary logging, set `log_bin_trust_function_creators=1` (or migrate as a user with SUPER) before `php artisan migrate --force`, which adds the `audit_log` triggers | D251, OI-316 |
| 7 | After migrating, revoke the app user's UPDATE and DELETE on `audit_log` (runbook) | D251 |
| 8 | Backups already include `storage/app/private`, where documents live under `documents/` (`config/backup.php`). Restore that folder with the database | D241 |

## Cost estimate

| Item | Low | Recommended | Notes |
|---|---|---|---|
| University hosting | 0 | 0 | If NDDU provides a VM |
| Fallback VPS (4 GiB, DigitalOcean) | $24 per month | $48 per month (8 GiB) | Verified prices, billing per second since 2026-01-01 |
| Domain | Depends on the registrar | | Not researched. A university subdomain is preferred |
| Telegram bot | 0 | 0 | Free. Paid broadcasts are never used (SEMS-60) |
| Web push | 0 | 0 | No fee for the standard protocol |
| Sentry | Free tier terms not verified | | Check before use |
| Off-site backup storage | Campus storage or small object storage | | Price not researched |
| Printing paper kit and cheat sheets | Local print cost | | Not estimated |
| Developer time | Student volunteer | | Not costed |

Software licences: all stack packages in [06-tech-stack.md](06-tech-stack.md) are open source or free for this use. Filament 5 core is free. Paid Filament plugins and Livewire add-ons are not used. Filament's licence terms were not re-checked, so confirm if distribution changes.
