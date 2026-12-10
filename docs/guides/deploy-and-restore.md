# Deploy and restore

For the JPG members who deploy SEMS and restore it after a failure. Written as steps to rehearse on staging before anyone relies on them.

**Nothing on this page has run on a real server yet.** The scripts in `deploy/` were written from the docs. The host is not known, so the paths, the domain and the PHP version below are placeholders until NDDU IT answers. Rehearse every section on staging and note what differs.

## What runs on the server

```mermaid
flowchart LR
    U["Browsers and phones"] -->|"HTTPS"| N["nginx"]
    N -->|"PHP requests"| P["PHP-FPM: Laravel"]
    N -->|"cached files"| F["standings.json and built assets"]
    N -->|"websocket proxy"| R["Reverb on 127.0.0.1:8080"]
    P -->|"reads and writes"| M["MariaDB 10.11"]
    Q["2 queue workers"] -->|"jobs"| M
    S["supervisor"] -->|"keeps alive"| Q
    S -->|"keeps alive"| R
    C["cron"] -->|"every minute: schedule:run"| P
    C -->|"every 5 minutes: health check"| P
```

Releases live under `/var/www/sems`. `current` points to the running release, and `shared` holds `.env` and `storage`, which every release links to.

## Deploy a release

Before you start, the release must contain the built frontends: `public/build`, `public/volunteer` and `public/judge` (`npm run build` and `npm run build:pwa`). Tell COA, because the workers and Reverb restart and live updates reconnect.

1. Unpack the release next to the others.
2. Run `APP_ROOT=/var/www/sems SMOKE_URL=https://<host> deploy/deploy.sh <release folder>`. The script stops at the first error. It:
   1. checks that the release and `shared/.env` exist,
   2. links `.env` and `storage`,
   3. installs the PHP packages without the dev tools,
   4. removes the tests from the release,
   5. takes a database restore point from the running release,
   6. runs the migrations,
   7. caches the configuration,
   8. switches `current` to the new release in one step,
   9. restarts the queue workers and Reverb,
   10. checks `/up`, `/api/v1/health` and `/`.
3. **Write down the previous release path** the script prints.
4. Open the JPG **System health** page and check every card.
5. Run the manual smoke test from the [event-day checklist](event-day-checklist.md).

## Once, for the 2026-12-05 release

1. Install the PHP extensions `curl`, `mbstring`, `openssl` and `gmp` or `bcmath`.
2. In `shared/.env` set `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` and `VAPID_SUBJECT` (generate the keys once, see the runbook) and a real `MAIL_MAILER`. The site must be on HTTPS.
3. Before the deploy, on MySQL or MariaDB with binary logging, set `log_bin_trust_function_creators=1`, because the migrations add triggers to the audit log.
4. After the deploy, revoke UPDATE and DELETE on `audit_log` from the app's database user.
5. Make sure the queue workers run. Backups already hold the uploaded documents.

## Once, for the SEMS-74 release

1. On an empty production database, put `SEMS_SUPERADMIN_PASSWORD` in `shared/.env` and run `php artisan db:seed --class=ProductionSeeder --force --no-interaction` once. It seeds the super admin, the branding, the teams, the categories and the venues, nothing else. Running it again changes nothing.
2. Set the PHP-FPM upload limits for 256 MB PDFs and reload PHP-FPM: `upload_max_filesize=256M`, `post_max_size=260M`, `max_input_time=300`, `max_execution_time=300` (OI-321).
3. The new `deploy/nginx/sems.conf` allows 260 MB only on the Livewire upload path. Copy it to the host and reload nginx.
4. Behind the Cloudflare proxy keep PDFs under 100 MB (OI-327).

## Roll back

1. Decide whether the failed release changed the database. The rollback script does not touch the database.
2. Run `deploy/rollback.sh <previous release folder>`. It switches `current` back, restarts the workers and Reverb, and checks `/up` and `/api/v1/health`.
3. If the database changed, restore the restore point (below, steps 1 to 4 and 6).
4. Check the **System health** page.

## Restore from a backup

There is no restore command. These are the manual steps.

1. COA stops approving. Run `php artisan down`.
2. Pick the newest good archive in `storage/app/private/backups`, or on the off-server copy once one exists.
3. Unzip it with the archive password that JPG and SSG hold.
4. Import the database dump into an empty MariaDB 10.11 database with the `mysql` client, and point `.env` at it. Production runs MariaDB 10.11 (ADR-47). Your laptop may run MySQL 8.4.
5. For a full archive, copy the photos back under `storage/app/private`.
6. Run `php artisan migrate --force` if the release is newer than the dump, then `php artisan up`.
7. Run `php artisan sems:release-due` and check the **System health** cards. The public standings file is rebuilt.
8. Tell COA the time of the restore point. Results sent after it are re-entered from the paper sheets with the reason "late entry from paper".

Write down how long the restore took. Nobody knows yet, and the event-day recovery target depends on it.

## The QA test server

Jenkins builds and runs `https://test.sems-nddu.site` in one Docker container whenever `testing` changes. Nobody deploys it by hand. Check it after the first deploy and after any change to Jenkins or the host nginx:

- [ ] The secrets in the `Jenkinsfile` are test-only values, never reused on staging or production (D100, OI-193). Move them into Jenkins credentials and rotate them (OI-323).
- [ ] The `Jenkinsfile` has `APP_ENV=local`, `APP_DEBUG=false` (D97), `APP_URL=https://test.sems-nddu.site` with no trailing slash, no `ASSET_URL`, `TRUSTED_PROXIES=172.16.0.0/12` and `SESSION_SECURE_COOKIE=true`, `SESSION_EXPIRE_ON_CLOSE=true` (D125).
- [ ] The host nginx proxies to port `14004` and sends `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port` and `X-Forwarded-Proto` (OI-195). No Cloudflare is in front. If one is ever added, its SSL/TLS mode is Full or Full (strict), never Flexible.
- [ ] The container runs `optimize` and `filament:optimize` on every boot. On a host without the container, run `php artisan optimize:clear`, then `php artisan optimize` and `php artisan filament:optimize`, and restart PHP-FPM and the queue worker.
- [ ] Open `https://test.sems-nddu.site/admin/login`: the browser console has no Mixed Content error, the Livewire script loads over `https://`, the response has `Strict-Transport-Security`, and each local account signs in.

## Before the first real deploy

- [ ] The host answers the checklist in [19 Infrastructure and deployment](../19-infrastructure-and-deployment.md), or a fallback VPS is ready.
- [ ] `SEMS_BACKUP_ARCHIVE_PASSWORD` is set. Without it the nightly backup is written unencrypted.
- [ ] An off-server backup destination is chosen.
- [ ] HTTPS works with a real certificate.
- [ ] The public page keeps showing with PHP-FPM stopped.
- [ ] One restore was done on staging and timed.
- [ ] The load test passed.

Commands run on the server as the web user: `sudo -u www-data php artisan ...`.

Sources: [19-infrastructure-and-deployment.md](../19-infrastructure-and-deployment.md) (INF rules, deploy steps), [23-runbook.md](../23-runbook.md) (backup and restore, deploy and rollback), `deploy/`, OI-35, OI-36, OI-42, OI-70, OI-79, OI-83, A13. SEMS-82: D246, D247, D251, 19-infrastructure-and-deployment.md "SEMS-82 deployment steps", 23-runbook.md "SEMS-82 operations".
