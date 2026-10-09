# TrackBase: Unified Scoring System (USS): PRD Generation Prompt

> **How to use this file.** Paste the whole file into a fresh AI session (Claude, with web search enabled and the TrackBase folder attached). The AI must first run the interview in Section 14, then research, then write the full Product Requirements Document as a single Markdown file. Nothing in this prompt authorizes writing application code.

---

## 0. Table of Contents

1. Role and mission
2. Hard rules (read before doing anything)
3. Project snapshot
4. Organizations and people involved
5. The current workflow and why it fails
6. The target workflow
7. Decisions already confirmed
8. Items I flagged as unknown (must appear as open items in the PRD)
9. System surfaces and the access matrix
10. Functional requirements to detail
11. Architecture requirements
12. Tech stack requirements and research duties
13. Design and branding requirements
14. Interview protocol (ask me before writing)
15. Reference data: events from last academic year
16. Infrastructure sizing request
17. Required PRD structure
18. Quality bar and self-check
19. Output instructions

---

## 1. Role and mission

You are a senior product manager, solutions architect and technical writer working together. Your job is to produce one complete, implementation-ready **Product Requirements Document (PRD)** for **TrackBase: Unified Scoring System (USS)**.

The PRD will be handed to a student development team (Junior Programmers Group, JPG) and used to build the system. It must be detailed enough that a developer who never met me can build from it, and honest enough that I can show it to the Supreme Student Government (SSG), the Commission on Audit (COA) and The Voice Publication (TVP) without anyone feeling misled.

**This is a prompt, not a build order.** Do not write application code, scaffold repos, or generate migrations. Short code or schema snippets inside the PRD are allowed only when they clarify a requirement.

## 2. Hard rules (read before doing anything)

1. **Interview first.** Before writing the PRD, ask me the questions in Section 14, in an interactive way, a few at a time. Do not dump all questions in one wall. Wait for my answers. Ask follow-ups where my answer is vague. If I say "not sure" or "no guidelines yet", record it as an open item and keep going. Do not invent an answer.
2. **Read everything in the working folder, completely.** The folder is `C:\Users\ADMIN\Downloads\TrackBase`. It contains `trackbase-information.txt`, `flora-2026.pdf`, `sidhi-2026.pdf`, and an `assets` folder with five logos (`nddu-logo.jpg`, `ssg-logo.jpg`, `coa-logo.jpg`, `tvp-logo.jpg`, `jpg-logo.jpg`). Read every page of both PDFs including the legend colors, and look at every logo. Do not skim.
3. **Research extensively and verify live.** Use web search and the official documentation for every technology you name. Do not rely on memory for version numbers, package names or API shapes. Today's date context is October 2026, so versions known from training are probably stale. For every package, record: name, the exact latest stable version you verified, the date you verified it, the source URL, and its compatibility with the other pieces (PHP version, Node version, Laravel major, Filament major, Vue major).
4. **Challenge me where I am wrong.** I explicitly allow you to refute my assumptions. Where a requirement is infeasible, risky, contradictory or badly timed, say so plainly, give the reason and offer an alternative. Do not validate for the sake of politeness.
5. **Flag, never invent.** Anything I do not know goes into an "Open Items" register with an owner, a question, a default assumption and the impact if the assumption is wrong. Never fabricate point values, judging formulas, org rules, server specs or dates.
6. **Writing style for the PRD.** Terse and structured. Tables, bullets and bold headers over long prose. No em dashes. No semicolons. Avoid an AI-sounding tone, filler openers and closers, and motivational language. State gaps plainly, for example "no plan yet", instead of padding with advice. Do not over-explain and do not add scope I did not ask for. Where I asked for something big, though, go deep.
7. **Possible means possible.** Everything in the PRD must be buildable by a small student team on a modest server before the event. If something is a stretch, label it **Stretch** and keep it out of the MVP.
8. **Uppercase in my messages is just how I type.** Treat it as normal text.

## 3. Project snapshot

| Item | Detail |
|---|---|
| Product name | TrackBase: Unified Scoring System (USS) |
| Client institution | Notre Dame of Dadiangas University (NDDU), General Santos City, Philippines |
| Event | NDDU Intramurals 2026. Dates **December 12 to 19, 2026 (not final)** |
| What the event is | A sports fest where 5 departments compete in sports, academic, socio-cultural and Hiyas events |
| Change from last year | University Week was removed. Intramurals now combines everything into one event |
| Builder | Junior Programmers Group (JPG). Right now, plan as if it is **me alone**. Team size is unknown |
| Today | October 7, 2026. Roughly 9 weeks before the event. Treat the schedule as a hard constraint |
| Core idea | Replace group-chat score passing with one web system that moves a score from the venue to SSG, COA and TVP in seconds, with COA verification as the single gate for official points |

### The 5 departments

| # | Department | Team name | Color |
|---|---|---|---|
| 1 | Business College (BC) | Red Lions | Red |
| 2 | College of Education, Arts, and Sciences (CEAS) | Black Manta Rays | Black |
| 3 | College of Engineering, Architecture, and Technology (CEAT) | Orange Foxes | Orange |
| 4 | College of Health Sciences (CHS) | White Wolves | White |
| 5 | Senior High School (SHS) | Yellow Tamaraws | Yellow |

Note for the PRD: white and yellow need special contrast handling on light backgrounds. Specify tokens for this.

## 4. Organizations and people involved

| Org | Role in the workflow | System presence |
|---|---|---|
| **Supreme Student Government (SSG)** | Main facilitator and organizer. Creates and funds events. Has a Volunteering Committee whose members are assigned duties during intramurals. | Filament panel. Full event, scoring-rule, department, volunteer and judge management. Can view all scores |
| **Commission on Audit (COA)** | Tabulates everything. Verifies scores. Decides who becomes champion. **The only role that can verify.** | Filament panel. Verification queue, correction tools, full tabulation, overall standings |
| **The Voice Publication (TVP)** | Official student publication. Receives results and posts them (pubmats, articles). Must always post before the public page updates | Filament panel. Read-only view of all scores, verified and unverified, clearly labeled |
| **JPG** | Develops and maintains the system | Filament panel for technical admin, accounts, password recovery, diagnostics |
| **Student volunteers (SSG Volunteering Committee)** | Collect score sheets at each venue and enter them | Vue 3 PWA |
| **Judges** | Score judged events such as Hiyas, socio-cultural, debate, editorial, short film | Vue 3 PWA with PIN login |
| **Referees or scoring-men** | Hired per event, fill out the paper score sheet. They do **not** use the system | None. Paper only |
| **Departments and the public** | Watch standings | Public live ranking page, no login |

## 5. The current workflow and why it fails

**Current flow**
1. SSG assigns student volunteers to events.
2. Each event has a hired referee or scoring-man who fills in a score sheet (winners, losers, ranks, scores).
3. The volunteer collects the sheet. There are **2 copies**: one goes to COA for tabulation, one stays with SSG as a keepsake and backup.
4. COA verifies and sends results to a group chat that includes TVP.
5. TVP makes pubmats and posts on the page.

**Problems (my own numbers, treat as the baseline for success metrics)**
- After an event ends, it can take **1 to 2 hours** to reach COA.
- COA then needs **about 30 minutes** to verify before sending to TVP.
- By the time TVP receives it, the news can be stale.
- Group chats are easy to neglect, hard to track and impossible to audit.
- When it gets hectic and people get tired, information moves slowly or not at all.

The PRD must turn these into measurable goals, for example "median time from final whistle to COA queue" and "median time from COA queue to verified". Propose targets and tell me which ones are realistic given that referees still use paper.

## 6. The target workflow

1. SSG creates the event in the SSG panel, sets the scoring rules, points per rank, rounds, volunteer assignment and (if judged) the judging setup. A judged event **automatically creates its judging event**.
2. A volunteer logs into the volunteer PWA, sees assigned events, and after the paper sheet is ready, enters the result and submits. Submission is **instantly visible** to SSG, COA and TVP.
3. COA reviews in its panel. COA approves, rejects with a reason, or corrects the result with a full audit log. COA is the only verifier.
4. TVP can already see the result (labeled **Unverified**) and can start writing. TVP posts first.
5. After verification, the points are added to the overall standings. The **public ranking page** reflects that event only after a **configurable delay (default 2 hours)** so TVP has time to post first.
6. Overall standings, including unverified totals, are visible only to COA and TVP internally. SSG can see all scores.

For judged events: the judge logs in with a PIN, scores their own event, and submits. The submission goes to SSG, COA and TVP channels. COA tabulates and verifies. Same gate as everything else.

## 7. Decisions already confirmed

These came out of my answers. Treat them as requirements, not suggestions.

| # | Decision |
|---|---|
| D1 | Panels: **4 Filament panels (JPG, SSG, COA, TVP) + 2 Vue 3 PWAs (volunteer, judge) + 1 public Vue 3 live ranking page (not necessarily a PWA)**. You may still argue against this split if you find a real problem |
| D2 | Departments are **fixed at 5**. Still store them as data with name, team name, color and logo so nothing is hardcoded in views |
| D3 | Notifications use **all four channels**: in-app realtime (Laravel Reverb), web push via the PWAs, a Messenger or Telegram bot, and email. Tell me the cost, the setup difficulty and the failure modes of each. Mark which are MVP and which are Stretch. Telegram is likely easier than Messenger because of Meta's business restrictions, so research that |
| D4 | Both PWAs must be **offline-capable**. Submissions queue locally and sync when online. Design conflict handling and idempotency |
| D5 | Hosting: **a university server or domain**. The specs are unknown. Section 16 asks you to estimate the absolute minimum |
| D6 | COA verification supports **approve, reject with reason, and correct with a full audit trail** (who, when, before, after, reason) |
| D7 | Public ranking delay is a **fixed default of 2 hours after verification, configurable by SSG**, with a per-event override |
| D8 | Visibility: **Judges must not see other judges' scores.** **TVP sees all scores, verified and unverified, same as SSG.** **COA is the only role that can verify.** **Volunteers can see their finished tasks** |
| D9 | Scoring formats SSG must configure: **rank-based points, round-robin with standings, rubric judging with weighted criteria**. No elimination brackets |
| D10 | Elimination or disqualification happens only if a team **fails to follow guidelines or has no participant**. COA decides. A volunteer can also **record that a team forfeited**. A forfeiting team gets **no points** for that event |
| D11 | COA can **change the rank or score** for emergencies, always with reason and audit log |
| D12 | Many events have **multiple rounds**. Round results are recorded and visible but carry **no weight**. **Only the final ranking of an event affects the department standings** |
| D13 | Point values are **per event, set by SSG**. No global defaults assumed |
| D14 | Tie-breaking in overall standings is a **configurable ordered rule list** that SSG controls |
| D15 | Judge login is a **PIN per judge per event**, SSG can reset it. Add rate limiting and lockout |
| D16 | Branding: **NDDU green and gold** as the shared look. Department colors are used for data only (rankings, badges, charts) |
| D17 | The intramurals name is an SSG-editable setting. Support multiple editions (year or event name) so the system is not single-use |

## 8. Items I flagged as unknown (must appear as open items in the PRD)

| # | Unknown | What the PRD must do |
|---|---|---|
| U1 | **Judging guidelines**: how judge scores combine for each event type. I leaned toward average per criterion and rank-sum, but I have **no official guidelines yet** | Design a flexible engine that supports average per criterion, rank-sum, trimmed mean and weighted rubric. Mark every event's method as **TBD by SSG**. Do not pick one for me |
| U2 | **Hiyas ng NDDU** structure: categories, Q and A portion, rounds, cuts, weights | Flag it. Propose a generic multi-round, multi-category model that can express a pageant. Ask me what I know |
| U3 | **Point values** per rank for each event | Flag it. Specify the config screens and validation. No numbers invented |
| U4 | **Final event list** for 2026. I only have last year's two schedules | Treat the two PDFs as reference data. Events must be fully data-driven |
| U5 | **Event dates** (Dec 12 to 19 is not final) | All schedule logic must tolerate date changes |
| U6 | **Team size and exact deadline** for the build | Provide a scope plan for solo, 2 to 3 devs and 4+ devs. Ask me again at the end of the interview |
| U7 | **Server specs** | Section 16 |
| U8 | Whether non-competitive items (masses, services, opening and closing ceremonies, parade, awarding) are scored | Ask me. Default assumption: not scored, but they may appear on the schedule |
| U9 | Whether some partner-club events (for example Likas Teatro Play) are scored | Ask me and flag |
| U10 | Messenger or Telegram: which one the orgs actually use | Ask me |
| U11 | Data privacy obligations (Philippine Data Privacy Act) for volunteer and judge accounts | Research and state what applies, flag what NDDU must confirm |
| U12 | Who owns and maintains the system after the intramurals | Ask me and flag |

## 9. System surfaces and the access matrix

### Surfaces

| Surface | Tech | Users | Auth |
|---|---|---|---|
| JPG panel | Filament | JPG devs | Email and password, 2FA recommended |
| SSG panel | Filament | SSG officers | Email and password |
| COA panel | Filament | COA members | Email and password |
| TVP panel | Filament | TVP staff | Email and password |
| Volunteer app | Vue 3 PWA | Student volunteers | Credentials created by SSG |
| Judge app | Vue 3 PWA | Judges | PIN per judge per event |
| Public ranking page | Vue 3 (no PWA needed) | Anyone | None |

Decide whether the four Filament panels are four Filament panel providers inside one Laravel app (my assumption) and confirm this against the current Filament docs. Explain how roles, policies and panel access are enforced so that a TVP user can never reach COA verification endpoints, even by crafting requests.

### Access matrix (the PRD must expand this into a full permission table, per resource and per action)

| Capability | JPG | SSG | COA | TVP | Volunteer | Judge | Public |
|---|---|---|---|---|---|---|---|
| Manage accounts and reset passwords | Yes | Volunteers and judges only | No | No | No | No | No |
| Rename intramurals, edit settings | Yes | Yes | No | No | No | No | No |
| Create and edit events, rules, points, rounds | Yes (support) | Yes | No | No | No | No | No |
| Manage departments | Yes | Yes | No | No | No | No | No |
| Assign volunteers to events | No | Yes | No | No | No | No | No |
| Configure judges and PINs | No | Yes | No | No | No | No | No |
| Submit event result | No | No | No | No | Own assigned events | No | No |
| Submit judging scores | No | No | No | No | No | Own event, own scores | No |
| Record forfeit | No | Yes (confirm) | Yes | No | Yes (as a report) | No | No |
| View all submitted scores, verified and unverified | Yes | Yes | Yes | Yes | No | No | No |
| **Verify, reject, correct** | No | No | **Yes, only** | No | No | No | No |
| View overall standings including unverified | Yes | Yes (confirm) | Yes | Yes | No | No | No |
| View other judges' scores | n/a | Yes | Yes | Yes | No | **No** | No |
| Public standings (verified only, delayed) | Yes | Yes | Yes | Yes | Yes | Yes | Yes |

Items marked "confirm" are my best reading. Ask me and resolve them. Also ask whether SSG may see overall standings including unverified totals. My notes say overall rankings are visible to COA and TVP only, but my later answer said TVP sees "same as SSG". Resolve this contradiction explicitly.

## 10. Functional requirements to detail

For each module below write: purpose, actors, user stories, acceptance criteria in Given/When/Then, data fields, validation rules, edge cases, error states, and an MVP vs Stretch label.

### 10.1 Event and edition management (SSG)
- Intramurals edition record: name (editable), year, dates, status.
- Event categories: Sports, Academic, Socio-Cultural, Hiyas, Partner Clubs. Categories drive colors and filters, matching the legend in both PDFs.
- Event record: name, category, venue, scheduled start and end, day number, scoring format, points table per rank, rounds, assigned volunteers, judging setup, status.
- Bulk import of the schedule from CSV so SSG does not retype 40+ events. Specify the CSV format.
- Schedule changes mid-event. Last year's PDFs both say a new file is issued on abrupt changes, so the system needs fast rescheduling with a visible change log.
- Venue list (Covered Area 1, Covered Area 2, Open Field, Takraw Court, Tennis Court, Fitness Center, Library, Auditorium, and others) managed as data.

### 10.2 Scoring engine
- Formats: **rank-based**, **round-robin with standings**, **rubric judging with weights**.
- **Rounds**: an event can have N rounds. Each round stores its own results. Round results never touch department standings. Only the **final ranking** does.
- Round-robin: matches, W/L/D, standings table, configurable tiebreakers inside the event, then conversion to a final rank.
- Participants per event: departments (and, if needed, individual contestants or teams within a department. Ask me whether individuals must be tracked for Hiyas, vocal solo, debate and similar).
- Points: per event, per rank, set by SSG. Support ties within an event (two teams sharing a rank) and define how points are split or awarded. Ask me the rule.
- Forfeit and disqualification: states, who can set them, reason required, effect on points (no points), effect on other teams' ranks (do they move up?). Ask me and record the answer.
- **Overall standings**: sum of final points per department from **verified** events only. Provide two views: official (verified only) and internal projected (including unverified, labeled). Configurable ordered tie-break rule list, for example total points, then golds, then silvers, then head-to-head in a named event.
- Recalculation must be deterministic and idempotent. Specify how corrections after publication propagate and how the public page handles a correction (it must not silently change history).
- Medal and rank tables per category (for example "Sports champion") in addition to overall. Ask me if categories get their own champion.

### 10.3 Volunteer PWA
- Login, assigned events list (today, upcoming, finished), event detail, result entry form that adapts to the scoring format, forfeit report, attachment of a photo of the paper score sheet (strongly recommended as the audit evidence, specify size limits and compression), submit, and a **finished tasks history**.
- Offline: queue submissions, show sync state, prevent duplicate submissions, handle the case where COA already verified an earlier version.
- Confirmation screen before submit. Defined edit window after submit (ask me), after which only COA can change it.
- Low-end Android phones and weak signal are the baseline. Define performance budgets.

### 10.4 Judging system (Vue 3 PWA)
- SSG toggles "this event is judged". The system **auto-creates the judging event**.
- SSG sets: number of judges, judge identities, PIN per judge, criteria, weights, scale (for example 1 to 10 or 1 to 100), rounds, and the combining method (flagged U1).
- Judge sees only their event and **only their own scores**. Blind judging is mandatory.
- Judge flow: PIN login, select contestant, enter criterion scores, review, **lock and submit**. Define unlock rules (SSG request, COA approval, audit log).
- Real-time tabulation for COA after all judges submit. COA can see partial submission status (for example 3 of 5 judges done) without seeing judge identities against scores if that is a requirement. Ask me.
- Support for Hiyas with multiple categories and a Q and A round (flagged U2).
- Offline queueing, same as volunteers.

### 10.5 COA verification workflow
- Queue of submitted results, oldest first, with SLA timers.
- Side-by-side view: submitted data versus uploaded score-sheet photo.
- Actions: **Approve**, **Reject with reason** (goes back to the volunteer with a notification), **Correct** (edit with reason, full before and after diff), **Mark forfeit or disqualified**.
- State machine for a result: Draft, Submitted, Under Review, Rejected, Corrected and Approved, Approved, Locked, Reopened (with justification). Draw it as a Mermaid diagram and as a transition table with allowed actors.
- Dual sign-off is **not** required, but design so it can be added later.
- Audit log is append-only and exportable.
- Tabulation screen: full standings, per-category standings, per-event result list, export to PDF and Excel for the official COA report.

### 10.6 TVP panel
- Live feed of every submission with a clear badge: **Submitted**, **Under review**, **Verified**, **Corrected after verification**.
- Event result detail view that is easy to copy from. Consider a "copy summary" button that generates a caption-ready text block.
- Optional Stretch: auto-generated pubmat data export (JSON or image template). Evaluate whether server-side image generation is worth it. The default position is to keep it out of MVP.
- TVP can see unverified numbers, so show a persistent warning that unverified results can change.

### 10.7 Public live ranking page
- Shows overall department standings and per-category standings from verified events only, with the configured delay.
- Shows a "last updated" timestamp and a list of recently released results.
- Works well on phones. Handles a spike of traffic when results go out. Define caching strategy (for example a precomputed snapshot cached at the edge or in Redis, invalidated on release).
- No personal data. No judge identities.
- Dark mode and accessibility (WCAG 2.2 AA). White and yellow team colors must remain readable.

### 10.8 JPG technical admin panel
- Account management, password and PIN reset, role assignment, impersonation with audit (research whether this is wise), job and queue health, failed jobs, backups status, feature flags, system settings, log viewer.

### 10.9 Notifications and the "channels"
- Events that trigger notifications: result submitted, result rejected, result approved, result corrected, forfeit reported, judge finished, round completed, public release happened, schedule changed.
- Per-role routing and per-user preferences.
- Channels: Reverb realtime, web push, Telegram or Messenger bot, email. Define payloads, retry policy, rate limits and a fallback order if a channel is down.
- A **bot posting into the existing group chat** is what my team actually uses today. Research what is technically and policy-wise possible for Messenger group chats and for Telegram groups, and be honest about limits.

### 10.10 Reporting and exports
- Official results PDF, standings Excel, per-event result sheets, audit log export, and a final "champion certification" view for COA.

### 10.11 Settings, localization and misc
- English UI. Ask me whether Filipino labels are needed.
- Time zone Asia/Manila stored and displayed consistently. Specify how times are stored.
- Seed data: departments, categories, venues, and last year's events as demo data.
- A demo or rehearsal mode so SSG and COA can practice before the real event without touching real data. Specify how it is separated.

## 11. Architecture requirements

### 11.1 Style
**Vertical slice, modular monolith, Feature-Action architecture**, for both the Laravel backend and the Vue 3 frontends.

I pasted an example generated by Gemini in the information file. **Treat it as unverified.** Your job is to verify it against current official documentation and fix it. Known suspicious points to check, not a complete list:
- `Filament::registerResources()` inside `Filament::serving()` and `Filament::registerResources` in a feature provider may not match modern Filament panel architecture. Verify how resources are discovered and registered per panel in the current Filament major version.
- `Tables\Actions\Action` namespaces and the `->actions()` method changed across Filament majors. Verify the current namespaces and method names.
- `Route::prefix(...)->middleware(['api','auth:sanctum'])` and Sanctum versus alternatives for SPA and PWA authentication. Verify the current recommendation for a first-party SPA and for token-based mobile PWAs.
- `Filament::serving` usage versus panel providers. Verify.
- PHPStan "level 10" naming. Verify the current max level name and whether Larastan supports it.
- Feature isolation rule ("Orders cannot query Inventory with Eloquent"). Decide how strictly to enforce this, and with which tool (for example Deptrac or architecture tests in Pest). A reporting module (standings) legitimately reads from many features, so define how that is handled.

### 11.2 What the PRD must specify
- Backend folder structure per feature, with the real feature list for TrackBase (propose it, for example Events, Departments, Scoring, Rounds, Judging, Verification, Standings, Notifications, Accounts, PublicRanking, Reporting, Audit, Settings).
- Which feature owns which table. No cross-feature Eloquent queries. Define the public contracts (DTOs, Actions, Events) between features.
- Action classes: naming, single responsibility, transaction boundaries, guard clauses, how both Filament and API call the same Action.
- Frontend structure: one Vue workspace or separate apps for volunteer PWA, judge PWA and public page. Compare a monorepo with shared packages against three separate apps and pick one with reasons.
- API design: REST versus other, versioning, resource shapes, error format, idempotency keys for offline sync, pagination, rate limits.
- Realtime design: Reverb channels, authorization of private channels per role, presence, reconnect behavior.
- Data model: full ERD in Mermaid, table definitions, indexes, constraints, enums, soft deletes versus append-only history, and how audit data is stored.
- Queue and scheduler design, including the delayed public release job and its failure handling.
- Caching design for the public page.
- Multi-edition design (year-over-year reuse).

## 12. Tech stack requirements and research duties

**Mandatory (from me):** Laravel (latest), Laravel Filament (latest), Vue 3 (latest) with PWA support, **Pest** for testing. Use the **latest stable versions of everything** and verify them live.

**Add what is needed.** For each category below, evaluate the leading options, pick one, give the reason and the rejected alternatives, and verify the latest version and compatibility.

| Category | Things to evaluate |
|---|---|
| PHP runtime and Laravel compatibility | Required PHP version for the chosen Laravel and Filament majors |
| Database | MariaDB or MySQL (my usual stack) versus PostgreSQL, with reasons. Include what the university server is likely to have |
| Realtime | Laravel Reverb, with Pusher-compatible fallback. Needs a long-running process, so account for it in server sizing |
| Queue and cache | Redis versus database driver. Be honest about whether a minimal server can run Redis |
| Auth | Sanctum, Fortify, Filament auth, PIN auth for judges, 2FA |
| Roles and permissions | spatie/laravel-permission versus Filament Shield versus native policies |
| Data objects | spatie/laravel-data or plain DTOs |
| Audit | Activity log package versus custom append-only table. Tamper-evidence options, such as hash chaining |
| API resources and docs | Laravel resources, Scribe or Scramble |
| Frontend build | Vite, TypeScript, Pinia, Vue Router, TanStack Query or similar, VueUse |
| PWA | vite-plugin-pwa, Workbox, offline queue, background sync support limits on iOS and Android |
| Offline storage | IndexedDB wrapper options such as Dexie, with sync and conflict strategy |
| UI | Tailwind CSS version, component library for Vue (compare PrimeVue, shadcn-vue, Nuxt UI standalone, Vuetify and others) with NDDU theming ability |
| Charts | For the public ranking page and COA dashboards |
| Web push | Library and VAPID setup, browser support limits |
| Bots | Telegram Bot API, Meta Messenger platform restrictions |
| Exports | PDF (DomPDF, Browsershot, Snappy), Excel (Laravel Excel) with the server footprint of each |
| Image handling | Score-sheet photo upload, client-side compression, storage, thumbnails |
| Quality | Pest plus plugins (Laravel, Livewire, Browser, Arch), Larastan, Pint, Rector, Vitest, Playwright, Deptrac |
| CI and deploy | GitHub Actions, deployment method for a university server (SSH, Docker, Deployer), zero-downtime considerations, backup and restore |
| Monitoring | Error tracking and uptime options that work on a small budget |
| Security | Rate limiting, CSRF and CORS for the SPA and PWAs, secure headers, dependency scanning |

Deliver a **version matrix table** with columns: package, verified version, verification date, source link, notes. If two packages conflict, say so and say how to resolve it.

## 13. Design and branding requirements

- **Primary palette: NDDU.** The university seal (`nddu-logo.jpg`) uses a rich green, a gold or amber rope border, white, plus small purple flower and light-blue wave accents. Extract the actual colors from the image and report hex values, and say how you extracted them. Do not guess.
- Other org logos for reference: SSG (blue, red, yellow with origami motifs), COA (navy blue with a shield), TVP (deep maroon with a chrome mark), JPG (black and red cube mark). Specify where each org logo appears (panel brand, login screen, footer credits). Be careful about logo usage permissions and ask me.
- Department colors are used **for data only**: red, black, orange, white, yellow. Provide accessible variants (fill, text-on-fill, outline) and check contrast ratios.
- Provide design tokens (color, type scale, spacing, radius, elevation), light and dark theme, component list, and key screen wireframes in text or Mermaid for: SSG event setup, volunteer result entry, judge scoring, COA verification queue, TVP live feed, public ranking page.
- Typography: pick fonts that are free, legible on low-end phones and available offline in the PWA. Justify.
- Motion: keep it light. Respect reduced motion.
- Mobile first for volunteer, judge and public. Desktop first for COA, SSG, TVP and JPG panels, but still usable on a tablet.
- Filament theming: describe how to theme each panel with the shared NDDU base while giving each panel a subtle identity cue, without breaking decision D16.

## 14. Interview protocol (ask me before writing)

Rules for you:
- Ask in rounds of 3 to 5 questions. Use multiple choice where it helps, and always leave room for free text.
- Start with the biggest open risks. Do not repeat anything already answered in Section 7.
- After each round, restate what you understood in a short table, then continue.
- Stop asking when the remaining unknowns would not change the architecture or the scope. Put the rest in Open Items.
- At the end, show me the final list of assumptions and open items and ask for a go-ahead before you write the full PRD.

Questions I want you to cover (add more of your own, I asked for **a lot**):

**Event and scoring**
1. Is there an official scoring guideline document from SSG or COA for last year's intramurals? Can I get the point tables?
2. Do any events award points to individuals who then roll up to a department, or are all points awarded directly to departments?
3. When two departments tie in an event, how are points shared?
4. If a team forfeits or is disqualified, do the teams below move up a rank, or does the rank stay empty?
5. Do sports have per-match tracking needs beyond the final rank, for example live game scores for TVP?
6. Are there events where several departments play at once (relay, tug of war) versus head-to-head only?
7. Does each category (sports, academic, socio-cultural, Hiyas) crown its own champion, or only overall?
8. Do SHS and the college departments ever compete in the same event with different rules or weights?
9. Are there mixed-gender or gender-split events that need separate rankings (for example men's and women's basketball)? Last year's PDFs do not separate them. Confirm.
10. How are the point values chosen and who can change them mid-event?
11. What was the previous year's overall champion tally method, and did COA use a spreadsheet? Can I see it?

**Judging and Hiyas**
12. How many judges per event usually? Are judges external guests?
13. Can a judge's scores be edited after submission? Who authorizes it?
14. Does COA see each judge's identity next to their scores?
15. What is known about Hiyas categories (for example production number, talent, Q and A, best in attire)? How many contestants per department?
16. Are there tie-breaker rules in judging, for example a tie-breaking question?

**Workflow and roles**
17. Who exactly creates the accounts: SSG officers only, or the SSG Volunteering Committee head?
18. How many volunteers, judges, COA members, TVP staff and SSG officers will have accounts? (This feeds the capacity model.)
19. Will volunteers use their own phones? Are they on campus Wi-Fi, mobile data, or both? Roughly how reliable is signal at each venue?
20. Is the paper score sheet staying? Is there a standard form I can see? Can the system generate the printable score sheet as a fallback?
21. Does SSG still want to keep a backup copy of each sheet? Should the system store the photo as the digital backup?
22. What happens today when COA finds an error? Who signs off on the final champion announcement?
23. Does the public page need a login for the departments' own coaches or officers? (My answer so far is no.)

**Communication**
24. Which group chat app do SSG, COA and TVP use, and are bot accounts allowed in those groups?
25. Which events need push notifications to TVP right away?
26. Should the public page show verified results for events, or only standings?

**Technical and operations**
27. Who at NDDU controls the server and domain? Can JPG get SSH or only file upload? Is Docker allowed? Is a subdomain under `nddu.edu.ph` allowed?
28. Does the server allow long-running processes (queue workers, Reverb, schedulers)? Is there Redis? What PHP and database versions?
29. Can we use an external service (email provider, push, object storage), and who pays?
30. Is HTTPS with a valid certificate available? PWAs and push require it.
31. What is the backup policy and where do backups go?
32. Do we need a load or rehearsal day before the event? When can SSG, COA, TVP and volunteers attend a training session?
33. Who will be on call during the event week for technical failures?
34. Is a **paper-only fallback plan** required if the system fails on event day? (I strongly expect yes. Include it in the PRD.)

**Project and team**
35. Final build deadline, and the code freeze date.
36. Real team size and each member's strengths.
37. Is this project part of a grade, a startup, or a university commission? Does it need a formal document format?
38. Will the system be reused for later intramurals? Who owns it afterward?
39. Is there any budget at all?
40. Which features are must-have, nice-to-have, and **cut first** if time runs out?

## 15. Reference data: events from last academic year

Use these as **seed data and as a sizing input**. Categories are inferred from the legend colors in the PDFs. Re-check the color of each row yourself against the PDFs and flag anything unclear. Do not trust my transcription blindly.

### 15.1 FLORA: University Week 2026 (March 22 to 27, 2026, schedule as of March 15, 2026)

Legend: Academic (blue), Sports (green), Socio-Cultural (pink), Hiyas (red), Partner Clubs (orange).

| Day | Event | Category (by color) | Venue |
|---|---|---|---|
| Day 0, Mar 22 | Alotanay | Sports | Open Field |
| Day 1, Mar 23 | Eucharistic Celebration | Academic (color) | Covered Area 1 |
| Day 1 | Short Film Making (shooting) | Academic | NDDU Grounds |
| Day 1 | Basketball | Sports | Covered Area 1 |
| Day 1 | Pickleball | Sports | Takraw Court |
| Day 1 | Debate Rounds 1 and 2 | Academic | Auditorium |
| Day 1 | Hiyas Closed-Door Interview | Hiyas | Conference Room C |
| Day 1 | Opening Ceremony, Departmental Parade, Larong Pinoy Competition, Barrio Fiesta | Socio-Cultural | Open Field |
| Day 2, Mar 24 | Debate Rounds 3 and 4 | Academic | Auditorium |
| Day 2 | Short Film Making (editing) | Academic | LS 409 |
| Day 2 | Basketball | Sports | Covered Area 1 |
| Day 2 | Table Tennis | Sports | Fitness Center |
| Day 2 | Darts | Sports | RB |
| Day 2 | Pickleball | Sports | Takraw Court |
| Day 2 | Softball | Sports | Open Field |
| Day 2 | Volleyball | Sports | Covered Area 2 |
| Day 2 | Lathalain | Academic | LS 411 |
| Day 2 | Dampa | Sports | Tennis Court |
| Day 2 | Futsal | Sports | Covered Area 1 |
| Day 2 | Hiyas Talent Show | Hiyas | Auditorium |
| Day 2 | Takyan | Sports | Tennis Court |
| Day 2 | Soccer | Sports | Open Field |
| Day 2 | Night of Songs and Dances: Vocal Solo, Narrative Duet, Marista Superstar, Pas de Deux, Dance Battle Rumble | Socio-Cultural | Covered Area 1 |
| Day 3, Mar 25 | Basketball | Sports | Covered Area 1 |
| Day 3 | Badminton | Sports | Takraw Court |
| Day 3 | Softball | Sports | Open Field |
| Day 3 | Volleyball | Sports | Covered Area 2 |
| Day 3 | Labay Tunga | Sports | Tennis Court |
| Day 3 | Futsal | Sports | Covered Area 1 |
| Day 3 | Luksong Tinik | Sports | Tennis Court |
| Day 3 | Soccer | Sports | Open Field |
| Day 3 | Academic and Literary Night: Campus Patrol, Tanghal Tula, Sabayang Pagbigkas | Academic | Covered Area 1 |
| Day 4, Mar 26 | Likas Teatro Play | Partner Clubs | Auditorium |
| Day 4 | Chess | Sports | Library |
| Day 4 | Badminton | Sports | Takraw Court |
| Day 4 | Softball | Sports | Open Field |
| Day 4 | Volleyball | Sports | Covered Area 2 |
| Day 4 | Lato-Lato | Sports | Tennis Court |
| Day 4 | Patintero | Sports | Tennis Court |
| Day 4 | Debate Semi-Finals | Academic | HRM Building |
| Day 4 | Judging for Short Film Making | Academic | LS 411 |
| Day 4 | Judging for Lathalain | Academic | LS 409 |
| Day 4 | Tug of War | Sports | Open Field |
| Day 4 | Soccer | Sports | Open Field |
| Day 4 | Hiyas Coronation Night | Hiyas | Covered Area 1 |
| Day 5, Mar 27 | Basketball | Sports | Covered Area 1 |
| Day 5 | Sepak Takraw | Sports | Takraw Court |
| Day 5 | Softball | Sports | Open Field |
| Day 5 | Volleyball | Sports | Covered Area 2 |
| Day 5 | Debate Championship | Academic | Auditorium |
| Day 5 | Talumpati | Academic | Auditorium |
| Day 5 | Chinese Garter | Sports | Open Field |
| Day 5 | Bagoongay | Sports | Open Field |
| Day 5 | Soccer | Sports | Open Field |
| Day 5 | Tagisan ng Talino | Academic | Auditorium |
| Day 5 | Closing Ceremony, Battle of the Bands, Awarding | Socio-Cultural | Covered Area 1 |

Data quality issues I noticed (flag these in the PRD and tell me if I missed more):
- The header table says "University Week 2025" while the title says 2026.
- Luksong Tinik is listed at "2:00 AM", likely a typo for PM.
- Short Film Making shooting is listed after Eucharistic Celebration at an earlier clock time (7:00 AM) than the celebration (8:00 AM), so the order is not chronological.
- The title shows "T1FLORA", likely a typo.

### 15.2 SIDHI: University Intramurals 2025 (October 25 to 30, 2025, schedule as of October 16, 2025)

Legend: Academic (blue), Sports (green), Socio-Cultural (pink).

| Day | Events |
|---|---|
| Day 0, Oct 25 | Softball (Open Field) |
| Day 0.5, Oct 26 | Basketball, Badminton, Darts, Volleyball, Softball, Tekken 8, Stumble Guys |
| Day 1, Oct 27 | Eucharistic Mass, Evangelical Service, Islamic Service (all blue, likely not scored), Basketball, Volleyball, Badminton, Debate Rounds 1 and 2, Opening Ceremony (pink) |
| Day 2, Oct 28 | Debate Rounds 3 and 4, Basketball, Badminton, Volleyball, Mobile Legends, Futsal, Softball, Soccer, Debate Rounds 5 and 6, Trailer Making: Drama Parody (shooting 7:30 AM to 1:30 PM, editing 2:30 PM to 7:30 PM), Socio Night (pink) |
| Day 3, Oct 29 | Likas Teatro Play (uncolored, no venue), Basketball, Debate Semi-Finals, Table Tennis, Chess, Darts, Volleyball, Sepak Takraw, Futsal, Softball, Soccer, Academic and Literary Night (Dramatic Skit, Campus Patrol, Trailer Making Premiere) |
| Day 4, Oct 30 | Extemporaneous Speaking, Basketball, Softball, Sepak Takraw, Volleyball, Valorant, Editorial Writing and Editorial Cartooning, Futsal, Debate Championship, Judging for Editorial Writing and Editorial Cartooning, Judging for Trailer Making: Drama Parody, Quiz Bowl, Soccer, Closing Ceremony (pink) |

Data quality issues to flag: Darts on Day 3 is listed as "08:00 AM to 12:00 AM", Likas Teatro has no category color and no venue, and several events repeat across days as multi-day tournaments (basketball, volleyball, futsal, softball, soccer).

### 15.3 What this data tells the PRD

- Many events repeat across days (a tournament spans several days, with one final rank). The data model must separate **event** (the competition that earns points) from **session or match** (a scheduled occurrence).
- The two years use different category sets. Categories must be data, not an enum, or the PRD must justify an enum.
- Gaming events (Tekken 8, Stumble Guys, Mobile Legends, Valorant) existed in 2025 and may return.
- Gender splits and individual versus team entries are not visible in the schedule. Ask me.
- Use this data to estimate the number of scoreable events, expected submissions per day, and peak concurrency. Show your arithmetic and assumptions in the PRD.

## 16. Infrastructure sizing request

The university server specs are unknown. I want the **absolute minimum server specification** that makes the system work, **estimated from the load implied by last year's events**. Do not give a vague "2 vCPU is fine".

Do this in the PRD:
1. State your workload model with every assumption: number of departments (5), accounts by role, scoreable events (derive from Section 15), submissions per event, rounds per event, peak concurrent volunteers and judges, public page visitors (ask me for an estimate, then give low, expected and spike cases such as students refreshing after a big result), TVP and COA concurrent users, photo upload size and count, realtime connections, push and bot message volume.
2. Calculate requests per second at peak, database size growth, storage for photos, bandwidth, queue throughput, and realtime connection count.
3. Give a **minimum**, **recommended** and **comfortable** spec for: CPU cores, RAM, disk type and size, network, OS, PHP version and extensions, web server, database, Redis (or why not), process manager for queue workers and Reverb, TLS, and backups.
4. Show how the public page is cached so that a spike does not hit the database.
5. List what breaks first if the server is smaller than the minimum.
6. Provide a **compatibility checklist** I can send to the university IT office, in plain language, with yes or no questions.
7. Provide a **fallback hosting plan** if the university cannot meet the minimum (for example a small VPS in the region), with a cost estimate that you verified, and what the domain and data-ownership implications are.
8. Provide a load test plan with a tool and target numbers.

## 17. Required PRD structure

Produce one Markdown file with a **linked table of contents** and **as many sections as are useful**. At minimum:

1. Document control (version, date, author, status, change log, approvers)
2. Executive summary
3. Background and problem statement (with the baseline numbers)
4. Rationale and strategic fit (why build, why now, why custom, why not a Google Sheet or an existing scoring product, with a short build-versus-buy comparison)
5. Goals, non-goals and success metrics
6. Stakeholders, personas and RACI
7. Scope: MVP, Release 2, Stretch, Out of scope
8. Current-state and future-state workflows (with Mermaid diagrams)
9. Functional requirements by module (IDs like FR-SCR-001, priority, acceptance criteria)
10. Non-functional requirements (performance, availability, security, privacy, accessibility, offline, browser and device support, observability, maintainability)
11. Roles, permissions and access matrix
12. Scoring rules and calculation specification (with worked numeric examples, tie-break examples, forfeit example, correction-after-release example)
13. Judging specification
14. Verification state machine and audit specification
15. Notification specification
16. Public page specification
17. Information architecture and screen inventory
18. UX and UI specification (design tokens, wireframes, accessibility)
19. System architecture (context, container and component diagrams in Mermaid, feature map, module boundaries and rules)
20. Data model (ERD, dictionary, indexes, constraints)
21. API specification outline
22. Realtime and offline sync design
23. Tech stack with the verified version matrix and decision records (ADRs) for every major choice
24. Project and repository structure (backend and frontend)
25. Security and threat model (STRIDE style table), including abuse cases such as a volunteer submitting fake scores, a leaked judge PIN, a TVP user trying to verify, a replayed offline request, and a public page scraper
26. Data privacy and compliance
27. Infrastructure, sizing, deployment and environments (Section 16 content)
28. Testing strategy (Pest unit, feature, architecture and browser tests, frontend tests, offline and sync tests, load tests, UAT with SSG, COA and TVP, rehearsal plan)
29. Feasibility assessment (technical, schedule, resource, operational, with a risk-adjusted verdict for each of the four)
30. Risk register (probability, impact, mitigation, owner) and contingency plans, including the paper-only fallback on event day
31. Delivery plan: phases, milestones, a week-by-week plan from October 7 to the event, MVP cut line, and plans for solo, 2 to 3 and 4+ developers
32. Event-day operations runbook (roles, checklists, escalation, support contacts, rollback)
33. Training and rollout plan for volunteers, judges, SSG, COA and TVP
34. Maintenance, handover and post-event retrospective plan
35. Cost estimate
36. Open items and assumptions register (Section 8 plus everything new)
37. Glossary (Intramurals, Hiyas, Lathalain, and so on, plus system terms)
38. Appendices: seed data, sample payloads, sample CSV, sample score sheet, version matrix sources, research log with links

Add anything else a thorough PRD would have.

## 18. Quality bar and self-check

Before you hand me the PRD, run this checklist and show me the result in a short table at the end of your chat reply, not inside the PRD:

- [ ] Every item in Section 7 is reflected somewhere and traceable by ID
- [ ] Every item in Section 8 appears in the Open Items register
- [ ] Every package has a verified version, verification date and source link
- [ ] No package is named without checking that it supports the chosen Laravel, Filament, PHP and Vue versions
- [ ] The Gemini architecture example was verified and corrected, with a list of corrections
- [ ] The access matrix has no contradiction (including the TVP, SSG and standings contradiction)
- [ ] The state machine has no dead states and every transition has an actor
- [ ] The server sizing shows its arithmetic
- [ ] The schedule is realistic for the actual team size and ends before the event with a buffer
- [ ] The MVP cut line is explicit
- [ ] A paper-only fallback exists
- [ ] No em dashes, no semicolons, no filler, no unrequested scope
- [ ] All internal links in the table of contents work

## 19. Output instructions

1. Run the interview first (Section 14). Do not skip it.
2. After the go-ahead, research in depth, then write the PRD.
3. Deliver **one Markdown file** named `TrackBase-USS-PRD.md` in the TrackBase working folder (`C:\Users\ADMIN\Downloads\TrackBase`). Build it in stages (outline first, then sections) because it will be long.
4. In chat, give me only a short summary, the file location, the top risks, and the open items that need my decision. Do not paste the PRD into chat.
5. Cite sources as `[Title](URL)` in a research log appendix and inline where a claim depends on a source.
