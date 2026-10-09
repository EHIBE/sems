# 07 Data model

| Field | Value |
|---|---|
| Topic | Every table, column, key, constraint, enum, and the immutability and deletion policy |
| Answers | Which feature owns a table. What a column holds. Which rows may never change. How edition scoping works. What differs between MySQL 8.4 and SQLite |
| Owns IDs | Rules `DM-01` to `DM-13` |
| Decisions | D19, D21, D26, D28, D32, D33 in [26-decisions.md](26-decisions.md) |
| Related | [05-feature-map.md](05-feature-map.md) (table ownership), [11-verification-and-audit.md](11-verification-and-audit.md), [08-api.md](08-api.md) |
| Status | Rebuilt in TB-2, 2026-10-09. No migration exists yet except the three starter migrations (`users`, `cache`, `jobs`) |

## Rules

| ID | Rule |
|---|---|
| DM-01 | Ids are `bigint unsigned` auto-increment. Tables have `created_at` and `updated_at` unless listed as insert-only, in which case they have `created_at` only |
| DM-02 | Time is stored in UTC and displayed in Asia/Manila. `config/app.php` keeps the timezone at UTC. Conversion happens in the presentation layer |
| DM-03 | Points are `decimal(6,1)`. Raw scores are `decimal(8,3)`. Never `float` |
| DM-04 | Soft deletes apply to `users`, `events`, `event_sessions`, `event_entries` and `departments`. Deleting any of them is blocked when results exist |
| DM-05 | Every validation rule is backed by a storage constraint where the engine allows it: unique, foreign key, not null, check |
| DM-06 | Index every column used in lookups, joins and sorting. Edition-scoped lists index `edition_id` first |
| DM-07 | A unique key over a nullable column does not stop duplicates (NULLs are distinct in MySQL and SQLite). Where uniqueness must hold for NULL, a stored generated key column carries it. See the generated columns section |
| DM-08 | Check constraints exist on MySQL 8.4 and are guarded by driver. SQLite cannot add them after table creation, so the same rule is also validated in the Action and covered by a test |
| DM-09 | Content of result versions, result entries, verification decisions, locked judge scores, tie decisions and audit rows is append-only. Lifecycle columns on `result_versions` are the only mutable columns on those tables. New rows supersede (D26) |
| DM-10 | Edition-specific tables carry `edition_id` directly or through a parent. Every edition-specific query is scoped to an edition |
| DM-11 | Foreign keys across features are allowed. Eloquent relations across features are not ([05-feature-map.md](05-feature-map.md)) |
| DM-12 | Migrations are reversible, live in `database/migrations`, are created with `php artisan make:migration`, and are never edited after they have been applied. They must run on MySQL 8.4 and SQLite without engine-specific SQL, unless wrapped in a driver guard |
| DM-13 | Inspect the live schema with the Boost `database-schema` tool before writing a migration or model |

## Overview: relationships between tables

Attributes are left out here. They are in the cluster diagrams and the dictionary below. Framework tables (`jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks`, `sessions`, `password_reset_tokens`) and Laravel's standard `notifications` table are not drawn. `notification_log` and `push_subscriptions` have polymorphic recipients and no foreign keys, so they appear only in the last cluster diagram.

```mermaid
erDiagram
    DEPARTMENTS |o--o{ USERS : "optional department"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : tokenable
    USERS ||--o{ NOTIFICATION_PREFERENCES : sets
    EDITIONS ||--o{ EVENTS : has
    EDITIONS ||--o{ TIE_BREAK_RULES : orders
    EDITIONS |o--o{ SETTINGS : scopes
    EDITIONS ||--o{ STANDING_SNAPSHOTS : computes
    EDITIONS ||--o{ PUBLISHED_SNAPSHOTS : publishes
    EDITIONS ||--o{ TIE_DECISIONS : records
    EDITIONS |o--o{ AUDIT_LOG : scopes
    CATEGORIES ||--o{ EVENTS : classifies
    CATEGORIES |o--o{ TIE_BREAK_RULES : "param"
    EVENTS |o--o{ TIE_BREAK_RULES : "param"
    VENUES |o--o{ EVENT_SESSIONS : hosts
    EVENTS ||--o{ EVENT_SESSIONS : schedules
    EVENT_SESSIONS ||--o{ SCHEDULE_CHANGES : logs
    USERS ||--o{ SCHEDULE_CHANGES : changed_by
    EVENTS ||--o{ EVENT_ENTRIES : includes
    DEPARTMENTS ||--o{ EVENT_ENTRIES : competes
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
        bigint department_id FK "nullable"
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
        tinyint active_real_slot UK "generated"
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
    DEPARTMENTS {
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
    DEPARTMENTS |o--o{ USERS : "optional"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : tokenable
    EDITIONS ||--o{ TIE_BREAK_RULES : orders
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
        bigint department_id FK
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
        bigint user_id FK
        boolean is_primary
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
        bigint official_version_id FK "nullable"
    }
    EDITIONS ||--o{ EVENTS : has
    CATEGORIES ||--o{ EVENTS : classifies
    EVENTS ||--o{ EVENT_SESSIONS : schedules
    VENUES |o--o{ EVENT_SESSIONS : hosts
    EVENTS ||--o{ EVENT_ENTRIES : includes
    DEPARTMENTS ||--o{ EVENT_ENTRIES : competes
    EVENTS ||--o{ POINTS_TABLE_ROWS : defines
    EVENTS ||--o{ VOLUNTEER_ASSIGNMENTS : assigns
    USERS ||--o{ VOLUNTEER_ASSIGNMENTS : works
    EVENT_SESSIONS ||--o{ SCHEDULE_CHANGES : logs
    EVENTS ||--o{ ROUNDS : has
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
        string channel
        string recipient_type
        bigint recipient_id
    }
    NOTIFICATION_PREFERENCES {
        bigint id PK
        bigint user_id FK
        string channel
        string notification_type
    }
    PUSH_SUBSCRIPTIONS {
        bigint id PK
        string subscribable_type
        bigint subscribable_id
        string endpoint UK
    }
    EDITIONS ||--o{ STANDING_SNAPSHOTS : computes
    EDITIONS ||--o{ TIE_DECISIONS : records
    EDITIONS ||--o{ PUBLISHED_SNAPSHOTS : publishes
    EDITIONS |o--o{ AUDIT_LOG : scopes
    USERS ||--o{ TIE_DECISIONS : decided_by
    USERS ||--o{ NOTIFICATION_PREFERENCES : sets
```

## Data dictionary

`PK` primary key, `FK` foreign key, `UK` unique. "Null" is `yes` when the column accepts NULL. Standard columns (`id`, `created_at`, `updated_at`) are implied unless the table is marked insert-only. Types are Laravel schema types. Values for enum columns are in the enums section.

### Accounts

**`users`** (starter table changed by the Accounts migration)

| Column | Type | Null | Notes |
|---|---|---|---|
| `name` | string | no | |
| `username` | string | no | UK. Login name for volunteers |
| `email` | string | yes | UK. Required for staff roles by validation. Volunteers have none by default. The starter column is `not null` and must be relaxed |
| `email_verified_at` | timestamp | yes | Starter column, unused |
| `password` | string | no | `hashed` cast. Initial passwords are generated and shown once |
| `remember_token` | string | yes | Starter column |
| `role` | string | no | `Role` enum, exactly one per user (FR-ACC-001). Index. See OI-56 |
| `department_id` | bigint | yes | FK `departments`. Optional department for volunteers (FR-ACC-002) |
| `active` | boolean | no | Default true. Deactivation revokes all tokens and ends sessions (FR-ACC-010) |
| `must_change_password` | boolean | no | Default true for generated passwords (FR-ACC-008). Column added in TB-2 |
| `deleted_at` | timestamp | yes | Soft delete, blocked when results exist |

**`personal_access_tokens`** (Sanctum standard columns, not installed yet)

| Column | Type | Null | Notes |
|---|---|---|---|
| `tokenable_type`, `tokenable_id` | string, bigint | no | Morph to `User` (volunteers) or `Judge` (judge tokens) |
| `name` | string | no | |
| `token` | string(64) | no | UK, hashed by Sanctum |
| `abilities` | text | yes | `volunteer`, or `judge:event:{id}` |
| `last_used_at` | timestamp | yes | |
| `expires_at` | timestamp | yes | 14 days for volunteers, event end plus 6 hours for judges (FR-ACC-005, FR-ACC-006) |

Other starter tables owned by no feature: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### Editions

**`editions`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `name` | string | no | Editable by SSG (FR-SET-001) |
| `year` | smallint | no | |
| `starts_on`, `ends_on` | date | no | |
| `status` | string | no | `EditionStatus` |
| `kind` | string | no | `EditionKind` |
| `release_delay_minutes` | unsigned smallint | no | Default 120 |
| `active_real_slot` | tinyint | yes | Stored generated: 1 when `kind = real` and `status = active`, else NULL. Unique, so at most one active real edition exists (FR-EVT-002). Index (`kind`, `status`) |

**`tie_break_rules`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions` |
| `position` | unsigned smallint | no | UK (`edition_id`, `position`). `total_points` is always position 1 |
| `rule_type` | string | no | `TieRuleType` |
| `param_event_id` | bigint | yes | FK `events`. Set only for `event_rank` |
| `param_category_id` | bigint | yes | FK `categories`. Set only for `category_points`. Check: the parameter that matches `rule_type` is the only one set |

### Directory

**`departments`**: `code` string UK, `name`, `team_name`, `color_fill`, `color_text`, `color_outline` (nullable), `logo_path` (nullable). Soft deletes.

**`categories`**: `slug` string UK, `name`, `color_token`, `sort` unsigned smallint. Categories are data, not an enum, because the two reference schedules use different category sets ([29-reference-data.md](29-reference-data.md)).

**`venues`**: `name` string UK, `notes` text nullable.

### Events

**`events`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | no | FK `editions`. UK (`edition_id`, `name`). Index (`edition_id`, `category_id`). See OI-54 for the duplicate-name rule |
| `category_id` | bigint | no | FK `categories` |
| `name` | string | no | |
| `scoring_format` | string | no | `ScoringFormat` |
| `is_scored`, `is_judged` | boolean | no | `is_scored = false` keeps ceremonies and masses on the schedule without result entry (FR-EVT-013) |
| `tie_policy` | string | no | `TiePolicy`, default `average` |
| `forfeit_policy` | string | no | `ForfeitPolicy`, default `close_gap` |
| `round_rule` | string | no | `RoundRule`, default `none` |
| `release_delay_override` | unsigned smallint | yes | Minutes. Overrides the edition delay |
| `official_version_id` | bigint | yes | FK `result_versions`. Points at the official **final ranking** version only (D28). Mutable pointer |
| `locked_at` | timestamp | yes | Set when COA locks the event |
| `deleted_at` | timestamp | yes | Soft delete |

**`event_sessions`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_id` | bigint | no | FK `events` |
| `venue_id` | bigint | yes | FK `venues`. Nullable because a source schedule row can lack a venue (SIDHI Likas Teatro) |
| `starts_at` | timestamp | no | Index (`event_id`, `starts_at`) and (`starts_at`) |
| `ends_at` | timestamp | yes | Nullable because FLORA lists only a start time (D33). See OI-52 |
| `label` | string | yes | For example "Round 1" |
| `day_number` | decimal(3,1) | yes | Decimal because SIDHI has Day 0.5 |
| `deleted_at` | timestamp | yes | Soft delete |

**`event_entries`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_id` | bigint | no | FK `events` |
| `department_id` | bigint | no | FK `departments` |
| `label` | string | yes | Distinguishes several entries of one department |
| `label_key` | string | no | Stored generated `COALESCE(label, '')`. UK (`event_id`, `department_id`, `label_key`) |
| `participant_names` | text | yes | Not used unless SSG supplies rosters (OI-40). Personal data, see [18-privacy.md](18-privacy.md) |
| `deleted_at` | timestamp | yes | Soft delete |

**`points_table_rows`**: `event_id` FK, `rank` unsigned smallint, `points` decimal(6,1). UK (`event_id`, `rank`). Check `points >= 0`. Contiguity from 1 and non-increasing order are validated in the Action (they span rows).

**`volunteer_assignments`**: `event_id` FK, `user_id` FK, `is_primary` boolean, `primary_slot` tinyint stored generated (1 when `is_primary`, else NULL). UK (`event_id`, `user_id`) and UK (`event_id`, `primary_slot`), so an event has at most one primary volunteer.

**`schedule_changes`** (insert-only): `event_session_id` FK, `changed_by` FK `users`, `before` json, `after` json. Index (`event_session_id`).

### Scoring

**`rounds`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `event_id` | bigint | no | FK `events` |
| `name` | string | no | |
| `sequence` | unsigned smallint | no | UK (`event_id`, `sequence`) |
| `kind` | string | no | `RoundKind` |
| `official_version_id` | bigint | yes | FK `result_versions`. The official version of this round. Mutable pointer |
| `entry_order` | json | yes | Ordered list of `event_entries` ids that sets the performance order (FR-JDG-007). Validated in the Action. If per-entry round state is needed later, a `round_entries` table replaces it |

There is no `round_results` table. Round results are `result_entries` under a `result_versions` row that has a `round_id` (D28). The earlier PRD draft had a separate `round_results` table, which duplicated this.

### Submissions

**`result_versions`**

| Column | Type | Null | Mutable | Notes |
|---|---|---|---|---|
| `event_id` | bigint | no | no | FK `events` |
| `round_id` | bigint | yes | no | FK `rounds`. NULL means the final ranking of the event (D28) |
| `scope_key` | bigint | no | n/a | Stored generated `COALESCE(round_id, 0)` |
| `version_number` | unsigned int | no | no | UK (`event_id`, `scope_key`, `version_number`). Monotonic per event and scope |
| `state` | string | no | **yes** | `VersionState`. Lifecycle ([11-verification-and-audit.md](11-verification-and-audit.md)). Index (`state`, `submitted_at`) |
| `corrected` | boolean | no | no | True on a version created by a COA correction |
| `client_uuid` | uuid | yes | no | UK. Null for system-made versions (judging tabulation, COA correction) |
| `created_by` | bigint | yes | no | FK `users`. Null for the system (tabulation) |
| `remarks` | text | yes | no | |
| `client_created_at` | timestamp | yes | no | Device clock time of the submission. Display only, never used for ordering or rules ([08-api.md](08-api.md)) |
| `photos_expected` | unsigned tinyint | no | no | Default 0. COA waits for the photos or records a photo waiver (FR-VER-004, [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)) |
| `reopened_from_id` | bigint | yes | no | FK `result_versions`, self reference |
| `submitted_at` | timestamp | yes | **yes** | Set once on Draft to Submitted |
| `approved_at` | timestamp | yes | **yes** | Set once on approval |
| `release_at` | timestamp | yes | **yes** | Set once on approval. Index (`release_at`, `published_at`) |
| `published_at` | timestamp | yes | **yes** | Set once by the release command |
| `locked_at` | timestamp | yes | **yes** | Set once on lock |

**`result_entries`** (insert-only, children of a version): `result_version_id` FK, `event_entry_id` FK, `status` (`EntryStatus`), `rank` unsigned smallint nullable (null for forfeit, disqualified, no show), `raw_score` decimal(8,3) nullable. UK (`result_version_id`, `event_entry_id`). There is no `points_awarded` column: points are derived by the pure engine (FR-SCR-010), and a stored value on an immutable row would go stale if COA reopens and unlocks the points table. The per-event points breakdown is stored in `standing_snapshots.rows`.

**`attachments`** (insert-only)

| Column | Type | Null | Notes |
|---|---|---|---|
| `result_version_id` | bigint | yes | FK. Index |
| `forfeit_report_id` | bigint | yes | FK `forfeit_reports`. Check: exactly one of the two foreign keys is set. See OI-55 for paper-tally photos |
| `kind` | string | no | `AttachmentKind` |
| `disk`, `path` | string | no | Private disk only. Served through an authorised route |
| `mime` | string | no | `image/jpeg` or `image/webp` |
| `size` | unsigned int | no | Bytes, at most 1.5 MB |
| `sha256` | char(64) | no | |

**`forfeit_reports`**: `event_id` FK, `event_entry_id` FK, `reported_by` FK `users`, `reason` text, `status` (`ForfeitReportStatus`). Index (`event_id`).

**`idempotency_keys`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `key` | uuid | no | UK. The client's `Idempotency-Key` |
| `actor_id` | bigint | no | FK `users` |
| `route` | string | no | |
| `request_hash` | char(64) | no | Detects the same key with a different payload (422) |
| `response_status` | unsigned smallint | no | |
| `response_body` | json | no | Replayed on a retry with the same key and payload |
| `expires_at` | timestamp | no | Pruned after 7 days |

The earlier PRD draft stored a `response_hash`. A hash cannot be replayed, so `request_hash`, `response_status` and `response_body` replace it.

### Verification

**`verification_claims`**: `result_version_id` FK UK, `claimed_by` FK `users`, `claimed_at`, `expires_at` (claim expires after 10 minutes without action). Claims are ephemeral and are deleted on release or expiry. They are not part of the append-only set.

**`verification_decisions`** (insert-only)

| Column | Type | Null | Notes |
|---|---|---|---|
| `result_version_id` | bigint | no | FK. Index |
| `decided_by` | bigint | yes | FK `users`. Null when the system acts (claim expiry, supersede) |
| `decision` | string | no | `VerificationDecision`. One row per lifecycle transition and per COA note |
| `from_state`, `to_state` | string | yes | `VersionState`. Null for a note |
| `reason` | text | yes | Required for reject, correct, reopen, discard, disqualify, photo waiver |

### Judging

**`judges`**: `name`, `handle` string UK (for example `HYS-J03`), `affiliation` nullable, `failed_attempts` unsigned tinyint default 0, `locked_until` timestamp nullable. The lockout counters are per handle, as FR-ACC-007 says (D32).

**`judging_setups`**: `event_id` FK UK, `method` (`JudgeMethod`, default `unset`), `scale_min`, `scale_max`, `scale_step` decimal(8,3). Round-level criteria overrides are R2 ([10-judging-rules.md](10-judging-rules.md)) and have no column yet.

**`criteria`**: `judging_setup_id` FK, `name`, `weight` decimal(5,2), `sequence` unsigned smallint. UK (`judging_setup_id`, `sequence`). Weights total 100 by validation in the Action.

**`judge_assignments`**

| Column | Type | Null | Notes |
|---|---|---|---|
| `judging_setup_id` | bigint | no | FK. UK (`judging_setup_id`, `judge_id`) |
| `judge_id` | bigint | no | FK `judges` |
| `pin_hash` | string | no | Hashed. Shown once at creation or reset |
| `pin_issued_at` | timestamp | no | |
| `removed_at` | timestamp | yes | SSG removal of a judge who does not show. Audited ([10-judging-rules.md](10-judging-rules.md)) |

**`judge_scores`**: `judge_assignment_id` FK, `round_id` FK, `event_entry_id` FK, `criterion_id` FK, `revision` unsigned smallint (default 1), `value` decimal(8,3). UK (`judge_assignment_id`, `round_id`, `event_entry_id`, `criterion_id`, `revision`). Rows of the current unlocked revision are draft and upserted. Once the revision is locked the rows never change. After a COA unlock the judge's edits insert rows with `revision + 1`.

**`judge_round_locks`**: `judge_assignment_id` FK, `round_id` FK, `revision` unsigned smallint, `locked_at`, `unlocked_at` nullable (set once), `unlocked_by` FK `users` nullable, `unlock_reason` text nullable. UK (`judge_assignment_id`, `round_id`, `revision`).

**`tabulations`** (insert-only): `round_id` FK, `method`, `inputs_hash` char(64), `output` json, `result_version_id` FK. Index (`round_id`).

### Standings and publication

**`standing_snapshots`** (insert-only): `edition_id` FK, `view` (`StandingView`), `computed_at`, `rows` json (per-department totals and the per-event points breakdown), `inputs_hash` char(64). Index (`edition_id`, `view`, `computed_at`). The latest row per (edition, view) is current. Standings are never edited, only recomputed.

**`tie_decisions`** (insert-only): `edition_id` FK, `department_ids` json, `decided_order` json, `decided_by` FK `users`, `reason` text.

**`published_snapshots`** (insert-only): `edition_id` FK, `version` unsigned int, `payload` json. UK (`edition_id`, `version`).

### Audit, notifications, settings

**`audit_log`** (insert-only, `occurred_at` instead of `created_at`)

| Column | Type | Null | Notes |
|---|---|---|---|
| `edition_id` | bigint | yes | FK. Null for events before an edition is resolved, such as a failed login. Index (`edition_id`, `occurred_at`) |
| `occurred_at` | timestamp | no | Server time, UTC |
| `actor_type`, `actor_id` | string, bigint | no | `user`, `judge` or `system` |
| `action` | string | no | For example `result.approved`, `auth.denied` |
| `subject_type`, `subject_id` | string, bigint | yes | Index |
| `before`, `after` | json | yes | Changed fields only |
| `reason` | text | yes | |
| `ip`, `user_agent` | string | yes | Staff and token requests |
| `prev_hash`, `hash` | char(64) | yes | Stretch S-6 hash chain |

**`notification_log`** (insert-only, one row per channel attempt): `notification_type`, `channel`, `recipient_type`, `recipient_id`, `status`, `attempts`, `error` text nullable. Index (`status`, `created_at`).

**`notification_preferences`**: `user_id` FK, `channel`, `notification_type`, `enabled` boolean. UK (`user_id`, `channel`, `notification_type`).

**`push_subscriptions`**: package standard (R2), `subscribable_type`, `subscribable_id`, `endpoint` UK, keys.

**`notifications`**: Laravel database notification table, standard.

**`settings`**: `edition_id` FK nullable, `edition_scope` bigint stored generated `COALESCE(edition_id, 0)`, `key` string, `value` json. UK (`edition_scope`, `key`).

## Generated columns

Five tables use a stored generated column to give NULL-aware uniqueness or a one-per-group guarantee.

| Table | Generated column | Expression | Constraint it carries |
|---|---|---|---|
| `editions` | `active_real_slot` | `CASE WHEN kind = 'real' AND status = 'active' THEN 1 END` | UK, at most one active real edition |
| `settings` | `edition_scope` | `COALESCE(edition_id, 0)` | UK (`edition_scope`, `key`), global keys stay unique |
| `event_entries` | `label_key` | `COALESCE(label, '')` | UK with event and department |
| `volunteer_assignments` | `primary_slot` | `CASE WHEN is_primary THEN 1 END` | UK, one primary per event |
| `result_versions` | `scope_key` | `COALESCE(round_id, 0)` | UK, version numbers per event and scope |

Both MySQL 8.4 and SQLite support stored generated columns. Laravel's `storedAs()` is the schema method. Spike S8 ([21-delivery-plan.md](21-delivery-plan.md)) proves it first: the first migration that uses one runs on both engines in the test suite, and the expressions are kept to functions both engines share. If a generated column cannot be created identically on SQLite, the fallback is an Action-level uniqueness check plus a MySQL-only guarded unique index.

## Enums

Backed string enums, cases in TitleCase, values in snake_case ([04-architecture.md](04-architecture.md)). Values marked `*` are proposals made in TB-2 because the PRD named the column but not the values.

| Enum | Values |
|---|---|
| `Role` | `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`, `volunteer`. Judges are records, not roles |
| `EditionKind` | `real`, `rehearsal` |
| `EditionStatus` | `draft`, `active`, `closed` |
| `ScoringFormat` | `rank_points`, `round_robin`, `rubric` |
| `TiePolicy` | `average`, `share_higher`, `share_lower` |
| `ForfeitPolicy` | `close_gap` (default), `keep_rank` |
| `RoundRule` | `none`, `last_round_only`, `sum_of_round_scores`, `weighted_rounds` |
| `RoundKind`* | `informational`, `judged` |
| `EntryStatus` | `competing`, `forfeit`, `disqualified`, `no_show` |
| `VersionState` | `draft`, `submitted`, `under_review`, `rejected`, `approved`, `locked`, `reopened`, `superseded`, `discarded` |
| `VerificationDecision`* | `opened`, `claim_expired`, `approved`, `corrected_approved`, `rejected`, `locked`, `reopened`, `reopen_approved`, `reopen_discarded`, `superseded`, `forfeit_confirmed`, `disqualified`, `photo_waived`, `note` |
| `ForfeitReportStatus`* | `reported`, `confirmed`, `dismissed` |
| `AttachmentKind`* | `score_sheet`, `late_evidence`, `forfeit_photo` |
| `JudgeMethod` | `average`, `trimmed_mean`, `rank_sum`, `unset` |
| `StandingView`* | `official`, `projected`, `released` |
| `TieRuleType` | `total_points`, `gold_count`, `silver_count`, `bronze_count`, `event_rank`, `category_points`, `fewer_forfeits`, `manual`. The parameter of `event_rank` and `category_points` is stored in `param_event_id` and `param_category_id`, not in the value |

## History, immutability and deletion policy

D26: **content is append-only, lifecycle is a projection.** The rule that was written as "never updated" is made precise below.

| Data | Policy |
|---|---|
| `result_versions` content columns, `result_entries`, `attachments` | Never updated after the version leaves Draft. A volunteer edit inside the edit window, a COA correction and a reopen each insert a **new** version row. The previous Submitted or Approved version becomes Superseded (lifecycle change) |
| `result_versions` lifecycle columns (`state`, `submitted_at`, `approved_at`, `release_at`, `published_at`, `locked_at`) | The only mutable columns. Each is written once or moves forward along the state machine. Every change is paired with an `audit_log` row in the same transaction, and every change from the first COA action onward also with an append-only `verification_decisions` row (T1 and T7 are volunteer or system actions, audited only) |
| `events.official_version_id`, `rounds.official_version_id` | Mutable pointers. Updated inside the same transaction as the approval, correction or reopen that moves them |
| `verification_decisions`, `tie_decisions`, `audit_log`, `schedule_changes`, `tabulations`, `standing_snapshots`, `published_snapshots`, `notification_log` | Insert-only. No update or delete path |
| `judge_scores`, `judge_round_locks` | Draft scores of an unlocked revision are mutable. A locked revision never changes. Unlock sets `unlocked_at` once, and later edits create a new revision |
| `verification_claims`, `idempotency_keys` | Ephemeral. Deleted on release, expiry or after 7 days |
| `events`, `event_sessions`, `event_entries`, `departments`, `users` | Soft delete. Blocked when results exist |
| Rehearsal edition data | Deleted by `uss:rehearsal:reset` |
| Photos | Kept for the retention period (OI-25), then deleted by a scheduled command for archived editions |

How it is enforced:

1. The model for `ResultVersion` rejects updates to content columns once `state` is not `draft`, and `ResultEntry` rejects any update or delete. A Pest test proves it.
2. Application code has no update or delete path for the insert-only tables.
3. Where the host allows separate database users, the application user gets `INSERT` and `SELECT` only on the insert-only tables. MySQL also supports column-level `UPDATE` grants, so the same user can be limited to the lifecycle columns of `result_versions`. This is optional hardening, not required for MVP.

## Edition scoping and multi-edition design

- `edition_id` is carried directly by `events`, `tie_break_rules`, `settings` (optional), `standing_snapshots`, `published_snapshots`, `tie_decisions` and `audit_log` (optional). Everything else reaches an edition through its event.
- Global tables are `departments`, `categories` and `venues`. Per-edition overrides, such as a changed department colour, would go in an `edition_departments` table. They are not needed in MVP because departments are fixed (D2).
- A scope applies the current edition to every edition-specific query. Rehearsal editions use the same code path with `kind = rehearsal`. Rehearsal data never reaches the public snapshot or external channels.
- The public page serves the single active real edition. A closed real edition keeps its last snapshot and shows a Final badge, and no new release runs ([14-public-ranking.md](14-public-ranking.md)).
- Next year: clone events (R2) and start a new edition. Old editions stay readable and archived.

## Migration notes

| Topic | Note |
|---|---|
| Starter migrations | `0001_01_01_000000_create_users_table`, `..._create_cache_table`, `..._create_jobs_table` are applied. They are never edited. The Accounts feature adds a new migration that changes `users` |
| Order | Create `editions`, `departments`, `categories`, `venues`, `users` changes, `events`, `event_sessions`, `event_entries`, `points_table_rows`, `volunteer_assignments`, `rounds`, `result_versions`, then add the circular foreign keys `events.official_version_id` and `rounds.official_version_id` in a later migration |
| Circular foreign key | `events` and `rounds` point at `result_versions` and `result_versions` points back at them. Add the pointer foreign keys after both tables exist. If the SQLite grammar cannot add a foreign key to an existing table, leave the pointer unenforced on SQLite and cover it with a test. MySQL enforces it. Spike S8 settles this |
| JSON | `json` columns work on both engines. SQLite stores them as text |
| Decimals | SQLite has no true decimal type. Engines compute with integer tenths and thousandths internally and convert at the boundary, and tests assert exact values ([09-scoring-rules.md](09-scoring-rules.md)) |
| Indexes on foreign keys | Laravel `foreignId()->constrained()` creates the index on MySQL. Add explicit composite indexes where the dictionary lists them |
| Seeders | `DepartmentSeeder`, `CategorySeeder`, `VenueSeeder` and a sample event seeder ([29-reference-data.md](29-reference-data.md)) |

## Open items that touch the model

OI-27 (SSG's request to unlock a judge has no table yet, and the default design is an insert-only request record that COA answers), OI-52 (events without an end time), OI-54 (duplicate event names), OI-55 (evidence for forfeit and paper-tally photos), OI-56 (role storage), OI-57 (rounding of average tie points). All are in [27-open-items.md](27-open-items.md).
