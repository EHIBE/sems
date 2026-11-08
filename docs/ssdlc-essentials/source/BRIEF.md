# Brief for the SEMS essentials set

The owner read the full SSDLC set in `docs/ssdlc/` and said: "the details are too damn many. Make it very clear and concise. Just put all the NECESSARY, not everything." They also asked again that it sound human: "these files are for human eyes."

So this folder holds six short documents, not twenty-two long ones:

| No. | Document | Target length at double spacing |
|---|---|---|
| 01 | Project Charter | 8 to 10 pages |
| 02 | System Design Document | 18 to 22 pages |
| 03 | UI and UX Design | 8 to 10 pages |
| 04 | Risk Management and Contingency Plan | 10 to 12 pages |
| 05 | Test Plan and Results | 8 to 10 pages |
| 06 | User Acceptance Test Plan | 10 to 12 pages |

One double spaced page holds about 230 words of prose, or about 20 short table rows. The cover, document control and contents pages do not count.

## How to write it

- Read `docs/ssdlc/source/AUTHORING.md`. Its outline format, voice rules and truth rules all apply. Front matter `doc` uses the ids above. Outlines go in `docs/ssdlc-essentials/source/outlines/<id>.md`.
- Build each document from the long one that covers it (its outline in `docs/ssdlc/source/outlines/`, already checked against the code), from `CLAUDE.md` and from the numbered docs it names. Do not repeat the long document: pick what a reader needs to understand, decide or act, and drop the rest. When in doubt, leave it out and say in one line where the detail lives ("the full register is in docs/22-risks-and-contingencies.md").
- Start every document with a short section "In short": four to six sentences that a busy SSG officer can read and stop.
- Plain words, short sentences, active voice, "we" for JPG. Answer first. One idea per paragraph, three to five sentences per paragraph.
- Tables only where they help a reader compare. Keep them small: at most 5 columns, short cells, and no table longer than about 25 rows. No long ID lists. Internal ids (FR, OI, R, D) only where a reader needs them to follow up, never in every sentence.
- At most three figures per document, and only from this list of existing figure ids (they render from `docs/ssdlc/source/figures`): 01-gantt, 01-scope, 03-stakeholder-grid, 06-c4-context, 06-c4-containers, 06-layers, 06-b-result-states, 06-b-seq-volunteer-submit, 06-b-seq-release, 06-role-screen-map, 07-erd-overview, 10-heat-map, 13-test-levels, 16-deployment-topology, 17-fallback-ladder, 17-incident-triage. Write your own caption for each.
- `references`: at most three keys from `docs/ssdlc/source/data/references.json`. `sources`: at most six files.
- Never invent a fact, a name, a date, a number or an approval. Open facts read "Not decided yet (OI-xx, owner)". Today is 2026-11-06. Use the latest facts: 143 open items (141 open), the gate results of 2026-11-03 in `CLAUDE.md`, the test counts in `docs/ssdlc/source/outlines/generated/test-catalogue-summary.md`.
- No em dash, no en dash, no banned words (AUTHORING.md section 1). The build refuses them.
- Lint each outline with `python docs/ssdlc/source/build.py --lint <id> --outlines docs/ssdlc-essentials/source/outlines --documents docs/ssdlc-essentials/source/documents.json` and fix what it reports. If those options are not there yet, check by hand and say so.
- Before you finish, read your first page back. If it sounds like a template, a report generator or a chatbot, rewrite it until it sounds like a person on the team explaining their own work.

Write only your own outline files. Do not edit anything else. Final message: files written, word count of each, figures used, and anything you could not confirm.
