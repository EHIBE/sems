---
version: 1
slug: 'frontend-apps-judge'
primary_target: 'frontend/apps/judge'
related_targets: []
---

# Judge PWA

Scope: the whole judge app (`/judge`): sign in, privacy, rounds, score sheet, one entry, review and lock, unsent scores, account. Mode: Operate.

Audience and task: guest judges score every team of a round, often all at once (ballroom dancing), then lock. Evening shows under stage light at a judges' table, phone or laptop. Constraints: blind (own scores only), offline outbox, 44 px targets, first route under 150 KB gzipped JS, no new dependency, WCAG 2.2 AA.

## Direction contract

THESIS: the judge app is the arena scoreboard, not a form. Refuses the white form-with-boxes look.

OWN-WORLD: always dark. Deep green-black field, NDDU green header band, panels one step lighter, 1 px green-grey rules. Scores sit on white digit plates in Big Shoulders Display; an empty score is a dark slot with a dashed rule; the cell being typed in is a gold plate. Gold marks only the active cell or the next action. Headings, codes, totals and positions in Big Shoulders; body in the system face.

STORY: the judge sees every team and every score at a glance, types like a spreadsheet, watches totals light up, and locks with confidence.

FIRST VIEWPORT: laptop: the round's sheet fills the column, header strip with title, scale and progress, rows of plates. Phone: team blocks, each with position, bib, name, big total, then labelled plates.

SIGNATURE: a score lands as a white plate the moment it is typed; the gold active plate travels with Enter and the arrows.

Seed: none (unavailable)
