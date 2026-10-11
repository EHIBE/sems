# 17 Security and threat model

| Field | Value |
|---|---|
| Topic | What is protected, who attacks it, and the controls that stop them, organised by OWASP Top 10:2025 |
| Answers | Which control covers which risk. What each abuse case does and how it is stopped. What the repo already does and what is still to build. How security is tested |
| Owns IDs | Abuse cases `AB1` to `AB11`, controls `SEC-01` to `SEC-11` |
| Decisions | D6, D15, D26, D34, D42, D44, ADR-09, ADR-11, ADR-27, ADR-29, ADR-41 to ADR-43 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [15-roles-and-permissions.md](15-roles-and-permissions.md), [11-verification-and-audit.md](11-verification-and-audit.md), [08-api.md](08-api.md), [18-privacy.md](18-privacy.md), [20-testing.md](20-testing.md) |
| Status | Rewritten in TB-2, 2026-10-09. The "Repo today" column and the notes were brought to the TB-11 build and its review pass on 2026-10-10, from the code and the tests. No control was exercised on a real host, device or browser (OI-70, OI-71). A cell that says "Not built" names what is still missing |

## Assets and trust boundaries

| Asset | Why it matters | Owner |
|---|---|---|
| Official standings and result history | The product's purpose. A wrong or forged result is the worst outcome | COA |
| Unreleased results (before the public delay ends) | Early leaks spoil the event | COA, SSG |
| Judge scores and PINs | Blind judging must hold | SSG |
| Staff accounts | Entry point to every panel | JPG |
| Audit log | Proof that COA decisions were honest | COA |
| Participant names | Personal data under the Data Privacy Act | SSG |

Trust boundaries: public internet to nginx, nginx to Laravel, Laravel to the database, browser to Reverb, and the PWA offline store to the server. The offline store on a volunteer phone is treated as untrusted input when it syncs.

## Controls by OWASP Top 10:2025

| Category | Controls | Repo today |
|---|---|---|
| **A01 Broken Access Control** | Deny by default. Policy on every entry point and `Gate::forUser($actor)->authorize` inside every privileged Action. `canAccessPanel` per panel id. Ownership checked on every record read, update and delete (volunteer assignment per event, judge assignment per round). Only `coa_member` verifies, and verification routes are unreachable with PWA tokens. Judge responses use explicit allow lists. The public snapshot holds only approved versions with `release_at` in the past, filtered on the server. The access-matrix Pest dataset grows with every protected action. Outbound requests built from user input are not allowed. The only outbound targets are configured hosts (Telegram, push services, Sentry), never user-supplied URLs | Built in TB-11. Four panels, each guarded by `User::canAccessPanel` (an active account whose role maps to that panel). Privileged Actions carry `#[RequiresAbility]` and call a feature authorizer that uses `Gate::forUser($actor)` and writes an `auth.denied` row. API records are looked up through the actor and answer 404 for another actor's id. `routes/channels.php` authorises six private channel classes. `EnsureUsableStaffAccount` guards `/broadcasting/auth` and the staff photo route (SEC-11). The access-matrix tests fail the build when an ability or authenticated route has no row. The only outbound request is the password breach check (SEC-02), to a configured host |
| **A02 Security Misconfiguration** | `APP_DEBUG=false` outside local. Secure defaults for every new setting. Security headers (CSP, `X-Content-Type-Options`, `Referrer-Policy`, frame protection, HSTS) through global middleware in `bootstrap/app.php` and nginx. CORS disabled (one origin, which needs a `config/cors.php` with no allowed origins). Session cookies Secure, HttpOnly and SameSite=Lax in production. Minimal error detail to clients, full detail to logs. The health route exposes no versions or secrets | `SecurityHeaders` is global middleware (`bootstrap/app.php`) and sets `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options: DENY`, `Permissions-Policy` and a CSP by surface (SEC-03), plus HSTS on a secure request. nginx adds its own (SEC-03). `config/cors.php` covers `api/*` with no allowed origin. `config/session.php`: `http_only` true, `same_site` `lax`, lifetime 120, and `secure` defaults to true when `APP_ENV` is `production` (`SESSION_SECURE_COOKIE` overrides it). `.env.example` sets `APP_DEBUG=true` and `SESSION_SECURE_COOKIE=false` for local, so production sets `APP_DEBUG=false` (INF-09). Health routes are `/up` and `/api/v1/health`, which exposes no version |
| **A03 Software Supply Chain Failures** | No new dependency without approval. Respect `composer.lock` and `package-lock.json`. `ignore-scripts=true` in `.npmrc`. `composer audit` and `npm audit` run and any vulnerable dependency a feature touches is reported. GitHub Actions pinned by commit SHA. Dependabot or an equivalent weekly check | `.npmrc` has `ignore-scripts=true`. The workflow pins actions by SHA. `.github/dependabot.yml` covers `github-actions`, `composer` and `npm` weekly, with a 5-day cooldown and one group per ecosystem (TB-10). CI does not run the audits yet. Audits on 2026-10-09: `composer audit` found no advisories. `npm audit` found 3 critical advisories in dev tooling only (`vite-plus` 0.3.0 depends on `oxfmt`, which depends on `tinypool` 2.1.1 or older: GHSA-5gmw-xhrv-c9v3 and GHSA-85c8-ppgw-ccpr, prototype pollution leading to code execution). `npm audit --omit=dev` is clean. The fix is `vite-plus` 0.3.3 or newer, which needs approval |
| **A04 Cryptographic Failures** | Laravel hashing (`Hash`, the `hashed` cast) and `Crypt` only, no custom crypto. Judge PINs and passwords hashed at rest and shown once. Tokens and PINs from `random_int` or `Str::random`. Secrets compared with `hash_equals` or `Hash::check`. Secrets only from the environment through `config`. HTTPS everywhere | `User` casts `password` as `hashed`. `BCRYPT_ROUNDS=12`. A judge PIN is stored as `judge_assignments.pin_hash`, checked with `Hash::check`, and shown once. Generated passwords come from `PasswordGenerator`. No custom crypto |
| **A05 Injection** | Every query through Eloquent or bindings. No raw SQL built from user input. No user input in `orderBy`, column or table names without an allow list. Output encoded for its context: Blade `{{ }}` and Vue interpolation only, never `{!! !!}`, `v-html` or Filament `->html()` on user content. No user input into shell commands, file paths, Blade templates or headers. Fillable lists are explicit and models are never unguarded. Role, department, state and points are never filled from request input. Every input is validated on the server in a Form Request or a DTO (type, format, length, range, allow list). Data from the PWA outbox is untrusted | All 35 models carry an explicit `#[Fillable]` list. API input is validated in Form Requests (`Api/Requests`) and DTOs, and a raw score has one shared input pattern (`RawScore::INPUT_PATTERN`). No `{!! !!}`, `v-html` or `->html()` appears in `app/`, `resources/` or `frontend/` outside tests |
| **A06 Insecure Design** | Abuse cases are listed before coding (below). Business limits are enforced on the server: valid rank orderings, score ranges and steps, criteria weights totalling 100, non-negative non-increasing points tables, the volunteer edit window, valid state transitions only. No bulk approve. No impersonation. Points tables and the scoring format lock once a result is approved. Rate limits on sensitive and expensive actions: login, PIN attempts, writes per token, uploads | Built in TB-11. `ValidateRanking`, the Actions and the Form Requests enforce ranks, score ranges and steps, criteria weights and points tables on the server. The scoring policy locks as results arrive (D44). The state machine refuses any other transition, and there is no bulk approve or impersonation. Named limiters `uss-login`, `uss-api-write` and `uss-api-read` and the judge PIN lockout. Nginx adds request-rate zones |
| **A07 Authentication Failures** | Filament session authentication on the `web` guard for panels. Sanctum tokens with abilities and expiry for the PWAs. CSRF protection (`PreventRequestForgery`) on every state-changing session request, XSRF cookie for Inertia. Token-authenticated API routes carry no cookies. Sessions are regenerated on login and on privilege change. Deactivation revokes all tokens and sessions. Login and PIN failures return one generic message that never reveals whether an account or handle exists. Two-factor sign-in for `jpg_admin`, `ssg_officer`, `coa_member` at R2 (D34, FR-ACC-011). Idle session timeout 120 minutes (FR-ACC-012) | `FeaturePanelProvider` gives each of the four panels `PreventRequestForgery`, `AuthenticateSession` and the password-change middleware. Sanctum 4.3.3 issues the PWA tokens with abilities and an expiry (SEC-04). Revocation and sessions are SEC-11. Filament 5.10.1 ships `multiFactorAuthentication()` with app and email providers, and it is not enabled (Release 2, OI-76). `AppServiceProvider` sets the production password rule, and `ChangePasswordAction` applies it (SEC-01) |
| **A08 Software or Data Integrity Failures** | Score-sheet uploads validated by real content type (JPEG or WebP) and size (1.5 MB, 3 per result), re-encoded on the server with metadata stripped, renamed on save, stored on the private disk and served through an authorised route. Never `unserialize` untrusted data, use JSON and casts. Verify signatures on webhooks and signed URLs. The public snapshot is written with a temp file and an atomic rename. PWA updates are offered by a prompt, not applied silently | Built in TB-11. `PhotoStore` detects the real type, applies the orientation, re-encodes with GD and stores on the private disk, and photos are served only through the two authorised routes. The snapshot file is written through a temporary file, `fsync` and `rename`. The apps register the worker with `registerType: prompt`. Webhooks and signed URLs do not exist yet |
| **A09 Security Logging and Alerting Failures** | An audit row for every state change and every denied privileged attempt (actor, action, subject, before, after, reason, IP, user agent). Security events logged: failed logins, PIN lockouts, denied access, validation abuse, rate-limit hits. Secrets, tokens, PINs, passwords and unnecessary personal data are never logged. Alerts for release lag, scheduler age, queue age and failed jobs | Built in TB-11. `audit_log` is insert-only and each Action writes its row in the transaction of the change, including `auth.login_failed`, `judge.lockout` and `auth.denied`. Health raises a `health.alert` to JPG for release lag, failed jobs, a stale scheduler, a late backup and low disk space, and Verification raises the queue age alert. Sentry is not installed. Laravel Pail is installed for development |
| **A10 Mishandling of Exceptional Conditions** | Fail closed. An error never grants access, skips a check or releases a result early. A stopped scheduler freezes the public page and never leaks. Partial writes roll back. No swallowed exceptions. Timeouts, empty results, missing records, expired claims and version conflicts are handled explicitly with the documented status codes (401, 403, 409, 422) | `DB::prohibitDestructiveCommands` is on in production (`AppServiceProvider`) |

Always:

- Collect and expose only the data a feature needs. No personal data, judge identities, volunteer names or photos on the public page.
- Keep secrets out of code, logs, errors and responses.
- Share only the needed user fields in `HandleInertiaRequests`, never the whole model. As built it shares the application name only, and the public page has no user.
- Scope every route-model binding to its parent and to the actor, so a nested id cannot reach another actor's record.
- Authorise every private and presence channel in `routes/channels.php` by role and edition.
- Treat public Livewire and Filament properties as untrusted. Lock ids that must not change.
- Never run destructive commands against a non-local database.

### Notes on specific controls

| ID | Note |
|---|---|
| SEC-01 | **Password rule.** `AppServiceProvider` sets `Password::defaults()` in production to minimum 12, mixed case, letters, numbers, symbols and `uncompromised()`. It applies wherever a form or request uses `Password::default()`. `ChangePasswordAction` does (the panel change-password page and `POST /me/password`), and it also refuses a new password equal to the current one. Generated initial passwords are made by `PasswordGenerator` and are not validated against the rule. Outside production the rule is the Laravel default |
| SEC-02 | **`uncompromised()` calls `https://api.pwnedpasswords.com/range/<prefix>`** (only a 5-character hash prefix is sent) and, by framework design, treats a failed request as "not compromised" (verified in the installed `NotPwnedVerifier`). It fails open. The other password rules still apply. The university host must allow this outbound HTTPS or accept that the check is silently skipped. Add it to the host checklist |
| SEC-03 | **CSP** is rolled out in report-only mode first. As built, `SecurityHeaders` picks one of three policies by path: `api/*` (`default-src 'none'`), the panels (`jpg`, `ssg`, `coa`, `tvp` and `livewire`, which allow the inline and eval scripts that Livewire and Alpine need), and everything else, which is the public page. All three are sent as `Content-Security-Policy-Report-Only` while `uss.security.csp_report_only` is true, and the panel and public-page policies allow the Reverb WebSocket origin in `connect-src`. The PWA shells are static files that nginx serves, so `SecurityHeaders` never runs for them. `deploy/nginx/trackbase-uss.conf` sends their own report-only policy, with HSTS, Referrer-Policy, `X-Frame-Options: DENY` and `Permissions-Policy`. The nginx locations repeat HSTS and Referrer-Policy because an `add_header` in a location replaces the server-level ones. No policy was checked against a real page, so the mode stays report-only (OI-70) |
| SEC-04 | **Token lifetimes.** Volunteer 14 days. Judge: the end of the event's last session plus 6 hours, with the fallbacks of D42 for a session with no end time and for an event with no session. The instant is worked out in Asia/Manila and persisted in UTC (`TokenExpiry`), so the server ends the token when the rule says. A lost phone is handled by revoking the token. The next sync fails with 401 and the device shows which items were unsent |
| SEC-05 | **Login throttling.** 5 per minute per IP and per username. Judge PIN: 5 consecutive failures per handle, then 15 minutes. The lockout response is identical for real and unknown handles ([08-api.md](08-api.md)). The failure count of an unknown handle is remembered for 30 days, like the persisted `failed_attempts` of a real handle, so spaced attempts cannot tell the two apart (ADR-29) |
| SEC-06 | **Uploads.** Real content-type detection, not the client's `Content-Type`. Re-encode to remove metadata and any appended payload. Filenames are generated, never taken from the client |
| SEC-07 | **Admin.** At least two JPG accounts so one lockout does not stop the event |
| SEC-08 | **Secrets.** `.env` only on the server, rotated after the event |
| SEC-09 | **Backups** are encrypted and the restore is tested ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)). As built the archive is encrypted when `USS_BACKUP_ARCHIVE_PASSWORD` is set. In production with an empty value the Last backup card is Critical ("Not encrypted"), a `backup_late` alert goes to JPG, and the panel backup, `RunBackupJob` and the 15-minute queueing refuse to run (`BackupArchiveData`). The nightly scheduled `backup:run` and the restore point of `deploy.sh` still write an unencrypted archive (OI-83). No restore has been rehearsed (OI-70) |
| SEC-10 | **Immutability.** Content of result versions and entries never changes after Draft. A model-level guard and a test enforce it, and an optional database grant restricts the application user ([07-data-model.md](07-data-model.md)) |
| SEC-11 | **Sessions and account state.** Deactivation, a role change and a password reset delete the account's tokens and its rows in `sessions`, and rotate its remember token (`AccountAccessRevoker`, ADR-43). A password change from the panel ends the account's other web sessions, rotates the remember token and keeps the current session (`ChangePasswordData::keepSessionId`). A password change through the API revokes the other tokens and leaves web sessions alone. `EnsureUsableStaffAccount` answers 403 for an inactive account or one with `must_change_password` on the two routes that sit outside the panels and use a web session or a staff token: `/broadcasting/auth` and `/staff/attachments/{attachment}` (ADR-41). The session lifetime is `SESSION_LIFETIME`, 120 minutes, and no idle timeout of its own is wired (OI-78). The session cookie is Secure by default in production |

## STRIDE

| Threat | Example | Control | Test |
|---|---|---|---|
| Spoofing | A volunteer shares a token or a judge shares a PIN | Per-user tokens, token expiry, PIN lockout after 5 failures (value is a default, OI-41), SSG can reset and revoke | Feature test on lockout and revoke |
| Spoofing | Panel login brute force | Laravel rate limiter on login, strong password rule (SEC-01), two-factor for `jpg_admin`, `ssg_officer`, `coa_member` at R2 | Throttle test |
| Tampering | A volunteer edits a result after approval | The content of Approved and Locked versions is immutable. Changes only create a new version through COA ([11-verification-and-audit.md](11-verification-and-audit.md)) | State machine tests T1 to T13 |
| Tampering | A replayed offline request creates a duplicate | Idempotency key per submission with a unique index | Duplicate replay test |
| Tampering | Two COA members act at once | Optimistic concurrency with `expected_version_number`. The loser sees a conflict message | Concurrent approval test |
| Repudiation | COA denies a correction | Append-only audit rows with actor, reason, before and after, optional hash chain | Audit completeness test |
| Information disclosure | A judge sees other judges' scores | The judge API returns only own scores. Scores are stored per judge and never joined in judge endpoints | Access matrix and serialiser tests |
| Information disclosure | The public JSON reveals an unreleased result | The snapshot builder reads only the official final version whose release time has passed | Release boundary test |
| Information disclosure | Verbose errors | `APP_DEBUG=false` in production. Sentry scrubs request bodies | Config check in CI |
| Denial of service | A flood of public requests | nginx file cache and static JSON, rate limit on API zones | k6 plan ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)) |
| Denial of service | Reverb overload | The public page never opens sockets | Architecture rule |
| Elevation of privilege | An SSG user opens the COA panel | `canAccessPanel` per panel and policies per action | Access matrix test across all panels |
| Elevation of privilege | Mass assignment on role or department | Explicit DTOs, `Fillable` lists, no unguarded models | Static check and review |

## Abuse cases

| ID | Abuse | Response |
|---|---|---|
| AB1 | A department member bribes a volunteer to change a number | Volunteers cannot approve. COA sees the audit trail and the volunteer's edit window is short (10 minutes default, OI-14) |
| AB2 | A volunteer enters the wrong department | COA rejects or corrects with a reason. The correction is flagged on the version |
| AB3 | A judge tries to read other scores through the API | The endpoint does not exist. A test proves no cross-judge query |
| AB4 | A staff phone is lost | JPG or SSG revokes the token. The next sync fails with 401 and the device shows which items were unsent |
| AB5 | Someone screenshots the board early | Not preventable. The release delay applies to the system, not to people |
| AB6 | JPG impersonates a user for debugging | Not provided. It would break the audit promise. JPG resets credentials instead |
| AB7 | Someone who knows a judge handle locks that judge out by failing the PIN 5 times | The per-IP throttle slows it. SSG or JPG can unlock. The lockout is audited. Residual risk accepted for 15-minute locks |
| AB8 | A judge PIN leaks or is shared | The PIN is per judge per event, hashed, shown once, resettable by SSG, and a reset invalidates the old token. Scores are tied to the assignment, so a shared PIN is visible in the audit log |
| AB9 | A scraper hits the public snapshot at a high rate | The snapshot is public by design and holds no sensitive data. nginx serves it from disk and rate limits the zone |
| AB10 | A TVP user crafts a Livewire or API call to approve a result | `Gate::forUser($actor)->authorize` inside the Action refuses it with 403 and writes a denied-access audit row |
| AB11 | A volunteer replays an old outbox item after the result was approved | The idempotency key returns the stored response, or a 409 `version-conflict` if the scope has moved on. No second version is created |

## Release and snapshot integrity

The public snapshot is generated by one Action from the official versions, written atomically (temp file then rename), and carries `generated_at` and `version`. The scheduler `uss:release-due` runs every minute, publishes versions whose `release_at` has passed, and rebuilds the snapshot. If the scheduler stops, the page freezes and does not leak. A health check alerts JPG when the last run is older than 3 minutes ([14-public-ranking.md](14-public-ranking.md)). The payload names its edition (`edition.id`), the board route serves the file only when that id is the current public edition's, and a release run removes a file that belongs to no current snapshot (ADR-39). nginx can serve an old file for up to one scheduler tick (60 s) before that removal.

## How security is tested

| Test | Covers |
|---|---|
| Access-matrix dataset | Every role against every protected action and panel (ACL-12) |
| State machine tests | T1 to T14 guards and actors |
| Serialiser tests | No forbidden key in any judge resource |
| Idempotency and replay | Same key, same payload, different payload |
| Release boundary | Nothing before `release_at`. Rehearsal editions never released |
| Lockout and revoke | PIN lockout response is identical for real and unknown handles. Revoke ends access (`LoginJudgeActionTest`, `JudgedPathTest`). A slow trickle of failures locks an unknown handle as it locks a real one (`LoginJudgeTokenLifetimeTest`) |
| Token lifetime | A judge token for a session with no end time, or an event with no session, is stored with the UTC instant D42 names (`LoginJudgeTokenLifetimeTest`) |
| Session and account state | A deactivated account, or one that must change its password, gets 403 on `/broadcasting/auth` and the staff photo route even with a live session (`tests/Feature/Shared/EnsureUsableStaffAccountTest.php`, `StaffAttachmentAccountStateTest`). Revocation rotates the remember token and a panel password change ends the other sessions (`AccountAccessRevokerTest`, `ChangePasswordSessionsTest`). A guest on a protected `api/*` route gets 401 without an `Accept` header (`tests/Feature/Shared/GuestApiResponseTest.php`) |
| Concurrent review | A claim taken between the first read and the lock is honoured by every Verification Action (`ClaimRaceTest`) |
| Upload tests | Wrong type, oversize, more than 3 files, polyglot file |
| Header and config checks | `APP_DEBUG`, cookie flags, CSP report-only policy (`tests/Feature/Shared/SecurityHeadersTest.php`). The nginx headers have no automated check |
| Audit completeness | Every state change and every denial writes a row |
| Dependency audit | `composer audit` and `npm audit` in CI (not wired yet) |
