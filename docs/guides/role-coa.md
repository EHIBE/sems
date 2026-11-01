# COA guide

For Commission on Audit members, the only people who can verify results.

## What you do

You check every result before it counts. Only COA can approve, correct, reject, lock or reopen a result, and only COA can unlock a judge's round. Every one of these actions is recorded with your name, the time and your reason.

## Getting in

Sign in at `/coa` with the email and password JPG gave you. You change the password the first time. The panel opens on the **Verification queue**.

## The screens

| Menu | Screen | What it is for |
|---|---|---|
| Verification | **Verification queue** | Results waiting for you, oldest first. The age colour turns amber at half the time limit and red at the limit (30 minutes unless JPG changes it) |
| Verification | **Event lifecycle** | Each event's state, and **Lock event** when it is finished |
| Verification | Review (opens from the queue) | The result, the score-sheet photo and the actions |
| Results | **Standings** | Official and projected standings. Record a tie decision, or recompute |
| Events | **Events** | Read only |
| Judging | **Judging progress** | Which judges have locked. Unlock a judge's round, or enter a missing judge's scores from the paper tally |
| Judging | **Unlock requests** | Requests from SSG to unlock a judge. Approve or decline |
| System | **Audit log** | Every change and who made it |
| | **Dashboard** (`/coa/dashboard`) | Queue overview, judged events waiting to be locked, recent decisions |

## Checking a result

1. Open a result from the queue with **Open for review**. It is now reserved for you for about 10 minutes. **Release claim** gives it back.
2. Compare the ranks with the photo of the score sheet.
3. Choose one:
   - **Approve** when it matches. If a photo was promised and has not arrived, approval waits for it, unless you choose **Waive photos**.
   - **Correct and approve** when you need to change ranks or scores. Give a reason of at least 10 characters.
   - **Forfeit or disqualify** an entry, with a reason.
   - **Reject** with a reason of at least 10 characters. The volunteer sees it and sends a new version.
4. An approved result counts at once in the official standings. It reaches the public page after the release delay.

## After approval

| Need | Action |
|---|---|
| The event is finished | **Lock event** on the Event lifecycle page. It needs an approved result for the final ranking and for every round. A judged event's judging round counts as done once its final ranking is approved |
| A mistake is found later | **Reopen**, with a justification of at least 20 characters. Fix it, then approve it again, or **Discard reopen** to keep the old one. The public page shows a **Corrected** tag |
| A judge must change locked scores | Unlock their round on **Judging progress**, with a reason |
| A result arrived on paper | Enter it with the audit reason "late entry from paper" |

Two members may click at the same moment. The second one sees "already handled" and the current state. Nothing is done twice.

## Before the event

A 45-minute walkthrough on the rehearsal edition. To work the event each member must complete the three actions there: approve, reject, and correct with a reason.

Sources: [11-verification-and-audit.md](../11-verification-and-audit.md) (T2 to T11), [15-roles-and-permissions.md](../15-roles-and-permissions.md), [10-judging-rules.md](../10-judging-rules.md), [24-training-and-handover.md](../24-training-and-handover.md), [23-runbook.md](../23-runbook.md), OI-88 (age colours), OI-21 (one member approves).
