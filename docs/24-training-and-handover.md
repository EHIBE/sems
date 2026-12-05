# 24 Training, maintenance and handover

| Field | Value |
|---|---|
| Topic | How each group is trained, how the system is maintained between events, and how it is handed to the next team |
| Answers | Who is trained on what and how it is proven. When training happens. What happens after the event: archive, retrospective, updates, handover |
| Owns IDs | Rules `OPS-01` to `OPS-06` |
| Related | [21-delivery-plan.md](21-delivery-plan.md), [23-runbook.md](23-runbook.md), [18-privacy.md](18-privacy.md), [27-open-items.md](27-open-items.md) |
| Status | SEMS-82 (2026-12-05): orientation, manuals as Documents, help desk and the video script. Checked 2026-11-01. Training runs in PH-4 on the rehearsal edition. History in [30-change-log.md](30-change-log.md) section L |

## Training plan

Training runs on the Rehearsal edition in Phase 4 (Nov 28 to Dec 5), so every audience practises on fake data with real devices ([21-delivery-plan.md](21-delivery-plan.md)).

| Audience | Format | Length | Content | Proof |
|---|---|---|---|---|
| Volunteers | Hands-on drill on the Rehearsal edition | 20 minutes | Login, find the event, submit, the offline icon, the sync button, the edit window | Each volunteer submits one test result |
| Judges | Short demo | 15 minutes | Handle and PIN, the scoring screen, the blind rule | Each judge scores a sample |
| COA | Walkthrough | 45 minutes | The review queue, approve, reject, correct with a reason, reopen, the audit log | Each member completes the three actions |
| SSG | Walkthrough | 30 minutes | Events, points, tie policy, the public delay, PIN reset | SSG sets one event up from scratch |
| TVP | Walkthrough | 15 minutes | Read-only views and the labels | None set. OPS-02 requires one for every role (OI-130) |
| JPG | Runbook drill | 60 minutes | The incident table, backup restore | One restore and one scheduler recovery |

Materials: a one-page laminated cheat sheet per role, a short screen recording per role (made during the rehearsal), and a FAQ.

### SEMS-82 additions (2026-12-05)

| Item | What |
|---|---|
| Orientation | 2026-12-05, 1:30 to 4:00 p.m.: volunteers first, then COA and SSG, followed by the simulation after the MOA signing (meeting A-10, A-11). Use the rehearsal copy of the real edition (D249) |
| Manuals | Each organization's manual is a PDF uploaded by JPG in the admin panel **Documents** for one panel (D241). SSG uploads event guidelines and schedules for all staff panels. Staff open them in their own **Documents** page |
| Help desk | During the simulation and the event, staff open a ticket with **Need help?** on the **Help desk** page; JPG on duty answers in the admin panel (D242, [23-runbook.md](23-runbook.md)) |
| Video | The workflow video follows [guides/workflow-video-script.md](guides/workflow-video-script.md) (meeting A-01) |
| Phones | Volunteers install the app with the install guide and turn on notices on the Account page (D247, D259) |

## Rules

| ID | Rule |
|---|---|
| OPS-01 | Training uses the Rehearsal edition only. `sems:rehearsal:reset` returns it to a clean scenario between sessions |
| OPS-02 | Nobody works the event who has not completed the proof step for their role |
| OPS-03 | Dependency updates happen monthly in a window outside event periods, with the full test suite run |
| OPS-04 | After the event the edition is archived, secrets are rotated, and the database snapshot is frozen |
| OPS-05 | Retention deletion (photos and audit rows of an archived edition) follows the period set by OI-25. Nothing is deleted before that decision |
| OPS-06 | Ownership after the event is JPG, with a handover, until OI-48 says otherwise |

## After the event

| Step | Detail | When |
|---|---|---|
| Final backup and copy | Final backup, a PDF and an Excel export of the official standings, lock the day's events | Event end |
| After-action notes | The incident lead writes the incidents, the causes and the times | T plus 1 day |
| Rotate secrets | Rotate every secret in `.env` and revoke all tokens | T plus 1 day |
| Archive the edition | Set the edition to `closed` ([23-runbook.md](23-runbook.md)). It stays readable. Keep the official results readable in the panels, and keep the exported PDFs of the final standings and result sheets | T plus 1 day |
| Retrospective | A one-hour session with JPG, SSG, COA and TVP. Inputs: the metrics M1 to M10 in [01-prd.md](01-prd.md), the incident list, COA corrections per 100 results (M9), result changes after release (M10), volunteer and judge feedback. Output: changes for the next edition recorded as open items | Within one week |
| Retention | Photos and audit rows are kept until the retention decision, then deleted by a retention command that is not built yet (OPS-05) | Per OI-25 |

## Maintenance

| Topic | Plan |
|---|---|
| Updates | A monthly Composer and npm update window outside event periods. Run the full test suite ([20-testing.md](20-testing.md)) |
| Version policy | Laravel 13 receives bug fixes to Q3 2027 and security fixes to 2028-03-17. Plan a Laravel 14 upgrade after that. Filament 5 and Livewire 4 follow their own support pages |
| Docs | These docs, the runbook and the training materials live in the repository |
| Dependencies | `composer audit` and `npm audit` on every update and in CI (planned). Dependabot covers GitHub Actions, Composer and npm weekly (TB-10) |

## Handover

A successor JPG team gets:

1. Repository access and the docs map ([README.md](README.md)).
2. A `.env` template with placeholder values and the host notes.
3. A two-hour walkthrough of the architecture, the state machine and the release process.
4. One rehearsal on the Rehearsal edition.

## Next edition

Create a new edition (a new `edition_id`), reseed departments and events, and reuse the configuration. Old editions stay readable and archived ([07-data-model.md](07-data-model.md)).
