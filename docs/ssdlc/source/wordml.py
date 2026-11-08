from __future__ import annotations

import re
import struct
from dataclasses import dataclass, field
from pathlib import Path
from xml.sax.saxutils import escape

TWIPS_PER_INCH = 1440
EMU_PER_INCH = 914400
TEXT_WIDTH_TWIPS = 9360
MAX_FIGURE_WIDTH_INCHES = 6.5
MAX_FIGURE_HEIGHT_INCHES = 6.2
FONT = "Arial"
FONT_HALF_POINTS = 24
DOUBLE_LINE = 480
SINGLE_LINE = 240
BODY_AFTER = 120
LIST_INDENT = 720
LIST_HANGING = 360
CELL_MARGIN = 80
LIGHT_FILL = "F2F2F2"
HEADER_FILL = "D9D9D9"
BORDER_COLOR = "808080"
BORDER_EIGHTHS = 8
BULLET_NUM_ID = 1
FIRST_NUMBERED_NUM_ID = 100
INLINE = re.compile(r"(\*\*(?:[^*]|\*(?!\*))+\*\*|`[^`]+`|\*[^*\s][^*]*\*|\{fig:[A-Za-z0-9_-]+\}|\{tab:[A-Za-z0-9_-]+\})")


class RenderError(Exception):
    pass


def text_element(text: str) -> str:
    return f'<w:t xml:space="preserve">{escape(text)}</w:t>'


def run_properties(bold: bool = False, italic: bool = False, caps: bool = False, shade: bool = False) -> str:
    parts = [f'<w:rFonts w:ascii="{FONT}" w:hAnsi="{FONT}" w:eastAsia="{FONT}" w:cs="{FONT}"/>']
    if bold:
        parts.append("<w:b/><w:bCs/>")
    if italic:
        parts.append("<w:i/><w:iCs/>")
    if caps:
        parts.append("<w:caps/>")
    parts.append(f'<w:sz w:val="{FONT_HALF_POINTS}"/><w:szCs w:val="{FONT_HALF_POINTS}"/>')
    if shade:
        parts.append(f'<w:shd w:val="clear" w:color="auto" w:fill="{LIGHT_FILL}"/>')
    return "<w:rPr>" + "".join(parts) + "</w:rPr>"


def run(text: str, bold: bool = False, italic: bool = False, caps: bool = False, shade: bool = False) -> str:
    return "<w:r>" + run_properties(bold, italic, caps, shade) + text_element(text) + "</w:r>"


def paragraph_properties(
    line: int = DOUBLE_LINE,
    after: int = BODY_AFTER,
    before: int = 0,
    style: str = "",
    align: str = "",
    keep_next: bool = False,
    page_break_before: bool = False,
    extra: str = "",
    indent: str = "",
) -> str:
    parts: list[str] = []
    if style:
        parts.append(f'<w:pStyle w:val="{style}"/>')
    if keep_next:
        parts.append("<w:keepNext/>")
    if page_break_before:
        parts.append("<w:pageBreakBefore/>")
    parts.append(extra)
    parts.append(f'<w:spacing w:before="{before}" w:after="{after}" w:line="{line}" w:lineRule="auto"/>')
    parts.append(indent)
    if align:
        parts.append(f'<w:jc w:val="{align}"/>')
    parts.append(run_properties())
    return "<w:pPr>" + "".join(parts) + "</w:pPr>"


def paragraph(runs: str, **properties: object) -> str:
    return "<w:p>" + paragraph_properties(**properties) + runs + "</w:p>"


def field_runs(instruction: str, placeholder: str) -> str:
    rpr = run_properties()
    return (
        f'<w:r>{rpr}<w:fldChar w:fldCharType="begin" w:dirty="true"/></w:r>'
        f'<w:r>{rpr}<w:instrText xml:space="preserve"> {escape(instruction)} </w:instrText></w:r>'
        f'<w:r>{rpr}<w:fldChar w:fldCharType="separate"/></w:r>'
        f"<w:r>{rpr}{text_element(placeholder)}</w:r>"
        f'<w:r>{rpr}<w:fldChar w:fldCharType="end"/></w:r>'
    )


def page_break() -> str:
    return "<w:p>" + paragraph_properties(line=SINGLE_LINE, after=0) + '<w:r><w:br w:type="page"/></w:r></w:p>'


def png_size(path: Path) -> tuple[int, int]:
    data = path.read_bytes()[:24]
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        raise RenderError(f"{path.name} is not a PNG")
    width, height = struct.unpack(">II", data[16:24])
    return width, height


@dataclass
class Media:
    figures_dir: Path
    images: list[tuple[str, str, Path]] = field(default_factory=list)

    def add(self, figure_id: str) -> tuple[str, int]:
        path = self.figures_dir / f"{figure_id}.png"
        if not path.exists():
            raise RenderError(f"missing rendered figure {path}")
        relation_id = f"rIdSems{len(self.images) + 1}"
        self.images.append((relation_id, f"sems-{figure_id}.png", path))
        return relation_id, len(self.images)


def figure_extent(path: Path) -> tuple[int, int]:
    width, height = png_size(path)
    scale = min(MAX_FIGURE_WIDTH_INCHES / width, MAX_FIGURE_HEIGHT_INCHES / height)
    return int(width * scale * EMU_PER_INCH), int(height * scale * EMU_PER_INCH)


def drawing(relation_id: str, picture_number: int, name: str, cx: int, cy: int) -> str:
    return (
        f'<w:r>{run_properties()}<w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
        f'<wp:extent cx="{cx}" cy="{cy}"/><wp:effectExtent l="0" t="0" r="0" b="0"/>'
        f'<wp:docPr id="{1000 + picture_number}" name="{escape(name)}"/>'
        '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
        '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
        '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        f'<pic:nvPicPr><pic:cNvPr id="{picture_number}" name="{escape(name)}"/><pic:cNvPicPr/></pic:nvPicPr>'
        f'<pic:blipFill><a:blip r:embed="{relation_id}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        f'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="{cx}" cy="{cy}"/></a:xfrm>'
        '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
        "</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>"
    )


@dataclass(frozen=True)
class References:
    figures: dict[str, int]
    tables: dict[str, int]


def inline_runs(text: str, refs: References, bold: bool = False) -> str:
    output: list[str] = []
    for token in INLINE.split(text):
        if not token:
            continue
        output.append(inline_token(token, refs, bold))
    return "".join(output)


def inline_token(token: str, refs: References, bold: bool) -> str:
    if token.startswith("`") and token.endswith("`") and len(token) > 2:
        return run(token[1:-1], bold=bold, shade=True)
    if token.startswith("**") and token.endswith("**") and len(token) > 4:
        return inline_runs(token[2:-2], refs, bold=True)
    if token.startswith("{fig:"):
        return run(f"Figure {resolve(refs.figures, token[5:-1], 'figure')}", bold=bold)
    if token.startswith("{tab:"):
        return run(f"Table {resolve(refs.tables, token[5:-1], 'table')}", bold=bold)
    if token.startswith("*") and token.endswith("*") and len(token) > 2:
        return run(token[1:-1], bold=bold, italic=True)
    return run(token.replace("\\*", "*"), bold=bold)


def resolve(numbers: dict[str, int], key: str, kind: str) -> int:
    if key not in numbers:
        raise RenderError(f"reference to unknown {kind} '{key}'")
    return numbers[key]


def caption(kind: str, text: str, refs: References, keep_next: bool) -> str:
    rpr = run_properties(bold=True)
    label = (
        f"<w:r>{rpr}{text_element(kind + ' ')}</w:r>"
        f'<w:fldSimple w:instr=" SEQ {kind} \\* ARABIC "><w:r>{rpr}{text_element("0")}</w:r></w:fldSimple>'
        f"<w:r>{rpr}{text_element('. ')}</w:r>"
    )
    return paragraph(
        label + inline_runs(text, refs),
        line=SINGLE_LINE,
        after=240 if not keep_next else 120,
        before=120,
        style="Caption",
        keep_next=keep_next,
    )


BREAK_AFTER = re.compile(r"([/_.:\\])(?=\S)")
CAMEL = re.compile(r"(?<=[a-z0-9])(?=[A-Z])")
LONG_TOKEN = 10
ZERO_WIDTH_SPACE = "\u200b"
UPPER_TWIPS = 165
LOWER_TWIPS = 125
DIGIT_TWIPS = 135
NARROW_TWIPS = 75
BOLD_FACTOR = 1.08
SMALL_TABLE_ROWS = 6
SMALL_TABLE_CHARACTERS = 700
SPACER = '<w:p><w:pPr><w:spacing w:before="0" w:after="120" w:line="20" w:lineRule="exact"/></w:pPr></w:p>'
CELL_PADDING = 2 * CELL_MARGIN + 40
MIN_COLUMN_TWIPS = 700


def breakable(text: str) -> str:
    return " ".join(
        CAMEL.sub(ZERO_WIDTH_SPACE, BREAK_AFTER.sub("\\1" + ZERO_WIDTH_SPACE, word)) if len(word) > LONG_TOKEN else word
        for word in text.split(" ")
    )


def cell(text: str, width: int, refs: References, header: bool, keep: bool = False) -> str:
    shading = f'<w:shd w:val="clear" w:color="auto" w:fill="{HEADER_FILL}"/>' if header else ""
    content = paragraph(inline_runs(breakable(text), refs, bold=header), line=SINGLE_LINE, after=0, keep_next=keep)
    return f'<w:tc><w:tcPr><w:tcW w:w="{width}" w:type="dxa"/>{shading}</w:tcPr>{content}</w:tc>'


def visible(text: str) -> str:
    return re.sub(r"[`*]|\{(?:fig|tab):[^}]+\}", "", text)


def char_twips(char: str) -> int:
    if char.isupper():
        return UPPER_TWIPS
    if char.isdigit():
        return DIGIT_TWIPS
    if char.isalpha():
        return LOWER_TWIPS
    return NARROW_TWIPS


def word_twips(word: str) -> int:
    return sum(char_twips(char) for char in word[:LONG_TOKEN])


def longest_word(text: str) -> int:
    words = [word for word in visible(text).split() if word]
    return max((word_twips(word) for word in words), default=LOWER_TWIPS)


def column_needs(header: tuple[str, ...], rows: tuple[tuple[str, ...], ...]) -> tuple[list[int], list[float]]:
    minimum: list[int] = []
    desire: list[float] = []
    for index, title in enumerate(header):
        cells = [row[index] for row in rows] or [""]
        word = max([int(longest_word(title) * BOLD_FACTOR)] + [longest_word(value) for value in cells])
        minimum.append(max(MIN_COLUMN_TWIPS, word + CELL_PADDING))
        average = sum(len(visible(value)) for value in cells) / len(cells)
        desire.append(max(word / LOWER_TWIPS, min(average, 60.0)))
    return minimum, desire


def balance(widths: list[int], minimum: list[int]) -> list[int]:
    if sum(minimum) >= TEXT_WIDTH_TWIPS:
        scale = TEXT_WIDTH_TWIPS / sum(minimum)
        return [int(need * scale) for need in minimum]
    result = list(widths)
    for _ in range(len(result)):
        short = [index for index, width in enumerate(result) if width < minimum[index]]
        if not short:
            break
        deficit = sum(minimum[index] - result[index] for index in short)
        for index in short:
            result[index] = minimum[index]
        donors = [index for index, width in enumerate(result) if width > minimum[index]]
        slack = sum(result[index] - minimum[index] for index in donors)
        for index in donors:
            result[index] -= int(deficit * (result[index] - minimum[index]) / slack)
    return result


def column_widths(percentages: tuple[int, ...], header: tuple[str, ...], rows: tuple[tuple[str, ...], ...]) -> list[int]:
    minimum, desire = column_needs(header, rows)
    shares: list[float] = [float(share) for share in percentages] if percentages else desire
    total = sum(shares)
    widths = balance([int(TEXT_WIDTH_TWIPS * share / total) for share in shares], minimum)
    widths[-1] += TEXT_WIDTH_TWIPS - sum(widths)
    return widths


def table(header: tuple[str, ...], rows: tuple[tuple[str, ...], ...], percentages: tuple[int, ...], refs: References) -> str:
    widths = column_widths(percentages, header, rows)
    border = f'w:val="single" w:sz="{BORDER_EIGHTHS}" w:space="0" w:color="{BORDER_COLOR}"'
    borders = "".join(f"<w:{side} {border}/>" for side in ("top", "left", "bottom", "right", "insideH", "insideV"))
    grid = "".join(f'<w:gridCol w:w="{width}"/>' for width in widths)
    properties = (
        f'<w:tblPr><w:tblW w:w="{TEXT_WIDTH_TWIPS}" w:type="dxa"/>'
        f'<w:tblBorders>{borders}</w:tblBorders><w:tblLayout w:type="fixed"/>'
        f'<w:tblCellMar><w:top w:w="40" w:type="dxa"/><w:left w:w="{CELL_MARGIN}" w:type="dxa"/>'
        f'<w:bottom w:w="40" w:type="dxa"/><w:right w:w="{CELL_MARGIN}" w:type="dxa"/></w:tblCellMar>'
        '<w:tblLook w:val="04A0" w:firstRow="1" w:lastRow="0" w:firstColumn="0" w:lastColumn="0" w:noHBand="0" w:noVBand="1"/></w:tblPr>'
    )
    head = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>' + "".join(
        cell(text, widths[index], refs, header=True, keep=True) for index, text in enumerate(header)
    ) + "</w:tr>"
    small = len(rows) <= SMALL_TABLE_ROWS and sum(len(cell_text) for row in rows for cell_text in row) <= SMALL_TABLE_CHARACTERS
    body = "".join(
        "<w:tr><w:trPr><w:cantSplit/></w:trPr>"
        + "".join(
            cell(text, widths[index], refs, header=False, keep=small and number < len(rows) - 1)
            for index, text in enumerate(row)
        )
        + "</w:tr>"
        for number, row in enumerate(rows)
    )
    return f"<w:tbl>{properties}<w:tblGrid>{grid}</w:tblGrid>{head}{body}</w:tbl>" + SPACER


def list_paragraph(text: str, num_id: int, depth: int, refs: References) -> str:
    numbering = f'<w:numPr><w:ilvl w:val="{depth}"/><w:numId w:val="{num_id}"/></w:numPr>'
    return paragraph(inline_runs(text, refs), after=0, extra=numbering)


def numbering_part(numbered_lists: int) -> str:
    bullet_levels = "".join(
        f'<w:lvl w:ilvl="{level}"><w:start w:val="1"/><w:numFmt w:val="bullet"/>'
        f'<w:lvlText w:val="{symbol}"/><w:lvlJc w:val="left"/>'
        f'<w:pPr><w:ind w:left="{LIST_INDENT * (level + 1)}" w:hanging="{LIST_HANGING}"/></w:pPr>'
        f"{run_properties()}</w:lvl>"
        for level, symbol in ((0, "•"), (1, "o"))
    )
    decimal_levels = "".join(
        f'<w:lvl w:ilvl="{level}"><w:start w:val="1"/><w:numFmt w:val="{fmt}"/>'
        f'<w:lvlText w:val="%{level + 1}."/><w:lvlJc w:val="left"/>'
        f'<w:pPr><w:ind w:left="{LIST_INDENT * (level + 1)}" w:hanging="{LIST_HANGING}"/></w:pPr>'
        f"{run_properties()}</w:lvl>"
        for level, fmt in ((0, "decimal"), (1, "lowerLetter"))
    )
    instances = "".join(
        f'<w:num w:numId="{FIRST_NUMBERED_NUM_ID + index}"><w:abstractNumId w:val="2"/>'
        f'<w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride></w:num>'
        for index in range(numbered_lists)
    )
    return (
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        '<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        f'<w:abstractNum w:abstractNumId="1"><w:multiLevelType w:val="hybridMultilevel"/>{bullet_levels}</w:abstractNum>'
        f'<w:abstractNum w:abstractNumId="2"><w:multiLevelType w:val="hybridMultilevel"/>{decimal_levels}</w:abstractNum>'
        f'<w:num w:numId="{BULLET_NUM_ID}"><w:abstractNumId w:val="1"/></w:num>{instances}</w:numbering>'
    )
