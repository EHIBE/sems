# 07 Data model

| Field | Value |
|---|---|
| Topic | Every table, column, key, constraint, enum, and the immutability and deletion policy |
| Answers | Which feature owns a table. What a column holds. Which rows may never change. How edition scoping works. What differs between MySQL 8.4 and SQLite |
| Owns IDs | Rules `DM-01` to `DM-13` |
| Decisions | D19, D21, D26, D28, D32, D33, D51, D79 to D81, D133, D134, D139, D148, D152, D154, D183 to D190, D192 to D199, D201, D204 to D206, D224 to D226, D229 in [26-decisions.md](26-decisions.md) |
| Related | [05-feature-map.md](05-feature-map.md) (table ownership), [11-verification-and-audit.md](11-verification-and-audit.md), [08-api.md](08-api.md) |
| Status | SEMS-82 (2026-12-05) added `push_subscriptions`, `documents`, `help_tickets`, the columns `events.side_labels`, `events.cut_size`, `rounds.weight`, `deduction_reports.direction`, `additions.deduction_report_id`, the `audit_log` triggers, and removed `public.category_filter` (section "SEMS-82 tables and columns"). Matches the 47 migrations and the models as of 2026-11-09. SEMS-81 (2026-12-04) added the Coverage tables `publication_staff`, `coverage_assignments` and `round_editorial_statuses` (`2026_12_04_031506`, `2026_12_04_031507`, `2026_12_04_031509`, four MySQL checks, enums `StaffRole` and `EditorialStatus`, D224 to D226, D229), seven audit actions and two audit subjects. SEMS-80 (2026-12-03) allowed the slide kind `upcoming_events` and inserted its built-in row (`2026_12_03_080528`, D214), added the setting key `public.category_filter` (D212) and the stored row key `category_deductions` (D215). SEMS-79 (2026-12-03) added `judging_setups.score_out_of_weight` (`2026_12_03_024822`, D201), and `category_id` with a nullable `event_id` on `deduction_reports` and `deductions` (`2026_12_03_033412`, `2026_12_03_033413`, three MySQL checks, enum `DeductionTarget`, D204). SEMS-78 (2026-12-03) added `events.has_grand_final_reset` (`2026_12_02_141812`, D192), the period settings on `events` (`2026_12_02_141814`, three MySQL checks, enum `PeriodWinnerRule`, D195), `events.one_place_per_college` (`2026_12_02_141815`, D198) and `result_entries.period_scores` (`2026_12_02_141817`, one MySQL check, D196), and allowed the format `round_robin_final` and the bracket `final` (`2026_12_02_144302`, D193). SEMS-77 (2026-12-02) added `deduction_reports.kind` and `percent_hundredths` and made `points_tenths` nullable (`2026_12_01_234358`, two MySQL checks, enum `DeductionKind`, D184, D185), `rounds.is_tiebreaker` (`2026_12_02_002334`, D187), made `awards.event_id` nullable (`2026_12_02_005707`), and added `award_places`, `award_segments` and `award_winners.place` (`2026_12_02_005709` to `005712`, D189, D190). A not-judged segment needs no column: it uses `events.is_judged` (D183). SEMS-73 (2026-12-01) added `curtain_schedules` (`2026_12_01_025607`) and `standings_curtains.follow_url` (`2026_12_01_025608`) (D177, D179); per-day points have no table (D174). SEMS-72 (2026-12-01) added `deduction_reports`, `deduction_report_photos` and `deductions.deduction_report_id` (`2026_11_30_182309` to `182311`) with two MySQL checks and the enum `DeductionReportStatus` (D167 to D171). SEMS-70 (2026-11-30) added `events.competition_format` (`2026_11_29_181424`) and the bracket placement of `rounds` (`bracket`, `bracket_round`, `bracket_position`, `is_conditional`, `2026_11_29_181426`) with four MySQL checks, and the enums `CompetitionFormat`, `BracketSide`, `MatchState` and `TeamStanding` (D148 to D154). SEMS-69 (2026-11-29) added `awards` and `award_winners` (`2026_11_29_091727`, `2026_11_29_091729`, D142, D144). SEMS-67 (2026-11-29) dropped `users.team_id` with its foreign key (`2026_11_28_160518_drop_team_id_from_users_table`, D140): a volunteer has no department and a team is now referenced by `event_entries`, additions, deductions and tie decisions only. SEMS-19 (2026-11-03) changed no schema. SEMS-45 (2026-11-12) changed no schema and added the public schedule read described under edition scoping. SEMS-33 renamed the stored staff roles and `departments` to `teams` (D55, D56) and added the branding settings (D58). SEMS-51 (2026-11-15) added `deliberations` and `deductions` (migrations `2026_11_15_040557` and `2026_11_15_040559`, D79, D80). SEMS-52 (2026-11-18) added `additions` (migration `2026_11_16_010412`, D87, D91 to D93). SEMS-57 (2026-11-22) added `audit_log.impersonator_id` (D109). SEMS-60 (2026-11-25) added no table: five Telegram setting keys and the `telegram` channel in use (D117). SEMS-67 (2026-11-28) added the round format and schedule columns, `round_sides`, the round scope of `volunteer_assignments` and the move of round sessions into rounds (migrations `2026_11_28_080931` to `080935`, D133, D134, D139). History in [30-change-log.md](30-change-log.md) sections L, M (SEMS-17), N (SEMS-18), O (SEMS-19), R (SEMS-33), AM (SEMS-67) and AT (SEMS-77) |

## Rules

| ID | Rule |
|---|---|
| DM-01 | Ids are `bigint unsigned` auto-increment. Tables have `created_at` and `updated_at` unless listed as insert-only, in which case they have `created_at` only |
| DM-02 | Time is stored in UTC and displayed in Asia/Manila. `config/app.php` keeps the timezone at UTC. Conversion happens in the presentation layer |
| DM-03 | Points are `decimal(6,1)`. Raw scores are `decimal(8,3)`. Never `float` |
| DM-04 | Soft deletes apply to `users`, `events`, `event_sessions`, `event_entries` and `teams`. Deleting any of them is blocked when results exist. As built the five tables have a `deleted_at` column, but `DeleteTeamAction` calls `forceDelete()` and relies on the foreign keys to refuse a department that is still referenced (`RecordInUseException`), and no Action deletes a user: accounts are deactivated. Changing the rule or the code is OI-112 |
| DM-05 | Every validation rule is backed by a storage constraint where the engine allows it: unique, foreign key, not null, check |
| DM-06 | Index every column used in lookups, joins and sorting. Edition-scoped lists index `edition_id` first |
| DM-07 | A unique key over a nullable column does not stop duplicates (NULLs are distinct in MySQL and SQLite). Where uniqueness must hold for NULL, a stored generated key column carries it. See the generated columns section |
| DM-08 | Check constraints are created on MySQL 8.4 only, through `DB::statement` behind a `DB::getDriverName() === 'mysql'` guard, because SQLite cannot add them after table creation. The same rule is also validated in the Action and covered by a test. The tables that carry them are listed under [Check constraints](#check-constraints) |
| DM-09 | Content of result versions, result entries, verification decisions, locked judge scores, tie decisions and audit rows is append-only. Lifecycle columns on `result_versions` are the only mutable columns on those tables. New rows supersede (D26) |
| DM-10 | Edition-specific tables carry `edition_id` directly or through a parent. Every edition-specific query is scoped to an edition |
| DM-11 | Foreign keys across features are allowed. Eloquent relations across features are not ([05-feature-map.md](05-feature-map.md)) |
| DM-12 | Migrations are reversible, live in `database/migrations`, are created with `php artisan make:migration`, and are never edited after they have been applied. They must run on MySQL 8.4 and SQLite without engine-specific SQL, unless wrapped in a driver guard |
| DM-13 | Inspect the live schema (`php artisan db:table <table>` or the Boost `database-schema` tool) before writing a migration or model |

## Overview: relationships between tables

Attributes are left out here. They are in the cluster diagrams and the dictionary below. Framework tables (`jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks`, `sessions`, `password_reset_tokens`) and Laravel's standard `notifications` table are not drawn. `notification_log` has polymorphic recipients, so its only foreign key is the optional edition. `notification_preferences` and `push_subscriptions` are Release 2, are not built and are not drawn.

```mermaid
erDiagram
    TEAMS |o--o{ USERS : "optional team"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : tokenable
    EDITIONS ||--o{ EVENTS : has
    EDITIONS ||--o{ TIE_BREAK_RULES : orders
    EDITIONS ||--o{ EDITION_CATEGORY_WEIGHTS : weights
    EDITIONS |o--o{ SETTINGS : scopes
    EDITIONS ||--o{ STANDING_SNAPSHOTS : computes
    EDITIONS ||--o{ PUBLISHED_SNAPSHOTS : publishes
    EDITIONS ||--o{ TIE_DECISIONS : records
    EDITIONS ||--o| DELIBERATIONS : deliberates
    EDITIONS ||--o{ DEDUCTIONS : scopes
    EDITIONS |o--o{ AUDIT_LOG : scopes
    EDITIONS |o--o{ NOTIFICATION_LOG : scopes
    USERS ||--o{ TIE_DECISIONS : decided_by
    DELIBERATIONS ||--o{ DEDUCTIONS : holds
    EDITIONS ||--o{ ADDITIONS : scopes
    EVENTS |o--o{ DEDUCTIONS : "deducted in"
    CATEGORIES |o--o{ DEDUCTIONS : "deducted in total"
    TEAMS ||--o{ DEDUCTIONS : "deducted from"
    USERS ||--o{ DELIBERATIONS : "started_by, finalized_by"
    USERS ||--o{ DEDUCTIONS : "recorded_by, removed_by"
    CATEGORIES ||--o{ EVENTS : classifies
    CATEGORIES |o--o{ TIE_BREAK_RULES : "param"
    CATEGORIES ||--o{ EDITION_CATEGORY_WEIGHTS : weighted
    EVENTS |o--o{ TIE_BREAK_RULES : "param"
    VENUES |o--o{ EVENT_SESSIONS : hosts
    EVENTS ||--o{ EVENT_SESSIONS : schedules
    EVENT_SESSIONS ||--o{ SCHEDULE_CHANGES : logs
    USERS ||--o{ SCHEDULE_CHANGES : changed_by
    EVENTS ||--o{ EVENT_ENTRIES : includes
    TEAMS ||--o{ EVENT_ENTRIES : competes
    EVENTS ||--o{ POINTS_TABLE_ROWS : defines
    EVENTS ||--o{ VOLUNTEER_ASSIGNMENTS : assigns
    USERS ||--o{ VOLUNTEER_ASSIGNMENTS : works
    EVENTS ||--o{ ROUNDS : has
    EVENTS ||--o{ RESULT_VERSIONS : versions
    ROUNDS |o--o{ RESULT_VERSIONS : "round scope"
    RESULT_VERSIONS |o--o{ RESULT_VERSIONS : reopened_from
    EVENTS |o--o| RESULT_VERSIONS : "official final"
    ROUNDS |o--o| RESULT_VERSIONS : "official round"
    USERS |o--o{ RESULT_VERSIONS : created_by
    RESULT_VERSIONS ||--o{ RESULT_ENTRIES : ranks
    EVENT_ENTRIES ||--o{ RESULT_ENTRIES : ranked
    RESULT_VERSIONS ||--o{ ATTACHMENTS : evidence
    FORFEIT_REPORTS |o--o{ ATTACHMENTS : evidence
    EVENTS ||--o{ FORFEIT_REPORTS : reports
    EVENT_ENTRIES ||--o{ FORFEIT_REPORTS : concerns
    USERS ||--o{ FORFEIT_REPORTS : reported_by
    USERS ||--o{ IDEMPOTENCY_KEYS : actor
    RESULT_VERSIONS ||--o| VERIFICATION_CLAIMS : claimed
    RESULT_VERSIONS ||--o{ VERIFICATION_DECISIONS : decided
    USERS ||--o{ VERIFICATION_CLAIMS : claims
    USERS |o--o{ VERIFICATION_DECISIONS : decides
    EVENTS ||--o| JUDGING_SETUPS : judged_by
    JUDGING_SETUPS ||--o{ CRITERIA : defines
    JUDGING_SETUPS ||--o{ JUDGE_ASSIGNMENTS : uses
    JUDGES ||--o{ JUDGE_ASSIGNMENTS : assigned
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_SCORES : gives
    ROUNDS ||--o{ JUDGE_SCORES : scored_in
    EVENT_ENTRIES ||--o{ JUDGE_SCORES : scored
    CRITERIA ||--o{ JUDGE_SCORES : on
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_ROUND_LOCKS : locks
    ROUNDS ||--o{ JUDGE_ROUND_LOCKS : locked
    ROUNDS ||--o{ TABULATIONS : tabulated
    RESULT_VERSIONS ||--o| TABULATIONS : produces
    USERS |o--o{ JUDGE_ROUND_LOCKS : unlocked_by
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_TALLY_PHOTOS : evidence
    ROUNDS ||--o{ JUDGE_TALLY_PHOTOS : for_round
    USERS ||--o{ JUDGE_TALLY_PHOTOS : entered_by
    JUDGE_ASSIGNMENTS ||--o{ UNLOCK_REQUESTS : asks
    ROUNDS ||--o{ UNLOCK_REQUESTS : for_round
    USERS ||--o{ UNLOCK_REQUESTS : requested_by
    USERS |o--o{ UNLOCK_REQUESTS : answered_by
```

## Cluster diagrams with keys

Only primary keys, foreign keys, unique keys and the columns that explain a relationship are shown. Full columns are in the dictionary.

### Foundation and configuration

```mermaid
erDiagram
    USERS {
        bigint id PK
        string username UK
        string email UK "nullable"
        string role "Role enum"
        bigint team_id FK "nullable"
        boolean active
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type "user or judge"
        bigint tokenable_id
        string token UK
        datetime expires_at
    }
    EDITIONS {
        bigint id PK
        string kind "real or rehearsal"
        string status "draft, active, closed"
        int release_delay_minutes
        string overall_scoring_method "accumulated or percentage"
        tinyint active_real_slot UK "generated"
    }
    EDITION_CATEGORY_WEIGHTS {
        bigint id PK
        bigint edition_id FK "UK with category_id"
        bigint category_id FK
        decimal weight
    }
    TIE_BREAK_RULES {
        bigint id PK
        bigint edition_id FK
        smallint position
        string rule_type
        bigint param_event_id FK "nullable"
        bigint param_category_id FK "nullable"
    }
    SETTINGS {
        bigint id PK
        bigint edition_id FK "nullable"
        bigint edition_scope "generated"
        string key
    }
    TEAMS {
        bigint id PK
        string code UK
    }
    CATEGORIES {
        bigint id PK
        string slug UK
    }
    VENUES {
        bigint id PK
        string name UK
    }
    TEAMS |o--o{ USERS : "optional"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : tokenable
    EDITIONS ||--o{ TIE_BREAK_RULES : orders
    EDITIONS ||--o{ EDITION_CATEGORY_WEIGHTS : weights
    CATEGORIES ||--o{ EDITION_CATEGORY_WEIGHTS : weighted
    EDITIONS |o--o{ SETTINGS : scopes
    CATEGORIES |o--o{ TIE_BREAK_RULES : param
```

### Events and schedule

```mermaid
erDiagram
    EVENTS {
        bigint id PK
        bigint edition_id FK
        bigint category_id FK
        string name "UK with edition_id"
        string scoring_format
        bigint official_version_id FK "nullable, final ranking"
    }
    EVENT_SESSIONS {
        bigint id PK
        bigint event_id FK
        bigint venue_id FK "nullable"
        datetime starts_at
        datetime ends_at "nullable"
    }
    EVENT_ENTRIES {
        bigint id PK
        bigint event_id FK
        bigint team_id FK
        string label "nullable"
    }
    POINTS_TABLE_ROWS {
        bigint id PK
        bigint event_id FK
        smallint rank
        decimal points
    }
    VOLUNTEER_ASSIGNMENTS {
        bigint id PK
        bigint event_id FK
        bigint round_id FK "nullable, null is the whole event"
        bigint user_id FK
        boolean is_primary
        bigint scope_key "generated, 0 for whole event"
    }
    SCHEDULE_CHANGES {
        bigint id PK
        bigint event_session_id FK
        bigint changed_by FK
    }
    ROUNDS {
        bigint id PK
        bigint event_id FK
        smallint sequence
        string kind "informational or judged"
        string format "match or ranked"
        bigint venue_id FK "nullable"
        datetime starts_at "nullable"
        bigint official_version_id FK "nullable"
    }
    ROUND_SIDES {
        bigint id PK
        bigint round_id FK
        tinyint side "1 or 2, UK with round_id"
        bigint event_entry_id FK "nullable"
        bigint source_round_id FK "nullable"
        string source_outcome "nullable, winner or loser"
    }
    EDITIONS ||--o{ EVENTS : has
    CATEGORIES ||--o{ EVENTS : classifies
    EVENTS ||--o{ EVENT_SESSIONS : schedules
    VENUES |o--o{ EVENT_SESSIONS : hosts
    EVENTS ||--o{ EVENT_ENTRIES : includes
    TEAMS ||--o{ EVENT_ENTRIES : competes
    EVENTS ||--o{ POINTS_TABLE_ROWS : defines
    EVENTS ||--o{ VOLUNTEER_ASSIGNMENTS : assigns
    USERS ||--o{ VOLUNTEER_ASSIGNMENTS : works
    EVENT_SESSIONS ||--o{ SCHEDULE_CHANGES : logs
    EVENTS ||--o{ ROUNDS : has
    VENUES |o--o{ ROUNDS : hosts
    ROUNDS ||--o{ ROUND_SIDES : "match sides"
    EVENT_ENTRIES |o--o{ ROUND_SIDES : plays
    ROUNDS |o--o{ ROUND_SIDES : "feeds winner or loser"
    ROUNDS |o--o{ VOLUNTEER_ASSIGNMENTS : scopes
```

### Results and verification

```mermaid
erDiagram
    RESULT_VERSIONS {
        bigint id PK
        bigint event_id FK
        bigint round_id FK "nullable, null means final ranking"
        bigint scope_key "generated, 0 for final"
        int version_number "unique per event and scope_key"
        string state "lifecycle, mutable"
        uuid client_uuid UK "nullable"
        bigint reopened_from_id FK "nullable"
        bigint created_by FK "nullable, null means system"
    }
    RESULT_ENTRIES {
        bigint id PK
        bigint result_version_id FK
        bigint event_entry_id FK
        string status
        smallint rank "nullable"
    }
    ATTACHMENTS {
        bigint id PK
        bigint result_version_id FK "nullable"
        bigint forfeit_report_id FK "nullable"
        char sha256
    }
    FORFEIT_REPORTS {
        bigint id PK
        bigint event_id FK
        bigint event_entry_id FK
        bigint reported_by FK
    }
    IDEMPOTENCY_KEYS {
        bigint id PK
        uuid key UK
        bigint actor_id FK
    }
    VERIFICATION_CLAIMS {
        bigint id PK
        bigint result_version_id FK "UK"
        bigint claimed_by FK
    }
    VERIFICATION_DECISIONS {
        bigint id PK
        bigint result_version_id FK
        bigint decided_by FK "nullable"
        string decision
    }
    EVENTS ||--o{ RESULT_VERSIONS : versions
    ROUNDS |o--o{ RESULT_VERSIONS : "round scope"
    RESULT_VERSIONS |o--o{ RESULT_VERSIONS : reopened_from
    RESULT_VERSIONS ||--o{ RESULT_ENTRIES : ranks
    EVENT_ENTRIES ||--o{ RESULT_ENTRIES : ranked
    RESULT_VERSIONS ||--o{ ATTACHMENTS : evidence
    FORFEIT_REPORTS |o--o{ ATTACHMENTS : evidence
    EVENTS ||--o{ FORFEIT_REPORTS : reports
    USERS ||--o{ IDEMPOTENCY_KEYS : actor
    RESULT_VERSIONS ||--o| VERIFICATION_CLAIMS : claimed
    RESULT_VERSIONS ||--o{ VERIFICATION_DECISIONS : decided
    USERS ||--o{ VERIFICATION_DECISIONS : decides
```

### Judging

```mermaid
erDiagram
    JUDGES {
        bigint id PK
        string handle UK
        tinyint failed_attempts
        datetime locked_until "nullable"
    }
    JUDGING_SETUPS {
        bigint id PK
        bigint event_id FK "UK"
        string method
    }
    CRITERIA {
        bigint id PK
        bigint judging_setup_id FK
        smallint sequence
        decimal weight
    }
    JUDGE_ASSIGNMENTS {
        bigint id PK
        bigint judging_setup_id FK
        bigint judge_id FK
        string pin_hash
        datetime removed_at "nullable"
    }
    JUDGE_SCORES {
        bigint id PK
        bigint judge_assignment_id FK
        bigint round_id FK
        bigint event_entry_id FK
        bigint criterion_id FK
        smallint revision
        decimal value
    }
    JUDGE_ROUND_LOCKS {
        bigint id PK
        bigint judge_assignment_id FK
        bigint round_id FK
        smallint revision
        datetime locked_at
        datetime unlocked_at "nullable"
    }
    TABULATIONS {
        bigint id PK
        bigint round_id FK
        bigint result_version_id FK
        char inputs_hash
    }
    JUDGE_TALLY_PHOTOS {
        bigint id PK
        bigint judge_assignment_id FK
        bigint round_id FK
        bigint entered_by FK
        char sha256
    }
    UNLOCK_REQUESTS {
        bigint id PK
        bigint judge_assignment_id FK
        bigint round_id FK
        bigint requested_by FK
        bigint answered_by FK "nullable"
        string status "pending, approved, declined"
    }
    EVENTS ||--o| JUDGING_SETUPS : judged_by
    JUDGING_SETUPS ||--o{ CRITERIA : defines
    JUDGING_SETUPS ||--o{ JUDGE_ASSIGNMENTS : uses
    JUDGES ||--o{ JUDGE_ASSIGNMENTS : assigned
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_SCORES : gives
    ROUNDS ||--o{ JUDGE_SCORES : scored_in
    EVENT_ENTRIES ||--o{ JUDGE_SCORES : scored
    CRITERIA ||--o{ JUDGE_SCORES : on
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_ROUND_LOCKS : locks
    ROUNDS ||--o{ JUDGE_ROUND_LOCKS : locked
    ROUNDS ||--o{ TABULATIONS : tabulated
    RESULT_VERSIONS ||--o| TABULATIONS : produces
    JUDGE_ASSIGNMENTS ||--o{ JUDGE_TALLY_PHOTOS : evidence
    ROUNDS ||--o{ JUDGE_TALLY_PHOTOS : for_round
    JUDGE_ASSIGNMENTS ||--o{ UNLOCK_REQUESTS : asks
    ROUNDS ||--o{ UNLOCK_REQUESTS : for_round
```

### Standings, publication, audit and notifications

```mermaid
erDiagram
    STANDING_SNAPSHOTS {
        bigint id PK
        bigint edition_id FK
        string view "official, projected, released"
        datetime computed_at
        char inputs_hash
    }
    TIE_DECISIONS {
        bigint id PK
        bigint edition_id FK
        bigint decided_by FK
    }
    DELIBERATIONS {
        bigint id PK
        bigint edition_id FK "UK"
        string status "in_deliberation, finalized"
        bigint started_by FK
        bigint finalized_by FK "nullable"
    }
    DEDUCTIONS {
        bigint id PK
        bigint edition_id FK
        bigint deliberation_id FK
        bigint event_id FK "nullable"
        bigint category_id FK "nullable"
        bigint team_id FK
        int points_tenths
        bigint recorded_by FK
        bigint removed_by FK "nullable"
    }
    ADDITIONS {
        bigint id PK
        bigint edition_id FK
        bigint team_id FK
        bigint event_id FK "nullable"
        int points_tenths
        date awarded_on
        string active_key "UK, nullable"
        bigint recorded_by FK
        bigint removed_by FK "nullable"
    }
    AWARDS {
        bigint id PK
        bigint edition_id FK
        bigint event_id FK "nullable"
        int points_tenths
        string active_key "UK, nullable"
    }
    AWARD_PLACES {
        bigint id PK
        bigint award_id FK "UK with place"
        tinyint place
        int points_tenths
    }
    AWARD_SEGMENTS {
        bigint id PK
        bigint award_id FK "UK with event_id"
        bigint event_id FK
        smallint weight_hundredths
    }
    AWARD_WINNERS {
        bigint id PK
        bigint award_id FK
        bigint team_id FK
        tinyint place
        bigint deliberation_id FK
        bigint addition_id FK "UK, nullable"
        json winner_names
        string active_key "UK with place, nullable"
    }
    PUBLISHED_SNAPSHOTS {
        bigint id PK
        bigint edition_id FK
        int version "UK with edition_id"
    }
    AUDIT_LOG {
        bigint id PK
        bigint edition_id FK "nullable"
        string action
        string subject_type
        bigint subject_id
    }
    NOTIFICATION_LOG {
        bigint id PK
        bigint edition_id FK "nullable"
        string channel
        string recipient_type
        bigint recipient_id "nullable"
        bigint subject_id "nullable"
    }
    EDITIONS ||--o{ STANDING_SNAPSHOTS : computes
    EDITIONS ||--o{ TIE_DECISIONS : records
    EDITIONS ||--o| DELIBERATIONS : deliberates
    EDITIONS ||--o{ DEDUCTIONS : scopes
    DELIBERATIONS ||--o{ DEDUCTIONS : holds
    EDITIONS ||--o{ AWARDS : catalogues
    AWARDS ||--o{ AWARD_WINNERS : "won by"
    AWARDS ||--o{ AWARD_PLACES : "ranks by"
    AWARDS ||--o{ AWARD_SEGMENTS : "weighs"
    DELIBERATIONS ||--o{ AWARD_WINNERS : assigns
    AWARD_WINNERS |o--o| ADDITIONS : "points as"
    EDITIONS ||--o{ PUBLISHED_SNAPSHOTS : publishes
    EDITIONS |o--o{ AUDIT_LOG : scopes
    EDITIONS |o--o{ NOTIFICATION_LOG : scopes
    USERS ||--o{ TIE_DECISIONS : decided_by
```

## Data dictionary

`PK` primary key, `FK` foreign key, `UK` unique. "Null" is `yes` when the column accepts NULL. Standard columns (`id`, `created_at`, `updated_at`) are implied unless the table is marked insert-only. Types are Laravel schema types. Values for enum columns are in the enums section. Every foreign key is a plain `references` constraint with no cascade, so a parent row with children cannot be deleted, except `standings_curtains.edition_id`, `curtain_schedules.edition_id` (SEMS-73) and `awards.event_id` (SEMS-69), which cascade. Insert-only tables have `created_at` only (set by the database; as built most Actions and writers pass `created_at` from the injected `Clock`, and the database default is the fallback), except `audit_log`, which has `occurred_at`, and `verification_claims` and `judge_round_locks`, which have their own time columns and no standard timestamps. `unlock_requests` and `idempotency_keys` also have `created_at` only, although an unlock request is updated once when a tabulator answers it.

### Accounts

**`users`** (starter table, changed by migration `000200_add_accounts_columns_to_users_table`)

| Column | Type | Null | Notes |
|---|---|---|---|
| `name` | string | no | |
| `username` | string | no | UK. Login name. Stored lowercase, 3 to 64 characters of `a-z 0-9 . _ -`, enforced by the Accounts Actions. The migration adds the column nullable, fills existing rows with `user{id}`, then makes it `not null` |
| `email` | string | yes | UK. Relaxed from `not null` by the migration. Required for staff roles by validation. Volunteers have none by default |
| `email_verified_at` | timestamp | yes | Starter column, unused |
| `password` | string | no | `hashed` cast. Initial passwords are generated and shown in the credential modal, reopenable for 30 minutes from an encrypted cache entry (D166) |
| `remember_token` | string | yes | Starter column |
| `role` | string | no | `Role` enum, exactly one per user (FR-ACC-001). Default `volunteer`. Index. Migration `2026_11_08_181246` moved the stored `jpg_admin`, `ssg_officer`, `coa_member` and `tvp_staff` to `admin`, `organizer`, `tabulator` and `publication` (reversible, D55). A `users.role` column was built, not `spatie/laravel-permission` (OI-56 stays open) |
| `active` | boolean | no | Default true. Deactivation revokes all tokens and ends sessions (FR-ACC-010) |
| `must_change_password` | boolean | no | Default true for generated passwords (FR-ACC-008) |
| `deleted_at` | timestamp | yes | Soft delete, blocked when results exist |

**`personal_access_tokens`** (Sanctum standard columns, migration `000210`)

| Column | Type | Null | Notes |
|---|---|---|---|
| `tokenable_type`, `tokenable_id` | string, bigint | no | Morph to `User` (volunteers) or `Judge` (judge tokens). Indexed together |
| `name` | text | no | `volunteer-pwa` or `judge-pwa` |
| `token` | string(64) | no | UK, hashed by Sanctum. The plain text carries the prefix `sems_` and is shown once |
| `abilities` | text | yes | `volunteer`, or `judge:event:{id}` |
| `last_used_at` | timestamp | yes | |
| `expires_at` | timestamp | yes | Index. Volunteer tokens: login time plus 14 days. Judge tokens: the latest end over the event's sessions and rounds plus 6 hours (FR-ACC-005, FR-ACC-006; rounds since SEMS-67, D138). A slot with no end time counts as 23:59:59 of its start day in Asia/Manila, and an event with no session or scheduled round uses the current day. The base is worked out in Asia/Manila and the stored value is UTC like every timestamp (D42). A judge login whose computed expiry is already past is answered like a wrong PIN |

Other starter tables owned by no feature: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### Editions

**`editions`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `name` | string | no | Editable by the organizer (FR-SET-001) |
| `year` | smallint | no | |
| `starts_on`, `ends_on` | date | no | |
| `status` | string | no | `EditionStatus` |
| `kind` | string | no | `EditionKind` |
| `release_delay_minutes` | unsigned smallint | no | Default 120 |
| `overall_scoring_method` | string(20) | no | `OverallScoringMethod`, default `accumulated`. MySQL check `editions_overall_scoring_method`. Set only on the organizer page "Overall scoring", locked at the first approved final ranking of the edition (FR-SET-010, D51). Migration `2026_11_02_092123` |
| `active_real_slot` | unsigned tinyint | yes | Stored generated: 1 when `kind = real` and `status = active`, else NULL. Unique, so at most one active real edition exists (FR-EVT-002). Index (`kind`, `status`) |

**`tie_break_rules`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions` |
| `position` | unsigned smallint | no | UK (`edition_id`, `position`). `total_points` is always position 1 |
| `rule_type` | string | no | `TieRuleType` |
| `param_event_id` | bigint | yes | FK `events`. Set only for `event_rank` |
| `param_category_id` | bigint | yes | FK `categories`. Set only for `category_points`. MySQL check `tie_break_rules_single_parameter`: the parameter that matches `rule_type` is the only one set, and neither is set for the other rule types |

**`edition_category_weights`** (migration `2026_11_02_092125`). The category weights of an edition that uses the `percentage` method ([09-scoring-rules.md](09-scoring-rules.md#overall-standings)). Owned by Editions.

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions`. UK (`edition_id`, `category_id`) |
| `category_id` | bigint | no | FK `categories`. Deleting a category that carries a weight is refused (`RecordInUseException`, 422) |
| `weight` | decimal(5,2) | no | Percent. MySQL check `edition_category_weights_weight_range` (`weight > 0` and `weight <= 100`). The total of exactly 100.00 and a weight for every category with a scored event are validated in the Action (they span rows) |

Rules for the overall scoring column and the weights:

- An `accumulated` edition has no weight rows. Switching back to `accumulated` deletes them.
- A save replaces every weight row of the edition in one transaction, after locking the edition row.
- The save writes one `edition.updated` audit row. `before` and `after` hold `{overall_scoring: {method, weights: {category_id: "25.00"}}}`, and the reason is `overall scoring replaced`.
- A save refused by the lock writes `auth.denied` with the edition as subject and the reason `editions.overall_scoring.manage: locked after an approved result`.
- Saving the same method and weights again changes nothing and writes no audit row.

### Directory

**`teams`**: `code` string UK, `name`, `squad_name` (labelled "Squad name"), `color_fill`, `color_text`, `color_outline` (nullable), `logo_path` (nullable). Soft deletes. Until SEMS-33 the table was `departments` and `squad_name` was `team_name` (migration `2026_11_08_183750`, reversible, D56). The NDDU deployment's teams are its academic departments. Since SEMS-59 `TeamSeeder` sets `logo_path` to `images/teams/<code>.webp` (a 256 px WebP in `public/images/teams`, made from the owner's files in `docs/logos`) only where it is empty, and no form edits it. `TeamData::logoUrl()` returns `/images/teams/<code>.webp` only for a path of that shape, else null (D116).

**`categories`**: `slug` string UK, `name`, `color_token`, `sort` unsigned smallint. Categories are data, not an enum, because the two reference schedules use different category sets ([29-reference-data.md](29-reference-data.md)). A category that an edition category weight references cannot be deleted (the foreign key refuses it).

**`venues`**: `name` string UK, `notes` text nullable.

### Events

**`events`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions`. UK (`edition_id`, `name`). Index (`edition_id`, `category_id`). See OI-54 for the duplicate-name rule |
| `category_id` | bigint | no | FK `categories` |
| `name` | string | no | |
| `scoring_format` | string | no | `ScoringFormat`. How a place becomes points. `round_robin` stays for old rows and is hidden from the form (D148) |
| `competition_format` | string | no | `CompetitionFormat`, default `final_ranking` for every event (SEMS-70, `2026_11_29_181424`). How teams reach their place: one final ranking, or a round robin or bracket the system builds. A judged event must stay `final_ranking`. Cannot change once the event has a result version or a forfeit report (Action rule, D148). MySQL check `events_competition_format_valid` |
| `has_grand_final_reset` | boolean | no | Default true (SEMS-78, `2026_12_02_141812`, D192). Read by double elimination when the bracket is built; false plans no Grand Final Reset. Locked once the event has a result version |
| `period_count` | unsigned tinyint | no | Default 0 (SEMS-78, `2026_12_02_141814`, D195). Periods per match, 0 to 9; 0 means no period scores. MySQL check `events_period_counts_valid` |
| `final_period_count` | unsigned tinyint | no | Default 0. Periods in the deciding match, 1 to 9 when `period_count` is above 0, else 0 (MySQL check `events_period_counts_valid`) |
| `period_label` | string(20) | yes | Such as Set, Game, Quarter or Inning. Required when there are periods (MySQL check `events_period_label_set`); letters, numbers, spaces, hyphens, dots and apostrophes in the Action |
| `extra_period_label` | string(20) | yes | Optional name of the one extra period, such as DreamBreaker or Overtime. Null when there are no periods |
| `period_winner_rule` | string(20) | no | `PeriodWinnerRule`, default `most_periods_won` (MySQL check `events_period_winner_rule_known`). The reset and every period column lock once the event has a result version (`EventHasResultsException::forMatchSettings`) |
| `is_scored`, `is_judged` | boolean | no | `is_scored = false` keeps ceremonies and masses on the schedule without result entry (FR-EVT-013) |
| `is_open_to_public` | boolean | no | Default true. False tags the event "Closed to the public" on the public schedule (SEMS-71, `2026_11_30_100525`, D163) |
| `releases_results` | boolean | no | Default true. False withholds the approved result for good; it still counts toward the standings (D163) |
| `is_pageant` | boolean | no | Default false. A pageant has segments and no rounds, sessions or judges of its own (SEMS-71, `2026_11_30_100523`, D158) |
| `parent_event_id` | bigint | yes | FK `events` (restrict). Set only on a segment; one level, so the parent is a pageant and a segment is never a pageant (MySQL check `events_segment_shape`) |
| `segment_weight` | decimal(5,2) | yes | Percent, above 0 and at most 100, set only on a segment. The segments of a pageant total exactly 100, checked under a row lock in `SaveSegmentsAction` (D160) |
| `tie_policy` | string | no | `TiePolicy`, default `average` |
| `one_place_per_college` | boolean | no | Default false (SEMS-78, `2026_12_02_141815`, D198). Only the best placed entry of each college keeps a place and points, applied in the standings input. Locked once the final ranking is approved |
| `forfeit_policy` | string | no | `ForfeitPolicy`, default `close_gap` |
| `round_rule` | string | no | `RoundRule`, default `none` |
| `release_delay_override` | unsigned smallint | yes | Minutes. Overrides the edition delay |
| `official_version_id` | bigint | yes | FK `result_versions`. Points at the official **final ranking** version only (D28). Mutable pointer |
| `locked_at` | timestamp | yes | Set when a tabulator locks the event |
| `deleted_at` | timestamp | yes | Soft delete |

**`event_session_entries`** (SEMS-59, D116): the entries that play in a session, so the public schedule shows a game as "BC vs CEAT". A session with no row here is played by every entry of its event.

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_session_id` | bigint | no | FK `event_sessions`, cascade on delete. Unique with `event_entry_id` |
| `event_entry_id` | bigint | no | FK `event_entries`, cascade on delete. Indexed. `SaveSessionAction` accepts only entries of the session's own event. A soft-deleted entry drops out of the schedule because the read joins through `EventEntry` |

**`event_sessions`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_id` | bigint | no | FK `events` |
| `venue_id` | bigint | yes | FK `venues`. Nullable because a source schedule row can lack a venue (SIDHI Likas Teatro) |
| `starts_at` | timestamp | no | Index (`event_id`, `starts_at`) and (`starts_at`) |
| `ends_at` | timestamp | yes | Nullable because FLORA lists only a start time (D33). See OI-52 |
| `label` | string | yes | For example "Day 1 opening". Since SEMS-67 a round carries its own time, so a session is for an event without rounds or a production session (D133). The move migration soft-deleted each session whose label was the name of a round of its event |
| `day_number` | decimal(3,1) | yes | Decimal because SIDHI has Day 0.5 |
| `deleted_at` | timestamp | yes | Soft delete |

**`event_entries`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_id` | bigint | no | FK `events` |
| `team_id` | bigint | no | FK `teams`. Named `department_id` until SEMS-33. On MySQL the constraint keeps the name `event_entries_department_id_foreign` (OI-145) |
| `label` | string | yes | Distinguishes several entries of one team |
| `label_key` | string | yes (live schema) | Stored generated `COALESCE(label, '')`. The live schema marks it nullable, and the `COALESCE` means it is never NULL in practice. UK (`event_id`, `team_id`, `label_key`) |
| `participant_names` | text | yes | Not used unless the organizer supplies rosters (OI-40). Personal data, see [18-privacy.md](18-privacy.md) |
| `deleted_at` | timestamp | yes | Soft delete |

**`points_table_rows`**: `event_id` FK, `rank` unsigned smallint, `points` decimal(6,1). UK (`event_id`, `rank`). MySQL check `points_table_rows_points_non_negative` (`points >= 0`). Contiguity from 1 and non-increasing order are validated in the Action (they span rows).

**`volunteer_assignments`**: `event_id` FK, `round_id` FK `rounds` nullable (SEMS-67, D134: a round assignment covers that round only; NULL is the whole event, which covers the final ranking and an event without rounds), `user_id` FK, `is_primary` boolean, `primary_slot` tinyint stored generated (1 when `is_primary`, else NULL), `scope_key` generated `COALESCE(round_id, 0)` (stored on MySQL, virtual on SQLite, D139). UK (`event_id`, `scope_key`, `user_id`) and UK (`event_id`, `scope_key`, `primary_slot`), so each scope has at most one primary volunteer. Index (`user_id`, `round_id`). The `round_id` key has no cascade, because MySQL forbids a cascading foreign key on the base column of a stored generated column, so deleting a round that has assignments is refused as in use (D139). Before SEMS-67 the keys were UK (`event_id`, `user_id`) and UK (`event_id`, `primary_slot`). A rollback folds the round rows of a volunteer into one whole-event row per event and drops the primary flag of a round row, so no assignment is lost.

**`schedule_changes`** (insert-only): `event_session_id` FK, `changed_by` FK `users`, `before` json, `after` json (both not null). Index (`event_session_id`).

### Scoring

**`rounds`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_id` | bigint | no | FK `events` |
| `name` | string | no | A blank name on the form saves "Round {sequence}" (SEMS-67) |
| `sequence` | unsigned smallint | no | UK (`event_id`, `sequence`) |
| `kind` | string | no | `RoundKind` |
| `format` | string | no | `RoundFormat`, default `ranked`. A `match` round is one head-to-head game with two rows in `round_sides`. A judged round is never a match. Locked once the event has results (D133) |
| `venue_id` | bigint | yes | FK `venues` (SEMS-67) |
| `starts_at`, `ends_at` | timestamp | yes | UTC (DM-02). An end needs a start. Two rounds of one event may not overlap at one venue (Action rule). Index (`event_id`, `starts_at`) and (`starts_at`) (SEMS-67) |
| `day_number` | decimal(3,1) | yes | As on `event_sessions` (SEMS-67) |
| `official_version_id` | bigint | yes | FK `result_versions`. The official version of this round. Mutable pointer |
| `entry_order` | json | yes | Ordered list of `event_entries` ids that sets the performance order (FR-JDG-007). Validated in the Action. If per-entry round state is needed later, a `round_entries` table replaces it |
| `bracket` | string | yes | `BracketSide` of a generated round (SEMS-70, `2026_11_29_181426`, D148). Null for a hand-made round. UK (`event_id`, `bracket`, `bracket_round`, `bracket_position`), so a replayed build cannot write a match twice |
| `bracket_round` | unsigned tinyint | yes | The round within its bracket, 1 to 127 (MySQL check). Set only with `bracket` |
| `bracket_position` | unsigned smallint | yes | The match within its bracket round, 1 to 64 (MySQL check). Set only with `bracket` |
| `is_conditional` | boolean | no | Default false. True only for the Grand Final Reset, which is played only when the losers champion wins the Grand Final (D150). Needs a `bracket` (MySQL check) |
| `is_tiebreaker` | boolean | no | Default false (SEMS-77, `2026_12_02_002334`, D187). True for a pageant crown tiebreaker round made by `AddTiebreakerRoundAction`: named "Tiebreaker N", kind `judged`, format `ranked`. Its `entry_order` holds only the tied entries, and only those are shown, scored, locked and tabulated. Index (`event_id`, `is_tiebreaker`). The round cannot be edited (`SaveRoundAction`) and never counts as the final ranking round |

There is no `round_results` table. Round results are `result_entries` under a `result_versions` row that has a `round_id` (D28). The earlier PRD draft had a separate `round_results` table, which duplicated this. A judged round gets its `result_versions` row from the tabulation (`tabulations.result_version_id`), with `created_by` null. A match result is the same: two `result_entries` under the round's version (D135).

**`round_sides`** (SEMS-67, D133): the two sides of a `match` round.

| Column | Type | Null | Notes |
|---|---|---|---|
| `round_id` | bigint | no | FK `rounds`, cascade on delete. UK (`round_id`, `side`) |
| `side` | unsigned tinyint | no | 1 or 2 |
| `event_entry_id` | bigint | yes | FK `event_entries`, indexed. A team of the round's own event (Action rule) |
| `source_round_id` | bigint | yes | FK `rounds`, indexed. An earlier round (lower `sequence`) of the same event, so no self-reference, later round, other event or cycle (Action rule) |
| `source_outcome` | string | yes | `SideOutcome`: `winner` or `loser`. Set only with `source_round_id` |

Since SEMS-78 the Final of a round robin and final has no `round_sides` rows: its sides are league ranks 1 and 2, resolved on read from the league table. When COA settles a league tie, `SettleLeagueTieAction` writes the two chosen teams as its team sides (D193, D194).

A source side is never resolved in storage. It is read as the winner or loser of the source round's official result (`Scoring\Support\SideResolver`), so a COA correction moves it at once.

Generated rounds (SEMS-70, D148 to D154) are ordinary `match` rounds of kind `informational` with two `round_sides` each, written by `GenerateBracketAction` and numbered after the event's hand-made rounds. A bye has no round row: the team is written as a team side of its next match. A generated round keeps its format, sides and bracket place until the bracket is rebuilt, and cannot be deleted on its own (`InvalidBracketException::structureLocked`). The bracket is read on demand by `EloquentBracketView` and never stored resolved.

### Submissions

**`result_versions`**

| Column | Type | Null | Mutable | Notes |
|---|---|---|---|---|
| `event_id` | bigint | no | no | FK `events` |
| `round_id` | bigint | yes | no | FK `rounds`. NULL means the final ranking of the event (D28) |
| `scope_key` | bigint | yes (live schema) | n/a | Stored generated `COALESCE(round_id, 0)`. The live schema marks it nullable, and the `COALESCE` means it is never NULL in practice |
| `version_number` | unsigned int | no | no | UK (`event_id`, `scope_key`, `version_number`). Monotonic per event and scope |
| `state` | string | no | **yes** | `VersionState`. Lifecycle ([11-verification-and-audit.md](11-verification-and-audit.md)). Index (`state`, `submitted_at`). Also indexed: (`created_by`, `submitted_at`) for the volunteer history |
| `corrected` | boolean | no | no | True on a version created by a tabulator correction |
| `client_uuid` | uuid | yes | no | UK. Null for system-made versions (judging tabulation, tabulator correction). The same value sent with different content is refused with `idempotency-key-reused` ([08-api.md](08-api.md)) |
| `created_by` | bigint | yes | no | FK `users`. Null for the system (tabulation, and since SEMS-70 the final ranking built from a bracket, with the remarks "Built from the approved matches of the bracket.", D152) |
| `remarks` | text | yes | no | |
| `client_created_at` | timestamp | yes | no | Device clock time of the submission. Display only, never used for ordering or rules ([08-api.md](08-api.md)) |
| `photos_expected` | unsigned tinyint | no | no | Default 0. The tabulator waits for the photos or records a photo waiver (FR-VER-004, [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) |
| `reopened_from_id` | bigint | yes | no | FK `result_versions`, self reference |
| `submitted_at` | timestamp | yes | **yes** | Set once on Draft to Submitted |
| `approved_at` | timestamp | yes | **yes** | Set once on approval |
| `release_at` | timestamp | yes | **yes** | Set once on approval. Null on an Approved or Locked final ranking means the tabulator withheld it from publication (D59); **Publish now** sets it once, later. Index (`release_at`, `published_at`) |
| `published_at` | timestamp | yes | **yes** | Set once by the release command |
| `locked_at` | timestamp | yes | **yes** | Set once on lock |

**`result_entries`** (insert-only, children of a version): `result_version_id` FK, `event_entry_id` FK, `status` (`EntryStatus`), `rank` unsigned smallint nullable (null for forfeit, disqualified, no show), `raw_score` decimal(8,3) nullable, and since SEMS-78 `period_scores` JSON nullable (`2026_12_02_141817`, D196): the list of whole period scores 0 to 999 of a match side on an event with periods, at most 10, with `raw_score` the match total. MySQL check `result_entries_period_scores_list` (null or a JSON array of 1 to 10 items). A correction without periods copies the source's periods into the new version. UK (`result_version_id`, `event_entry_id`). MySQL check `result_entries_rank_matches_status`: a `competing` entry has a rank of 1 or more and every other status has none. There is no `points_awarded` column: points are derived by the pure engine (FR-SCR-010), and a stored value on an immutable row would go stale if a tabulator reopens and unlocks the points table. The per-event points breakdown is stored in `standing_snapshots.rows`.

**`attachments`** (insert-only)

| Column | Type | Null | Notes |
|---|---|---|---|
| `result_version_id` | bigint | yes | FK. Index |
| `forfeit_report_id` | bigint | yes | FK `forfeit_reports`. MySQL check `attachments_exactly_one_parent`: exactly one of the two foreign keys is set. Paper-tally photos are not stored here, see `judge_tally_photos` (OI-55) |
| `kind` | string | no | `AttachmentKind` |
| `disk`, `path` | string | no | Private disk only. Served through an authorised route |
| `mime` | string | no | `image/jpeg` or `image/webp` |
| `size` | unsigned int | no | Bytes. MySQL check `attachments_size_limit` (at most 1,572,864) |
| `sha256` | char(64) | no | |

**`forfeit_reports`**: `event_id` FK, `event_entry_id` FK, `reported_by` FK `users`, `reason` text, `status` (`ForfeitReportStatus`). Index (`event_id`) and (`status`, `created_at`). `status` is the only column that changes (reported, then confirmed or dismissed).

**`idempotency_keys`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `key` | uuid | no | UK. The client's `Idempotency-Key` |
| `actor_id` | bigint | no | FK `users` |
| `route` | string | no | Route name |
| `request_hash` | char(64) | no | SHA-256 over the route name, route parameters and the canonical input (uploaded files by content hash). Detects the same key with a different payload (422) |
| `response_status` | unsigned smallint | no | The status of the first answer. A replay answers 200 |
| `response_body` | json | no | Replayed on a retry with the same key and payload |
| `expires_at` | timestamp | no | Seven days after creation. Index. Removed by `sems:idempotency:prune`, daily. As built `EnforceIdempotency` also deletes an expired key when the same key is sent again, and then treats the request as new |

The earlier PRD draft stored a `response_hash`. A hash cannot be replayed, so `request_hash`, `response_status` and `response_body` replace it.

### Verification

**`verification_claims`**: `result_version_id` FK UK, `claimed_by` FK `users`, `claimed_at`, `expires_at` (index). The claim lasts `verification.claim_minutes` (default 10) without action, and `sems:verification:expire-claims` runs every minute. Claims are ephemeral and are deleted on release or expiry. They have no standard timestamps and are not part of the append-only set.

**`verification_decisions`** (insert-only)

| Column | Type | Null | Notes |
|---|---|---|---|
| `result_version_id` | bigint | no | FK. Index |
| `decided_by` | bigint | yes | FK `users`. Null when the system acts (claim expiry, supersede) |
| `decision` | string | no | `VerificationDecision`. One row per lifecycle transition and per tabulator note |
| `from_state`, `to_state` | string | yes | `VersionState`. Null for a note |
| `reason` | text | yes | Required for reject, correct, reopen, discard, disqualify, photo waiver |

### Judging

**`judges`**: `name`, `handle` string UK (for example `HYS-J03`), `affiliation` nullable, `failed_attempts` unsigned tinyint default 0, `locked_until` timestamp nullable. The lockout counters are per handle, as FR-ACC-007 says (D32).

**`judging_setups`**: `event_id` FK UK, `method` (`JudgeMethod`, default `unset`), `scale_min`, `scale_max`, `scale_step` decimal(8,3), all three nullable. MySQL check `judging_setups_scale_valid`: either all three are null, or all are set with `scale_max > scale_min` and `scale_step > 0`. `score_out_of_weight` boolean, default false (SEMS-79, migration `2026_12_03_024822`, D201): each criterion is scored from 0 up to its weight. Saving with it on stores `scale_max` 100, and it freezes with the scale once a judge score exists. Round-level criteria overrides are R2 ([10-judging-rules.md](10-judging-rules.md)) and have no column yet.

**`criteria`**: `judging_setup_id` FK, `name`, `weight` decimal(5,2), `sequence` unsigned smallint. UK (`judging_setup_id`, `sequence`). MySQL check `criteria_weight_range` (`weight > 0` and `weight <= 100`). Weights total 100 by validation in the Action.

**`judge_assignments`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `judging_setup_id` | bigint | no | FK. UK (`judging_setup_id`, `judge_id`) |
| `judge_id` | bigint | no | FK `judges` |
| `pin_hash` | string | no | Hashed with the framework hasher. The PIN is generated, shown in the credential modal, reopenable for 30 minutes from an encrypted cache entry (D166) at assignment or reset, and never stored in clear text |
| `pin_issued_at` | timestamp | no | |
| `removed_at` | timestamp | yes | Organizer removal of a judge who does not show. Audited ([10-judging-rules.md](10-judging-rules.md)) |

**`judge_scores`**: `judge_assignment_id` FK, `round_id` FK, `event_entry_id` FK, `criterion_id` FK, `revision` unsigned smallint (default 1), `value` decimal(8,3). UK `judge_scores_natural_key` (`judge_assignment_id`, `round_id`, `event_entry_id`, `criterion_id`, `revision`). Index (`round_id`, `revision`). Rows of the current unlocked revision are draft and upserted. Once the revision is locked the rows never change. After a tabulator unlock the judge's edits insert rows with `revision + 1`, copied from the locked revision first.

**`judge_round_locks`**: `judge_assignment_id` FK, `round_id` FK, `revision` unsigned smallint, `locked_at`, `unlocked_at` nullable (set once), `unlocked_by` FK `users` nullable, `unlock_reason` text nullable. UK `judge_round_locks_natural_key` (`judge_assignment_id`, `round_id`, `revision`). Index (`round_id`). No standard timestamps.

**`tabulations`** (insert-only): `round_id` FK, `method`, `inputs_hash` char(64), `output` json, `result_version_id` FK. Index (`round_id`).

**`judge_tally_photos`** (insert-only). The photo of the paper tally that a tabulator attaches when it enters the scores of an absent judge (FR-JDG-016). It is not in `attachments` (OI-55).

| Column | Type | Null | Notes |
|---|---|---|---|
| `judge_assignment_id` | bigint | no | FK `judge_assignments`. Index (`judge_assignment_id`, `round_id`) |
| `round_id` | bigint | no | FK `rounds` |
| `revision` | unsigned smallint | no | The score revision the tally belongs to |
| `entered_by` | bigint | no | FK `users`. The tabulator who entered the scores |
| `disk`, `path` | string | no | Private disk only |
| `mime` | string | no | |
| `size` | unsigned int | no | MySQL check `judge_tally_photos_size_limit` (at most 1,572,864) |
| `sha256` | char(64) | no | |

**`unlock_requests`**: the organizer request that a tabulator unlocks a judge's locked round. The design is the default one named in OI-27: a record that a tabulator answers.

| Column | Type | Null | Notes |
|---|---|---|---|
| `judge_assignment_id` | bigint | no | FK `judge_assignments` |
| `round_id` | bigint | no | FK `rounds` |
| `requested_by` | bigint | no | FK `users` |
| `reason` | text | no | |
| `status` | string | no | `UnlockRequestStatus`: `pending`, `approved`, `declined`. Index (`status`, `created_at`) |
| `answered_by` | bigint | yes | FK `users`. Set with `answered_at` and `answer_reason` when a tabulator answers |
| `answered_at` | timestamp | yes | |
| `answer_reason` | text | yes | |

A request changes once, from `pending` to an answer. An answered request cannot change and no request can be deleted.

### Standings and publication

**`standing_snapshots`** (insert-only): `edition_id` FK, `view` (`StandingView`), `computed_at`, `rows` json (per-team totals and the per-event points breakdown), `inputs_hash` char(64). Index (`edition_id`, `view`, `computed_at`). The latest row per (edition, view) is current. Standings are never edited, only recomputed.

The `rows` document carries `StandingsSnapshotCodec::SCHEMA_VERSION`:

| Version | Content |
|---|---|
| 1 | `schema_version`, `rows` (department keys, rank, `total_points_tenths`, medals, `events_counted`, `forfeit_count`, `tied`, per-event `lines`) and `events` (the released final rankings). Still readable, and read as `accumulated` |
| 2 (written from SEMS-18 to SEMS-33) | Version 1 plus top-level `scoring_method`, and per row `score_hundredths` (null for `accumulated`) and `category_scores` (empty for `accumulated`). Still readable |
| 3 (written since SEMS-33) | Version 2 with team keys: `team_id`, `team_code`, `team_name` and `squad_name` in place of `department_id`, `department_code`, `department_name` and `team_name`. Versions 1 and 2 are read with their department keys (D56) |

Each entry of `category_scores` holds `category_id`, `category_name`, `weight_hundredths`, `points_tenths`, `score_hundredths` and `contribution_hundredths`. Any other version, or a version 2 or 3 document without `scoring_method`, is refused with `CorruptSnapshotException`. The `inputs_hash` of an `accumulated` edition is the same as before SEMS-18. A `percentage` edition adds an `overall_scoring` block (method, and each weight's category id, name and hundredths), so a changed method, weight or weighted category name changes the hash. `StandingsInputHasher` keeps its canonical keys (`departments`, `team_name`, `department_by_entry`, `department_ids`) after the SEMS-33 rename, so a stored `inputs_hash` stays valid (D56).

**`tie_decisions`** (insert-only): `edition_id` FK, `team_ids` json (named `department_ids` until SEMS-33), `decided_order` json, `decided_by` FK `users`, `reason` text.

**`deliberations`** (migration `2026_11_15_040557`). The final deliberation of an edition (D79). Owned by Standings. No row means Not started.

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions`. UK: one deliberation per edition |
| `status` | string(20) | no | `DeliberationStatus`: `in_deliberation` or `finalized`. MySQL check `deliberations_status_valid` |
| `started_at` | timestamp | no | |
| `started_by` | bigint | no | FK `users` |
| `finalized_at` | timestamp | yes | |
| `finalized_by` | bigint | yes | FK `users` |
| `finalize_note` | text | yes | At least 20 characters, validated in the Action (D84) |

**`deductions`** (migration `2026_11_15_040559`). A deduction of points from one team in one event (D80), or since SEMS-79 in one category total (D204). Owned by Standings.

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions` |
| `deliberation_id` | bigint | no | FK `deliberations` |
| `deduction_report_id` | bigint | yes | FK `deduction_reports`, set when the deduction comes from an approved SSG report (migration `2026_11_30_182311`, D168). Null on rows recorded before SEMS-72 |
| `event_id` | bigint | yes | FK `events`. Null for a category deduction since SEMS-79 |
| `category_id` | bigint | yes | FK `categories`, set for a category deduction (SEMS-79, migration `2026_12_03_033413`, D204). MySQL check `deductions_one_target`: exactly one of `event_id` and `category_id` |
| `team_id` | bigint | no | FK `teams` |
| `points_tenths` | unsigned int | no | Integer tenths. MySQL check `deductions_points_positive` (`points_tenths > 0`) |
| `reason` | string(500) | no | Trimmed, 10 to 500 characters, validated in the Action |
| `recorded_by` | bigint | no | FK `users` |
| `removed_at` | timestamp | yes | Set once by a soft removal |
| `removed_by` | bigint | yes | FK `users` |
| `removal_reason` | string(500) | yes | 10 to 500 characters, validated in the Action |

Rules for the deliberation and its deductions:

- Only the foreign key indexes exist, plus (`edition_id`, `category_id`) since SEMS-79. No other index was added (D61).
- A deliberation is never deleted one by one and never updated once `finalized` (`ImmutableRecordException`).
- A deduction is never deleted one by one. Its only update is the one-time soft removal (`removed_at`, `removed_by`, `removal_reason`), allowed only while In deliberation. A deduction is active while `removed_at` is null.
- A deduction is recorded only while In deliberation, for a team with a place in the official final ranking of the event. The active sum of a team in an event never exceeds its official raw points there, and the active category deductions of a team never exceed its raw category points (SEMS-79, D206). Both rules span rows and live in the Action.
- Adjusted points are not stored on any result row: the engine derives them (FR-SCR-021). Each snapshot line stores `deducted_tenths`, and a line without it reads as 0, so `SCHEMA_VERSION` stays 3.
- Each write is audited in the same transaction: `deliberation.started`, `deduction.recorded`, `deduction.removed`, `deliberation.finalized`.

**`deduction_reports`** (migration `2026_11_30_182309`). A guideline infraction an SSG officer reports against one team in one event, with evidence (D167). Owned by Standings. A report never counts by itself; an approved report becomes a `deductions` row in the deliberation (D168). Since SEMS-77 a report may target a pageant segment: an approved segment report makes no `deductions` row and lowers the segment score at once (D184, D185, [09-scoring-rules.md](09-scoring-rules.md) "Deductions"). Since SEMS-79 a report may target one category total instead of an event: fixed points only, no round, and its approved report becomes a `deductions` row with `category_id` (D204 to D207).

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions` |
| `event_id` | bigint | yes | FK `events`. A scored event of the edition, or since SEMS-77 a pageant segment (D184). Null for a category report since SEMS-79 |
| `category_id` | bigint | yes | FK `categories`, a category with a scored event in the edition (SEMS-79, migration `2026_12_03_033412`, D204). MySQL checks `deduction_reports_one_target` (exactly one of `event_id` and `category_id`) and `deduction_reports_category_fixed` (a category report is `fixed`) |
| `team_id` | bigint | no | FK `teams`. The team has an entry in the event |
| `round_id` | bigint | yes | FK `rounds`, a round of the event, context only (D173) |
| `kind` | string(20) | no | `DeductionKind`: `fixed` (default), `per_judge`, `percent` (SEMS-77, `2026_12_01_234358`, D184). `per_judge` and `percent` only on a segment, `per_judge` only on a judged segment, in the Action. MySQL check `deduction_reports_kind_known` |
| `points_tenths` | unsigned int | yes | Integer tenths. MySQL check `deduction_reports_points_positive` (`points_tenths > 0`), at most 100000 in the Action. Null for a `percent` report since SEMS-77 (MySQL check `deduction_reports_amount_matches_kind`) |
| `percent_hundredths` | unsigned smallint | yes | Percent of the segment score in hundredths, 1 to 10000 (0.01 to 100 percent). Set only for a `percent` report (SEMS-77, MySQL check `deduction_reports_amount_matches_kind`) |
| `guideline_article` | string(100) | no | Trimmed, one line |
| `note` | string(1000) | no | Trimmed, 20 to 1000 characters |
| `occurred_at` | timestamp | no | UTC, entered in Manila time, never in the future |
| `status` | string(20) | no | `DeductionReportStatus`: `pending`, `approved`, `rejected`, `withdrawn`. MySQL check `deduction_reports_status_known` |
| `filed_by` | bigint | no | FK `users`, the SSG officer |
| `reviewed_by`, `reviewed_at` | bigint, timestamp | yes | FK `users`, the COA officer and time of the last approval or rejection |
| `review_reason` | string(500) | yes | The rejection reason, or the reason it returned to pending |

Indexes: (`edition_id`, `status`), (`event_id`, `team_id`) and (`edition_id`, `category_id`) (SEMS-79). Rolling back the SEMS-79 migrations deletes the category rows.

**`deduction_report_photos`** (migration `2026_11_30_182310`). One to three evidence photos per report, stored by `PhotoStore` on the private `local` disk under `deductions/evidence/{edition}` (D171).

| Column | Type | Null | Notes |
|---|---|---|---|
| `deduction_report_id` | bigint | no | FK `deduction_reports` |
| `disk`, `path` | string | no | `path` unique, a random name from `PhotoStore` |
| `mime` | string | no | `image/jpeg` or `image/webp`, from the decoded content |
| `size` | unsigned int | no | Bytes after re-encoding |
| `sha256` | char(64) | no | Integrity of the stored file |

Rules for deduction reports:

- A report is never deleted one by one. While Pending its filer may edit it (an edit with photos replaces every photo row and deletes the old files after the commit). It then moves once to Approved, Rejected or Withdrawn; an Approved report may only return to Pending (status and review columns). The model refuses every other update, and a photo row is never updated.
- At most one active deduction per report: approval and return to pending lock the report row and re-check its status in the transaction.
- Each write is audited in the same transaction: `deduction_report.filed`, `.updated`, `.withdrawn`, `.approved`, `.rejected`, `.reopened`.

**`additions`** (migration `2026_11_16_010412`). A positive bonus to one team's total that is not a place in an event: a special award or one row of a daily ranking (D87, D91). Owned by Standings. One table serves both shapes: an event-linked award sets `event_id`, a daily ranking sets `place`.

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions` |
| `team_id` | bigint | no | FK `teams`. The team must have an entry in a scored event of the edition, checked in the Action |
| `event_id` | bigint | yes | FK `events`. When set, an event of the edition where the team has a place in the official final ranking |
| `points_tenths` | unsigned int | no | Integer tenths, 1 to 100000. MySQL check `additions_points_range` |
| `title` | string(100) | no | Trimmed, 3 to 100 characters, validated in the Action |
| `awarded_on` | date | no | A Manila calendar date inside the edition's `starts_on` to `ends_on`, not after today |
| `place` | unsigned smallint | yes | 1 or more. MySQL check `additions_place_positive` |
| `note` | string(500) | yes | Trimmed, up to 500 characters |
| `recorded_by` | bigint | no | FK `users` |
| `active_key` | string(160) | yes | UK. Edition, team, awarded day and trimmed, case folded title while the addition is active. Cleared on removal, so only active rows collide (D92) |
| `removed_at` | timestamp | yes | Set once by a soft removal |
| `removed_by` | bigint | yes | FK `users` |
| `removal_reason` | string(500) | yes | 10 to 500 characters, validated in the Action |

Rules for additions:

- Only the foreign key indexes and the unique `active_key` exist. No other index was added (D61).
- An addition is never deleted one by one. Its only update is the one-time soft removal (`removed_at`, `removed_by`, `removal_reason`, `active_key` cleared). An addition is active while `removed_at` is null (D93).
- An addition is recorded or removed only while the edition is active and its deliberation is Not started or In deliberation. Finalize freezes every addition (D88). The window, the team and event scope and the day bounds span rows or features and live in the Action.
- Additions are not stored on any result row: the engine adds them to the team total (FR-SCR-023). Each snapshot row stores `additions_tenths` and `additions_by_day` (a list of `day` and `points_tenths`), and a row without them reads as 0 and none, so `SCHEMA_VERSION` stays 3. `StandingsInputHasher` adds an `additions` block (id, team, event, day, points, by id) only when an addition is active, so earlier hashes stay valid.
- Each write is audited in the same transaction: `addition.recorded` (one row per team of a ranking) and `addition.removed`.

**`awards`** (SEMS-69, D142, migration `2026_11_29_091727_create_awards_table`). The organizer award catalogue: one award of one event, with the points its winner adds. Owned by Standings. Since SEMS-77 an award may have no event (an award of the whole edition, such as Best Float), more places (`award_places`) and Best in segments (`award_segments`) (D189, D190).

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions` |
| `event_id` | bigint | yes | FK `events`, cascade on a hard delete. Null for an award of the whole edition (SEMS-77, `2026_12_02_005707`, D189). An event of the edition, checked in the Action. Events are soft deleted and only while they have no result, so an award of a deleted event never had a winner; it stays in the list with its event id until SSG deletes it, and no winner can be assigned |
| `title` | string(100) | no | Trimmed, 3 to 100 characters on one line with no control character, validated in the Action |
| `points_tenths` | unsigned int | no | Integer tenths, 0 to 100000. MySQL check `awards_points_range`. Since SEMS-77 the points of place 1 |
| `active_key` | string(140) | yes | UK. Event and trimmed, case folded title while the award is not archived. Cleared on archive. Since SEMS-77 `edition {id}\|title` for an award without an event; the Action also refuses a title already open on another award of the edition (D189) |
| `archived_at` | timestamp | yes | Set when an award that had a winner is removed by the organizer |

**`award_winners`** (SEMS-69, D144, migration `2026_11_29_091729_create_award_winners_table`). The winner COA assigns in the final deliberation. Owned by Standings.

| Column | Type | Null | Notes |
|---|---|---|---|
| `award_id` | bigint | no | FK `awards` |
| `team_id` | bigint | no | FK `teams`. A team with a place in the official result of the award's event, checked in the Action. For an award without an event, any team of the edition (SEMS-77) |
| `place` | unsigned tinyint | no | Default 1, 1 to 5 (SEMS-77, `2026_12_02_005712`, D189). A place the award offers. MySQL check `award_winners_place_range`. One team holds at most one place of an award, in the Action |
| `deliberation_id` | bigint | no | FK `deliberations`. The deliberation that was In deliberation at assignment |
| `addition_id` | bigint | yes | FK `additions`, UK. The addition that carries the points, null for a 0-point award. The link lives here, not on `additions`, so the additions table is unchanged |
| `winner_names` | json | no | The named winners, a list of 0 to 10 names, each trimmed, 3 to 100 characters on one line. Empty when the team itself wins, one name for one person, several for a group (D147). Public after Finalize (D143) |
| `awarded_on` | date | no | The Manila day of assignment held inside the edition dates, the same day as the addition |
| `recorded_by` | bigint | no | FK `users` |
| `active_key` | unsigned bigint | yes | The award id while the winner is active. Cleared on removal. Since SEMS-77 UK (`active_key`, `place`), so a place has one active winner (D189) |
| `removed_at` | timestamp | yes | Set once by a soft removal |
| `removed_by` | bigint | yes | FK `users` |
| `removal_reason` | string(500) | yes | 10 to 500 characters, validated in the Action |

**`award_places`** (SEMS-77, D189, migration `2026_12_02_005709_create_award_places_table`). Places 2 to 5 of a ranked award; place 1 stays on `awards.points_tenths`. Owned by Standings.

| Column | Type | Null | Notes |
|---|---|---|---|
| `award_id` | bigint | no | FK `awards`, cascade on delete. UK (`award_id`, `place`) |
| `place` | unsigned tinyint | no | 2 to 5. MySQL check `award_places_place_range` |
| `points_tenths` | unsigned int | no | Integer tenths, at most 100000 (MySQL check `award_places_points_range`). Never higher than the place above, in the Action |

**`award_segments`** (SEMS-77, D190, migration `2026_12_02_005710_create_award_segments_table`). The segments and weights of a Best in award. Owned by Standings.

| Column | Type | Null | Notes |
|---|---|---|---|
| `award_id` | bigint | no | FK `awards`, cascade on delete. UK (`award_id`, `event_id`) |
| `event_id` | bigint | no | FK `events`, cascade on delete. Indexed. A segment of the award's pageant, in the Action |
| `weight_hundredths` | unsigned smallint | no | 1 to 10000. MySQL check `award_segments_weight_range`. The weights of an award total exactly 10000, in the Action |

Rules for awards and award winners:

- Only the foreign key indexes and the unique keys exist (D61).
- An award changes (title, event, points) only while it has no active winner, its deliberation is not finalized and its edition is not closed. It is deleted when it never had a winner, else archived (`archived_at`, `active_key` cleared) (D142).
- Since SEMS-77 a save of an award replaces its `award_places` and `award_segments` rows in the same transaction, under the same change rule, and the audit row carries the place points and segment weights when the award has them (D189, D190).
- An award winner is never deleted one by one. Its only update is the one-time soft removal (`removed_at`, `removed_by`, `removal_reason`, `active_key` cleared). It is assigned or removed only while the deliberation is In deliberation, and its removal removes the linked addition in the same transaction (D144).
- Each write is audited in the same transaction: `award.created`, `award.updated`, `award.archived`, `award.deleted` (subject `award`), `award.winner_assigned` and `award.winner_removed` (subject `award_winner`), and the linked addition keeps its `addition.recorded` and `addition.removed` rows.
- The rehearsal reset and the demo purge delete the award winners with their additions and keep the awards.

**`published_snapshots`** (insert-only): `edition_id` FK, `version` unsigned int, `payload` json (the document in [14-public-ranking.md](14-public-ranking.md)). UK (`edition_id`, `version`). The version is the previous maximum plus one, and the same document is written to `storage/app/board/standings.json`. Since SEMS-19 a team or category save can also append a row (`RepublishSnapshotAction`, D52): a new version with the same released content and only the team and category identity refreshed, audited as `release.run` with `versions_released` 0 and the reason `team_identity_changed` (`department_identity_changed` on rows before SEMS-33) or `category_name_changed` ([14-public-ranking.md](14-public-ranking.md#republish-after-a-team-or-category-change)). The document carries `schema_version` 2 since SEMS-33. Since SEMS-56 a hide, edit or reveal of the standings curtain also appends a row the same way (D104), with the reason `standings_hidden`, `standings_curtain_updated` or `standings_revealed`, and every row stored while a curtain exists carries the masked document.

**`standings_curtains`** (SEMS-56, D105, migration `2026_11_20_010500_create_standings_curtains_table`): `edition_id` FK to `editions`, unique, cascade on delete; `mode` string(20) (`curtain` or `anonymous`, `CurtainMode`); `headline` string(80) not null; `message` string(500) nullable; `reveal_at` timestamp nullable (UTC); timestamps. One row per edition, and a row means the public standings of that edition are hidden. A reveal deletes the row; the history is in the audit log (`standings.hidden`, `standings.curtain_updated`, `standings.revealed`). The demo purge deletes the row of the demo edition. A rehearsal edition never has one, so the rehearsal reset has nothing to remove. Since SEMS-73 (migration `2026_12_01_025608_add_follow_url_to_standings_curtains_table`): `follow_url` string(255) nullable, after `reveal_at`, an `https` link on `facebook.com`, `www.facebook.com` or `fb.me` only (`CurtainRules`, D179).

**`curtain_schedules`** (SEMS-73, D177, migration `2026_12_01_025607_create_curtain_schedules_table`): `edition_id` FK to `editions`, unique, cascade on delete; `hide_after_last_event` boolean default false; `hide_at` string(5) nullable (Manila `HH:MM`, 00:00 to 23:59, `CurtainScheduleData::HIDE_AT_PATTERN`); `mode` string(20) (`CurtainMode`); `headline` string(80); `message` string(500) nullable; `follow_url` string(255) nullable; `last_hidden_on` date nullable (the Manila day of the last scheduled hide, set under a row lock); timestamps. One row per edition; with both triggers off nothing hides. Model `CurtainSchedule`, factory `CurtainScheduleFactory`. Saves are audited `standings.curtain_schedule_updated` (subject `curtain_schedule`). The demo purge deletes the row (`DemoPurger`).

**`public_slides`** (SEMS-66, D126 to D129, migration `2026_11_27_035304_create_public_slides_table`): `kind` string(20) (`SlideKind`: `standings`, `latest_results`, `upcoming_events`, `sems_intro`, `partners`, `credits`, `image`; `upcoming_events` added by `2026_12_03_080528`, which redefines the MySQL kind check and appends the built-in row at the end of the order, SEMS-80, D214); `image_path` string(60) nullable; `image_alt` string(200) nullable; `duration_seconds` unsigned small int nullable (null is the kind default); `position` unsigned int; `is_active` boolean default true; timestamps. Index (`is_active`, `position`). On MySQL three CHECK constraints: the kind is known, the duration is null or 5 to 120, and an `image` row has both `image_path` and `image_alt` while a built-in row has neither. The migration inserts the five built-in rows in order (D129). `kind` is not fillable, so no request can make a built-in slide. Each change writes `slideshow.updated` (subject `slide`) in the same transaction, a reorder writes one row with the order before and after, and a refusal writes `auth.denied`. Images live on the `local` disk under `slides/`.

### Coverage

**`publication_staff`** (SEMS-81, D224, migration `2026_12_04_031506_create_publication_staff_table`): `edition_id` FK to `editions`, no cascade; `name` string(80), 2 to 80 characters after trimming; `role` string (`StaffRole`: `writer`, `photojournalist`); `is_active` boolean default true; timestamps. UK (`edition_id`, `name`, `role`). A staff member is deactivated, never deleted. No contact data is kept (D224).

**`coverage_assignments`** (SEMS-81, D225, migration `2026_12_04_031507_create_coverage_assignments_table`): `round_id` FK to `rounds`, cascade on delete; `publication_staff_id` FK to `publication_staff`, no cascade; timestamps. UK (`round_id`, `publication_staff_id`). One row per staff member on a round. Unassign deletes the row; the history is in the audit log (`coverage.assigned`, `coverage.unassigned`).

**`round_editorial_statuses`** (SEMS-81, D226, migration `2026_12_04_031509_create_round_editorial_statuses_table`): `round_id` FK to `rounds`, unique, cascade on delete; `status` string (`EditorialStatus`: `pending`, `pubmat_created`, `posted`); `post_url` string(2048) nullable, https only; timestamps. At most one row per round. A round with no row reads as `pending`. Created on the first status change. The history is in the audit log (`editorial_status.changed`).

Both round foreign keys cascade on delete (D229). Deleting a round, as rebuilding a bracket does (`GenerateBracketAction`), drops its coverage and its editorial status. The staff rows stay.

### Audit, notifications, settings

**`audit_log`** (insert-only, `occurred_at` instead of `created_at`)

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | yes | FK `editions` (added by migration `000410` once `editions` exists). Null for events before an edition is resolved, such as a failed login. Index (`edition_id`, `occurred_at`) |
| `occurred_at` | timestamp | no | Server time, UTC. Index (`occurred_at`), SEMS-58: the unfiltered newest-first admin audit log list reads 25 rows by reverse index scan instead of sorting the whole table |
| `actor_type` | string | no | `ActorKind`: `user`, `judge` or `system` |
| `actor_id` | bigint | yes | Null for `system` |
| `impersonator_id` | bigint | yes | FK `users`, no cascade, indexed. The real super admin behind an impersonated session, null otherwise (D109) |
| `action` | string | no | `AuditAction`, a dotted name such as `result.approved` or `auth.denied`. Index |
| `subject_type`, `subject_id` | string, bigint | yes | `AuditSubject` and the record id. Index (`subject_type`, `subject_id`) |
| `before`, `after` | json | yes | Changed fields only |
| `reason` | text | yes | |
| `ip` | string(45) | yes | Staff and token requests |
| `user_agent` | string(512) | yes | Staff and token requests |

The `prev_hash` and `hash` columns of the stretch hash chain (S-6) are not built, and `sems:audit:verify` does not exist.

**`notification_log`** (insert-only, `created_at` only). One row per target and channel attempt ([13-notifications.md](13-notifications.md)). Migration `001200` created it and `001220` added `edition_id` and `subject_id`.

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | yes | FK `editions`. Null for alerts that belong to no edition (admin health alerts). Index (`edition_id`, `created_at`). Rehearsal reset deletes the rows of its edition |
| `notification_type` | string | no | `NotificationType` value, for example `result.approved`. Index (`notification_type`, `created_at`) |
| `channel` | string | no | `NotificationChannel`: `database`, `reverb` and, since SEMS-60, `telegram` are used. The other cases name the channels of Release 2 and Stretch |
| `recipient_type` | string | no | `user`, `judge`, or `role.organizer`, `role.tabulator`, `role.publication`, `role.admin` for a role channel (`role.ssg`, `role.coa`, `role.tvp`, `role.jpg` on rows before SEMS-33), or `telegram.organizer`, `telegram.tabulator`, `telegram.publication`, `telegram.admin` for a Telegram group (SEMS-60, D117) |
| `recipient_id` | bigint | yes | The user id, the judge assignment id, or the edition id for a role channel (null for `role.admin` and for a Telegram group) |
| `subject_id` | bigint | yes | The record the message is about, for example the result version id |
| `status` | string | no | `DeliveryStatus`: `sent`, `failed`, `skipped`. Index (`status`, `created_at`) |
| `attempts` | unsigned smallint | no | Default 1. The queue attempt number that produced the row |
| `error` | text | yes | The exception class and message with links replaced by `[url]`, cut at 500 characters. For `skipped` it holds the reason (rehearsal edition on an external channel, the channel flag is off, or the Telegram bot token is not set). Never a message body or a secret |

**`notifications`**: Laravel's database notification table (uuid `id`, `type`, morph `notifiable`, `data` text, `read_at`, timestamps), created by migration `001210`. The Filament bell reads it. `id` is a UUID v5 of the delivery key and the user id, and rows are written with `insertOrIgnore`, so a retried job cannot duplicate a notification.

**`push_subscriptions`** (migration `2026_12_05_110000`, SEMS-82, D247): `user_id` FK cascade on delete, `endpoint` text, `endpoint_hash` char(64), `p256dh` text, `auth` text, timestamps. UK (`user_id`, `endpoint_hash`), index `endpoint_hash`. Deleted on unsubscribe, sign-out, a 404 or 410 from the push service, or with the user.

**`notification_preferences`** and the earlier planned push shape: Release 2. No migration exists. The planned shape stays as designed: `notification_preferences` has `user_id` FK, `channel`, `notification_type`, `enabled` boolean with UK (`user_id`, `channel`, `notification_type`), and `push_subscriptions` is the web push package's standard table (`subscribable_type`, `subscribable_id`, `endpoint` UK, keys).

**`settings`**: `edition_id` FK nullable (added by migration `000410`), `edition_scope` bigint stored generated `COALESCE(edition_id, 0)` (nullable in the live schema, never NULL in practice), `key` string, `value` json. UK (`edition_scope`, `key`). The keys are the cases of the `SettingKey` enum, with the defaults in code:

| Key | Type | Default | Used for |
|---|---|---|---|
| `verification.sla_minutes` | integer | 30 | Queue age alert threshold |
| `verification.claim_minutes` | integer | 10 | Tabulator claim expiry |
| `submissions.edit_window_minutes` | integer | 10 | Volunteer edit window |
| `accounts.idle_timeout_minutes` | integer | 120 | Panel idle timeout |
| `health.failed_jobs_threshold` | integer | 1 | Failed jobs alert |
| `health.release_lag_minutes` | integer | 5 | Release lag alert |
| `health.scheduler_stale_minutes` | integer | 3 | Scheduler stale alert |
| `flags.notifications.reverb` | boolean | true | Realtime notifications |
| `flags.notifications.database` | boolean | true | Database notifications |
| `flags.notifications.telegram` | boolean | false | Telegram notifications (SEMS-60, D117) |
| `flags.rehearsal_visible` | boolean | true | Show rehearsal editions |
| `flags.maintenance_banner` | boolean | false | Maintenance banner |
| `flags.backup.frequent` | boolean | false | Backup every 15 minutes |
| `privacy.notice` | string | empty | Privacy notice text |
| `maintenance.banner_text` | string | empty | Maintenance banner text |
| `telegram.chat.tabulator`, `telegram.chat.organizer`, `telegram.chat.publication`, `telegram.chat.admin` | string | empty | The Telegram group chat id of each staff role (SEMS-60, D117). Empty means that role gets nothing on Telegram |
| `public.category_filter` | boolean | false **Removed in SEMS-82 (D233).** | Shows the category filter on the public page (SEMS-80, D212). Edition scoped, group `public_standings`, edited by the organizer only through `SaveCategoryFilterAction` |
| `branding.*` (44 keys) | string, colour or image | Generic, see below | Organisation, public page, panel and role names, logos and accents (D58) |

Branding keys (SEMS-33, D58) are global (`edition_id` null) and only a `super_admin` edits them, on the Branding page. The code defaults are generic names (for example "Host organisation", "Admin", "Tabulation committee"), no logo, and accents equal to the NDDU accents. `BrandingSeeder` writes the NDDU values ([29-reference-data.md](29-reference-data.md#branding)).

| Keys | Type |
|---|---|
| `branding.organisation.name`, `.short_name`, `.location`, `branding.public.title` | string |
| `branding.organisation.logo`, `branding.public.logo` | image |
| `branding.panel.<panel>.label`, `.name`, `.description`, for `admin`, `organizer`, `tabulator` and `publication` | string |
| `branding.panel.<panel>.logo` | image |
| `branding.panel.<panel>.accent`, `.accent_ink`, `.accent_dark_ink`, `.accent_dark_tint` | colour |
| `branding.role.<role>.label`, for `super_admin`, `admin`, `organizer`, `tabulator`, `publication` and `volunteer` | string |

A `colour` value is a six-digit hex such as `#243E64`, validated on save, and the reader falls back to the default for a stored value that is not one. An `image` value is a path `branding/<40 letters and digits>.png`, `.jpg` or `.webp` on the public disk, set only by an upload ([17-security.md](17-security.md)). A Telegram chat id is empty or matches `-?[1-9][0-9]{0,15}`, validated on save, and the reader falls back to empty for a stored value that is not one. Only an admin edits them, on the System settings page (group `telegram`, "Telegram groups"). Setting groups (`SettingGroup`): `thresholds`, `flags`, `privacy`, `telegram` (SEMS-60), and the six branding groups `branding_organisation`, `branding_admin`, `branding_organizer`, `branding_tabulator`, `branding_publication` and `branding_roles`.

## Check constraints

Created on MySQL 8.4 only (DM-08). On SQLite the Action enforces the same rule and a test covers it. The MySQL-only constraint test is skipped on SQLite.

| Table | Constraint | Rule |
|---|---|---|
| `points_table_rows` | `points_table_rows_points_non_negative` | `points >= 0` |
| `tie_break_rules` | `tie_break_rules_single_parameter` | `event_rank` sets `param_event_id` only, `category_points` sets `param_category_id` only, the other types set neither |
| `result_entries` | `result_entries_rank_matches_status` | `competing` has a rank of 1 or more. Any other status has no rank |
| `attachments` | `attachments_exactly_one_parent` | Exactly one of `result_version_id` and `forfeit_report_id` is set |
| `attachments` | `attachments_size_limit` | `size <= 1572864` |
| `judging_setups` | `judging_setups_scale_valid` | The three scale columns are all null, or all set with `scale_max > scale_min` and `scale_step > 0` |
| `criteria` | `criteria_weight_range` | `weight > 0` and `weight <= 100` |
| `editions` | `editions_overall_scoring_method` | `overall_scoring_method in ('accumulated', 'percentage')` |
| `edition_category_weights` | `edition_category_weights_weight_range` | `weight > 0` and `weight <= 100` |
| `judge_tally_photos` | `judge_tally_photos_size_limit` | `size <= 1572864` |
| `deliberations` | `deliberations_status_valid` | `status in ('in_deliberation', 'finalized')` |
| `deductions` | `deductions_points_positive` | `points_tenths > 0` |
| `deduction_reports` | `deduction_reports_points_positive` | `points_tenths > 0` |
| `deduction_reports` | `deduction_reports_status_known` | `status in ('pending', 'approved', 'rejected', 'withdrawn')` |
| `deductions` | `deductions_one_target` | `(event_id is null) <> (category_id is null)` (SEMS-79) |
| `deduction_reports` | `deduction_reports_one_target` | `(event_id is null) <> (category_id is null)` (SEMS-79) |
| `deduction_reports` | `deduction_reports_category_fixed` | `category_id is null or kind = 'fixed'` (SEMS-79) |
| `deduction_reports` | `deduction_reports_kind_known` | `kind in ('fixed', 'per_judge', 'percent')` (SEMS-77) |
| `deduction_reports` | `deduction_reports_amount_matches_kind` | `percent` has a null `points_tenths` and `percent_hundredths` from 1 to 10000; any other kind has `points_tenths` and a null `percent_hundredths` (SEMS-77) |
| `additions` | `additions_points_range` | `points_tenths > 0` and `points_tenths <= 100000` |
| `additions` | `additions_place_positive` | `place is null` or `place >= 1` |
| `awards` | `awards_points_range` | `points_tenths >= 0` and `points_tenths <= 100000` |
| `award_places` | `award_places_place_range` | `place between 2 and 5` (SEMS-77) |
| `award_places` | `award_places_points_range` | `points_tenths <= 100000` (SEMS-77) |
| `award_segments` | `award_segments_weight_range` | `weight_hundredths between 1 and 10000` (SEMS-77) |
| `award_winners` | `award_winners_place_range` | `place between 1 and 5` (SEMS-77) |
| `publication_staff` | `publication_staff_name_length` | `char_length(name) >= 2` (SEMS-81) |
| `publication_staff` | `publication_staff_role_known` | `role in ('writer', 'photojournalist')` (SEMS-81) |
| `round_editorial_statuses` | `round_editorial_statuses_status_known` | `status in ('pending', 'pubmat_created', 'posted')` (SEMS-81) |
| `round_editorial_statuses` | `round_editorial_statuses_post_url_https` | `post_url is null or post_url like 'https://%'` (SEMS-81) |
| `round_sides` | `round_sides_side_valid` | `side in (1, 2)` |
| `round_sides` | `round_sides_one_source` | Exactly one of `event_entry_id` and `source_round_id` is set |
| `round_sides` | `round_sides_outcome_valid` | `source_outcome` is null without `source_round_id`, and `winner` or `loser` with it |
| `events` | `events_competition_format_valid` | `competition_format in ('final_ranking', 'round_robin', 'single_elimination', 'double_elimination', 'round_robin_final')` (SEMS-70; `round_robin_final` since SEMS-78) |
| `events` | `events_period_counts_valid` | `period_count` and `final_period_count` between 0 and 9, and both 0 or both above 0 (SEMS-78) |
| `events` | `events_period_label_set` | `period_count = 0` or `period_label` is not null (SEMS-78) |
| `events` | `events_period_winner_rule_known` | `period_winner_rule in ('most_periods_won', 'highest_total')` (SEMS-78) |
| `result_entries` | `result_entries_period_scores_list` | `period_scores` is null or a JSON array of 1 to 10 items (SEMS-78) |
| `rounds` | `rounds_bracket_valid` | `bracket` is null or one of `winners`, `losers`, `grand_final`, `third_place`, `group` (SEMS-70), `final` (SEMS-78) |
| `rounds` | `rounds_bracket_placement_complete` | `bracket`, `bracket_round` and `bracket_position` are all null, or `bracket` is set with `bracket_round` from 1 to 127 and `bracket_position` from 1 to 64 (SEMS-70) |
| `rounds` | `rounds_conditional_in_bracket` | `is_conditional` is false or `bracket` is set (SEMS-70) |

## Generated columns

Five tables use a stored generated column (on SQLite `volunteer_assignments.scope_key` is virtual) to give NULL-aware uniqueness or a one-per-group guarantee. In the live schema the `edition_scope`, `label_key` and `scope_key` columns are nullable, because `storedAs()` adds no NOT NULL, and their `COALESCE` means they never hold NULL in practice.

| Table | Generated column | Expression | Constraint it carries |
|---|---|---|---|
| `editions` | `active_real_slot` | `case when kind = 'real' and status = 'active' then 1 else null end` | UK, at most one active real edition |
| `settings` | `edition_scope` | `coalesce(edition_id, 0)` | UK (`edition_scope`, `key`), global keys stay unique |
| `event_entries` | `label_key` | `coalesce(label, '')` | UK (`event_id`, `team_id`, `label_key`) |
| `volunteer_assignments` | `primary_slot` | `case when is_primary then 1 else null end` | UK (`event_id`, `scope_key`, `primary_slot`), one primary per scope (SEMS-67) |
| `volunteer_assignments` | `scope_key` | `coalesce(round_id, 0)` | UK (`event_id`, `scope_key`, `user_id`), one row per volunteer and scope. Stored on MySQL, virtual on SQLite, because SQLite cannot add a stored generated column with `ALTER TABLE` (D139) |
| `result_versions` | `scope_key` | `coalesce(round_id, 0)` | UK (`event_id`, `scope_key`, `version_number`), version numbers per event and scope |

Both MySQL 8.4 and SQLite support stored generated columns. Laravel's `storedAs()` is the schema method, and the migrations use it with expressions both engines share. Spike S8 ([21-delivery-plan.md](21-delivery-plan.md)) is covered by `tests/Spikes/SchemaPortabilityTest.php`, which runs on SQLite in the suite. The fallback that was designed for a generated column that SQLite cannot create (an Action-level uniqueness check plus a MySQL-only unique index) was not needed. The CI job `mysql` runs every migration on a MySQL 8.4 server (`migrate:fresh --seed`, then the whole suite). It was green on `main` on 2026-10-11 with the first 43 ([20-testing.md](20-testing.md)). The two SEMS-18 migrations have not run in that job yet. A real host has not run them (OI-70).

## Enums

Backed string enums, cases in TitleCase, values in snake_case ([04-architecture.md](04-architecture.md)). The values below are the ones in code. Those marked `*` were proposals in TB-2 because the PRD named the column but not the values, and they are now the implemented values. Each enum lives in its feature's `Enums` folder, except `Role`, `ActorKind`, the audit enums, `SettingKey`, `SettingType` and `ProblemType`, which are shared (`app/Shared`).

| Enum | Values |
|---|---|
| `Role` | `super_admin`, `admin`, `organizer`, `tabulator`, `publication`, `volunteer`. Judges are records, not roles. `Role::fromStored` maps the values before SEMS-33 (`jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`), which old audit rows keep (D55) |
| `EditionKind` | `real`, `rehearsal` |
| `EditionStatus` | `draft`, `active`, `closed` |
| `OverallScoringMethod` | `accumulated` (default, label "Accumulated points"), `percentage` (label "Percentage-based"). Stored in `editions.overall_scoring_method` (D51) |
| `ScoringFormat` | `rank_points`, `round_robin`, `rubric`. Since SEMS-70 the form offers `round_robin` only on an event that already has it (D148) |
| `CompetitionFormat` | `final_ranking` (label "Final ranking only", the default), `round_robin` ("Round robin"), `single_elimination` ("Single elimination"), `double_elimination` ("Double elimination"), `round_robin_final` ("Round robin and final", SEMS-78, D193), each with a description on the form. Stored in `events.competition_format` (D148) |
| `PeriodWinnerRule` | `most_periods_won` ("Most periods won"), `highest_total` ("Highest total"), each with a description on the form. Stored in `events.period_winner_rule` (SEMS-78, D195) |
| `TiePolicy` | `average`, `share_higher`, `share_lower` |
| `ForfeitPolicy` | `close_gap` (default), `keep_rank` |
| `RoundRule` | `none`, `last_round_only`, `sum_of_round_scores`, `weighted_rounds` |
| `RoundKind`* | `informational`, `judged` |
| `RoundFormat` | `match` (label "Match"), `ranked` (label "Ranked", the default). Stored in `rounds.format` (D133) |
| `SideOutcome` | `winner`, `loser`. Stored in `round_sides.source_outcome` (D133) |
| `BracketSide` | `winners` ("Winners bracket"), `losers` ("Losers bracket"), `grand_final` ("Grand final"), `third_place` ("Battle for Third"), `group` ("Round robin"), `final` ("Final", the final of a round robin and final, SEMS-78, D193). Stored in `rounds.bracket` (D148). Every case but `group` is an elimination bracket, which refuses a draw (D153) |
| `MatchState` | `waiting` ("Waiting for teams"), `ready` ("Next to play"), `awaiting_approval` ("Result awaiting approval"), `decided` ("Decided"), `drawn` ("Draw"), `what_if` ("What if, not saved"), `not_needed` ("Not needed"). Never stored: read by `ResolveBracket` (D151) |
| `TeamStanding` | `alive` ("Unbeaten"), `in_losers_bracket` ("In the losers bracket"), `eliminated` ("Out"), `champion` ("Champion"), `playing` ("In the league"). Never stored: read by `ResolveBracket` (D151) |
| `EntryStatus` | `competing`, `forfeit`, `disqualified`, `no_show` |
| `VersionState` | `draft`, `submitted`, `under_review`, `rejected`, `approved`, `locked`, `reopened`, `superseded`, `discarded` |
| `VerificationDecision`* | `opened`, `claim_expired`, `approved`, `corrected_approved`, `rejected`, `locked`, `reopened`, `reopen_approved`, `reopen_discarded`, `superseded`, `forfeit_confirmed`, `disqualified`, `photo_waived`, `note` |
| `ForfeitReportStatus`* | `reported`, `confirmed`, `dismissed` |
| `AttachmentKind`* | `score_sheet`, `late_evidence`, `forfeit_photo` |
| `JudgeMethod` | `average`, `trimmed_mean`, `rank_sum`, `unset` |
| `StandingView`* | `official`, `projected`, `released` |
| `DeductionKind` | `fixed` ("Fixed points"), `per_judge` ("Points per judge"), `percent` ("Percent of the segment score"). Stored in `deduction_reports.kind` (D184) |
| `DeductionTarget` | `event` ("One event"), `category` ("Category total"). Not stored: read from which of `event_id` and `category_id` is set (SEMS-79, D204) |
| `DeliberationStatus` | `not_started` (never stored: no row), `in_deliberation`, `finalized`. Stored in `deliberations.status` (D79) |
| `TieRuleType` | `total_points`, `gold_count`, `silver_count`, `bronze_count`, `event_rank`, `category_points`, `fewer_forfeits`, `manual`. The parameter of `event_rank` and `category_points` is stored in `param_event_id` and `param_category_id`, not in the value |
| `UnlockRequestStatus` | `pending`, `approved`, `declined` |
| `StaffRole` | `writer` ("Writer"), `photojournalist` ("Photojournalist"). Stored in `publication_staff.role` (SEMS-81, D224) |
| `EditorialStatus` | `pending` ("Pending"), `pubmat_created` ("Pubmat created"), `posted` ("Posted"). Stored in `round_editorial_statuses.status` (SEMS-81, D226) |
| `ActorKind` | `user`, `judge`, `system`. Stored in `audit_log.actor_type` |
| `AuditAction` | Dotted names that group by subject: `result.submitted`, `result.opened`, `result.claim_expired`, `result.approved`, `result.corrected`, `result.rejected`, `result.locked`, `result.reopened`, `result.reopen_approved`, `result.reopen_discarded`, `result.superseded`, `result.note_added`, `result.photo_waived`, `result.photo_attached`, `result.published`, `forfeit.reported`, `forfeit.confirmed`, `forfeit.dismissed`, `forfeit.photo_attached`, `entry.disqualified`, `judge.locked`, `judge.unlocked`, `judge.assigned`, `judge.assignment_removed`, `judge.scores_entered_by_coa`, `segment.scores_entered_by_coa` (SEMS-77, subject `result_version`), `judge.pin_reset`, `judge.lockout`, `judge.unlock_requested`, `judge.unlock_request_answered`, `judging.setup_updated`, `auth.login_failed`, `auth.lockout`, `auth.denied`, `account.created`, `account.updated`, `account.deactivated`, `account.password_reset`, `account.impersonation_started`, `account.impersonation_ended`, `event.created`, `event.updated`, `event.rescheduled`, `points_table.updated`, `round.updated`, `tiebreaker.opened` (SEMS-77, subject `round`), `bracket.generated`, `bracket.teams_swapped` (SEMS-70, subject `event`), `bracket.league_tie_settled` (SEMS-78, subject `event`, the finalists, the tied teams and the reason, D194), `settings.updated`, `edition.updated`, `directory.updated`, `standings.recomputed`, `tie.decided`, `deliberation.started`, `deliberation.finalized`, `deduction.recorded`, `deduction.removed`, `addition.recorded`, `addition.removed`, `award.created`, `award.updated`, `award.archived`, `award.deleted`, `award.winner_assigned`, `award.winner_removed`, `release.run`, `rehearsal.reset`, `demo.purged`, `backup.triggered`, `job.retried`, and since SEMS-81 `publication_staff.created`, `publication_staff.updated`, `publication_staff.deactivated`, `publication_staff.reactivated`, `coverage.assigned`, `coverage.unassigned`, `editorial_status.changed` (D224 to D226) |
| `AuditSubject` | `user`, `judge`, `judge_assignment`, `judging_setup`, `edition`, `event`, `event_session`, `points_table`, `round`, `result_version`, `result_entry`, `forfeit_report`, `setting`, `team`, `department` (`LegacyDepartment`, kept for audit rows written before SEMS-33; new rows use `team`), `category`, `venue`, `standing`, `deliberation`, `deduction`, `addition`, `award`, `award_winner`, `release`, `backup`, `failed_job`, and since SEMS-81 `publication_staff` and `editorial_status` (coverage changes use `round`) |
| `NotificationType` | `result.submitted`, `result.under_review`, `result.approved`, `result.corrected`, `result.rejected`, `result.reopened`, `result.locked`, `result.late_evidence`, `forfeit.reported`, `judging.round_locked`, `judging.round_tabulated`, `judging.tabulation_blocked`, `judging.unlocked`, `schedule.changed`, `release.completed`, `verification.queue_age_exceeded`, `health.alert` |
| `NotificationChannel` | `database`, `reverb`, `web_push`, `telegram`, `messenger`, `email`. `database`, `reverb` and, since SEMS-60, `telegram` are used. The rest are the planned channels. `isExternal()` is true for every case but the first two (NTF-04) |
| `DeliveryStatus` | `sent`, `failed`, `skipped` |

## History, immutability and deletion policy

D26: **content is append-only, lifecycle is a projection.** The rule that was written as "never updated" is made precise below.

| Data | Policy |
|---|---|
| `result_versions` content columns, `result_entries`, `attachments` | Never updated after the version leaves Draft. A volunteer edit inside the edit window, a tabulator correction and a reopen each insert a **new** version row. The previous Submitted or Approved version becomes Superseded (lifecycle change) |
| `result_versions` lifecycle columns (`state`, `submitted_at`, `approved_at`, `release_at`, `published_at`, `locked_at`) | The only mutable columns. Each is written once or moves forward along the state machine. Every change is paired with an `audit_log` row in the same transaction, and every change from the first tabulator action onward also with an append-only `verification_decisions` row (T1 and T7 are volunteer or system actions, audited only). As built T13 and T14 differ: the `result.superseded` audit row is written in the submit transaction, and the `superseded` decision row and the claim deletion are written after commit by the queued listener `ReleaseClaimOnSupersede` (`RecordSupersededAction`, three tries) |
| `events.official_version_id`, `rounds.official_version_id` | Mutable pointers. Updated inside the same transaction as the approval, correction or reopen that moves them |
| `verification_decisions`, `tie_decisions`, `audit_log`, `schedule_changes`, `tabulations`, `standing_snapshots`, `published_snapshots`, `notification_log`, `judge_tally_photos` | Insert-only. No update or delete path, and the model refuses both |
| `deliberations` | Status moves forward once, from `in_deliberation` to `finalized`, with `finalized_at`, `finalized_by` and `finalize_note`. The model refuses any update once `finalized` and every delete (D79) |
| `deductions` | One update only, while In deliberation: the soft removal (`removed_at`, `removed_by`, `removal_reason`). The model refuses every delete (D80) |
| `deduction_reports` | Free while Pending for its filer, then one move to Approved, Rejected or Withdrawn; Approved may return to Pending only. Never deleted one by one (D167, D168) |
| `additions` | One update only, before Finalize: the soft removal (`removed_at`, `removed_by`, `removal_reason`, `active_key` cleared). The model refuses every other update and every delete (D93) |
| `award_winners` | One update only, while In deliberation: the soft removal (`removed_at`, `removed_by`, `removal_reason`, `active_key` cleared). The model refuses every other update and every delete (D144) |
| `awards` | Updated or deleted by the organizer only while no winner is active, before Finalize and in an edition that is not closed. Archived instead of deleted once it had a winner (D142) |
| Generated `rounds` and their `round_sides` | Replaced or removed as a whole by `GenerateBracketAction`, and two team sides swapped by `SwapBracketTeamsAction`, only while the event has no result version or forfeit report. Afterwards only the name, schedule, venue and day of a generated round change (D154) |
| `publication_staff` | Name, role and `is_active` change. Never deleted: deactivated instead (D224) |
| `coverage_assignments`, `round_editorial_statuses` | Mutable by publication through the Coverage Actions, each change with an audit row in the same transaction. Removed with their round by the cascade (D229). The rehearsal reset does not touch them because it keeps the rounds |
| `forfeit_reports` | Only `status` (and `updated_at`) may change. The model refuses any other update and every delete |
| `unlock_requests` | One update only, while `pending`: the answer columns (`status`, `answered_by`, `answered_at`, `answer_reason`). The model refuses anything after that and every delete |
| `judge_scores`, `judge_round_locks` | Draft scores of an unlocked revision are mutable. A locked revision never changes (the model refuses an update or delete of a score whose revision has a lock row, also after that lock was unlocked). Unlock sets `unlocked_at`, `unlocked_by` and `unlock_reason` once, and later edits create a new revision |
| `verification_claims`, `idempotency_keys` | Ephemeral. Claims are deleted on release or expiry (`sems:verification:expire-claims`). Keys expire after 7 days (`sems:idempotency:prune`) |
| `events`, `event_sessions`, `event_entries`, `teams`, `users` | Soft delete. Blocked when results exist |
| Rehearsal edition data | Deleted by `sems:rehearsal:reset`: the results, verification claims and decisions, judge scores, locks, tally photos, unlock requests, tabulations, standing snapshots, tie decisions, the deliberation and its deductions, the deduction reports with their photos and files (`PurgeDeductionReportsAction`, purge order 31), the additions, the award winners (the awards stay), the notification log of the edition, the photo files (deleted after the transaction commits) and the official pointers. The scenario (events, entries, points tables, assignments, rounds, judges) stays, and so does the audit log, which gets one `rehearsal.reset` row |
| Photos | Kept for the retention period (OI-25), then deleted by a scheduled command for archived editions. That command is not built. The rehearsal reset is the only job that deletes photo files |

How it is enforced:

1. The model for `ResultVersion` throws `ImmutableRecordException` for an update of any column outside `state`, `submitted_at`, `approved_at`, `release_at`, `published_at`, `locked_at` and `updated_at` once the stored `state` is not `draft`, and for every delete. `ResultEntry`, `Attachment`, `AuditLogEntry`, `NotificationLogEntry` and the other insert-only models throw for any update or delete. Pest tests prove it (`app/Features/*/Tests/Feature/Models`, and `app/Features/Audit/Tests/Feature/AuditLogEntryTest.php` for the audit log).
2. Application code has no update or delete path for the insert-only tables. The model guards fire on Eloquent saves and deletes only. A query-builder mass update or delete does not fire them, and the rehearsal purge uses exactly that, so the guards are a code-level control and not a database one.
3. Where the host allows separate database users, the application user gets `INSERT` and `SELECT` only on the insert-only tables. MySQL also supports column-level `UPDATE` grants, so the same user can be limited to the lifecycle columns of `result_versions`. This is optional hardening, not required for MVP.

## Edition scoping and multi-edition design

- `edition_id` is carried directly by `events`, `tie_break_rules`, `edition_category_weights`, `settings` (optional), `standing_snapshots`, `published_snapshots`, `tie_decisions`, `deliberations`, `deductions`, `deduction_reports`, `additions`, `awards`, `publication_staff` (SEMS-81), `audit_log` (optional) and `notification_log` (optional). Everything else reaches an edition through its event.
- Global tables are `teams`, `categories` and `venues`. Per-edition overrides, such as a changed team colour, would go in an `edition_teams` table. They are not needed in MVP because teams are fixed (D2).
- A scope applies the current edition to every edition-specific query. Rehearsal editions use the same code path with `kind = rehearsal`. Rehearsal data never reaches the public snapshot or external channels.
- The current edition is `CurrentEdition::resolve()`: the edition an admin or organizer user selected in the switcher, else the active real edition, else the only rehearsal edition that is not closed while `flags.rehearsal_visible` is on (D45, ASSUMED). `activeReal()` is real-only and is what the release run and Health use. The public pages use `CurrentEdition::publicCandidates()`: the active real edition alone, else the closed real editions newest first, never a rehearsal edition (D64).
- The public page serves the single active real edition. A closed real edition keeps its last snapshot and shows a Final badge, and no new release runs ([14-public-ranking.md](14-public-ranking.md)).
- The public schedule (`/schedule`) reads `event_sessions`, the scheduled `rounds` with their resolved sides (SEMS-67, through `RoundSchedule`), the teams in `event_entries` and the latest `schedule_changes.created_at` per session made on or after the first day of the edition (Manila time). It never reads `schedule_changes.before`, `after` or `changed_by`, or `participant_names`.
- Next year: clone events (R2) and start a new edition. Old editions stay readable and archived.

## Migration notes

| Topic | Note |
|---|---|
| Starter migrations | `0001_01_01_000000_create_users_table` (also `password_reset_tokens` and `sessions`), `..._create_cache_table` and `..._create_jobs_table` are applied. They are never edited. Migration `000200` changes `users` |
| Order as built | `2026_10_10_0001xx` directory tables, `000200` and `000210` accounts and tokens, `000300` and `000310` settings and audit log, `000400` editions, `000410` the edition foreign keys of settings and audit log, `0005xx` events, sessions, entries, points table, volunteer assignments, schedule changes and tie-break rules, `000600` rounds, `0007xx` result versions, entries, forfeit reports, attachments and idempotency keys, `000750` the circular pointers, `0008xx` verification, `0009xx` judging, `0010xx` standing snapshots and tie decisions, `0011xx` published snapshots, `0012xx` the notification log and the notifications table, then in SEMS-18 `2026_11_02_092123` (the overall scoring column of `editions`) and `2026_11_02_092125` (`edition_category_weights`), and in SEMS-33 `2026_11_08_181246` (stored staff role values), `2026_11_08_183750` (`departments` to `teams`) and `2026_11_09_141827` (no change on the way up; on rollback it turns `super_admin` into `admin` first, so the older code, which has no super administrator, can read every account). All three are reversible and tested in `tests/Feature/Migrations`. SEMS-51 added `2026_11_15_040557` (`deliberations`) and `2026_11_15_040559` (`deductions`). SEMS-52 added `2026_11_16_010412` (`additions`). SEMS-67 added `2026_11_28_080931` (round format and schedule), `080933` (`round_sides`), `080934` (the round scope of `volunteer_assignments`) and `080935` (the data move of round sessions into rounds), each reversible. The data move gives a round the time, venue and day of the one session of its event labelled with its name, makes it a match with those two sides when the session lists exactly two teams and the round is not judged, and soft-deletes the session. Sessions labelled "<Round> · Game N" are not touched. Rollback restores the session, or creates one for a round scheduled after the move, so up, down and up keeps every session, round, team and assignment (`tests/Feature/Migrations/MoveRoundSessionsIntoRoundsTest.php`) |
| Circular foreign key | `events` and `rounds` point at `result_versions` and `result_versions` points back at them. Migration `000750` adds both pointer foreign keys with `Schema::table` after the three tables exist. It runs on both engines and the S8 test proves the pointer is enforced |
| Check constraints | `DB::statement` behind a MySQL driver guard, see [Check constraints](#check-constraints). Applied migrations are not edited, so a new rule is a new migration |
| JSON | `json` columns work on both engines. SQLite stores them as text |
| Decimals | SQLite has no true decimal type. Engines compute with integer tenths and thousandths internally and convert at the boundary, and tests assert exact values ([09-scoring-rules.md](09-scoring-rules.md)) |
| Indexes on foreign keys | Laravel `foreignId()->constrained()` creates the index on MySQL. Add explicit composite indexes where the dictionary lists them. The single-column foreign key indexes are created automatically by MySQL (InnoDB indexes every foreign key) and not by SQLite, so a test run on SQLite has no index on a foreign key column that no explicit index covers. SEMS-42 (2026-11-10, D61) checked the hot queries of every page, endpoint and command against the live MySQL indexes: every index this dictionary lists exists and the hot queries use it, so no index was added. `audit_log (occurred_at)` and `notification_log (created_at)` for the unfiltered newest-first admin lists were tried and dropped, because MySQL 8.0 kept a full scan with filesort at the local volume (OI-153). SEMS-58 (2026-11-24, `EXPLAIN ANALYZE` on local MySQL 8.0.46, 1,041 demo audit rows) reversed that for the audit log: `ORDER BY occurred_at DESC, id DESC LIMIT 25` went from a table scan with sort (6.2 ms) to `Index scan on audit_log using audit_log_occurred_at_index (reverse)` (0.10 ms), so `audit_log (occurred_at)` was added (migration `2026_11_24_145125`, reversible). The edition-filtered list keeps (`edition_id`, `occurred_at`). The cost is one more secondary index on an append-only table with a rising timestamp. `notification_log (created_at)` is still not added: the demo has 0 notification rows, so no plan can prove it (OI-153 stays open for it) |
| Seeders | `DatabaseSeeder` calls `BrandingSeeder` (the NDDU branding, D58), `LocalAccountsSeeder` (which does nothing unless `APP_ENV` is `local` or `testing`), then `TeamSeeder`, `CategorySeeder` and `VenueSeeder`, which load the reference data of [29-reference-data.md](29-reference-data.md) idempotently (`updateOrCreate` and `firstOrCreate`). `DemoRehearsalSeeder` is not called by `DatabaseSeeder`. It creates one rehearsal edition with its scenario, four staff accounts, volunteers, judges and a judged event, through the same Actions the panels use, prints the generated passwords and PINs once and stores no secret ([23-runbook.md](23-runbook.md)). It refuses to run when a rehearsal edition exists. `DemoIntramuralsSeeder` is not called by `DatabaseSeeder` either. It runs only when `APP_ENV` is `local` or `testing` and builds the real-kind demo edition of D50 through the Actions ([23-runbook.md](23-runbook.md#demo-data)) |
| Factories | One per model in `database/factories`, used by the tests (TST-04) |

## Open items that touch the model

OI-27 (the organizer's request to unlock a judge: `unlock_requests` was built on the default design, a request record that a tabulator answers, so the item now awaits confirmation of that design), OI-52 (events without an end time: `ends_at` is nullable as built), OI-54 (duplicate event names: the unique key is built), OI-55 (evidence for forfeit and paper-tally photos: forfeit photos use `attachments.forfeit_report_id` and tally photos use `judge_tally_photos`, as built), OI-56 (role storage: the `users.role` column is built), OI-57 (rounding of average tie points), OI-99 (the percentage formula and rounding that use `edition_category_weights`), OI-100 (who may change the method or weights after the lock), OI-101 (which categories carry a weight in 2026, and whether a weight of 0 is allowed; the check constraint refuses 0 today), OI-145 (MySQL foreign key names that still say department), OI-186 (workbook deductions with no event: `deductions.event_id` is required, D80), OI-188 (a start that commits as the edition closes leaves an inert `deliberations` row). All are in [27-open-items.md](27-open-items.md).

## SEMS-82 tables and columns (2026-12-05)

| Table | Change | Migration | Decision |
|---|---|---|---|
| `events` | `side_labels` string(40), default `home_and_away` (`SideLabels`: `home_and_away`, `government_and_opposition`) | `2026_12_05_090000` | D232 |
| `events` | `cut_size` unsigned small int, null: on a pageant segment, the top N kept after it | `2026_12_05_100100` | D245 |
| `rounds` | `weight` unsigned small int, null: whole percent 1 to 100 for `weighted_rounds` | `2026_12_05_100000` | D244 |
| `deduction_reports` | `direction` string(20), default `deduction` (`ReportDirection`: `deduction`, `addition`), index (`edition_id`, `direction`, `status`). MySQL checks: direction known; an addition has no category and kind `fixed` | `2026_12_05_100000` | D238 |
| `additions` | `deduction_report_id` FK null to `deduction_reports` | `2026_12_05_100000` | D238 |
| `push_subscriptions` | New, see above | `2026_12_05_110000` | D247 |
| `documents` | New: `title` (120), `kind` (`guideline` or `manual`), `panel` (null unless manual), `path` unique, `original_name`, `size` (bytes), `uploaded_by` FK users, timestamps; index (`kind`, `panel`). MySQL checks: size at most 20,971,520; a panel only and always for a manual. Files on the `local` disk under `documents/`. Not edition scoped | `2026_12_05_120000` | D241 |
| `help_tickets` | New: `requester_id` FK users, `requester_name` (120), `panel`, `subject` (120), `message` text, `status` (default `open`), `reply` text null, `replied_by` FK null, `replied_at` null, timestamps; indexes `status`, (`requester_id`, `created_at`) | `2026_12_05_120100` | D242 |
| `audit_log` | Triggers `BEFORE UPDATE` and `BEFORE DELETE` refuse the change (`SIGNAL SQLSTATE '45000'`, SQLite `RAISE(ABORT)`) | `2026_12_05_090000` | D251 |
| `settings` | `public.category_filter` and the group `public_standings` removed | none | D233 |
