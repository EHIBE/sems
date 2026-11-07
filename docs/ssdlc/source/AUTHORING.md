# Writing a SEMS SSDLC document

This folder holds the sources of the Word documents in `docs/ssdlc/`. `build.py` turns each outline in `outlines/` into a `.docx` on the JPG template, `render.py` turns each SVG in `figures/` into a PNG in `docs/ssdlc/figures/`, and `check.py` checks the result. Facts live in the numbered docs and the code. These outlines retell them for people.

## 1. Who reads these and how they should sound

The readers are SSG officers, COA members, TVP editors, NDDU IT, the university Data Protection Officer and the next developer. Write like a person on the JPG team explaining their own system across a table.

- Plain words, short sentences, active voice. "We" means JPG. Vary sentence length.
- Put the answer first in each section, then the detail.
- Say a thing once. Do not restate the heading in the first sentence.
- Internal ids (FR, NFR, SEC, D, ADR, OI, R, INC, CL, PT, ACL, DM, AB, T) go in tables and in a short "Sources:" line at the end of a section. Do not pack them into every sentence.
- Never use the em dash or the en dash. Use a comma, a colon, a full stop or the word "to". The build fails on either character.
- Never use: delve, seamless, robust, leverage, cutting-edge, game-changer, "in today's", "it is worth noting", "plays a crucial role", "a testament to", "navigate the complexities", emojis, rhetorical questions, marketing tone, empty groups of three. Do not start paragraphs with "Furthermore", "Moreover" or "Additionally".
- The product is SEMS (Scoring and Event Monitoring System). "TrackBase" appears only where a document explains the rename (D47).
- Times are Asia/Manila. Points are `decimal(6,1)`, raw scores `decimal(8,3)`.

## 2. Truth rules (binding)

- Every fact comes from a numbered doc, `CLAUDE.md`, `PRODUCT.md`, `DESIGN.md` or the code. Where docs and code disagree, write what the code does and mention the difference.
- Never invent a name, phone number, email, date, budget, point value, judging formula, server spec, approval or count. The only person named in the docs is the project lead, EHIBE. Everyone else is a role.
- An open fact is written as "Not decided yet" with its OI id and owner, for example "Not decided yet (OI-43, SSG)".
- An ASSUMED default is labelled as assumed with its A id. A pending check is called pending. An unbuilt control is never described as built.
- Counts carry their date, for example "7,638 Pest tests on 2026-11-03".
- No personal data, volunteer names, judge identities, tokens, PINs, passwords, hostnames, IP addresses or `.env` values. `.env.example` placeholders only. Never write an exploit, a forged request or bypass steps.

## 3. Outline file format

One file per document: `outlines/<id>.md`, for example `outlines/06.md`. A long document may be split into parts that the main file includes, each part written by one person: `outlines/06-part2.md`.

### 3.1 Front matter (main file only)

```
---
doc: 06
purpose: One or two plain sentences on what this document is for and who should read it.
sources: docs/04-architecture.md; docs/05-feature-map.md; tests/Architecture/FeatureMap.php
references: ieee-1016-2009; c4-model
---
```

- `doc` is the id in `data/documents.json`. The cover, the document control page, the table of contents and the lists of figures and tables come from the build. Do not write them.
- `sources` lists the repository files the document was built from, separated by semicolons. They print on the control page.
- `references` lists keys from `data/references.json`. The build prints them as the last numbered section, "References". Do not write your own References heading.

### 3.2 Body

| Write | You get |
|---|---|
| `# Heading` | Level 1 heading, numbered "1." by the build. Never type the number. |
| `## Heading` | Level 2 heading, numbered "1.1". |
| `### Heading` | Level 3 heading, numbered "1.1.1". |
| `#### Label` | A bold label line, not numbered and not in the table of contents. |
| A paragraph | One or more lines with no blank line between them. A blank line ends it. |
| `**bold**`, `*italic*`, `` `code` `` | Inline formatting. Code is shown in Arial like everything else, in a light grey box. |
| `- item` | Bullet. Indent two spaces for a second level. |
| `1. item` | Numbered list. Each list restarts at 1. |
| `> Note: text` | A boxed note. Use it rarely. |
| `Table: Caption {id=label widths=20,30,50}` then a pipe table | A numbered, captioned table. The caption line is required right above the table. `widths` are percentages that add up to 100 and are optional. `id` is optional. Write `\|` for a literal pipe inside a cell. |
| `![figure-id](Caption sentence that says what the figure shows.)` | A numbered figure from `figures/figure-id.svg`. On its own line. |
| `{fig:figure-id}` | Becomes "Figure 4". |
| `{tab:label}` | Becomes "Table 7". |
| `[[include:06-part2]]` | Pastes `outlines/06-part2.md` here. Parts have no front matter. |
| `[[pagebreak]]` | A page break. |
| `[[register]]` | The register table of all documents from `data/documents.json`. |
| `[[generated:name]]` | Pastes the generated outline `outlines/generated/name.md`, for example the data dictionary or the test catalogue. |
| `` ``` `` fenced block | A listing kept line by line, single spaced. Use it for JSON shapes, commands and file trees only. |

A table row is one line. Keep cells short; move long explanations into a list under the table. A table of more than about 60 rows is fine, the header row repeats on every page.

## 4. Figures

One SVG per figure in `figures/`, named `<doc id>-<short-name>.svg`, for example `06-c4-context.svg`. A figure belongs to the document that owns it, and other documents may reuse it by its id. Render with `python docs/ssdlc/source/render.py 06-c4-context` and look at `docs/ssdlc/figures/06-c4-context.png` before you finish.

- The root element is `<svg xmlns="http://www.w3.org/2000/svg" width="1300" height="H" viewBox="0 0 1300 H">` with H at most 1500. 1300 units print as 6.5 inches.
- Text: `font-family="Arial"`, at least 22 units for labels and 26 for box titles, so it prints at 8 pt or more. Keep text inside its box. No text smaller than 22.
- Lines black or dark grey (`#222222`, `#555555`), 2 units or more. Fills white, `#f2f2f2` or `#d9d9d9`. One accent may be NDDU green `#1b5e20`, never as the only way to tell things apart, because people will print these in black and white. Dashed lines for trust boundaries and optional paths.
- Every arrow carries a label that says what moves along it. Use an arrowhead marker defined in `<defs>`.
- One claim per figure. Draw the real mechanism from the docs or the code, not a generic picture. Reuse the claims of the Mermaid diagrams in the numbered docs where they exist.
- No em dash or en dash in any label. No personal data.

## 5. Format the build applies (do not fight it)

US Letter, 1 inch margins, the template header with the JPG logo on every page, a centred page number in the footer, Arial 12 pt for every run, headings set apart by bold, numbering and capitals rather than size. Body paragraphs are double spaced. Table cells, captions, notes and listings are single spaced.
