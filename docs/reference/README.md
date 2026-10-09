# Reference: historical input

Everything in this folder is **historical input**. It records what the team was told and what the first PRD draft was built from. It **does not override** the current docs. When a file here disagrees with a numbered file in `docs/`, the numbered file wins.

Entry point for the current docs: [docs/README.md](../README.md).

## Files

| File | What it is | Status |
|---|---|---|
| `trackbase-information.txt` | Raw project brief from the project lead: organizations, current workflow, problem, planned surfaces, the Gemini architecture sample, branding note | Historical. Superseded by [01-prd.md](../01-prd.md) and [04-architecture.md](../04-architecture.md) |
| `trackbase-uss-prd-prompt.md` | The prompt used to generate PRD v0.9: confirmed decisions D1 to D17, unknowns U1 to U12, interview protocol, reference event tables | Historical. Its decision numbering is the source numbering. See [26-decisions.md](../26-decisions.md) |
| `flora-2026.pdf` | SSG schedule, FLORA: University Week 2026, as of 2026-03-15 (4 pages) | Reference data. Transcription and data quality issues in [29-reference-data.md](../29-reference-data.md) |
| `sidhi-2026.pdf` | SSG schedule, SIDHI: University Intramurals 2025, as of 2025-10-16 (3 pages). The file name says 2026 because the academic year ends in 2026. The content is the 2025 intramurals | Reference data. Same note as above |
| `brand/` | Five organization logo images (NDDU, SSG, COA, TVP, JPG) | Source images, not web-ready. Usage permission is open item OI-51 |

## Rules

1. Do not edit these files. Corrections go into the numbered docs.
2. Do not link to these files as requirements. Link to the numbered doc that owns the topic.
3. Web-ready logo copies go to `public/images/logos/` only when a feature needs them.
