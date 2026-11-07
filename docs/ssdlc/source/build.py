from __future__ import annotations

import argparse
import json
import re
import subprocess
import sys
import zipfile
from dataclasses import dataclass, field
from datetime import datetime, timedelta, timezone
from pathlib import Path
from xml.sax.saxutils import escape

import outline as ol
import wordml as wm

SOURCE_DIR = Path(__file__).resolve().parent
SSDLC_DIR = SOURCE_DIR.parent
REPO_DIR = SSDLC_DIR.parent.parent
TEMPLATE = REPO_DIR / "docs" / "format" / "document-format.docx"
ORGANISATION = "Junior Programmers Group"
VERSION = "1.0"
STATUS = "Draft for review"
PRODUCT_VERSION = "0.10, not yet approved by SSG, COA or TVP"
DEFAULT_APPROVERS = ["Project Lead, JPG", "SSG President", "COA Chair", "TVP Editor-in-Chief"]
REGENERATED_PARTS = {
    "word/document.xml",
    "word/styles.xml",
    "word/footer1.xml",
    "word/_rels/document.xml.rels",
    "[Content_Types].xml",
    "docProps/core.xml",
    "word/theme/theme1.xml",
    "word/header1.xml",
}
LEAD_IN_LIMIT = 160
NOTE_INDENT = '<w:ind w:left="120" w:right="120"/>'
MANILA = timezone(timedelta(hours=8))
RELATIONSHIP_NS = "http://schemas.openxmlformats.org/officeDocument/2006/relationships"
NUMBERING_TYPE = "application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"
CAPTION_STYLE = (
    '<w:style w:type="paragraph" w:styleId="Caption"><w:name w:val="caption"/><w:basedOn w:val="Normal"/>'
    '<w:next w:val="Normal"/><w:uiPriority w:val="35"/><w:unhideWhenUsed/><w:qFormat/></w:style>'
)


class BuildError(Exception):
    pass


@dataclass(frozen=True)
class DocumentInfo:
    doc_id: str
    file: str
    title: str
    phase: str
    audience: str
    owner: str


@dataclass(frozen=True)
class Reference:
    key: str
    title: str
    publisher: str
    year: str
    url: str
    accessed: str


@dataclass(frozen=True)
class Layout:
    header_distance: int
    footer_distance: int
    first_line_indent: int
    body_after: int
    figure_and_table_lists: bool
    full_control_page: bool
    page_anchored_logo: bool
    chapter_page_breaks: bool
    contents_levels: str


LAYOUTS = {
    "full": Layout(720, 720, 0, wm.BODY_AFTER, True, True, False, True, "1-3"),
    "compact": Layout(wm.TWIPS_PER_INCH, wm.TWIPS_PER_INCH, wm.TWIPS_PER_INCH // 2, 0, False, False, True, False, "1-2"),
}
LOGO_COLUMN_ANCHOR = '<wp:positionH relativeFrom="column"><wp:posOffset>-914398</wp:posOffset></wp:positionH>'
LOGO_PARAGRAPH_ANCHOR = '<wp:positionV relativeFrom="paragraph"><wp:posOffset>-457197</wp:posOffset></wp:positionV>'
LOGO_PAGE_ANCHOR_H = '<wp:positionH relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionH>'
LOGO_PAGE_ANCHOR_V = '<wp:positionV relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionV>'


@dataclass(frozen=True)
class BuildContext:
    documents: dict[str, DocumentInfo]
    references: dict[str, Reference]
    figures_svg_dir: Path
    figures_png_dir: Path
    outlines_dir: Path
    output_dir: Path
    commit: str
    build_date: datetime
    layout: Layout


@dataclass
class Counters:
    headings: list[int] = field(default_factory=lambda: [0, 0, 0])
    numbered_lists: int = 0
    lead_ins: set[str] = field(default_factory=set)
    chapter_page_breaks: bool = True


def load_documents(path: Path) -> dict[str, DocumentInfo]:
    rows = json.loads(path.read_text(encoding="utf-8"))
    return {
        row["id"]: DocumentInfo(row["id"], row["file"], row["title"], row["phase"], row["audience"], row["owner"])
        for row in rows
    }


def load_references(path: Path) -> dict[str, Reference]:
    if not path.exists():
        return {}
    rows = json.loads(path.read_text(encoding="utf-8"))
    references: dict[str, Reference] = {}
    for row in rows:
        reference = Reference(row["key"], row["title"], row["publisher"], row["year"], row["url"], row["accessed"])
        ol.check_text(" ".join([reference.title, reference.publisher, reference.year]), f"reference {reference.key}")
        references[reference.key] = reference
    return references


def current_commit() -> str:
    result = subprocess.run(["git", "rev-parse", "--short", "HEAD"], cwd=REPO_DIR, capture_output=True, text=True)
    if result.returncode != 0:
        raise BuildError("cannot read the git commit")
    return result.stdout.strip()


def long_date(moment: datetime) -> str:
    return f"{moment.day} {moment.strftime('%B %Y')}"


def number_figures_and_tables(blocks: list[ol.Block], front_tables: int) -> wm.References:
    figures: dict[str, int] = {}
    tables: dict[str, int] = {}
    table_number = front_tables
    for block in blocks:
        if isinstance(block, ol.Figure):
            if block.figure_id in figures:
                raise BuildError(f"figure {block.figure_id} is placed twice")
            figures[block.figure_id] = len(figures) + 1
        if isinstance(block, ol.Table):
            table_number += 1
            if block.label:
                tables[block.label] = table_number
    return wm.References(figures, tables)


def heading_xml(block: ol.Heading, counters: Counters, refs: wm.References) -> str:
    if block.level == 4:
        return wm.paragraph(wm.inline_runs(block.text, refs, bold=True), keep_next=True, before=120, after=0)
    index = block.level - 1
    counters.headings[index] += 1
    for deeper in range(index + 1, 3):
        counters.headings[deeper] = 0
    if index > 0 and counters.headings[0] == 0:
        raise BuildError(f"heading '{block.text}' appears before the first level 1 heading")
    number = ".".join(str(value) for value in counters.headings[: index + 1])
    label = number + "." if index == 0 else number
    runs = wm.run(label + "  ") + heading_runs(block.text, refs, index)
    return wm.paragraph(
        runs,
        style=f"Heading{block.level}",
        keep_next=True,
        page_break_before=index == 0 and counters.chapter_page_breaks,
        before=240 if index or counters.chapter_page_breaks else 480,
        after=120,
    )


def heading_runs(text: str, refs: wm.References, index: int) -> str:
    if index == 0:
        return wm.run(text.replace("`", "").replace("*", ""))
    return wm.inline_runs(text, refs)


def register_rows(context: BuildContext) -> tuple[tuple[str, ...], ...]:
    return tuple(
        (info.doc_id, f"{info.title} (`{info.file}.docx`)", info.phase, info.audience, VERSION, STATUS)
        for info in context.documents.values()
    )


def block_xml(block: ol.Block, counters: Counters, refs: wm.References, context: BuildContext, media: wm.Media) -> str:
    if isinstance(block, ol.Heading):
        return heading_xml(block, counters, refs)
    if isinstance(block, ol.Paragraph):
        indent = f'<w:ind w:firstLine="{context.layout.first_line_indent}"/>' if context.layout.first_line_indent else ""
        return wm.paragraph(
            wm.inline_runs(block.text, refs),
            keep_next=block.text in counters.lead_ins,
            after=context.layout.body_after,
            indent=indent,
        )
    if isinstance(block, ol.BulletList):
        return "".join(wm.list_paragraph(item.text, wm.BULLET_NUM_ID, item.depth, refs) for item in block.items)
    if isinstance(block, ol.NumberedList):
        counters.numbered_lists += 1
        num_id = wm.FIRST_NUMBERED_NUM_ID + counters.numbered_lists - 1
        return "".join(
            wm.list_paragraph(item.text, wm.BULLET_NUM_ID if item.bullet else num_id, item.depth, refs)
            for item in block.items
        )
    if isinstance(block, ol.Note):
        return note_xml(block.text, refs)
    if isinstance(block, ol.Listing):
        return listing_xml(block.lines)
    if isinstance(block, ol.Table):
        return wm.caption("Table", block.caption, refs, keep_next=True) + wm.table(block.header, block.rows, block.widths, refs)
    if isinstance(block, ol.Figure):
        return figure_xml(block, refs, media)
    if isinstance(block, ol.PageBreak):
        return wm.page_break()
    if isinstance(block, ol.Register):
        header = ("No.", "Document", "SSDLC phase", "Main readers", "Version", "Status")
        table = ol.Table("The SEMS SSDLC document set", "", (6, 34, 17, 23, 8, 12), header, register_rows(context))
        return block_xml(table, counters, refs, context, media)
    raise BuildError(f"unknown block type {type(block).__name__}")


def note_xml(text: str, refs: wm.References) -> str:
    border = f'w:val="single" w:sz="6" w:space="4" w:color="{wm.BORDER_COLOR}"'
    extra = (
        f"<w:pBdr><w:top {border}/><w:left {border}/><w:bottom {border}/><w:right {border}/></w:pBdr>"
        f'<w:shd w:val="clear" w:color="auto" w:fill="{wm.LIGHT_FILL}"/>'
    )
    return wm.paragraph(
        wm.inline_runs(text, refs), line=wm.SINGLE_LINE, before=120, after=240, extra=extra, indent=NOTE_INDENT
    )


def listing_xml(lines: tuple[str, ...]) -> str:
    extra = f'<w:keepNext/><w:keepLines/><w:shd w:val="clear" w:color="auto" w:fill="{wm.LIGHT_FILL}"/>'
    indent = '<w:ind w:left="240"/>'
    body = "".join(
        wm.paragraph(wm.run(line), line=wm.SINGLE_LINE, after=0, extra=extra, indent=indent) for line in lines or ("",)
    )
    return body + wm.paragraph("", line=wm.SINGLE_LINE, after=120)


def figure_xml(block: ol.Figure, refs: wm.References, media: wm.Media) -> str:
    relation_id, picture_number = media.add(block.figure_id)
    cx, cy = wm.figure_extent(media.images[-1][2])
    image = wm.drawing(relation_id, picture_number, block.figure_id, cx, cy)
    holder = wm.paragraph(image, line=wm.SINGLE_LINE, before=240, after=0, align="center", keep_next=True)
    return holder + wm.caption("Figure", block.caption, refs, keep_next=False)


def cover_xml(info: DocumentInfo, context: BuildContext) -> str:
    spacer = "".join(wm.paragraph("", after=0) for _ in range(5))
    lines = [
        wm.paragraph(wm.run("Scoring and Event Monitoring System (SEMS)", bold=True, caps=True), align="center", after=0),
        wm.paragraph(wm.run(info.title, bold=True, caps=True), align="center", after=0),
        wm.paragraph(wm.run("NDDU Intramurals 2026"), align="center", after=0),
        wm.paragraph("", after=0),
        wm.paragraph(wm.run(f"Document SEMS-SSDLC-{info.doc_id}, version {VERSION}, {STATUS.lower()}"), align="center", after=0),
        wm.paragraph(wm.run(long_date(context.build_date)), align="center", after=0),
        wm.paragraph("", after=0),
        wm.paragraph(wm.run(f"Prepared by the {ORGANISATION} (JPG)"), align="center", after=0),
        wm.paragraph(
            wm.run(
                "Prepared for the Supreme Student Government (SSG), the Commission on Audit (COA) and "
                "The Voice Publication (TVP), Notre Dame of Dadiangas University"
            ),
            align="center",
            after=0,
        ),
    ]
    return spacer + "".join(lines) + wm.page_break()


def plain_heading(text: str) -> str:
    return wm.paragraph(wm.run(text, bold=True, caps=True), keep_next=True, after=120)


def control_tables(info: DocumentInfo, parsed: ol.Outline, context: BuildContext) -> list[ol.Table]:
    approvers = parsed.approvers or DEFAULT_APPROVERS
    sources = "; ".join(f"`{source}`" for source in parsed.sources) or "None listed"
    details = (
        ("Document", f"SEMS-SSDLC-{info.doc_id} {info.title}"),
        ("Version and status", f"{VERSION}, {STATUS}"),
        ("Date", long_date(context.build_date)),
        ("Owner", info.owner),
        ("Main readers", info.audience),
        ("SSDLC phase", info.phase),
        ("Product version", PRODUCT_VERSION),
        ("About this document", parsed.purpose),
        ("Built from", f"Repository commit `{context.commit}` on branch `story/SEMS-20-create-system-design-documents`"),
        ("Source files", sources),
        ("Owner of the facts", "The Markdown files in `docs/` own every fact. When one of them changes, this document is rebuilt from `docs/ssdlc/source`."),
    )
    history = ((VERSION, long_date(context.build_date), "First issue for review (SEMS-20)", "Junior Programmers Group"),)
    approvals = tuple((role, "", "", "") for role in approvers)
    if not context.layout.full_control_page:
        short = (
            ("Document", info.title),
            ("Version", f"{VERSION}, {STATUS.lower()}, {long_date(context.build_date)}"),
            ("Owner", info.owner),
            ("Readers", info.audience),
            ("Purpose", parsed.purpose),
        )
        return [
            ol.Table("Document details", "", (24, 76), ("Item", "Detail"), short),
            ol.Table("Approvals", "", (34, 26, 22, 18), ("Role", "Name", "Signature", "Date"), approvals),
        ]
    return [
        ol.Table("Document details", "", (28, 72), ("Item", "Detail"), details),
        ol.Table("Version history", "", (12, 22, 40, 26), ("Version", "Date", "Change", "Author"), history),
        ol.Table("Approvals", "", (34, 26, 22, 18), ("Role", "Name", "Signature", "Date"), approvals),
    ]


def lead_ins(blocks: list[ol.Block]) -> set[str]:
    return {
        block.text
        for block, following in zip(blocks, blocks[1:])
        if isinstance(block, ol.Paragraph)
        and (
            (isinstance(following, (ol.Table, ol.Figure)) and len(block.text) < LEAD_IN_LIMIT)
            or (isinstance(following, (ol.BulletList, ol.NumberedList)) and block.text.endswith(":"))
        )
    }


def cite_references(blocks: list[ol.Block], keys: list[str]) -> list[ol.Block]:
    patterns = [(re.compile(r"(?<![\w-])" + re.escape(key) + r"(?![\w-])"), f"[{index}]") for index, key in enumerate(keys, start=1)]

    def cite(text: str) -> str:
        for pattern, label in patterns:
            text = pattern.sub(label, text)
        return text

    result: list[ol.Block] = []
    for block in blocks:
        if isinstance(block, ol.Paragraph):
            result.append(ol.Paragraph(cite(block.text)))
            continue
        if isinstance(block, ol.Table):
            rows = tuple(tuple(cite(cell) for cell in row) for row in block.rows)
            result.append(ol.Table(block.caption, block.label, block.widths, block.header, rows))
            continue
        result.append(block)
    return result


def front_xml(tables: list[ol.Table], refs: wm.References, has_figures: bool, layout: Layout) -> str:
    parts = [
        plain_heading("Document control"),
        wm.paragraph(
            wm.run(
                "Approval means the reader has checked the content against what they know of SEMS. "
                "A blank line in the approvals table means the approval has not happened yet."
            ),
            line=wm.SINGLE_LINE,
        ),
    ]
    for table in tables:
        parts.append(wm.caption("Table", table.caption, refs, keep_next=True))
        parts.append(wm.table(table.header, table.rows, table.widths, refs))
    parts.append(wm.page_break())
    lists = [("Contents", f'TOC \\o "{layout.contents_levels}" \\h \\z \\u')]
    if has_figures and layout.figure_and_table_lists:
        lists.append(("List of figures", 'TOC \\h \\z \\c "Figure"'))
    if layout.figure_and_table_lists:
        lists.append(("List of tables", 'TOC \\h \\z \\c "Table"'))
    for title, instruction in lists:
        parts.append(plain_heading(title))
        parts.append(wm.paragraph(wm.field_runs(instruction, "Open in Word and update fields to fill this list."), line=wm.SINGLE_LINE))
        parts.append(wm.page_break())
    return "".join(parts)


def references_blocks(parsed: ol.Outline, context: BuildContext) -> list[ol.Block]:
    blocks: list[ol.Block] = [ol.Heading(1, "References")]
    if parsed.references:
        missing = [key for key in parsed.references if key not in context.references]
        if missing:
            raise BuildError(f"unknown reference keys: {', '.join(missing)}")
        rows = tuple(
            (
                f"[{index}]",
                f"{ref.title}. {ref.publisher}, {ref.year.rstrip('.')}. {ref.url} (accessed {ref.accessed}).",
            )
            for index, ref in enumerate((context.references[key] for key in parsed.references), start=1)
        )
        blocks.append(ol.Paragraph("These are the standards and guidance this document follows or draws on."))
        blocks.append(ol.Table("Standards and guidance", "", (8, 92), ("Ref.", "Source"), rows))
    source_rows = tuple((f"`{source}`",) for source in parsed.sources)
    if source_rows:
        blocks.append(ol.Paragraph("These are the repository files the content was taken from. They stay the owners of every fact."))
        blocks.append(ol.Table("Project sources", "", (100,), ("Repository file",), source_rows))
    return blocks


def styles_part(template_styles: str) -> str:
    styles = re.sub(r"<w:rFonts [^>]*/>", f'<w:rFonts w:ascii="{wm.FONT}" w:eastAsia="{wm.FONT}" w:hAnsi="{wm.FONT}" w:cs="{wm.FONT}"/>', template_styles)
    styles = re.sub(r'<w:sz w:val="\d+"/>', f'<w:sz w:val="{wm.FONT_HALF_POINTS}"/>', styles)
    styles = re.sub(r'<w:szCs w:val="\d+"/>', f'<w:szCs w:val="{wm.FONT_HALF_POINTS}"/>', styles)
    styles = re.sub(
        r'(<w:style [^>]*w:styleId="(?:Heading\d|Title|Subtitle)"[^>]*>.*?</w:style>)',
        lambda match: re.sub(r"<w:color [^>]*/>", "", match.group(1)),
        styles,
        flags=re.S,
    )
    for level in (1, 2, 3):
        emphasis = "<w:b/><w:bCs/><w:caps/>" if level == 1 else "<w:b/><w:bCs/>"
        styles = re.sub(
            rf'(<w:style [^>]*w:styleId="Heading{level}"[^>]*>.*?<w:rPr>)',
            lambda match: match.group(1) + emphasis,
            styles,
            count=1,
            flags=re.S,
        )
    if 'w:styleId="Caption"' not in styles:
        styles = styles.replace("</w:styles>", CAPTION_STYLE + "</w:styles>")
    return styles


def theme_part(template_theme: str) -> str:
    return re.sub(
        r'(<a:(?:major|minor)Font><a:latin typeface=")[^"]*(")',
        lambda match: match.group(1) + wm.FONT + match.group(2),
        template_theme,
    )


def footer_part(template_footer: str) -> str:
    closing = "</w:pPr></w:p></w:ftr>"
    if closing not in template_footer:
        raise BuildError("the template footer changed shape, page numbers cannot be placed")
    return template_footer.replace(closing, "</w:pPr>" + wm.field_runs("PAGE", "1") + "</w:p></w:ftr>")


def relationships_part(template_rels: str, media: wm.Media) -> str:
    extra = f'<Relationship Id="rIdSemsNumbering" Type="{RELATIONSHIP_NS}/numbering" Target="numbering.xml"/>'
    extra += "".join(
        f'<Relationship Id="{relation_id}" Type="{RELATIONSHIP_NS}/image" Target="media/{name}"/>'
        for relation_id, name, _ in media.images
    )
    return template_rels.replace("</Relationships>", extra + "</Relationships>")


def content_types_part(template_types: str) -> str:
    override = f'<Override PartName="/word/numbering.xml" ContentType="{NUMBERING_TYPE}"/>'
    return template_types.replace("</Types>", override + "</Types>")


def core_part(info: DocumentInfo, moment: datetime) -> str:
    stamp = moment.astimezone(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    return (
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
        'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" '
        'xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
        f"<dc:title>{escape('SEMS ' + info.title)}</dc:title>"
        f"<dc:subject>{escape(info.title + ' for the Scoring and Event Monitoring System, NDDU Intramurals 2026')}</dc:subject>"
        f"<dc:creator>{ORGANISATION}</dc:creator><cp:lastModifiedBy>{ORGANISATION}</cp:lastModifiedBy>"
        f"<cp:revision>1</cp:revision><cp:version>{VERSION}</cp:version>"
        f'<dcterms:created xsi:type="dcterms:W3CDTF">{stamp}</dcterms:created>'
        f'<dcterms:modified xsi:type="dcterms:W3CDTF">{stamp}</dcterms:modified></cp:coreProperties>'
    )


def document_part(template_document: str, body: str, layout: Layout) -> str:
    match = re.search(r"<w:sectPr\b.*?</w:sectPr>", template_document, re.S)
    if match is None:
        raise BuildError("the template has no section properties")
    section = re.sub(r'w:header="\d+"', f'w:header="{layout.header_distance}"', match.group(0))
    section = re.sub(r'w:footer="\d+"', f'w:footer="{layout.footer_distance}"', section)
    head = template_document[: template_document.index("<w:body>") + len("<w:body>")]
    return head + body + section + "</w:body></w:document>"


def header_part(template_header: str, layout: Layout) -> str:
    if not layout.page_anchored_logo:
        return template_header
    if LOGO_COLUMN_ANCHOR not in template_header or LOGO_PARAGRAPH_ANCHOR not in template_header:
        raise BuildError("the template logo anchor changed shape, it cannot be moved to the page corner")
    return template_header.replace(LOGO_COLUMN_ANCHOR, LOGO_PAGE_ANCHOR_H).replace(LOGO_PARAGRAPH_ANCHOR, LOGO_PAGE_ANCHOR_V)


def check_figures_exist(blocks: list[ol.Block], context: BuildContext) -> None:
    missing = [
        block.figure_id
        for block in blocks
        if isinstance(block, ol.Figure)
        and not (context.figures_svg_dir / f"{block.figure_id}.svg").exists()
        and not (context.figures_png_dir / f"{block.figure_id}.png").exists()
    ]
    if missing:
        raise BuildError("missing figure (no svg source and no png): " + ", ".join(missing))


def assemble(doc_id: str, context: BuildContext) -> Path:
    info = context.documents.get(doc_id)
    if info is None:
        raise BuildError(f"document {doc_id} is not in documents.json")
    parsed = ol.load(doc_id, context.outlines_dir)
    blocks = cite_references(parsed.blocks, parsed.references) + references_blocks(parsed, context)
    check_figures_exist(blocks, context)
    front_tables = control_tables(info, parsed, context)
    refs = number_figures_and_tables(blocks, len(front_tables))
    media = wm.Media(context.figures_png_dir)
    counters = Counters(lead_ins=lead_ins(blocks), chapter_page_breaks=context.layout.chapter_page_breaks)
    body = cover_xml(info, context) + front_xml(front_tables, refs, bool(refs.figures), context.layout)
    body += "".join(block_xml(block, counters, refs, context, media) for block in blocks)
    output = context.output_dir / f"{info.file}.docx"
    write_package(output, body, info, media, counters, context)
    return output


def write_package(output: Path, body: str, info: DocumentInfo, media: wm.Media, counters: Counters, context: BuildContext) -> None:
    with zipfile.ZipFile(TEMPLATE) as template:
        parts = {name: template.read(name) for name in template.namelist()}
    generated = {
        "word/document.xml": document_part(parts["word/document.xml"].decode("utf-8"), body, context.layout),
        "word/header1.xml": header_part(parts["word/header1.xml"].decode("utf-8"), context.layout),
        "word/styles.xml": styles_part(parts["word/styles.xml"].decode("utf-8")),
        "word/footer1.xml": footer_part(parts["word/footer1.xml"].decode("utf-8")),
        "word/theme/theme1.xml": theme_part(parts["word/theme/theme1.xml"].decode("utf-8")),
        "word/_rels/document.xml.rels": relationships_part(parts["word/_rels/document.xml.rels"].decode("utf-8"), media),
        "[Content_Types].xml": content_types_part(parts["[Content_Types].xml"].decode("utf-8")),
        "docProps/core.xml": core_part(info, context.build_date),
        "word/numbering.xml": wm.numbering_part(counters.numbered_lists),
    }
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, "w", zipfile.ZIP_DEFLATED) as package:
        for name, data in parts.items():
            if name in REGENERATED_PARTS:
                continue
            package.writestr(name, data)
        for name, text in generated.items():
            package.writestr(name, text.encode("utf-8"))
        for _, name, path in media.images:
            package.writestr(f"word/media/{name}", path.read_bytes())


def lint(doc_id: str, context: BuildContext) -> None:
    parsed = ol.load(doc_id, context.outlines_dir)
    check_figures_exist(parsed.blocks, context)
    refs = number_figures_and_tables(parsed.blocks, 3)
    for block in parsed.blocks:
        validate_inline(block, refs)
    if context.references:
        missing = [key for key in parsed.references if key not in context.references]
        if missing:
            raise BuildError(f"unknown reference keys: {', '.join(missing)}")
    print(f"{doc_id}: outline is valid ({len(parsed.blocks)} blocks, {len(refs.figures)} figures)")


def validate_inline(block: ol.Block, refs: wm.References) -> None:
    texts: list[str] = []
    if isinstance(block, (ol.Paragraph, ol.Note, ol.Heading)):
        texts.append(block.text)
    if isinstance(block, (ol.BulletList, ol.NumberedList)):
        texts.extend(item.text for item in block.items)
    if isinstance(block, ol.Table):
        texts.extend(cell for row in block.rows for cell in row)
        texts.append(block.caption)
    if isinstance(block, ol.Figure):
        texts.append(block.caption)
    for text in texts:
        wm.inline_runs(text, refs)


def make_context(outlines_dir: Path, output_dir: Path, documents: Path, layout: Layout) -> BuildContext:
    return BuildContext(
        documents=load_documents(documents),
        references=load_references(SOURCE_DIR / "data" / "references.json"),
        figures_svg_dir=SOURCE_DIR / "figures",
        figures_png_dir=SSDLC_DIR / "figures",
        outlines_dir=outlines_dir,
        output_dir=output_dir,
        commit=current_commit(),
        build_date=datetime.now(MANILA),
        layout=layout,
    )


def main() -> int:
    parser = argparse.ArgumentParser(description="Build the SEMS SSDLC Word documents")
    parser.add_argument("docs", nargs="*")
    parser.add_argument("--lint", action="store_true")
    parser.add_argument("--outlines", type=Path, default=SOURCE_DIR / "outlines")
    parser.add_argument("--output", type=Path, default=SSDLC_DIR)
    parser.add_argument("--documents", type=Path, default=SOURCE_DIR / "data" / "documents.json")
    parser.add_argument("--layout", choices=sorted(LAYOUTS), default="full")
    args = parser.parse_args()
    context = make_context(args.outlines, args.output, args.documents, LAYOUTS[args.layout])
    doc_ids = args.docs or list(context.documents)
    for doc_id in doc_ids:
        if args.lint:
            lint(doc_id, context)
            continue
        print(assemble(doc_id, context))
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (BuildError, ol.OutlineError, wm.RenderError) as error:
        print(f"build failed: {error}", file=sys.stderr)
        sys.exit(1)
