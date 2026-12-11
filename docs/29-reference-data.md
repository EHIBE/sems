# 29 Reference data

| Field | Value |
|---|---|
| Topic | The seed data and the reference schedules (SIDHI 2025 and FLORA 2026) that the system is sized and seeded from, with their data quality issues |
| Answers | Which teams (the NDDU departments), categories, venues and branding are seeded. What the two reference schedules contain. How many scoreable events there are and on what basis. Which problems the source schedules have |
| Owns IDs | Data quality issues `DQ-F1` to `DQ-F10`, `DQ-S1` to `DQ-S10` |
| Related | [07-data-model.md](07-data-model.md), [21-delivery-plan.md](21-delivery-plan.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [27-open-items.md](27-open-items.md) |
| Status | Updated 2026-12-10 in SEMS-74: the production baseline (D261). Updated 2026-12-05 in SEMS-82: debate uses Government and Opposition with the Grand Final Reset off (D232). `ReferenceEventsSeeder` seeds the events of these schedules; this file has no single list of them (OI-307). Rebuilt in TB-2 from the two PDFs in `docs/reference/`, which are the source. Updated 2026-12-03 in SEMS-79 with the WOW heart bands and the demo category deduction. Updated 2026-12-03 in SEMS-78 with the match formats and periods of the 2026 Sports and Academic guidelines. The 2026 event list is not known (OI-49). Updated 2026-11-01 in SEMS-17 with the demo schedule, and 2026-11-09 in SEMS-33 with the role values, teams and the branding seed, and 2026-11-12 in SEMS-44 with the organizer and tabulator descriptions, and 2026-11-12 in SEMS-45 with the schedule page note, and 2026-11-15 in SEMS-51 with the deductions note, and 2026-11-18 in SEMS-52 with the additions note, and 2026-11-28 in SEMS-67 with the demo match rounds (D133), and 2026-11-30 in SEMS-70 with the three demo brackets and the new totals (D148), and 2026-12-02 in SEMS-77 with the Hiyas 2026 guideline values and the Quiz Bowl clincher (D183 to D190). History in [30-change-log.md](30-change-log.md) sections M, R, W, AM, AP and AT |

## Seed data

In production, `ProductionSeeder` (D261) seeds the super administrator, the branding, the teams, the categories and the venues listed here, and nothing else: no edition, event or other account. It seeds teams and categories only while their tables are empty, so organizer edits survive a re-run.

Teams (fixed, D2), seeded by `TeamSeeder` into `teams`. In the NDDU deployment the teams are its departments (D56). Colours are a proposal (OI-23).

| Code | Name | Squad name | Colour |
|---|---|---|---|
| BC | Business College | Red Lions | `#C8102E` |
| CEAS | College of Education, Arts, and Sciences | Black Manta Rays | `#111111` |
| CEAT | College of Engineering, Architecture, and Technology | Orange Foxes | `#F26B0F` |
| CHS | College of Health Sciences | White Wolves | `#FFFFFF` with outline |
| SHS | Senior High School | Yellow Tamaraws | `#FFD400` |

The information file lists CHS without a team name. The squad name White Wolves comes from the original project brief (removed in SEMS-43, in the git history).

Categories are data, not an enum. FLORA 2026 used Academic (blue), Sports (green), Socio-Cultural (pink), Hiyas (red) and Partner Clubs (orange). SIDHI 2025 used Academic, Sports and Socio-Cultural. Seeded: Sports, Academic, Socio-Cultural, Hiyas, Partner Clubs. Since SEMS-71 Hiyas is not seeded as a category: each Hiyas title is a Socio-Cultural pageant (D157).

Venues (15, FR-EVT-004): Covered Area 1, Covered Area 2, Open Field, Takraw Court, Tennis Court, Fitness Center, Library, Auditorium, Conference Room C, NDDU Grounds, HRM Building, LS 409, LS 411, AVR 1, RB. AVR 1 appears only in SIDHI. "LS 409 & 411" in SIDHI is two venues, and "Field" in one SIDHI row is Open Field.

Roles: `super_admin`, `admin`, `organizer`, `tabulator`, `publication`, `volunteer` (D22, D55, D57). Until SEMS-33 they were `jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff` and `volunteer`. A judge is a handle and PIN, not a role.

### Branding

`BrandingSeeder` (called by `DatabaseSeeder`, D58) writes the NDDU branding. It never overwrites a stored value, so a second run changes nothing. The code defaults without it are generic.

| Key group | NDDU value |
|---|---|
| Organisation | Notre Dame of Dadiangas University, short name NDDU, General Santos City, logo `nddu.png` |
| Public page | Title "NDDU Intramurals", logo `nddu.png` |
| Admin panel | Label JPG, Junior Programmers Group, "Accounts, settings and system health.", logo `jpg.png`, accent `#6E0201` |
| Organizer panel | Label SSG, Supreme Student Government, "Events, points and schedules.", logo `ssg.png`, accent `#FFC000` (ink `#8A5A0B`) |
| Tabulator panel | Label COA, Commission on Audit, "Verify, correct and lock results, and manage volunteers.", logo `coa.png`, accent `#243E64` |
| Publication panel | Label TVP, The Voice Publication, "Verified results and release times.", logo `tvp.png`, accent `#63041C` |
| Role labels | Super administrator, JPG administrator, SSG officer, COA member, TVP staff, Volunteer |

Until SEMS-44 the organizer description read "Events, points, schedules and volunteers." and the tabulator one "Verify, correct and lock results." (D63). Because the seeder never overwrites, a database seeded before SEMS-44 keeps the old texts until a `super_admin` edits them on the Branding page.

The logos are copied from `public/images/brand` through the photo pipeline to the public disk under random names. The dark-mode inks and tints are in [16-ux-and-ui.md](16-ux-and-ui.md).

### TV slides

The migration that creates `public_slides` inserts the five built-in TV slides once, in this order, all on (D127, D129): Standings (25 s), Latest results (15 s), SEMS introduction (10 s), Official partnership of JPG, SSG, COA and TVP (10 s), Made by JPG (8 s). Their text and logos come from the code and the branding above (D130). No organizer slide, advertisement or sponsor is seeded.

## Scoreable events by schedule

Counts are computed from the transcription below. A "scoreable candidate" is a competition that may earn points. Ceremonies, services, masses and the awarding are excluded (OI-46). Each named competition is one event, and its rounds, shooting, editing, judging and repeat days are sessions. Gender splits are unknown (OI-08), so the real count may be higher.

| Edition | Academic | Sports | Socio-Cultural | Hiyas | Partner Clubs or no colour | Total |
|---|---|---|---|---|---|---|
| FLORA 2026 | 8 | 21 | 9 | 1 contest (3 segments) | 1 | 40 counting Hiyas as one contest, 42 counting its 3 segments |
| SIDHI 2025 | 8 | 14 (4 of them esports) | 1 (Socio Night) | 0 | 1 (Likas Teatro Play, no colour) | 24 |

The earlier PRD draft gave SIDHI as "about 22" with "about 11" sports. The schedule shows 14 sports, so the total is 24. The 40 and 42 for FLORA are both right and differ only in how Hiyas is counted. The planning figures for sizing are 60 events and a 100-event stress case ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

FLORA 2026 distinct candidates:

- Sports (21): Alotanay, Badminton, Bagoongay, Basketball, Chess, Chinese Garter, Dampa, Darts, Futsal, Labay Tunga, Lato-Lato, Luksong Tinik, Patintero, Pickleball, Sepak Takraw, Soccer, Softball, Table Tennis, Takyan, Tug of War, Volleyball.
- Academic (8): Campus Patrol, Debate, Lathalain, Sabayang Pagbigkas, Short Film Making, Tagisan ng Talino, Talumpati, Tanghal Tula.
- Socio-Cultural (9): Barrio Fiesta, Battle of the Bands, Dance Battle Rumble, Departmental Parade, Larong Pinoy Competition, Marista Superstar, Narrative Duet, Pas de Deux, Vocal Solo.
- Hiyas: Closed-Door Interview, Talent Show and Coronation Night as one multi-stage contest. Since SEMS-71 each title is a pageant with weighted segments (D157, D160).
- Partner Clubs: Likas Teatro Play.

SIDHI 2025 distinct candidates:

- Sports (14): Badminton, Basketball, Chess, Darts, Futsal, Mobile Legends, Sepak Takraw, Soccer, Softball, Stumble Guys, Table Tennis, Tekken 8, Valorant, Volleyball.
- Academic (8): Campus Patrol, Debate, Dramatic Skit, Editorial Cartooning, Editorial Writing, Extemporaneous Speaking, Quiz Bowl, Trailer Making: Drama Parody.
- Socio-Cultural: Socio Night.
- No colour: Likas Teatro Play.

## What the schedules show about the data model

- Many events repeat across days as one tournament with one final rank. The model separates **event** (the competition that earns points) from **session** (a scheduled occurrence).
- The two years use different category sets, so categories are data.
- Gaming events (Tekken 8, Stumble Guys, Mobile Legends, Valorant) existed in 2025 and are coloured as Sports.
- FLORA lists one time per row and no end time. SIDHI lists a time range. The session end time is therefore optional (D33).
- Day numbers include 0.5, so `day_number` is a decimal.
- A row can carry two events (Editorial Writing and Editorial Cartooning), a header with sub-events (Night of Songs and Dances), or a judging session of an earlier event.
- Gender splits and individual versus team entries are not visible in either schedule (OI-08).
- Both schedules end with the note that a new file is sent if there are abrupt changes. The reschedule flow replaces that broadcast ([01-prd.md](01-prd.md)).

## Data quality issues

FLORA 2026 (`flora-2026.pdf`):

| ID | Issue |
|---|---|
| DQ-F1 | The page header says University Week 2026 while the table title says University Week 2025 |
| DQ-F2 | The title reads "T1FLORA", likely a typo |
| DQ-F3 | Luksong Tinik on Day 3 is printed at 2:00 AM, likely PM |
| DQ-F4 | On Day 1, Short Film Making shooting (7:00 AM) is listed after the Eucharistic Celebration (8:00 AM), so the list is not chronological |
| DQ-F5 | Likas Teatro Play on Day 4 has no time |
| DQ-F6 | On Day 2, Debate Rounds 3 and 4 and Short Film Making Editing share one merged 7:00 AM cell with two venues |
| DQ-F7 | Every row has one time and no end time |
| DQ-F8 | Multi-day tournaments (Basketball, Volleyball, Softball, Futsal, Soccer, Badminton) repeat across days |
| DQ-F9 | The Eucharistic Celebration is Academic blue but is not a competition |
| DQ-F10 | Closing Ceremony, Battle of the Bands and Awarding share one merged 5:30 PM cell and one venue |

SIDHI 2025 (`sidhi-2026.pdf`, file named for the academic year end):

| ID | Issue |
|---|---|
| DQ-S1 | Darts on Day 3 is printed as 08:00 AM to 12:00 AM |
| DQ-S2 | Likas Teatro Play on Day 3 has no category colour and no venue |
| DQ-S3 | The footer date "08 October 2025" differs from the header "As of October 16, 2025" |
| DQ-S4 | The venue is printed "Field" for the Opening Ceremony and "Open Field" elsewhere, and "LS 409 & 411" combines two venues |
| DQ-S5 | AVR 1 and RB appear as venues and AVR 1 is not in the FLORA schedule |
| DQ-S6 | Esports (Tekken 8, Stumble Guys, Mobile Legends, Valorant) are coloured as Sports |
| DQ-S7 | One row names two events (Editorial Writing and Editorial Cartooning), and their judging is one row |
| DQ-S8 | Day 0.5 is not an integer day |
| DQ-S9 | The Eucharistic Mass, Evangelical Service and Islamic Service are Academic blue but are not scored |
| DQ-S10 | Multi-day tournaments repeat across days, as in FLORA |

## COA 2026 point system (reference only)

Read from the COA University Week 2026 consolidation workbook in `docs/coa-excel` (kept out of git, D68) on 2026-11-13 by SEMS-50. It is how COA scored 2026 by hand. **It is not seeded and is not an SEMS default:** SSG enters each event's points table (D13, OI-07).

| Category | Major events (1st to 5th) | Minor events (1st to 4th) | Bonus |
|---|---|---|---|
| Academic | 1000, 875, 750, 625 | 500, 425, 350, 275 | Best Debater, Best Speaker, Best Anchor, Best Field Reporter, Best Thumbnail: 75 each |
| Socio-cultural | 1000, 875, 750, 625, 500 | none | Best Float 150, Pabibo 150 |
| Sports | 1000, 900, 800, 750 | 500, 400, 300, 250 | Pickleball faculty: 1000 to every college |
| Hiyas | Ginoo and Binibini 2500, 2350, 2175, 1975 | Best in Talent and Close-door Interview 325, 275, 225, 175 | Special awards 250, 225, 200, 175 Since SEMS-71 only the crown points count; the segment award points stay manual additions (D159, OI-244). Since SEMS-77 these are award places (D189), and a Best in award can suggest them from its segments (D190) |

Still added by hand in the workbook and not in SEMS: attendance per major event (OI-166, NG3). Bonus points and WOW cleanliness are no longer by hand: since SEMS-52 COA records each as an addition, typing the points SSG decided, and SEMS never presets them (D87 to D92, OI-164 closed). SEMS seeds no addition. Deductions are no longer by hand only: since SEMS-51 COA records each one in SEMS per team and event during the final deliberation, and a category total is the sum of its events (D79, D80, OI-165 closed). The workbook also lists deductions with no event; COA records such a deduction against the event it relates to (OI-186). SEMS seeds no deduction. The workbook carries four teams (BC, CEAT, CEAS, CHS), while SEMS seeds five.

## Hiyas 2026 guideline values (reference only)

Read from the Hiyas 2026 guideline in SEMS-77. **Not seeded and not an SEMS default:** SSG files each deduction as a deduction report and types each award's points. Where the guideline contradicts itself the open item is named.

Segment deductions (guideline IV.6 and M), filed on a segment (D184, D185, [09-scoring-rules.md](09-scoring-rules.md) "Deductions"):

| Violation | Sanction | Kind in SEMS |
|---|---|---|
| Absent from a practice, the pictorial, the parade or Hiyas on the Go | 5 percent of the Hiyas on the Go score | Percent, on Hiyas on the Go |
| Tardy at any of the activities in M | 2 percent of the Hiyas on the Go score | Percent, on Hiyas on the Go |
| Missed fitting of attires | 2 percent per day | Percent, the days times 2 in one report (2 days = 4) |
| Late advocacy entries and outputs | 5 percent per day | Percent, the days times 5 in one report |
| More than two back-up performers (Talent) | 5 points per judge | Points per judge, on Talent |
| Talent overtime | IV.7: 3 points per 15 seconds; M: 5 points per minute | Fixed points, as SSG enters. **The guideline conflicts (OI-275)** |
| Absent from the lectures or the closed-door interview, late arrival on pageant night, outside-made creative pants, advocacy entries past the one-day extension | NO SCORE or NO POINTS for the competition | No deduction: the score is entered as 0 |

Awards and points (guideline N and the COA workbook):

| Item | Value |
|---|---|
| Crown ranking points, Ginoo and Binibini | Winner 2500, first 2350, second 2175, third 1975, fourth 1750 (the guideline's five places; the COA workbook lists the first four) |
| Hiyas special awards | Places 1 to 4: 250, 225, 200, 175 (award places, D189) |
| Best Advocacy mix | Advocacy Campaign Video 20, advocacy campaign interview 20, Advocacy Campaign Speech 60 (a Best in award, D190). The 2026 template has no advocacy campaign interview segment, so SSG links the Closed-Door Interview or adds a segment (**OI-278**) |
| Crown tie (VII.7) | Another set of questions from the judges for the tied candidates; the higher score wins. SEMS opens a tiebreaker round on the Final Q and A with the same judges and criteria (D187) |

Other guideline points SEMS follows as written: the 2026 template prefills Hiyas on the Go as not judged, and COA enters its scores from the tally sheet (D183). The pre-pageant percentages of IX do not match VI.A (**OI-276**), and VII.3 averages only the top five while VII.1 lets every candidate answer (**OI-277**).

Quiz Bowl clincher (Academic guideline, rules 12 to 14): 40 questions and 16 reserve questions for a tie. A tie in any of the top three ranks goes to a sudden-death clincher; the tied teams' points reset to 0 and the first team to gain the lead wins. No code (D188): the volunteer enters the 40-question totals and the ranks after the clincher, and the remarks name the clincher.

## 2026 match formats and periods (reference only)

Read from the 2026 Sports guideline (VII, Specific sports guidelines) and the Academic guideline (Debate rule 15) in SEMS-78. **Not seeded and not an SEMS default** except where the demo column says so: SSG sets each event's competition format, Grand Final Reset, periods and college rule ([09-scoring-rules.md](09-scoring-rules.md), D192 to D198). General rule VII.3: double elimination for the sports, with matches for bronze, silver and gold; single elimination for every Larong Pinoy event.

| Event | Format in the guideline | Periods per match | Periods in the final | Winner rule and extra period | In SEMS |
|---|---|---|---|---|---|
| Volleyball | Double elimination (general rule) | 3 sets (25, 25, 15) | 5 sets, all to 25 | Most periods won | Double elimination, 3 and 5 Set. Demo: Volleyball (Women) (D200) |
| Basketball | Double elimination (general rule) | 4 quarters (8, 8, 8 and 10 minutes) | 4 | Highest total; the guideline names no overtime | Double elimination, 4 Quarter. Demo: Basketball (Women) with Overtime (D200) |
| Pickleball | MLP format, a group; "The Championship Game shall be played by Rank 1 and Rank 2 of the group" (rule 5) | 4 games (Women's Doubles, Men's Doubles, two Mixed Doubles), rally scoring to 21 | 4 | Most periods won; a DreamBreaker when tied 2 to 2 | Round robin and final, 4 Game, extra period DreamBreaker (D193). The guideline does not say how the group ranks teams (OI-283). Not in the demo (OI-285) |
| Table Tennis | Double elimination | 3 out of 5 games to 11 | 5 | Most periods won | Double elimination, 5 and 5 Game |
| Badminton | Double elimination | 2 out of 3 games to 21 | 3 | Most periods won | Double elimination, 3 and 3 Game |
| Softball | Double elimination | 3 innings | 3 | Highest total | Double elimination, 3 and 3 Inning |
| Sepak Takraw | Double elimination (general rule) | Best of 3 sets to 15 (17 at 14-14) in the elimination round | The guideline gives no championship count | Most periods won | Double elimination, 3 and 3 Set |
| Soccer, Futsal | Double elimination | None in SEMS | None | One score per side | Periods 0 |
| Darts | Double elimination (general rule); SDS format: singles, doubles, singles | 3 games | 3 | Most periods won | Double elimination, 3 and 3 Game |
| Chess | Swiss system, teams of three; board rule 3: a college with 1st and 2nd keeps only the highest rank, "also be applied for other ranks" | None | None | One place per college | Final ranking only with One place per college; no Swiss pairing (D198). Rounds and points are not given (OI-284). Demo: Chess (Men) as a round robin with the rule |
| Larong Pinoy | Single elimination | None | None | One score per side | Single elimination, periods 0 |
| Debate | Double elimination; "no twice to beat advantage shall be given during the championship round" (rule 15) | None | None | One score per side | Double elimination with Grand Final Reset off (D192). The demo keeps hand-made rounds (OI-285) SEMS-82: sides are Government and Opposition (D232) and the demo seeds debate with the reset off. |

The Socio-Cultural and WOW guidelines name no bracket, periods or several entries per college.

## WOW heart bands (reference only, uncertain)

Read from `docs/guidelines/VIVOMARISTA2026-INTERNALS-WOW-Guidelines.pdf` in SEMS-79. The table came out garbled in the text extraction, so **the values are uncertain** until SSG confirms them (OI-290). **Not seeded as a rule and not enforced:** COA records WOW as an addition for every team and types the points SSG decided (D208).

| Hearts | Points |
|---|---|
| 16 to 20 | 500 |
| 11 to 15 | 300 |
| 1 to 10 | 200 |

The demo records "WOW: 16 to 20 hearts", 500 points for every team with no place (D209).

## Demo category deduction (reference only)

The demo files one pending SSG report of 50 points on the Socio-Cultural total of the team of the Departmental Parade (D209). The value is a demo example, not a guideline value. It shows a deduction that comes off a category total and not off one event (D204).

## Sample event import (CSV)

The `end` column is optional (D33). The `day` column accepts decimals such as 0.5. The `format` column takes a `ScoringFormat` value and is ignored when `scored` is FALSE, where it is stored as `rank_points` because the column is not null. The sample drops the `entry_type` column of the PRD draft: the data model has no such column and individual versus team entries are open (OI-08). Times are illustrative and real times come from the schedules.

```csv
event_name,category,venue,day,start,end,format,scored
Basketball,Sports,Covered Area 1,1,08:00,18:00,rank_points,TRUE
Debate,Academic,Auditorium,1,09:00,17:00,rank_points,TRUE
Eucharistic Celebration,Academic,Covered Area 1,1,08:00,,rank_points,FALSE
Softball,Sports,Open Field,0.5,08:00,15:00,rank_points,TRUE
```

The import is a Release 2 feature (FR-EVT-015) with a dry-run preview.

## VIVOMARISTA 2026 schedule seed

`ScheduleSeeder` seeds the real schedule of 12 to 18 December 2026 from the checked-in `ScheduleData` (D271 to D275). It holds no result and no account. The edition is named VIVOMARISTA 2026, runs from 12 to 18 December and has a release delay of 120 minutes and the tie rules total points then manual. Day 0 is 12 December, Day 0.5 is 13 December, then Day 1 to Day 5 are 14 to 18 December. Times are written in Asia/Manila and stored in UTC.

| Family | Events | Format and rounds | Points tier |
|---|---|---|---|
| Sports double elimination | Women's and Men's Basketball, Women's and Men's Volleyball, Women's Futsal, Men's Soccer, Women's and Men's Darts, Men's Sepak Takraw | Nine matches each from the five-team planner, W1 to W7, L1 to L5 and the Finals resolved as sources. Sepak Takraw game 5 has no time | Sports major |
| Sports round robin and final | Women's and Men's Softball | Eleven matches each, ten league matches and the Final | Sports major |
| Sports single events and blocks | Alotanay, Patintero, Labay Tunga, Dampa, Tug of War, Larong Pinoy Relay, Takyan, Badminton M&W, Table Tennis M&W, Chess M&W, Pickleball (College/Personnel) | One ranked round per row. Pickleball has two. Takyan is not scored | Sports minor, Pickleball major |
| Sports and Alumni windows | Darts M&W, Sepak Takraw (Men), Pickleball (Alumni) | One session each, not scored | None |
| Academic scored | Modified Asian Parliamentary Debate, Quiz Bowl | Debate has 13 sessions and one unscheduled Final ranking round, the Quiz Bowl has one round | Academic major |
| Academic judged | Campus Patrol, Dramatic Skit | One judged round each | Academic major |
| Academic judged | Short Film Making, Extemporaneous Speaking, Editorial Writing, Editorial Cartooning | Sessions for the production windows and one judged round | Academic minor |
| Socio-Cultural judged | Departmental Parade, Creative Yell, Vocal Solo, Narrative Duet, Marista Superstar, Urban Folk Dance, Pas de Deux, Lyrical Hip Hop, Battle of the Bands | One judged round each | Socio-Cultural |
| Hiyas pageants | Hiyas ng NDDU: Binibini and Hiyas ng NDDU: Ginoo | Ten segments each from the 2026 template, nine judged and Hiyas on the Go not judged | Hiyas |
| Program events | Services, rehearsals, openings, awarding, Caroling and the rest | One session each, not scored | None |

Counts after a run: 85 events (63 schedule events, 2 pageants, 20 segments), 425 entries, 46 sessions, 150 rounds of which 103 are bracket matches, 202 round sides, 200 points rows, 33 judging setups and 128 criteria. The slots per day are 7, 18, 20, 35, 53, 20 and 25, which is the 176 schedule rows plus the two rows that Editorial Writing and Cartooning share.

Judging weights come from each guideline table and every set totals 100. Placement points are in tenths. Academic major 10000, 8750, 7500, 6250, 5000. Academic minor 5000, 4250, 3500, 2750, 2000. Socio-Cultural 10000, 8750, 7500, 6250, 5000. Sports major 10000, 8000, 7000, 6000, 5000. Sports minor 5000, 4000, 3500, 3000, 2500. Hiyas 25000, 23500, 21750, 19750, 17500.

## Demo schedule

`DemoIntramuralsSeeder` builds a local demo edition named `Vivo Marista 2026 (Demo)` from both schedules (D50, D74). Its data lives in one place, `database/seeders/Demo/DemoScenario.php`. Every value below is a demo value, not the 2026 event list (OI-49).

- Events: the FLORA 2026 events plus the 11 events only SIDHI 2025 has (Mobile Legends, Stumble Guys, Tekken 8, Valorant, Dramatic Skit, Editorial Cartooning, Editorial Writing, Extemporaneous Speaking, Quiz Bowl, Trailer Making: Drama Parody, Socio Night). With Ballroom Dancing and the splits below that is 59 scored events and 7 not scored, 66 events. The scenario lists 172 schedule slots; since SEMS-67 a slot of a round becomes that round's own schedule, so the demo stores 30 sessions (production sessions and events without rounds) and 0 session team links.
- Not scored (`is_scored = false`, OI-46, OI-47): Eucharistic Celebration, Evangelical Service, Islamic Service, Opening Ceremony, Likas Teatro Play, Closing Ceremony, Awarding.
- An event in both schedules keeps its FLORA sessions. A SIDHI-only event keeps its SIDHI day, time and end time.
- Days are relative to the day the seeder runs: Day 0 to Day 5, with today as Day 3 in Asia/Manila. No calendar date is written into the data (OI-43).
- Basketball, Volleyball, Futsal, Badminton, Table Tennis, Sepak Takraw and Chess are split into Men and Women events, and Hiyas ng NDDU into `Hiyas ng NDDU: Binibini` and `Hiyas ng NDDU: Ginoo`, as the COA workbooks judge the two titles apart (D75, OI-98). No other event is split.
- Chess stays Sports, as both schedules colour it.
- Awards (SEMS-69, D146): Best Debater (75 points) and Best Speaker (0 points) for Debate, with no winner and no name. Every other award of the COA workbook is left to SSG.
- Each scored event gets the COA 2026 tier of its category as its points table (D76). Major: the Sports team tournaments Basketball, Volleyball, Futsal, Softball, Soccer, Sepak Takraw, plus Darts and Pickleball; the Academic Debate, Campus Patrol, Sabayang Pagbigkas, Tanghal Tula, Tagisan ng Talino, Short Film Making, Quiz Bowl, Dramatic Skit and Trailer Making: Drama Parody. Minor: every other Sports and Academic event, Badminton, Table Tennis and Chess included, as the workbook scores them. Socio-Cultural and Hiyas have one tier each. Fifth place is ASSUMED: the workbook has four teams.
- The public page `/schedule` (SEMS-45) shows the demo's 30 sessions and its scheduled rounds locally (one row per game since SEMS-59, a match round per game since SEMS-67), and the 7 unscored events appear with "Not scored".

### Demo rounds

Every competitive event plays rounds, **ASSUMED for the demo only**, built from the COA workbooks and both schedules. Since SEMS-67 (D133, which amends D77 and D116) the demo builds them like this:

- Every game of a `matches` row in the scenario is its own match round named "Round N", where N is the sequence over the event, numbered in row order. It has its own slot: the row's window split evenly between its games, or 60 minutes per game when the row has no end. Its two teams are its sides.
- In a playoff row (not cumulative), a team that played an earlier playoff match is the winner or loser of that earlier round. So in Basketball (Women) the Battle for Third is "Loser of Round 11 vs Loser of Round 12" and the Championship "Winner of Round 11 vs Winner of Round 12". Elimination, group and pool rows (cumulative) use the teams themselves.
- The result remarks name the stage and the game, such as "Semifinals, game 2: CEAS 69 vs BC 71.", plus the row note.
- A `scores` row (heats, Swiss chess, quiz, traditional games) and a judged row stays one ranked or judged round, now with its own schedule instead of a session.
- Since SEMS-70 (D148) a `bracket` row builds an event through `GenerateBracketAction` from a format and a seeding, and lists the slot and result of each planned match in play order (`DemoBracketSpec`). The demo refuses a bracket row with more or fewer results than planned matches, or a draw in an elimination match. Three events use it: Basketball (Men) single elimination with a Battle for Third, Volleyball (Men) double elimination of 5 teams where the losers champion wins the Grand Final so the reset is played, and Chess (Men) round robin of 5 teams, 10 matches in 5 rounds with two draws. 24 generated rounds.
- Totals: 323 rounds (266 match, 21 judged, 36 other ranked) and 532 sides, 76 of them from earlier rounds (SEMS-70; 332, 270, 41, 540 and 66 before). Only the final ranking feeds the standings (D12). For the three bracket events the system builds it from the approved matches (D152); for every other event it is entered or tabulated.
- Each round that is not judged gets a primary volunteer rotated by its day (the cast volunteer for the event index plus the day), and each scored event keeps one primary whole-event volunteer for the final ranking: 361 assignments, 302 of them per round (D134, SEMS-70).

| Format | Events | Rounds | Round result |
|---|---|---|---|
| Single elimination (SEMS-70) | Basketball (Men) | Quarterfinal, Semifinal 1 and 2, Battle for Third, Final, generated | One match round per game, a walkover in the Quarterfinal. The bracket places the teams |
| Double elimination (SEMS-70) | Volleyball (Men) | Winners Quarterfinal, Winners Semifinal 1 and 2, Losers Round 2, Winners Final, Losers Semifinal, Losers Final, Grand Final, Grand Final Reset, generated | Set counts as raw score. The bracket places the teams |
| Round robin (SEMS-70) | Chess (Men) | Rounds 1 to 5, two matches each, generated | 1, 0 or 0.5 each as raw score, two draws. The league table places the teams |
| Team tournament | Basketball, Volleyball, Futsal, Badminton, Table Tennis, Sepak Takraw (each Men and Women, but Basketball (Men) and Volleyball (Men) since SEMS-70), Softball, Soccer | Elimination (or Elimination Day 1 and Day 2), Semifinals (1st against 4th, 2nd against 3rd), Battle for Third, Championship | One match round per game: the winner ranked 1, the loser 2, each side's game score as raw score. Playoff games take the winners and losers of the Semifinals |
| Esports | Mobile Legends, Valorant; Tekken 8 | Group Stage, Semifinals (Top 4 for Tekken 8), Grand Final | As above, best of three or first to three |
| Heats | Stumble Guys | Heat 1, Heat 2, Final Heat | Points as raw score, the forfeit team out of every heat |
| Swiss | Chess (Women; Men until SEMS-70) | Rounds 1 to 5 | Cumulative points 0 to 5 in steps of 0.5, a bye scores one point |
| Quiz | Quiz Bowl, Tagisan ng Talino | Easy Round, Average Round, Difficult Round, Clincher | Cumulative points; the Clincher breaks a tie for second |
| Pool and final | Pickleball; Tug of War | Pool Play, Gold Medal Match; Elimination Pulls, Semifinal Pulls, Final Pull | As the team tournament |
| Elimination and final | Alotanay (Elimination Heats), Darts (Qualifying Legs), Dampa, Takyan, Labay Tunga, Luksong Tinik, Lato-Lato, Patintero, Chinese Garter, Bagoongay | Elimination, Final | Points as raw score |
| Debate | Debate | Rounds 1 and 2, Rounds 3 and 4, Semi-Finals, Championship | Government against Opposition, the ballots of three judges as score |
| Judged | Hiyas ng NDDU: Binibini and Ginoo | Closed-Door Interview (Day 1), Talent Show (Day 2), Festival Attire, Sports Attire, Production Number, Evening and Formal Wear, Final Q and A (Day 4) | Judge scores, `average`, five judges; the Final Q and A tabulation is the final ranking (`last_round_only`) Since SEMS-71 each title is a Socio-Cultural pageant with ten segments (Hiyas on the Go, Closed-Door Interview, Advocacy Campaign Video, Talent, Advocacy Campaign Speech, Production Number, Sports Attire, Festival Attire, Evening Gown and Formal Wear, Final Q and A) at the 2026 COA weights, each a judged `average` event; the system builds the crown (D157 to D160) |
| Judged | Vocal Solo, Dance Battle Rumble, Sabayang Pagbigkas, Ballroom Dancing, Extemporaneous Speaking, Talumpati, Battle of the Bands | One judged round each, named after its show (Night of Songs and Dances, Academic and Literary Night, Final Dance, Performance) | Its tabulation is the final ranking |

Writing, film and parade events keep their production sessions (Shooting, Editing, Writing, Drawing, Premiere, Judging) and have no rounds: a session is not a round. Which events play no rounds is the scenario's choice and not confirmed by the owner, and the demo has no Hip hop event (OI-236).

Judging criteria per event (D78), labels from the COA workbooks, weights totalling 100: Talent (Stage Presence 30, Timing and Execution 30, Uniqueness and Creativity 30, Audience Impact 10) for Vocal Solo, Dance Battle Rumble and Battle of the Bands; Production Number (Poise, Bearing and Stage Presence 40, Mastery and Gracefulness 30, Resourcefulness 20, Overall Impact 10) for Ballroom Dancing; Final Q and A (Content, Substance and Relevance 40, Mastery of Language 30, Confidence and Assertiveness 20, Personality and Emotional Control 10) for Sabayang Pagbigkas, Extemporaneous Speaking and Talumpati; and one balanced Hiyas set for all seven segments (Content, Substance and Relevance 30, Poise, Bearing and Stage Presence 30, Mastery of Language 20, Overall Impact 20), because criteria belong to the event, not the round (round-level criteria are R2). The workbook's weighted crown formula (minor awards 40, Final Q and A 60) is not modelled: SEMS takes the last round's ranking.

Data quality resolutions the demo applies. Each one is **ASSUMED for the demo only**.

| Issue | Demo resolution |
|---|---|
| DQ-F1, DQ-F2 | Not used: the demo takes no titles from the PDF |
| DQ-F3 | Luksong Tinik at 2:00 PM |
| DQ-F4 | Not used: sessions are stored by day and time |
| DQ-F5, DQ-S2 | Likas Teatro Play takes the SIDHI time, 08:00 to 17:00, at the Auditorium on Day 4, and is not scored (OI-47) |
| DQ-F6 | Debate Rounds 3 and 4 (Auditorium) and Short Film Making Editing (LS 409) are separate sessions of their events at 7:00 AM on Day 2 |
| DQ-F7 | A FLORA session has no end time, and the seeder leaves it empty (D33) |
| DQ-F8, DQ-S10 | One event with one session per day it is played |
| DQ-F9, DQ-S9 | The Eucharistic Celebration and the Evangelical and Islamic Services are not scored. The SIDHI Eucharistic Mass is the FLORA Eucharistic Celebration |
| DQ-F10 | Closing Ceremony, Battle of the Bands and Awarding are three events with one 5:30 PM session each at Covered Area 1 |
| DQ-S1 | Not used: Darts keeps its FLORA session (Day 2, RB) |
| DQ-S3 | Not used: the demo takes no dates from the PDF |
| DQ-S4 | "Field" is not used. "LS 409 & 411" is split: Trailer Making Editing at LS 409, Editorial Writing at LS 409, Editorial Cartooning at LS 411 |
| DQ-S5 | AVR 1 is used for the Islamic Service. The Debate Semi-Finals keep the FLORA venue, HRM Building |
| DQ-S6 | Esports stay in Sports |
| DQ-S7 | Editorial Writing and Editorial Cartooning are two events, each with its own judging session at LS 411 on Day 4 |
| DQ-S8 | SIDHI Day 0.5 is Day 0 |

## Transcription of FLORA 2026

Source: `flora-2026.pdf`, 4 pages, as of 2026-03-15. Colours are the legend colours of the row. "Role" is the reading used for the counts above. Times and venues are copied as printed, with the spacing before AM and PM normalised. The PDF prints 69 schedule rows and this table has the same 69.

| Day | Schedule entry | Time | Venue | Colour | Role | Event in the data model |
|---|---|---|---|---|---|---|
| Day 0 (Mar 22, Sun) | Alotanay | 4:00 PM | Open Field | Sports | event | Alotanay |
| Day 1 (Mar 23, Mon) | Eucharistic Celebration | 8:00 AM | Covered Area 1 | Academic | not scored (probable) | none |
| Day 1 (Mar 23, Mon) | Short Film Making Shooting | 7:00 AM | NDDU Grounds | Academic | session | Short Film Making |
| Day 1 (Mar 23, Mon) | Basketball | 10:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 1 (Mar 23, Mon) | Pickleball | 10:00 AM | Takraw Court | Sports | session | Pickleball |
| Day 1 (Mar 23, Mon) | Debate Rounds 1 & 2 | 1:00 PM | Auditorium | Academic | session | Debate |
| Day 1 (Mar 23, Mon) | Hiyas Closed-Door Interview | 1:00 PM | Conference Room C | Hiyas | session | Hiyas ng NDDU |
| Day 1 (Mar 23, Mon) | Opening Ceremony | 3:00 PM | Open Field | Socio-Cultural | not scored (probable) | none |
| Day 1 (Mar 23, Mon) | Departmental Parade | 3:00 PM | Open Field | Socio-Cultural | event | Departmental Parade |
| Day 1 (Mar 23, Mon) | Larong Pinoy Competition | 3:00 PM | Open Field | Socio-Cultural | event | Larong Pinoy Competition |
| Day 1 (Mar 23, Mon) | Barrio Fiesta | 3:00 PM | Open Field | Socio-Cultural | event | Barrio Fiesta |
| Day 2 (Mar 24, Tue) | Debate Rounds 3 & 4 | 7:00 AM | Auditorium | Academic | session | Debate |
| Day 2 (Mar 24, Tue) | Short Film Making Editing | 7:00 AM | LS 409 | Academic | session | Short Film Making |
| Day 2 (Mar 24, Tue) | Basketball | 8:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 2 (Mar 24, Tue) | Table Tennis | 8:00 AM | Fitness Center | Sports | session | Table Tennis |
| Day 2 (Mar 24, Tue) | Darts | 8:00 AM | RB | Sports | session | Darts |
| Day 2 (Mar 24, Tue) | Pickleball | 8:00 AM | Takraw Court | Sports | session | Pickleball |
| Day 2 (Mar 24, Tue) | Softball | 8:00 AM | Open Field | Sports | session | Softball |
| Day 2 (Mar 24, Tue) | Volleyball | 9:00 AM | Covered Area 2 | Sports | session | Volleyball |
| Day 2 (Mar 24, Tue) | Lathalain | 9:00 AM | LS 411 | Academic | session | Lathalain |
| Day 2 (Mar 24, Tue) | Dampa | 10:00 AM | Tennis Court | Sports | event | Dampa |
| Day 2 (Mar 24, Tue) | Futsal | 11:00 AM | Covered Area 1 | Sports | session | Futsal |
| Day 2 (Mar 24, Tue) | Hiyas Talent Show | 1:00 PM | Auditorium | Hiyas | session | Hiyas ng NDDU |
| Day 2 (Mar 24, Tue) | Takyan | 2:00 PM | Tennis Court | Sports | event | Takyan |
| Day 2 (Mar 24, Tue) | Soccer | 3:00 PM | Open Field | Sports | session | Soccer |
| Day 2 (Mar 24, Tue) | Night of Songs and Dances | 5:30 PM | Covered Area 1 | Socio-Cultural | group header | none |
| Day 2 (Mar 24, Tue) | Vocal Solo | 5:30 PM | Covered Area 1 | Socio-Cultural | event | Vocal Solo |
| Day 2 (Mar 24, Tue) | Narrative Duet | 5:30 PM | Covered Area 1 | Socio-Cultural | event | Narrative Duet |
| Day 2 (Mar 24, Tue) | Marista Superstar | 5:30 PM | Covered Area 1 | Socio-Cultural | event | Marista Superstar |
| Day 2 (Mar 24, Tue) | Pas de Deux | 5:30 PM | Covered Area 1 | Socio-Cultural | event | Pas de Deux |
| Day 2 (Mar 24, Tue) | Dance Battle Rumble | 5:30 PM | Covered Area 1 | Socio-Cultural | event | Dance Battle Rumble |
| Day 3 (Mar 25, Wed) | Basketball | 8:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 3 (Mar 25, Wed) | Badminton | 8:00 AM | Takraw Court | Sports | session | Badminton |
| Day 3 (Mar 25, Wed) | Softball | 8:00 AM | Open Field | Sports | session | Softball |
| Day 3 (Mar 25, Wed) | Volleyball | 9:00 AM | Covered Area 2 | Sports | session | Volleyball |
| Day 3 (Mar 25, Wed) | Labay Tunga | 9:00 AM | Tennis Court | Sports | event | Labay Tunga |
| Day 3 (Mar 25, Wed) | Futsal | 11:00 AM | Covered Area 1 | Sports | session | Futsal |
| Day 3 (Mar 25, Wed) | Luksong Tinik | 2:00 AM (as printed) | Tennis Court | Sports | event | Luksong Tinik |
| Day 3 (Mar 25, Wed) | Soccer | 3:00 PM | Open Field | Sports | session | Soccer |
| Day 3 (Mar 25, Wed) | Academic and Literary Night | 4:30 PM | Covered Area 1 | Academic | group header | none |
| Day 3 (Mar 25, Wed) | Campus Patrol | 5:10 PM | Covered Area 1 | Academic | event | Campus Patrol |
| Day 3 (Mar 25, Wed) | Tanghal Tula | 6:20 PM | Covered Area 1 | Academic | event | Tanghal Tula |
| Day 3 (Mar 25, Wed) | Sabayang Pagbigkas | 7:00 PM | Covered Area 1 | Academic | event | Sabayang Pagbigkas |
| Day 4 (Mar 26, Thu) | Likas Teatro Play | (blank) | Auditorium | Partner Clubs | event | Likas Teatro Play |
| Day 4 (Mar 26, Thu) | Chess | 8:00 AM | Library | Sports | event | Chess |
| Day 4 (Mar 26, Thu) | Badminton | 8:00 AM | Takraw Court | Sports | session | Badminton |
| Day 4 (Mar 26, Thu) | Softball | 8:00 AM | Open Field | Sports | session | Softball |
| Day 4 (Mar 26, Thu) | Volleyball | 9:00 AM | Covered Area 2 | Sports | session | Volleyball |
| Day 4 (Mar 26, Thu) | Lato-Lato | 9:00 AM | Tennis Court | Sports | event | Lato-Lato |
| Day 4 (Mar 26, Thu) | Patintero | 10:00 AM | Tennis Court | Sports | event | Patintero |
| Day 4 (Mar 26, Thu) | Debate Semi-Finals | 10:00 AM | HRM Building | Academic | session | Debate |
| Day 4 (Mar 26, Thu) | Judging for Short Film Making | 1:00 PM | LS 411 | Academic | judging session | Short Film Making |
| Day 4 (Mar 26, Thu) | Judging for Lathalain | 1:00 PM | LS 409 | Academic | judging session | Lathalain |
| Day 4 (Mar 26, Thu) | Tug of War | 2:00 PM | Open Field | Sports | event | Tug of War |
| Day 4 (Mar 26, Thu) | Soccer | 3:00 PM | Open Field | Sports | session | Soccer |
| Day 4 (Mar 26, Thu) | Hiyas Coronation Night | 4:30 PM | Covered Area 1 | Hiyas | session | Hiyas ng NDDU |
| Day 5 (Mar 27, Fri) | Basketball | 8:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 5 (Mar 27, Fri) | Sepak Takraw | 8:00 AM | Takraw Court | Sports | event | Sepak Takraw |
| Day 5 (Mar 27, Fri) | Softball | 8:00 AM | Open Field | Sports | session | Softball |
| Day 5 (Mar 27, Fri) | Volleyball | 9:00 AM | Covered Area 2 | Sports | session | Volleyball |
| Day 5 (Mar 27, Fri) | Debate Championship | 10:00 AM | Auditorium | Academic | session | Debate |
| Day 5 (Mar 27, Fri) | Talumpati | 1:00 PM | Auditorium | Academic | event | Talumpati |
| Day 5 (Mar 27, Fri) | Chinese Garter | 1:00 PM | Open Field | Sports | event | Chinese Garter |
| Day 5 (Mar 27, Fri) | Bagoongay | 1:30 PM | Open Field | Sports | event | Bagoongay |
| Day 5 (Mar 27, Fri) | Soccer | 3:00 PM | Open Field | Sports | session | Soccer |
| Day 5 (Mar 27, Fri) | Tagisan ng Talino | 3:00 PM | Auditorium | Academic | event | Tagisan ng Talino |
| Day 5 (Mar 27, Fri) | Closing Ceremony | 5:30 PM | Covered Area 1 | Socio-Cultural | not scored (probable) | none |
| Day 5 (Mar 27, Fri) | Battle of the Bands | 5:30 PM | Covered Area 1 | Socio-Cultural | event | Battle of the Bands |
| Day 5 (Mar 27, Fri) | Awarding | 5:30 PM | Covered Area 1 | Socio-Cultural | not scored (probable) | none |

## Transcription of SIDHI 2025

Source: `sidhi-2026.pdf`, 3 pages, as of 2025-10-16. The PDF prints 54 schedule rows. This table has 58 because it splits the rows that carry several events and marks each derived row.

| Day | Schedule entry | Time | Venue | Colour | Role | Event in the data model |
|---|---|---|---|---|---|---|
| Day 0 (Oct 25, Sat) | Softball | 08:00 AM - 03:00 PM | Open Field | Sports | session | Softball |
| Day 0.5 (Oct 26, Sun) | Basketball | 08:00 AM - 05:00 PM | Covered Area 1 | Sports | session | Basketball |
| Day 0.5 (Oct 26, Sun) | Badminton | 08:00 AM - 05:00 PM | Takraw Court | Sports | session | Badminton |
| Day 0.5 (Oct 26, Sun) | Darts | 08:00 AM - 05:00 PM | RB | Sports | session | Darts |
| Day 0.5 (Oct 26, Sun) | Volleyball | 09:00 AM - 01:00 PM | Covered Area 2 | Sports | session | Volleyball |
| Day 0.5 (Oct 26, Sun) | Softball | 08:00 AM - 03:00 PM | Open Field | Sports | session | Softball |
| Day 0.5 (Oct 26, Sun) | Tekken 8 | 08:00 AM - 05:00 PM | Fitness Center | Sports | event | Tekken 8 |
| Day 0.5 (Oct 26, Sun) | Stumble Guys | 08:00 AM - 05:00 PM | Fitness Center | Sports | event | Stumble Guys |
| Day 1 (Oct 27, Mon) | Eucharistic Mass | 07:00 AM - 9:30 AM | Covered Area 1 | Academic | not scored (probable) | none |
| Day 1 (Oct 27, Mon) | Evangelical Service | 07:00 AM - 9:30 AM | Auditorium | Academic | not scored (probable) | none |
| Day 1 (Oct 27, Mon) | Islamic Service | 07:00 AM - 9:30 AM | AVR 1 | Academic | not scored (probable) | none |
| Day 1 (Oct 27, Mon) | Basketball | 11:00 AM - 02:00 PM | Covered Area 1 | Sports | session | Basketball |
| Day 1 (Oct 27, Mon) | Volleyball | 11:00 AM - 02:00 PM | Covered Area 2 | Sports | session | Volleyball |
| Day 1 (Oct 27, Mon) | Badminton | 11:00 AM - 02:00 PM | Takraw Court | Sports | session | Badminton |
| Day 1 (Oct 27, Mon) | Debate Round 1 & 2 | 1:30 PM - 5:30 PM | Auditorium | Academic | session | Debate |
| Day 1 (Oct 27, Mon) | Opening Ceremony | 03:00 PM - 08:00 PM | Field (as printed) | Socio-Cultural | not scored (probable) | none |
| Day 2 (Oct 28, Tue) | Debate Round 3 & 4 | 8:00 AM - 12:00 PM | Auditorium | Academic | session | Debate |
| Day 2 (Oct 28, Tue) | Basketball | 08:00 AM - 11:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 2 (Oct 28, Tue) | Badminton | 08:00 AM - 05:00 PM | Takraw Court | Sports | session | Badminton |
| Day 2 (Oct 28, Tue) | Volleyball | 09:00 AM - 02:00 PM | Covered Area 2 | Sports | session | Volleyball |
| Day 2 (Oct 28, Tue) | Mobile Legends | 09:00 AM - 04:00 PM | Library | Sports | event | Mobile Legends |
| Day 2 (Oct 28, Tue) | Futsal | 11:00 AM - 02:00 PM | Covered Area 1 | Sports | session | Futsal |
| Day 2 (Oct 28, Tue) | Softball | 08:00 AM - 03:00 PM | Open Field | Sports | session | Softball |
| Day 2 (Oct 28, Tue) | Soccer | 03:00 PM - 06:00 PM | Open Field | Sports | session | Soccer |
| Day 2 (Oct 28, Tue) | Debate Round 5 & 6 | 1:30 PM - 5:30 PM | Auditorium | Academic | session | Debate |
| Day 2 (Oct 28, Tue) | Trailer Making: Drama Parody, Shooting | 7:30 AM - 1:30 PM | NDDU Grounds | Academic | session | Trailer Making: Drama Parody |
| Day 2 (Oct 28, Tue) | Trailer Making: Drama Parody, Editing | 2:30 PM - 7:30 PM | LS 409 & 411 | Academic | session | Trailer Making: Drama Parody |
| Day 2 (Oct 28, Tue) | Socio Night | 05:30 PM - 08:00 PM | Covered Area 1 | Socio-Cultural | event | Socio Night |
| Day 3 (Oct 29, Wed) | Likas Teatro Play | 08:00 AM - 5:00 PM | (blank) | No colour | event | Likas Teatro Play |
| Day 3 (Oct 29, Wed) | Basketball | 08:00 AM - 10:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 3 (Oct 29, Wed) | Debate Semi-Finals | 8:00 AM - 10:00 AM | AVR 1 | Academic | session | Debate |
| Day 3 (Oct 29, Wed) | Table Tennis | 08:00 AM - 05:00 PM | Fitness Center | Sports | event | Table Tennis |
| Day 3 (Oct 29, Wed) | Chess | 08:00 AM - 05:00 PM | Library | Sports | event | Chess |
| Day 3 (Oct 29, Wed) | Darts | 08:00 AM - 12:00 AM (as printed) | RB | Sports | session | Darts |
| Day 3 (Oct 29, Wed) | Volleyball | 09:00 AM - 02:00 PM | Covered Area 2 | Sports | session | Volleyball |
| Day 3 (Oct 29, Wed) | Sepak Takraw | 09:00 AM - 02:00 PM | Takraw Court | Sports | event | Sepak Takraw |
| Day 3 (Oct 29, Wed) | Futsal | 10:00 AM - 01:00 PM | Covered Area 1 | Sports | session | Futsal |
| Day 3 (Oct 29, Wed) | Softball | 08:00 AM - 03:00 PM | Open Field | Sports | session | Softball |
| Day 3 (Oct 29, Wed) | Soccer | 03:00 PM - 06:00 PM | Open Field | Sports | session | Soccer |
| Day 3 (Oct 29, Wed) | Academic and Literary Night (header: Dramatic Skit, Campus Patrol, Trailer Making Premiere) | 4:30 PM - 9:30 PM | Covered Area 1 | Academic | group header | none |
| Day 3 (Oct 29, Wed) | Dramatic Skit (derived from the header row above) | 4:30 PM - 9:30 PM | Covered Area 1 | Academic | event | Dramatic Skit |
| Day 3 (Oct 29, Wed) | Campus Patrol (derived from the header row above) | 4:30 PM - 9:30 PM | Covered Area 1 | Academic | event | Campus Patrol |
| Day 3 (Oct 29, Wed) | Trailer Making Premiere (derived from the header row above) | 4:30 PM - 9:30 PM | Covered Area 1 | Academic | session | Trailer Making: Drama Parody |
| Day 4 (Oct 30, Thu) | Extemporaneous Speaking | 7:30 AM - 9:30 AM | Auditorium | Academic | event | Extemporaneous Speaking |
| Day 4 (Oct 30, Thu) | Basketball | 08:00 AM - 10:00 AM | Covered Area 1 | Sports | session | Basketball |
| Day 4 (Oct 30, Thu) | Softball | 08:00 AM - 03:00 PM | Open Field | Sports | session | Softball |
| Day 4 (Oct 30, Thu) | Sepak Takraw | 09:00 AM - 12:00 NN | Takraw Court | Sports | session | Sepak Takraw |
| Day 4 (Oct 30, Thu) | Volleyball | 09:00 AM - 02:00 PM | Covered Area 2 | Sports | session | Volleyball |
| Day 4 (Oct 30, Thu) | Valorant | 09:00 AM - 04:00 PM | Fitness Center | Sports | event | Valorant |
| Day 4 (Oct 30, Thu) | Editorial Writing and Editorial Cartooning (one row, two events) | 9:30 AM - 11:30 AM | LS 409 & 411 | Academic | event | Editorial Writing |
| Day 4 (Oct 30, Thu) | Editorial Cartooning (second event of the row above) | 9:30 AM - 11:30 AM | LS 409 & 411 | Academic | event | Editorial Cartooning |
| Day 4 (Oct 30, Thu) | Futsal | 10:00 AM - 01:00 PM | Covered Area 1 | Sports | session | Futsal |
| Day 4 (Oct 30, Thu) | Debate Championship | 10:30 AM - 12:30 PM | Auditorium | Academic | session | Debate |
| Day 4 (Oct 30, Thu) | Judging for Editorial Writing and Editorial Cartooning | 1:30 PM - 3:30 PM | LS 411 | Academic | judging session | Editorial Writing |
| Day 4 (Oct 30, Thu) | Judging for Trailer Making: Drama Parody | 1:30 PM - 3:30 PM | LS 409 | Academic | judging session | Trailer Making: Drama Parody |
| Day 4 (Oct 30, Thu) | Quiz Bowl | 1:30 PM - 5:30 PM | Auditorium | Academic | event | Quiz Bowl |
| Day 4 (Oct 30, Thu) | Soccer | 03:00 PM - 6:00 PM | Open Field | Sports | session | Soccer |
| Day 4 (Oct 30, Thu) | Closing Ceremony | 04:30 PM - 09:30 PM | Covered Area 1 | Socio-Cultural | not scored (probable) | none |
