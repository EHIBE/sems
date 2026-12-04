# 28 Glossary

| Field | Value |
|---|---|
| Topic | The meaning of every term, acronym and ID prefix used in these docs and in the code |
| Answers | What a word means here. Which word to use for a domain concept. What an ID prefix stands for |
| Owns IDs | none |
| Related | [README.md](README.md), [05-feature-map.md](05-feature-map.md) |
| Status | Side labels, Government, Opposition, Game number, Addition report, Cut, Finalist, Rehearsal copy, Help ticket, Document and Trimmed mean added 2026-12-05 (SEMS-82), Checked 2026-11-01, Coverage, Editorial status, Pubmat and Publication staff added 2026-12-04 (SEMS-81, D224 to D228), Score sheet, Official result for SSG and Copy summary added and the worked example range updated 2026-12-04 (SEMS-81), Category view and Coming up slide added 2026-12-03 (SEMS-80), Score out of the weight, Score increment, Criterion maximum, Category deduction, Category total and Addition for every team added 2026-12-03 (SEMS-79), Grand Final Reset setting, Round robin and final, League final, League tie, Period, Period score, Deciding match, One place per college and Labelled entry added, and Entry, Competition format and Reset updated 2026-12-03 (SEMS-78), Unjudged segment, Crown, Segment deduction, Tiebreaker round, Award place, Best in award and Edition-wide award added, and Pageant, Segment, Weighted total, Tie policy, Deduction, Deduction report, Special award and Award updated 2026-12-02 (SEMS-77), Day points, Running total, Day final and Provisional day, End-of-day curtain and Follow link added 2026-12-01 (SEMS-73), pageant, segment, weighted total, matchup, closed to the public and credential modal added 2026-11-30 (SEMS-71), overall scoring terms added 2026-11-02 (SEMS-18), "Republish" added 2026-11-03 (SEMS-19). Generic role and panel names, team, squad name, super admin and branding added 2026-11-09 (SEMS-33). Organizer, tabulator and volunteer updated 2026-11-12 (SEMS-44, D63). Schedule, Venue and Rescheduled added 2026-11-12 (SEMS-45, D64). Final deliberation, Deduction, Raw points and Adjusted points added 2026-11-15 (SEMS-51). Addition, Special award, Daily ranking, War on Waste, Additions figure and Total added 2026-11-18 (SEMS-52). Impersonate, Impersonator, Target and Wrong panel page added 2026-11-22 (SEMS-57). Event span, Match, Ranked round, Side and Walkover added, and Event, Session, Schedule, Round and Scope updated 2026-11-28 (SEMS-67). Competition format, Scoring format, Bracket, Seed, Bye, Winners bracket, Losers bracket, Grand final, Reset, Battle for Third, League table, Placings from the bracket and What if added 2026-11-30 (SEMS-70). Code names, variables and UI copy use these domain terms. History in [30-change-log.md](30-change-log.md) sections L, N, O, R, W, AM, AP, AS, AT and AX |

## Organisations and people

The system names its roles generically (D55). The NDDU deployment labels them with its organisations, through the branding role and panel labels (D58), and the numbered docs often use those labels in prose:

| Generic role and panel | NDDU label |
|---|---|
| Admin (`admin`, `/admin`) | JPG |
| Organizer (`organizer`, `/organizer`) | SSG |
| Tabulator (`tabulator`, `/tabulator`) | COA |
| Publication (`publication`, `/publication`) | TVP |
| Team | Department |
| Squad name | Team name (for example "Red Lions") |

| Term | Meaning |
|---|---|
| Super admin | The `super_admin` role ("Super administrator", D57). Signs in to the admin panel, has every admin right, edits branding and alone manages `super_admin` accounts. The last active one cannot be removed |
| Impersonate, View as | A super admin opens SEMS as another active staff account to see and act exactly as it, with every audit row stamped with the real person (D108, D109) |
| Impersonator | The super admin behind an impersonated session, stored as `audit_log.impersonator_id` |
| Target | The account being viewed as |
| Admin | The `admin` role, the technical operator (accounts, settings, health). JPG in the NDDU deployment. `jpg_admin` until SEMS-33 |
| Organizer | The `organizer` role, which owns events, points and schedules. SSG in the NDDU deployment. `ssg_officer` until SEMS-33. It owned the volunteers until SEMS-44 (D63) |
| Tabulator | The `tabulator` role, the sole verifier of results, which also manages the volunteer accounts and assigns volunteers to events (D63). COA in the NDDU deployment. `coa_member` until SEMS-33 |
| Publication | The `publication` role ("Publication staff"), with read access, posts first. Since SEMS-81 it also writes its own coverage tracker (D227). TVP in the NDDU deployment. `tvp_staff` until SEMS-33 |
| Branding | The settings that name the organisation, the public page, each panel and each role, and hold the logos and the panel accents (D58). Edited by a super admin on the Branding page. Generic in code, NDDU values seeded |
| NDDU | Notre Dame of Dadiangas University, General Santos City |
| SEMS | Scoring and Event Monitoring System, the product. Formerly TrackBase USS (Unified Scoring System) |
| JPG | Junior Programmers Group, the builder and technical admin |
| SSG | Supreme Student Government. Owns events, points and settings. Has the Volunteering Committee |
| COA | Commission on Audit. The sole verifier of results |
| TVP | The Voice Publication, the official student publication. Read access, posts first. Tracks its own coverage since SEMS-81 |
| DPO | Data protection officer |
| NPC | National Privacy Commission of the Philippines |
| Volunteer | A student who enters results at a venue. Has an account, which COA creates and manages, and is assigned by COA (D63) to rounds or to a whole event (D134) |
| Judge | A person who scores a judged event. A record with a handle and a per-event PIN, not a user account |
| Referee, scoring-man | Hired per event to fill in the paper score sheet. Does not use the system |
| Team | A competing unit of an edition, stored in `teams` (D56). In the NDDU deployment the teams are the five departments, the competing colleges or schools: BC, CEAS, CEAT, CHS, SHS. `departments` until SEMS-33 |
| Squad name | A team's display name next to its code, column `squad_name`, shown as "Squad name" (for example "Red Lions"). `team_name` until SEMS-33 |
| Department | The NDDU word for a team. In code and data since SEMS-33 it survives only in old audit rows (`department`), old reasons (`department_identity_changed`), old documents and the canonical keys of `StandingsInputHasher` |

## Competition terms

| Term | Meaning |
|---|---|
| Intramurals | The university sports and activities festival where the five departments compete. NDDU Intramurals 2026 combines the two events of last year |
| SIDHI | University Intramurals 2025, schedule file `sidhi-2026.pdf` (the file name carries the academic year end) |
| FLORA | University Week 2026, schedule file `flora-2026.pdf` |
| Hiyas ng NDDU | The NDDU pageant. Since SEMS-71 each title (Binibini, Ginoo) is one Socio-Cultural pageant event with ten weighted segments, and only its final ranking (the crown) counts toward the standings (D157) |
| Pageant | An event made of weighted segments, such as Hiyas ng NDDU: Binibini (D158). It is not judged itself and has no rounds or sessions; the system builds its final ranking from the approved segment scores, and COA approves it (D160). Since SEMS-77 the segment scores count after their segment deductions, and an exact tie for a crown place can go to a tiebreaker round (D186, D187) |
| Segment | One part of a pageant, such as Talent or Final Q and A: an ordinary judged event with a parent pageant and a weight, named "{pageant}, {segment}". Its result counts toward its pageant only, never toward the standings or the public side (D159). Since SEMS-77 a segment may be not judged (D183) |
| Unjudged segment | A segment with Judged off, such as Hiyas on the Go in the 2026 template. It has no judges; COA enters each candidate's 0 to 100 score from the tally sheet with one photo, and the result goes to normal review (D183) |
| Weighted total | A pageant entry's score: each segment's approved score on 0 to 100 times the segment weight, summed and rounded half up at three decimals (D160). Since SEMS-77 each segment score is taken after its segment deductions (D186) |
| Crown | The final ranking of a pageant, built by the system from the weighted totals and approved by COA (D160). Once approved it changes only after COA reopens it; the system then rebuilds the reopened revision after each segment change (D186) |
| Closed to the public | The public schedule tag of an event that is not open to the public, such as the Closed-Door Interview. The event stays listed (D163) |
| Credential modal | The modal that shows an issued password or PIN, with a copy button and a 30-minute countdown, reopenable by the issuer and by admins (D166) |
| Edition | One run of an event such as NDDU Intramurals 2026, with its own data |
| Rehearsal edition | A fake edition for training and testing. Never public |
| Event | A competition that earns points (for example Basketball). A range of days, such as Day 1 to Day 5, read from its rounds and sessions (D137). An event may have no rounds, only a final ranking |
| Event span | The days an event runs, derived on read and never stored: "Day 1 to Day 5", "Day 1", or dates such as "Mar 23 to Mar 27" when day numbers are missing (D137) |
| Session | A scheduled slot of an event (date, time, venue) that is not a round: a slot of an event without rounds, or a production session such as an opening. Before SEMS-67 a round was played in sessions (D133) |
| Schedule | The public, read-only list of sessions and scheduled rounds at `/schedule`: date, time, duration, event, category, venue and teams or match sides (SEMS-45, D64, D133) |
| Coming up slide | The TV slide that lists the next 6 public sessions that have not ended, with time, venue and tags, or "Nothing else is scheduled today." (SEMS-80, D214) |
| Curtain, standings curtain | SSG hiding the public standings for the final reveal, set on the Public standings page of the organizer panel (D141). Also the name of the mode that shows only a headline and a message instead of the lanes (SEMS-56, D101) |
| Anonymous standings | The curtain mode that keeps ranks and points on the public page but hides which team holds them (D101) |
| Mystery bib | The neutral ink bib with a "?" that stands for a team in anonymous standings (D101) |
| Reveal | Opening the curtain, by Reveal now or at the reveal time, so the public sees the full current standings again (D102) |
| Venue | Where a session is played. The public schedule shows "Venue to be announced" when it is not set |
| Rescheduled | A tag on the public schedule showing the time of a session's latest change to its time or venue, counting only changes made from the first day of the edition |
| Entry | A competing unit in an event, by default one per team. Since SEMS-78 several entries of one team are told apart by a label (D199) |
| Labelled entry | One of several entries of one college in an event, named "CODE (label)", such as CEAT (A), on every side and staff screen and on the public schedule matchup (D199) |
| Round | One scheduled competitive unit of an event, with its own time and venue, named "Round 1", "Round 2" and so on unless SSG names it. Format `match` or `ranked` (D133). Verified and shown to staff, never worth points |
| Matchup | The Rounds table column that names who plays: "CEAT vs BC", "Winner of Round 1 vs Loser of Round 2" while a side is unknown, or "6 entries" for a ranked round (D165) |
| Match | A round that is one head-to-head game between two sides, for example Round 1 CEAT vs SHS. Its result is a win, a draw or a walkover. Not a ranking (D133, D135) |
| Ranked round | A round that ranks a field: heats, Swiss, quiz or a judged show |
| Side | One of the two places of a match: a team of the event, or the winner or loser of an earlier round, read from that round's official result. Unknown until then, shown as "Winner of Round 1" (D133) |
| Walkover | A match one side did not play: the other side wins, and the absent side is forfeit, no show or disqualified (D135) |
| Competition format | How teams of an event reach their place: Final ranking only (the default: one final ranking, entered or tabulated), Round robin, Single elimination or Double elimination, which the system builds (D148). Apart from the scoring format Since SEMS-78 also Round robin and final (D193). |
| Scoring format | How a place becomes points: rank points (the points table) or rubric (judges score criteria and the totals rank the teams). `round_robin` stays for old rows and is hidden since SEMS-70 (D148) |
| Bracket | The rounds the system builds from a competition format, drawn on the Bracket page of each staff panel (D148, D155) |
| Seed | A team's starting place in a bracket, set by SSG on the build step. Seed 1 meets the lowest seed, and seeds 1 and 2 meet only in the final (D149) |
| Bye | A free pass to the next round for a top seed when the field is not a power of two, or a round without a match in a round robin of an odd number of teams. A bye has no round row (D149) |
| Winners bracket | In double elimination, the single elimination tree of the teams with no loss yet. A team that loses there drops to the losers bracket |
| Losers bracket | In double elimination, the bracket of the teams with one loss. A second loss puts a team out. Its champion meets the winners champion in the grand final |
| Grand final | The double elimination match of the winners champion against the losers champion (D150) |
| Reset, Grand Final Reset | The second grand final, played only when the losers champion wins the first, because both teams then have one loss. Not needed, and skipped, when the winners champion wins (D150) Since SEMS-78 an event setting, on by default (D192). |
| Grand Final Reset setting | The double elimination event setting "Grand Final Reset", on by default. Off means no reset is planned and the Grand Final alone decides 1st and 2nd, as for debate, which gives no twice-to-beat advantage (D192) |
| Side labels | The names of the two sides of a match on an event: Home and Away (default) or Government and Opposition (SEMS-82, D232) |
| Government | The first side of a debate match when the event uses Government and Opposition |
| Opposition | The second side of a debate match when the event uses Government and Opposition |
| Game number | "Game N" on each bracket game, in play order (SEMS-82, D236) |
| Battle for Third | The optional single elimination match between the two semifinal losers for 3rd and 4th place (D150) |
| League table | The round robin table from approved matches: played, won, drawn, lost, scores, and 3, 1 or 0 points, ordered by points, then the points between the tied teams, score difference and scores for (D151) |
| Round robin and final | A competition format: a round robin league, then one Final between league ranks 1 and 2. The final gives 1st and 2nd, and the league table places the rest. Used for pickleball (D193) |
| League final | The Final of a round robin and final. Its sides read "League rank 1" and "League rank 2" until every league match is approved (D193) |
| League tie | A shared league rank that leaves the finalists of a league final open. The final reads "Waiting for the league tie" until COA uses Settle league tie with a reason (D194) |
| Period | One part of a match with its own score: a set, game, quarter, inning or half. An event sets how many, how many in the final, their name, an optional extra period and who wins the match (D195) |
| Period score | A side's score in one period, a whole number 0 to 999. The match score is the periods won or the summed points. Staff, volunteers and TVP see it; the public never does (D196, D197) |
| Deciding match | The match that decides first place: the single elimination Final, the Grand Final, the Grand Final Reset or the league final. It uses the event's final period count (D195) |
| One place per college | An event rule for events with several entries per college, such as chess: only the college's best entry keeps its place and points, and the colleges below move up (D198) |
| Placings from the bracket | The places the bracket or the league table gives once every match is settled, never counted by wins. For a generated format they become the final ranking that COA approves (D151, D152) |
| What if | Winner picks an organizer plays on the Bracket page to see how the bracket unfolds. Never saved and seen by no one else (D155) |
| Scope | The round, or the final ranking, that a result version belongs to. A volunteer is also assigned per scope: a round, or the whole event, which covers the final ranking and no round (D134) |
| Final ranking | The ranks in the official version with no round. The only input to standings |
| Points table | Per event, rank to points. Set by SSG |
| Standings | Team points, and in Percentage mode the overall score, derived only from official final rankings |
| Official, projected, released | The three standings views: approved or locked only, plus submitted and under review, and published only (the public page) |
| Verified | The label TVP and the notifications use for a result in state Approved or Locked. The state name is Approved |
| Copy summary | The caption text TVP copies from the live feed: the headline, the matchup with scores and the winner or the places, the periods, the venue and the status line. It names no volunteer or judge (D218, EX-N) |
| Coverage | Which publication staff cover a round, set by TVP on the Coverage page (SEMS-81, D225). A round is covered when it has at least one writer and one photojournalist. A pageant segment is covered through its rounds |
| Editorial status | TVP's progress on a round: Pending, Pubmat created or Posted, with an optional https post link (SEMS-81, D226). It replaces the old "posted marker" and never touches the result release |
| Pubmat | Publication material: the graphic TVP makes from a result before posting it. "Ready for a pubmat" is the TVP widget of approved rounds still Pending (D228) |
| Publication staff (list) | TVP's own writers and photojournalists of an edition, kept by name and role only (SEMS-81, D224). Not SEMS accounts. Not the same as the `publication` role label "Publication staff" |
| Not published | A verified final ranking that the tabulator withheld from publication: Approved or Locked with no `release_at`. It counts for staff and never reaches the public until **Publish now** (D59). Its siblings are **Release at** (scheduled) and **Published** |
| Unlock (round) | COA reopens a judge's locked round, with a reason. The judge's next edits become the next revision |
| Unlock (handle) | SSG or JPG clears a PIN lockout on a judge handle. A PIN reset clears it too (D121) |
| Forfeit, disqualified, no show | Entry statuses that earn 0 points and no rank |
| Tie policy | How points are shared when entries tie: `average`, `share_higher`, `share_lower`. A pageant crown tie can instead go to a tiebreaker round (D187) |
| Tiebreaker round | A judged round COA opens on a segment of a pageant (Final Q and A recommended) for an exact tie on the crown. It holds only the tied candidates, with the same judges and criteria, and its approved result orders only that tie; totals never change. Only the pageant crown has one (D187) |
| Tie-break rule list | The ordered list SSG sets to separate departments with equal totals. Its first rule, `total_points`, compares the overall score in Percentage mode |
| Overall scoring method | How an edition ranks departments overall (D51): "Accumulated points" (the default, the sum of all points) or "Percentage-based" (the sum of weighted category scores). Set by SSG, locked after the first approved final ranking |
| Category weight | In Percentage mode, the share of 100 percent a category is worth in an edition, 0.01 to 100.00. The weights of an edition total exactly 100.00 |
| Category score | In Percentage mode, a department's points in a category as a percentage of the category leader's points, rounded half up to 0.01. Shown to staff only |
| Overall score | In Percentage mode, the sum of a department's category contributions (weight x points / leader's points, each rounded half up to 0.01), out of 100 percent. It ranks the departments, then the tie-break rules apply. Raw points are still kept and shown |
| Blind judging | A judge cannot see another judge's scores |
| Criteria, weight, scale | The scored aspects of a rubric event, their percentages (total 100), and the one score range per event |
| Score out of the weight | A judging setup option: each criterion is scored from 0 up to its weight, so a 40 percent criterion is scored out of 40, and the total is the plain sum out of 100. Off by default. The results equal a 0 to 100 scale (D201) |
| Score increment | The smallest step between scores on a judging scale, for example 0.5 allows 8.5 and not 8.3. Named "Step" before SEMS-79 (D202) |
| Criterion maximum | The highest score a criterion takes: its weight when the setup scores out of the weight, else the scale maximum. The server checks every score against it (D201) |
| Tabulation | Combining locked judge scores into one ranking per round |
| Score sheet | Two things. In the judge app, the one table where a judge scores every entry of a round (SEMS-50). In the staff panels, the PDF COA or SSG prints from judging progress for one judge or all judges, on US Letter portrait, with a signature line, full name and affiliation per judge (D222) |
| Final deliberation | The one COA step per edition, after every scored event is locked, in which COA records deductions (D79). Its states are Not started, In deliberation and Finalized. Finalized is permanent |
| Deduction | Points COA takes from one team in one event during the final deliberation, in tenths greater than 0, with a reason (D80). Since SEMS-72 it comes from an approved deduction report (D168). It lowers the team's totals and never changes a place, medal or tie decision. It is removed softly with a reason, never edited. Not a correction. A segment deduction is different: it lowers a segment score, not a team total (D184) |
| Deduction report | What an SSG officer files when a team breaks an event guideline: the event, the team, an optional round, the points, the guideline article, a note, the infraction time and evidence photos. It never deducts by itself; COA approves it into a deduction or rejects it (D167, D168). Since SEMS-77 it may target a pageant segment, with a kind and a percent (D184) |
| Segment deduction | An approved deduction report on a pageant segment. Its kind is fixed points, points per judge (a judged segment only) or percent of the segment score. It lowers that segment score at once, never below 0, and so the crown; it is not a deduction row and is not tied to the final deliberation (D184, D185) |
| Category deduction | A deduction SSG reports against one team's category total, such as "CEAS in Socio-Cultural total", instead of one event. Fixed points only. It lowers the category points and the team total, never an event line, place or medal, and never exceeds the team's points in that category (D204 to D206) |
| Category total | A team's points in one category: the sum of its counted event points there, less its category deductions. Its raw category points are the official raw line points of those events (D206) |
| Category view | The standings ranked by one category only (SEMS-80, D211): each team's category total after event deductions, additions left out, ties broken on that category's gold, silver and bronze. Shown to staff with the Category select and to the public when SSG turns the category filter on |
| Evidence photo | A JPEG or WebP photo attached to a deduction report, stored privately and shown to admin, SSG and COA only (D171) |
| Tally preview | The consolidation board tally recomputed on screen without the deductions, the additions or both, to compare. It is never stored or published (D170) |
| Raw points | The points a team earned for its place in an event, from the points table. Deductions never change them |
| Adjusted points | Raw points less the active deductions. They feed the team total, category points and the overall score: in Projected while in deliberation, in every view once finalized (D81, D82). They can go below zero after a reopen |
| Addition | Points COA adds to one team's total for a special award or a daily ranking that SSG decided, in tenths greater than 0, with a title and the day it counts in (D87, D91). It adds to the total and the `accumulated` order only, never to event points, category points, places, medals or tie decisions (D90). It is removed softly with a reason, never edited. Not a correction |
| Addition report | A report an SSG officer files, like a deduction report, asking COA to add fixed points to one team; approved, it becomes an addition (SEMS-82, D238) |
| Cut | On a pageant segment, "Cut to top N after this segment": only the top N go on (SEMS-82, D245) |
| Finalist | An entry that survives a cut and is scored in the later segments |
| Rehearsal copy | A rehearsal edition made by copying the real edition's setup, never its results (SEMS-82, D249) |
| Help ticket | A question from staff to JPG on the Help desk page, with one reply and a status (SEMS-82, D242) |
| Document | A PDF in the Documents page: a guideline from SSG for all staff panels or a manual from JPG for one panel (SEMS-82, D241) |
| Trimmed mean | The judging method that drops one highest and one lowest judge total per entry before averaging, with 3 or more judges (SEMS-82, D243) |
| Special award | An addition for a recognition such as Best Debater or Best Speaker, often linked to the event it was won in. Several stack for one team. Since SEMS-69 a one-winner special award of an event is set up as an award. Since SEMS-77 a ranked special award or one of the whole edition is set up as an award too (D189) |
| Award | An award SSG sets up for one event, such as Best Debater for Debate, with the points its winner's team gets, from 0 to 10,000 (D142). It has one winner at most. Amended by D189 (SEMS-77): an award may have no event and up to 5 places, one winner per place |
| Award place | Places 2 to 5 of an award, each with its own points, never higher than the place above; place 1 keeps the award's points. Each confirmed place is one addition, titled "{title} - {Nth} place" (D189) |
| Edition-wide award | An award with no event, such as Best Float. Any team of the edition may win it. Award titles are unique across the edition (D189) |
| Best in award | An award of a pageant that links some of its segments with weights totalling 100, such as Best Advocacy. The system suggests its places from the weighted segment scores after deductions once every linked segment is approved; COA confirms each place (D190) |
| Award winner | The team, and the person or people named, that COA assigns to an award in the final deliberation (D144, D147). With points it is recorded as an addition linked to the award, so the points go to the team total only. The name is public after Finalize (D143) |
| Daily ranking | Additions recorded together for one title and day, one per team with a place and points, for example War on Waste (D92). Teams may tie |
| Addition for every team | A daily ranking that gives every listed team the same points through "Same points for every team", with the place optional, for example WOW 500 points (D208) |
| War on Waste (WOW) | The end-of-day SSG ranking of the teams by how clean their quarters are, recorded as a daily ranking |
| Day points | The points a team earned on one Manila event day: its event points on the day of each event's last scheduled round or session end, plus its additions awarded that day. Staff only, on the Day points page (D174, D176) |
| Running total | A team's day points summed over every day up to and including the chosen day. Day points ranks teams by it, without tie-break rules (D176) |
| Day final, Provisional day | A day is Final when every scored event on it has an official final ranking and its last round has ended; otherwise Provisional. A day with only additions is "No scored events" (D175) |
| End-of-day curtain, scheduled hide | The curtain the release run raises by itself once a Manila day, after the day is Final or at a set time, as scheduled by SSG on the Public standings page (D177) |
| Follow link | The optional "See the official results on The Voice Publication" link on the curtain, Facebook links only (D179) |
| Additions figure | A team's active additions shown apart from its adjusted points: the Additions row on the consolidation board and the Additions column on the standings page |
| Total | A team's adjusted points plus its active additions. In a `percentage` edition the overall score ignores additions and they show beside it (OI-189) |

Filipino terms in the schedules. The readings are plain-language, not official definitions, and SSG confirms them: **Lathalain** is a Filipino feature-article contest listed as an academic event with a judging session. **Tanghal Tula** is a poetry performance. **Sabayang Pagbigkas** is choral recitation. **Talumpati** is a speech. **Tagisan ng Talino** is a quiz contest. **Larong Pinoy** are traditional Filipino games. **Barrio Fiesta** is a village-fiesta style event. The local games **Alotanay, Dampa, Takyan, Labay Tunga and Bagoongay** are named in the schedules, and their rules are not documented here.

## Result lifecycle

| Term | Meaning |
|---|---|
| Result version | An immutable record of one ranking for an event or a round, with a lifecycle state |
| Official version | The version pointed to by `events.official_version_id` (final) or `rounds.official_version_id` (round) |
| Official result for SSG | Since SEMS-81 SSG reads a result only in state Approved or Locked (`VersionState::official()`), on every screen, and gets no notice of a result before approval. COA and TVP read every state (D216, D217) |
| Lifecycle column | The few mutable columns on `result_versions` (`state` and the timestamps). Content never changes |
| Claim | A soft lock COA takes by opening a result. Expires after 10 minutes |
| Correction | A COA edit of ranks or scores, stored as a new version with a reason. Not a deduction: a correction can change places, a deduction never does |
| Reopen | A COA revision of an approved or locked result, with a justification |
| Lock | Final state of an event's results. A reopen is needed to change it |
| Supersede | A newer version replaces an older one. The old one stays readable |
| Revision (judging) | The lock cycle of a judge's scores for a round. An unlock opens the next revision |
| Release | Making an approved result visible on the public page after the delay |
| Release delay | Time between approval and release. Default 120 minutes, set by SSG |
| Snapshot | The static `standings.json` file the public page reads |
| Republish | A new public snapshot version with the same released results and refreshed team or category identity, written after a team or category save (D52). Not a release: nothing new becomes visible |
| Idempotency key | A unique key that makes a replayed request safe |
| Outbox | The offline queue of unsent submissions on a device |
| Fallback A, B, paper-only | The contingency levels FB-1, FB-2 and FB-3. FB-0 is normal operation |
| Cut line | The Nov 20 checkpoint ladder that decides which fallback runs |
| Spike | A time-boxed experiment that answers one architecture question (S1 to S8) |

## Architecture terms

| Term | Meaning |
|---|---|
| Feature | A vertical slice that owns its actions, models, API, enums, DTOs, events and provider. Its panel classes live in `app/Filament` (ADR-44) |
| Model trait | A trait in `app/Features/<Feature>/Models/Traits/{Forms,Tables,Infolists}` that builds a model's Filament form, table or infolist as static methods (`getForm`, `getTableSchema`, `getFilters`, `getInfolist`), called by the panel's `Schemas` and `Tables` classes (ADR-44) |
| Feature-Action | The style where each use case is an Action class called by every entry point |
| Action | A class ending in `Action` with one public `execute`. Holds business logic and one transaction |
| Contract | An interface or DTO another feature may depend on |
| DTO | A readonly data object passed between layers |
| Pure engine | A function of plain data with no database, clock or randomness |
| Entry point | A controller, Filament class, console command or Inertia route that parses, authorises and delegates |
| Panel | A Filament admin area with its own provider, path and role: `admin`, `organizer`, `tabulator`, `publication`. Its code is in `app/Filament/<Panel>` |
| Wrong panel page | The 403 page a signed-in user sees on another team's panel, with a link to their own (D113) |
| PWA | Progressive Web App. Here the volunteer and judge apps |
| Inertia | The adapter that renders Vue pages from Laravel routes. Used for the public page |
| Wayfinder | The generator of typed route and action functions for the frontend |
| Vite+ (`vite-plus`) | The toolchain package that provides `vp` for dev, build, check and test |
| Sanctum | Laravel's token authentication package. Installed, used for the PWA tokens |
| Reverb | Laravel's WebSocket server. Installed, runs under supervisor |
| Drift | A difference between the docs and the repository, tracked in the [drift list](27-open-items.md#repository-drift) |

## ID prefixes

| Prefix | Meaning | Defined in |
|---|---|---|
| `FR-<MODULE>-nnn` | Functional requirement | [02-functional-requirements.md](02-functional-requirements.md) |
| `NFR-<AREA>-nnn` | Non-functional requirement | [03-non-functional-requirements.md](03-non-functional-requirements.md) |
| `MVP-n`, `R2-n`, `S-n` | Scope items: MVP, Release 2, Stretch. Not to be confused with the spikes `S1` to `S8` | [01-prd.md](01-prd.md) |
| `G`, `NG`, `M` | Goals, non-goals, metrics | [01-prd.md](01-prd.md) |
| `SC-<SURFACE>-nn` | Screen | [16-ux-and-ui.md](16-ux-and-ui.md) |
| `D` | Decision | [26-decisions.md](26-decisions.md) |
| `ADR-nn` | Architecture decision record | [25-adrs.md](25-adrs.md) |
| `OI-nn`, `A` | Open item, assumption | [27-open-items.md](27-open-items.md) |
| `T1` to `T14` | State machine transition | [11-verification-and-audit.md](11-verification-and-audit.md) |
| `EX-A` to `EX-N` | Worked scoring example | [09-scoring-rules.md](09-scoring-rules.md) |
| `ARC`, `FEA`, `DM`, `API`, `PT` | Architecture, feature, data, API rules and problem types | [04-architecture.md](04-architecture.md), [05-feature-map.md](05-feature-map.md), [07-data-model.md](07-data-model.md), [08-api.md](08-api.md) |
| `JR`, `AUD`, `RT`, `OFF`, `NTF`, `PUB`, `UX` | Judging engine, audit, realtime, offline, notification, public page and UX rules | [10-judging-rules.md](10-judging-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [13-notifications.md](13-notifications.md), [14-public-ranking.md](14-public-ranking.md), [16-ux-and-ui.md](16-ux-and-ui.md) |
| `DQ`, `CL` | Schedule data quality issues, change log entries | [29-reference-data.md](29-reference-data.md), [30-change-log.md](30-change-log.md) |
| `ACL`, `SEC`, `AB`, `PRV` | Access, security, abuse, privacy | [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md), [18-privacy.md](18-privacy.md) |
| `R`, `FB`, `PH`, `S`, `NS` | Risks, fallback levels, phases, spikes, steps of the plan to the event | [22-risks-and-contingencies.md](22-risks-and-contingencies.md), [21-delivery-plan.md](21-delivery-plan.md) |
| `INC`, `CHK`, `OPS`, `INF`, `TST` | Incidents, checks, operations, infrastructure and testing rules | [23-runbook.md](23-runbook.md), [24-training-and-handover.md](24-training-and-handover.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [20-testing.md](20-testing.md) |
| `U1` to `U12`, `P1` to `P3` | Unknowns of the original brief, and open item priorities | [27-open-items.md](27-open-items.md) |
| `A01` to `A10` (two digits) | OWASP Top 10:2025 categories. Not the assumptions `A1` to `A20`, which have one or two digits without a leading zero | [17-security.md](17-security.md) |
| Drift `n` | A numbered row of the drift list | [27-open-items.md](27-open-items.md#repository-drift) |
| `SEMS-n` | Ticket id used in branch and commit names. Tickets up to TB-14 were issued as `TB-n` and keep that id in the history | [26-decisions.md](26-decisions.md) D49 |
