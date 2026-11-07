## Accounts

### `personal_access_tokens`

- **Owner:** Accounts
- **Purpose:** Sanctum API tokens of volunteers (users) and judges for the two PWAs.
- **Change rule:** No; Sanctum updates last_used_at, and logout or deactivation deletes tokens
- **Edition scoping:** Not scoped by a column; a judge token's ability names one event
- **Personal data:** Links a token to a user or a judge; token is a SHA-256 hash, the plain token is shown once
- **Rule:** Unique token
- **Rule:** Index (tokenable_type, tokenable_id) and (expires_at)

Table: Columns of `personal_access_tokens` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `tokenable_type` | varchar(255) | No |  |  | Morph type of the holder: the User model or the Judge model |
| `tokenable_id` | bigint unsigned | No |  |  | Id of the user or judge |
| `name` | text | No |  |  | volunteer-pwa or judge-pwa |
| `token` | varchar(64) | No |  | Unique | Hash of the token. The plain text carries the prefix sems_ |
| `abilities` | text | Yes |  |  | JSON list of abilities: volunteer, or judge:event:{id} |
| `last_used_at` | timestamp | Yes |  |  | Last use, set by Sanctum |
| `expires_at` | timestamp | Yes |  |  | Volunteer: login plus 14 days. Judge: six hours after the end of the event's last session, or after 23:59:59 Manila on that session's day when it has no end time, or on the current day when the event has no session (D42). Stored in UTC |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `personal_access_tokens` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `personal_access_tokens_expires_at_index` | expires_at | Index |
| `personal_access_tokens_token_unique` | token | Unique |
| `personal_access_tokens_tokenable_type_tokenable_id_index` | tokenable_type, tokenable_id | Index |

### `users`

- **Owner:** Accounts
- **Purpose:** Staff and volunteer accounts, each with exactly one role.
- **Change rule:** No; JPG and SSG edit, deactivate and reactivate accounts. The table has a soft delete column, but no Action deletes a user on 2026-11-05
- **Edition scoping:** Global
- **Personal data:** Name, username, email, optional department, password hash
- **Rule:** Unique username and unique email (email may be null)
- **Rule:** Index (role)
- **Rule:** Foreign key department_id to departments

Table: Columns of `users` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `name` | varchar(255) | No |  |  | Display name |
| `username` | varchar(255) | No |  | Unique | Login name, unique, lower case, 3 to 64 characters of a-z 0-9 . _ - (enforced by the Actions) |
| `email` | varchar(255) | Yes |  | Unique | Email address, unique. Required for staff by validation, empty for volunteers |
| `email_verified_at` | timestamp | Yes |  |  | Starter column, unused |
| `password` | varchar(255) | No |  |  | Password hash. Generated passwords are shown once |
| `role` | varchar(255) | No | volunteer |  | Role: jpg_admin, ssg_officer, coa_member, tvp_staff, volunteer (default) |
| `department_id` | bigint unsigned | Yes |  | FK to departments.id | Optional department of a volunteer |
| `active` | tinyint(1) | No | 1 |  | False blocks sign-in and revokes tokens and sessions. Default true. Deactivation replaces deletion |
| `must_change_password` | tinyint(1) | No | 1 |  | True until the user changes a generated password. Default true |
| `remember_token` | varchar(100) | Yes |  |  | Laravel remember-me token. Starter column |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |
| `deleted_at` | timestamp | Yes |  |  | Soft delete column. No Action sets it on 2026-11-05 |

Table: Indexes of `users` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `users_department_id_foreign` | department_id | Index |
| `users_email_unique` | email | Unique |
| `users_role_index` | role | Index |
| `users_username_unique` | username | Unique |

## Editions

### `edition_category_weights`

- **Owner:** Editions
- **Purpose:** The weight of each category in an edition that uses the percentage overall scoring method (D51).
- **Change rule:** No; a save replaces every weight row of the edition in one transaction, until the first approved final ranking locks them
- **Edition scoping:** Directly through edition_id
- **Personal data:** None
- **Rule:** Unique (edition_id, category_id)
- **Rule:** MySQL check edition_category_weights_weight_range: weight above 0 and at most 100
- **Rule:** Total of exactly 100.00 and a weight for every category with a scored event, validated in the Action

Table: Columns of `edition_category_weights` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | No |  | FK to editions.id | The edition the weight belongs to |
| `category_id` | bigint unsigned | No |  | FK to categories.id | The weighted category |
| `weight` | decimal(5,2) | No |  |  | Weight in percent, decimal(5,2) |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `edition_category_weights` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `edition_category_weights_category_id_foreign` | category_id | Index |
| `edition_category_weights_edition_id_category_id_unique` | edition_id, category_id | Unique |

### `editions`

- **Owner:** Editions
- **Purpose:** One intramurals edition, real or rehearsal, with its dates, status, release delay and overall scoring method.
- **Change rule:** No; SSG and JPG edit, activate and close editions. A closed edition never changes its standings
- **Edition scoping:** Is the edition itself
- **Personal data:** None
- **Rule:** Stored generated active_real_slot with a unique index: at most one active real edition
- **Rule:** MySQL check editions_overall_scoring_method: accumulated or percentage
- **Rule:** Index (kind, status)

Table: Columns of `editions` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `name` | varchar(255) | No |  |  | Edition name, editable by SSG |
| `year` | smallint | No |  |  | Year of the edition |
| `starts_on` | date | No |  |  | First day, a date with no time |
| `ends_on` | date | No |  |  | Last day, a date with no time |
| `status` | varchar(255) | No |  |  | EditionStatus: draft, active, closed |
| `kind` | varchar(255) | No |  |  | EditionKind: real, rehearsal. Rehearsal data never reaches the public page |
| `release_delay_minutes` | smallint unsigned | No | 120 |  | Minutes between approval and public release, default 120 |
| `overall_scoring_method` | varchar(20) | No | accumulated |  | OverallScoringMethod: accumulated (default) or percentage. Locks at the first approved final ranking (D51) |
| `active_real_slot` | tinyint unsigned | Yes | Generated | Unique | Stored generated: 1 when kind is real and status is active, else null. Carries the one-active-real-edition rule |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `editions` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `editions_active_real_slot_unique` | active_real_slot | Unique |
| `editions_kind_status_index` | kind, status | Index |

### `tie_break_rules`

- **Owner:** Editions
- **Purpose:** The ordered tie-break list of an edition (D14).
- **Change rule:** No; SSG saves the whole list, and a save recomputes standings
- **Edition scoping:** Directly through edition_id
- **Personal data:** None
- **Rule:** Unique (edition_id, position)
- **Rule:** MySQL check tie_break_rules_single_parameter: event_rank sets only param_event_id, category_points sets only param_category_id, other types set neither

Table: Columns of `tie_break_rules` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | No |  | FK to editions.id | The edition |
| `position` | smallint unsigned | No |  |  | Order of the rule. total_points is always position 1 |
| `rule_type` | varchar(255) | No |  |  | TieRuleType: total_points, gold_count, silver_count, bronze_count, event_rank, category_points, fewer_forfeits, manual |
| `param_event_id` | bigint unsigned | Yes |  | FK to events.id | Event compared by an event_rank rule |
| `param_category_id` | bigint unsigned | Yes |  | FK to categories.id | Category compared by a category_points rule |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `tie_break_rules` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `tie_break_rules_edition_id_position_unique` | edition_id, position | Unique |
| `tie_break_rules_param_category_id_foreign` | param_category_id | Index |
| `tie_break_rules_param_event_id_foreign` | param_event_id | Index |

## Directory

### `categories`

- **Owner:** Directory
- **Purpose:** The event categories of the intramurals (for example sports or literary), kept as data because the reference schedules use different sets.
- **Change rule:** No; SSG edits them. Renaming one republishes the public snapshot identity (D52)
- **Edition scoping:** Global, shared by every edition
- **Personal data:** None
- **Rule:** Unique slug
- **Rule:** Deleting a category that an event, a tie-break rule or an edition category weight uses is refused by the foreign keys

Table: Columns of `categories` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `slug` | varchar(255) | No |  | Unique | Stable machine name, unique |
| `name` | varchar(255) | No |  |  | Display name shown on staff screens and the public page |
| `color_token` | varchar(255) | No |  |  | Name of the design token that colours the category |
| `sort` | smallint unsigned | No | 0 |  | Display order, default 0 |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `categories` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `categories_slug_unique` | slug | Unique |

### `departments`

- **Owner:** Directory
- **Purpose:** The five competing departments with their team names and colours (D2).
- **Change rule:** No; SSG edits them. The table has a soft delete column, but the SSG delete is a hard delete that the foreign keys refuse while entries or users reference the department
- **Edition scoping:** Global, shared by every edition
- **Personal data:** None
- **Rule:** Unique code
- **Rule:** The six-digit hex colour rule lives in the Filament form only; the columns have no check constraint (drift 48)

Table: Columns of `departments` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `code` | varchar(255) | No |  | Unique | Short code such as CHS, unique |
| `name` | varchar(255) | No |  |  | Full department name |
| `team_name` | varchar(255) | No |  |  | Team name, for example White Wolves |
| `color_fill` | varchar(255) | No |  |  | Fill colour as a hex string |
| `color_text` | varchar(255) | No |  |  | Text colour on the fill, hex string |
| `color_outline` | varchar(255) | Yes |  |  | Optional outline colour, hex string |
| `logo_path` | varchar(255) | Yes |  |  | Optional logo file path. Read by the directory list; no Action or form writes it on 2026-11-05 |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |
| `deleted_at` | timestamp | Yes |  |  | Soft delete column. No Action sets it on 2026-11-05, because the delete path is a hard delete |

Table: Indexes of `departments` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `departments_code_unique` | code | Unique |

### `venues`

- **Owner:** Directory
- **Purpose:** The places where sessions happen.
- **Change rule:** No; SSG edits them
- **Edition scoping:** Global, shared by every edition
- **Personal data:** None
- **Rule:** Unique name
- **Rule:** A venue that a session uses cannot be deleted (foreign key)

Table: Columns of `venues` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `name` | varchar(255) | No |  | Unique | Venue name, unique |
| `notes` | text | Yes |  |  | Optional notes |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `venues` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `venues_name_unique` | name | Unique |

## Events

### `event_entries`

- **Owner:** Events
- **Purpose:** One competing entry of a department in an event; a department can have several labelled entries.
- **Change rule:** No; SSG edits entries until the event has results (D44). Soft deleted
- **Edition scoping:** Through events.edition_id
- **Personal data:** participant_names would hold participant names, but it stays empty (PRV-03, OI-40)
- **Rule:** Stored generated label_key with unique (event_id, department_id, label_key)
- **Rule:** Foreign keys to events and departments, no cascade

Table: Columns of `event_entries` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `department_id` | bigint unsigned | No |  | FK to departments.id | The department that competes |
| `label` | varchar(255) | Yes |  |  | Optional label that tells several entries of one department apart |
| `label_key` | varchar(255) | Yes | Generated |  | Stored generated coalesce(label, ''), so the unique key also holds for unlabelled entries |
| `participant_names` | text | Yes |  |  | Optional participant names. Not fillable through the model and written by no code on 2026-11-05 |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |
| `deleted_at` | timestamp | Yes |  |  | Soft delete time |

Table: Indexes of `event_entries` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `event_entries_department_id_foreign` | department_id | Index |
| `event_entries_event_id_department_id_label_key_unique` | event_id, department_id, label_key | Unique |

### `event_sessions`

- **Owner:** Events
- **Purpose:** A scheduled time slot of an event at a venue.
- **Change rule:** No; SSG reschedules sessions and each reschedule writes a schedule_changes row. Soft deleted
- **Edition scoping:** Through events.edition_id
- **Personal data:** None
- **Rule:** Indexes (event_id, starts_at) and (starts_at)
- **Rule:** Foreign keys to events and venues

Table: Columns of `event_sessions` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `venue_id` | bigint unsigned | Yes |  | FK to venues.id | Optional venue. Null when the source schedule names none |
| `starts_at` | timestamp | No |  |  | Start time, stored in UTC |
| `ends_at` | timestamp | Yes |  |  | Optional end time, UTC. Null because some schedules list only a start (D33, OI-52) |
| `label` | varchar(255) | Yes |  |  | Optional label, for example Round 1 |
| `day_number` | decimal(3,1) | Yes |  |  | Optional intramurals day, decimal(3,1) because a schedule has a Day 0.5 |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |
| `deleted_at` | timestamp | Yes |  |  | Soft delete time |

Table: Indexes of `event_sessions` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `event_sessions_event_id_starts_at_index` | event_id, starts_at | Index |
| `event_sessions_starts_at_index` | starts_at | Index |
| `event_sessions_venue_id_foreign` | venue_id | Index |

### `events`

- **Owner:** Events
- **Purpose:** One event of an edition with its category, scoring format and scoring policy.
- **Change rule:** No; the scoring policy locks once the final ranking is approved (D44). official_version_id and locked_at are mutable pointers. Soft deleted, refused when the event has results
- **Edition scoping:** Directly through edition_id
- **Personal data:** None
- **Rule:** Unique (edition_id, name)
- **Rule:** Index (edition_id, category_id)
- **Rule:** Foreign key official_version_id to result_versions, added after both tables exist (migration 000750)

Table: Columns of `events` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | No |  | FK to editions.id | The edition |
| `category_id` | bigint unsigned | No |  | FK to categories.id | The category |
| `name` | varchar(255) | No |  |  | Event name, unique inside the edition |
| `scoring_format` | varchar(255) | No |  |  | ScoringFormat: rank_points, round_robin, rubric |
| `is_scored` | tinyint(1) | No | 1 |  | False keeps ceremonies on the schedule without result entry. Default true |
| `is_judged` | tinyint(1) | No | 0 |  | True when judges score the event. Default false |
| `tie_policy` | varchar(255) | No | average |  | TiePolicy for tied places: average (default), share_higher, share_lower |
| `forfeit_policy` | varchar(255) | No | close_gap |  | ForfeitPolicy: close_gap (default) or keep_rank |
| `round_rule` | varchar(255) | No | none |  | RoundRule: none (default), last_round_only, sum_of_round_scores, weighted_rounds |
| `release_delay_override` | smallint unsigned | Yes |  |  | Optional minutes that replace the edition release delay for this event |
| `official_version_id` | bigint unsigned | Yes |  | FK to result_versions.id | Pointer to the official final ranking version (D28). Moved in the approval transaction |
| `locked_at` | timestamp | Yes |  |  | Time COA locked the event. Null while unlocked |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |
| `deleted_at` | timestamp | Yes |  |  | Soft delete time |

Table: Indexes of `events` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `events_category_id_foreign` | category_id | Index |
| `events_edition_id_category_id_index` | edition_id, category_id | Index |
| `events_edition_id_name_unique` | edition_id, name | Unique |
| `events_official_version_id_foreign` | official_version_id | Index |

### `points_table_rows`

- **Owner:** Events
- **Purpose:** The points an event awards for each final place, entered by SSG.
- **Change rule:** No; editable until the final ranking is approved (D44)
- **Edition scoping:** Through events.edition_id
- **Personal data:** None
- **Rule:** Unique (event_id, rank)
- **Rule:** MySQL check points_table_rows_points_non_negative: points of 0 or more
- **Rule:** Ranks start at 1 with no gap and points never rise down the table, validated in the Action

Table: Columns of `points_table_rows` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `rank` | smallint unsigned | No |  |  | Final place, from 1 |
| `points` | decimal(6,1) | No |  |  | Points for that place, decimal(6,1) |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `points_table_rows` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `points_table_rows_event_id_rank_unique` | event_id, rank | Unique |

### `schedule_changes`

- **Owner:** Events
- **Purpose:** The log of every reschedule of a session, with the values before and after.
- **Change rule:** Insert-only; the model refuses every update and delete
- **Edition scoping:** Through event_sessions.event_id, then events.edition_id
- **Personal data:** changed_by points to the staff member
- **Rule:** Index (event_session_id)

Table: Columns of `schedule_changes` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_session_id` | bigint unsigned | No |  | FK to event_sessions.id | The session that moved |
| `changed_by` | bigint unsigned | No |  | FK to users.id | Staff member who moved it |
| `before` | json | No |  |  | Session values before the change, JSON |
| `after` | json | No |  |  | Session values after the change, JSON |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `schedule_changes` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `schedule_changes_changed_by_foreign` | changed_by | Index |
| `schedule_changes_event_session_id_index` | event_session_id | Index |

### `volunteer_assignments`

- **Owner:** Events
- **Purpose:** Which volunteers may submit results for an event, with at most one primary.
- **Change rule:** No; SSG assigns and removes volunteers
- **Edition scoping:** Through events.edition_id
- **Personal data:** Links a volunteer to an event
- **Rule:** Unique (event_id, user_id)
- **Rule:** Stored generated primary_slot with unique (event_id, primary_slot): one primary volunteer per event

Table: Columns of `volunteer_assignments` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `user_id` | bigint unsigned | No |  | FK to users.id | The volunteer |
| `is_primary` | tinyint(1) | No | 0 |  | True for the primary volunteer. Default false |
| `primary_slot` | tinyint unsigned | Yes | Generated |  | Stored generated: 1 when is_primary, else null. Carries the one-primary rule |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `volunteer_assignments` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `volunteer_assignments_event_id_primary_slot_unique` | event_id, primary_slot | Unique |
| `volunteer_assignments_event_id_user_id_unique` | event_id, user_id | Unique |
| `volunteer_assignments_user_id_foreign` | user_id | Index |

## Scoring

### `rounds`

- **Owner:** Scoring
- **Purpose:** A round of an event, informational or judged, with its official version and performance order.
- **Change rule:** No; SSG edits rounds, and official_version_id is a mutable pointer
- **Edition scoping:** Through events.edition_id
- **Personal data:** None
- **Rule:** Unique (event_id, sequence)
- **Rule:** Foreign key official_version_id to result_versions, added by migration 000750

Table: Columns of `rounds` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `name` | varchar(255) | No |  |  | Round name |
| `sequence` | smallint unsigned | No |  |  | Order of the round in the event |
| `kind` | varchar(255) | No |  |  | RoundKind: informational, judged. Locked once the event has a result (D44) |
| `official_version_id` | bigint unsigned | Yes |  | FK to result_versions.id | Pointer to the official version of this round |
| `entry_order` | json | Yes |  |  | JSON list of event_entries ids in performance order, validated in the Action |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `rounds` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `rounds_event_id_sequence_unique` | event_id, sequence | Unique |
| `rounds_official_version_id_foreign` | official_version_id | Index |

## Submissions

### `attachments`

- **Owner:** Submissions
- **Purpose:** One row per evidence photo of a result version (a score sheet or late evidence) or of a forfeit report.
- **Change rule:** Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows (D40)
- **Edition scoping:** Through result_versions.event_id or forfeit_reports.event_id, then events.edition_id
- **Personal data:** Points to a photo file on the private disk. A score sheet can show handwriting, signatures and names (18-privacy.md)
- **Rule:** MySQL check attachments_exactly_one_parent: exactly one of result_version_id and forfeit_report_id is set
- **Rule:** MySQL check attachments_size_limit: size is at most 1,572,864 bytes (1.5 MB)
- **Rule:** Foreign keys to result_versions and forfeit_reports, no cascade

Table: Columns of `attachments` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `result_version_id` | bigint unsigned | Yes |  | FK to result_versions.id | The result version the photo belongs to. Null when the photo belongs to a forfeit report |
| `forfeit_report_id` | bigint unsigned | Yes |  | FK to forfeit_reports.id | The forfeit report the photo belongs to. Null when the photo belongs to a result version |
| `kind` | varchar(255) | No |  |  | What the photo shows. AttachmentKind: score_sheet, late_evidence, forfeit_photo |
| `disk` | varchar(255) | No |  |  | Storage disk name. Always a private disk |
| `path` | varchar(255) | No |  |  | Path of the re-encoded file on that disk. Served only through an authorised route |
| `mime` | varchar(255) | No |  |  | Real content type after re-encoding: image/jpeg or image/webp |
| `size` | int unsigned | No |  |  | File size in bytes |
| `sha256` | char(64) | No |  |  | SHA-256 of the stored file, 64 hex characters |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `attachments` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `attachments_forfeit_report_id_foreign` | forfeit_report_id | Index |
| `attachments_result_version_id_foreign` | result_version_id | Index |

### `forfeit_reports`

- **Owner:** Submissions
- **Purpose:** A volunteer's report that an entry forfeited an event, which COA confirms or dismisses.
- **Change rule:** Content append-only; only status and updated_at may change, and the model refuses deletes. Only the rehearsal purge removes rows (D40)
- **Edition scoping:** Through events.edition_id
- **Personal data:** reported_by points to the volunteer; the reason is free text
- **Rule:** Indexes (event_id) and (status, created_at)
- **Rule:** Foreign keys to events, event_entries and users

Table: Columns of `forfeit_reports` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `event_entry_id` | bigint unsigned | No |  | FK to event_entries.id | The entry that forfeited |
| `reported_by` | bigint unsigned | No |  | FK to users.id | The volunteer who reported it |
| `reason` | text | No |  |  | Reason given by the volunteer |
| `status` | varchar(255) | No |  |  | ForfeitReportStatus: reported, confirmed, dismissed |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel when the status changes |

Table: Indexes of `forfeit_reports` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `forfeit_reports_event_entry_id_foreign` | event_entry_id | Index |
| `forfeit_reports_event_id_index` | event_id | Index |
| `forfeit_reports_reported_by_foreign` | reported_by | Index |
| `forfeit_reports_status_created_at_index` | status, created_at | Index |

### `idempotency_keys`

- **Owner:** Submissions
- **Purpose:** The stored first answer for each Idempotency-Key a volunteer sent, so a retried create replays it instead of creating twice.
- **Change rule:** Ephemeral; rows expire after seven days and are pruned daily, or deleted when an expired key is read
- **Edition scoping:** Not edition scoped
- **Personal data:** actor_id points to the volunteer; response_body holds the API answer, which can include ids and remarks
- **Rule:** Unique key
- **Rule:** Index (expires_at)
- **Rule:** Foreign key actor_id to users

Table: Columns of `idempotency_keys` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `key` | char(36) | No |  | Unique | The client's Idempotency-Key, a UUID v4, unique |
| `actor_id` | bigint unsigned | No |  | FK to users.id | The user who sent it |
| `route` | varchar(255) | No |  |  | Route name of the request |
| `request_hash` | char(64) | No |  |  | SHA-256 over route name, route parameters and canonical input. The same key with another payload, another route or another user is refused |
| `response_status` | smallint unsigned | No |  |  | HTTP status of the first answer. A replay answers 200 |
| `response_body` | json | No |  |  | JSON body of the first answer, replayed on retry |
| `expires_at` | timestamp | No |  |  | Seven days after creation, UTC |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `idempotency_keys` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `idempotency_keys_actor_id_foreign` | actor_id | Index |
| `idempotency_keys_expires_at_index` | expires_at | Index |
| `idempotency_keys_key_unique` | key | Unique |

### `result_entries`

- **Owner:** Submissions
- **Purpose:** The rank, status and raw score of one entry inside one result version.
- **Change rule:** Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows (D40)
- **Edition scoping:** Through result_versions.event_id, then events.edition_id
- **Personal data:** None
- **Rule:** Unique (result_version_id, event_entry_id)
- **Rule:** MySQL check result_entries_rank_matches_status: a competing entry has a rank of 1 or more, every other status has none

Table: Columns of `result_entries` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `result_version_id` | bigint unsigned | No |  | FK to result_versions.id | The version the entry belongs to |
| `event_entry_id` | bigint unsigned | No |  | FK to event_entries.id | The ranked entry |
| `status` | varchar(255) | No |  |  | EntryStatus: competing, forfeit, disqualified, no_show |
| `rank` | smallint unsigned | Yes |  |  | Place, from 1. Null for every status except competing |
| `raw_score` | decimal(8,3) | Yes |  |  | Optional raw score, decimal(8,3) |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `result_entries` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `result_entries_event_entry_id_foreign` | event_entry_id | Index |
| `result_entries_result_version_id_event_entry_id_unique` | result_version_id, event_entry_id | Unique |

### `result_versions`

- **Owner:** Submissions
- **Purpose:** One version of the result of an event's final ranking or of one round, moving through the COA verification lifecycle.
- **Change rule:** Content append-only once submitted; only lifecycle columns move (D26). A version still in draft can change any column. The model refuses deletes, and only the rehearsal purge removes rows, clearing reopened_from_id first (D40)
- **Edition scoping:** Through events.edition_id
- **Personal data:** created_by points to the volunteer; remarks are free text
- **Rule:** Stored generated scope_key with unique (event_id, scope_key, version_number)
- **Rule:** Unique client_uuid
- **Rule:** Indexes (state, submitted_at), (release_at, published_at), (created_by, submitted_at)
- **Rule:** Self reference reopened_from_id to result_versions

Table: Columns of `result_versions` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id | The event |
| `round_id` | bigint unsigned | Yes |  | FK to rounds.id | The round. Null means the event's final ranking (D28) |
| `scope_key` | bigint unsigned | Yes | Generated |  | Stored generated coalesce(round_id, 0), so version numbers are unique per event and scope |
| `version_number` | int unsigned | No |  |  | Increases by one per event and scope |
| `state` | varchar(255) | No |  |  | Lifecycle, mutable. VersionState: draft, submitted, under_review, rejected, approved, locked, reopened, superseded, discarded |
| `corrected` | tinyint(1) | No | 0 |  | True on a version created by a COA correction |
| `client_uuid` | char(36) | Yes |  | Unique | UUID the PWA generated for the submission, unique. Null for system-made versions |
| `created_by` | bigint unsigned | Yes |  | FK to users.id | Volunteer who submitted it. Null when the system made it (tabulation) |
| `remarks` | text | Yes |  |  | Optional remarks from the volunteer |
| `client_created_at` | timestamp | Yes |  |  | Device clock time. Display only, never used for ordering or rules |
| `photos_expected` | tinyint unsigned | No | 0 |  | Number of photos COA waits for before approval, default 0 |
| `reopened_from_id` | bigint unsigned | Yes |  | FK to result_versions.id | The version a reopen copied |
| `submitted_at` | timestamp | Yes |  |  | Lifecycle, set once on submit |
| `approved_at` | timestamp | Yes |  |  | Lifecycle, set once on approval |
| `release_at` | timestamp | Yes |  |  | Lifecycle, approval time plus the release delay |
| `published_at` | timestamp | Yes |  |  | Lifecycle, set once by the release command |
| `locked_at` | timestamp | Yes |  |  | Lifecycle, set once when COA locks the event |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel on each lifecycle change |

Table: Indexes of `result_versions` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `result_versions_client_uuid_unique` | client_uuid | Unique |
| `result_versions_created_by_submitted_at_index` | created_by, submitted_at | Index |
| `result_versions_event_id_scope_key_version_number_unique` | event_id, scope_key, version_number | Unique |
| `result_versions_release_at_published_at_index` | release_at, published_at | Index |
| `result_versions_reopened_from_id_foreign` | reopened_from_id | Index |
| `result_versions_round_id_foreign` | round_id | Index |
| `result_versions_state_submitted_at_index` | state, submitted_at | Index |

## Verification

### `verification_claims`

- **Owner:** Verification
- **Purpose:** The soft claim a COA member holds on a result version under review, so two members do not do the same work.
- **Change rule:** Ephemeral; deleted on release, on expiry by sems:verification:expire-claims, or when a version is superseded
- **Edition scoping:** Through result_versions.event_id, then events.edition_id
- **Personal data:** claimed_by points to the COA member
- **Rule:** Unique result_version_id: one claim per version
- **Rule:** Index (expires_at)

Table: Columns of `verification_claims` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `result_version_id` | bigint unsigned | No |  | FK to result_versions.id, Unique | The claimed version |
| `claimed_by` | bigint unsigned | No |  | FK to users.id | COA member holding the claim |
| `claimed_at` | timestamp | No |  |  | Time of the claim, UTC |
| `expires_at` | timestamp | No |  |  | Claim time plus verification.claim_minutes (default 10) |

Table: Indexes of `verification_claims` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `verification_claims_claimed_by_foreign` | claimed_by | Index |
| `verification_claims_expires_at_index` | expires_at | Index |
| `verification_claims_result_version_id_unique` | result_version_id | Unique |

### `verification_decisions`

- **Owner:** Verification
- **Purpose:** One row per lifecycle transition from the first COA action onward, and per COA note.
- **Change rule:** Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows
- **Edition scoping:** Through result_versions.event_id, then events.edition_id
- **Personal data:** decided_by points to the COA member; the reason is free text
- **Rule:** Index (result_version_id)

Table: Columns of `verification_decisions` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `result_version_id` | bigint unsigned | No |  | FK to result_versions.id | The version the decision is about |
| `decided_by` | bigint unsigned | Yes |  | FK to users.id | COA member. Null when the system acted (claim expiry, supersede) |
| `decision` | varchar(255) | No |  |  | VerificationDecision: opened, claim_expired, approved, corrected_approved, rejected, locked, reopened, reopen_approved, reopen_discarded, superseded, forfeit_confirmed, disqualified, photo_waived, note |
| `from_state` | varchar(255) | Yes |  |  | VersionState before the transition. Null for a note |
| `to_state` | varchar(255) | Yes |  |  | VersionState after the transition. Null for a note |
| `reason` | text | Yes |  |  | Required for reject, correct, reopen, discard, disqualify and photo waiver |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `verification_decisions` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `verification_decisions_decided_by_foreign` | decided_by | Index |
| `verification_decisions_result_version_id_index` | result_version_id | Index |

## Judging

### `criteria`

- **Owner:** Judging
- **Purpose:** The weighted criteria of a judged event's judging setup.
- **Change rule:** No; SSG edits them until scores exist
- **Edition scoping:** Through judging_setups.event_id, then events.edition_id
- **Personal data:** None
- **Rule:** Unique (judging_setup_id, sequence)
- **Rule:** MySQL check criteria_weight_range: weight above 0 and at most 100
- **Rule:** Weights total 100, validated in the Action because the rule spans rows

Table: Columns of `criteria` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `judging_setup_id` | bigint unsigned | No |  | FK to judging_setups.id | The judging setup the criterion belongs to |
| `name` | varchar(255) | No |  |  | Criterion name, for example a rubric line |
| `weight` | decimal(5,2) | No |  |  | Weight in percent, decimal(5,2) |
| `sequence` | smallint unsigned | No |  |  | Order of the criterion on the score sheet |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `criteria` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `criteria_judging_setup_id_sequence_unique` | judging_setup_id, sequence | Unique |

### `judge_assignments`

- **Owner:** Judging
- **Purpose:** A judge's seat on a judged event, with the hashed per-event PIN (D15).
- **Change rule:** No; SSG resets PINs and can remove a judge who does not show
- **Edition scoping:** Through judging_setups.event_id, then events.edition_id
- **Personal data:** Links a judge to an event; pin_hash is a secret hash
- **Rule:** Unique (judging_setup_id, judge_id)

Table: Columns of `judge_assignments` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `judging_setup_id` | bigint unsigned | No |  | FK to judging_setups.id | The judging setup of the event |
| `judge_id` | bigint unsigned | No |  | FK to judges.id | The judge |
| `pin_hash` | varchar(255) | No |  |  | PIN hashed with the framework hasher. The PIN is shown once and never stored in clear |
| `pin_issued_at` | timestamp | No |  |  | Time the current PIN was issued |
| `removed_at` | timestamp | Yes |  |  | Time SSG removed the judge from the event. Null while seated |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `judge_assignments` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `judge_assignments_judge_id_foreign` | judge_id | Index |
| `judge_assignments_judging_setup_id_judge_id_unique` | judging_setup_id, judge_id | Unique |

### `judge_round_locks`

- **Owner:** Judging
- **Purpose:** The record that a judge locked a revision of their scores for a round, and of a COA unlock.
- **Change rule:** Insert-only except one unlock: unlocked_at, unlocked_by and unlock_reason are set once; the model refuses anything else and every delete. The rehearsal purge removes rows (D40)
- **Edition scoping:** Through rounds.event_id, then events.edition_id
- **Personal data:** unlocked_by points to a COA member
- **Rule:** Unique judge_round_locks_natural_key (judge_assignment_id, round_id, revision): the lock is idempotent by its natural key
- **Rule:** Index (round_id)

Table: Columns of `judge_round_locks` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `judge_assignment_id` | bigint unsigned | No |  | FK to judge_assignments.id | The judge seat |
| `round_id` | bigint unsigned | No |  | FK to rounds.id | The round |
| `revision` | smallint unsigned | No |  |  | The score revision that was locked |
| `locked_at` | timestamp | No |  |  | Time of the lock, UTC |
| `unlocked_at` | timestamp | Yes |  |  | Time COA unlocked it. Set once |
| `unlocked_by` | bigint unsigned | Yes |  | FK to users.id | COA member who unlocked it |
| `unlock_reason` | text | Yes |  |  | Reason for the unlock |

Table: Indexes of `judge_round_locks` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `judge_round_locks_natural_key` | judge_assignment_id, round_id, revision | Unique |
| `judge_round_locks_round_id_index` | round_id | Index |
| `judge_round_locks_unlocked_by_foreign` | unlocked_by | Index |

### `judge_scores`

- **Owner:** Judging
- **Purpose:** One judge's score for one entry on one criterion in one round, per revision.
- **Change rule:** Draft rows of an unlocked revision are upserted; once the revision has a lock row the model refuses updates and deletes, and later edits insert revision + 1. The rehearsal purge removes rows (D40)
- **Edition scoping:** Through rounds.event_id, then events.edition_id
- **Personal data:** Tied to a judge seat, never shown to other judges or the public
- **Rule:** Unique judge_scores_natural_key (judge_assignment_id, round_id, event_entry_id, criterion_id, revision)
- **Rule:** Index (round_id, revision)

Table: Columns of `judge_scores` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `judge_assignment_id` | bigint unsigned | No |  | FK to judge_assignments.id | The judge seat |
| `round_id` | bigint unsigned | No |  | FK to rounds.id | The round |
| `event_entry_id` | bigint unsigned | No |  | FK to event_entries.id | The entry being scored |
| `criterion_id` | bigint unsigned | No |  | FK to criteria.id | The criterion |
| `revision` | smallint unsigned | No | 1 |  | Score revision, default 1 |
| `value` | decimal(8,3) | No |  |  | The score, decimal(8,3) |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `judge_scores` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `judge_scores_criterion_id_foreign` | criterion_id | Index |
| `judge_scores_event_entry_id_foreign` | event_entry_id | Index |
| `judge_scores_natural_key` | judge_assignment_id, round_id, event_entry_id, criterion_id, revision | Unique |
| `judge_scores_round_id_revision_index` | round_id, revision | Index |

### `judge_tally_photos`

- **Owner:** Judging
- **Purpose:** The photo of a paper tally that COA attaches when it enters the scores of an absent judge.
- **Change rule:** Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows and their files (D40)
- **Edition scoping:** Through rounds.event_id, then events.edition_id
- **Personal data:** Photo of a paper tally that can show a judge's handwriting; entered_by points to a COA member
- **Rule:** MySQL check judge_tally_photos_size_limit: size at most 1,572,864 bytes
- **Rule:** Index (judge_assignment_id, round_id)

Table: Columns of `judge_tally_photos` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `judge_assignment_id` | bigint unsigned | No |  | FK to judge_assignments.id | The absent judge's seat |
| `round_id` | bigint unsigned | No |  | FK to rounds.id | The round |
| `revision` | smallint unsigned | No |  |  | The score revision the tally belongs to |
| `entered_by` | bigint unsigned | No |  | FK to users.id | COA member who entered the scores |
| `disk` | varchar(255) | No |  |  | Private storage disk |
| `path` | varchar(255) | No |  |  | File path on that disk |
| `mime` | varchar(255) | No |  |  | Content type of the stored photo |
| `size` | int unsigned | No |  |  | Size in bytes |
| `sha256` | char(64) | No |  |  | SHA-256 of the stored file |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `judge_tally_photos` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `judge_tally_photos_entered_by_foreign` | entered_by | Index |
| `judge_tally_photos_judge_assignment_id_round_id_index` | judge_assignment_id, round_id | Index |
| `judge_tally_photos_round_id_foreign` | round_id | Index |

### `judges`

- **Owner:** Judging
- **Purpose:** A judge record with a public handle and the login lockout counters (D32).
- **Change rule:** No; the lockout counters change on each login attempt
- **Edition scoping:** Global; reaches an edition through judge_assignments
- **Personal data:** Judge name and affiliation
- **Rule:** Unique handle

Table: Columns of `judges` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `name` | varchar(255) | No |  |  | Judge's name. Never on the public page |
| `handle` | varchar(255) | No |  | Unique | Login handle, unique, for example HYS-J03 |
| `affiliation` | varchar(255) | Yes |  |  | Optional affiliation |
| `failed_attempts` | tinyint unsigned | No | 0 |  | Failed PIN attempts counted for the lockout, default 0 |
| `locked_until` | timestamp | Yes |  |  | End of the current lockout. Null when not locked |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `judges` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `judges_handle_unique` | handle | Unique |

### `judging_setups`

- **Owner:** Judging
- **Purpose:** The judging method and score scale of one judged event.
- **Change rule:** No; SSG edits it
- **Edition scoping:** Through events.edition_id
- **Personal data:** None
- **Rule:** Unique event_id: one setup per event
- **Rule:** MySQL check judging_setups_scale_valid: the three scale columns are all null, or all set with scale_max above scale_min and scale_step above 0

Table: Columns of `judging_setups` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `event_id` | bigint unsigned | No |  | FK to events.id, Unique | The judged event |
| `method` | varchar(255) | No | unset |  | JudgeMethod: average, trimmed_mean, rank_sum, unset (default). The method is not decided yet (OI-01) |
| `scale_min` | decimal(8,3) | Yes |  |  | Lowest allowed score, decimal(8,3) |
| `scale_max` | decimal(8,3) | Yes |  |  | Highest allowed score, decimal(8,3) |
| `scale_step` | decimal(8,3) | Yes |  |  | Score step, decimal(8,3) |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `judging_setups` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `judging_setups_event_id_unique` | event_id | Unique |

### `tabulations`

- **Owner:** Judging
- **Purpose:** The result of combining the locked judge scores of a round, and the result version it produced.
- **Change rule:** Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows (D40)
- **Edition scoping:** Through rounds.event_id, then events.edition_id
- **Personal data:** None
- **Rule:** Index (round_id)

Table: Columns of `tabulations` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `round_id` | bigint unsigned | No |  | FK to rounds.id | The round |
| `method` | varchar(255) | No |  |  | JudgeMethod used |
| `inputs_hash` | char(64) | No |  |  | SHA-256 of the canonical inputs. The same inputs reuse the existing tabulation |
| `output` | json | No |  |  | JSON of the computed ranking and scores |
| `result_version_id` | bigint unsigned | No |  | FK to result_versions.id | The system-made result version it created |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `tabulations` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `tabulations_result_version_id_foreign` | result_version_id | Index |
| `tabulations_round_id_index` | round_id | Index |

### `unlock_requests`

- **Owner:** Judging
- **Purpose:** SSG's request that COA unlock a judge's locked round, and COA's answer (OI-27 default design).
- **Change rule:** One update only, while pending: the answer columns. The model refuses anything after that and every delete. The rehearsal purge removes rows (D40)
- **Edition scoping:** Through rounds.event_id, then events.edition_id
- **Personal data:** requested_by and answered_by point to staff; reasons are free text
- **Rule:** Index (status, created_at)

Table: Columns of `unlock_requests` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `judge_assignment_id` | bigint unsigned | No |  | FK to judge_assignments.id | The judge seat |
| `round_id` | bigint unsigned | No |  | FK to rounds.id | The round |
| `requested_by` | bigint unsigned | No |  | FK to users.id | SSG officer who asked |
| `reason` | text | No |  |  | Why the unlock is needed |
| `status` | varchar(255) | No |  |  | UnlockRequestStatus: pending, approved, declined |
| `answered_by` | bigint unsigned | Yes |  | FK to users.id | COA member who answered |
| `answered_at` | timestamp | Yes |  |  | Time of the answer |
| `answer_reason` | text | Yes |  |  | COA's reason |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `unlock_requests` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `unlock_requests_answered_by_foreign` | answered_by | Index |
| `unlock_requests_judge_assignment_id_foreign` | judge_assignment_id | Index |
| `unlock_requests_requested_by_foreign` | requested_by | Index |
| `unlock_requests_round_id_foreign` | round_id | Index |
| `unlock_requests_status_created_at_index` | status, created_at | Index |

## Standings

### `standing_snapshots`

- **Owner:** Standings
- **Purpose:** A computed standings table of an edition for one view; the latest row per edition and view is current.
- **Change rule:** Insert-only; standings are never edited, only recomputed. The rehearsal purge removes rows
- **Edition scoping:** Directly through edition_id
- **Personal data:** None
- **Rule:** Index (edition_id, view, computed_at)

Table: Columns of `standing_snapshots` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | No |  | FK to editions.id | The edition |
| `view` | varchar(255) | No |  |  | StandingView: official, projected, released |
| `computed_at` | timestamp | No |  |  | Time of the computation, UTC |
| `rows` | json | No |  |  | JSON document with schema_version 1 or 2: per-department totals, medals, ranks and the per-event points breakdown |
| `inputs_hash` | char(64) | No |  |  | SHA-256 of the canonical inputs. A recompute with the same hash writes no new row |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `standing_snapshots` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `standing_snapshots_edition_id_view_computed_at_index` | edition_id, view, computed_at | Index |

### `tie_decisions`

- **Owner:** Standings
- **Purpose:** A manual order COA recorded for departments that every tie-break rule left tied.
- **Change rule:** Insert-only; the model refuses every update and delete. The rehearsal purge removes rows
- **Edition scoping:** Directly through edition_id
- **Personal data:** decided_by points to the COA member
- **Rule:** Index (edition_id)

Table: Columns of `tie_decisions` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | No |  | FK to editions.id | The edition |
| `department_ids` | json | No |  |  | JSON list of the tied department ids |
| `decided_order` | json | No |  |  | JSON list of the same ids in the decided order |
| `decided_by` | bigint unsigned | No |  | FK to users.id | COA member who decided |
| `reason` | text | No |  |  | Reason for the decision |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `tie_decisions` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `tie_decisions_decided_by_foreign` | decided_by | Index |
| `tie_decisions_edition_id_index` | edition_id | Index |

## PublicRanking

### `published_snapshots`

- **Owner:** PublicRanking
- **Purpose:** Each version of the public standings document, written by the release command or by a department or category republish (D52).
- **Change rule:** Insert-only; the model refuses every update and delete. Only the local demo purge removes rows (D50)
- **Edition scoping:** Directly through edition_id; only the active real edition publishes
- **Personal data:** None by rule (FR-PUB-012): department standings only
- **Rule:** Unique (edition_id, version)

Table: Columns of `published_snapshots` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | No |  | FK to editions.id | The edition |
| `version` | int unsigned | No |  |  | Previous maximum plus one, read under a row lock |
| `payload` | json | No |  |  | The public standings document, also written to storage/app/board/standings.json after commit |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `published_snapshots` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `published_snapshots_edition_id_version_unique` | edition_id, version | Unique |

## Notifications

### `notification_log`

- **Owner:** Notifications
- **Purpose:** One row per notification target and channel attempt, sent, failed or skipped.
- **Change rule:** Insert-only; the model refuses every update and delete. The rehearsal reset deletes the rows of its edition
- **Edition scoping:** Directly through edition_id, null for alerts that belong to no edition
- **Personal data:** recipient_id can point to a user
- **Rule:** Foreign key edition_id to editions
- **Rule:** Indexes (edition_id, created_at), (status, created_at), (notification_type, created_at)

Table: Columns of `notification_log` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | Yes |  | FK to editions.id | Edition of the message. Null for JPG health alerts |
| `notification_type` | varchar(255) | No |  |  | NotificationType, for example result.approved or health.alert (17 values) |
| `channel` | varchar(255) | No |  |  | NotificationChannel: database and reverb are used; web_push, telegram, messenger and email are planned |
| `recipient_type` | varchar(255) | No |  |  | user, judge, or a role channel role.ssg, role.coa, role.tvp, role.jpg |
| `recipient_id` | bigint unsigned | Yes |  |  | User id, judge assignment id, or edition id for a role channel. Null for role.jpg |
| `subject_id` | bigint unsigned | Yes |  |  | Id of the record the message is about, for example the result version |
| `status` | varchar(255) | No |  |  | DeliveryStatus: sent, failed, skipped |
| `attempts` | smallint unsigned | No | 1 |  | Queue attempt number that wrote the row, default 1 |
| `error` | text | Yes |  |  | Exception class and message with links replaced, cut at 500 characters, or the skip reason. Never a message body or secret |
| `created_at` | timestamp | No | CURRENT_TIMESTAMP |  | Insert time in UTC, from the Action's clock or the database default |

Table: Indexes of `notification_log` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `notification_log_edition_id_created_at_index` | edition_id, created_at | Index |
| `notification_log_notification_type_created_at_index` | notification_type, created_at | Index |
| `notification_log_status_created_at_index` | status, created_at | Index |

### `notifications`

- **Owner:** Notifications
- **Purpose:** Laravel's database notifications that the Filament bell in each panel reads.
- **Change rule:** No; read_at is set when a user reads a notification
- **Edition scoping:** Not scoped by a column; the data names the subject
- **Personal data:** notifiable points to a user; data holds the message text
- **Rule:** Primary key id, a UUID v5 of the delivery key and user id, written with insertOrIgnore so a retried job cannot duplicate it
- **Rule:** Index (notifiable_type, notifiable_id)

Table: Columns of `notifications` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | char(36) | No |  | PK | UUID primary key |
| `type` | varchar(255) | No |  |  | Notification class name |
| `notifiable_type` | varchar(255) | No |  |  | Morph type of the recipient, a user |
| `notifiable_id` | bigint unsigned | No |  |  | Id of the recipient |
| `data` | text | No |  |  | JSON text of the message |
| `read_at` | timestamp | Yes |  |  | Time the user read it |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `notifications` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `notifications_notifiable_type_notifiable_id_index` | notifiable_type, notifiable_id | Index |

## Audit

### `audit_log`

- **Owner:** Audit
- **Purpose:** The append-only trail of every state change and every denied privileged attempt, written in the same transaction as the change.
- **Change rule:** Insert-only; the model refuses every update and delete, and no code path changes a row (AUD-02). The rehearsal and demo purges keep it
- **Edition scoping:** Directly through edition_id, which is null when no edition is resolved (for example a failed login)
- **Personal data:** Actor id, IP address and user agent of staff and token requests; before and after values can hold names
- **Rule:** Foreign key edition_id to editions (added by migration 000410), no cascade
- **Rule:** Indexes (edition_id, occurred_at), (subject_type, subject_id) and (action)

Table: Columns of `audit_log` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | Yes |  | FK to editions.id | Edition the action belongs to. Null before an edition is resolved |
| `occurred_at` | timestamp | No |  |  | Server time of the action, UTC. Used instead of created_at |
| `actor_type` | varchar(255) | No |  |  | Who acted. ActorKind: user, judge, system |
| `actor_id` | bigint unsigned | Yes |  |  | Id of the user or judge. Null for system |
| `action` | varchar(255) | No |  |  | AuditAction, a dotted name such as result.approved, auth.denied or release.run (52 values on 2026-11-05) |
| `subject_type` | varchar(255) | Yes |  |  | AuditSubject: user, judge, judge_assignment, judging_setup, edition, event, event_session, points_table, round, result_version, result_entry, forfeit_report, setting, department, category, venue, standing, release, backup, failed_job |
| `subject_id` | bigint unsigned | Yes |  |  | Id of the subject record |
| `before` | json | Yes |  |  | Changed fields before the action, as JSON. Never a secret |
| `after` | json | Yes |  |  | Changed fields after the action, as JSON. Never a secret |
| `reason` | text | Yes |  |  | Reason given by the actor. Required for reject, correct, reopen, discard, unlock, disqualify and photo waiver |
| `ip` | varchar(45) | Yes |  |  | Client IP address of a staff or token request, up to 45 characters |
| `user_agent` | varchar(512) | Yes |  |  | Client user agent of a staff or token request, cut at 512 characters |

Table: Indexes of `audit_log` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `audit_log_action_index` | action | Index |
| `audit_log_edition_id_occurred_at_index` | edition_id, occurred_at | Index |
| `audit_log_subject_type_subject_id_index` | subject_type, subject_id | Index |

## Settings

### `settings`

- **Owner:** Settings
- **Purpose:** Thresholds, feature flags and texts that JPG and SSG change at run time, global or per edition.
- **Change rule:** No; each change is audited as settings.updated
- **Edition scoping:** Optional: edition_id set for an edition value, null for a global value
- **Personal data:** None
- **Rule:** Stored generated edition_scope with unique (edition_scope, key)
- **Rule:** Foreign key edition_id to editions (added by migration 000410)

Table: Columns of `settings` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `edition_id` | bigint unsigned | Yes |  | FK to editions.id | Edition the value applies to. Null for a global value |
| `edition_scope` | bigint unsigned | Yes | Generated |  | Stored generated coalesce(edition_id, 0), so global keys stay unique |
| `key` | varchar(255) | No |  |  | SettingKey, for example verification.claim_minutes or privacy.notice (14 keys) |
| `value` | json | No |  |  | The value as JSON. Defaults live in code |
| `created_at` | timestamp | Yes |  |  | Set by Laravel |
| `updated_at` | timestamp | Yes |  |  | Set by Laravel |

Table: Indexes of `settings` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `settings_edition_id_foreign` | edition_id | Index |
| `settings_edition_scope_key_unique` | edition_scope, key | Unique |

## Framework

### `cache`

- **Owner:** Framework
- **Purpose:** Laravel's database cache store (CACHE_STORE=database).
- **Change rule:** No; Laravel writes and expires entries
- **Edition scoping:** Not edition data
- **Personal data:** None by design
- **Rule:** Primary key on key
- **Rule:** Index on expiration

Table: Columns of `cache` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `key` | varchar(255) | No |  | PK | Cache key, primary key |
| `value` | mediumtext | No |  |  | Serialised cached value |
| `expiration` | bigint | No |  |  | Unix time when the entry expires |

Table: Indexes of `cache` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `cache_expiration_index` | expiration | Index |

### `cache_locks`

- **Owner:** Framework
- **Purpose:** Atomic locks of the database cache store, used for example by the Idempotency-Key middleware and by withoutOverlapping schedules.
- **Change rule:** No; locks are taken and released
- **Edition scoping:** Not edition data
- **Personal data:** None
- **Rule:** Primary key on key
- **Rule:** Index on expiration

Table: Columns of `cache_locks` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `key` | varchar(255) | No |  | PK | Lock name, primary key |
| `owner` | varchar(255) | No |  |  | Random owner token of the process holding the lock |
| `expiration` | bigint | No |  |  | Unix time when the lock lapses |

Table: Indexes of `cache_locks` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `cache_locks_expiration_index` | expiration | Index |

### `failed_jobs`

- **Owner:** Framework
- **Purpose:** Queue jobs that failed after their last attempt. Health counts them and JPG can retry one.
- **Change rule:** No; Laravel inserts, and a retry removes the row
- **Edition scoping:** Not edition data
- **Personal data:** The serialised payload can carry ids of users or records
- **Rule:** Unique uuid
- **Rule:** Index (connection, queue, failed_at)

Table: Columns of `failed_jobs` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `uuid` | varchar(255) | No |  | Unique | Job UUID, unique |
| `connection` | varchar(255) | No |  |  | Queue connection name |
| `queue` | varchar(255) | No |  |  | Queue name |
| `payload` | longtext | No |  |  | Serialised job |
| `exception` | longtext | No |  |  | Exception text of the last failure |
| `failed_at` | timestamp | No | CURRENT_TIMESTAMP |  | Time of the failure, set by the database |

Table: Indexes of `failed_jobs` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `failed_jobs_connection_queue_failed_at_index` | connection, queue, failed_at | Index |
| `failed_jobs_uuid_unique` | uuid | Unique |

### `job_batches`

- **Owner:** Framework
- **Purpose:** Laravel's table for batched queue jobs.
- **Change rule:** No; Laravel updates counters
- **Edition scoping:** Not edition data
- **Personal data:** None
- **Rule:** Primary key on id

Table: Columns of `job_batches` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | varchar(255) | No |  | PK | Batch id |
| `name` | varchar(255) | No |  |  | Batch name |
| `total_jobs` | int | No |  |  | Number of jobs in the batch |
| `pending_jobs` | int | No |  |  | Jobs still waiting |
| `failed_jobs` | int | No |  |  | Jobs that failed |
| `failed_job_ids` | longtext | No |  |  | Ids of the failed jobs |
| `options` | mediumtext | Yes |  |  | Serialised batch options |
| `cancelled_at` | int | Yes |  |  | Unix time of cancellation |
| `created_at` | int | No |  |  | Unix time of creation |
| `finished_at` | int | Yes |  |  | Unix time the batch finished |

### `jobs`

- **Owner:** Framework
- **Purpose:** Laravel's database queue (QUEUE_CONNECTION=database): notifications, broadcasts and backup jobs wait here.
- **Change rule:** No; workers reserve and delete jobs
- **Edition scoping:** Not edition data
- **Personal data:** The serialised payload can carry ids of users or records
- **Rule:** Index (queue)

Table: Columns of `jobs` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | bigint unsigned | No | Auto increment | PK | Row id |
| `queue` | varchar(255) | No |  |  | Queue name |
| `payload` | longtext | No |  |  | Serialised job |
| `attempts` | smallint unsigned | No |  |  | Attempts so far |
| `reserved_at` | int unsigned | Yes |  |  | Unix time a worker reserved the job |
| `available_at` | int unsigned | No |  |  | Unix time the job may run |
| `created_at` | int unsigned | No |  |  | Unix time the job was queued |

Table: Indexes of `jobs` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `jobs_queue_index` | queue | Index |

### `migrations`

- **Owner:** Framework
- **Purpose:** Laravel's record of which migrations ran, in which batch.
- **Change rule:** Written only by the migrator
- **Edition scoping:** Not edition data
- **Personal data:** None
- **Rule:** Primary key on id

Table: Columns of `migrations` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | int unsigned | No | Auto increment | PK | Row id |
| `migration` | varchar(255) | No |  |  | Migration file name |
| `batch` | int | No |  |  | Batch number of the run that applied it |

### `password_reset_tokens`

- **Owner:** Framework
- **Purpose:** Laravel starter table for emailed password reset links. SEMS has no self-service reset, so nothing writes it.
- **Change rule:** Not used
- **Edition scoping:** Not edition data
- **Personal data:** Would hold an email address
- **Rule:** Primary key on email

Table: Columns of `password_reset_tokens` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `email` | varchar(255) | No |  | PK | Email address, primary key |
| `token` | varchar(255) | No |  |  | Hashed reset token |
| `created_at` | timestamp | Yes |  |  | Time the token was created |

### `sessions`

- **Owner:** Framework
- **Purpose:** Laravel's database session store for the four staff panels (SESSION_DRIVER=database).
- **Change rule:** No; Laravel writes and expires sessions
- **Edition scoping:** Not edition data
- **Personal data:** User id, IP address and user agent of signed-in staff
- **Rule:** Primary key on id
- **Rule:** Indexes on user_id and last_activity. user_id has no foreign key

Table: Columns of `sessions` {widths=22,16,8,12,16,26}
| Column | Type | Null | Default | Key | Meaning |
|---|---|---|---|---|---|
| `id` | varchar(255) | No |  | PK | Session id |
| `user_id` | bigint unsigned | Yes |  |  | Signed-in user, null for a guest |
| `ip_address` | varchar(45) | Yes |  |  | Client IP address |
| `user_agent` | text | Yes |  |  | Client user agent |
| `payload` | longtext | No |  |  | Serialised session data |
| `last_activity` | int | No |  |  | Unix time of the last request |

Table: Indexes of `sessions` {widths=46,38,16}
| Index | Columns | Kind |
|---|---|---|
| `sessions_last_activity_index` | last_activity | Index |
| `sessions_user_id_index` | user_id | Index |

