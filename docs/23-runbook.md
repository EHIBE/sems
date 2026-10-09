# 23 Event-day runbook

| Field | Value |
|---|---|
| Topic | What each person does before, during and after the event, and what to do when something breaks |
| Answers | Who decides what. What to check at T minus 1 day and T minus 2 hours. What to do for each incident. When to declare a fallback. What the paper kit holds |
| Owns IDs | Incidents `INC-01` to `INC-12`, checks `CHK-01` to `CHK-07` |
| Related | [22-risks-and-contingencies.md](22-risks-and-contingencies.md) (fallback ladder), [20-testing.md](20-testing.md) (the seven hand-checked flows), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [24-training-and-handover.md](24-training-and-handover.md) |
| Status | Rewritten in TB-2, 2026-10-09. Commands named here (`uss:release-due`, `uss:rehearsal:reset`, `uss:audit:verify`) are designed and not built yet. Names and phone numbers are filled in before the event |

## Roles

| Role | Person | Duty |
|---|---|---|
| Incident lead | JPG lead | Decides when to declare a fallback. Owns the technical response |
| COA desk | COA members | Verify and correct results. Decide result disputes |
| SSG liaison | SSG officer | Announcements, schedule changes, changes to the public delay |
| Floaters | Volunteers | Help volunteers with phones and the outbox |
| TVP lead | TVP staff | Posts first, then points followers to the board |

Decision rights: the incident lead alone declares a fallback level. COA alone rules on a result. SSG alone announces. Nobody changes standings by hand outside the system.

## Timeline

| When | Action |
|---|---|
| T minus 1 day | Backup, restore check, scheduler and queue health green, devices charged, tokens checked, printed paper kit packed |
| T minus 2 hours | Smoke test of the seven flows (CHK-01 to CHK-07), Wi-Fi check at each venue |
| Event start | The health page is open on the incident lead's phone |
| During events | COA verifies in order, SSG watches the board, JPG watches health |
| Event end | Final backup, standings export, lock the day's events |
| T plus 1 day | After-action notes, rotate secrets, archive the edition ([24-training-and-handover.md](24-training-and-handover.md)) |

## Smoke test flows

The same seven flows as [20-testing.md](20-testing.md).

| ID | Flow |
|---|---|
| CHK-01 | A volunteer submits offline, reconnects, and the result appears once |
| CHK-02 | COA approves, the release delay passes, and the public page updates |
| CHK-03 | COA corrects a score, and the audit shows before and after |
| CHK-04 | A judge scores two events and cannot see other judges |
| CHK-05 | SSG resets a judge PIN and the old token fails |
| CHK-06 | The scheduler is stopped for 5 minutes, the page does not leak, and it recovers |
| CHK-07 | Restore from backup on staging |

## Incidents

| ID | Incident | First action | Then | Fallback if unresolved |
|---|---|---|---|---|
| INC-01 | The board is not updating | Check the scheduler last-run time on the health card. Run `uss:release-due` by hand | Restart the scheduler, then the queue | Post results manually (the TVP feed is unaffected) |
| INC-02 | A volunteer cannot submit | Check the outbox state on the device and press Sync now | Move to the paper kit. COA enters the result later | FB-3 for that venue |
| INC-03 | A judge is locked out | SSG resets the PIN or unlocks the handle | Issue a new token by logging in again | COA enters the scores from the paper tally |
| INC-04 | A wrong result was published | COA reopens and corrects it | SSG announces the correction. The page shows the **Corrected** tag | None |
| INC-05 | The server is down | Switch to the fallback VPS if prepared | Paper-only if there is no network | FB-3 |
| INC-06 | Data looks suspect | Stop approvals | Restore to the last good backup and replay from the outboxes | FB-2 if the data cannot be trusted |
| INC-07 | PHP-FPM or MySQL is down | The page still serves the cached shell and the last snapshot (D27). Confirm with a browser | Restart PHP-FPM, then MySQL. Volunteers and judges keep queueing in their outboxes and sync when the API returns. Check `failed_jobs` after | FB-3 for COA tabulation if the outage lasts |
| INC-08 | Reverb is down | Panels fall back to database notification polling. Volunteers fall back to status polling every 60 seconds | Restart Reverb through supervisor | None needed for correctness |
| INC-09 | The queue is backed up or jobs are failing | Open the failed jobs list and retry | Check workers under supervisor and disk space | Run the release by hand for INC-01 |
| INC-10 | A phone is lost or a token is leaked | JPG or SSG revokes the token. The next sync fails with 401 | The volunteer signs in on another device. Unsent items stay on the lost phone and are re-entered from the paper sheet | None |
| INC-11 | The disk is nearly full | Rotate logs, remove old backups already copied off the server | Check the photo directory growth | None |
| INC-12 | A security incident is suspected | Revoke tokens, rotate secrets, take the site offline if needed | Follow the breach response in [18-privacy.md](18-privacy.md) | FB-3 |

## Declaring a fallback

1. The incident lead names the level (FB-1, FB-2 or FB-3, see [22-risks-and-contingencies.md](22-risks-and-contingencies.md)) and the time.
2. The COA desk and the SSG liaison are told first. The SSG liaison tells the volunteers and judges.
3. Anything entered on paper during the fallback is entered into the system by the COA desk afterwards, with the audit reason "late entry from paper".
4. The incident lead writes the cause and the times down for the after-action notes.

## Paper kit

Printed score sheets, pens, event lists, the department list, an offline copy of the standings spreadsheet, and the phone numbers for COA, SSG and JPG.

Sample score sheet:

| Field | Content |
|---|---|
| Header | Edition, event, venue, date, session |
| Table | Rank 1 to 5, department, remarks |
| Forfeit box | Department, time, reason |
| Signatures | Volunteer, venue head |
| COA stamp | Received at, verified by |
