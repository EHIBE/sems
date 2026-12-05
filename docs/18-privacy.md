# 18 Privacy and compliance

| Field | Value |
|---|---|
| Topic | Which personal data the system holds, why, for how long, who processes it, and what to do after a breach |
| Answers | What law applies. Which columns and files are personal data. What the public page may show. Who the processors are. What the breach clock is |
| Owns IDs | Rules `PRV-01` to `PRV-08` |
| Related | [07-data-model.md](07-data-model.md), [17-security.md](17-security.md), [14-public-ranking.md](14-public-ranking.md), [27-open-items.md](27-open-items.md) |
| Status | SEMS-82 (2026-12-05): push endpoints are personal data, deleted on unsubscribe, sign-out or with the account (D247); help tickets hold the requester name (D242). Draft for the DPO review (OI-38). PRV-02, PRV-06 and the inventory updated on 2026-11-29 for award winner names (SEMS-69, D143). Checked against the code 2026-11-01, and the data inventory again on 2026-11-06 (SEMS-20). PRV-02 and the inventory updated on 2026-11-12 for the public schedule (SEMS-45, D64). The free-text row updated on 2026-11-15 for deductions (SEMS-51), and on 2026-11-18 for additions (SEMS-52). The View as section updated 2026-11-22 in SEMS-57 (D109, D112, D113). Telegram added 2026-11-25 in SEMS-60 (D117). Judge full names on the score sheet and the COA tooltip, and scores in Telegram result alerts, updated 2026-12-04 in SEMS-81 (D218, D219, D220, D222). Publication staff names added to the inventory 2026-12-04 in SEMS-81 (D224, D227). History in [30-change-log.md](30-change-log.md) sections L and AX |

This section is engineering guidance, not legal advice. NDDU's data protection officer or legal office decides (OI-38).

## Applicable law

| Item | Finding | Source |
|---|---|---|
| Statute | Republic Act 10173, Data Privacy Act of 2012 | Official Gazette, NPC site |
| Regulator | National Privacy Commission (NPC) | privacy.gov.ph |
| Breach notification | Notify the NPC and affected people within 72 hours of knowledge of a breach involving sensitive or likely harmful personal data (NPC Circular 16-03 as found in research, verify the current circular with the DPO) | PRD research, 2026-10-07 |
| Penalties | Criminal and civil liability exists in the Act. Details are for the DPO | PRD research, 2026-10-07 |

## Rules

| ID | Rule |
|---|---|
| PRV-01 | Collect only what a feature needs. No birth dates, addresses or contact numbers for participants. No grades, health or government ID numbers |
| PRV-02 | The public pages show department standings and, since SEMS-45 (D64), the event schedule (`/schedule`: date, time, event, category, venue and the entered teams). No personal data, no judge identities, no volunteer names, no photos (FR-PUB-012). `participant_names` stays hidden on both pages (PUB-09). Placements stay department codes (OI-15). Since SEMS-69 (D143) one personal item is public by design: the typed name of an award winner, with the award, the event and the team, once the final deliberation is finalized and only from the next published snapshot (D145). SSG gets each winner's consent off-system before COA types the name. Since SEMS-56 the standings curtain adds only the tabulator's headline, message and reveal time to the public document, and never who hid or revealed it (PUB-10). Since SEMS-80 the public document may add category views (category name and colour, team codes, points, ranks; no personal data, D212), and the TV Coming up slide shows the event, label, time and venue of public schedule sessions only (D214). SSG's scoped audit log never shows an IP address or user agent (D210) |
| PRV-03 | Participant rosters are not collected unless SSG supplies them (OI-40). `event_entries.participant_names` exists but stays empty by default |
| PRV-04 | Participant photos (faces) are not collected. Score-sheet photos are collected because they are the audit evidence (FR-VOL-006, FR-VER-004). Since SEMS-72 SSG deduction evidence photos may show people at the infraction; they stay staff-only (D171) |
| PRV-05 | Judge PINs and passwords are hashed. Secrets, tokens and PINs are never logged ([17-security.md](17-security.md)) |
| PRV-06 | A privacy notice is shown on the staff login page, on first login of a volunteer and a judge (FR-SET-007), and in the public page footer. SSG edits the text. As built the staff login and both PWAs show the SSG text, and the public footer shows a fixed statement (no cookies, no personal data) instead (OI-93). Since SEMS-69 the fixed footer and the public FAQ say the pages show team standings, award winners and the event schedule only. SSG's privacy notice must say that award winner names are published (D143, OI-241) |
| PRV-07 | Access and correction requests are processed by JPG through SSG. COA corrections follow [11-verification-and-audit.md](11-verification-and-audit.md) |
| PRV-08 | Rehearsal editions use fake accounts and fake data. They never contain real personal data |
| PRV-09 | TV slides hold no personal data: the `slides` prop carries only the kind, the image URL, the alt text and the duration, never a user, an id or a path (PUB-12). Organizer graphics must not show photos of people (D130). SSG checks an image before turning it on |

## Data inventory

| Data | Where it lives | Subject | Purpose | Sensitivity | Retention (proposed) |
|---|---|---|---|---|---|
| Staff and volunteer name, username, email, role | `users` | Staff and volunteers | Login, audit, assignment | Personal | Until the edition is archived plus the period set by OI-25 |
| Judge name, handle, affiliation, PIN hash | `judges`, `judge_assignments` | Judges | Scoring access. Since SEMS-81 the full name shows only as a tooltip on the handle in the COA judge scores slide-over (D220), and the full name and affiliation print on the score sheet signature lines (D222). Every other staff screen shows the handle | Personal | Same |
| Publication staff name and role | `publication_staff` (SEMS-81, D224), one list per edition. Assignments in `coverage_assignments` show who covers which round. No contact handle, phone or email is kept | TVP writers and photojournalists | Coverage planning | Personal | Kept with the edition. A staff member is deactivated, never deleted, so the name stays on past coverage and in the `publication_staff.*` and `coverage.*` audit rows. Read by `publication` (writes) and `admin` (the staff list, read only). SSG, COA, volunteers, judges and the public never see it (D227) |
| Participant name, department, category | `event_entries.participant_names` (empty by default). Never sent to the public pages, including the schedule | Participants | Results and standings | Personal | Same |
| Award winner names | `award_winners.winner_names` (SEMS-69, D147), none, one or several names typed by COA in the final deliberation, with the team. Public on the standings page, the TV slide and both standings feeds once the deliberation is finalized (D143, D145). A removed winner keeps the name staff-only on its row and on the `award.winner_assigned` and `award.winner_removed` audit rows | Award winners | Recognition of an award | Personal, public by design | Same as results. The rehearsal reset and the demo purge delete it |
| Scores and results | `result_versions`, `result_entries`, `judge_scores` | Departments, judges | Official record | Mostly not personal. Judge scores are tied to a judge handle | Permanent for official results, per SSG policy (OI-25) |
| Score-sheet photos | `attachments`, private disk | Referees, volunteers, venue heads, and any participant named on the sheet | Audit evidence | Personal (handwriting, signatures, possible names) | Until the edition is archived, then deleted by a scheduled command (OI-25). The command is not built |
| Deduction reports and evidence photos | `deduction_reports` (guideline article, note, infraction time, filer, reviewer, review reason) and `deduction_report_photos` with files under `deductions/evidence/{edition}` on the private `local` disk (SEMS-72, D167, D171) | Teams and the people visible in a photo, SSG and COA officers | Evidence for a guideline deduction | Personal (faces or names in a photo, officer names). Photos are re-encoded, so location and other EXIF data are dropped. Staff only: never public, never in a snapshot or a Telegram message | Same as results. The rehearsal reset and the demo purge delete reports, photo rows and files |
| Audit log, session and token metadata | `audit_log`, `sessions`, `personal_access_tokens` | Staff, volunteers, judges | Accountability, security | Personal (IP address, user agent). As built a failed volunteer or judge sign-in also stores the typed username or handle, cut to 64 characters, in `audit_log.after`, so a password typed into the username field is kept there (OI-135) | Same as results. Expired token rows stay, because `sanctum:prune-expired` is not scheduled (OI-140) |
| Notification log, push subscriptions | `notification_log`, `push_subscriptions` (since SEMS-82, D247: the browser push endpoint and its keys per volunteer) | Staff | Notifications | Personal | Deleted when the user opts out or the edition closes. As built `notification_log` is purged only by the rehearsal reset ([13-notifications.md](13-notifications.md)) A push subscription is deleted on unsubscribe, sign-out, a 404 or 410 from the push service, or with the account (cascade). Help tickets keep the requester name and message (D242). |
| Device-held copies | Outbox and caches in the PWA (IndexedDB) | Volunteers, judges | Offline work | Personal on the device. As built the session in `meta` holds the token, owner and expiry and also the volunteer's name and username (or the judge's handle, name, event and assignment) | As built a sent outbox item keeps its row, payload and the server's answer for 7 days (`sentRetentionMs` of the sync engine) and is then pruned, and its photo blob is deleted as soon as it is sent. Cached events and results, the privacy acknowledgement, sent items inside their 7 days and any unsent items stay on the phone after sign-out, which removes only the session and the active-owner pointer. Wipe on sign-out or edition close is OI-61 |
| Free-text remarks and reasons | `result_versions.remarks`, `forfeit_reports.reason`, `verification_decisions.reason`, `unlock_requests.reason` and `answer_reason`, `judge_round_locks.unlock_reason`, `tie_decisions.reason`, `deductions.reason` and `removal_reason`, `deliberations.finalize_note` (SEMS-51), `additions.title`, `note` and `removal_reason` (SEMS-52), `awards.title` and `award_winners.removal_reason` (SEMS-69) | Whoever the writer names (volunteers, COA, SSG; possibly participants or judges) | Context for a result, a forfeit, a decision, a deduction or an addition | Personal if the writer types a name or other personal detail. No guidance says what may be typed (OI-137). Deduction reasons and the finalize note show in the tabulator panel and on their audit rows, and never reach the public page, which shows only adjusted totals (D85). Addition titles, notes and removal reasons show only in the tabulator panel, its export and their audit rows, and never reach the public page, which shows only totals (D89) | Same as results. Append-only where the row is (D26). Deductions are only soft-removed, and both tables are deleted with the edition's standings on a rehearsal reset. Additions are soft-removed the same way and deleted with them (D96) |
| In-app notifications | `notifications` (Laravel database notifications: type, recipient, payload, read time) | Staff, volunteers, judges | Notifications | Personal (who was told what and when) | Not set. Nothing prunes the table |
| Idempotency replay store | `idempotency_keys.response_body` | Volunteers | Replaying the stored answer to a repeated create | Personal (the stored API answer for that volunteer's result, forfeit report or photo) | 7 days (`EnforceIdempotency::RETENTION_DAYS`). Deleted daily by `sems:idempotency:prune`, and an expired key is also deleted when the same key is sent again |
| Password reset tokens | `password_reset_tokens` (framework starter table) | Staff | None: SEMS has no self-service password reset, and nothing writes the table | Personal if used (email) | Empty as built |

The Telegram group chat id is configuration and is not personal data. Since SEMS-60 it is a setting value (`telegram.chat.<role>` in `settings`), one per staff role group, never a person's id (D117). OI-39 asked whether "score-sheet or participant photos" are allowed. These docs read it as two cases: participant photos are not collected (PRV-04), and score-sheet photos are part of the MVP and may show names and signatures. The DPO confirms.

## Telegram (SEMS-60)

SEMS-60 adds no table and stores no personal data (D117). The bot keeps no Telegram user, name or message: only the group chat ids as settings, each handled `update_id` in the cache for 24 hours, and the `notification_log` rows with `recipient_type` `telegram.<role>` and no person. A refused webhook call logs the caller's IP. Telegram receives the one-line alert summaries (event, category and edition names, the status and a deep link to the panel) and the public data a command shows. Since SEMS-81 a submitted, approved or corrected result alert also carries the team codes, scores, periods and places (D219), and the copy summary carries the same (D218); neither names a volunteer or a judge. One summary names a person: the tabulator group gets the `result.under_review` alert with the name of the tabulator who claimed the result, as the in-app alert does. Whether that is allowed in a Telegram group is OI-213. That makes Telegram a processor of those summaries (OI-38).

## Exports (SEMS-53)

An export carries only the columns the exporting role already sees on the screen. Judges appear by handle where the screen shows handles. The score sheet (SEMS-81, D222) is the one export that prints each judge's full name and affiliation, for the signature lines, and each print writes `report.exported`. The result sheet leaves out the volunteer's name. The audit export (tabulator only) carries the actor name and IP address the audit screen shows. It does not carry the user agent or the before and after values. Export files are not stored: each is written to a temporary file and deleted once sent. Who exported what is kept in the audit log (`report.exported`).

## View as and the wrong-panel page (SEMS-57)

While a super admin views SEMS as another staff account, the banner shows only the target's name and role label and the super admin's own name, escaped (D112). The audit log stores only ids: the real person behind each row goes into `audit_log.impersonator_id`, and the audit viewer and export show `user #1 as user #7` (D109). The wrong-panel page names only the refused panel and the viewer's own role, and shows no data of the refused panel (D113).

## Principles applied

| Principle | Design response |
|---|---|
| Transparency | A short privacy notice on the staff login page, on first login of volunteers and judges, and in the public page footer (PRV-06, OI-93) |
| Legitimate purpose | Data is used for scoring and standings only |
| Proportionality | Participants are stored by name and department only, and by default by department only. The public page shows department standings and, if SSG approves, placement names (OI-15) |
| Minimisation | No birth dates, addresses or contact numbers for participants |
| Security | The controls in [17-security.md](17-security.md) |
| Access and correction | JPG processes requests through SSG (PRV-07) |
| Processors | The university server or VPS provider, and Sentry if enabled. Telegram (built in SEMS-60, used once an admin links a group) receives only the one-line alert summaries and the public data the bot shows. Web push services (not built) would receive only push endpoints. A data-sharing note is needed if a VPS abroad is used (OI-38) |

## Breach response

| Step | Owner | Time |
|---|---|---|
| Detect and contain (revoke tokens, rotate secrets, take the site offline if needed) | JPG | Immediately |
| Assess scope from the audit log and server logs | JPG, COA | Within 24 hours |
| Inform the DPO | SSG | Within 24 hours |
| NPC and data subject notice if required | DPO | Within 72 hours of knowledge |
| Post-incident review | All | Within one week |
