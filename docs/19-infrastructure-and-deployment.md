# 19 Infrastructure and deployment

| Field | Value |
|---|---|
| Topic | Server sizing, hosting options, processes, backups, environments, deployment and cost |
| Answers | What server is the minimum. What breaks first. What to ask NDDU IT. Which processes run. How backups and restores work. How a release is deployed and rolled back. What it costs |
| Owns IDs | Rules `INF-01` to `INF-10` |
| Decisions | D19, D20, D29, ADR-05, ADR-21, ADR-22, ADR-27 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [06-tech-stack.md](06-tech-stack.md), [14-public-ranking.md](14-public-ranking.md), [17-security.md](17-security.md), [23-runbook.md](23-runbook.md) |
| Status | Rewritten in TB-2, 2026-10-09. The host is unknown (OI-35). Every figure below is an estimate from a stated workload model and has not been measured |

## Hosting decision

The target is a **university server** with a **VPS fallback** (D20, ADR-22). Laravel Cloud is not the target. The university provides the domain and TLS when possible (OI-26). If the host cannot give PHP 8.4 or 8.5, long-lived processes, or the websocket route, the fallback VPS is used. The load test in [Load test plan](#load-test-plan) replaces these estimates with measurements before the event.

## Rules

| ID | Rule |
|---|---|
| INF-01 | One server, one deploy. The only daemons are nginx, PHP-FPM, MySQL, the queue workers, Reverb and cron. Anything else needs approval |
| INF-02 | Public traffic does not reach PHP while the cached shell and the snapshot file are valid |
| INF-03 | Queue, cache and sessions use the `database` driver until the load test shows a need for Valkey or Redis (ADR-05) |
| INF-04 | The open-file limit for Reverb is raised and checked in spike S5 |
| INF-05 | Database backups run every 15 minutes on event days and nightly before them, off the server and encrypted. A restore is rehearsed |
| INF-06 | Secrets live only in the server `.env` and are rotated after the event |
| INF-07 | A database restore point is taken before every migration on a deploy |
| INF-08 | The release artefact excludes dev dependencies and `app/Features/*/Tests` |
| INF-09 | Production sets `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true` |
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
| MySQL 8.4 with a small buffer pool | 512 MB |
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

Software needs: PHP 8.4 or 8.5 with extensions (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `pcntl` for Reverb), MySQL 8.4 LTS, nginx, supervisor or systemd for the queue worker and Reverb, cron for the scheduler, outbound HTTPS for Telegram, push and the password breach check ([17-security.md](17-security.md)), and the `mysqldump` client for backups.

## Processes

| Process | Run by | Notes |
|---|---|---|
| nginx | systemd | TLS, static files, page cache, WebSocket proxy, rate-limit zones |
| PHP-FPM | systemd | `pm.max_children` sized to RAM |
| Queue worker x2 | supervisor | `database` driver. Restarted on deploy |
| Reverb | supervisor | Port 8080 behind nginx at `/app`. Open-file limit raised |
| Scheduler | cron, every minute | `schedule:run`, which runs `uss:release-due`, the SLA check and the nightly checks |

## nginx responsibilities

| Concern | Requirement |
|---|---|
| TLS and HSTS | HTTPS only |
| Snapshot | Serve `/board/standings.json` from disk with `Cache-Control: public, max-age=15, stale-while-revalidate=60` and an ETag |
| Page shell | Cache `/` and serve it stale when PHP-FPM or MySQL errors (D27). Prove it with spike S5 |
| Static builds | `/volunteer` and `/judge` PWA builds and hashed assets with a one-year cache |
| WebSocket | Proxy `/app` to Reverb over WSS |
| Headers | Security headers set here and in Laravel middleware ([17-security.md](17-security.md)) |
| Rate limits | Zones for the API and the public snapshot |
| Compression | gzip on JSON, HTML, JS, CSS |

## What breaks first

| Order | Bottleneck | Symptom | Mitigation |
|---|---|---|---|
| 1 | Open file limit on Reverb | New sockets refused above the limit | Raise `ulimit -n` and the service limit. Checked in spike S5 |
| 2 | PHP-FPM workers | Panel pages slow | Raise `pm.max_children` within RAM |
| 3 | Database connections | Errors under many workers | Keep workers under the connection limit |
| 4 | Upload bandwidth | Public page slow on a shared campus link | File cache, gzip, 304s, a longer public poll interval |
| 5 | Scheduler stops | The board freezes | Alert on last run time |
| 6 | Disk full | Writes fail | Log rotation, alerts at 80 percent |

## Load test plan

| Item | Plan |
|---|---|
| Tool | k6 2.3.0 (verified on npm and GitHub releases in the PRD research). Planned, not installed |
| Scenarios | (a) 1,500 virtual users polling `standings.json` at 30 s, and again at 15 s as the stress case. (b) 120 websocket clients. (c) 60 volunteers submitting results and 30 judges submitting scores. (d) A COA approval storm of 20 approvals in a minute |
| Pass criteria | Public p95 under 300 ms. API p95 under 800 ms across all endpoints in the mixed scenario, including photo upload (the 300 ms in NFR-PERF-002 applies to result submission without the photo). Error rate under 1 percent. Release to public in under 120 seconds after the scheduled time (D29) |
| When | Phase 3 on staging, and again after the code freeze on the real host |
| Output | A results table here. Update the server specs with measured numbers |

## University IT checklist and fallback VPS

Questions for NDDU IT (OI-35, OI-36):

| # | Question | Needed answer |
|---|---|---|
| 1 | Is a VM or shared hosting offered | VM with root or sudo |
| 2 | vCPU, RAM, disk and bandwidth available | Meets the server specs above |
| 3 | PHP version available | 8.4 or 8.5 |
| 4 | Can MySQL 8.4 LTS be installed or provided | Yes |
| 5 | Can we run long-lived processes (queue, Reverb) | Yes |
| 6 | Can we open a websocket port or proxy `/app` through nginx | Yes |
| 7 | Can nginx page caching be configured | Yes |
| 8 | Cron access | Yes |
| 9 | Domain and TLS | A subdomain such as the event site, with a TLS certificate |
| 10 | Outbound HTTPS to Telegram, push services and `api.pwnedpasswords.com` | Allowed |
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

| Item | Rule |
|---|---|
| Tool | `spatie/laravel-backup` 10.3.3 (planned, needs approval) |
| Frequency | Nightly before the event. Every 15 minutes on event days (database only) |
| Destination | Off-server (campus storage or object storage) |
| Photos | Copied off the server daily to a second location (NFR-BACK-003) |
| Restore test | A full restore on staging in Phase 3 and again before the freeze, with the time recorded |
| Targets | RPO 15 minutes and RTO 30 minutes on event days (proposal, OI-42) |
| Encryption | Encrypted archive. The key is held by JPG and SSG |
| Retention | Of backups and photos is OI-25 |

## Environments and deployment

| Environment | Purpose |
|---|---|
| Local | Development. PHP 8.5 (Herd), Node 22, MySQL 8.4 (a container or a local install). Tests run on SQLite in memory |
| Staging | Mirror of production, used for the Rehearsal edition and the load tests |
| Production | Event use |

Local drift as of 2026-10-09: `.env.example` uses sqlite, the dev PATH has MySQL 8.0.46, and the shell had Node 25.9.0. These are tracked in [../CLAUDE.md](../CLAUDE.md).

| Step | Detail |
|---|---|
| 1 | Build in CI: `npm run build` for the Inertia app, the two PWA builds, `wayfinder:generate` first. Publish the build as an artifact |
| 2 | On the host, check out the tagged release |
| 3 | `composer install --no-dev --optimize-autoloader` |
| 4 | Exclude `app/Features/*/Tests` from the release artefact |
| 5 | Take a database restore point, then run migrations |
| 6 | `php artisan optimize` |
| 7 | Restart the queue and Reverb through supervisor |
| 8 | Swap the frontend builds from the CI artefact |
| 9 | Run the smoke test of the seven critical flows ([20-testing.md](20-testing.md)) |

Rollback is the previous tag plus the database restore point taken before the migration. There are no deploys from the freeze (Nov 27) except fixes approved by COA and the SSG liaison. The starter `composer.json` runs `filament:upgrade` after autoload dump and `boost:update` after update. Production installs use `--no-dev`, so confirm the hooks do not require dev packages when the deploy is built.

## Planned configuration keys

Placeholders only. None of these is in `.env.example` yet. Names are the packages' typical names and are confirmed when each package is added. Values are never committed, and `env()` is read only inside `config/` files.

| Area | Keys (typical) |
|---|---|
| Reverb (MVP) | `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, and the `VITE_REVERB_*` copies |
| Session | `SESSION_SECURE_COOKIE=true` in production |
| Telegram (R2) | `TELEGRAM_BOT_TOKEN`, group chat id |
| Web push (R2) | `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` |
| Error tracking | Sentry DSN |
| Backups | Destination disk and encryption key |

## Cost estimate

| Item | Low | Recommended | Notes |
|---|---|---|---|
| University hosting | 0 | 0 | If NDDU provides a VM |
| Fallback VPS (4 GiB, DigitalOcean) | $24 per month | $48 per month (8 GiB) | Verified prices, billing per second since 2026-01-01 |
| Domain | Depends on the registrar | | Not researched. A university subdomain is preferred |
| Telegram bot | 0 | 0 | Free |
| Web push | 0 | 0 | No fee for the standard protocol |
| Sentry | Free tier terms not verified | | Check before use |
| Off-site backup storage | Campus storage or small object storage | | Price not researched |
| Printing paper kit and cheat sheets | Local print cost | | Not estimated |
| Developer time | Student volunteer | | Not costed |

Software licences: all stack packages in [06-tech-stack.md](06-tech-stack.md) are open source or free for this use. Filament 5 core is free. Paid Filament plugins and Livewire add-ons are not used. Filament's licence terms were not re-checked, so confirm if distribution changes.
