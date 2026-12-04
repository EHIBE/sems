# Scoring and Event Monitoring System (SEMS)

SEMS is the Scoring and Event Monitoring System for the NDDU Intramurals 2026. It replaces paper score sheets and group chat updates with one place where results are entered, checked, and shown to everyone.

Four groups use it, and the Junior Programmers Group (JPG) builds and runs it:

| Group   | What they do in SEMS                                                        |
| ------- | --------------------------------------------------------------------------- |
| **JPG** | Runs the system, manages accounts, watches health and backups               |
| **SSG** | Sets up events, entries, points tables and judges                           |
| **COA** | Checks every result before it counts, then approves, corrects or rejects it |
| **TVP** | Watches results and standings for the broadcast                             |

Volunteers at the venues enter results from their phones. COA creates their accounts and assigns them to events. Judges score on theirs. Students and visitors see the standings and the event schedule on public pages.

**Lead Developer:** Derick Xerxes Maquilang (EHIBE)

---

## What is in this project

| Part                                                                                | Where you see it                                     | Built with                  |
| ----------------------------------------------------------------------------------- | ---------------------------------------------------- | --------------------------- |
| Staff panels (admin, organizer, tabulator, publication; JPG, SSG, COA, TVP at NDDU) | `/admin`, `/organizer`, `/tabulator`, `/publication` | Laravel and Filament        |
| Volunteer app (installable on a phone)                                              | `/volunteer`                                         | Vue 3                       |
| Judge app (installable on a phone)                                                  | `/judge`                                             | Vue 3                       |
| Public ranking page                                                                 | `/`                                                  | Vue 3 with Inertia          |
| Public schedule page                                                                | `/schedule`                                          | Vue 3 with Inertia          |
| API for the two apps                                                                | `/api/v1`                                            | Laravel with Sanctum tokens |

The way a result travels: a volunteer enters it, a tabulator (a COA member at NDDU) verifies it, the standings update, and the public page shows it after a short release delay.

---

## Before you start

Install these first. If you already have them, check the versions.

| Tool     | Version         | Check with      |
| -------- | --------------- | --------------- |
| PHP      | 8.4 or newer    | `php -v`        |
| Composer | 2.x             | `composer -V`   |
| Node.js  | 22              | `node -v`       |
| npm      | comes with Node | `npm -v`        |
| Git      | any recent      | `git --version` |

You also need a database. Pick one:

- **SQLite** is the easiest. Nothing to install, and it is what the automated tests use.
- **MySQL 8.4** works for local development. Production runs MariaDB 10.11 (ADR-47), so keep SQL that both accept.

On Windows, [Laravel Herd](https://herd.laravel.com) installs PHP, Composer and a fast local web server in one go. It is the easiest route if you are starting from nothing.

---

## Set it up (about 10 minutes)

Open a terminal in the folder where you keep your projects.

**1. Get the code**

```bash
git clone https://github.com/Junior-Programmers-Group/scoring-and-event-monitoring-system.git
cd scoring-and-event-monitoring-system
```

**2. Install the PHP packages**

```bash
composer install
```

**3. Create your settings file**

```bash
cp .env.example .env
php artisan key:generate
```

On Windows Command Prompt, use `copy .env.example .env` for the first line.

**4. Choose your database**

_SQLite (simplest)._ Open `.env` and set:

```
DB_CONNECTION=sqlite
```

Then remove or comment out the other `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` lines, and create the file:

```bash
touch database/database.sqlite
```

On Windows PowerShell, use `New-Item database\database.sqlite -ItemType File`.

_MySQL._ Create an empty database called `sems`, then fill in `DB_USERNAME` and `DB_PASSWORD` in `.env`.

**5. Create the tables and basic data**

```bash
php artisan migrate
php artisan db:seed
```

This loads the NDDU branding (names, labels, logos and colours), the teams (the NDDU departments), categories and venues. It also creates the fixed local accounts when `APP_ENV` is `local` and `SEMS_LOCAL_ACCOUNTS_PASSWORD` and `SEMS_SUPERADMIN_PASSWORD` are set (step 6).

**6. Add demo accounts (optional, recommended)**

```bash
php artisan db:seed --class=DemoRehearsalSeeder
```

This builds a small practice edition with events, volunteers and judges, and prints the logins **once** in your terminal. Copy them somewhere before you scroll away.

For a demo that looks like a real intramurals in progress, run this instead (local only, and only while no real edition exists):

```bash
php artisan db:seed --class=DemoIntramuralsSeeder
```

It builds the 2026 demo edition from last year's schedules, with results that are released, waiting and under review, and prints the logins once. `php artisan sems:demo:advance` moves it one step forward, and `php artisan sems:demo:purge --force` clears it. Details: [docs/23-runbook.md](docs/23-runbook.md#demo-data).

If you would rather have fixed logins for development, add a line to `.env`:

```
SEMS_LOCAL_ACCOUNTS_PASSWORD=choose-a-password-you-will-remember
SEMS_SUPERADMIN_PASSWORD=choose-another-password
```

and run:

```bash
php artisan db:seed --class=LocalAccountsSeeder
```

This only works when `APP_ENV` is `local` or `testing`, and it creates nothing while either password is empty. Staff sign in with the email, volunteers with the username. It also creates one super administrator, who signs in at `/admin` and alone can change the branding at `/admin/branding`. The accounts are listed in `database/seeders/LocalAccountsSeeder.php`.

**7. Install and build the frontend**

```bash
npm install
npm run prepare
npm run build
npm run build:pwa
```

`npm run prepare` registers the git hooks. `npm run build` builds the public page. `npm run build:pwa` builds the volunteer and judge apps.

**8. Start everything**

```bash
composer dev
```

Open <http://localhost:8000>, or the Herd site `http://scoring-and-event-monitoring-system.test` if Herd serves the folder.

---

## Where to go once it is running

| Address                                              | What you will see                                       |
| ---------------------------------------------------- | ------------------------------------------------------- |
| `/`                                                  | The public ranking page                                 |
| `/schedule`                                          | The public schedule page                                |
| `/admin`, `/organizer`, `/tabulator`, `/publication` | The staff panels. Sign in with an email and password    |
| `/volunteer`                                         | The volunteer app. Sign in with a username and password |
| `/judge`                                             | The judge app. Sign in with a handle and a 6-digit PIN  |

The demo seeder prints which logins belong to which role. Staff and volunteers are asked to change their password the first time they sign in.

One thing that trips people up: rehearsal results never show on the public page. That is on purpose, so practice data cannot reach the real scoreboard.

---

## Everyday commands

| I want to                                              | Run                                                                                                                                                                                                                                                                                                                  |
| ------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Start the app                                          | `composer dev`                                                                                                                                                                                                                                                                                                       |
| Run the PHP tests                                      | `composer test`                                                                                                                                                                                                                                                                                                      |
| Run the frontend tests                                 | `npm test`                                                                                                                                                                                                                                                                                                           |
| Run every check the CI runs                            | `composer ci:check` (slow, 14 to 25 minutes)                                                                                                                                                                                                                                                                         |
| Fix code style                                         | `vendor/bin/pint --dirty` and `npm run check:fix`                                                                                                                                                                                                                                                                    |
| Reset the practice edition                             | `php artisan sems:rehearsal:reset --force`                                                                                                                                                                                                                                                                           |
| Move the local demo one step forward                   | `php artisan sems:demo:advance`                                                                                                                                                                                                                                                                                      |
| Clear the local demo                                   | `php artisan sems:demo:purge --force`                                                                                                                                                                                                                                                                                |
| Publish results that are due                           | `php artisan sems:release-due`                                                                                                                                                                                                                                                                                       |
| Start fresh (wipes your local database)                | `php artisan migrate:fresh --seed`                                                                                                                                                                                                                                                                                   |
| Reset everything with Herd (wipes your local database) | `composer reset`: clears the caches, runs `migrate:fresh --seed`, caches again with `optimize`, then starts `npm run dev`. Refused in production. Run `php artisan optimize:clear` before `php artisan test`, because cached config overrides the test database in `phpunit.xml` (`composer test` clears it for you) |

Results appear on the public page only after a release delay. `composer dev` does not run the scheduler, so if a result seems stuck, run `php artisan schedule:work` in another terminal or use `php artisan sems:release-due`.

---

## How the code is organised

The app is split by feature. Each feature owns its own models, actions, API and tests. The staff panel screens live together in `app/Filament`, one folder per panel.

```
app/
  Features/         One folder per feature (Accounts, Events, Submissions, Verification, ...)
    <Feature>/
      Actions/      The business rules. One class, one job
      Api/          Controllers and requests for the phone apps
      Models/       Database models, with traits that build their panel forms and tables
      Tests/        Tests for this feature
  Filament/         The staff panels: Admin, Organizer, Tabulator, Publication, and Components shared by them
  Shared/           Small pieces several features need (actors, audit, settings, branding)
database/           Migrations, factories and seeders
frontend/
  apps/             The volunteer and judge apps
  packages/         Shared code: UI kit, API client, offline queue, realtime client (echo)
resources/js/       The public ranking and schedule pages
docs/               The full project documentation
deploy/             Server templates (nginx, supervisor, cron). Not used locally
```

A feature does not reach into another feature's models. If it needs something, it goes through a contract or a public action. The architecture tests will fail if you break this, which is a good thing.

---

## Working on the project

### Branches and commits

Every task has a number. We write it as `SEMS-##`, where `SEMS` is the project key in Jira and `##` is the number of the task. Task 14 is `SEMS-14`, task 7 is `SEMS-7`. Tasks numbered before the project was renamed keep their old `TB-##` id in the history. You will see it in your branch name, your commits and your pull request title, so the work can always be traced back to its task.

1. Create a branch from `main` named after your task, for example `feature/SEMS-##-short-name`.
2. Make small commits. Commit only the files that belong together.
3. Write the commit message as `type: [SEMS-##] What you did`, with your task number in place of `##`.

Allowed types are `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore` and `revert`.

```
feat: [SEMS-14] Add the forfeit report screen
fix: [SEMS-15] Stop the round list overflowing on small phones
docs: [SEMS-13] Rewrite the README for new contributors
```

A commit-message check runs on every commit and will refuse a message in the wrong format. Do not skip it. If it complains, fix the message.

### Git hooks

`npm install` does not set up the git hooks, because `.npmrc` sets `ignore-scripts=true` and npm skips the `prepare` script. Run `npm run prepare` once, or `composer setup`, which runs it for you. Before each commit they tidy and check your code, and before each push they run the full check. If a hook fails, read the message and fix the cause. Please do not bypass it.

### Before you open a pull request

- `composer test` and `npm test` pass
- You did not leave debug code, commented-out blocks or `TODO`s behind
- You added or updated tests for what you changed
- You updated the docs if you changed behaviour

### Pull requests

**Title.** Use `[SEMS-##] Type: Short title`, where `##` is the number of the task. `Type` is the issue type of the task in Jira, so it can only be one of these four:

| Type      | Use it for                                       |
| --------- | ------------------------------------------------ |
| `Task`    | A piece of work that is not a user-facing change |
| `Story`   | Something a user or staff member can now do      |
| `Bug`     | Something that was broken and is now fixed       |
| `Feature` | A new capability                                 |

```
[SEMS-14] Feature: Forfeit report screen
[SEMS-15] Bug: Round list overflowing on small phones
[SEMS-13] Task: Beginner friendly README
```

Use the same type the task has in Jira. Keep the title short and say what changed, not how.

**Description.** GitHub fills the description from `.github/pull_request_template.md`. It is short on purpose:

- **What and why**: what changed and the reason, in your own words
- **How I tested it**: the steps, so a reviewer can repeat them
- **Screenshots**: only for things people can see
- **Notes for the reviewer**: anything risky or unfinished

The task is already in the title and the commits are already listed on the pull request, so neither is repeated. Delete a section that does not apply.

Small pull requests get reviewed faster. If yours touches more than one task, split it.

### House rules

- Money and scoring numbers are never floats. Points use fixed decimals.
- No comments in the code. Name things clearly instead.
- Every action that changes data is permission-checked on the server and written to the audit log.
- Never commit passwords, keys or real personal data.

The full list is in [Project rules](docs/guides/developer-onboarding.md#project-rules), and it is worth reading once.

---

## Troubleshooting

**"Unable to locate file in Vite manifest"**
The frontend is not built. Run `npm run build` and `npm run build:pwa`.

**The page is blank and `public/hot` exists**
A dev server was closed badly. Delete `public/hot` and reload.

**`SQLSTATE ... Connection refused`**
Your `.env` points at MySQL but it is not running. Start MySQL, or switch to SQLite as shown in step 4.

**I see the old icon or old styles**
Hard refresh with `Ctrl+Shift+R`. Browsers cache favicons for a long time. The icons and `theme-init.js` are linked with `?v=3`, so when you replace an icon file, raise that number everywhere it appears (`resources/views/app.blade.php`, `FeaturePanelProvider`, and `index.html` of each app in `frontend/apps`). On the server, `deploy/nginx/sems.conf` lets browsers keep the root favicons, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `theme-init.js` and everything in `/images/brand/` for 7 days, and the files in `/build/assets/` and the apps' `assets/` folders for a year. For an installed volunteer or judge app, also clear the site data or reinstall it.

**`composer dev` complains about Reverb**
Realtime updates are optional locally. Without Reverb keys the panels simply refresh every 30 seconds. You can run `php artisan serve`, `php artisan queue:listen` and `npm run dev` in separate terminals instead.

**The volunteer or judge page returns 404**
Run `npm run build:pwa` first. Those apps are built files, not live routes.

---

## Learn more

Everything is in the `docs/` folder. Start with `docs/README.md`, which tells you which file answers which question.

| If you want to know            | Read                                  |
| ------------------------------ | ------------------------------------- |
| What the product must do       | `docs/01-prd.md`                      |
| How the code is structured     | `docs/04-architecture.md`             |
| Which tables exist             | `docs/07-data-model.md`               |
| What the API offers            | `docs/08-api.md`                      |
| How points and ties work       | `docs/09-scoring-rules.md`            |
| How to run tests               | `docs/20-testing.md`                  |
| The rules every change follows | `docs/guides/developer-onboarding.md` |
| Why a decision was made        | `docs/26-decisions.md`                |
| What is still undecided        | `docs/27-open-items.md`               |

If something here is wrong or confusing, please fix it and send a pull request. A README is only useful while it stays true.
