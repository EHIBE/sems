# 16 UX and UI

| Field | Value |
|---|---|
| Topic | Screens, navigation, design tokens, wireframes and accessibility for the three surfaces that people touch: panels, PWAs and the public page |
| Answers | Which screens exist and for whom. Which colours, fonts and spacing apply. How team colours stay readable. What the key screens look like. What accessibility is required |
| Owns IDs | Screens `SC-*` (to SC-PUB-05, SC-SSG-30, SC-COA-21, SC-TVP-10, SC-VOL-12, SC-JDG-08, SC-JPG-06 and SC-ALL-05), rules `UX-01` to `UX-06` |
| Decisions | D16, D18, D48, D51, D63, D155, D156, D183, D184, D187, D189, D190, D192 to D199, D201 to D204, D208, D210 to D214, D216, D218, D220 to D222, D224 to D228 in [26-decisions.md](26-decisions.md). Open: OI-23 (official colours), OI-51 (logo permission), OI-89 (logo clear space, minimum size and misuse), OI-90 (empty privacy notice) |
| Related | [14-public-ranking.md](14-public-ranking.md), [02-functional-requirements.md](02-functional-requirements.md), [03-non-functional-requirements.md](03-non-functional-requirements.md), [../DESIGN.md](../DESIGN.md) (design system record), [../PRODUCT.md](../PRODUCT.md) (product record for design work) |
| Status | SEMS-74 (2026-12-10): public redesign (section "Public redesign (SEMS-74)", D263 to D270). SEMS-82 (2026-12-05): SC-ALL-02 to SC-ALL-05, SC-JPG-06, SC-COA-22, SC-VOL-11, SC-VOL-12 and SC-JDG-08 added, SC-SSG-29 filter removed (section "Additional requirements (SEMS-82)"). The section "The Infield design (SEMS-15)" is the as-built source. The TB-2 token tables are the baseline. Screen inventory checked 2026-11-01, and the overall scoring screens added on 2026-11-02 (SEMS-18). Panel paths, panel code paths, the Branding page and branded labels, logos and accents as of 2026-11-09 (SEMS-33, D55, D58). The PWA laptop layout as of 2026-11-10 (SEMS-35, D60). Volunteer screens in the tabulator panel and the navy volunteer accent as of 2026-11-12 (SEMS-44, D63). The public schedule page (SC-PUB-03) as of 2026-11-12 (SEMS-45, D64). The final deliberation widget and the deduction controls of the consolidation board as of 2026-11-15 (SEMS-51, D79 to D86). The Additions page, the board Additions row and the standings Additions column as of 2026-11-18 (SEMS-52, D87 to D96). The View as action and banner, the wrong panel page and the styled error pages updated 2026-11-22 in SEMS-57 (D111 to D113). The empty responsive pass table added 2026-11-25 in SEMS-58 (OI-209). The round form, the volunteer round cards and match form, and the volunteer View page added 2026-11-28 in SEMS-67 (D133 to D137). The competition format on the event form, the organizer event View page, the Rounds tabs, the bracket pages and the infolist pass added 2026-11-30 in SEMS-70 (D148 to D156). The Day points pages, Today's points, the curtain schedule, the curtain drop and follow link, the resource widgets and the table column and action rule added 2026-12-01 in SEMS-73 (D176 to D182). The segment Judged toggle and Scored by column, Enter scores, the deduction report kind and percent, award places and Best in segments, the Consolidation Place select and the Pageant monitor tiebreaker and Best in sections added 2026-12-02 in SEMS-77 (D183 to D190); not yet checked by hand (OI-279). The event form match settings, the volunteer period fields and score lines, the COA and TVP score lines and Settle league tie added 2026-12-03 in SEMS-78 (D192 to D199); not yet checked by hand (OI-282). The judge sheet, entry and review out of the weight, the judging setup form wording and spacing, the PWA shell width, the deduction report target and the ranking modal for every team added 2026-12-03 in SEMS-79 (D201 to D204, D208); not yet checked by hand (OI-287). The SSG dashboard, monitor and standings limited to official results, the copy summary on phones, the judge scores slide-over, the crown table scroll and the score sheet added 2026-12-04 in SEMS-81 (D216, D218, D220 to D222). The Coverage page, Publication staff and the two coverage widgets added 2026-12-04 in SEMS-81 (D224 to D228). History in [30-change-log.md](30-change-log.md) sections L, N, W, AM, AP, AS, AU, AV and AX |

## Rules

| ID | Rule |
|---|---|
| UX-01 | Venue first. Large controls, little typing, one primary action per screen |
| UX-02 | Never lose work. Every form autosaves locally |
| UX-03 | Status is always visible. Badges use text plus icon plus colour |
| UX-04 | Unverified is loud. Staff screens mark it clearly. The public page never shows it |
| UX-05 | UI chrome is NDDU green and gold. Team colours carry data only (D16) |
| UX-06 | Filament panels keep NDDU green as the primary colour. Each panel gets a 4 px top bar in its accent colour and its organisation logo, both from branding since SEMS-33 (D58). As built in SEMS-15 the logo sits on a white bib plate in the green header band (`resources/views/filament/panel/band.blade.php`), not in the sidebar. A panel provider sets this with `colors()`, `brandLogo()`, `viteTheme()` and render hooks (all exist in the installed Filament 5.10.1) |

## URL map

| Surface | Path on one domain (example `sems.nddu.edu.ph`, OI-26) |
|---|---|
| Admin panel (NDDU: JPG) | `/admin`, `/jpg` until SEMS-33 |
| Organizer panel (NDDU: SSG) | `/organizer`, `/ssg` until SEMS-33 |
| Tabulator panel (NDDU: COA) | `/tabulator`, `/coa` until SEMS-33 |
| Publication panel (NDDU: TVP) | `/publication`, `/tvp` until SEMS-33 |
| Branding logos | `/branding/{file}` |
| Volunteer PWA | `/volunteer` |
| Judge PWA | `/judge` |
| Public page (Inertia) | `/` (root) |
| Public schedule (Inertia) | `/schedule` |
| Public snapshot (static file) | `/board/standings.json` |
| API | `/api/v1` |
| Realtime | `/app` over WSS, proxied to Reverb (default Reverb port 8080 behind Nginx) |

One domain removes CORS problems and lets cookie sessions and tokens coexist.

## Screen inventory

| ID | Surface | Screen | Roles | Pri |
|---|---|---|---|---|
| SC-JPG-01 | JPG | Dashboard with health cards | JPG | M |
| SC-JPG-02 | JPG | Users and roles | JPG | M |
| SC-JPG-03 | JPG | Judge reset tools (as built judge only; volunteer passwords are reset in the SSG panel) | JPG | M |
| SC-JPG-04 | JPG | Failed jobs | JPG | M |
| SC-JPG-05 | JPG | Settings and feature flags | JPG | M |
| SC-SSG-01 | SSG | Dashboard (today, awaiting results, queue size). Since SEMS-81 approved and locked results only, with no awaiting results or queue figure (D216) | SSG | M |
| SC-SSG-02 | SSG | Edition settings and release delay | SSG | M |
| SC-SSG-03 | SSG | Departments, categories, venues | SSG | M |
| SC-SSG-04 | SSG | Events list and event form (format, points, entries) | SSG | M |
| SC-SSG-05 | SSG | Sessions calendar and reschedule | SSG | M |
| SC-SSG-06 | COA (moved from SSG by D63, the id is kept) | Volunteer accounts (`/tabulator/volunteers`, with a View page and its "Assigned rounds" list since SEMS-67) and assignments per round or whole event (the Volunteers tab of `/tabulator/events/{id}`, D134) | COA | M |
| SC-SSG-07 | SSG | Judging setup (judges, PINs, criteria, method) | SSG | M |
| SC-SSG-08 | SSG | Tie-break rule list | SSG | M |
| SC-SSG-09 | SSG | All results monitor | SSG | M |
| SC-SSG-10 | SSG | Rehearsal editions | SSG | M |
| SC-SSG-11 | SSG | CSV import preview | SSG | R2 |
| SC-SSG-12 | SSG | Overall scoring (method and category weights, D51) | SSG | M |
| SC-SSG-13 | SSG | TV slideshow (SEMS-66): the slide list with preview, kind, alt text, duration and an On toggle, drag to reorder, an image slide form (upload, alt text, duration), built-in slides edited for duration only | SSG | M |
| SC-SSG-14 | SSG | Awards (SEMS-69): the awards of the current edition with event, title, points and winner status (No winner yet, Assigned with the winner's name, Archived), create and edit (event, title, points), and delete or archive | SSG | M |
| SC-SSG-15 | SSG | Event View page (SEMS-70): the event detail and a Rounds relation manager that creates, edits and deletes rounds through the round Actions (D155) | SSG | M |
| SC-SSG-16 | SSG | Event bracket page (SEMS-70, `/organizer/events/{record}/bracket`): the diagram of the event's format with build, rebuild and remove, preview, what if, edit match and swap team (D155) | SSG | M |
| SC-SSG-17 | SSG | Pageant event (SEMS-71): the event form's "Pageant (has segments)" toggle and Visibility section ("Open to the public", "Release results on the public page", the release delay shown only when releasing), and on the pageant View page a full-width Segments relation manager (segment, weight with total, schedule, judges, volunteers, result state) with Edit segments (a repeater prefilled with the 2026 COA weights and a running total) and Copy judges (one credential card with every new PIN), plus the Pageant breakdown of approved results (D158, D162, D164). Since SEMS-77 each Edit segments row has a Judged toggle (the 2026 template prefills Hiyas on the Go as not judged), the segments table has a "Scored by" badge column (Judges, or COA entry), Copy judges offers only judged segments ("Segments that are not judged are left out. COA enters their scores."), and the event form of a segment has the Judged choice, locked once it has results, a forfeit report or judge scores (D183) | SSG | M |
| SC-SSG-18 | SSG | View round (SEMS-71): every Rounds table shows a Matchup column instead of Kind and Format, and a read-only View round slide-over on the event View page and the Rounds resource (D165) | SSG | M |
| SC-SSG-19 | SSG | Deduction reports (SEMS-72, `/organizer/deduction-reports`): a Filament resource in Results with a pending badge. The table shows team (event and round under it), points in red, guideline article, infraction time (Manila), photo count, a status badge with icon (Pending review amber, Approved green, Rejected red, Withdrawn gray) with the reviewer under it, and the filer; filters by status and event, search on article and note, newest first. "File a deduction report" opens a two-section form: Infraction (event, offending team filtered by the event, optional round, time of the infraction, points with a minus prefix, guideline article, what happened) and Evidence photos (1 to 3, grid upload). The View page is an infolist with the Infraction, Evidence photos (a photo grid through the private stream) and Review sections. Edit and Withdraw show only on the officer's own Pending report (D167, D171) |
| SC-SSG-20 | SSG | Day points (SEMS-73, `/organizer/day-points`, Results group, sort 2, "Day points", calendar days icon): Day select, status callout, table Rank, Team (squad under it), Day points, Running total, Change, Projected day points; header actions Copy for posting and Export; polls 30 s (D176). See [Day points](#day-points-curtain-schedule-widgets-and-tables-sems-73) | SSG | M |
| SC-SSG-21 | SSG | Today's points dashboard widget (SEMS-73, D176) | SSG | S |
| SC-SSG-22 | SSG | Public standings: Schedule the curtain action, the schedule callout and the follow link on Hide (SEMS-73, D177, D179) | SSG | M |
| SC-SSG-23 | SSG | Resource widgets on the Rounds, Deduction reports, Judging setups and Awards lists (SEMS-73, D182) | SSG | S |
| SC-SSG-24 | SSG | Award form places and Best in segments (SEMS-77): Event is optional (placeholder "Whole edition, no event"), "Points of the 1st place", a "More places" repeater (place 2 to 5 with points that never rise) and, for a pageant event, a "Best in segments" repeater (segment and weight, total 100). Titles are unique across the edition (D189, D190) | SSG | M |
| SC-SSG-25 | SSG | Deduction report segment kind and percent (SEMS-77): when the event is a pageant segment a "Kind of deduction" select (Fixed points, Points per judge, Percent of the segment score) appears, and the percent kind shows "Percent of the segment score" (0.01 to 100) instead of points. The table, View page, approve modal and the COA notice show the amount by kind (D184, D185) | SSG | M |
| SC-SSG-26 | SSG | Event form match settings (SEMS-78): in Competition format a "Grand Final Reset" toggle for double elimination only (on by default); a "Match scores" section (Periods per match, Periods in the final, Period name with Set, Game, Quarter, Inning and Half offered, Extra period name with DreamBreaker, Overtime and Extra inning offered, Who wins the match: Most periods won or Highest total); a "One place per college" toggle in Scoring policy. Locked fields read "Locked: this event already has results." The event page shows Grand Final Reset ("Played when needed" or "Not played"), Match scores ("Total score only" when there are none) and One place per college | SSG | M |
| SC-SSG-27 | SSG | Deduction report target (SEMS-79): "Take the points from" (One event, Category total). Category total shows a Category select, lists the teams entered in a scored event of the category and hides the round and the kind. Edit fills the target. The table and View page read "Socio-Cultural total", the table filter has "Category total" and the View page labels it "Takes points from" (D204) | SSG | M |
| SC-SSG-28 | SSG | Judging setup form (SEMS-79): the "Score out of the weight" toggle, which hides Maximum; "Score increment" (was Step) with the help "0.5 allows 8.5, not 8.3."; larger text and wider gaps (`sems-roomy-form`). The list shows "0 to each weight, increment 0.5" (D201, D202) | SSG | M |
| SC-SSG-29 | SSG | **Category filter removed in SEMS-82 (D233).** Public standings page, category filter (SEMS-80, D212): the header action "Show the category filter" or "Hide the category filter" with a confirmation and an info callout of the current state | SSG | S |
| SC-SSG-30 | SSG | Audit log, scoped (SEMS-80, D210): the shared audit table without the IP address column, the edition filter or an export, and the entry detail without the Request section | SSG | M |
| SC-COA-01 | COA | Verification queue | COA | M |
| SC-COA-02 | COA | Result review (photo side by side, actions) | COA | M |
| SC-COA-03 | COA | Standings (official and projected, tie flags) | COA | M |
| SC-COA-04 | COA | Judging progress and tabulation | COA | M |
| SC-COA-08 | COA | Consolidation board (SEMS-50): every scored event, its status, each team's place and points, category totals and the overall standing. Since SEMS-51 also the final deliberation and its deductions, and since SEMS-69 the award winners | COA | M |
| SC-COA-09 | COA | Additions (SEMS-52): special awards and daily rankings that add to the team total only, with record, record ranking, remove and export. Since SEMS-69 an Award winner column, and award-linked additions are read-only | COA | M |
| SC-COA-10 | COA | Event bracket page (SEMS-70, `/tabulator/events/{record}/bracket`), read only, with "Review result" from a match card, and the read-only Rounds tab of the event View page (D155) | COA | M |
| SC-COA-11 | COA | Pageant monitor (SEMS-71, `/tabulator/pageant-monitor`, Results group): a tab per pageant, refreshed every 5 seconds, with the weights total, segments approved, the crown status (Provisional, Ready for COA review, Approved), each segment's newest result state, version and time, judges locked and an Open review link, and the provisional crown with each segment's weighted points and the total at three decimals (D164). Since SEMS-77 the segment scores are after approved segment deductions and the crown status may read "Reopened, waiting for COA" (D186). The tiebreaker and Best in parts are SC-COA-18 | COA | M |
| SC-COA-12 | COA | Pageant on the read-only event View page (SEMS-71): the Segments tab with Copy volunteers, the Pageant breakdown of approved results, and View round on the Rounds tab (D162, D164, D165) | COA | M |
| SC-COA-13 | COA | Deduction reports review (SEMS-72, `/tabulator/deduction-reports`): the same table with tabs Pending review (badge), Approved and All, and record actions Review (the View page), Approve (confirmation that says whether it is deducted now or at Start), Reject (reason) and, in a menu, Return to pending (reason). The board header gains **Deduction reports** with the pending count, and the Tally view section with the two toggles and a callout (D168 to D170) |
| SC-COA-14 | COA | Day points (SEMS-73, `/tabulator/day-points`, Results group, sort 2, "Day points", calendar days icon): Day select, status callout, table Rank, Team (squad under it), Day points, Running total, Change, Projected day points; header actions Copy for posting and Export; polls 30 s (D176). See [Day points](#day-points-curtain-schedule-widgets-and-tables-sems-73) | COA | M |
| SC-COA-15 | COA | Today's points dashboard widget (SEMS-73, D176) | COA | S |
| SC-COA-16 | COA | Resource widgets on the Deduction reports and Volunteers lists (SEMS-73, D182) | COA | S |
| SC-COA-17 | COA | Enter scores (SEMS-77): a row action on a not-judged segment of the pageant event page's Segments table (with the "Scored by" column). The modal "Enter scores: {segment}" asks for every candidate's score from 0 to 100 as the tally sheet shows it (0 for NO SCORE) and one "Photo of the tally sheet", and "Submit scores" sends it to review (D183) | COA | M |
| SC-COA-18 | COA | Pageant monitor tiebreaker and Best in sections (SEMS-77): the header action "Open tiebreaker" (Tie in the crown, and Scored in, a judged segment defaulting to the heaviest, with the Final Q and A hint), a Tiebreakers section (round, segment, tied candidates, status), and a section per Best in award with Place, Points, Suggested team ("tied, COA picks" on a tie), Weighted score and Confirmed, or "Waiting for every linked segment to have an approved score." (D187, D190) | COA | M |
| SC-COA-19 | COA | Match scores and the league tie (SEMS-78): the review page shows a "Match score" line ("CEAS 2 – 1 BC · 25-20, 22-25, 15-13") and each entry's score with its periods ("2.000 (25, 22, 15)"); the bracket page header action "Settle league tie" (modal "Settle the league tie": Final, side 1, Final, side 2, Reason) shows only while the Final reads "Waiting for the league tie" | COA | M |
| SC-COA-20 | COA | Record ranking for every team (SEMS-79): the Additions modal lists every team of the edition, the place is optional and "Same points for every team" hides the points per row (D208) | COA | M |
| SC-COA-21 | COA | Paper tally out of the weight (SEMS-79): on the judging progress page each field reads "Technique (out of 40)" and is capped at its maximum, and a judge sheet totals out of 100 (D201) | COA | M |
| SC-COA-05 | COA | Audit log | COA | M |
| SC-COA-06 | COA | Champion certification | COA | R2 |
| SC-COA-07 | COA | Reports: an **Export** action on each exportable table, no separate screen (SEMS-53) | COA, SSG, TVP | Built |
| SC-TVP-01 | TVP | Live feed | TVP | M |
| SC-TVP-02 | TVP | Result detail with copy summary | TVP | M |
| SC-TVP-03 | TVP | Projected standings | TVP | M |
| SC-TVP-04 | TVP | Event bracket page (SEMS-70, `/publication/events/{record}/bracket`), read only, and the read-only Rounds tab of the event View page (D155) | TVP | M |
| SC-TVP-05 | TVP | Pageant on the read-only event View page (SEMS-71): the Segments tab and the Pageant breakdown of approved results only, and View round without unreleased scores (D164, D165) | TVP | M |
| SC-TVP-06 | TVP | Day points (SEMS-73, `/publication/day-points`, Results group, sort 2, "Day points", calendar days icon): Day select, status callout, table Rank, Team (squad under it), Day points, Running total, Change, Projected day points; header actions Copy for posting and Export; polls 30 s (D176). See [Day points](#day-points-curtain-schedule-widgets-and-tables-sems-73). Copy for posting is the TVP posting text (FR-TVP-009) | TVP | M |
| SC-TVP-07 | TVP | Today's points dashboard widget (SEMS-73, D176, FR-TVP-010) | TVP | S |
| SC-TVP-08 | TVP | Result feed score line (SEMS-78, FR-TVP-011): a match result shows the score line with each period under the result, such as "CEAS 2 – 1 BC · 25-20, 22-25, 15-13". The same line is in the result sheet export | TVP | M |
| SC-TVP-09 | TVP | Coverage page (SEMS-81, `/publication/coverage`, Events group, sort 30, "Coverage", camera icon): the rounds of the current edition with Round (event under it), Starts, Writers, Photojournalists, Status and Post; a Day filter set to today; row actions Assign staff, Unassign staff and Set editorial status; a bulk Assign staff (D225, D226, FR-TVP-014, FR-TVP-015) | TVP | M |
| SC-TVP-10 | TVP | Publication staff (SEMS-81, `/publication/publication-staff`, Directory group, "Publication staff", user group icon): Name, Role, Active; create and edit in a modal, Deactivate and Reactivate, no delete; filters Role and Active (Active only by default) (D224, FR-TVP-013). JPG has the same list read only at `/admin/publication-staff` | TVP | M |
| SC-ALL-01 | Admin, SSG, COA | Credential modal (SEMS-71): opens on every password or PIN issue with the username or handle, the value and a copy button, the expiry in Manila time and a countdown, Print for PINs; "Show credential" on the Users, Volunteers and Judges tables and the Judge reset tools page reopens it for 30 minutes, then it reads "Expired. Reset again to issue a new one." A short toast confirms the issue without the value (D166) | Admin, SSG, COA | M |
| SC-VOL-01 | Volunteer | Login | Volunteer | M |
| SC-VOL-02 | Volunteer | Home (Today, Upcoming, Finished), with one card per assigned round since SEMS-67 | Volunteer | M |
| SC-VOL-03 | Volunteer | Event detail (only the assigned scopes since SEMS-67) | Volunteer | M |
| SC-VOL-04 | Volunteer | Result form (round or final), and the match form of a match round (SEMS-67) | Volunteer | M |
| SC-VOL-05 | Volunteer | Photo capture and review | Volunteer | M |
| SC-VOL-06 | Volunteer | Submit review | Volunteer | M |
| SC-VOL-07 | Volunteer | Outbox (Queued, Sent) | Volunteer | M |
| SC-VOL-08 | Volunteer | Finished tasks | Volunteer | M |
| SC-VOL-09 | Volunteer | Forfeit report | Volunteer | M |
| SC-VOL-10 | Volunteer | Period scores and score lines (SEMS-78, FR-VOL-023, FR-VOL-024): the match form of a period event shows "{label} scores" with one field per period for each side, "Add" and "Remove" for the periods played, the extra period only when level, and "Who won?" filled in from the periods ("Filled in from the set scores. Change it if the sheet says otherwise."); a different winner needs the reason in the remarks. The review shows the score line, and every history row shows the event, the round, both team names and the score line. Labelled entries read "CODE (label)" | Volunteer | M |
| SC-JDG-01 | Judge | PIN login | Judge | M |
| SC-JDG-02 | Judge | Assigned events and rounds | Judge | M |
| SC-JDG-03 | Judge | Score sheet of a round: every entry and criterion in one table (SEMS-50, it replaces the entry list) | Judge | M |
| SC-JDG-04 | Judge | Score entry per entry | Judge | M |
| SC-JDG-05 | Judge | Review and lock | Judge | M |
| SC-JDG-06 | Judge | My locked scores (read-only) | Judge | M |
| SC-JDG-07 | Judge | Score out of the weight (SEMS-79): the sheet heads each column "Out of 40", the entry fields read "Technique (out of 40)" under "Score each criterion out of its weight.", and the review shows "34.0 /40" (D201) | Judge | M |
| SC-PUB-01 | Public | Standings and recent results | Anyone | M |
| SC-PUB-02 | Public | Category filter: "All categories" and one button per category above the standings, while the organizer shows it (SEMS-80, D212) | Anyone | R2 (built) |
| SC-PUB-03 | Public | Schedule by day, venue and teams | Anyone | M |
| SC-PUB-04 | Public | TV slideshow (`?tv=1`): the slides full screen with a progress bar and kiosk controls (SEMS-66) | Anyone | M |
| SC-PUB-05 | Public | Curtain drop and follow link (SEMS-73, D179, D180): the curtain drops in once, and "See the official results on The Voice Publication" shows when a follow link is set, also in TV mode | Anyone | S |

Built screens that have no SC id yet (read from `app/Filament/<Panel>` and the PWA routers on 2026-11-01, paths and the Branding page re-read 2026-11-09). The SC ids keep their organisation prefixes (SC-SSG, SC-COA, SC-TVP, SC-JPG), which name the organizer, tabulator, publication and admin panels. The on-screen labels are in quotes.

| Surface | Screens |
|---|---|
| Every panel | "Change password" (`/{panel}/change-password`), the notification bell, the dashboard |
| JPG | "Publication staff" (`/admin/publication-staff`, read only since SEMS-81, D227), "System health", "Backups", "Failed jobs", "Notification log", "Audit log", "System settings" (with the "Telegram groups" section since SEMS-60, D117), "Branding" (`/admin/branding`, `super_admin` only, D58) |
| SSG | "Rounds" (with the Schedule and Matchup sections since SEMS-67), "Standings" (official only since SEMS-81, D216), "COA activity" (`/organizer/tabulator-activity`, labelled with the tabulator panel label from branding), "Judging progress", "Unlock requests", "Privacy notice", "Sessions calendar" |
| COA | "Event lifecycle", "Events" (read-only, with the "Volunteers" tab where COA assigns volunteers, D63, and a "Days" column since SEMS-67), "Volunteer accounts" (SC-SSG-06, D63, with the "Rounds" row action to the volunteer View page since SEMS-67), "Unlock requests", "Dashboard" (`/tabulator/dashboard`) |
| TVP | "Events" (read-only), "Judging progress" (read-only), "COA activity", "Coverage" (SC-TVP-09, SEMS-81), "Publication staff" (SC-TVP-10, SEMS-81), "Dashboard" (`/publication/dashboard`) |
| Volunteer app | "Change password", "Privacy notice", "Account", "History". The outbox is labelled "Queue" (`/queue`) and the home screen "My events" |
| Judge app | "Privacy notice", "Account", and the outbox labelled "Unsent scores" (`/queue`) |

Labels that differ from the inventory above: SC-SSG-09 is "Result monitor", SC-TVP-03 is "Standings" with Official and Projected tabs, SC-TVP-02 has no detail page ("Copy summary" is a column of the live feed), and SC-JDG-06 has no separate view.

## Navigation rules

- COA panel opens on the queue. A badge on the menu shows the count, in the warning colour when a result is overdue. As built since SEMS-15 `/tabulator` redirects to the verification queue (`/tabulator/queue`) and the COA dashboard is at `/tabulator/dashboard`.
- SSG panel opens on the dashboard with "awaiting results" highlighted. As built the "Awaiting results" widget was the first one on `/organizer` until SEMS-81 removed it, because SSG reads approved and locked results only (D216).
- TVP panel opens on the live feed. As built since SEMS-15 `/publication` redirects to the live feed (`/publication/result-feed`) and the TVP dashboard is at `/publication/dashboard`.
- JPG panel opens on its dashboard at `/admin`, led by the health widget.
- Volunteer PWA opens on Today. A sticky banner shows the outbox count when above zero.
- Judge PWA opens on the one active round when only one exists.

## Brand extraction

Method: the seal `nddu-logo.jpg` (2048 x 2048) was resized to 256 x 256. Pixels with saturation or brightness below 0.25 were ignored (white, gray, black). Remaining pixels were binned at 16 levels per channel and the mean color of each bin was reported.

| Rank | Hex | Share of colored pixels | Reading |
|---|---|---|---|
| 1 | `#029347` | 23.8% | Seal green |
| 2 | `#D99625` | 22.0% | Rope gold |
| 3 | `#D9A547` | 3.0% | Lighter gold edge |
| 4 | `#179855` | 2.8% | Green edge |

Other org logos (same method, coarser bins): SSG yellow `#E6AF10`, blue `#348BCD` and red, COA navy `#243E64`, TVP maroon `#4F0315` to `#63041C`, JPG near-black `#0A0102` with dark red `#4F0202`. These are image means and may differ slightly from each org's official brand colors. Official hex values are OI-23. Logo usage permission is OI-51.

## Design tokens

Contrast ratios below were computed with the WCAG 2.x relative luminance formula. WCAG 2.2 uses the same contrast formula.

**Core colors, light theme**

| Token | Hex | Use | Contrast |
|---|---|---|---|
| `bg` | `#FFFFFF` | Page | |
| `surface` | `#F4F7F5` | Cards | |
| `text` | `#111827` | Body | 17.74 on white |
| `text-muted` | `#4B5563` | Secondary | 7.56 on white |
| `border` | `#6B7280` | Inputs and outlines | 4.83 on white |
| `brand-green` | `#029347` | Large fills, icons, focus rings | 3.99 on white. Passes 3:1 for UI and large text only |
| `brand-green-ink` | `#0B5D33` (derived darker shade) | Text links, primary button background | 7.99 on white, white text on it 7.99 |
| `brand-gold` | `#D99625` | Accent fills, selected highlights | Text `#111111` on it 7.50 |
| `brand-gold-ink` | `#8A5A0B` (derived) | Gold used as text | 5.92 on white |
| `danger` | `#B42318` | Errors, reject | 6.57 on white |
| `warning-bg` / `warning-ink` | `#FFF4DB` / `#8A5A0B` | Unverified banner | 5.42 |
| `success-bg` / `success-ink` | `#E6F4EC` / `#0B5D33` | Verified badge | 7.05 |

Brand gold on white as text is 2.52, so gold is never used as text on white. Brand green as small text on white is 3.99, so use `brand-green-ink`.

**Core colors, dark theme**

| Token | Hex | Contrast on `#0F1511` |
|---|---|---|
| `bg` | `#0F1511` | |
| `text` | `#E8EDE9` | 15.60 |
| `text-muted` | `#A7B3AB` | 8.52 |
| `brand-green` | `#3DBE7A` | 7.79 |
| `brand-gold` | `#E8B04A` | 9.46 |

**Panel identity cue (subtle, D16).** All panels keep NDDU green as the primary color. Each panel gets a 4 px top bar and its org logo, which is in the header band since SEMS-15 (UX-06). The table below is the TB-2 proposal. The built values come from the branding accents since SEMS-33 (D58), read by `App\Filament\Components\Panel\StaffPanel::accent()`, and are in the section "Staff panel polish" below: the SSG bar is `#FFC000`, not `#348BCD`.

| Panel | Bar color | Source | Contrast on white |
|---|---|---|---|
| SSG | `#348BCD` | Logo blue | 3.67 (passes 3:1 for UI) |
| COA | `#243E64` | Logo navy | 10.78 |
| TVP | `#63041C` | Logo maroon | 13.42 |
| JPG | `#6E0201` | Proposal based on the logo dark red (extracted mean `#4F0202`), OI-23 | 12.56 |

**Department colors (data only).** The hex values below are a proposal derived from the colour names given (red, black, orange, white, yellow). Official values are OI-23.

| Dept | Fill | Text on fill | Fill as text on white | Accessible text variant | Dark-theme treatment |
|---|---|---|---|---|---|
| BC Red Lions | `#C8102E` | White 5.88 | 5.88 | same | Fill `#C8102E` plus light outline. As text use `#FF6B7D` (6.74 on dark) |
| CEAS Black Manta Rays | `#111111` | White 18.88 | 18.88 | same | Fill `#111111` with a 2 px `#D4D4D4` outline (12.47 on dark). Plain black on dark is 1.02 and invisible |
| CEAT Orange Foxes | `#F26B0F` | Black 6.89 | 3.05 (fails) | `#B84A00` 5.23 | Fill works as is (6.06 on dark) |
| CHS White Wolves | `#FFFFFF` with 2 px `#6B7280` outline | Black 21.00 | 1.00 (invisible) | `#111827` | Fill white works (18.49 on dark) |
| SHS Yellow Tamaraws | `#FFD400` | Black 14.67 | 1.43 (fails) | `#8A6D00` 4.92 | Fill works as is (12.92 on dark) |

Rules:
1. Never use a department color as the only signal. Always show the short code (BC, CEAS, CEAT, CHS, SHS) and team name.
2. Department text on white uses the accessible text variant.
3. White and yellow chips always carry an outline.
4. Charts, if added, use pattern or label markers in addition to color.

**Type scale.** Base 16 px, line height 1.5. Scale 12, 14, 16, 18, 20, 24, 32. Minimum body text on mobile 16 px.

**Font.** System UI font stack for the PWAs (no font download, instant on low-end phones, works offline). The panels keep the Inter files Filament ships locally. The public page loads self-hosted fonts only. As built in SEMS-15 it loaded Big Shoulders Display (35,436 bytes, OFL); since SEMS-74 (D263) it loads DM Sans for text and Tinos for headings, about 111 KB across five woff2 files of which two are preloaded, and Big Shoulders stays in the PWAs only. File, licence and size are in [06-tech-stack.md](06-tech-stack.md). The starter kit's Instrument Sans is no longer loaded. Reason: web fonts cost data on weak connections, and Filament already uses its own default.

**Spacing, radius, elevation.** 4 px base grid. Radius 8 px for controls, 12 px for cards. Elevation one shadow level for cards and one for dialogs. Touch targets at least 44 x 44 px.

**Motion.** Fades and 150 ms transitions only. Respect `prefers-reduced-motion`.

## Component list

| Component | Where used |
|---|---|
| App shell with sync indicator | Volunteer, Judge |
| Status badge (Draft, Queued, Sent, Submitted, Under review, Approved, Corrected, Rejected, Locked) | Everywhere |
| Rank list editor (tap to assign rank, drag to reorder) | Volunteer |
| Photo capture and preview with retake | Volunteer |
| Score input with stepper and numeric keypad | Judge |
| Weighted total bar | Judge |
| Outbox list | Volunteer, Judge |
| Queue row with age timer | COA |
| Side-by-side compare viewer | COA |
| Diff view (before and after) | COA, audit |
| Standings card and table | Public, COA, TVP |
| Department chip | Everywhere |
| Release countdown | COA, TVP |
| Banner (Unverified, Offline, Maintenance) | Everywhere |
| View as banner (SEMS-57, D112): a solid ink bar, not a rehearsal marker | Every panel page, the wrong panel page and the error pages while a View as session is live |
| Wrong panel page and styled 403, 404, 419 and 500 pages (SEMS-57, D113) | Panels and web pages |
| Empty state and error state | Everywhere |

Component library for the Vue apps: the kit in `frontend/packages/ui` (`@sems/ui`), built in TB-11 on Reka UI with `class-variance-authority`, `clsx`, `tailwind-merge`, Tailwind CSS 4.3.3 and lucide-vue-next. The shadcn-vue CLI was not used. Reason and rejected options are in ADR-07 ([25-adrs.md](25-adrs.md)).

## Brackets and infolists (SEMS-70)

As built on branch `feature/SEMS-70-revamp-competition`, 2026-11-30. The rules are D148 to D156 and FR-EVT-024, FR-EVT-025 and FR-SCR-027 to FR-SCR-035 in [02-functional-requirements.md](02-functional-requirements.md), the formats in [09-scoring-rules.md](09-scoring-rules.md#brackets). No new design token. The bracket styles live in the panel theme (`resources/css/filament/panel/theme.css`) and the views in `resources/views/filament/bracket`.

| Screen | As built |
|---|---|
| Organizer event form (SC-SSG-04) | A "Competition format" section before the scoring policy: radio options Final ranking only (default), Round robin, Single elimination, Double elimination, each with its description. Helper: "A judged event always uses Final ranking only. For the other formats, build the rounds on the Bracket page.", or "Locked: this event already has results.". The "Scoring format" select explains rank points and rubric, and lists Round robin only for an event that already has it |
| Organizer event View page (SC-SSG-15) | `/organizer/events/{record}`: the shared event detail infolist with a Competition format badge, header actions Edit and Bracket, and a Rounds relation manager (columns as the Rounds resource, 25 per page, empty state "No rounds yet"). Create, edit and delete call `SaveRoundAction` and `DeleteRoundAction` |
| Tabulator and publication event View pages (SC-COA-10, SC-TVP-04) | A read-only Rounds relation manager with no create, edit or delete, and a Bracket header action |
| Event lists | A toggleable "Competition" badge column beside "Scoring" (was "Format"). A "Bracket" row action when the event has a generated format or generated rounds |
| Bracket page (SC-SSG-16, SC-COA-10, SC-TVP-04) | `/{panel}/events/{record}/bracket`, title "{event} bracket". A format badge and "Updated hh:mm, Manila time", or "Live updates paused" during a preview or what if. Single elimination: one tree, "Bracket", and a Battle for Third section. Double elimination: Winners bracket, Losers bracket and Grand final sections. Round robin: League table (P, W, D, L, scores, Pts), Head to head matrix, and Rounds grid. Each match card shows its name, state badge with icon and label, time, venue and day, both sides with team swatch, code and squad name or the placeholder, score, a winner mark and "Bye" in muted text. Below: "Placings from the bracket" once settled, and "Teams" with standing badge, wins and losses and the next match. Empty state "No bracket yet" |
| Bracket page, organizer actions | Header: Build bracket, Rebuild bracket or Remove bracket (a "Seed the teams" step with one select per seed and the Battle for Third toggle for single elimination), "Preview, not saved" or "Stop preview", What if, Reset what if. On a card: Edit match (name, starts, ends, venue, day) and Swap team (opening slots, until the first result). In what if mode a "Next to play" card offers its two teams to advance, with a "What if, not saved" callout. A refusal shows the problem sentence as a notification |
| Bracket page, tabulator | "Review result" on a card opens the review page of the newest version, or the review queue filtered to the event |
| Bracket layout | Columns per round in a box that scrolls sideways (`sems-bracket-scroll`, keyboard focusable, labelled "scroll sideways for later rounds"), with CSS connector lines. States are text and icons, never colour alone. The head to head matrix and league table scroll inside their own box on a phone |
| Standings Breakdown (SC-COA-03, SC-TVP-03, the SSG Standings page) | An infolist (`StandingsBreakdown`) with the same facts as before, in sections: Summary (team, rank, overall score, total), By category (weight, points, category score, adds), By event (result, medal, points, and Deducted and Counted when a deduction applies) and Additions by day. Team and event names are escaped |
| Rebuilt as infolists, same facts | The consolidation board modals (`ConsolidationPage`), the deliberation actions (`DeliberationActions`), the judging progress pages (`JudgingProgressPageBase`, through `FactList`), the COA review page summary, ranking and history (`ReviewPage`), the admin Health readings and the Backup queue (`HealthPage`, `BackupPage`) |
| Left alone | `OverallScoringPage` and `TieBreakRulesPage` (hints only), `ResultsByStateChart` (already escaped), `PinCard` (not changed, OI-252; replaced by the credential modal in SEMS-71) |

Not checked by hand: the pages in a browser and at phone widths (OI-249).

## Wireframes

**SSG event form (SC-SSG-04)**

```
+--------------------------------------------------------------+
| Event: [ Basketball          ]  Category: [ Sports v ]       |
| Competition format: (o) Final ranking only  ( ) Round robin  |
| ( ) Single elimination  ( ) Double elimination  (SEMS-70)    |
| Scoring format: [ Rank points v ]  (Rank points or Rubric)   |
| Scored: [x]   Judged: [ ]    Tie policy: [ average v ]       |
|--------------------------------------------------------------|
| Points table (rank -> points)                                |
|  1 [  ]   2 [  ]   3 [  ]   4 [  ]   5 [  ]   [Copy from..]  |
|--------------------------------------------------------------|
| Entries: [x] BC [x] CEAS [x] CEAT [x] CHS [x] SHS            |
| Sessions: Day 1 10:00 Covered Area 1 [Edit]  [+ Add session] |
| Volunteers: [Vic (primary)] [Dan]   [+ Assign]               |
|                                         [Cancel]  [Save]     |
+--------------------------------------------------------------+
```

**Volunteer result entry (SC-VOL-04, 360 px)**

```
+------------------------------+
| Basketball - Final ranking   |
| Status: Draft   [Outbox 0]   |
|------------------------------|
| Rank 1  [ BC            v ]  |
| Rank 2  [ CEAT          v ]  |
| Rank 3  [ CEAS          v ]  |
| Rank 4  [ SHS           v ]  |
| Rank 5  [ CHS           v ]  |
| [ ] Report a forfeit         |
| Remarks [                  ] |
|------------------------------|
| [ Add photo of score sheet ] |
|        [ Review ]            |
+------------------------------+
```

**Judge scoring (SC-JDG-04)**

```
+------------------------------+
| Talent Show - Entry 3 of 5   |
| CEAT Orange Foxes            |
|------------------------------|
| Stage presence (30%)   [9.0] |
| Technique (40%)        [8.5] |
| Audience impact (30%)  [8.5] |
| Your total        86.5 / 100 |
| All criteria scored          |
|------------------------------|
|  [ Back ]      [ Next ]      |
|  Lock round (after review)   |
+------------------------------+
```

The "/ 100" is the real maximum, the sum of the round's criterion weights, here 30 + 40 + 30. A round whose weights add up to another figure shows that figure instead (`TotalMeter.vue`, `weighted.ts`, CL-107).

**COA queue and review (SC-COA-01, SC-COA-02)**

```
Queue (oldest first)                       Review: Basketball final
 14:02  Futsal  Final     12 min  [Open]   +----------------+----------------+
 14:10  Chess   Final      4 min  [Open]   | Submitted      | Sheet photo    |
 14:12  Darts   Round 2    2 min  [Open]   | 1 BC           |   [ image ]    |
                                           | 2 CEAT         |   [zoom][rot]  |
                                           | 3 CEAS         +----------------+
                                           | Volunteer: Vic | Remarks: ...   |
                                           +----------------+----------------+
                                           [Reject]  [Correct]  [Approve]
```

As built (SEMS-34, D59) the Approve, Correct and approve, and Forfeit or disqualify modals of a final ranking end with a checkbox **Publish after the release delay**, ticked by default, with the help text that unticking verifies the result without publishing it. Round results have no checkbox. A withheld result shows **Not published** in the Release fact of the review page and in the Release column of the event lifecycle page, and offers **Publish now**, a gray secondary header action with a confirmation, which is hidden for every other result. The result monitor (organizer) and the result feed (publication) have a **Publication** badge column on official final rankings: **Published** (green), **Release at 14 Dec 16:30** (blue) or **Not published** (gray), from one rule (`PublicationStatus`). The copied summary of a withheld result ends with "Not for publication." The release status widget counts withheld results as "N not published", and the upcoming releases widget leaves them out.

**TVP live feed (SC-TVP-01)**

```
Live feed                       Filters: [All v] [Today v]
 [VERIFIED]    Basketball  1 BC 2 CEAT 3 CEAS...   [Copy summary]
 [UNVERIFIED]  Futsal      1 SHS 2 BC ...  (can change)
 [CORRECTED]   Chess       was 1 CHS, now 1 CEAS
```

**Public page (SC-PUB-01)**

```
NDDU Intramurals 2026               Updated 16:05
 1  BC   Red Lions      27 pts   G2 S1 B0
 2  CEAT Orange Foxes   26 pts   G1 S2 B0
 3  CEAS Black Manta... 19 pts
 ...
Recent results
 Basketball (Sports)  1 BC 2 CEAT 3 CEAS   16:05
 Chess (Sports)  Corrected 15:20
```

**Public schedule (SC-PUB-03)**

```
NDDU Intramurals 2026 schedule      Times in Manila
 [Day 1 Mon] [Day 2 Tue] [Day 3 Wed] ...     Team [All v]  Category [All v]
Day 1  Monday, 15 Dec
 08:00  Basketball (Sports)   [Up next]
        Court A  60 min
 10:00  Chess (Sports)        [Rescheduled 14 Dec 09:10]
        Venue to be announced  End time to be announced
        BC CEAT
 13:00  Quiz Bee (Academics)  Not scored
```

## Accessibility checklist

- Semantic landmarks and headings, visible focus rings (brand green, 3:1 against adjacent colors).
- All status badges carry text.
- The final deliberation status is an icon, a label and a colour together, never colour alone (SEMS-51).
- Form errors announced with `aria-live`.
- Numeric inputs use `inputmode="numeric"`.
- Photo capture has a keyboard-accessible file input fallback.
- Automated checks with axe via Playwright (`@axe-core/playwright` 4.13.0, planned, needs approval) on every PWA and public route in CI.

## Staff panel polish (TB-11)

The four Filament panels share one theme, `resources/css/filament/panel/theme.css`, registered with `viteTheme()` in `FeaturePanelProvider`. Each panel provider names only a case of `App\Filament\Components\Panel\StaffPanel` (`admin`, `organizer`, `tabulator`, `publication`; `jpg`, `ssg`, `coa`, `tvp` until SEMS-33), which gives the label, the organisation name, the one-line purpose shown on the login, the organisation logo URL and a `PanelAccent` (`App\Filament\Components\Panel\PanelAccent`: accent, ink for text in light mode, ink for text in dark mode, tint for the dark active item). Since SEMS-33 all five come from the branding settings through the `Branding` reader (D58), so a `super_admin` changes them on the Branding page without a deploy; until SEMS-33 they were constants and the logos were `public/images/brand/<panel>.png`. A stored accent that is not a six-digit hex falls back to the default. The provider injects those values as CSS variables (`--sems-accent`, `--sems-accent-ink`, `--sems-accent-dark-tint`) and nothing from a request reaches a style.

The defaults in `SettingKey` and the NDDU seed (`BrandingTextSeeder`) hold the same accents:

| Panel | Accent | Ink in light | Ink in dark | Dark tint |
|---|---|---|---|---|
| admin (NDDU: JPG) | `#6E0201` | `#6E0201` | `#EC7A7A` | `#EC7A7A` |
| organizer (NDDU: SSG) | `#FFC000` | `#8A5A0B` | `#F3F1EA` | `#FFC000` |
| tabulator (NDDU: COA) | `#243E64` | `#243E64` | `#7FA6DB` | `#7FA6DB` |
| publication (NDDU: TVP) | `#63041C` | `#63041C` | `#EA8299` | `#EA8299` |

The accent is the 4 px top border of the header band and of the login layout, and the tint and ink of the active sidebar item. SSG yellow is never used as text: its ink is `#8A5A0B` in light mode and `#F3F1EA` in dark mode, and `#FFC000` stays a fill (the top bar and the dark tint). SEMS-15 changed the dark inks of JPG from `#E05A5A` to `#EC7A7A` and of TVP from `#E0708A` to `#EA8299`, so their text reaches 4.5:1 on the dark sidebar (the handoff's figure; no contrast test covers the panel theme). The SSG accent stays `#FFC000`, the provider value the owner kept in TB-11, and the TB-2 docs value `#348BCD` stays superseded. SEMS-15 removed the side stripes, glass card, glows, gradients and dot pattern of the TB-11 theme. Hover motion is switched off under `prefers-reduced-motion`.

**Header band.** The Filament topbar is the green infield band (`--sems-infield`). The render hook `TOPBAR_LOGO_AFTER` draws `resources/views/filament/panel/band.blade.php`: the light-on-green SEMS lockup as a link home, a white rule, the organisation logo on a white bib plate (from branding, none when no logo is set), the panel label with the organisation name (the name is shown from 40rem up) and the current edition name (a rehearsal is marked by the hatched rehearsal band below, not in this line). Filament's own logo is hidden in the topbar. The edition switcher lists each edition by name only, and adds "(type, status)" only when two editions share a name; it sizes to its content up to 16rem from 1024 px. Below 48rem the global search collapses to a 44 px search button that expands on focus. The organisation logo therefore shows in every panel, which closes the old "logo in the sidebar is not built" gap. The sidebar shows no organisation logo; `sidebar-organisation.blade.php` was deleted in SEMS-15.

**Rehearsal band.** When `CurrentEdition::resolve()` is a rehearsal edition, `TOPBAR_AFTER` adds `resources/views/filament/panel/rehearsal-band.blade.php`: a hatched band in the rehearsal tokens with the text "Rehearsal edition: training data, never published". It is the one rehearsal marker in the panels. The View as banner (SEMS-57) is not a rehearsal marker: it is a solid ink bar fixed at the top of the page, see [View as and error pages (SEMS-57)](#view-as-and-error-pages-sems-57). The "(Rehearsal)" suffix that `EditionLabel` added to widget headings was removed with the class in SEMS-15.

**Login (SemsLogin).** Every panel uses `App\Filament\Components\Auth\SemsLogin` with the view `resources/views/filament/auth/login.blade.php`. A green band on the left (on top on a phone) carries the dark-ground SEMS lockup, the organisation logo on a bib plate, the organisation name and its purpose. The form is headed "Sign in to SEMS " plus the panel label from branding ("Sign in to SEMS JPG", or SSG, COA, TVP, in the NDDU deployment). Under the form a "Privacy notice" block shows the `PrivacyNotice` setting. The block is not rendered while the trimmed notice is empty, and a database error while reading it is reported and treated as empty. A guest who opens a protected non-panel page is sent to the default panel's login (`/admin/login`).

**Branding page (SEMS-33, D58).** `App\Filament\Admin\Pages\BrandingPage` at `/admin/branding`, navigation group System, label "Branding", visible and usable only by a `super_admin`. It edits the six branding setting groups through `EditsSettingGroups`, one section per group: organisation and public page, one per panel (label, organisation name, description, logo, four accents) and the role labels. Texts are text inputs with a length limit, colours a colour picker that keeps a six-digit hex, logos a file upload ("PNG, JPEG or WebP, at most 1.5 MB. Leave empty to keep the current logo."). A save goes through `ApplySettingChangesAction` and `UploadSettingImageAction` ([17-security.md](17-security.md)). A denied open is answered 403 and audited. The panel label, name, description, logo and accent, the role labels and the tabulator label in "COA activity" follow a save on the next page load.

**Result path on staff screens.** A result's progress is drawn as three numbered checkpoints, Sent, Verified and Released, by `resources/views/filament/components/result-path.blade.php`. `App\Features\Submissions\Enums\ResultPathStep::of()` maps the version state: Submitted and Under review make Verified the current step, Approved and Locked make Released the current step until the version is published, and then all three are done. Draft, Rejected, Reopened, Superseded and Discarded show no path. A done step is a green numbered disc, the current step a gold disc with `aria-current="step"`, a later step an outlined disc, and each step carries a screen-reader suffix (done, current step, not yet). `App\Filament\Components\Labels\ResultPath::of()` renders it as the description under the State badge of the SSG result monitor and under the Status badge of the TVP live feed. The COA verification queue renders the same view from `ResultPathStep`.

**Reading rows.** The stat cards of the dashboards were replaced by reading rows (`resources/views/filament/widgets/reading-rows.blade.php` and `reading-row-body.blade.php`): one row per figure, ruled by the lane colour, at least 48 px tall, a link where the figure has a screen, and a red ("loud") background for a Critical health card and for an overdue COA queue age. The SSG event status overview and awaiting results, the COA queue overview, the JPG health summary and the release status widget (`ReleaseStatusWidgetBase`) use it.

**Navigation.** Groups are the cases of `App\Filament\Components\Panel\PanelNavigationGroup`, registered once in the shared provider in this order: Verification, Results, Events, Judging, Directory, Edition, Accounts, System. Live count badges: review queue (waiting results) and unlock requests (pending).

**Dashboards.** Every panel uses `PanelDashboard` (grid 1 column, 2 from `md`, 3 from `xl`). JPG and SSG open on it at the panel root. Since SEMS-15 the COA and TVP dashboards are at `/tabulator/dashboard` and `/publication/dashboard`, because the panel root redirects to the landing page (`App\Providers\Filament\PanelLanding`: the COA verification queue and the TVP live feed). Widgets live in `app/Filament/<Panel>/Widgets`, with shared bases in `app/Filament/Components/Widgets`, and are discovered per panel (ADR-44). Edition-scoped widgets resolve the current edition. Since SEMS-15 they carry no "(Rehearsal)" suffix, because the header band names the edition and the rehearsal band marks a rehearsal. Queues, standings and the release status widget poll every 15 to 30 s, the rest load once. A widget re-checks its policy in `canView()` and when loading data and fails to an empty state.

| Panel | Widgets, in their order on the dashboard (SEMS-15) |
|---|---|
| jpg | Health summary (reading rows, poll 30 s), release status, submissions over time (line), edition overview, users by role, recent audit activity |
| ssg | Event status overview (reading rows), upcoming releases, standings by department (bar), results by state (bar, Approved and Locked only), edition overview. Awaiting results was removed in SEMS-81 (D216) |
| coa | Queue overview with the age bands (reading rows, poll 15 s), final deliberation (full width, not polled, SEMS-51), judged events awaiting lock, recent decisions, decisions over time (bar) |
| tvp | Needs coverage and Ready for a pubmat (reading rows, sort 5 and 7, SEMS-81, D228), Today's points (SEMS-73), release status, upcoming releases, standings preview, recent results |

**Form and table rules.** Forms are titled Sections with an icon and a description, two columns with explicit spans, no orphan cell, helper text, placeholders and units. Tables use enum-backed badges with colour and icon (`HasColor`, `HasIcon`, `HasLabel` on the enum), a description under the primary column, toggleable secondary columns, a deliberate default sort and an empty state with an icon.

## Scoreboard redesign of the public page and the PWAs (TB-11)

**Brief.** Sports scoreboard feel for the public page (bold tabular numerals, rank first, lane-line rules, bib plates, a live "updated" stamp) and the same language, calm and plain, in the two PWAs. English only, plain direct copy. It must never feel like a generic card dashboard.

**One token source for the PWAs.** `frontend/packages/ui/src/tokens.css`. Per-app accent through `data-app="volunteer"` (green-led until SEMS-44, the tabulator navy since D63) or `data-app="judge"` (gold-led) on `<html>`, hooks `--sems-app-accent`, `-ink`, `-soft`, `-hover`, `-edge`, `-text`. Added tokens: lane rule `--sems-lane`, plate `--sems-plate` and `--sems-plate-ink`, numeral scale `text-score-md|lg|xl` (28, 40, 64 px, tabular), motion `ease-sems` and 120, 180, 240 ms. All new pairs are asserted in `tokens.test.ts` (accent ink on accent 7.5 to 9.7, plate ink 15.6 to 17.7). The weakest point is the gold fill on white (2.52:1), identified by its label (7.5:1) and dark edge. In TB-11 the public page kept its own `--pub-*` set in `public-theme.css` with the same hex values. Since SEMS-15 the colours live in `frontend/packages/ui/src/palette.css`, which `tokens.css` and `public-theme.css` both import, and `--pub-*` keeps only layout, size and motion values and aliases of the palette.

**Component vocabulary** (`@sems/ui`): `Wordmark`, `ScoreNumeral`, `RankPlate` (leader, tie), `LaneList` and `LaneRow` (rows separated by lane rules instead of cards), `PageHeader`, `SyncPill` (queued, sending, synced, failed, conflict; icon, words and colour), `OfflineBanner`, `InstallPrompt`, `ErrorState`, `OfflinePage`, `SkeletonRows`, `ConfirmDialog` (states the consequences, double-tap guard), `PasswordInput` (a password field with an eye button named "Show password" or "Hide password" with `aria-pressed`, hidden by default and hidden again when the field is cleared; used on the volunteer sign-in and change-password screens, SEMS-65). `Card` defaults to the lane look.

**Public page** (`/`, Inertia `Ranking`): header with wordmark and theme toggle, the leaderboard first (rank plate, department bib plate, points, movement in words, leader on the gold lane, explicit tie notes), a By event view from the per-event ranks in the recent results, a timeline of recent results, how results are verified and released, partners, FAQ, footer. SEMS-15 removed the ticker, the By event view and the partners section and rebuilt the page as the infield track. The current page is described in [14-public-ranking.md](14-public-ranking.md). TV mode (`?tv=1` or the toggle): large type, clock and updated stamp, no navigation. Subtle motion (row reorder 240 ms, points tick 120 ms, transform and opacity only, off under reduced motion). States: not released, loading, stale, offline, fetch error, single department, ties, long names, very large numbers, final. The snapshot has no movement or per-event standings field: movement is derived in the client from consecutive snapshots.

**PWAs.** Wordmark header with an app label and one persistent sync pill; Volunteer: error prevention first (live ranking sentence, 56 px rank controls, review step, `ConfirmDialog` on send, photo size feedback); Judge: blind scoring first (range, step and weight visible, running total of the judge's own scores only, lock dialog that states the consequences). Both have a route-level offline page, a presentational install prompt (`beforeinstallprompt`), distinct manifest names ("SEMS Volunteer", "SEMS Judge") and distinct install icons. The favicon, the apple-touch icon and the install icons are the SEMS mark since SEMS-15 (D48), which replaced the NDDU seal as the browser favicon.

## The Infield design (SEMS-15)

As built on branch `feature/SEMS-15-improve-overall-design`, 2026-10-26. The design system record derived from the shipped result is [../DESIGN.md](../DESIGN.md), and the product record that design work starts from is [../PRODUCT.md](../PRODUCT.md). This section states what the code does and links the files that hold the values. It does not repeat every hex value.

**Direction.** "Infield", an athletics track with bib numbers, on every surface. The owner chose it in SEMS-15.

| Element | What it is | Where |
|---|---|---|
| Infield | The NDDU green band and field: the public page lanes and header, the panel header band, the login band, the PWA header | `--sems-infield`, `--sems-infield-deep` |
| Lane lines | White rules on the infield, and lane-coloured rules between rows instead of cards | `--sems-infield-line`, `--sems-lane` |
| Bib plates | White plates with two pin holes at the top and at the bottom, carrying a department code or an organisation logo | `--sems-bib`, `--sems-bib-ink`, `.sems-bib-plate` in the panel theme |
| Lead | Gold, used only for the leader (the leading lane of the public page) or the next thing to do (the current step of a result path, the one primary action) | `--sems-lead`, `--sems-lead-ink` |
| Result path | Sent, Verified, Released as three numbered checkpoints on staff screens and in the volunteer app | Panels: "Result path on staff screens" above. Volunteer: `ResultPath` in `@sems/ui` |

**Tokens.** One palette for the public page and both PWAs: `frontend/packages/ui/src/palette.css`. It defines every `--sems-*` colour for light, for dark by system preference (`:root:not([data-theme='light'])`) and for dark by choice (`:root[data-theme='dark']`), and the per-app accents for `data-app="volunteer"` and `data-app="judge"`. `frontend/packages/ui/src/tokens.css` imports it and maps each token to a Tailwind colour (`--color-<name>`), next to the radius, shadow, type, numeral, motion and tap-size tokens. `resources/js/components/public/public-theme.css` imports the same palette. The panels do not load the palette. Their own `--sems-*` subset is in `resources/css/filament/panel/theme.css`, and the per-panel accent comes from `App\Shared\Filament\StaffPanel::accent()` through `PanelAccent`.

| Group | Tokens | Role |
|---|---|---|
| Ground | `page`, `surface`, `surface-raised`, `sunken`, `scrim`, `shadow` | Page, cards, raised and sunken areas, dialog backdrop |
| Text and lines | `fg`, `fg-muted`, `border`, `border-subtle`, `focus` | Body and secondary text, input outlines, hairlines, focus ring |
| Brand | `primary`, `primary-hover`, `primary-fg`, `accent`, `accent-fg`, `accent-ink`, `accent-bg`, `accent-soft-ink` | NDDU green actions, gold fills, gold as text (`accent-ink` and `accent-soft-ink` only) |
| Status | `danger`, `danger-hover`, `danger-fg`, `danger-bg`, `danger-ink`, `success-*`, `warning-*`, `info-*`, `neutral-*` | Badges, banners, errors. Each `-ink` is paired with its `-bg` |
| App accent | `app-accent`, `app-accent-ink`, `-soft`, `-hover`, `-edge`, `-text` | Tabulator navy in the volunteer app (`#243E64`, dark `#7FA6DB`, D63; the header band stays green), gold-led in the judge app |
| Scoreboard | `lane`, `plate`, `plate-ink` | Lane rules and rank plates |
| Infield | `infield`, `infield-deep`, `infield-ink`, `infield-muted`, `infield-line`, `bib`, `bib-ink`, `lead`, `lead-ink` | The Infield direction above |
| Panel only | `--sems-accent`, `--sems-accent-ink`, `--sems-accent-dark-tint`, `--sems-accent-tint`, `--sems-selection`, `--sems-selection-ink`, `--sems-scrollbar`, `--sems-rehearsal`, `--sems-rehearsal-hatch`, `--sems-rehearsal-plate`, `--sems-rehearsal-ink`, `--sems-rehearsal-line`, `--sems-infield-hover`, `--sems-infield-focus`, `--sems-lead`, `--sems-lead-ring`, `--sems-lead-ink`, `--sems-done`, `--sems-done-ink`, `--sems-topbar-input-icon`, `--sems-login-surface` | Organisation accent, selection, the rehearsal band, hover and focus on the green band, the result path checkpoints (`lead` for the current step, `done` for passed steps), the topbar input icon and the dark login surface |

`frontend/packages/ui/src/tokens/tokens.test.ts` asserts the contrast of each text pair at 4.5:1 or more (7:1 for the app accent ink and text, and for the plate, infield, bib and lead inks) and of each component pair at 3:1 or more (2.5:1 for the gold lead on the infield), in light, in dark by preference and in dark by choice, and that the light and dark sets define the same tokens. No test computes the contrast of the panel theme or of `PanelAccent`.

**Theme choice.** The public page and both PWAs store the light or dark choice in `localStorage` under one key, `sems.theme` (`THEME_STORAGE_KEY` in `frontend/packages/ui/src/theme/theme.ts`), with the values `light` and `dark`. With no stored value the page follows the system setting. `/theme-init.js` (`public/theme-init.js`, and a copy in `frontend/apps/{volunteer,judge}/public/`) runs in the `<head>` before the styles, sets `data-theme` on `<html>`, and sets the `theme-color` meta tags from their `data-light` and `data-dark` attributes. It is same-origin, so it passes `script-src 'self'`. The public page used `sems.public.theme` before SEMS-15: the script and `theme.ts` copy a stored `light` or `dark` from that key to `sems.theme` once and remove the old key. A storage error leaves the system setting in force. The panels keep Filament's own theme switch and do not read `sems.theme`.

### The SEMS mark (D48)

The Segment S is the S of SEMS drawn as a scoreboard digit, with the middle segment in gold. Its path data has one source, `frontend/packages/ui/src/components/brand/artwork.ts`: `SEMS_MARK` (view box 152 x 208, four body segments and the `lead` middle segment) and `SEMS_WORDMARK` (view box 746 x 208, the letters S, E, M, S, with the `lead` segment in the first S only). A horizontal segment is 32 units tall and a vertical one 35 units wide.

| File | Ground | Body | Middle segment | Use |
|---|---|---|---|---|
| `public/images/brand/sems-mark.svg` (256 x 256) | Transparent, for light grounds | `#0B5D33` | `#D99625` | The mark alone |
| `public/images/brand/sems-lockup.svg` (746 x 256) | Transparent, for light grounds | `#0B5D33` | `#D99625` | Filament `brandLogo()` |
| `public/images/brand/sems-lockup-dark.svg` (746 x 256) | Transparent, for dark and green grounds | `#E8EDE9` | `#D99625` | Filament `darkModeBrandLogo()`, the panel header band, the login band |
| `public/favicon.svg`, `frontend/apps/volunteer/public/favicon.svg` | Green tile `#0B5D33`, rounded (radius 48 of 256) | `#FFFFFF` | `#D99625` | Favicon of the public page, the panels and the volunteer app |
| `frontend/apps/judge/public/favicon.svg` | Gold tile `#D99625`, rounded | `#111111` | `#0B5D33` | Favicon of the judge app |
| `frontend/apps/volunteer/public/icon.svg` | Green tile, square | `#FFFFFF` | `#D99625` | Source of the volunteer install icons |
| `frontend/apps/judge/public/icon.svg` | Gold tile, square | `#111111` | `#0B5D33` | Source of the judge install icons |
| `public/favicon.ico` and each app's `favicon.ico` | Tile | as the tile | as the tile | 16, 32 and 48 px |
| `public/apple-touch-icon.png`, `public/icon-192.png`, `public/icon-512.png` | Tile | as the tile | as the tile | 180, 192 and 512 px |
| `public/images/brand/og-sems.png` | Infield green | | | `og:image` of the public page, 1200 x 630 |

The PWA install icons (transparent 64, 192 and 512 px, maskable, apple) are generated from each app's `icon.svg` by `@vite-pwa/assets-generator` with the minimal 2023 preset and the tile colour as background (`frontend/apps/*/pwa-assets.config.ts`). Every icon link carries `?v=3` so browsers fetch the new files ([../README.md](../README.md), troubleshooting). In code, the kit `Wordmark` (`@sems/ui`) and the public `Wordmark.vue` draw `SEMS_WORDMARK` with the body in `currentColor` and the middle segment in `--sems-lead` (`#D99625` light, `#E8B04A` dark).

**Usage rules as far as the artwork sets them.**

| Rule | What the shipped artwork and code do |
|---|---|
| Colours | The body is NDDU green `#0B5D33` on light grounds and `#E8EDE9` (or the current text colour) on dark and green grounds. The middle segment is gold in every version except the judge tile, where the tile is gold and the middle segment green. No other colour is used |
| Backgrounds | White or light page (`sems-lockup.svg`, `sems-mark.svg`), dark page or the NDDU green infield (`sems-lockup-dark.svg`, the kit wordmark in `infield-ink`), the green tile and the gold tile. No file places the mark on a photograph, a department colour or an organisation colour |
| Clear space | The mark and lockup files keep 24 units above and below the artwork, three quarters of a segment's height. `sems-mark.svg` keeps 52 units at each side, which centres the mark in a square, and the lockups keep none at the sides. On a tile the mark is 174.72 of 256 units tall in the favicon and 137.28 in the install icon source. No minimum clear space is set: OI-89 |
| Minimum size | The smallest shipped raster is the 16 px favicon (tile version). The smallest wordmark drawn in code is 14 px tall (`.pub-footer-credit .pub-wordmark`, 0.875rem). The panel band draws the lockup at 24 px (28 px from 64rem) and the login at 36 px. No minimum size is set: OI-89 |
| Single source | The path data is not redrawn. Every SVG file and both `Wordmark` components use the paths of `artwork.ts` (D48) |
| Organisation marks | The NDDU seal and the SSG, COA, TVP and JPG logos are organisation marks, never the product mark (D48). They appear in the organisations section of the public page, on each panel's login and in each panel's header band, and not in the volunteer or judge app |
| Misuse | No misuse list beyond the rules above can be derived from the artwork (for example stretching, outlines, effects, rotation, or another gold segment). It is OI-89 |

### Staff panels

The shell, login, rehearsal band, result path, reading rows and accents are described in "Staff panel polish (TB-11)" above, which was updated in place for SEMS-15. In short: the green header band carries the SEMS lockup, the organisation logo on a bib plate, the panel and organisation name and the edition. COA opens on the verification queue and TVP on the live feed, and their dashboards moved to `/tabulator/dashboard` and `/publication/dashboard`. SSG yellow is never text. Filament `spa()` stays off.

### Volunteer and judge apps

| Area | Volunteer | Judge |
|---|---|---|
| Header | The kit `AppShell` on the infield with the wordmark and the app label, also on the sign-in screens | Same |
| Rehearsal | One marker: a hatched rehearsal `Banner` from `GlobalBanners.vue` | None. The judge app shows no rehearsal marker |
| Connection | Plain text in `ConnectionBadge.vue`: "Live", "Connecting", "Not live", "Checking often", with the reason in a tooltip and for screen readers | One status signal: a failing send shows in the header sync pill and one banner. The judge `ConnectionBadge.vue` was deleted |
| Main task | The result form puts the ranking first and is place-first: "Go down the sheet. For each place, tap the team that finished there. Tap two teams on one place for a tie." | The entry screen is a score sheet, one row per criterion with its weight, that keeps the weighted total on the first screen. The total reads "out of" the real maximum, the sum of the round's criterion weights (100 when the weights total 100), instead of a fixed "/ 100" (`TotalMeter.vue`, `weighted.ts`) |
| Progress | `ResultPath` on the event card, in the history and in the result form, also for a result that is not sent yet (no checkpoint done) | "Send now" (disabled while offline) and "Last sent" in the outbox |
| Send copy | The send step says "You can change it for 10 minutes after it is sent" (`EDIT_WINDOW_MINUTES`), where it used to say a sent result cannot be taken back | Review has one gold primary action |
| Privacy notice | A blank notice shows "The privacy notice is not available yet" with "Ask SSG to add it, then tap Try again." and cannot be accepted (`PrivacyView.vue`). A volunteer cannot get past this step while the notice is empty (OI-90) | Same, in the judge `PrivacyView.vue` (OI-90) |
| Sign out | `danger-outline` button behind a `ConfirmDialog` | `secondary` button with danger-coloured text and an icon, behind a confirm dialog |
| Kit changes | Stepper labelled through `aria-labelledby`, hints at 16 px, a visible border on secondary buttons, Locked in a neutral tone, a hatched rehearsal `Banner` | Same kit |

Not verified on any surface: real phones, screen readers, sunlight, keyboard-only use and 200% zoom.

## Laptop layout of the PWAs (SEMS-35)

D60. Below 1024 px (`lg`) both apps render exactly as before, except the side rail, which takes the place of the bottom bar from 768 px (`md`, D124) so a laptop at 125 to 150 percent display scaling gets it. From 1024 px:

| Area | Volunteer | Judge |
|---|---|---|
| Shell | `AppShell`: header row and page at 72rem with 40 px gutters. Since SEMS-79 the page column beside the rail fills the width (grid `lg:grid-cols-[0_15rem_minmax(0,1fr)_0]`, it was held at 57rem), and the header inner is `lg:max-w-none` with a nav and `lg:max-w-6xl` without (D203). From 768 px a 15rem side rail replaces the bottom bar (the same `nav` element) and toasts drop their nav offset (D124) | Same kit |
| Navigation | Events, Queue, History, Account as rail rows, badge at the row end | Rounds, Unsent scores, Account as rail rows |
| Home | My events: the lane rows in two columns (`laneGridClasses`) | My rounds: the same two columns |
| Work screen | Result form (SC-VOL-04): an entries pane (alerts, ranking, who competed, scores) and a sticky pane (remarks, photos, Review, report a forfeit), both inside one `form`. The review step is capped at 42rem | Score entry: a criteria pane and a sticky pane (total, save line, previous and next entry or review), the entry links stacked |
| Forms | Account and forfeit at 42rem | Account at 42rem |
| Sign in | `AuthFrame` is a centred card, 28rem; privacy 42rem; change password 28rem | Same; the PIN field keeps its phone size |
| Unchanged | Event detail, queue, history and not found use the wider column as they are | Round, review and lock, unsent scores, not found |

Kept from the phone: DOM order (the rail is reached by Tab after the page), touch sizes, focus rings, safe areas, the result path, the blind score sheet (no extra data on a wide screen). Not built, because the owner chose the smaller scope on 2026-11-10: the `Sheet` as a centred dialog (no screen uses `Sheet`), the event detail split, one-line queue and history rows, a sticky lock pane on review (OI-151). Seen in headless Chrome at 390, 768, 1280, 1366 and 1920 px, light and dark, 200% zoom and reduced motion, not on real laptops, touch laptops or tablets (OI-150).

## Overall scoring screens (SEMS-18)

As built on branch `feature/SEMS-18-accumulated-vs-percentage-interface`, 2026-11-02. The rule is D51 and FR-SCR-019, FR-SCR-020 and FR-SET-010 in [02-functional-requirements.md](02-functional-requirements.md). The formula and its defaults are ASSUMED (A17 to A20) until SSG and COA confirm them (OI-99). An Accumulated edition looks exactly as before on every surface below.

| Surface | What changed |
|---|---|
| SSG "Overall scoring" page (SC-SSG-12) | `/organizer/overall-scoring`, Edition group, between "Editions" and "Tie-break rules" |
| SSG edition list | A toggleable "Overall scoring" badge column, tooltip "Set on the Overall scoring page" |
| Staff standings (COA, SSG, TVP) | In Percentage mode: a callout, an "Overall score" column and a breakdown by category |
| SSG dashboard chart | "Official overall score by department" in Percentage mode |
| TVP standings preview widget | The points column reads "Overall score" in Percentage mode |
| Public page and TV mode | Lanes, scale, gaps and the race sentence run on the overall score in percent |

**SSG "Overall scoring" page (SC-SSG-12).**

- The subheading names the edition. With no active or selected edition the page shows "No edition" and nothing to save.
- "Method" section: a radio "Overall scoring method" with "Accumulated points" and "Percentage-based", each with its description.
- "Category weights" section, shown only for Percentage: a repeater of a category select and a weight with a `%` suffix (placeholder 25.00, 0.01 to 100, step 0.01), "Add category", and a running line "Total: x of 100.00 percent.".
- "Save overall scoring" (also Ctrl or Cmd+S) calls `SaveOverallScoringAction`, which checks every rule again (FR-SET-010). A refusal from the Action shows as a problem notification, and a success as "Overall scoring saved".
- After the first approved final ranking of the edition a "Locked" section shows "The overall scoring method and weights are locked because a result of this edition is approved." and "Published numbers never change silently. Ask COA if the method must change.". The form is read-only and there is no save button.
- Only SSG saves. The setting is not on the edition create and edit form, so the page is its only writer.

**Staff standings pages (SC-COA-03, SC-TVP-03, the SSG "Standings" page).** In Percentage mode:

- an info callout "Percentage-based overall scoring" explains the method in one paragraph;
- an "Overall score" column (for example "43.75 %") comes before "Points", which keeps the raw points;
- the breakdown modal lists "By category" first, one line per weighted category, for example "Sports (weight 25.00 %): 5000.0 points, category score 100.00 %, adds 25.00 %", then "By event" as before.

The page now forgets its cached standings when the Official or Projected tab changes, so a tab never shows the other view's rows.

**Public page and TV mode (SC-PUB-01).** In Percentage mode:

- the lanes, the bib positions and the scale run from 0 to the leader's overall score, in `%` with two decimals, and the count-up and the "+" flags count in percent;
- a gap reads "6.25 % behind", and a level row "Level on score";
- the race sentence reads, for example, "Black Manta Rays lead Red Lions by 6.25 percentage points.", with the line "Percentage-based standings. Each category is worth a set share of 100 percent, and the category winner earns all of it." under it;
- the lane meta keeps the raw points ("554.0 points.");
- the tie note reads "X and Y are tied on the overall score and every tie-break rule. COA will decide.".

The snapshot fields behind this are in [14-public-ranking.md](14-public-ranking.md). Since SEMS-80 a public category view ranks by raw category points in a percentage edition too (SC-PUB-02, D211).

Not verified: the SEMS-18 screens in a real browser, on real phones or on a TV. The Livewire page, the staff pages and widgets and the public page components are covered by tests ([20-testing.md](20-testing.md)).

## Public schedule (SEMS-45)

As built on branch `feature/SEMS-45-add-schedule-page`, 2026-11-12. The rule is D64 and FR-PUB-015 in [02-functional-requirements.md](02-functional-requirements.md). The page is SC-PUB-03 at `/schedule`. The design reuses the Infield tokens with no new ones; see "Schedule lanes" in [../DESIGN.md](../DESIGN.md).

| Part | As built |
|---|---|
| Page | Inertia page `Schedule`, a read-only list of every session of the first public candidate edition. A closed edition shows a Final tag. Before a real edition exists the page shows an empty state |
| Head | Shared `PublicHead.vue` for both public pages. Title "{edition name} schedule" |
| Days | Grouped by Manila date, "Day N" from `day_number` when set. The page opens on today, else the next day with sessions, else the first day. The selected day is a white bib plate with `aria-pressed` |
| Filters | Team and category selects, 44 px, run in the browser and kept in the URL query (`day`, `team`, `category`). Unknown values are ignored. No venue filter, TV mode, calendar export or reminders |
| Row | Time (24-hour, Manila), event as h3, category, venue, duration (end minus start) and teams. "Venue to be announced" and "End time to be announced" fill the gaps |
| Teams | Listed only when not every team is entered: a bib chip with the code plus the squad name. A line above the list says "All N teams take part unless a session lists its teams." "Teams to be announced" for a scored event with no entry. ", not scored" follows the category of an unscored event |
| Matchup (SEMS-59, D116) | A session that lists exactly two teams reads as a matchup under its event and round label ("Elimination Day 1 · Game 1"): home logo, code and squad name, a muted "vs" ("against" for screen readers), then the away side mirrored. Below 640 px each side stacks its 3rem logo over the code and squad name; from 640 px the logos (2.75rem) sit beside the names and the line is at most 34rem wide. A done game dims its logos. Other listed teams show a 2rem logo before their bib chip |
| Team logos (SEMS-59) | `TeamLogo.vue`: the department logo on a circular bib-white plate, 1 px `border-subtle`, the small plate shadow, fixed width and height so nothing shifts, `aria-hidden` because the code and squad name sit beside it. A missing or broken logo shows the team code on the same plate. The standings lanes show it before the squad name at 1.75 times the team name size (it scales with TV mode); the mystery bibs of an anonymous curtain show none |
| Look | Since the SEMS-45 redesign, the varsity programme of [../DESIGN.md](../DESIGN.md): ink on paper, double programme rules, ticket-stub rows with a dashed perforation, and an ink plate for the chosen day |
| Wide layout | From 1024 px each row is time, event with its category (and teams when listed), venue in its own column, then the status tags |
| Markers | Recomputed every 60 s from the clock: Done, Now, Started and gold Up next. A "Rescheduled" tag shows the latest change time made from the first day of the edition. No polling; viewers reload |
| Navigation | A "Schedule" link in the landing nav (`aria-current="page"` on the schedule), no TV mode link on this page, and a "Public pages" list in the footer. The nav stays at the top while the page scrolls on every width, and section anchors land below it (SEMS-65); TV mode has no nav |
| Accessibility | `<time datetime>` on every time, h1 page title, h2 day, h3 event. Motion is transform and opacity only |

Seen in headless Chrome with device emulation at 320, 360, 390, 414, 768, 834, 1024, 1280, 1366, 1440, 1920 and 2560 px, phone and tablet landscape, light and dark, 200% zoom, reduced motion and TV mode at 1920 by 1080: no horizontal scroll, layout shift at most 0.015, no console error, no touch target under 44 px. Not verified: a screen reader, Safari and Firefox, real phones in sunlight, notched safe areas and the venue TV (OI-156).

## Score sheet and consolidation board (SEMS-50)

The owner asked for judging "like MS Excel" when all teams perform at once, and for one COA page that shows the progress and the points of every event (D67). Both follow the COA 2026 workbooks in `docs/coa-excel` (kept out of git, D68).

| Screen | Layout |
|---|---|
| Judge score sheet (`/judge/rounds/{id}`, SC-JDG-03) | One sheet in the judge scoreboard style (DESIGN.md, "Judge app: the scoreboard"), laid out by width. From 1024 px it is a ruled table in one panel: a header strip with "Score sheet", the scale and "1/5 entries scored" with a gold bar and the save line, a sticky header row, a frozen first column (position plate, team chip, name), one column per criterion headed by its name and "Out of 10 · 40% of total", under a header line "Score every criterion out of 10, not out of its weight", and "Your total" in large scoreboard numerals over "/100", or "1 of 3 scored" and "Not started" in muted ink. The sheet scrolls inside its panel on long rounds. Below 1024 px each entry is its own panel: position, chip, name and total on top, then one labelled plate per criterion, with no sideways scroll down to 320 px. A score is a white digit plate, an empty score a dashed dark slot, the plate being typed in turns gold. Each cell is a text input with `inputmode="decimal"`, a muted "/10" (the scale maximum) beside it, an accessible name "CEAT Engineering, Technique, out of 10, 40% of total", and `aria-invalid` with an `aria-errormessage` line under a bad cell. One live line under the sheet explains the keys or counts the invalid cells. The review screen (`/judge/rounds/{id}/review`) uses the same layout read only, with a change or score button per entry |
| COA consolidation board (`/tabulator/consolidation`, SC-COA-08) | Official and Projected tabs, a callout that says what each view counts, then one table: an Event column with the category under it, a Status badge (green for approved and locked, red for rejected, amber for waiting, grey for no result), and one column per team in overall order with "1st, 10.0". A total row closes each category with each team's category place and points, and the last row is the overall standing (with the overall score in a percentage edition). **Judge totals** opens each judge's scores and total for a judged event. The table polls every 10 seconds |

Not done: column resizing, formulas, and range copy and paste. The board exports as CSV, XLSX or PDF since SEMS-53.

### Final deliberation (SEMS-51)

After every scored event is locked, COA runs one final deliberation per edition and records guideline deductions per team and event (D79 to D86). Since SEMS-72 every deduction comes from an SSG deduction report that COA approved (SC-SSG-19, SC-COA-13, D167 to D170): the board has no Record deduction action. Only a user with `standings.deliberate` (the tabulator role) sees the widget and the controls.

| Screen | Layout |
|---|---|
| Final deliberation widget (`/tabulator/dashboard`, sort 5, right after the queue overview) | A full-width callout "Final deliberation: Not started", "In deliberation" or "Finalized", with the status icon and colour. The text says who started or finalized it and when (Manila time) and how many deductions count, or, before the start, the first reason the start is not yet possible ("Chess is not locked. Lock every scored event first."). Actions: **Start final deliberation** (disabled with the blocking reason as tooltip until it can start), **Finalize deliberation** while in deliberation, and **Open the consolidation board** once started. Not polled |
| Consolidation board (`/tabulator/consolidation`) | A deliberation callout above the view callout. On Projected while in deliberation it reads "Deliberation in progress, deductions not yet official". On Official it reads "N deductions are pending, not yet official". Header actions: **Start final deliberation**, **Deduction reports** (since SEMS-72, a link to the review with the pending count; it replaces **Record deduction**), **Remove deduction** (pick an active deduction, say why), **Deductions** (a modal list such as "BC, Basketball: less 3.0. No formal shoes"), **Finalize deliberation** (a modal that lists every active deduction, a note of at least 20 characters and the button **Finalize and lock**) and **Export** |
| Tally view (SEMS-72) | A compact section under the view callout with **Apply deductions** and **Apply additions** toggles, both on. A callout names the combination: "Tally with deductions and additions" (info) or "Preview: tally without deductions", "without additions" or "without deductions and additions" (warning, "Computed on this screen only to compare. Nothing is saved, published or sent"). Finalize is disabled with a tooltip while a report is pending (D169, D170) |
| Board cells with a deduction | "1st, 10.0, less 2.5 = 7.5": place, raw points, deduction and adjusted points. When the adjusted points fall below zero after a reopen the cell ends with ", deductions exceed points". The place never changes. Category total rows, the category place and the overall row use adjusted points |

| Status | Look |
|---|---|
| Not started | Neutral gray, pause icon. Start is the only action |
| In deliberation | Warning colour, scale icon. Record, remove, list and finalize are shown |
| Finalized | Success colour, lock icon, "Finalized by <name> on <date and time> Manila time". Start, record, remove and finalize are gone. The list stays readable |

Reasons, team names and event names render as text, never as HTML. The board export carries the adjusted cells.

The Finalize modal also lists every active addition ("BC, Best Debater on 2026-12-13: +7.5") under the deductions, or "No addition was recorded.", because Finalize freezes them too (D88). The finalized text reads "Every deduction and addition is locked".

### Additions (SEMS-52)

SSG decides a special award or a daily ranking off-system and COA encodes it (D87). An addition adds to the team total and the overall order only, never to an event, a category, a place or a medal (D90). Only a user with `standings.award` (the tabulator role) sees the page.

| Screen | Layout |
|---|---|
| Additions page (`/tabulator/additions`, Results group, after the standings) | Subheading with the edition. A table: Day, Title (with the note under it), Team, Event ("Standalone" when none), Place ("-" when none), Points, Status (Active or Removed badge with an icon, the removal reason under it). Newest day first, 25 rows a page. Filters: Active only (on by default), Day, Title, Team, Event. Empty state "No additions yet" |
| Record addition (header action) | Title (3 to 100 characters), Team, Points (at most one decimal), Day (Manila date, default today, inside the edition and not after today), optional Event (the team must have a place in its official result), optional Place, optional Note (up to 500 characters) |
| Record ranking (header action) | Title, Day, then one repeater row per team of the edition (team code as the row label) with Place and Points. A team that gets nothing is removed from the list. Ties are allowed. Nothing is saved if any row is refused |
| Remove (row action on an active addition) | A reason of 10 to 500 characters. The row stays, marked Removed |
| Export (header action) | The usual export of the table as shown (report kind `additions`, tabulator only) |
| Consolidation board | An "Additions" row above the overall row when any team has one, with each team's additions figure or "-". The overall row shows the total with additions |
| Standings page | An "Additions" column before Points when any team has one. **Breakdown** lists the event lines, then "Additions, added to the total only" with one line per awarded day, then "Total: N points" |

| State | Look |
|---|---|
| Open (edition active, deliberation Not started or In deliberation) | Record addition, Record ranking and Remove are shown |
| Frozen (deliberation Finalized) | A success callout "Additions are frozen" with who finalized it and when. Every write control is gone. The table stays readable |
| Closed (edition not active) | A gray callout "Additions are closed". Every write control is gone |
| Refused | The danger notification with the reason, for example "That team already has an active addition with this title on this day." |
| Rehearsal | The rehearsal band of the panel, as on every page |

The figure is a plain number in tenths with its label, never a colour alone, and never a plus sign, so an export keeps it as a number (D94). Titles, notes, reasons, team and event names render as text, never as HTML.

### Awards (SEMS-69)

SSG sets up the awards of each event and COA assigns each winner in the final deliberation (D142, D144). Only a user with `standings.manage_awards` (the organizer role) sees the Awards resource, and only a user with `standings.assign_award_winner` (the tabulator role) sees the award winner actions.

| Screen | Layout |
|---|---|
| Awards (`/organizer/awards`, Results group, sort 7 after Public standings) | A table of the current edition sorted by event and title: Event, Title, Points, Winner (badge No winner yet, Assigned with the winner's name under it, or Archived). Edit and Delete show only on an award without an active winner that is not archived. Empty state "No awards yet" |
| New award and Edit award | One "Award" section: Event (a searchable select of the current edition's events), Title (3 to 100 characters), Points (at most one decimal, default 0, "Enter 0 to recognise the winner without points") |
| Award places and segments (SEMS-77, SC-SSG-24) | Event may be left empty for an award of the whole edition ("Whole edition, no event"). Points becomes "Points of the 1st place". "More places" adds places 2 to 5, each with points no higher than the place above. "Best in segments", shown only for a pageant event, links its segments with weights that total 100. A title already used in the edition is refused: "This edition already has an award named X. Give each award its own title, for example with Ginoo or Binibini." |
| Delete | Deletes an award that never had a winner ("Award deleted"), else archives it ("Award archived") |
| Assign award winner (consolidation board header action, In deliberation only) | Award (the open awards without a winner, "Chess: Best Debater (+75.0), no winner yet"), Team (only the teams with a place in the award event's official result), Winner (toggle: The team, One person, Several people; D147), Winner name for one person (3 to 100 characters, helper "Shown on the public page after release."), Winner names for several people (2 to 10 tags of 3 to 100 characters, Enter after each). The team shows no name |
| Place (SEMS-77, Assign award winner) | A Place select of the open places with their points, shown when the award has more than one place. Helper "A Best in award suggests its places on the Pageant monitor. Confirm each place here." For a whole-edition award every team of the edition is eligible and the award label says "Whole edition" |
| Remove award winner (board header action, In deliberation only) | Award winner (the active winners) and a reason of 10 to 500 characters |
| Award winners (board header action with a count badge, from In deliberation on) | A read-only list of every open award: "Event: Title (+points), TEAM, Name" or "no winner yet" |
| Finalize modal | The award list follows the deductions and additions, or "No award is set up for this edition." |
| Additions page | An Award winner column (also in the export). An award-linked addition has no Remove action |

Titles, names and reasons render as text, never as HTML. A refusal is the usual danger notification, for example "Best Debater already has a winner. Remove it first."

### Standings curtain (SEMS-56)

SSG hides the public standings for the final reveal and reveals them (D101 to D107, D141). Only a user with `publicranking.curtain` (the organizer role) sees the page. The tabulator panel has no such page since SEMS-68.

| Screen | Layout |
|---|---|
| Public standings page (`/organizer/public-standings`, Results group, after the Standings and before the Result monitor) | Subheading "Hide the public standings for the final reveal, then reveal them. Releases keep running behind the curtain." One callout with the state below |
| Hide standings or Edit curtain (header action) | A modal "Hide the public standings" or "Edit the curtain": What the public sees (Curtain or Anonymous, each with a one-line description), Headline (3 to 80 characters, filled with "Standings are hidden for the final reveal" the first time), Message (optional, up to 500 characters, line breaks kept), Reveal automatically at (optional, Manila time, minutes only). Submit "Hide standings" or "Save curtain" |
| Schedule the curtain (header action, SEMS-73, D177) | A modal: switch "Hide after the last scored event of the day is final", optional "Or hide every day at" (Manila time), What the public sees, Headline, Message and "Link to the official results". The Hide form gains the same link field, prefilled from the schedule. A second callout reads "End-of-day curtain scheduled" with the triggers, or "No end-of-day curtain is scheduled". The callouts refresh at once after Hide, Reveal or a schedule save |
| Reveal now (header action, while hidden) | A confirmation modal "Reveal the standings of {edition}" naming the mode: "Now hidden in Curtain mode. Everyone sees the full current standings within a minute." Submit "Reveal now" |
| Release status widget (publication and admin dashboards) | While hidden, a warning row first: "Public standings", "Hidden (Curtain)" or "Hidden (Anonymous)", and "Reveal at 14 Dec 2026, 16:00 Manila time." or "SSG reveals them from the organizer panel." (the organizer panel label) followed by "Do not post the standings until they are revealed." |

| State | Look |
|---|---|
| No public edition | A warning callout "There is no public edition" and no action |
| Shown | An info callout "The public standings of {edition} are shown" and Hide standings |
| Hidden | A warning callout "Hidden: Curtain" or "Hidden: Anonymous" with the headline in quotes and "Reveals automatically at {time} Manila time." or "Reveals when you press Reveal now.", then Edit curtain and Reveal now |
| Refused | A danger notification with the reason (for example "The reveal time must be in the future."), nothing saved. Six changes a minute per tabulator at most ("Too many changes") |

The headline and message render as text, never as HTML. Who hid or revealed, and when, is in the audit log (D105).

The public side (SC-PUB-01 and TV mode) is in [14-public-ranking.md](14-public-ranking.md#page-behaviour): the curtain with its countdown, the anonymous lanes with mystery bibs, and the reveal.

## View as and error pages (SEMS-57)

A `super_admin` can view SEMS as another active staff account to support them (D108 to D111). Signed-in users who open a panel they cannot enter, and every web error, get a styled page (D113).

| Screen | Layout |
|---|---|
| View as (row action on Staff users, `/admin/staff-users`, SC-JPG-02) | `ViewAsTableAction` on `UserTable`, visible only to a `super_admin`. On a refused row it is disabled with the policy's reason as tooltip: "This is your own account.", "A super administrator account cannot be viewed as.", "This account is not active.", "This account must change its password before it can be viewed as." or "Volunteer accounts sign in to the volunteer app, not a panel." |
| Confirmation modal | The plugin's incognito icon (`impersonate-icon`, also on the row action), "View SEMS as <name>?" and one line: "You act as this account, and every action is logged with your name." Confirming lands on the target's panel home (`StaffPanel::forRole()->homeUrl()`, then `PanelLanding` where one exists) |
| View as banner (D112) | Fixed at the top, 3.25rem, an ink `#111827` bar with a 1 px gold `#d99625` bottom rule, the plugin's incognito icon in a round translucent badge, "Viewing as" in 75% white, the name in bold (cut with an ellipsis when long), the role label in a translucent pill, and on the right one gold "Return to <impersonator name>" button with a back-arrow icon (`#d99625` with ink `#111111`, 44 px high, 2 px white focus ring). Under 40rem the role and the impersonator name hide ("Return"). An `aside` labelled "Viewing as another account", the text `role="status"`, the first focusable element on the page, never dismissible, hidden in print. View `resources/views/vendor/filament-impersonate/components/banner.blade.php`, data from `ImpersonationBanner` |
| Return | Back on Staff users (`/admin/staff-users`) with full rights |
| Wrong panel page (403) | `WrongPanelPage`, view `resources/views/errors/wrong-panel.blade.php`. Names the panel in its accent and the user's own role label: "This is the COA panel", "You are signed in as SSG officer, and this panel belongs to another team. Your work is in the SSG panel.", the COA logo plate, a lane arrow and the SSG plate ringed as "Your panel" on the card's infield field, a primary "Go to the SSG panel" and a secondary "Sign out". It never shows data of the refused panel. An inactive account or a volunteer with a web session is signed out and sees "This account is not active" or "Volunteers use the volunteer app" with a link to the public page or the volunteer app. A guest still gets the panel's login |
| Error pages 403, 404, 419, 500 | `resources/views/errors/{403,404,419,500}.blade.php` on one `layout.blade.php`: the SEMS lockup on the green band with a 4 px accent bar, a centred card that opens on an infield field with the code on a bib plate, one primary action (the viewer's own panel when signed in and active, else the public page), and "Error <code>. Reference <request id>" in small type. No trace, no failure detail. Light and dark follow `prefers-color-scheme` |

JSON and Livewire requests keep a plain 403. `api/*` keeps problem+json, and `staff/*` and `broadcasting/*` keep their plain 401. A 500 raised before the session starts, or with the database down, shows the public link and no banner (OI-202). The local check of each role, each wrong panel and each error page in light and dark, by keyboard and at 320 px, is not done yet (OI-203).

## Exports (SEMS-53)

Every exportable table has a grey **Export** header action (the result monitor has a **Result sheet** row action). It opens a small modal: CSV, Excel or PDF as toggle buttons, PDF first, plus From and To dates on the audit log. **Download** saves the file at once. A refusal shows the usual danger notification. The file holds the columns, rows, order, filters and search the table shows, never hidden or toggled-off columns.

The PDF is one layout in the infield world of DESIGN.md, `resources/views/reports/table.blade.php` with `styles.blade.php`:

- A running header (organisation name in infield green, report and edition on the right) and footer ("SEMS · Generated … by role", the band if any, "Page X of Y") on every page.
- A rule in the panel accent of the exporting role over an infield green line, then the masthead: the D58 organisation logo (or only the name), the organisation name, the report title in large ink, the subject line (the event of a result sheet), and a stamp: "Official record" in green or the band text in gold.
- A projected band ("PROJECTED, NOT OFFICIAL") and a rehearsal band ("REHEARSAL") in the gold warning tones, each with one line of explanation.
- A meta table on the surface tone: edition, filters, rows, generated at (Asia/Manila) and generated by (role label).
- The table: an infield green header that repeats on every page, zebra rows, no row split across pages, widths balanced from the content, numbers right aligned, rank centred and bold, line breaks kept. An empty table prints "No records".
- The verification record of a result sheet in a boxed list under the table, and "End of report · N rows".

Portrait for six columns or fewer, landscape above. The score sheet (SEMS-81, D222) always prints on US Letter portrait and adds a signature line per judge; every other report stays A4. DejaVu Sans (shipped with DomPDF) renders ñ and accents. Emoji print as missing glyphs (OI-173).

## Responsive pass (SEMS-58)

SEMS-58 did not run this pass: the agent session had no browser. It is the owner's step, by hand on Herd in Chrome DevTools (device toolbar, Rendering for dark and reduced motion, Performance for the vitals), and it is open as OI-209. Write "Pass" or what failed in each cell.

| Surface and pages | 320 px | 375 px | 768 px | 1024 px | 1440 px | Light | Dark | Keyboard only | Reduced motion |
|---|---|---|---|---|---|---|---|---|---|
| Every panel: sign-in, Change password, wrong panel page, error pages 403, 404, 419, 500, View as banner | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Admin (`/admin`): dashboard, System health, Staff users, Backups, Failed jobs, Audit log, Branding | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Organizer (`/organizer`): dashboard, events list and form, Sessions calendar, Result monitor, Standings, Overall scoring | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Tabulator (`/tabulator`): dashboard, verification queue, result review, Standings, consolidation board with final deliberation, Additions, Volunteer accounts | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Publication (`/publication`): dashboard, live feed, Standings | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Volunteer app: Login, Change password, My events, event detail, result form with photo, submit review, Queue, History | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Judge app: PIN login, assigned events and rounds, score sheet, review and lock, Unsent scores | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Public page `/` | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Public page `/` in TV mode (`?tv=1`) | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |
| Public schedule `/schedule` | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked | Not checked |

### TV mode checks (SEMS-66)

The SEMS-66 session had no browser, so none of these was run (OI-217). Check on the venue TV or a laptop on Herd with Chrome DevTools, and write "Pass" or what failed. Each slide plays for its duration (Standings 25 s, Latest results 15 s, SEMS introduction 10 s, Official partnership 10 s, Made by JPG 8 s, an image 10 s, or the override), then turns to the next with the page turn of D132 (900 ms wipe and ink rule, content rising after). The controls are Previous, Pause or Play, Next, "Slide N of M", Full screen and Exit TV mode; Space, Left, Right and Escape work from the keyboard.

| Check | 1280 x 720 | 1366 x 768 | 1920 x 1080 | 2560 x 1440 | 3840 x 2160 |
|---|---|---|---|---|---|
| Every slide fits without scrolling, light | Not checked | Not checked | Not checked | Not checked | Not checked |
| Every slide fits without scrolling, dark | Not checked | Not checked | Not checked | Not checked | Not checked |
| Reduced motion: instant cut, no race-in, no progress bar | Not checked | Not checked | Not checked | Not checked | Not checked |
| Keyboard only: controls reachable, focus visible, rotation holds on focus | Not checked | Not checked | Not checked | Not checked | Not checked |
| Curtain up: Standings shows the curtain, Latest results is skipped | Not checked | Not checked | Not checked | Not checked | Not checked |
| A 1920 x 1080 image slide fills the screen; a broken image is skipped | Not checked | Not checked | Not checked | Not checked | Not checked |
| Coming up (SEMS-80): six sessions fit with long names and both tags; the empty message | Not checked | Not checked | Not checked | Not checked | Not checked |

| Soak | Result |
|---|---|
| 30 minutes of playback: slide times stay on schedule (no drift) | Not checked |
| 30 minutes of playback: JS heap and DOM node count do not grow (Performance monitor) | Not checked |
| Screen Wake Lock keeps the screen on; full screen enters and leaves | Not checked |

Core Web Vitals and feel, measured on `/`, `/schedule` and both apps (OI-209):

| Target | Value | Measured |
|---|---|---|
| Largest Contentful Paint (LCP) | 2.5 s or less | Not checked |
| Interaction to Next Paint (INP) | 200 ms or less | Not checked |
| Cumulative Layout Shift (CLS) | 0.1 or less | Not checked |
| Time to First Byte (TTFB) | 0.8 s or less, on the host (Herd times measure the local workers) | Not checked |
| Tap feedback | Visible within 100 ms | Not checked |
| Layout shift on load | None | Not checked |
| Touch targets | At least 44 px | Not checked |

## Match settings, period scores and the league final (SEMS-78)

As built on branch `feature/SEMS-78-bracket-corrections`, 2026-12-03. The rules are D192 to D199 and FR-EVT-030, FR-SCR-042 to FR-SCR-046, FR-VOL-023, FR-VOL-024 and FR-TVP-011 in [02-functional-requirements.md](02-functional-requirements.md).

| Screen | As built |
|---|---|
| Organizer event form (SC-SSG-26) | "Grand Final Reset" under Competition format, shown for double elimination only. A "Match scores" section with the description "The score of each period of a match, such as sets, games, quarters or innings. Volunteers enter them, and the winner is filled in from them. Staff and The Voice see them; the public site never does." Periods per match (helper "0 keeps the single score per side. Volleyball 3, basketball 4, pickleball 4."); the other fields show only when it is above 0. "One place per college" in Scoring policy |
| Event page (all panels) | Grand Final Reset (double elimination only), Match scores and One place per college as text entries |
| Bracket page, round robin and final | The league matrix, round grid and league table, then the Final under the league with "League rank 1" and "League rank 2" or "Waiting for the league tie". COA gets "Settle league tie" while the Final waits for the tie |
| COA review page (SC-COA-19) | A "Match score" line when the match has periods, and each entry's score followed by its periods |
| Publication result feed (SC-TVP-08) | The score line as the description under a match result |
| Volunteer match form (SC-VOL-10, `MatchFields.vue`) | Period fields per side named "{side}, {Set 1}", the match score and the winner from the shared `match.ts` rule, a hint when the scores make a draw or name a winner, and the remarks error "The result differs from the set scores. Give the reason in the remarks." |
| Volunteer review and history (SC-VOL-06, SC-VOL-08) | The score line under the match, and every history row with the event, round, both team names and score line |
| Public schedule (SC-PUB-03) | Labelled entries read "CODE (label)" in the matchup sides. No score anywhere |

Not checked by hand: these screens at phone and laptop width in light and dark (OI-282). Vitest covers the period fields, the winner rule, the payload and the history rows.

## Judge setup corrections (SEMS-79)

As built on branch `feature/SEMS-79-judge-setup-corrections`, 2026-12-03. The rules are D201 to D204 and D208, and FR-JDG-024 to FR-JDG-026, FR-SCR-047 and FR-SCR-050 in [02-functional-requirements.md](02-functional-requirements.md).

| Screen | As built |
|---|---|
| Judging setup form (SC-SSG-28) | "Score out of the weight" with the help "On: each criterion is scored from 0 up to its weight, so a 40 percent criterion is scored out of 40, and the total is the sum. Off: every criterion uses the maximum below." On hides Maximum. "Score increment" replaces Step. The Criteria description adds "Scored out of the weight, each weight must be a multiple of the score increment." The form alone uses `sems-roomy-form`: 2rem gaps, labels and inputs at text-base, descriptions at text-sm |
| Judge score sheet (SC-JDG-03, SC-JDG-07) | Each column under the criterion reads "Out of 40 · 40% of total", and the intro reads "Score each criterion out of its weight." The total is the plain sum out of 100 |
| Judge score entry (SC-JDG-04, SC-JDG-07) | Each field reads "Technique (out of 40)", and a value above it names the criterion |
| Judge review (SC-JDG-05, SC-JDG-07) | Each score reads out of its maximum, "34.0 /40" |
| PWA shell (both apps) | From 1024 px the page column fills the width beside the 15rem rail (D203) |
| Deduction report form (SC-SSG-27) | "Take the points from": One event or Category total. Category total shows Category, the teams entered in its scored events, and hides Round and Kind |
| Ranking modal on Additions (SC-COA-20) | Every team listed, place optional, "Same points for every team" with the help "Optional. Fill it to give every listed team these points, for example 200 for a WOW award. Leave it empty to enter points per team." |
| Paper tally form (SC-COA-21) | "Technique (out of 40)" with the field capped at 40 |
| Standings breakdown | A "Category deductions" section by day (D205) |

Not checked by hand: these screens at 390, 768, 1280 and 1536 px in light and dark (OI-287). Vitest and Pest cover the labels, the caps and a hostile criterion name.

## Public page corrections (SEMS-80)

As built on branch `feature/SEMS-80-public-page-corrections`, 2026-12-03. The rules are D210 to D214 and FR-PUB-026 to FR-PUB-028, FR-AUD-004 in [02-functional-requirements.md](02-functional-requirements.md).

| Screen | As built |
|---|---|
| Public standings (SC-PUB-01, SC-PUB-02) | With the filter on, a wrapping button group reusing the race mode buttons (`aria-pressed`, group label "Rank the teams by category") sits above the lanes. A category view keeps the lanes, shows the note "Ranked by released Sports points only, after deductions. Special awards and daily rankings are not counted here." in muted ink at 60ch, and hides the race chart, the movement flags and the events and medals text |
| TV Coming up (SC-PUB-04) | A programme page under the masthead: "Coming up" in the slide title style, then ruled rows with the Manila time in Big Shoulders tabular figures on the left and the event, label and venue on the right, with outlined "Under way" and "Closed to the public" tags. No gold, glass or glow; vh sizing like the other slides; one column below 48rem |
| Staff standings (SC-SSG, SC-COA and SC-TVP standings pages) | A "Category" select (placeholder "All categories") beside the view, kept in `?category=`. A category view shows the info callout "Ranked by Sports points only" and hides the score, percentage and tie callouts |
| Public standings page (SC-SSG-29) | Header action "Show the category filter" or "Hide the category filter" (funnel icon), a confirmation, the notices "Category filter shown on the public page", "Category filter hidden from the public page" and "No changes to save", and the callout "The category filter is off" or "on" |
| Audit log (SC-SSG-30) | The subheading "Changes to this edition's events, results, standings, slides and directory. Entries cannot be edited or removed." The subject type filter lists only the scoped subjects |

Not checked by hand: these screens at 390, 768, 1280 and 1920 px, light and dark, reduced motion and keyboard only (OI-296). Vitest and Pest cover the markup, labels, escaping and scope.

## TVP panel corrections (SEMS-81)

As built on branch `feature/SEMS-81-tvp-panel-corrections`, 2026-12-04. The rules are D216 to D222, D224 to D228 and FR-TVP-012 to FR-TVP-017, FR-JDG-027 and FR-JDG-028 in [02-functional-requirements.md](02-functional-requirements.md).

| Screen | As built |
|---|---|
| SSG dashboard (`/organizer`) | The Awaiting results widget is removed. Results by state charts Approved and Locked only (D216) |
| SSG result monitor (SC-SSG-09) | The newest official version of each scope. The state filter offers Approved and Locked only (D216) |
| SSG standings and day points (SC-SSG standings, SC-SSG-20) | No Projected tab and no projected column (D216) |
| SSG COA activity | Approvals, corrections, locks and approved reopens only (D216) |
| TVP live feed (SC-TVP-01, SC-TVP-02) | The Copy summary column also shows on phones. The text follows FR-TVP-012 (D218, EX-N in [09-scoring-rules.md](09-scoring-rules.md)) |
| Judge scores slide-over | A "Judge scores" row action on judging progress (SSG, COA, TVP), on a segment row of the COA event page and on the COA pageant monitor (a tab per judged segment). It opens a slide-over: the locked count, entries and criteria, a matrix of entries by judges (handle, total out of 100, place on that judge's sheet), then one tab per judge with the criterion scores. A missing score reads Missing. In the COA panel the handle has the full name as a tooltip. SSG sees the action only once the round has an official version (D216, D220) |
| Crown table and judge matrix | `.sems-crown-table` keeps the table on phones: it scrolls sideways in a focusable region (focus ring in the primary colour), pins the first column and uses tabular numerals (D221) |
| Score sheet | A "Score sheet" row action on judging progress (COA any round, SSG a round with an official version). The modal picks one judge or all judges. The PDF uses the report layout of [Exports](#exports-sems-53) on US Letter portrait, with a signature line, full name and affiliation per judge (D222) |

| Coverage page (SC-TVP-09) | Writers and Photojournalists list the assigned names, or "Needs a writer" and "Needs a photojournalist" in warning colour. Status is a badge: Pending (grey, clock), Pubmat created (warning, photo), Posted (success, check). Post opens the link in a new tab, or reads "None". Assign staff picks any number of active staff of the edition ("Name (Role)"). Unassign staff shows only on a row with staff and lists only them. Set editorial status has Status and "Post link" with the help text "Optional. Must be an https link." The empty state reads "No rounds on this day". Publication only: admin has no coverage screen (D225 to D227) Below `md` only Round, Writers and Status show; Starts, Photojournalists and Post appear from `md` |
| Publication staff (SC-TVP-10) | "New staff member" opens a modal with Name and Role (Writer or Photojournalist). A duplicate name and role in the edition shows "A staff member with this name and role already exists in this edition." Deactivate and Reactivate are row actions; there is no delete (D224) |
| Needs coverage widget (`/publication/dashboard`, sort 5) | Reading rows. Description "Today's rounds without a writer or a photojournalist." One warning row per round of today (Asia/Manila): the round, "Event: No writer and no photojournalist" (or the one that is missing), the start time, linking to the Coverage page. Up to 10 rows. With none open: "Every round today has a writer and a photojournalist" (D228) |
| Ready for a pubmat widget (`/publication/dashboard`, sort 7) | Reading rows. Description "Rounds with an approved result and no pubmat yet. Click a row to copy its summary." One row per round whose newest result is approved or locked and whose status is Pending, newest approval first, up to 10. The value reads "Copy"; a click copies the FR-TVP-012 summary. With none: "No approved round is waiting for a pubmat" (D228) |

Not checked by hand: these screens at 390, 768, 1280 and 1920 px, light and dark, reduced motion and keyboard only. Pest covers the state scopes, the slide-over content, the score sheet rows, the coverage actions and the two widgets.

## Rounds, matches and per-round assignment (SEMS-67)

As built on branch `feature/SEMS-67-change-to-per-round`, 2026-11-28. The rules are D133 to D137 and FR-EVT-020 to FR-EVT-022, FR-SCR-025, FR-SCR-026, FR-VOL-021 and FR-VOL-022 in [02-functional-requirements.md](02-functional-requirements.md). No new design token.

| Screen | As built |
|---|---|
| Organizer round form ("Rounds") | Section Round: event, "Round name" (optional; left empty it reads "Round {sequence}"), sequence. Section Schedule: Starts, Ends (optional, after the start), Venue, Day number, in Asia/Manila. Section Matchup: Format (Match or Ranked, locked once the event has results), then Side 1 and Side 2, each offering the event's teams or "Winner of" or "Loser of" an earlier round. Section Judging and order as before. A refused save shows the `InvalidRoundException` sentence as a notification |
| Organizer and tabulator event lists | A "Days" column with the event span: "Day 1 to Day 5", "Day 1", or "Mar 23 to Mar 27" when day numbers are missing (D137) |
| Tabulator event view, Volunteers tab | "Assign volunteers": each row picks a volunteer, any number of rounds (empty means the whole event, which is the bulk assign) and a Primary toggle. The table shows Volunteer, "Covers" (a round or the whole event) and Primary |
| Tabulator volunteer View page (`/tabulator/volunteers/{record}`, "Rounds" row action) | Read-only relation manager "Assigned rounds": day, date, time (Asia/Manila), venue, event (a link to the tabulator event view), round, matchup ("CEAT vs SHS" or "Winner of Round 1 vs Loser of Round 1"), a primary star, and the result state (the newest version label or "Not entered"). Sorted by start, 25 per page, filters by day and event, constant query count. Not on the Admin Users view (OI-237) |
| Volunteer home (SC-VOL-02) | The Today, Upcoming and Finished buckets show an event card for a whole-event assignment and one round card per assigned round (`RoundCard.vue`, `RoundFacts.vue`): event, round, the matchup across "vs", day, time, venue, a primary badge and the event's day span, ordered by start time |
| Volunteer event page (SC-VOL-03) | Lists only the scopes assigned to the volunteer, and appends "Final ranking" only for a whole-event volunteer |
| Volunteer match form (SC-VOL-04, `MatchFields.vue`) | Both sides, "Did both sides play?" ("Both sides played", or "{side} did not play (walkover)", which then reads "{other side} wins by walkover."), one score per side, "Who won?" pre-filled from the higher score until picked by hand, Draw only when chosen, then remarks, photos, the review tick and the offline submit through the outbox. A side not known yet shows "This match waits for {placeholder}" and the form cannot be sent |
| Public schedule (SC-PUB-03) | Scheduled rounds sit beside sessions. A match round is a matchup like a two-team session; a side not known yet shows its placeholder in muted text with no logo. A multi-day event shows its span in the category line ([14-public-ranking.md](14-public-ranking.md)) |

Not checked by hand: the PWA at 360 px and offline in a browser (OI-235). The Vitest suites cover the round cards, the card order, the scopes without the final ranking, the match logic and the match form payload.

## Day points, curtain schedule, widgets and tables (SEMS-73)

As built on branch `feature/SEMS-73-per-day-points`, 2026-12-01. The rules are D174 to D182 and FR-RPT-007, FR-RPT-008, FR-TVP-009, FR-TVP-010 and FR-PUB-023 to FR-PUB-025 in [02-functional-requirements.md](02-functional-requirements.md).

| Screen | As built |
|---|---|
| Day points page (SC-SSG-20, SC-COA-14, SC-TVP-06) | `DayPointsPageBase` with a thin page per panel. The Day select (labels "Day N · Mon 14 Dec") is a `#[Url]` property; the edition id is `#[Locked]`. A callout: Final (success, "Final as of" time), Provisional (warning, the open events listed) or No scored events (info), and a warning listing "Events without a schedule". Table: Rank, Team (squad name as description), Day points, Running total, Change (badge Up n, Down n or Same), Projected day points; the last three hide below `md`. Percentage editions read "This edition ranks teams by percentage". Polls every 30 s |
| Copy for posting | A modal with the read-only text from `DayPointsText` and a "Copy text" button that uses the browser clipboard |
| Export | CSV, XLSX or PDF through `ExportTableAction` (`ReportKind::DayPoints`), the day as a filter and the status line as a note ([Exports](#exports-sems-53)) |
| Today's points widget (SC-SSG-21, SC-COA-15, SC-TVP-07) | Reading rows, one per team: value "+day points", detail the running total, linking to the Day points page. Description "<day label>. <status line>." Polls every 30 s |
| Public curtain (SC-PUB-05) | The curtain drops in from the top (560 ms, reduced motion off only) once when it first renders. The follow link is a 44 px outlined control with "(opens in a new tab)" for screen readers; 3vh in TV mode ([14-public-ranking.md](14-public-ranking.md#end-of-day-curtain-sems-73)) |
| Resource widgets (SC-SSG-23, SC-COA-16, Admin Audit log) | Header widgets on list pages in reading rows (`ReadingRowsWidget`): Rounds today; Deduction reports by status; Judging readiness; Award winners; Volunteers today; Audit log today (denied attempts, entries). Each shows only to a role that can list the resource (D182) |

Tables in the four panels (D181):

| Rule | As built |
|---|---|
| Columns on desktop | At most 6 shown by default; the rest `toggleable(isToggledHiddenByDefault: true)` in the column manager |
| Columns below `md` | At most 3 (`visibleFrom('md')` on the others) |
| Always visible | The identity and status columns |
| Row actions | One action stays inline. Two or more go in one `ActionGroup` labelled "Actions" (ellipsis icon), destructive actions last with their confirmation |

Since SEMS-81 the Coverage page, the TVP Publication staff list and the JPG Publication staff list are in `TableLayoutTest` with the cap of 6. The table rule was being applied to each table at the time of writing; the per-table results are in the change log. Not checked in a browser (OI-268).

## Additional requirements (SEMS-82)

| ID | Panel or app | Screen |
|---|---|---|
| SC-ALL-02 | Admin, SSG, COA, TVP | Documents (D241): a table of PDFs with title, kind and size; Open streams the file. SSG uploads guidelines; admin uploads a manual for one panel |
| SC-ALL-03 | Admin, SSG, COA, TVP | Help desk (D242): staff choose "Need help?" (header action) to open a ticket and see their own; admin lists all, replies and closes. Empty state "Choose Need help? to ask the administrators a question." |
| SC-ALL-04 | SSG, COA, TVP | Day points, "Compare days" (D255): two day selects, points per day, difference and ranks side by side. "Compare days needs two days" callout otherwise |
| SC-ALL-05 | Every panel, both PWAs, public pages | Maintenance banner (D252): the saved text in a band while the flag is on |
| SC-JPG-06 | JPG | Volunteer passwords (D258): volunteer list with the reset action and the credential modal |
| SC-COA-22 | COA | Consolidation board row action "Result sheet" (D254) and the judged review page "Tied for rank N" |
| SC-VOL-11 | Volunteer | Install guide at `/volunteer/install` (D259): Android and iOS steps, public |
| SC-VOL-12 | Volunteer | Account page, Notices (D247): turn notices on or off, with the states unsupported, not set up on the server, blocked and on |
| SC-JDG-08 | Judge | Install guide at `/judge/install` (D259) |

Other visible changes: "Game N" on each bracket card (D236), Government and Opposition on debate matches (D232), the direction choice on the report form and table (D238), "All segments, one judge" on judging progress (D231), the always-visible "Unverified. Can change." callout on the TVP feed (D256).

## Public redesign (SEMS-74)

The public pages follow the reference design and the KISLAP '26 identity (D263 to D269). Tokens, type and components are in [DESIGN.md](../DESIGN.md); this section lists what changed per screen.

**Poster follow-up (D270).** The poster is final: the purple prism night replaces the green gradient below, the lilac theme replaces mint, a poster masthead (light burst, prism, holographic "KISLAP ’26", tagline, "Vivomarista 2026", dates) opens Ranking and, compact, Schedule, headings are Big Shoulders caps, cards are dark glass, the leader's bar is holographic, and the public nav, favicons, error band and share image carry the score tracker's SEMS mark. Where the rows below say green, mint or white card, read purple night, lilac and glass card.

| Screen | As built |
|---|---|
| Ranking (SC-PUB-01) | Green gradient by default, pale mint when the viewer picks light. A white card holds the title, the stamp, the Live pill, the race sentence and the KISLAP '26 block with its CSS prism on the left, and the standings bars on the right. Each bar holds the logo, name and medals; the points sit beside it; the gap, department and counted events sit below. The leader's bar is darker with a gold rule. Phones stack the card and hide the scale |
| Results (SC-PUB-01) | A two-column timeline. Each result draws its places as columns falling with the rank, the winner white on green, the rest gold, with the code above each column |
| Who runs it, FAQ | Round organisation marks joined by a line; the FAQ is a card with an accent border, numbered questions and a plus that turns into a cross. The verification sentence and the first answer name the real release delay (D267) |
| Schedule (SC-PUB-03) | Pill day buttons, the day on a white card, rows of time, event, venue and teams with done, live, next, rescheduled and closed tags. Filters stay native selects |
| TV mode and slideshow (SC-PUB-04) | The standings card fills the screen, sized in vh, and fits 1920x1080 and 3840x2160 without scrolling. Slides use the same gradient, serif titles and white cards |
| Error pages | The green gradient, a white card and a Georgia italic headline, with no font download |

Buttons are pills: outline for TV mode, filled ink for the theme toggle. Text on the gradient is white; text on cards is ink `#06222b`. The gradient stops were deepened from the reference so white text keeps at least 4.5:1. Reduced motion stops the bar growth, the line draw, the prism hue turn and the slide transitions.

