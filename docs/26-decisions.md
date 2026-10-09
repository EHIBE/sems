# 26 Decisions

| Field | Value |
|---|---|
| Topic | Product and process decisions that are made and binding, with where each came from |
| Answers | What was decided and by whom. Which ID a decision has. Which decisions were added after the PRD draft |
| Owns IDs | `D1` to `D37` |
| Related | [25-adrs.md](25-adrs.md) (architecture decisions), [27-open-items.md](27-open-items.md) (what is not decided) |
| Status | D1 to D17 are the confirmed decisions of the PRD interview, renumbered to the source numbering. D18 to D36 were made for TB-2 on 2026-10-09. D37 was made for TB-10 on 2026-10-09 |

A decision is changed only by a new decision that names the one it replaces. Unknowns are open items, not decisions.

## From the PRD interview (D1 to D17)

The numbering follows the source prompt (`docs/reference/trackbase-uss-prd-prompt.md`, section 7). The PRD draft had swapped D3, D4 and D5. They are restored here.

| ID | Decision | Source |
|---|---|---|
| D1 | 4 Filament 5 panels (JPG, SSG, COA, TVP) + 2 PWAs (volunteer, judge) + 1 public page | Interview round 1 |
| D2 | Departments are the 5 CHS White Wolves, BC Red Lions, CEAS Black Manta Rays, CEAT Orange Foxes and SHS Yellow Tamaraws, and they are fixed | Interview |
| D3 | Notifications through all four: in-app (Reverb), web push, Messenger or Telegram bot, email | Interview |
| D4 | Both PWAs are offline-capable | Interview |
| D5 | Hosting on a university server and domain. Specs unknown, so the docs state the absolute minimum from estimates ([infrastructure and deployment](19-infrastructure-and-deployment.md)) | Interview |
| D6 | COA is the only verifier. COA can approve, reject, or correct, always with an audit trail | Interview |
| D7 | Public delay has a fixed default, SSG can configure it | Interview |
| D8 | Judges must not see other judges' scores. TVP sees all unverified and verified scores, same as SSG. COA is the only verifier. Volunteers see their finished tasks | Interview |
| D9 | Formats are round-robin, rubric and rank-based. Mostly no elimination | Interview |
| D10 | Disqualification only if guidelines are not followed or no participant, at COA discretion. A volunteer can also record a forfeit. Forfeit gets no points | Interview |
| D11 | COA can change a rank or score for emergencies | Interview |
| D12 | Events have different rounds. Only the final ranking affects standings. Round results carry no weight | Interview |
| D13 | Points per event are set by SSG. Only final placement counts | Interview |
| D14 | Tie-break rule list is configurable | Interview |
| D15 | Judge PIN is per judge per event and SSG can reset it | Interview |
| D16 | NDDU green and gold for the interface. Department colors are for data only | Interview |
| D17 | Multi-edition support with a Rehearsal edition kind | Prompt and interview |

Renumbering map: the PRD draft's D3 (hosting) is now D5. Its D4 (notifications) is now D3. Its D5 (offline PWAs) is now D4. Nothing else in the PRD cited D3, D4 or D5.

Not decisions: the judging combination formula ("I'm not sure in this part. No guidelines as of the moment") is OI-01 and OI-02. The timeline answer "not sure, think of me" led to the one-builder planning assumption in OI-44.

## From TB-2 (D18 to D36)

| ID | Decision | Source |
|---|---|---|
| D18 | The volunteer and judge apps are standalone Vue PWAs on `/api/v1` with Sanctum tokens. The public page uses Inertia | TB-2 feature details |
| D19 | MySQL 8.4 LTS in production and local. SQLite in memory for tests | TB-2 feature details |
| D20 | University server with a VPS fallback. Laravel Cloud is not the target | TB-2 feature details |
| D21 | Migrations and factories are central in `database/`. Tests live inside `app/Features/<Feature>/Tests` | TB-2 feature details |
| D22 | Roles are `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`, `volunteer`. Judges are records with a per-event PIN | TB-2 feature details |
| D23 | The documented JS toolchain is the installed one: TypeScript 5.9, vue-tsc 2.2, Vite 8 through vite-plus 0.3, Node 22 | TB-2 feature details |
| D24 | PHPStan runs at level `max` | TB-2 feature details |
| D25 | PHPDoc is used for analyser types only. No other code comments | TB-2 feature details |
| D26 | Result versions have immutable content and a mutable lifecycle. Each lifecycle change is audited, and from the first COA action also recorded as an append-only decision | TB-2 clarification, 2026-10-09 |
| D27 | The public page survives PHP or MySQL being down through an nginx stale cache of the shell plus the static JSON snapshot | TB-2 clarification, 2026-10-09 |
| D28 | Round results are verified through the same COA state machine. `round_id` is on `result_versions`. `events.official_version_id` points to the final ranking only. The public page shows final rankings only | TB-2 clarification, 2026-10-09 |
| D29 | The public poll interval is 30 s with 15 s as the stress case. The release-to-public criterion is 120 s | TB-2 clarification, 2026-10-09 |
| D30 | One cut-line ladder on MVP-1 to MVP-8 at the Nov 20 checkpoint: 60 percent or more continue, 40 to 59 percent Fallback A, under 40 percent Fallback B. An unstable core loop at the Nov 27 freeze also triggers Fallback B | TB-2 clarification, 2026-10-09 |
| D31 | Staffing hours are re-derived from the module table. The unsupported 212 h and 150 h figures are dropped | TB-2 clarification, 2026-10-09 |
| D32 | Judge login is one login per event. Lockout counters live on `judges`. The lockout response is identical for real and unknown handles | TB-2 clarification, 2026-10-09 |
| D33 | `event_sessions.ends_at` is nullable. SSG is asked for end times (OI-52) | TB-2 clarification, 2026-10-09 |
| D34 | Two-factor sign-in applies to `jpg_admin`, `ssg_officer` and `coa_member`, at Release 2 | TB-2 clarification, 2026-10-09 |
| D35 | The PWAs call routes through Wayfinder output shared by a `frontend/packages/api-client` package | TB-2 clarification, 2026-10-09 |
| D36 | Docs live in numbered topic files `docs/NN-topic.md` with `docs/README.md` as the map. The PRD is `01-prd.md`. Historical inputs live in `docs/reference/` and never override the numbered docs | TB-2 clarification and feature details |

## From TB-10 (D37)

| ID | Decision | Source |
|---|---|---|
| D37 | Every code check runs locally before each commit and before each push, through Husky git hooks, so bad code does not reach GitHub and CI minutes are not spent on what a hook can catch. The hooks call project scripts for every code check, and hold only the commit message check and the staging guard. `composer ci:check` is the one gate, and it runs unchanged in the pre-push hook and in CI. A hook is never skipped and a check is never weakened to pass. The commit subject must be `type: [TB-#] Action item` | TB-10 feature details and clarification, 2026-10-09 |
