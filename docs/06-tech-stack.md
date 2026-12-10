# 06 Tech stack and versions

| Field | Value |
|---|---|
| Topic | What is installed, what is planned, what was rejected, and which commands run the toolchain |
| Answers | Which version of X do we use. Is X installed. Why is the PHP floor 8.4. Which JS toolchain is real. What needs approval before it is added |
| Owns IDs | none. Decisions are ADR-02, ADR-04 (superseded), ADR-13 (superseded), ADR-21 to ADR-24 and ADR-32 in [25-adrs.md](25-adrs.md) |
| Related | [04-architecture.md](04-architecture.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [20-testing.md](20-testing.md) |
| Status | Installed versions match the lockfiles, re-checked 2026-11-01. The Inertia rows name `/schedule` as of 2026-11-12 (SEMS-45, D64). `stechstudio/filament-impersonate` added 2026-11-22 (SEMS-57, D110). The Telegram channel package marked not needed on 2026-11-25 (SEMS-60, D119). The database row corrected to MariaDB 10.11 in production on 2026-12-04 (SEMS-81, D223, ADR-47). Planned packages keep the PRD research of 2026-10-07 and each needs approval. History in [30-change-log.md](30-change-log.md) section L |

**Rule.** Do not add or change a dependency without approval (see [Project rules](guides/developer-onboarding.md#project-rules)). Re-verify the version, the support window and the PHP, Node, Laravel, Filament and Vue compatibility at the moment of adding.

## Runtime and platform

| Component | Decision | Detail | Notes |
|---|---|---|---|
| PHP | Target 8.5, floor 8.4 | Pest 5.3.1 requires `^8.4`. PHPUnit 13.4.1 requires `>=8.4.1`. The Symfony 8.1 components in the lock need 8.4 too, so `vendor/composer/platform_check.php` requires `>= 8.4.1`. Laravel 13.35.0 alone requires `^8.3`. CI runs 8.5. php.net: 8.4 active support to 2026-12-31 and security to 2028-12-31. 8.5 active to 2027-12-31 and security to 2029-12-31 (PRD research) | `composer.json` requires `^8.4` since TB-10. Herd on the dev machine offers `php84` and `php85` |
| Laravel | 13.x. Installed 13.35.0 | Released 2026-03-17. Bug fixes to Q3 2027, security to 2028-03-17 (PRD research) | Plan a Laravel 14 upgrade after that ([24-training-and-handover.md](24-training-and-handover.md)) |
| Livewire, Filament | Livewire 4.4.7, Filament 5.10.1 | Filament 5 requires Livewire 4 and Tailwind 4 | Four panels in one app (ADR-03) |
| Inertia | `inertia-laravel` 3.5.1, `@inertiajs/vue3` 3.8.0 | Used for the public pages `/` and `/schedule` (ADR-20, D64) | |
| Node.js | 22 LTS on build machines and CI (D23). Production needs no Node when assets are built in CI | `vite-plus` declares engines `^20.19.0 \|\| ^22.18.0 \|\| >=24.11.0`, so use 22.18 or newer on the 22 line. CI pins `node-version: 22` | The shell reported Node 25.9.0 in TB-2 and v22.23.3 on 2026-11-01. Keep 22 selected with the Node version manager |
| Database | MariaDB 10.11 LTS in production (D223, ADR-47, superseding ADR-21). MySQL 8.4 LTS may stay the local engine. SQLite in memory for tests | The owner confirmed the server runs MariaDB 10.11 (SEMS-81). MySQL 8.4 premier support to 2029-04-30 (PRD research). Laravel 13 minimum is MySQL 5.7 | `.env.example` says `mysql` since TB-11, with the database `sems` since SEMS-14. The MySQL 8.0.46 on the dev machine PATH was reported in TB-2 and is not re-checked, see drift 4 in the [drift list](27-open-items.md#repository-drift). Migrations run on both engines. Application SQL stays portable to MariaDB and MySQL: `MariaDbSyntaxTest` refuses `JSON_` functions, `GROUP_CONCAT`, `FIELD(` and `ON DUPLICATE` (D223). CHECK constraints are created only when the driver name is `mysql`, behind a driver guard ([07-data-model.md](07-data-model.md)); a `mariadb` driver skips them (OI-301) |
| Cache, queue, sessions | `database` driver (ADR-05). Matches `.env.example` | Valkey 9.1.x or Redis 8.10 stay an optional upgrade. Horizon needs Redis, so it is not used in MVP | `DB_QUEUE_RETRY_AFTER=660` in `.env.example` and as the default in `config/queue.php`, because the backup job may run 600 s and a shorter value would let a second worker take it |
| Realtime | Laravel Reverb 1.12.0 behind nginx at `/app`, Pusher protocol (ADR-06) | Installed in TB-11. Needs `pcntl`. Port 8080 on the loopback interface | Details in [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md) and [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| Web server | nginx 1.30 stable (1.30.5 on 2026-09-15) | Stable branch retires each April. Mainline 1.31.x is not needed | |
| OS | Ubuntu 24.04 LTS (standard support to 2029-05-31) or 26.04 LTS (released 2026-04-23, to 2031-05-29) | Check the PHP package source on the host | |
| Process control | supervisor or systemd for queue workers and Reverb. cron for `schedule:run` | | |
| CI | GitHub Actions, actions pinned by commit SHA, PHP 8.5, Node 22 | `.github/workflows/tests.yml` runs `composer setup` then `composer ci:check`, the same gate the pre-push hook runs (ADR-32). A second job, `mysql`, migrates, seeds and runs the whole suite on a MySQL 8.4 service. Superseded runs on a branch are cancelled, the `ci` job times out after 45 minutes and `mysql` after 90, and Composer and npm downloads are cached on the lockfiles. Dependabot covers GitHub Actions, Composer and npm weekly | `composer audit` and `npm audit` are not in CI yet |
| Test server image | Docker, one container from `php:8.5-fpm-bookworm` with nginx, PHP-FPM and supervisor (`Dockerfile`, `deploy/docker/`) | Runs the QA test server at `https://test.sems-nddu.site` behind the host nginx, which ends TLS. MariaDB 10.11 runs on the host (OI-298). Storage and the seed marker live in the `sems-data` volume | Base image pinned by tag. Not the production path ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md#test-server)) |
| Test server pipeline | Jenkins declarative pipeline (`Jenkinsfile`) on the `testing` branch | Builds the image, runs the container on port `14004`, checks `/api/v1/health` inside it. Secrets are literals in the `Jenkinsfile`, as the DevOps engineer set it up (D100, OI-193) | Runs no tests. GitHub Actions stays the gate |
| Hosting | University server, VPS fallback. Laravel Cloud is not the target (D20, ADR-22) | See [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) | `boost.json` has `cloud: true`, see the [drift list](27-open-items.md#repository-drift) |

Rejected for the database: MariaDB 11.8 LTS and 12.3 LTS (replaced by D19), MySQL 9.7 LTS (not chosen, 8.4 is the target), PostgreSQL (host unknown, team stack is MySQL family). Since SEMS-81 production is MariaDB 10.11, the engine the server already runs (D223, ADR-47).

## Backend packages

PHP packages. "Installed" is read from `composer.lock`. Rows with status "Planned" each need approval before they are added.

| Package | Installed (lockfile, 2026-10-10) | PRD research (2026-10-07) | Needs | Role | Decision | Status |
|---|---|---|---|---|---|---|
| `inertiajs/inertia-laravel` | 3.5.1 | n/a | PHP ^8.2 | Inertia server adapter for the public pages | Use (starter kit) | Installed |
| `laravel/wayfinder` | 0.1.21 | n/a | PHP ^8.2 | Typed route and action functions for the frontend | Use (starter kit) | Installed |
| `laravel/tinker` | 3.0.2 | n/a | PHP ^8.1 | REPL | Starter kit. Not used when tests cover the behaviour | Installed |
| `laravel/boost` | 2.10.3 | n/a | PHP ^8.2 | AI guidelines and MCP server (`boost.json`) | Dev tool | Installed |
| `laravel/mcp` | 1.0.1 | n/a | n/a | MCP base for Boost | Transitive | Installed |
| `laravel/pail` | 1.2.7 | n/a | PHP ^8.2 | Log tailing | Dev tool | Installed |
| `laravel/pao` | 1.1.5 | n/a | PHP ^8.3 | Agent-friendly output for tools | Dev tool | Installed |
| `laravel/sail` | 1.68.0 | n/a | n/a | Docker dev environment | Starter kit. Not the project's dev path | Installed |
| `fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision` | 1.24.1, 1.6.15, 8.9.5 | n/a | n/a | Test data, mocks, error output | Dev tools | Installed |
| `phpunit/phpunit` | 13.4.1 | n/a | PHP >=8.4.1 | Test engine under Pest | Transitive of Pest | Installed |
| `laravel/framework` | 13.35.0 | 13.34.0 | PHP ^8.3 | Core | Use | Installed |
| `filament/filament` | 5.10.1 | 5.10.0 | PHP ^8.2, Laravel 11.28+, Livewire 4 | Panels | Use | Installed |
| `livewire/livewire` | 4.4.7 | 4.4.7 | Laravel 10 to 13 | Filament base | Use | Installed. An advisory for `#[Authorize]` is fixed in 4.4.8, which needs approval (drift 36) |
| `laravel/sanctum` | 4.3.3 | 4.3.3 | PHP 8.2+, Laravel 11 to 13 | PWA tokens. Volunteer tokens carry ability `volunteer`, judge tokens `judge:event:{id}`. Token prefix `sems_`, expiry set per token (`config/sanctum.php` `expiration` is null) | Use | Installed (TB-11) |
| `laravel/reverb` | 1.12.0 | 1.12.0 | PHP ^8.2, Laravel 10.47, 11, 12, 13 | Realtime | Use | Installed (TB-11) |
| `pusher/pusher-php-server` | 7.3.0 | n/a | PHP ^7.3 or ^8.0, `ext-curl`, Guzzle ^7.8.2 or ^8 | Publishing client the `reverb` broadcast driver uses | Transitive of Reverb | Installed |
| `guzzlehttp/guzzle` | 7.15.5, with `guzzlehttp/psr7` 2.13.1 and `guzzlehttp/promises` 2.5.3 | n/a | PHP ^7.2.5 or ^8.0 | HTTP client of the framework and Boost | Resolved by Composer. The starter lock had Guzzle 8.2.0 (psr7 3.1.0). Reverb 1.12.0 requires `guzzlehttp/psr7` ^2.6 and Guzzle 8 requires psr7 ^3.1, so the two cannot be installed together and Composer kept Reverb and moved Guzzle to 7.15.5 | Installed, downgraded in TB-11 (`composer.lock`) |
| `spatie/laravel-permission` | not installed | 8.3.0 | PHP 8.3+, Laravel 12 or 13 | Roles, permissions | Use | Planned, needs approval |
| `bezhansalleh/filament-shield` | not installed | 4.3.1 | Filament ^4 or ^5 | Policy generator | Optional, not default (ADR-10) | Optional, needs approval |
| `spatie/laravel-data` | 4.23.0 | 4.23.0 | PHP ^8.1, Laravel 10 to 13 | DTOs | Use | Installed (TB-11). No application class uses it yet: the DTOs in `app/Features/*/DTOs` are plain `final readonly` classes |
| `spatie/laravel-activitylog` | not installed | 5.1.1 | PHP ^8.4, Laravel 12 or 13 | Activity log | Not used for the audit trail (ADR-11). Custom table instead | Rejected |
| `dedoc/scramble` | not installed | 0.13.47 | PHP 8.1+, Laravel 10 to 13 | OpenAPI docs | Use, dev and JPG only | Planned, needs approval |
| `barryvdh/laravel-dompdf` | 3.1.2 (with `dompdf/dompdf` 3.1.6) | 3.1.2 | PHP 8.1+, Laravel 9 to 13 | PDF | Use. `PdfReportWriter` builds `Dompdf` with remote, PHP and JavaScript off and DejaVu Sans. The wrapper itself is not called (OI-177) | Installed (SEMS-53, approved) |
| `openspout/openspout` | 4.32.0 | 4.32.0 | PHP 8.2+ | XLSX writing and reading | Use. `XlsxReportWriter` writes typed cells and a frozen header. Was installed through `filament/actions` and is now a direct dependency | Installed (SEMS-53, approved) |
| `stechstudio/filament-impersonate` | 5.7.0 | n/a | `filament/filament ^4.0\|^5.0` | Super admin View as (impersonation) | Use, approved by the owner 2026-11-22 (D110). Wrapped, never forked; no session id rotation and a GET leave route in the plugin (OI-200) | Installed (SEMS-57, approved) |
| `maatwebsite/excel` | not installed | 4.0.3 | PHP ^8.3, Laravel 12 or 13 | Excel export | Not used. openspout writes XLSX (ADR-14 amended, D69) | Rejected |
| `spatie/laravel-pdf` | not installed | 2.14.0 | PHP 8.2+, Laravel 11 to 13 | PDF via Chromium | Rejected for MVP. Needs a browser driver (ADR-14) | Rejected |
| `intervention/image` | 4.3.4 (with `intervention/gif` 5.0.1) | 4.3.4 | PHP >= 8.3, GD or Imagick or libvips | Thumbnails | Use (server side, small) | Installed (TB-11). No application class uses it yet: `PhotoStore` decodes, re-orients and re-encodes with the GD extension directly |
| `laravel-notification-channels/telegram` | not installed | 8.0.0 | PHP ^8.3, Laravel 12 or 13 | Telegram | Not used. SEMS-60 calls the Bot API with Laravel's HTTP client (`TelegramClient`), and `irazasyed/telegram-bot-sdk` stays out too (D119) | Not needed |
| `laravel-notification-channels/webpush` | not installed | 13.0.1 | PHP 8.2+, Laravel 12 or 13.13+ | Web push | Use (R2) | Planned, needs approval |
| `minishlink/web-push` | not installed | 11.0.0 | PHP 8.2+, curl, mbstring, openssl | Push library (pulled in by the channel) | Transitive of the web push channel | Transitive |
| `spatie/laravel-backup` | 10.3.3 (with `spatie/db-dumper` 4.1.1, `spatie/laravel-package-tools` 1.93.3, `spatie/laravel-signal-aware-command` 2.1.2, `spatie/temporary-directory` 2.4.0) | 10.3.3 | PHP 8.3+, Laravel 12.40+ or 13, `ext-zip` | Backups. `config/backup.php`, disk `backups`, scheduled in `routes/console.php` | Use | Installed (TB-11) |
| `laravel/pulse` | not installed | 1.8.1 | PHP ^8.1, Livewire 3.6.4 or 4 | Metrics | Use (R2) | Planned, needs approval |
| `laravel/horizon` | not installed | 5.50.0 | Redis required | Queue dashboard | Not used in MVP | Not used |
| `sentry/sentry-laravel` | not installed | 4.28.0 | Laravel 6 to 13 | Error tracking | Use (free tier terms not verified) | Planned, needs approval |
| `pestphp/pest` | 5.3.1 | 5.3.0 | PHP ^8.4, PHPUnit ^13.4.1 (lockfile) | Tests | Use | Installed |
| `pestphp/pest-plugin-laravel` | 5.0.1 | 5.0.1 | PHP ^8.4, Laravel ^13.23.0, Pest ^5.0.1 | Laravel helpers | Use | Installed |
| `pestphp/pest-plugin-stressless` | 5.0.2 | n/a | PHP ^8.4, Pest ^5.0.3, ext-curl, ext-zip. Downloads the k6 2.1.0 binary from GitHub releases into its own `bin` folder on the first run | Local stress runs against the Herd site: read paths (D61), and since SEMS-58 signed-in volunteer and judge reads, cross-role refusal and one duplicate-submission storm (D114) | Use, approved 2026-11-10 | Installed (dev) |
| `brianium/paratest` | 7.26.0 | n/a | Required by Pest | Parallel test runner behind `--parallel`. Since SEMS-58 `composer test` runs `php artisan test --parallel`, and CI runs `./vendor/bin/pest --parallel --shard=N/4` in two 4-shard matrices (D115) | Transitive of Pest | Installed |
| `pestphp/pest-plugin-browser` | not installed | 5.1.1 | PHP 8.4+, Pest ^5.2.1 | Browser tests | Use for panels | Planned, needs approval |
| `larastan/larastan` | 3.13.0 | 3.12.3 | PHP 8.2+, Laravel 11.44.2, 12.4.1 or 13+, PHPStan ^2.3.0 (lockfile) | Static analysis | Use | Installed |
| `phpstan/phpstan` | 2.3.1 | 2.3.0 | PHP ^7.4 or ^8.0 | Static analysis | Use at level `max` (10). `phpstan.neon` is at `max` since TB-10 | Installed |
| `phpstan/phpstan-strict-rules` | 2.1.0 | n/a | PHP ^7.4 or ^8.0, PHPStan ^2.3 | Extra strict PHPStan rules, included from `phpstan.neon` | Use (TB-10, ADR-32) | Installed |
| `laravel/pint` | 1.32.1 | 1.32.1 | PHP ^8.3 | Formatter | Use | Installed |
| `rector/rector` | 2.7.0 | 2.6.7 | PHP ^7.4 or ^8.0, PHPStan ^2.3.0 | Automated refactor. `rector.php` sets the PHP sets and the dead code, code quality, coding style and type declaration sets. Runs in the pre-commit hook and as a dry run in the gate | Use (TB-10, ADR-32) | Installed |
| `barryvdh/laravel-ide-helper` | 3.7.0 | n/a | PHP ^8.2, Laravel 11.15 or newer | Generates `_ide_helper.php` and the model docblocks (`ide-helper:models -RW`) in the pre-commit hook. The generated files are git-ignored | Use (TB-10, ADR-32) | Installed |
| `barryvdh/reflection-docblock` | 2.4.1 | n/a | PHP >=7.1 | Docblock parser for ide-helper | Transitive | Installed |
| `deptrac/deptrac` | not installed | 4.7.2 | PHP 8.2+ | Layer rules | Fallback to arch tests (ADR-16) | Fallback only, needs approval |

Compatibility resolution: every package above is compatible with Laravel 13.35 and PHP 8.4 or 8.5. The floor is 8.4 because the locked set already requires it: Pest 5.3.1 (`^8.4`), PHPUnit 13.4.1 (`>=8.4.1`) and the Symfony 8.1 components all need PHP 8.4, and Composer's generated `vendor/composer/platform_check.php` enforces `>= 8.4.1`. The committed lockfile cannot install on PHP 8.3. A host that cannot offer PHP 8.4 falls back to the VPS rather than downgrading the test stack ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

## Frontend packages

JavaScript packages. "Installed" is read from `package-lock.json`. The root `package.json` declares npm workspaces `frontend/apps/*` and `frontend/packages/*` (ADR-08, ADR-20), so one lockfile covers the Inertia app, the two PWAs and the shared packages listed below.

| Package | Installed (lockfile, 2026-10-10) | PRD research (2026-10-07) | Peer or engine | Role | Decision | Status |
|---|---|---|---|---|---|---|
| `@inertiajs/vue3`, `@inertiajs/vite`, `@inertiajs/core` | 3.8.0 | n/a | n/a | Inertia 3 client and Vite plugin | Use (starter kit) | Installed |
| `vite-plus` | 0.3.0 | n/a | Node ^20.19 or ^22.18 or >=24.11 | `vp` CLI for dev, build, check, test. Depends on Vitest 4.1.11, oxlint 1.79.0 and oxfmt 0.64.0, and bundles its own Vite 8.2.2, which is separate from the project's `vite` 8.3.4 | Use (starter kit, D23) | Installed. Dev-tooling advisories through `oxfmt` and `tinypool` are fixed from 0.3.3, which needs approval (drift 20) |
| `@laravel/vite-plugin-wayfinder` | 0.1.10 | n/a | n/a | Generates typed route functions. Option `path` sets the output folder | Use | Installed |
| `concurrently`, `@types/node` | 10.0.6, 22.20.5 | n/a | n/a | Dev server runner, Node types | Dev tools | Installed |
| `husky` | 9.1.7 | n/a | Node >=18 | Git hooks in `.husky/`: `commit-msg`, `pre-commit`, `pre-push` (ADR-32). `npm run prepare` registers them | Use (TB-10) | Installed |
| `@laravel/multiplex` | 0.4.5 | n/a | n/a | Optional starter-kit dependency, locked for darwin and linux only | Optional | In the lockfile, not installed on Windows |
| `vue` | 3.5.43 | 3.5.43 |  | Framework | Use | Installed |
| `vite` | 8.3.4 | 8.3.3 | Node 20.19+ or 22.12+ | Build | Use | Installed |
| `@vitejs/plugin-vue` | 6.0.9 | 6.0.9 | Vite 5 to 8 | SFC support | Use | Installed |
| `vue-router` | 5.4.0 | 5.3.1 | Vue 3.5.34+, Vite 7.3 or 8 (for file routing) | Routing in both PWAs | Use | Installed (TB-11, `frontend/apps/*`) |
| `pinia` | 4.0.3 | 4.0.3 | Vue 3.5.11+, TypeScript 5.6+ | State in both PWAs | Use | Installed (TB-11) |
| `@tanstack/vue-query` | not installed | 5.104.1 | Vue 3.3+ | Server state | Not used. The offline queue package and the Pinia stores hold server state | Not installed, dropped in practice. Needs approval if wanted |
| `typescript` | 5.9.3 | **6.0.3 pinned** |  | Types | Use the installed 5.9.x (D23, ADR-23). The PRD pinned 6.0.3 under ADR-13, which is superseded | Installed |
| `vue-tsc` | 2.2.12 | 3.3.12 | TypeScript >= 5.0.0 | Type check | Use the installed 2.2.x (D23). Script `npm run types:check` | Installed |
| `vite-plugin-pwa` | 2.0.0 | 2.0.0 | Vite up to 8, workbox 7.4.1, Node 20.19+ | PWA manifest and service worker build (`injectManifest`, `registerType: 'prompt'`) | Use | Installed (TB-11, dev dependency of each PWA) |
| `workbox-window`, `workbox-build` | 7.4.1 | 7.4.1 |  | Service worker registration and update prompt (`workbox-window`), manifest injection (`workbox-build`). The worker itself is hand-written and precaches the shell only | Use | Installed (TB-11). `workbox-build` pulls `glob` 11.1.0, which npm marks deprecated |
| `@vite-pwa/assets-generator` | 2.0.0 | 2.0.0 |  | Icon generation (`pwa-assets.config.ts`) | Dev | Installed (TB-11, dev dependency) |
| `dexie` | 4.4.6 | 4.4.6 |  | IndexedDB behind the offline queue (`frontend/packages/offline-queue`) | Use | Installed (TB-11) |
| `tailwindcss`, `@tailwindcss/vite` | 4.3.3 | 4.3.3 | Vite 5 to 8 | CSS | Use | Installed |
| `shadcn-vue` | not installed | 2.8.2 | Tailwind 4.3.2+, Reka UI 2.10.1+ | Component source | Not used. The shared UI kit `frontend/packages/ui` is written by hand on Reka UI, `class-variance-authority` and `tailwind-merge` | Not installed. Needs approval if wanted |
| `reka-ui` | 2.11.0 | 2.11.0 |  | Accessible primitives for `@sems/ui` (dialog, tabs, switch and others) | Use | Installed (TB-11) |
| `lucide-vue-next` | 1.0.0 | 1.0.0 |  | Icons in `@sems/ui` | Use | Installed (TB-11). **Deprecated on npm**: the lockfile carries the message "Package deprecated. Please use @lucide/vue instead." `@lucide/vue` is not installed and the swap needs approval |
| `clsx` | 2.1.1 | 2.1.1 |  | Class helper | Use | Installed |
| `tailwind-merge` | 3.7.0 | 3.7.0 |  | Class merge | Use | Installed |
| `class-variance-authority` | 0.7.1 | 0.7.1 |  | Variants in `@sems/ui` | Use (not updated since 2024) | Installed (TB-11) |
| `@vueuse/core` | 15.0.0 | 15.0.0 |  | Composables in `@sems/ui` | Use | Installed (TB-11). `reka-ui` brings its own 14.4.0 |
| `zod` | 4.6.5 | 4.6.5 |  | Runtime validation of every API response and of the offline queue records | Use | Installed (TB-11). A high memory-exhaustion advisory is fixed in 4.6.6, which needs approval (drift 36) |
| `vee-validate`, `@vee-validate/zod` | not installed | 4.15.1 |  | Forms | Optional. `@vee-validate/zod` was last published 2025-06-07, so confirm Zod 4 support in a spike or skip it and use plain Zod | Optional, needs approval |
| `laravel-echo` | 2.6.1 | 2.5.0 | pusher-js | Realtime client behind `@sems/echo` | Use | Installed (TB-11) |
| `@laravel/echo-vue` | 2.6.1 | 2.5.0 |  | Vue composables (a dependency of `@sems/echo`, which wraps Echo in its own client) | Use | Installed (TB-11) |
| `pusher-js` | 8.6.0 | 8.6.0 |  | Protocol client for Reverb | Use | Installed (TB-11) |
| `laravel-vite-plugin` | 3.2.0 | 3.2.0 | Vite ^8 | Panel assets | Use for the Laravel side | Installed |
| `vitest` | 4.1.11 (dependency of vite-plus) | 5.0.3 | Vite 6.4, 7 or 8 | Unit tests | Available through `vp test` because vite-plus depends on Vitest. A direct dependency still needs approval | Provided by vite-plus, direct add needs approval |
| `@vue/test-utils` | 2.5.1 | 2.5.1 |  | Component tests, declared as a dev dependency of each PWA | Use | Installed (TB-11) but not imported by any test file. No DOM environment package (`jsdom`, `happy-dom`) is installed. Component tests render to a string with `vue/server-renderer` (`frontend/packages/ui/src/testing/render.ts`) |
| `@playwright/test` | not installed | 1.63.0 |  | E2E and PWA offline tests | Use | Planned, needs approval |
| `@axe-core/playwright` | not installed | 4.13.0 |  | Accessibility checks | Use | Planned, needs approval |
| `msw` | not installed | 3.0.2 |  | API mocks | Optional | Optional, needs approval |
| `eslint` | not installed. Replaced by oxlint 1.79.0 through vite-plus | 10.12.0 |  | Lint | Replaced by `vp check` (oxlint and oxfmt through vite-plus) | Superseded by installed toolchain |
| `chart.js`, `vue-chartjs` | not installed | 4.5.1, 5.3.4 |  | Charts | Stretch. MVP uses CSS bars. Chart.js has not changed since Oct 2025 | Stretch, needs approval |
| `compressorjs`, `browser-image-compression` | not installed | 1.4.0, 2.0.2 |  | Image resize | Not used. Native canvas instead (ADR-15). `browser-image-compression` is stale since 2023 | Rejected |

Rejected UI libraries (ADR-07): PrimeVue 5.0.2, Nuxt UI 4.11.3 (large peer list aimed at Nuxt), Vuetify 4.2.4. The npm `web-push` 3.6.7 is not used because Laravel sends push from PHP.

## Installed JS toolchain (D23, ADR-23)

| Topic | Fact |
|---|---|
| Lint and format | `npm run check` runs `vp check` (oxlint 1.79.0 with type-aware rules, oxfmt 0.64.0). `vite.config.ts` has a `lint` block (`denyWarnings: true`, `typeAware: true`) and a `fmt` block (tab width 4, single quotes, semicolons, Tailwind class sorting). ESLint is not used |
| Type check | `npm run types:check` runs `vue-tsc --noEmit` (vue-tsc 2.2.12 on TypeScript 5.9.3) |
| Test runner | `npm test` runs `vp test run`, which uses the Vitest 4.1.11 that vite-plus depends on and finds the test files of the Inertia app and of every workspace. `vitest` itself is not a direct dependency (that needs approval). Playwright is planned and not installed. `npm test` runs inside `composer ci:check`, between `composer check` and `composer test` ([20-testing.md](20-testing.md)) |
| Build | `npm run build` runs `vp build` for the Inertia app. `npm run build:pwa` runs `wayfinder:pwa` and then the `build` script of each workspace, which writes `public/volunteer` and `public/judge` (both git-ignored). `npm run build:ssr` adds the SSR build |
| Package manager | npm with workspaces (`package-lock.json`, `.npmrc` has `ignore-scripts=true`, so lifecycle scripts such as `prepare` run only when called by name). The starter-kit `pnpm-workspace.yaml` was removed in TB-11 |
| Route functions for the PWAs | `npm run wayfinder:pwa` runs `php artisan wayfinder:generate --path=frontend/packages/api-client/src/generated --skip-actions`. The output folder is git-ignored and `npm run types:check` regenerates it first (D35) |
| Workspace packages | `@sems/api-client` (typed routes, Zod schemas, problem+json errors, idempotency), `@sems/offline-queue` (Dexie outbox and sync engine), `@sems/echo` (Reverb client), `@sems/ui` (the shared UI kit). Apps: `@sems/volunteer` (base `/volunteer/`), `@sems/judge` (base `/judge/`) |
| Git hooks | Husky 9.1.7. `.husky/commit-msg`, `.husky/pre-commit` and `.husky/pre-push` are tracked with LF endings. `npm run prepare` runs `husky`, which sets `core.hooksPath` to `.husky/_` (git-ignored). Details in [20-testing.md](20-testing.md) |

## Self-hosted assets

| Asset | File | Licence | Size | Use | Status |
|---|---|---|---|---|---|
| Big Shoulders Display, variable weight 100 to 900 (the `@font-face` range in `resources/js/components/public/public-theme.css`), Latin subset | `resources/fonts/big-shoulders-display-latin-wght.woff2` (from the Google Fonts Latin subset of the upstream OFL release) | SIL Open Font License 1.1, `resources/fonts/OFL.txt` (Copyright 2019 The Big Shoulders Project Authors) | 35,436 bytes, woff2 | The volunteer and judge PWAs through `frontend/packages/ui/src/scoreboard.css`. Since SEMS-74 (D263) the public pages no longer load it. Loaded through Vite from `resources/js/components/public/public-theme.css` with `font-display: swap`. No CDN request | Added in SEMS-15 (D-D of the ticket), reported separately from the page budget of NFR-PERF-005 |
| DM Sans, variable weight 400 to 700, and Tinos regular, bold, italic and bold italic, Latin subset | `resources/fonts/dm-sans-latin-wght.woff2`, `resources/fonts/tinos-latin-{400,700,400-italic,700-italic}.woff2` (Google Fonts Latin subset of the upstream OFL releases). SHA-256: `dm-sans-latin-wght.woff2` `9fea608a947e67020c33cad9a6fe3d60c54119dfb8cff87768a8117a15ed7543`, `tinos-latin-400.woff2` `18505b57c8a016326da164a1e9a14e8d1c5081ae78e9fe7b57bb66a330ea4ef9`, `tinos-latin-700.woff2` `4132bff0c1156d037289c3372cab59f16e4b0967b71d6cd219ce67619d02de73`, `tinos-latin-400-italic.woff2` `55fe58e551b07fc6586e4e632d10ebf50339fe1f0f4ec97cb55a2abc7d18ff79`, `tinos-latin-700-italic.woff2` `6b199a846d3766e7d35961162b6dc399cda36ff60d3f26ef022be685b609425e` | SIL Open Font License 1.1, `resources/fonts/DMSans-OFL.txt` (Copyright 2014 The DM Sans Project Authors) and `resources/fonts/Tinos-OFL.txt` (Copyright 2026 The Tinos Project Authors; Tinos is OFL upstream, no longer Apache) | 36,932 bytes and 17,848 to 18,900 bytes each, woff2 | Public pages (`/`, `/schedule`, TV mode): DM Sans for text, Tinos italic for headings and figures. Loaded through Vite from `public-theme.css` with `font-display: swap`; `app.blade.php` preloads DM Sans and Tinos bold italic. No CDN request, CSP unchanged | Added in SEMS-74 (D263) |
| SEMS mark and lockups | `public/images/brand/sems-*.svg`, `public/favicon.svg`, app icon sources `frontend/apps/*/public/icon.svg` | Project artwork (D48) | under 2 KB each | Favicon, app icons, wordmark, panel brand | Added in SEMS-15 |

The PWAs keep the system font stack, and the panels keep the Inter files Filament ships locally. `Panel::font()` is never called, because its default provider loads from `fonts.bunny.net`, which the CSP blocks.

## Commands

| Purpose | Command |
|---|---|
| Install and set up | `composer setup`: `composer install`, `.env` from `.env.example`, `key:generate`, `migrate --force`, `npm install`, `npm run prepare` (registers the git hooks), `npm run build`, `npm run build:pwa` |
| Dev servers | `composer run dev` (runs `php artisan dev`) |
| Tests | `composer test` (`config:clear`, `route:clear`, `event:clear`, then `artisan test`) |
| Single test | `php artisan test --compact --filter=Name`, or a file path |
| All static checks | `composer check` |
| Fix what can be fixed | `composer fix` |
| Refactor | `composer rector` to apply, `composer refactor:check` for a dry run |
| PHP static analysis | `composer types:check` |
| PHP lint check | `composer lint:check`. Fix with `composer lint` |
| PHP format | `vendor/bin/pint --dirty --format agent` |
| JS lint and format check | `npm run check`. Fix with `npm run check:fix` |
| JS type check | `npm run types:check` (regenerates the PWA route functions, then `vue-tsc` for the Inertia app and for each workspace) |
| JS tests | `npm test` (`vp test run`) |
| PWA builds | `npm run build:pwa` |
| Git hooks | `npm run prepare` registers them. `npm run pre-commit` and `npm run ci:check` are what the hooks call |
| Dependency audit | `composer audit` and `npm audit` |
| Full CI gate | `composer ci:check`. What it runs: [20-testing.md](20-testing.md) |
| Frontend build | `npm run build` |

## Sources and verification method

Verification date for installed versions: 2026-10-10, from `composer.lock`, `package-lock.json`, `composer.json` and the `package.json` of each workspace (2026-10-09 for the rows TB-11 did not touch). Verification date for planned packages and platform facts: 2026-10-07, from Packagist, `npm view`, php.net, Node.js, endoflife.date or vendor pages during the PRD research. Planned versions are a starting point and are re-verified when the package is added.

| Topic | Source |
|---|---|
| Laravel 13 release and support table | laravel.com/docs/13.x/releases |
| Filament 5 requirements and upgrade guide | filamentphp.com/docs/5.x |
| Filament panels, resource discovery | filamentphp.com/docs/5.x, and the installed `vendor/filament` source (checked 2026-10-09) |
| Laravel Sanctum token abilities and expiry | laravel.com/docs/13.x/sanctum |
| Laravel Reverb | laravel.com/docs/13.x/reverb |
| PHP supported versions | php.net/supported-versions.php |
| Node.js release schedule | nodejs.org/en/about/previous-releases |
| MariaDB and MySQL lifecycles | mariadb.org and endoflife.date |
| Ubuntu lifecycle | ubuntu.com/about/release-cycle |
| nginx versions | nginx.org |
| PHP packages | packagist.org package pages |
| JavaScript packages | npm registry, queried with `npm view` |
| DigitalOcean droplet prices | digitalocean.com/pricing/droplets |
| Hetzner plans | hetzner.com/cloud/regular-performance (names and specs only, prices not shown) |
| Philippine Data Privacy Act and NPC breach rules | privacy.gov.ph, Baker McKenzie and ndvlaw summaries |
| k6 | npm and GitHub releases |
| Telegram and Messenger notification channels | Laravel notification channel packages, Meta and Telegram bot documentation |

Research limits from the PRD pass: shell access to Packagist and GitHub APIs returned 403 behind the proxy, so versions were read through page fetches and `npm view`. Some Filament doc pages and NPC pages returned 404 or timed out, so other pages were used. Hetzner prices, Sentry free-tier terms, domain costs and backup storage prices were not verified and are marked so where they appear. In TB-2 the `laravel-boost` MCP (`search-docs`) failed to connect, so no new framework-API claim was added beyond what the installed source confirms.
