---
name: sems-quality-gate
description: 'Runs and fixes the SEMS quality gate at the root cause. Use when PHPStan (level max, strict rules), Rector, Pint (PSR-12 via the laravel preset), vp check (oxlint, oxfmt), vue-tsc, Vitest, Pest, a Husky hook or composer ci:check fails, or before handing back PHP or TypeScript changes. Not for writing new tests (testing-best-practices) or security review (sems-security-review).'
---

# SEMS quality gate

The gate and its parts are owned by `docs/20-testing.md#local-checks`. TST-10 to TST-13 in `docs/20-testing.md#rules` bind every fix. This skill says which command to run and how to fix a failure without weakening a check.

## Never

- Never add a PHPStan baseline, an inline `@phpstan-ignore`, a `@var` that lies, or an `ignoreErrors` entry without an identifier, a path and a written reason (TST-13).
- Never skip, weaken or delete a test, a Rector rule, a lint rule or a hook (`--no-verify`, `HUSKY=0`).
- Never run `php artisan test` or `vendor/bin/pest` with cached config: it points the tests at the local MySQL and wipes it. Run `php artisan optimize:clear` first.
- Never run `php` or `composer` from Bash. Neither is on its PATH on this machine. Use PowerShell.

## Order: narrowest first

| Step | Command (PowerShell)                                     | When                                                                               |
| ---- | -------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| 1    | `php artisan optimize:clear`                             | Before any test run                                                                |
| 2    | `php artisan test --compact <path>` or `--filter=<name>` | After each change to PHP                                                           |
| 3    | `vendor/bin/pint --dirty --format agent`                 | After any PHP edit                                                                 |
| 4    | `composer refactor:check`                                | After any PHP edit (Rector dry run)                                                |
| 5    | `composer types:check`                                   | After any PHP edit (PHPStan)                                                       |
| 6    | `npm run check`                                          | After any TS, Vue, CSS, JSON or Markdown edit (`npm run check:fix` formats)        |
| 7    | `npm run types:check`                                    | After TS or Vue edits, or a route change (it regenerates the PWA Wayfinder routes) |
| 8    | `npm test`                                               | After TS or Vue logic edits (Vitest)                                               |
| 9    | `composer ci:check`                                      | Once before the last commit of a ticket that changed code (14 to 25 minutes)       |

## Fix at the root

PHPStan (level max, `phpstan-strict-rules`, Larastan, Pest extension):

- `mixed` leaks: narrow at the boundary with `is_string`, `is_int`, `instanceof` or a typed DTO, then pass the typed value on. Form Requests return a `final readonly` DTO from `toData()`.
- Arrays: give each one a shape or a generic (`@param list<int>`, `@return array{id: int, name: string}`, `@return Collection<int, TeamData>`). Prefer a DTO over a wide shape.
- Eloquent: type relations and builders with generics (`@return BelongsTo<Edition, $this>`). Model `@property` tags come from `ide-helper:models -RW` in the pre-commit hook, so run `php artisan migrate` locally and never hand-edit them.
- Strict rules: compare booleans explicitly, no loose `==`, no `empty()` on a typed value, no dynamic call of a static method. The `staticMethod.dynamicCall` entries in `phpstan.neon` cover only the listed paths.
- An error in vendor behaviour you cannot type: read the vendor source, then ask before adding an `ignoreErrors` entry (TST-13).

Rector (`rector.php`: PHP sets, dead code, code quality, coding style, type declarations; skips `database/migrations`): accept its change with `composer rector`, then re-read the diff. If a rule is wrong for the code, restructure the code. Never add a skip.

Pint (`pint.json`, `laravel` preset, a superset of PSR-12): `vendor/bin/pint <file>` and keep the result. PSR-12 is enforced here, so no separate PSR check exists.

`vp check` (oxlint with `denyWarnings` and type-aware rules, oxfmt with 4 spaces, single quotes, width 80): `npm run check:fix`, then fix the remaining lint errors by hand. `docs/**` is not formatted.

`vue-tsc`: no `any`, no non-null assertion to silence a possibly-undefined value, typed props with `defineProps<...>()`.

Pest and Vitest failures: quote the failing assertion with `file:line`, decide whether the code or the test is wrong against the requirement id, fix that one. A test is changed only when the requirement changed.

## Windows traps

| Symptom                                                                                                                     | Fix                                                                                          |
| --------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| PHPStan workers fail with "rename ... Access is denied" on `bootstrap/cache/services.php` after `optimize:clear` (drift 52) | `php artisan package:discover` once, then rerun                                              |
| Pre-commit Pint fails with "Failed to write file", or the tree shows model docblock diffs nobody made (drift 42)            | `vendor/bin/pint <each model file>`, check `git status` is back to your change, commit again |
| The pre-commit hook refuses a partly staged file                                                                            | Stage the rest of the file or undo the unstaged part                                         |
| The Laravel Boost MCP times out (drift 13)                                                                                  | Read the installed source in `vendor/` instead of `search-docs`                              |
| A frontend change does not show                                                                                             | The owner runs `npm run dev`, or run `npm run build`                                         |

## Done when

- Every command in the order above that the change touches passes, with its counts.
- `git status` shows only the files of the change, with no hook rewrites left over.
- The report lists each command with its result and quotes any failure that is left with `file:line`.
