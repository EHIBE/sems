# 27 Open items and assumptions

| Field | Value |
|---|---|
| Topic | Everything that is not decided, with a default, an owner and a date, plus the assumptions the docs rely on |
| Answers | What is still unknown. What default the docs use meanwhile. Who must answer and by when. Which unknowns of the original brief map to which item |
| Owns IDs | `OI-01` to `OI-64`, assumptions `A1` to `A10` |
| Related | [26-decisions.md](26-decisions.md), [21-delivery-plan.md](21-delivery-plan.md) |
| Status | OI-01 to OI-49 moved from the PRD with corrections. OI-50 to OI-64 added in TB-2, 2026-10-09 |

Priority: **P1** blocks build or go-live. **P2** is needed before the freeze. **P3** can wait. Status is Open unless stated. An open item is never closed by guessing. It is closed by an answer from its owner, which then becomes a decision in [26-decisions.md](26-decisions.md).

## Register

| ID | Item | Default used in these docs | Owner | Needed by | P | Status |
|---|---|---|---|---|---|---|
| OI-01 | How judge scores combine into a final rank per event (average, trimmed mean, rank sum) | Engine supports all three, SSG picks per event | SSG | Nov 10 | P1 | Open |
| OI-02 | Multi-stage contests such as Hiyas, and rubric weights per event | Per-event configuration, no default weights | SSG | Nov 10 | P1 | Open |
| OI-03 | League points for round-robin (win, draw, loss) | 3, 1, 0 (ASSUMED) | SSG | Nov 10 | P2 | Open |
| OI-04 | Head-to-head and rubric tie-break defaults | Rule list empty until SSG sets it | SSG | Nov 10 | P2 | Open |
| OI-05 | Tie policy for points (average, share_higher, share_lower) | `average` (ASSUMED) | SSG | Nov 10 | P1 | Open |
| OI-06 | Forfeit ranking (contiguous or leaving gaps) | Contiguous (ASSUMED) | SSG, COA | Nov 10 | P1 | Open |
| OI-07 | Per-event points tables | None defined. SSG enters them | SSG | Nov 17 | P1 | Open |
| OI-08 | Number of scoreable events and gender splits (individual or team, men or women categories) | Count in the reference data is an upper bound | SSG | Oct 25 | P2 | Open |
| OI-09 | Does JPG or any role need a read-only audit view for department representatives | No | SSG | Nov 10 | P3 | Open |
| OI-10 | Export formats beyond PDF and Excel | PDF and Excel only | SSG | R2 | P3 | Open |
| OI-11 | Should departments have a logged-in representative role | No, departments are data only | SSG | Nov 10 | P3 | Open |
| OI-12 | Messenger or Telegram for group posts | Telegram. Messenger is stretch with no commitment | SSG, TVP | Nov 1 | P2 | Open |
| OI-13 | Volunteer to event assignment model (per venue, per event or per day) | Per event, with floaters | SSG | Nov 10 | P2 | Open |
| OI-14 | Volunteer edit window after submit | 10 minutes (ASSUMED) | COA | Nov 10 | P2 | Open |
| OI-15 | Does the public page show placement names or departments only | Departments only | SSG | Nov 10 | P2 | Open |
| OI-16 | Standings visibility for SSG, TVP, JPG, COA | All four see projected, labeled standings (ASSUMED, resolves a contradiction between the information file and the interview) | SSG, COA | Nov 1 | P1 | Open |
| OI-17 | Is a score-sheet photo mandatory per result | Optional | COA | Nov 10 | P2 | Open |
| OI-18 | Language of public page (English only or bilingual) | English | TVP | Nov 17 | P3 | Open |
| OI-19 | Accessibility requirements beyond WCAG 2.2 AA targets | AA target | JPG | Nov 17 | P3 | Open |
| OI-20 | Does COA see judge handles next to scores | Yes, with a setting to mask | COA | Nov 10 | P2 | Open |
| OI-21 | COA quorum (one member or two) for approval | One member | COA | Nov 10 | P2 | Open |
| OI-22 | Filipino labels in the UI | Not planned | SSG | R2 | P3 | Open |
| OI-23 | Official department color values | Proposal in [UX and UI](16-ux-and-ui.md) | SSG, TVP | Nov 10 | P3 | Open |
| OI-24 | Archive policy for closed editions | Read-only archive | SSG | Dec | P3 | Open |
| OI-25 | Retention period for audit rows and score-sheet photos | Until the edition is archived (period not set) | DPO, SSG | Nov 17 | P2 | Open |
| OI-26 | Domain name for the system | Example subdomain only | NDDU IT | Oct 25 | P2 | Open |
| OI-27 | SSG request to unlock a judge's scores | Request record, COA acts | COA | Nov 10 | P2 | Open |
| OI-28 | Late-result policy after the daily lock | COA may reopen with reason | COA | Nov 10 | P2 | Open |
| OI-29 | Venue clash and rescheduling workflow | Out of scope. Schedule is edited by SSG | SSG | R2 | P3 | Open |
| OI-30 | Sponsor or partner display on the public page | None | TVP | R2 | P3 | Open |
| OI-31 | Email provider for staff mail | Not chosen. Email is last in channel order | JPG | Nov 17 | P3 | Open |
| OI-32 | Shared team accounts versus individual accounts for volunteers | Individual | SSG | Nov 10 | P2 | Open |
| OI-33 | Single sign-on with a university account | Not planned | NDDU IT | R2 | P3 | Open |
| OI-34 | Feedback channel during the event | Telegram group | SSG | Nov 27 | P3 | Open |
| OI-35 | University server specifications | Unknown. [infrastructure and deployment](19-infrastructure-and-deployment.md) minimum applies | NDDU IT | Oct 14 | P1 | Open |
| OI-36 | PHP version and process permissions on the host | PHP 8.4 or 8.5 with long-lived processes | NDDU IT | Oct 14 | P1 | Open |
| OI-37 | Expected attendance and public viewers | 1,500 peak (ASSUMED) | SSG | Nov 1 | P2 | Open |
| OI-38 | DPO review of privacy notice and processors | Draft in [privacy](18-privacy.md) | NDDU DPO | Nov 17 | P1 | Open |
| OI-39 | Are participant photos allowed, and may score-sheet photos (which can show names and signatures) be stored | Participant photos are not collected. Score-sheet photos are stored (MVP). The DPO confirms | DPO, SSG | Nov 17 | P2 | Open |
| OI-40 | Are participant rosters supplied by SSG | No rosters. Entries are by department | SSG | Nov 1 | P2 | Open |
| OI-41 | Security defaults (PIN lockout 5, password length 12) | As stated. Two-factor applies to `jpg_admin`, `ssg_officer`, `coa_member` at R2 (D34) | COA, JPG | Nov 10 | P2 | Open |
| OI-42 | Backup RPO and RTO targets | 15 and 30 minutes on event days | JPG, SSG | Nov 17 | P2 | Open |
| OI-43 | Actual event dates. The information file says Dec 12 to 19 and notes it is not final | Dec 12 to 19, schedule logic tolerates changes | SSG | Oct 14 | P1 | Open |
| OI-44 | Builder capacity and team size | About 160 hours solo to Nov 27 (ASSUMED) | JPG | Oct 14 | P1 | Open |
| OI-45 | Duplicate of OI-15. Closed as a duplicate, the ID is kept for traceability | See OI-15 | SSG | Nov 10 | P2 | Closed (duplicate) |
| OI-46 | Whether non-competitive items (masses, services, ceremonies, parade, awarding) are scored | Not scored, may appear on the schedule with `is_scored = false` | SSG | Oct 25 | P2 | Open |
| OI-47 | Whether partner-club events such as Likas Teatro Play are scored | Not scored until SSG confirms | SSG | Oct 25 | P2 | Open |
| OI-48 | Who owns and maintains the system after the event | JPG, with a handover ([training and handover](24-training-and-handover.md)) | JPG, SSG | Dec | P2 | Open |
| OI-49 | Final 2026 event list | Last year's two schedules are reference data, events are fully data-driven | SSG | Oct 25 | P1 | Open |
| OI-50 | Which events derive their final ranking from rounds, and by which rule (`last_round_only`, `sum_of_round_scores`, `weighted_rounds`). The PRD cited OI-29, which is the venue-clash item, so this item did not exist | The final ranking is entered directly. Rounds are informational | SSG | Nov 10 | P2 | Open |
| OI-51 | Logo usage permission for the NDDU seal and each organisation logo, and the official brand assets | Each organisation logo appears only in its own panel. The NDDU seal appears on the public page and the PWAs | SSG, TVP, NDDU | Nov 17 | P3 | Open |
| OI-52 | End times, venues and times missing from the source schedules (FLORA lists only a start time per event. FLORA Likas Teatro Day 4 has no time. SIDHI Likas Teatro has no venue) | `ends_at` and `venue_id` are nullable (D33). SSG supplies them in the 2026 schedule | SSG | Oct 25 | P2 | Open |
| OI-53 | Where cross-feature tests live (architecture rules, the access-matrix dataset, browser tests) | Root `tests/`. Feature tests stay in `app/Features/<Feature>/Tests` | JPG | Oct 18 | P3 | Open |
| OI-54 | Duplicate event names: FR-EVT-018 says warn, the data model has a unique (`edition_id`, `name`) | The unique constraint wins. SSG disambiguates names, for example "Basketball (Men)" | SSG | Oct 25 | P3 | Open |
| OI-55 | Where evidence photos are stored for forfeit reports and for a COA paper-tally entry (FR-JDG-016). `attachments` is keyed to result versions only | Forfeit photos use `attachments.forfeit_report_id`. The paper-tally photo is decided when judging is built | JPG, COA | Nov 1 | P2 | Open |
| OI-56 | How roles are stored: a `users.role` column or `spatie/laravel-permission` tables (two sources of truth) | The `users.role` column. If the package is approved it becomes the source and the column is dropped | JPG | Oct 18 | P2 | Open |
| OI-57 | Rounding rule for `average` tie points and for displayed judging totals. `decimal(6,1)` cannot hold thirds and the "points conserved under ties" invariant fails for three-way ties | Round half up to one decimal. The invariant is exact only when the mean is a multiple of 0.1 | SSG, COA | Nov 10 | P1 | Open |
| OI-58 | What "round opens" means for judging (first score saved, or an explicit SSG action). The [judging rules](10-judging-rules.md) allow removing a judge or adding an entry only before it | Undefined. COA enters a missing judge's scores from the paper tally (FR-JDG-016) | SSG, COA | Nov 10 | P2 | Open |
| OI-59 | NFR-OFF-001 (200 items with 3 photos) cannot fit NFR-OFF-002 (50 MB iOS planning figure, about 41 items) | Plan for the lower figure on iOS. Spike S3 measures real devices | JPG | Oct 18 | P2 | Open |
| OI-60 | Which panels `jpg_admin` may enter. The matrix gives JPG read and support access on many resources | The JPG panel only, with support and read screens inside it | JPG, SSG | Nov 1 | P3 | Open |
| OI-61 | Whether the PWA wipes its outbox and caches on sign-out or when the edition closes | Items stay until synced. No wipe beyond sync | JPG, DPO | Nov 17 | P3 | Open |
| OI-62 | How "percent of MVP-1 to MVP-8 complete" is measured at the Nov 20 checkpoint | Completed estimate hours over 284 h, counting a module only when it meets the definition of done | JPG | Nov 13 | P2 | Open |
| OI-63 | Who may read the audit log. The PRD access matrix gave SSG read access while FR-AUD-004 and the screen inventory give the viewer to COA and JPG only | COA and JPG only (FR-AUD-004). The matrix row now shows SSG as none | SSG, COA | Nov 10 | P3 | Open |
| OI-64 | The phase plan disagrees with its own checkpoint: the Nov 20 exit expects the core loop end to end while the volunteer PWA starts on Nov 16, the judge PWA, notifications and the TVP, SSG and JPG panels have no phase row, and OI-05, OI-06 and OI-57 are due Nov 10 after the PH-1 exit on Nov 1 that expects the golden examples | The Nov 20 decision uses the ladder percentage only (D30). Engines are built on the assumed defaults in PH-1 and re-run when the open items close. The plan is re-baselined once the team size is known (OI-44) | JPG | Oct 14 | P2 | Open |

## Traceability from the unknowns of the original brief

The unknowns U1 to U12 were flagged in the source prompt (`docs/reference/trackbase-uss-prd-prompt.md`, section 8).

| U | Open item |
|---|---|
| U1 Judging guidelines | OI-01 |
| U2 Hiyas structure | OI-02 |
| U3 Point values | OI-07 |
| U4 Final event list | OI-49 and OI-08 |
| U5 Event dates | OI-43 |
| U6 Team size and deadline | OI-44 and [21-delivery-plan.md](21-delivery-plan.md) |
| U7 Server specs | OI-35 and [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| U8 Non-competitive items scored | OI-46 |
| U9 Partner-club events scored | OI-47 |
| U10 Messenger or Telegram | OI-12 |
| U11 Data privacy | [18-privacy.md](18-privacy.md) and OI-38 |
| U12 Ownership after the event | OI-48 |

## Interview status

| Round | Topic | Status |
|---|---|---|
| 1 | Panels, notifications, offline, hosting, departments | Answered |
| 2 | Verification, public delay, visibility, formats | Answered |
| 3 | Points, tie-breaks, judging, PINs, branding | Answered, judging formula open |
| 4 | Timeline | Answered with "not sure" |
| Remaining | Most of the 40 questions in section 14 of the source prompt, such as event counts, gender splits, rosters, venues, attendance, accessibility | Not asked. Each has a default and an open item above |
| TB-2 clarification | Documentation layout, data-model and planning conflicts, judge login, session end times, two-factor scope, PWA route calls, "round opens" | Answered 2026-10-09, recorded as D26 to D36 and OI-50 to OI-64 |

## Assumptions

| # | Assumption | Impact if wrong |
|---|---|---|
| A1 | Tie policy `average` | Standings change in tied events |
| A2 | Forfeit gives contiguous ranks (`close_gap`) | Points for lower places change |
| A3 | Volunteer edit window of 10 minutes | Policy only |
| A4 | Four roles see projected standings | Visibility rule change |
| A5 | Public peak of 1,500 viewers | Server sizing and bandwidth |
| A6 | Builder capacity of about 160 hours to Nov 27 | Scope and the fallback ladder |
| A7 | The event runs Dec 12 to Dec 19 | Schedule and buffer |
| A8 | The host runs PHP 8.4 or newer | Fallback VPS |
| A9 | Cross-feature tests live in root `tests/` (OI-53) | Test layout |
| A10 | The ladder measure is completed hours over 284 h (OI-62) | The Nov 20 decision |
