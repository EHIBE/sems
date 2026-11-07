# Writer brief for the SEMS SSDLC documents (SEMS-20)

You are one writer in a team producing the SEMS Secure Software Development Life Cycle documents as Word files. The build is done by someone else. Your job is the content: outline files and SVG figures.

Repository root: `C:\Users\ADMIN\Documents\Projects\JPG\scoring-and-event-monitoring-system`. Today is 2026-11-05. Windows; use the Bash tool for POSIX commands and PowerShell for `php`.

## Read first, in this order

1. `docs/ssdlc/source/AUTHORING.md`: the outline format, the voice rules, the truth rules and the figure rules. Binding.
2. `CLAUDE.md`: project state, constraints, drift table. Binding.
3. `docs/README.md`, then every source file named in your assignment, fully, every line. Read the code your document describes. Do not rely on memory or on summaries.
4. `docs/ssdlc/source/research/standards.md` and `docs/ssdlc/source/data/references.json`. Another agent is writing them right now. If they are not there yet when you finish reading your sources, carry on drafting and check again before you finalise. Shape your outline after the recommended structure in `standards.md` for your document type, adapted to what SEMS really is. Use only reference keys that exist in `references.json`.
5. `docs/ssdlc/source/data/documents.json`: the 22 documents, their ids and titles. Refer to sibling documents by title, for example "the Threat Model (document 09)".

## Rules

- Write only the files your assignment names. Never edit anything else in the repository: no numbered docs, no `CLAUDE.md`, no code. Report doc problems instead.
- No git commands that write. No `migrate`, `db:seed`, `tinker` writes or anything that changes a database. Read-only `php artisan route:list`, `php artisan db:table <name> --json` and file reads are fine.
- Every fact traces to a doc line or a code file. If the docs and the code disagree, write what the code does and list the difference in your report.
- Open facts: "Not decided yet (OI-xx, owner)". Assumed defaults: name them as assumed with their A id. Pending verification: say pending. Never fill a gap with a guess. Never invent names, dates, budgets, point values, formulas, specs, approvals.
- No em dash and no en dash anywhere, including SVG labels. No banned words (AUTHORING.md section 1).
- Human voice. The readers are students and staff of NDDU and the next developer, not machines. Answer first, plain words, "we" for JPG, tables for anything with more than three attributes. Read your first page back to yourself; if it sounds like a template or a chatbot, rewrite it.
- Figures: draw each one as a real SVG by hand following AUTHORING.md section 4. Render it with `python docs/ssdlc/source/render.py <figure-id>` and open the PNG in `docs/ssdlc/figures/` with the Read tool. Fix overlaps, cut-off text and unlabelled arrows before you finish.
- When you finish, lint your outline with `python docs/ssdlc/source/build.py --lint <doc id>` if that script exists by then, and fix what it reports. If it does not exist, grep your files for U+2013, U+2014 and the banned words yourself.
- Do not write a cover, control page, table of contents, lists of figures or tables, or a References heading. The build adds them.
- Length: write the whole document. No TBD without an OI id, no empty section, no placeholder. Long tables are fine.

## Final report (your last message)

Keep it short and factual:
1. Files written, with line counts.
2. Sources you read fully.
3. Figures drawn and that you looked at each rendered PNG.
4. Differences between docs and code that you found (file, what the doc says, what the code does).
5. Gaps no OI covers that a document exposed (proposed OI text, owner).
6. Anything you could not confirm.
