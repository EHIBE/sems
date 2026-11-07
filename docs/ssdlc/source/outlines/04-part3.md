## Non-functional requirements

The 25 quality targets come from `docs/03-non-functional-requirements.md`. They have no priority column in the source, and all of them apply to the minimum viable product unless the row names Release 2. The status column says what has been measured. Most performance, availability and device targets can only be measured on the real host and on real phones, and neither exists yet, so they are pending.

### Performance

The field apps must load fast on a cheap phone on 4G, and the server must answer quickly at the event peak. The peak itself is an assumed figure of 1,500 public viewers (A5, OI-37, SSG).

Table: Performance requirements {id=nfr-perf widths=15,33,26,26}
| Id | Requirement | Target and acceptance | Status on 2026-11-05 |
|---|---|---|---|
| NFR-PERF-001 | The volunteer and judge apps load fast on a mid-range Android phone on 4G | Under 150 KB of gzipped JavaScript for the first route, and interactive in under 4 s | Missed for the volunteer app: 161.1 KB measured after SEMS-15. The judge app passes at 138.4 KB (OI-73, JPG). The 4 s target was not measured on a phone |
| NFR-PERF-002 | Result submission is fast at the peak load | API p95 under 300 ms, photo upload excluded | Pending the load test, which has not run |
| NFR-PERF-003 | Photos are small enough for weak signal | 300 to 500 KB each after the phone resizes them, about 4 s per photo at 1 Mbps | Resize to 1600 px at quality 0.7 is built and capped at 1.5 MB. Real sizes not measured on phones |
| NFR-PERF-004 | Staff panels stay usable at the peak | Page p95 under 1.5 s with 30 staff users at once | Pending the load test. The COA review queue has query loops bounded by page size (OI-69) |
| NFR-PERF-005 | The public page is light | Under 60 KB gzipped on first load, snapshot under 8 KB gzipped | Missed: 68.9 KB of JavaScript and 7.1 KB of CSS, plus a 35.4 KB font counted apart. The snapshot size is not measured |
| NFR-PERF-006 | Staff see realtime messages quickly | Under 2 s at p95 to the panels | Pending the load test and a real websocket on the host |

### Availability and recovery

The page must stay up through the event hours, and a lost server must cost at most 15 minutes of data.

Table: Availability and recovery requirements {id=nfr-avail widths=15,33,26,26}
| Id | Requirement | Target and acceptance | Status on 2026-11-05 |
|---|---|---|---|
| NFR-AVAIL-001 | SEMS is available during scheduled event hours | 99.5 percent, about 29 minutes of downtime over 96 event hours | Pending a host. Not decided yet which host (OI-35, NDDU IT) |
| NFR-AVAIL-002 | The public page survives a PHP or database outage (D27) | nginx serves the cached shell and the last good snapshot | The page response carries no cookie, which a test checks, so it can be cached. The nginx part is pending spike S5 on a host (OI-70) |
| NFR-BACK-001 | Database backups often enough to lose little | Every 15 minutes in event hours and a nightly full backup, so RPO 15 minutes | As built the nightly backup is scheduled and the 15-minute dump sits behind the setting `flags.backup.frequent`, off by default. JPG turns it on for event days (OI-42) |
| NFR-BACK-002 | A restore is quick and practised | RTO 30 minutes, with a restore rehearsed and timed before the freeze | Pending. No restore has been done (OI-70). The restore drill is an exit of the November 27 freeze |
| NFR-BACK-003 | Score sheet photos leave the server daily | A daily copy to a second location | Not met. No off-server destination exists and photos leave only inside the archive (OI-79, NDDU IT and JPG) |

### Offline

The field apps must keep work through a bad signal and a full phone. Two of these targets cannot both hold on an iPhone, which is an open item.

Table: Offline requirements {id=nfr-off widths=15,33,26,26}
| Id | Requirement | Target and acceptance | Status on 2026-11-05 |
|---|---|---|---|
| NFR-OFF-001 | The outbox holds a full day of work | At least 200 items with up to 3 photos each | Conflicts with NFR-OFF-002 on iOS: 200 items need 180 to 300 MB and about 41 fit in 50 MB (OI-59, JPG). The app does not cap items. Not measured on a device |
| NFR-OFF-002 | Plan for small iOS storage | Treat iOS storage as 50 MB, keep the app shell under 5 MB, warn at 40 MB queued, sync on every foreground | The 40 MB warning and the 24 hour stale warning are built, and sync runs when the app becomes visible. Not measured on an iPhone (spike S3) |
| NFR-OFF-003 | Sync does not depend on Background Sync, which Safari and Firefox lack | Sync on app open, on the `online` event and on a visible timer | Built. Background Sync is not registered at all. The timer runs every 30 s while visible |

### Security and privacy

Security and privacy have one row each here because their controls have their own documents.

Table: Security and privacy requirements {id=nfr-sec widths=15,33,26,26}
| Id | Requirement | Target and acceptance | Status on 2026-11-05 |
|---|---|---|---|
| NFR-SEC-001 | Security controls as set in `docs/17-security.md` | The controls, abuse cases and tests in the Security Requirements Specification (document 05) | See document 05. The Content-Security-Policy ships in report-only mode until checked on the host (OI-70) |
| NFR-PRIV-001 | Privacy controls as set in `docs/18-privacy.md` | The data inventory, notice and retention in the Privacy Impact Assessment (document 11) | See document 11. The privacy notice is not written (OI-90) and the DPO review is pending (OI-38) |

### Accessibility and compatibility

Volunteers read the app outdoors in sunlight, and the crowd reads the board on a TV across a gym.

Table: Accessibility and compatibility requirements {id=nfr-a11y widths=15,33,26,26}
| Id | Requirement | Target and acceptance | Status on 2026-11-05 |
|---|---|---|---|
| NFR-A11Y-001 | The public page and both apps meet WCAG 2.2 AA | Text contrast at least 4.5 to 1, UI components at least 3 to 1 | Designed for it. No accessibility tool or audit has been run, and axe is not installed (OI-19, OI-71) |
| NFR-A11Y-002 | Motion and touch suit everyone | Reduced motion respected, touch targets at least 44 px in the apps | Reduced motion paths are built on the public page and the apps. Targets are 44 px, rank controls 56 px. Not checked on a device |
| NFR-BRW-001 | SEMS works on current browsers | The latest two major versions of Chrome, Edge, Firefox and Safari, and iOS 16.4 or newer for web push in an installed app | Not tested in a real browser (OI-71). Web push is Release 2 and not built |

### Observability, maintainability, time and retention

The last group keeps the system understandable while it runs and changeable after it.

Table: Observability, maintainability, time and retention requirements {id=nfr-maint widths=15,33,26,26}
| Id | Requirement | Target and acceptance | Status on 2026-11-05 |
|---|---|---|---|
| NFR-OBS-001 | JPG can see faults | Structured logs, Laravel Pulse (R2), Sentry error tracking, an outside uptime check on the public page and the API health route | Partly met. The health route `GET /api/v1/health` and the JPG health cards exist. Pulse and Sentry are not installed. No uptime monitor is set up (OI-108) |
| NFR-MAINT-001 | Static analysis at the strictest level (D24) | PHPStan level `max` through Larastan with strict rules on all analysed code | Met: 0 errors on 2026-11-03, no baseline |
| NFR-MAINT-002 | Feature boundaries stay clean | Pest architecture tests fail CI on a violation | Met. The tests and the allowed dependency map run in the gate. Three edges added by the build await confirmation (OI-65) |
| NFR-MAINT-003 | Tests cover the core features well | 90 percent line coverage for Scoring and Verification, 70 percent elsewhere | Not measured. CI runs without a coverage driver |
| NFR-TIME-001 | One time zone for people | Stored in UTC, shown in Asia/Manila | Met. Responses carry `+08:00` |
| NFR-RET-001 | Evidence is kept long enough | Photos and audit rows kept until the edition is archived | The period is not decided yet (OI-25, DPO and SSG). The archive policy is open too (OI-24, SSG) |

Sources: `docs/03-non-functional-requirements.md`, `docs/12-realtime-and-offline-sync.md` capacity, `docs/19-infrastructure-and-deployment.md`, `docs/20-testing.md`, `CLAUDE.md` gates and drift 25.

# External interface requirements

This section names the interfaces briefly. The Interface Control Document (document 08) holds every endpoint, payload, problem type and channel.

## User interfaces

SEMS has three kinds of screen, with one design language called "Infield": NDDU green and gold for the interface chrome, department colours only as data.

- **Four staff panels** at `/jpg`, `/ssg`, `/coa` and `/tvp`. Each opens on the screen its role needs most: COA on the verification queue, TVP on the live feed, SSG on a dashboard with awaiting results first, JPG on its health dashboard.
- **Two phone apps** at `/volunteer` and `/judge`, with large controls, little typing, one main action per screen and a sync status always in view.
- **One public page** at `/`, with a light and dark theme and a TV mode for screens.

The screen inventory in `docs/16-ux-and-ui.md` lists 44 screen ids, 4 of them Release 2, plus a table of built screens that have no id yet. The rules that bind every screen:

Table: User interface rules {id=ui-rules widths=12,88}
| Id | Rule |
|---|---|
| UX-01 | Venue first: large controls, little typing, one primary action per screen |
| UX-02 | Never lose work: every form saves locally |
| UX-03 | Status is always visible in text, icon and colour |
| UX-04 | Unverified is loud on staff screens, and the public page never shows it |
| UX-05 | Interface chrome is NDDU green and gold. Team colours carry data only (D16) |
| UX-06 | Panels keep NDDU green as primary, with a 4 px bar in the organisation colour and the organisation logo in the green header band |

Every screen is in English (FR-SET-009). Times show in Manila time. Accessibility targets are NFR-A11Y-001 and NFR-A11Y-002. None of the screens has been checked on a real phone, a screen reader, a TV or in sunlight (OI-71).

## Software interfaces

Table: Software interfaces {id=sw-interfaces widths=26,48,26}
| Interface | Use | Status |
|---|---|---|
| MySQL 8.4 LTS | All data. Queue, cache and sessions use the database driver | Built. Suite runs on MySQL 8.4 in CI. The host's MySQL is pending |
| Laravel Reverb | Private websocket channels to panels and apps, Pusher protocol | Built. Not run behind nginx on a host |
| Laravel Sanctum | Bearer tokens for the volunteer and judge apps, with abilities and expiry | Built |
| Browser storage and workers | IndexedDB through Dexie for the outbox and caches, a service worker for the app shell, Web Locks, `navigator.storage.persist()` | Built. Tested without a real IndexedDB or browser |
| nginx | Serves `standings.json` and the cached page shell without PHP, proxies the websocket | Template in `deploy/`, never run on a host |
| `spatie/laravel-backup` and `mysqldump` | Database and file backups | Built. Off-server destination not chosen (OI-79) |
| Password breach check | Checks a new password against a list of breached passwords | Built. It fails open without outbound access (drift 12) |
| Telegram, web push, email, Sentry | Outside notification channels and error tracking | Planned, not installed |

## Hardware interfaces

SEMS needs no special hardware. Volunteers use their own phone camera through the browser's file input to photograph the score sheet. The public page runs on any TV screen with a browser. The server needs the size in the operating environment table and enough disk for photos and backups. The Health feature raises an alert at 90 percent disk used.

## Communication interfaces

Table: Communication interfaces {id=comm-interfaces widths=26,74}
| Interface | Requirement |
|---|---|
| Transport | HTTPS on one domain for every surface, so no CORS is needed. HTTPS with HSTS on a real certificate is pending (OI-70) |
| REST API | JSON at `/api/v1`, versioned in the path, used only by the two apps. Errors are RFC 9457 problem details. Times are ISO 8601 with `+08:00` |
| Idempotency | An `Idempotency-Key` (UUID v4) on every create of a result, forfeit report or photo. Keys are kept 7 days |
| Concurrency | `expected_version_number` on a volunteer edit and `revision` on judge scores. A mismatch answers `409` |
| Rate limits | Login 5 per minute per IP and per name, writes 60 per minute per token, reads 240 per minute per token. A limit answers `429` with `Retry-After` |
| Realtime | WSS at `/app` to Reverb. Only private channels. Channel access is checked at `/broadcasting/auth` by role, edition and owner |
| Public snapshot | `GET /board/standings.json` and `GET /api/v1/public/standings`, both with an ETag and `304` on `If-None-Match` |
| Staff panels | Filament over Livewire with a session. Staff actions never go through the REST API, and no verification route exists in it |

Sources: `docs/08-api.md`, `docs/12-realtime-and-offline-sync.md`, `docs/14-public-ranking.md`, `docs/16-ux-and-ui.md`, `docs/19-infrastructure-and-deployment.md`.

# Data requirements

The Database Design Document (document 07) holds the tables, columns, keys and the data dictionary. The requirements on the data itself are these.

- **Everything belongs to an edition.** Queries are scoped by edition. Rehearsal data never reaches the public snapshot or an outside channel.
- **Numbers are exact.** Points are `decimal(6,1)` and raw scores `decimal(8,3)`. Category weights are `decimal(5,2)`. Nothing is stored as floating point.
- **History is kept, not overwritten.** Result versions, result entries, verification decisions, locked judge scores, tie decisions and audit rows are append-only. A change makes a new row. Only the lifecycle columns of a result version move (D26).
- **Derived data is never edited.** Standings are recomputed from official versions and stored as snapshots with an inputs hash. Points are never stored on result entries.
- **Every rule has a storage constraint.** Validation is backed by a column type, a unique key or a check, with one known gap: the six-digit colour rule for departments lives only in the form (drift 48 in `CLAUDE.md`).
- **Time is UTC in storage** and Asia/Manila on screen.
- **Personal data is minimal.** Staff and volunteer names and usernames, judge names and handles, and score sheet photos that can show names and signatures. No student accounts and no participant rosters (OI-40, SSG). Whether score sheet photos may be stored is for the DPO to confirm (OI-39, DPO and SSG). The Privacy Impact Assessment (document 11) owns this.
- **Secrets are never stored in clear text.** PINs and passwords are hashed and shown once.
- **Reference data is seeded.** The five departments, five categories and fifteen venues. No real 2026 event or points table is seeded (OI-49, OI-07).
- **Retention** is until the edition is archived, with the period open (OI-25).

Sources: `docs/07-data-model.md` (through document 07), `docs/09-scoring-rules.md`, `docs/11-verification-and-audit.md`, `docs/29-reference-data.md`, `CLAUDE.md` constraints.

# Open items that shape requirements

These open items either block a requirement, change its acceptance check, or decide a rule that the build filled with an assumed default. P1 blocks build or go-live, P2 is needed before the freeze, P3 can wait. Owners answer an item, and the answer becomes a decision. No item is closed by guessing. The full register of 143 items on 2026-11-06 is in `docs/27-open-items.md`.

Table: Open items that shape requirements {id=open-items widths=9,41,18,12,12,8}
| Id | What is open | Shapes | Owner | Due | P |
|---|---|---|---|---|---|
| OI-01 | How judge scores combine into a rank | FR-JDG-004, FR-JDG-012 | SSG | Nov 10 | P1 |
| OI-02 | Multi-stage contests such as Hiyas and rubric weights | FR-JDG-019, FR-JDG-003 | SSG | Nov 10 | P1 |
| OI-03 | League points for round robin | FR-SCR-014 | SSG | Nov 10 | P2 |
| OI-04 | Default tie-break rules | FR-SCR-012 | SSG | Nov 10 | P2 |
| OI-05 | Tie policy for points | FR-SCR-005 | SSG | Nov 10 | P1 |
| OI-06 | Forfeit ranking, contiguous or with gaps | FR-SCR-006 | SSG, COA | Nov 10 | P1 |
| OI-07 | Points tables per event | FR-EVT-009, FR-SCR-004 | SSG | Nov 17 | P1 |
| OI-12 | Telegram or Messenger for group posts | FR-NTF-005, FR-NTF-006 | SSG, TVP | Nov 1 | P2 |
| OI-14 | Volunteer edit window | FR-VOL-012 | COA | Nov 10 | P2 |
| OI-15 | Departments only on the public page, or placement names | FR-PUB-004, FR-PUB-012 | SSG | Nov 10 | P2 |
| OI-16 | Who sees projected standings | FR-SCR-011, FR-TVP-006 | SSG, COA | Nov 1 | P1 |
| OI-17 | Whether a score sheet photo is mandatory | FR-VOL-006, FR-VER-004 | COA | Nov 10 | P2 |
| OI-20 | Whether COA sees judge handles next to scores | FR-JDG-015 | COA | Nov 10 | P2 |
| OI-21 | COA quorum of one or two members | FR-VER-017 | COA | Nov 10 | P2 |
| OI-25 | Retention period of audit rows and photos | NFR-RET-001 | DPO, SSG | Nov 17 | P2 |
| OI-26 | Domain name | Communication interfaces | NDDU IT | Oct 25 | P2 |
| OI-35 | University server specification | NFR-AVAIL-001, operating environment | NDDU IT | Oct 14 | P1 |
| OI-36 | PHP version and process permissions on the host | Operating environment | NDDU IT | Oct 14 | P1 |
| OI-38 | DPO review of the privacy notice and processors | NFR-PRIV-001, FR-SET-007 | NDDU DPO | Nov 17 | P1 |
| OI-39 | Whether score sheet photos may be stored | FR-VOL-006, data requirements | DPO, SSG | Nov 17 | P2 |
| OI-42 | Backup RPO and RTO targets | NFR-BACK-001, NFR-BACK-002 | JPG, SSG | Nov 17 | P2 |
| OI-43 | Actual event dates | Scope, A7 | SSG | Oct 14 | P1 |
| OI-49 | Final 2026 event list | FR-SET-008, FR-EVT-006 | SSG | Oct 25 | P1 |
| OI-50 | Which events derive the final ranking from rounds | FR-SCR-016 | SSG | Nov 10 | P2 |
| OI-57 | Rounding of tied average points and judging totals | FR-SCR-005, A14 | SSG, COA | Nov 10 | P1 |
| OI-58 | What "round opens" means | FR-JDG-003, A11 | SSG, COA | Nov 10 | P2 |
| OI-59 | 200 queued items cannot fit 50 MB on iOS | NFR-OFF-001, NFR-OFF-002 | JPG | Oct 18 | P2 |
| OI-63 | Who may read the audit log | FR-AUD-004 | SSG, COA | Nov 10 | P3 |
| OI-70 | Nothing ran on a real host | FR-PUB-013, NFR-AVAIL-002, NFR-BACK-002 | JPG, NDDU IT | Nov 27 | P1 |
| OI-71 | Nothing ran on a real device or browser | NFR-A11Y-001, NFR-BRW-001, FR-VOL-017 | JPG | Nov 27 | P2 |
| OI-73 | Volunteer app first route above 150 KB | NFR-PERF-001 | JPG | Nov 27 | P2 |
| OI-78 | Idle timeout and maintenance banner settings unused | FR-ACC-012, FR-JPG-006 | JPG | Nov 1 | P2 |
| OI-79 | No off-server backup destination | NFR-BACK-003 | NDDU IT, JPG | Nov 17 | P2 |
| OI-81 | Edition switcher for COA and TVP | FR-SET-004, A15 | COA, TVP, SSG | Nov 27 | P2 |
| OI-82 | SSG cannot report a forfeit and nothing dismisses a report | FR-SCR-007 | SSG, COA | Nov 27 | P2 |
| OI-86 | A COA reopen does not lift the scoring lock | FR-EVT-019 | SSG, COA | Nov 10 | P2 |
| OI-88 | Queue colour at exactly 30 minutes | FR-VER-001 | COA | Not set | Not set |
| OI-90 | Apps unusable while the privacy notice is empty | FR-SET-007 | SSG | Not set | P1 |
| OI-91 | Volunteers can send `disqualified` and `no_show` | FR-SCR-008 | COA, SSG | Nov 27 | P2 |
| OI-92 | Unused round rules and the round robin format can be picked | FR-SCR-001, FR-SCR-016 | SSG, JPG | Nov 27 | P2 |
| OI-96 | Corrected tag on a correction made before the first release | FR-PUB-005 | COA, TVP, SSG | Nov 27 | P3 |
| OI-97 | Judges cannot sign in to a past event | FR-JDG-020 | SSG, JPG | Before the rehearsal | P3 |
| OI-99 | Confirm the Percentage formula and rounding | FR-SCR-020, A17 to A19 | SSG, COA | Nov 10 | P1 |
| OI-100 | Who may change the overall scoring after the lock | FR-SET-010, A20 | SSG, COA | Nov 10 | P2 |
| OI-101 | Which categories carry a weight, and whether 0 is allowed | FR-SET-010, A20 | SSG, COA | Nov 10 | P2 |
| OI-102 | Whether the tie-break list locks | FR-SCR-012, FR-SET-003 | SSG, COA | Nov 10 | P2 |
| OI-103 | Whether closed editions show new department identity, and a note on republish | FR-PUB-014 | SSG, TVP | Nov 20 | P3 |

Several due dates have passed without an answer: OI-12, OI-16, OI-26, OI-35, OI-36, OI-43, OI-49, OI-59 and OI-78. They stay open with the dates from the register, and the pending queue in `CLAUDE.md` marks the event dates, the host and the event list as overdue.

Sources: `docs/27-open-items.md` register, `CLAUDE.md` pending queue.
