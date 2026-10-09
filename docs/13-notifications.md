# 13 Notifications

| Field | Value |
|---|---|
| Topic | Which events notify whom, through which channels, with what payload, retry and fallback |
| Answers | Who is told when a result changes. Which channels are MVP, R2 or Stretch and what each costs and risks. What happens when a channel fails. Why Telegram and not Messenger |
| Owns IDs | Rules `NTF-01` to `NTF-08`. Requirements are `FR-NTF-*` in [02-functional-requirements.md](02-functional-requirements.md) |
| Decisions | D3 (original numbering: notifications through all four channels), ADR-17 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md) (domain events), [12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md), [18-privacy.md](18-privacy.md) |
| Status | Moved from the PRD and extended in TB-2, 2026-10-09. Reverb, web push and Telegram packages are planned and not installed |

## Rules

| ID | Rule |
|---|---|
| NTF-01 | One notification object feeds every channel. A channel adapter only formats and sends |
| NTF-02 | Notifications are produced by listeners on domain events ([05-feature-map.md](05-feature-map.md)). The Notifications feature never reaches into another feature's models |
| NTF-03 | Listeners are queued. Events dispatch after commit, so nothing is sent before the transaction commits |
| NTF-04 | Notifications from a rehearsal edition never use real Telegram groups, push endpoints or email (FR-NTF-012). In-app delivery inside the rehearsal is allowed |
| NTF-05 | The core path needs no outside service: Reverb, the database notification, and the TVP feed. A chat app is an enhancement |
| NTF-06 | COA queue-age (SLA) alerts cannot be muted by COA members (FR-NTF-008) |
| NTF-07 | Every channel attempt writes one `notification_log` row with status, attempts and error (FR-NTF-009). The log never stores secrets or message bodies beyond the type and the subject id |
| NTF-08 | Judges and volunteers receive only notifications about their own work. Judges never receive scores, totals or other judges' progress |

## Events and recipients

"Yes" means the role is notified. The domain event that triggers each row is in [05-feature-map.md](05-feature-map.md).

| Event | SSG | COA | TVP | Volunteer (owner) | Judge | JPG |
|---|---|---|---|---|---|---|
| Result submitted | Yes | Yes | Yes | Confirmation | - | - |
| Result under review | - | Yes (claimant shown) | Yes | Yes | - | - |
| Result approved | Yes | Yes | Yes | Yes | - | - |
| Result corrected | Yes | Yes | Yes | Yes (with diff summary) | - | - |
| Result rejected | Yes | Yes | Yes | Yes (with reason) | - | - |
| Forfeit reported | Yes | Yes | Yes | Confirmation | - | - |
| Judge locked a round | Yes | Yes | Yes | - | Confirmation | - |
| Round tabulated | Yes | Yes | Yes | - | - | - |
| Judge unlocked | Yes | Yes | - | - | Yes | - |
| Public release done | Yes | Yes | Yes | - | - | - |
| Schedule changed | Yes | Yes | Yes | Assigned volunteers | Assigned judges | - |
| Queue age over threshold | Yes | Yes (cannot mute) | - | - | - | - |
| Release lag over 5 minutes | - | - | - | - | - | Yes |
| Failed jobs over threshold | - | - | - | - | - | Yes |

## Channels compared

Priority: MVP is in-app realtime and Filament database notifications. R2 is web push and Telegram. Stretch is Messenger and email.

| Channel | MVP? | Cost | Setup difficulty | Failure modes | Notes |
|---|---|---|---|---|---|
| In-app realtime (Laravel Reverb 1.12.0) | MVP | Free | Low to medium | Server restart drops sockets. Needs a long-running process and open-file limits. Over 1,000 connections needs `ext-uv`. Staff and volunteer connections total about 120, so the default event loop is enough | Filament has built-in broadcast notification support through Laravel Echo (docs: install a websocket integration, enable the `broadcasting.echo` section in `config/filament.php`, add `VITE_*` env values) |
| Filament database notifications | MVP | Free | Low | Polling delay | Safe fallback when sockets fail |
| Web push (webpush channel 13.0.1 + minishlink/web-push 11.0.0) | R2 | Free | Medium | iOS needs iOS 16.4 or newer and an installed PWA. Not available in the EU on iOS 17.4 and newer (outside our users). Apple rejects requests with a missing or invalid `VAPID_SUBJECT` | Needs PHP extensions curl, mbstring, openssl, optional gmp or bcmath |
| Telegram bot (channel 8.0.0, Bot API 10.3) | R2 | Free | Low | Group limit 20 messages per minute. About 1 message per second per chat. 429 responses carry a retry hint. Bot must be added to the group by a member | Group chat id is a negative number. Privacy mode does not block bot sends |
| Messenger | S | Free API, effort high | High | Official overview says a person must start the conversation. The overview describes one-to-one messaging between a Page and a person and does not describe posting into group chats. Business verification is needed if people without an app role use it | Treat group posting as unavailable until proven (see Messenger and Telegram below) |
| Email | S | Depends on the provider (not verified, OI-31) | Low | Spam folders, delays | Used for password resets only if ever enabled |

## Payload

All channels derive from one notification object.

| Field | Example |
|---|---|
| type | `result.approved` |
| edition | `2026-intramurals` |
| event | `Basketball` |
| category | `Sports` |
| status | `Verified` |
| summary | `Basketball final ranking verified. 1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS` |
| url | Deep link to the panel page or PWA screen |
| occurred_at | ISO 8601 with offset +08:00 |

Web push payload stays under about 4 KB. Telegram text stays under the 4,096 character message limit (a long-standing Bot API limit, not re-read in this research pass, so check before build).

Telegram template:

```
[VERIFIED] Basketball (Sports)
1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS
Verified by COA at 14:05. Public release at 16:05.
```

## Retry, rate limits and fallback

| Rule | Value |
|---|---|
| Broadcast and push jobs | `tries` 3, backoff 5 s then 15 s, queued with the after-commit option so nothing sends before the transaction commits |
| Telegram | Max 15 messages per minute per group (under the 20 limit). Respect `retry_after`. A queue rate limiter holds the rest |
| Web push | Expired subscriptions (404 or 410) are removed automatically by the channel package |
| Digest | More than 5 events to one channel in 30 seconds become one digest line (R2) |
| Fallback order for staff | Reverb socket, then Filament database notification polling, then Telegram, then email |
| Fallback order for volunteers | Reverb socket while the app is open, then web push (R2), then the app's own status polling every 60 seconds |
| Delivery log | One row per channel attempt with status and error |
| Rehearsal | Notifications from rehearsal editions never use real Telegram groups or push endpoints |

## Messenger and Telegram: findings and recommendation

| Question | Finding | Source quality |
|---|---|---|
| Can a Telegram bot post into a group | Yes, if added to the group. Limits above | Official Bot FAQ |
| Can a Messenger Page bot post into an existing group chat | The Messenger Platform overview does not describe it. It says a person must initiate the conversation, and the standard window is 24 hours with the Human Agent tag extending to 7 days. One search result (an older news article title) mentions bots in groups, but it predates the current platform | Official overview, not conclusive for groups. Group posting could not be confirmed |
| Recommendation | Use Telegram for group posts. Keep Messenger as Stretch with no commitment | Needs a team decision (OI-12) |

**Challenge:** if SSG, COA and TVP use a Messenger group today, adopting Telegram means all three orgs must move to one Telegram group. That is a people change, not a code change. The system works without any chat app because in-app notifications and the TVP feed are the core path.
