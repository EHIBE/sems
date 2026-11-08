### `personal_access_tokens` Table

Sanctum API tokens of volunteers (users) and judges for the two PWAs. Owner: Accounts. Change rule: No; Sanctum updates last_used_at, and logout or deactivation deletes tokens.

Table: The `personal_access_tokens` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `tokenable_type` | varchar | 255 | No | Morph type of the holder: the User model or the Judge model |
| `tokenable_id` | bigint unsigned |  | No | Id of the user or judge |
| `name` | text |  | No | volunteer-pwa or judge-pwa |
| `token` | varchar | 64 | No | Hash of the token. The plain text carries the prefix sems_ (Unique) |
| `abilities` | text |  | No | JSON list of abilities: volunteer, or judge:event:{id}. May be empty |
| `last_used_at` | timestamp |  | No | Last use, set by Sanctum. May be empty |
| `expires_at` | timestamp |  | No | Volunteer: login plus 14 days. Judge: six hours after the end of the event's last session, or after 23:59:59 Manila on that session's day when it has no end time, or on the current day when the event has no session (D42). Stored in UTC. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `users` Table

Staff and volunteer accounts, each with exactly one role. Owner: Accounts. Change rule: No; JPG and SSG edit, deactivate and reactivate accounts. The table has a soft delete column, but no Action deletes a user on 2026-11-05.

Table: The `users` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `name` | varchar | 255 | No | Display name |
| `username` | varchar | 255 | No | Login name, unique, lower case, 3 to 64 characters of a-z 0-9 . _ - (enforced by the Actions) (Unique) |
| `email` | varchar | 255 | No | Email address, unique. Required for staff by validation, empty for volunteers (Unique). May be empty |
| `email_verified_at` | timestamp |  | No | Starter column, unused. May be empty |
| `password` | varchar | 255 | No | Password hash. Generated passwords are shown once |
| `role` | varchar | 255 | No | Role: jpg_admin, ssg_officer, coa_member, tvp_staff, volunteer (default) |
| `department_id` | bigint unsigned |  | No | Optional department of a volunteer (FK to departments.id). May be empty |
| `active` | tinyint | 1 | No | False blocks sign-in and revokes tokens and sessions. Default true. Deactivation replaces deletion |
| `must_change_password` | tinyint | 1 | No | True until the user changes a generated password. Default true |
| `remember_token` | varchar | 100 | No | Laravel remember-me token. Starter column. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |
| `deleted_at` | timestamp |  | No | Soft delete column. No Action sets it on 2026-11-05. May be empty |

### `edition_category_weights` Table

The weight of each category in an edition that uses the percentage overall scoring method (D51). Owner: Editions. Change rule: No; a save replaces every weight row of the edition in one transaction, until the first approved final ranking locks them.

Table: The `edition_category_weights` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | The edition the weight belongs to (FK to editions.id) |
| `category_id` | bigint unsigned |  | No | The weighted category (FK to categories.id) |
| `weight` | decimal | 5,2 | No | Weight in percent, decimal(5,2) |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `editions` Table

One intramurals edition, real or rehearsal, with its dates, status, release delay and overall scoring method. Owner: Editions. Change rule: No; SSG and JPG edit, activate and close editions. A closed edition never changes its standings.

Table: The `editions` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `name` | varchar | 255 | No | Edition name, editable by SSG |
| `year` | smallint |  | No | Year of the edition |
| `starts_on` | date |  | No | First day, a date with no time |
| `ends_on` | date |  | No | Last day, a date with no time |
| `status` | varchar | 255 | No | EditionStatus: draft, active, closed |
| `kind` | varchar | 255 | No | EditionKind: real, rehearsal. Rehearsal data never reaches the public page |
| `release_delay_minutes` | smallint unsigned |  | No | Minutes between approval and public release, default 120 |
| `overall_scoring_method` | varchar | 20 | No | OverallScoringMethod: accumulated (default) or percentage. Locks at the first approved final ranking (D51) |
| `active_real_slot` | tinyint unsigned |  | No | Stored generated: 1 when kind is real and status is active, else null. Carries the one-active-real-edition rule (Unique). May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `tie_break_rules` Table

The ordered tie-break list of an edition (D14). Owner: Editions. Change rule: No; SSG saves the whole list, and a save recomputes standings.

Table: The `tie_break_rules` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | The edition (FK to editions.id) |
| `position` | smallint unsigned |  | No | Order of the rule. total_points is always position 1 |
| `rule_type` | varchar | 255 | No | TieRuleType: total_points, gold_count, silver_count, bronze_count, event_rank, category_points, fewer_forfeits, manual |
| `param_event_id` | bigint unsigned |  | No | Event compared by an event_rank rule (FK to events.id). May be empty |
| `param_category_id` | bigint unsigned |  | No | Category compared by a category_points rule (FK to categories.id). May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `categories` Table

The event categories of the intramurals (for example sports or literary), kept as data because the reference schedules use different sets. Owner: Directory. Change rule: No; SSG edits them. Renaming one republishes the public snapshot identity (D52).

Table: The `categories` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `slug` | varchar | 255 | No | Stable machine name, unique (Unique) |
| `name` | varchar | 255 | No | Display name shown on staff screens and the public page |
| `color_token` | varchar | 255 | No | Name of the design token that colours the category |
| `sort` | smallint unsigned |  | No | Display order, default 0 |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `departments` Table

The five competing departments with their team names and colours (D2). Owner: Directory. Change rule: No; SSG edits them. The table has a soft delete column, but the SSG delete is a hard delete that the foreign keys refuse while entries or users reference the department.

Table: The `departments` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `code` | varchar | 255 | No | Short code such as CHS, unique (Unique) |
| `name` | varchar | 255 | No | Full department name |
| `team_name` | varchar | 255 | No | Team name, for example White Wolves |
| `color_fill` | varchar | 255 | No | Fill colour as a hex string |
| `color_text` | varchar | 255 | No | Text colour on the fill, hex string |
| `color_outline` | varchar | 255 | No | Optional outline colour, hex string. May be empty |
| `logo_path` | varchar | 255 | No | Optional logo file path. Read by the directory list; no Action or form writes it on 2026-11-05. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |
| `deleted_at` | timestamp |  | No | Soft delete column. No Action sets it on 2026-11-05, because the delete path is a hard delete. May be empty |

### `venues` Table

The places where sessions happen. Owner: Directory. Change rule: No; SSG edits them.

Table: The `venues` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `name` | varchar | 255 | No | Venue name, unique (Unique) |
| `notes` | text |  | No | Optional notes. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `event_entries` Table

One competing entry of a department in an event; a department can have several labelled entries. Owner: Events. Change rule: No; SSG edits entries until the event has results (D44). Soft deleted.

Table: The `event_entries` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `department_id` | bigint unsigned |  | No | The department that competes (FK to departments.id) |
| `label` | varchar | 255 | No | Optional label that tells several entries of one department apart. May be empty |
| `label_key` | varchar | 255 | No | Stored generated coalesce(label, ''), so the unique key also holds for unlabelled entries. May be empty |
| `participant_names` | text |  | No | Optional participant names. Not fillable through the model and written by no code on 2026-11-05. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |
| `deleted_at` | timestamp |  | No | Soft delete time. May be empty |

### `event_sessions` Table

A scheduled time slot of an event at a venue. Owner: Events. Change rule: No; SSG reschedules sessions and each reschedule writes a schedule_changes row. Soft deleted.

Table: The `event_sessions` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `venue_id` | bigint unsigned |  | No | Optional venue. Null when the source schedule names none (FK to venues.id). May be empty |
| `starts_at` | timestamp |  | No | Start time, stored in UTC |
| `ends_at` | timestamp |  | No | Optional end time, UTC. Null because some schedules list only a start (D33, OI-52). May be empty |
| `label` | varchar | 255 | No | Optional label, for example Round 1. May be empty |
| `day_number` | decimal | 3,1 | No | Optional intramurals day, decimal(3,1) because a schedule has a Day 0.5. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |
| `deleted_at` | timestamp |  | No | Soft delete time. May be empty |

### `events` Table

One event of an edition with its category, scoring format and scoring policy. Owner: Events. Change rule: No; the scoring policy locks once the final ranking is approved (D44). official_version_id and locked_at are mutable pointers. Soft deleted, refused when the event has results.

Table: The `events` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | The edition (FK to editions.id) |
| `category_id` | bigint unsigned |  | No | The category (FK to categories.id) |
| `name` | varchar | 255 | No | Event name, unique inside the edition |
| `scoring_format` | varchar | 255 | No | ScoringFormat: rank_points, round_robin, rubric |
| `is_scored` | tinyint | 1 | No | False keeps ceremonies on the schedule without result entry. Default true |
| `is_judged` | tinyint | 1 | No | True when judges score the event. Default false |
| `tie_policy` | varchar | 255 | No | TiePolicy for tied places: average (default), share_higher, share_lower |
| `forfeit_policy` | varchar | 255 | No | ForfeitPolicy: close_gap (default) or keep_rank |
| `round_rule` | varchar | 255 | No | RoundRule: none (default), last_round_only, sum_of_round_scores, weighted_rounds |
| `release_delay_override` | smallint unsigned |  | No | Optional minutes that replace the edition release delay for this event. May be empty |
| `official_version_id` | bigint unsigned |  | No | Pointer to the official final ranking version (D28). Moved in the approval transaction (FK to result_versions.id). May be empty |
| `locked_at` | timestamp |  | No | Time COA locked the event. Null while unlocked. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |
| `deleted_at` | timestamp |  | No | Soft delete time. May be empty |

### `points_table_rows` Table

The points an event awards for each final place, entered by SSG. Owner: Events. Change rule: No; editable until the final ranking is approved (D44).

Table: The `points_table_rows` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `rank` | smallint unsigned |  | No | Final place, from 1 |
| `points` | decimal | 6,1 | No | Points for that place, decimal(6,1) |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `schedule_changes` Table

The log of every reschedule of a session, with the values before and after. Owner: Events. Change rule: Insert-only; the model refuses every update and delete.

Table: The `schedule_changes` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_session_id` | bigint unsigned |  | No | The session that moved (FK to event_sessions.id) |
| `changed_by` | bigint unsigned |  | No | Staff member who moved it (FK to users.id) |
| `before` | json |  | No | Session values before the change, JSON |
| `after` | json |  | No | Session values after the change, JSON |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `volunteer_assignments` Table

Which volunteers may submit results for an event, with at most one primary. Owner: Events. Change rule: No; SSG assigns and removes volunteers.

Table: The `volunteer_assignments` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `user_id` | bigint unsigned |  | No | The volunteer (FK to users.id) |
| `is_primary` | tinyint | 1 | No | True for the primary volunteer. Default false |
| `primary_slot` | tinyint unsigned |  | No | Stored generated: 1 when is_primary, else null. Carries the one-primary rule. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `rounds` Table

A round of an event, informational or judged, with its official version and performance order. Owner: Scoring. Change rule: No; SSG edits rounds, and official_version_id is a mutable pointer.

Table: The `rounds` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `name` | varchar | 255 | No | Round name |
| `sequence` | smallint unsigned |  | No | Order of the round in the event |
| `kind` | varchar | 255 | No | RoundKind: informational, judged. Locked once the event has a result (D44) |
| `official_version_id` | bigint unsigned |  | No | Pointer to the official version of this round (FK to result_versions.id). May be empty |
| `entry_order` | json |  | No | JSON list of event_entries ids in performance order, validated in the Action. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `attachments` Table

One row per evidence photo of a result version (a score sheet or late evidence) or of a forfeit report. Owner: Submissions. Change rule: Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows (D40).

Table: The `attachments` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `result_version_id` | bigint unsigned |  | No | The result version the photo belongs to. Null when the photo belongs to a forfeit report (FK to result_versions.id). May be empty |
| `forfeit_report_id` | bigint unsigned |  | No | The forfeit report the photo belongs to. Null when the photo belongs to a result version (FK to forfeit_reports.id). May be empty |
| `kind` | varchar | 255 | No | What the photo shows. AttachmentKind: score_sheet, late_evidence, forfeit_photo |
| `disk` | varchar | 255 | No | Storage disk name. Always a private disk |
| `path` | varchar | 255 | No | Path of the re-encoded file on that disk. Served only through an authorised route |
| `mime` | varchar | 255 | No | Real content type after re-encoding: image/jpeg or image/webp |
| `size` | int unsigned |  | No | File size in bytes |
| `sha256` | char | 64 | No | SHA-256 of the stored file, 64 hex characters |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `forfeit_reports` Table

A volunteer's report that an entry forfeited an event, which COA confirms or dismisses. Owner: Submissions. Change rule: Content append-only; only status and updated_at may change, and the model refuses deletes. Only the rehearsal purge removes rows (D40).

Table: The `forfeit_reports` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `event_entry_id` | bigint unsigned |  | No | The entry that forfeited (FK to event_entries.id) |
| `reported_by` | bigint unsigned |  | No | The volunteer who reported it (FK to users.id) |
| `reason` | text |  | No | Reason given by the volunteer |
| `status` | varchar | 255 | No | ForfeitReportStatus: reported, confirmed, dismissed |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel when the status changes. May be empty |

### `idempotency_keys` Table

The stored first answer for each Idempotency-Key a volunteer sent, so a retried create replays it instead of creating twice. Owner: Submissions. Change rule: Ephemeral; rows expire after seven days and are pruned daily, or deleted when an expired key is read.

Table: The `idempotency_keys` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `key` | char | 36 | No | The client's Idempotency-Key, a UUID v4, unique (Unique) |
| `actor_id` | bigint unsigned |  | No | The user who sent it (FK to users.id) |
| `route` | varchar | 255 | No | Route name of the request |
| `request_hash` | char | 64 | No | SHA-256 over route name, route parameters and canonical input. The same key with another payload, another route or another user is refused |
| `response_status` | smallint unsigned |  | No | HTTP status of the first answer. A replay answers 200 |
| `response_body` | json |  | No | JSON body of the first answer, replayed on retry |
| `expires_at` | timestamp |  | No | Seven days after creation, UTC |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `result_entries` Table

The rank, status and raw score of one entry inside one result version. Owner: Submissions. Change rule: Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows (D40).

Table: The `result_entries` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `result_version_id` | bigint unsigned |  | No | The version the entry belongs to (FK to result_versions.id) |
| `event_entry_id` | bigint unsigned |  | No | The ranked entry (FK to event_entries.id) |
| `status` | varchar | 255 | No | EntryStatus: competing, forfeit, disqualified, no_show |
| `rank` | smallint unsigned |  | No | Place, from 1. Null for every status except competing. May be empty |
| `raw_score` | decimal | 8,3 | No | Optional raw score, decimal(8,3). May be empty |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `result_versions` Table

One version of the result of an event's final ranking or of one round, moving through the COA verification lifecycle. Owner: Submissions. Change rule: Content append-only once submitted; only lifecycle columns move (D26). A version still in draft can change any column. The model refuses deletes, and only the rehearsal purge removes rows, clearing reopened_from_id first (D40).

Table: The `result_versions` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The event (FK to events.id) |
| `round_id` | bigint unsigned |  | No | The round. Null means the event's final ranking (D28) (FK to rounds.id). May be empty |
| `scope_key` | bigint unsigned |  | No | Stored generated coalesce(round_id, 0), so version numbers are unique per event and scope. May be empty |
| `version_number` | int unsigned |  | No | Increases by one per event and scope |
| `state` | varchar | 255 | No | Lifecycle, mutable. VersionState: draft, submitted, under_review, rejected, approved, locked, reopened, superseded, discarded |
| `corrected` | tinyint | 1 | No | True on a version created by a COA correction |
| `client_uuid` | char | 36 | No | UUID the PWA generated for the submission, unique. Null for system-made versions (Unique). May be empty |
| `created_by` | bigint unsigned |  | No | Volunteer who submitted it. Null when the system made it (tabulation) (FK to users.id). May be empty |
| `remarks` | text |  | No | Optional remarks from the volunteer. May be empty |
| `client_created_at` | timestamp |  | No | Device clock time. Display only, never used for ordering or rules. May be empty |
| `photos_expected` | tinyint unsigned |  | No | Number of photos COA waits for before approval, default 0 |
| `reopened_from_id` | bigint unsigned |  | No | The version a reopen copied (FK to result_versions.id). May be empty |
| `submitted_at` | timestamp |  | No | Lifecycle, set once on submit. May be empty |
| `approved_at` | timestamp |  | No | Lifecycle, set once on approval. May be empty |
| `release_at` | timestamp |  | No | Lifecycle, approval time plus the release delay. May be empty |
| `published_at` | timestamp |  | No | Lifecycle, set once by the release command. May be empty |
| `locked_at` | timestamp |  | No | Lifecycle, set once when COA locks the event. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel on each lifecycle change. May be empty |

### `verification_claims` Table

The soft claim a COA member holds on a result version under review, so two members do not do the same work. Owner: Verification. Change rule: Ephemeral; deleted on release, on expiry by sems:verification:expire-claims, or when a version is superseded.

Table: The `verification_claims` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `result_version_id` | bigint unsigned |  | No | The claimed version (FK to result_versions.id, Unique) |
| `claimed_by` | bigint unsigned |  | No | COA member holding the claim (FK to users.id) |
| `claimed_at` | timestamp |  | No | Time of the claim, UTC |
| `expires_at` | timestamp |  | No | Claim time plus verification.claim_minutes (default 10) |

### `verification_decisions` Table

One row per lifecycle transition from the first COA action onward, and per COA note. Owner: Verification. Change rule: Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows.

Table: The `verification_decisions` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `result_version_id` | bigint unsigned |  | No | The version the decision is about (FK to result_versions.id) |
| `decided_by` | bigint unsigned |  | No | COA member. Null when the system acted (claim expiry, supersede) (FK to users.id). May be empty |
| `decision` | varchar | 255 | No | VerificationDecision: opened, claim_expired, approved, corrected_approved, rejected, locked, reopened, reopen_approved, reopen_discarded, superseded, forfeit_confirmed, disqualified, photo_waived, note |
| `from_state` | varchar | 255 | No | VersionState before the transition. Null for a note. May be empty |
| `to_state` | varchar | 255 | No | VersionState after the transition. Null for a note. May be empty |
| `reason` | text |  | No | Required for reject, correct, reopen, discard, disqualify and photo waiver. May be empty |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `criteria` Table

The weighted criteria of a judged event's judging setup. Owner: Judging. Change rule: No; SSG edits them until scores exist.

Table: The `criteria` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `judging_setup_id` | bigint unsigned |  | No | The judging setup the criterion belongs to (FK to judging_setups.id) |
| `name` | varchar | 255 | No | Criterion name, for example a rubric line |
| `weight` | decimal | 5,2 | No | Weight in percent, decimal(5,2) |
| `sequence` | smallint unsigned |  | No | Order of the criterion on the score sheet |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `judge_assignments` Table

A judge's seat on a judged event, with the hashed per-event PIN (D15). Owner: Judging. Change rule: No; SSG resets PINs and can remove a judge who does not show.

Table: The `judge_assignments` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `judging_setup_id` | bigint unsigned |  | No | The judging setup of the event (FK to judging_setups.id) |
| `judge_id` | bigint unsigned |  | No | The judge (FK to judges.id) |
| `pin_hash` | varchar | 255 | No | PIN hashed with the framework hasher. The PIN is shown once and never stored in clear |
| `pin_issued_at` | timestamp |  | No | Time the current PIN was issued |
| `removed_at` | timestamp |  | No | Time SSG removed the judge from the event. Null while seated. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `judge_round_locks` Table

The record that a judge locked a revision of their scores for a round, and of a COA unlock. Owner: Judging. Change rule: Insert-only except one unlock: unlocked_at, unlocked_by and unlock_reason are set once; the model refuses anything else and every delete. The rehearsal purge removes rows (D40).

Table: The `judge_round_locks` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `judge_assignment_id` | bigint unsigned |  | No | The judge seat (FK to judge_assignments.id) |
| `round_id` | bigint unsigned |  | No | The round (FK to rounds.id) |
| `revision` | smallint unsigned |  | No | The score revision that was locked |
| `locked_at` | timestamp |  | No | Time of the lock, UTC |
| `unlocked_at` | timestamp |  | No | Time COA unlocked it. Set once. May be empty |
| `unlocked_by` | bigint unsigned |  | No | COA member who unlocked it (FK to users.id). May be empty |
| `unlock_reason` | text |  | No | Reason for the unlock. May be empty |

### `judge_scores` Table

One judge's score for one entry on one criterion in one round, per revision. Owner: Judging. Change rule: Draft rows of an unlocked revision are upserted; once the revision has a lock row the model refuses updates and deletes, and later edits insert revision + 1. The rehearsal purge removes rows (D40).

Table: The `judge_scores` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `judge_assignment_id` | bigint unsigned |  | No | The judge seat (FK to judge_assignments.id) |
| `round_id` | bigint unsigned |  | No | The round (FK to rounds.id) |
| `event_entry_id` | bigint unsigned |  | No | The entry being scored (FK to event_entries.id) |
| `criterion_id` | bigint unsigned |  | No | The criterion (FK to criteria.id) |
| `revision` | smallint unsigned |  | No | Score revision, default 1 |
| `value` | decimal | 8,3 | No | The score, decimal(8,3) |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `judge_tally_photos` Table

The photo of a paper tally that COA attaches when it enters the scores of an absent judge. Owner: Judging. Change rule: Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows and their files (D40).

Table: The `judge_tally_photos` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `judge_assignment_id` | bigint unsigned |  | No | The absent judge's seat (FK to judge_assignments.id) |
| `round_id` | bigint unsigned |  | No | The round (FK to rounds.id) |
| `revision` | smallint unsigned |  | No | The score revision the tally belongs to |
| `entered_by` | bigint unsigned |  | No | COA member who entered the scores (FK to users.id) |
| `disk` | varchar | 255 | No | Private storage disk |
| `path` | varchar | 255 | No | File path on that disk |
| `mime` | varchar | 255 | No | Content type of the stored photo |
| `size` | int unsigned |  | No | Size in bytes |
| `sha256` | char | 64 | No | SHA-256 of the stored file |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `judges` Table

A judge record with a public handle and the login lockout counters (D32). Owner: Judging. Change rule: No; the lockout counters change on each login attempt.

Table: The `judges` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `name` | varchar | 255 | No | Judge's name. Never on the public page |
| `handle` | varchar | 255 | No | Login handle, unique, for example HYS-J03 (Unique) |
| `affiliation` | varchar | 255 | No | Optional affiliation. May be empty |
| `failed_attempts` | tinyint unsigned |  | No | Failed PIN attempts counted for the lockout, default 0 |
| `locked_until` | timestamp |  | No | End of the current lockout. Null when not locked. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `judging_setups` Table

The judging method and score scale of one judged event. Owner: Judging. Change rule: No; SSG edits it.

Table: The `judging_setups` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `event_id` | bigint unsigned |  | No | The judged event (FK to events.id, Unique) |
| `method` | varchar | 255 | No | JudgeMethod: average, trimmed_mean, rank_sum, unset (default). The method is not decided yet (OI-01) |
| `scale_min` | decimal | 8,3 | No | Lowest allowed score, decimal(8,3). May be empty |
| `scale_max` | decimal | 8,3 | No | Highest allowed score, decimal(8,3). May be empty |
| `scale_step` | decimal | 8,3 | No | Score step, decimal(8,3). May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `tabulations` Table

The result of combining the locked judge scores of a round, and the result version it produced. Owner: Judging. Change rule: Insert-only; the model refuses every update and delete. Only the rehearsal purge removes rows (D40).

Table: The `tabulations` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `round_id` | bigint unsigned |  | No | The round (FK to rounds.id) |
| `method` | varchar | 255 | No | JudgeMethod used |
| `inputs_hash` | char | 64 | No | SHA-256 of the canonical inputs. The same inputs reuse the existing tabulation |
| `output` | json |  | No | JSON of the computed ranking and scores |
| `result_version_id` | bigint unsigned |  | No | The system-made result version it created (FK to result_versions.id) |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `unlock_requests` Table

SSG's request that COA unlock a judge's locked round, and COA's answer (OI-27 default design). Owner: Judging. Change rule: One update only, while pending: the answer columns. The model refuses anything after that and every delete. The rehearsal purge removes rows (D40).

Table: The `unlock_requests` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `judge_assignment_id` | bigint unsigned |  | No | The judge seat (FK to judge_assignments.id) |
| `round_id` | bigint unsigned |  | No | The round (FK to rounds.id) |
| `requested_by` | bigint unsigned |  | No | SSG officer who asked (FK to users.id) |
| `reason` | text |  | No | Why the unlock is needed |
| `status` | varchar | 255 | No | UnlockRequestStatus: pending, approved, declined |
| `answered_by` | bigint unsigned |  | No | COA member who answered (FK to users.id). May be empty |
| `answered_at` | timestamp |  | No | Time of the answer. May be empty |
| `answer_reason` | text |  | No | COA's reason. May be empty |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `standing_snapshots` Table

A computed standings table of an edition for one view; the latest row per edition and view is current. Owner: Standings. Change rule: Insert-only; standings are never edited, only recomputed. The rehearsal purge removes rows.

Table: The `standing_snapshots` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | The edition (FK to editions.id) |
| `view` | varchar | 255 | No | StandingView: official, projected, released |
| `computed_at` | timestamp |  | No | Time of the computation, UTC |
| `rows` | json |  | No | JSON document with schema_version 1 or 2: per-department totals, medals, ranks and the per-event points breakdown |
| `inputs_hash` | char | 64 | No | SHA-256 of the canonical inputs. A recompute with the same hash writes no new row |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `tie_decisions` Table

A manual order COA recorded for departments that every tie-break rule left tied. Owner: Standings. Change rule: Insert-only; the model refuses every update and delete. The rehearsal purge removes rows.

Table: The `tie_decisions` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | The edition (FK to editions.id) |
| `department_ids` | json |  | No | JSON list of the tied department ids |
| `decided_order` | json |  | No | JSON list of the same ids in the decided order |
| `decided_by` | bigint unsigned |  | No | COA member who decided (FK to users.id) |
| `reason` | text |  | No | Reason for the decision |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `published_snapshots` Table

Each version of the public standings document, written by the release command or by a department or category republish (D52). Owner: PublicRanking. Change rule: Insert-only; the model refuses every update and delete. Only the local demo purge removes rows (D50).

Table: The `published_snapshots` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | The edition (FK to editions.id) |
| `version` | int unsigned |  | No | Previous maximum plus one, read under a row lock |
| `payload` | json |  | No | The public standings document, also written to storage/app/board/standings.json after commit |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `notification_log` Table

One row per notification target and channel attempt, sent, failed or skipped. Owner: Notifications. Change rule: Insert-only; the model refuses every update and delete. The rehearsal reset deletes the rows of its edition.

Table: The `notification_log` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | Edition of the message. Null for JPG health alerts (FK to editions.id). May be empty |
| `notification_type` | varchar | 255 | No | NotificationType, for example result.approved or health.alert (17 values) |
| `channel` | varchar | 255 | No | NotificationChannel: database and reverb are used; web_push, telegram, messenger and email are planned |
| `recipient_type` | varchar | 255 | No | user, judge, or a role channel role.ssg, role.coa, role.tvp, role.jpg |
| `recipient_id` | bigint unsigned |  | No | User id, judge assignment id, or edition id for a role channel. Null for role.jpg. May be empty |
| `subject_id` | bigint unsigned |  | No | Id of the record the message is about, for example the result version. May be empty |
| `status` | varchar | 255 | No | DeliveryStatus: sent, failed, skipped |
| `attempts` | smallint unsigned |  | No | Queue attempt number that wrote the row, default 1 |
| `error` | text |  | No | Exception class and message with links replaced, cut at 500 characters, or the skip reason. Never a message body or secret. May be empty |
| `created_at` | timestamp |  | No | Insert time in UTC, from the Action's clock or the database default |

### `notifications` Table

Laravel's database notifications that the Filament bell in each panel reads. Owner: Notifications. Change rule: No; read_at is set when a user reads a notification.

Table: The `notifications` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | char | 36 | No | UUID primary key (PK) |
| `type` | varchar | 255 | No | Notification class name |
| `notifiable_type` | varchar | 255 | No | Morph type of the recipient, a user |
| `notifiable_id` | bigint unsigned |  | No | Id of the recipient |
| `data` | text |  | No | JSON text of the message |
| `read_at` | timestamp |  | No | Time the user read it. May be empty |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `audit_log` Table

The append-only trail of every state change and every denied privileged attempt, written in the same transaction as the change. Owner: Audit. Change rule: Insert-only; the model refuses every update and delete, and no code path changes a row (AUD-02). The rehearsal and demo purges keep it.

Table: The `audit_log` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | Edition the action belongs to. Null before an edition is resolved (FK to editions.id). May be empty |
| `occurred_at` | timestamp |  | No | Server time of the action, UTC. Used instead of created_at |
| `actor_type` | varchar | 255 | No | Who acted. ActorKind: user, judge, system |
| `actor_id` | bigint unsigned |  | No | Id of the user or judge. Null for system. May be empty |
| `action` | varchar | 255 | No | AuditAction, a dotted name such as result.approved, auth.denied or release.run (52 values on 2026-11-05) |
| `subject_type` | varchar | 255 | No | AuditSubject: user, judge, judge_assignment, judging_setup, edition, event, event_session, points_table, round, result_version, result_entry, forfeit_report, setting, department, category, venue, standing, release, backup, failed_job. May be empty |
| `subject_id` | bigint unsigned |  | No | Id of the subject record. May be empty |
| `before` | json |  | No | Changed fields before the action, as JSON. Never a secret. May be empty |
| `after` | json |  | No | Changed fields after the action, as JSON. Never a secret. May be empty |
| `reason` | text |  | No | Reason given by the actor. Required for reject, correct, reopen, discard, unlock, disqualify and photo waiver. May be empty |
| `ip` | varchar | 45 | No | Client IP address of a staff or token request, up to 45 characters. May be empty |
| `user_agent` | varchar | 512 | No | Client user agent of a staff or token request, cut at 512 characters. May be empty |

### `settings` Table

Thresholds, feature flags and texts that JPG and SSG change at run time, global or per edition. Owner: Settings. Change rule: No; each change is audited as settings.updated.

Table: The `settings` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `edition_id` | bigint unsigned |  | No | Edition the value applies to. Null for a global value (FK to editions.id). May be empty |
| `edition_scope` | bigint unsigned |  | No | Stored generated coalesce(edition_id, 0), so global keys stay unique. May be empty |
| `key` | varchar | 255 | No | SettingKey, for example verification.claim_minutes or privacy.notice (14 keys) |
| `value` | json |  | No | The value as JSON. Defaults live in code |
| `created_at` | timestamp |  | No | Set by Laravel. May be empty |
| `updated_at` | timestamp |  | No | Set by Laravel. May be empty |

### `cache` Table

Laravel's database cache store (CACHE_STORE=database). Owner: Framework. Change rule: No; Laravel writes and expires entries.

Table: The `cache` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `key` | varchar | 255 | No | Cache key, primary key (PK) |
| `value` | mediumtext |  | No | Serialised cached value |
| `expiration` | bigint |  | No | Unix time when the entry expires |

### `cache_locks` Table

Atomic locks of the database cache store, used for example by the Idempotency-Key middleware and by withoutOverlapping schedules. Owner: Framework. Change rule: No; locks are taken and released.

Table: The `cache_locks` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `key` | varchar | 255 | No | Lock name, primary key (PK) |
| `owner` | varchar | 255 | No | Random owner token of the process holding the lock |
| `expiration` | bigint |  | No | Unix time when the lock lapses |

### `failed_jobs` Table

Queue jobs that failed after their last attempt. Health counts them and JPG can retry one. Owner: Framework. Change rule: No; Laravel inserts, and a retry removes the row.

Table: The `failed_jobs` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `uuid` | varchar | 255 | No | Job UUID, unique (Unique) |
| `connection` | varchar | 255 | No | Queue connection name |
| `queue` | varchar | 255 | No | Queue name |
| `payload` | longtext |  | No | Serialised job |
| `exception` | longtext |  | No | Exception text of the last failure |
| `failed_at` | timestamp |  | No | Time of the failure, set by the database |

### `job_batches` Table

Laravel's table for batched queue jobs. Owner: Framework. Change rule: No; Laravel updates counters.

Table: The `job_batches` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | varchar | 255 | No | Batch id (PK) |
| `name` | varchar | 255 | No | Batch name |
| `total_jobs` | int |  | No | Number of jobs in the batch |
| `pending_jobs` | int |  | No | Jobs still waiting |
| `failed_jobs` | int |  | No | Jobs that failed |
| `failed_job_ids` | longtext |  | No | Ids of the failed jobs |
| `options` | mediumtext |  | No | Serialised batch options. May be empty |
| `cancelled_at` | int |  | No | Unix time of cancellation. May be empty |
| `created_at` | int |  | No | Unix time of creation |
| `finished_at` | int |  | No | Unix time the batch finished. May be empty |

### `jobs` Table

Laravel's database queue (QUEUE_CONNECTION=database): notifications, broadcasts and backup jobs wait here. Owner: Framework. Change rule: No; workers reserve and delete jobs.

Table: The `jobs` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | bigint unsigned |  | Yes | Row id (PK) |
| `queue` | varchar | 255 | No | Queue name |
| `payload` | longtext |  | No | Serialised job |
| `attempts` | smallint unsigned |  | No | Attempts so far |
| `reserved_at` | int unsigned |  | No | Unix time a worker reserved the job. May be empty |
| `available_at` | int unsigned |  | No | Unix time the job may run |
| `created_at` | int unsigned |  | No | Unix time the job was queued |

### `migrations` Table

Laravel's record of which migrations ran, in which batch. Owner: Framework. Change rule: Written only by the migrator.

Table: The `migrations` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | int unsigned |  | Yes | Row id (PK) |
| `migration` | varchar | 255 | No | Migration file name |
| `batch` | int |  | No | Batch number of the run that applied it |

### `password_reset_tokens` Table

Laravel starter table for emailed password reset links. SEMS has no self-service reset, so nothing writes it. Owner: Framework. Change rule: Not used.

Table: The `password_reset_tokens` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `email` | varchar | 255 | No | Email address, primary key (PK) |
| `token` | varchar | 255 | No | Hashed reset token |
| `created_at` | timestamp |  | No | Time the token was created. May be empty |

### `sessions` Table

Laravel's database session store for the four staff panels (SESSION_DRIVER=database). Owner: Framework. Change rule: No; Laravel writes and expires sessions.

Table: The `sessions` table {widths=24,14,9,11,42}
| Field Name | Data Type | Size | Auto Increment | Description |
|---|---|---|---|---|
| `id` | varchar | 255 | No | Session id (PK) |
| `user_id` | bigint unsigned |  | No | Signed-in user, null for a guest. May be empty |
| `ip_address` | varchar | 45 | No | Client IP address. May be empty |
| `user_agent` | text |  | No | Client user agent. May be empty |
| `payload` | longtext |  | No | Serialised session data |
| `last_activity` | int |  | No | Unix time of the last request |

