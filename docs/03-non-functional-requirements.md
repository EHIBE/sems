# 03 Non-functional requirements

| Field | Value |
|---|---|
| Topic | The quality targets the system must meet: performance, availability, recovery, offline, security, privacy, accessibility, compatibility, observability, maintainability |
| Answers | How fast, how available, how recoverable, how accessible, and how maintainable the system must be, with numbers |
| Owns IDs | `NFR-PERF-001` to `NFR-RET-001` (25 requirements) |
| Related | [02-functional-requirements.md](02-functional-requirements.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [17-security.md](17-security.md) |
| Status | Checked 2026-11-01. Measured misses: NFR-PERF-001 (volunteer app, OI-73) and NFR-PERF-005. NFR-PERF-002, 004 and 006 are not measured on a host (OI-70). SEMS-42 (2026-11-10) made every panel page constant in queries per row and ran a local stress test on Herd, whose times are bound by Herd on Windows (about 0.5 s for an empty request) and say nothing about the host ([20-testing.md](20-testing.md) "Query budgets and stress runs"). NFR-OFF-001 conflicts with NFR-OFF-002 on iOS (OI-59). NFR-PERF-005 note added on 2026-11-12 (SEMS-45, drift 54). History in [30-change-log.md](30-change-log.md) section L |

| ID | Category | Requirement |
|---|---|---|
| NFR-PERF-001 | Performance | Volunteer and judge PWA first load under 150 KB gzip JavaScript for the first route. Interactive in under 4 s on a mid-range Android phone on 4G. Measured after SEMS-15: volunteer 161.1 KB (over), judge 138.4 KB (OI-73). SEMS-58 (2026-11-25, same method): volunteer 165.4 KB (over, was 161.6 after SEMS-35), judge 142.5 KB (was 138.7). The growth is from features since. OI-73 stays "kept as built" |
| NFR-PERF-002 | Performance | API p95 under 300 ms for result submission (excluding photo upload) at the peak in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| NFR-PERF-003 | Performance | Photo upload target 300 to 500 KB each after client resize. At 1 Mbps that is about 4 s per photo |
| NFR-PERF-004 | Performance | Filament panel page p95 under 1.5 s at 30 concurrent staff users |
| NFR-PERF-005 | Performance | Public page initial transfer under 60 KB gzip. Snapshot payload under 8 KB gzip. Measured after SEMS-15: 68.9 KB JavaScript and 7.1 KB CSS, plus the 35.4 KB font reported separately (drift 25 in the [drift list](27-open-items.md#repository-drift)). SEMS-45 (2026-11-12, local, same method): `/` grew to 73.2 KB JavaScript and 9.2 KB CSS from 71.1 and 9.0 on `main` (drift 54); `/schedule` is 68.4 KB JavaScript and 10.3 KB CSS. SEMS-58 (2026-11-25, same method): `/` is 78.4 KB JavaScript (was 75.9, drift 54) and 10.4 KB CSS (8.3 KB plus 2.1 KB `app.css`), plus the 35.4 KB font, still over; `/schedule` is 72.8 KB JavaScript (was 68.4) and 9.7 KB CSS plus `app.css`. The schedule prop is 1.98 KB gzip for the 93 demo sessions, under the 8 KB snapshot budget |
| NFR-PERF-006 | Performance | Realtime event delivered to staff panels in under 2 s at p95 |
| NFR-AVAIL-001 | Availability | 99.5% during scheduled event hours (about 29 minutes of downtime allowed over 96 hours) |
| NFR-AVAIL-002 | Availability | The public page serves the cached page shell and the last good snapshot if PHP or the database is down (D27) |
| NFR-BACK-001 | Recovery | Database backup every 15 minutes during event hours and nightly full backup. RPO 15 minutes. As built the 15-minute run is behind the setting `flags.backup.frequent`, off by default, so JPG turns it on for event days (OI-42) |
| NFR-BACK-002 | Recovery | RTO 30 minutes. A restore is rehearsed before the freeze and the time is recorded |
| NFR-BACK-003 | Recovery | Score-sheet photos copied off the server daily to a second location ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)) |
| NFR-OFF-001 | Offline | Queue holds at least 200 items with up to 3 photos each. This cannot fit the iOS planning figure of NFR-OFF-002, see OI-59 and [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md) |
| NFR-OFF-002 | Offline | Treat iOS storage as 50 MB for planning. One source reports a 50 MB cap and a 7-day eviction rule, another reports about 1 GB and no 7-day rule for installed PWAs. Keep the app shell under 5 MB, warn the user at 40 MB of queued data, and sync on every foreground event |
| NFR-OFF-003 | Offline | Background Sync is not supported on Safari or Firefox (caniuse reports 76.66% global support, Chrome and Edge yes). Sync therefore runs on app open, on the `online` event and on a visible timer. Background Sync is an enhancement for Chromium only |
| NFR-SEC-001 | Security | See [17-security.md](17-security.md) |
| NFR-PRIV-001 | Privacy | See [18-privacy.md](18-privacy.md) |
| NFR-A11Y-001 | Accessibility | WCAG 2.2 AA for the public page and both PWAs. Contrast at least 4.5 to 1 for text and 3 to 1 for UI components |
| NFR-A11Y-002 | Accessibility | Reduced motion respected. Touch targets at least 44 px in PWAs |
| NFR-BRW-001 | Compatibility | Latest two major versions of Chrome, Edge, Firefox and Safari. iOS 16.4 or newer for web push on installed PWAs |
| NFR-OBS-001 | Observability | Structured logs, Laravel Pulse (R2), Sentry error tracking, an external uptime check on the public page and the API health route |
| NFR-MAINT-001 | Maintainability | PHPStan level `max` (level 10) via Larastan with the strict rules on all code in `app/` and the other analysed paths (D24). `phpstan.neon` has been at level `max` since TB-10 |
| NFR-MAINT-002 | Maintainability | Pest architecture tests enforce feature isolation ([05-feature-map.md](05-feature-map.md)). CI fails on violations |
| NFR-MAINT-003 | Maintainability | Line coverage target 90% for `Scoring` and `Verification` features, 70% elsewhere |
| NFR-TIME-001 | Localization | All timestamps stored in UTC and displayed in Asia/Manila |
| NFR-RET-001 | Retention | Score-sheet photos and audit rows are kept until the edition is archived. Duration is OI-25 |
