from __future__ import annotations

import re
from dataclasses import dataclass, field
from pathlib import Path

FORBIDDEN_CHARACTERS = {"\u2013": "en dash", "\u2014": "em dash"}
BANNED_PHRASES = (
    "delve",
    "seamless",
    "robust",
    "leverage",
    "cutting-edge",
    "game-changer",
    "game changer",
    "in today's",
    "it is worth noting",
    "plays a crucial role",
    "a testament to",
    "navigate the complexities",
)
BANNED_OPENERS = ("Furthermore", "Moreover", "Additionally")
FRONT_KEYS = {"doc", "purpose", "sources", "references", "approvers"}
INCLUDE = re.compile(r"^\[\[include:([A-Za-z0-9_-]+)\]\]$")
GENERATED = re.compile(r"^\[\[generated:([A-Za-z0-9_-]+)\]\]$")
HEADING = re.compile(r"^(#{1,4}) (.+)$")
BULLET = re.compile(r"^( *)- (.+)$")
NUMBERED = re.compile(r"^( *)\d+\. (.+)$")
FIGURE = re.compile(r"^!\[([A-Za-z0-9_-]+)\]\((.+)\)$")
TABLE_CAPTION = re.compile(r"^Table: (.+?)(?: \{([^}]*)\})?$")
SEPARATOR_CELL = re.compile(r"^:?-{3,}:?$")
EMOJI = re.compile("[\U0001F300-\U0001FAFF☀-➿]")


class OutlineError(Exception):
    pass


@dataclass(frozen=True)
class Heading:
    level: int
    text: str


@dataclass(frozen=True)
class Paragraph:
    text: str


@dataclass(frozen=True)
class ListItem:
    text: str
    depth: int
    bullet: bool = True


@dataclass(frozen=True)
class BulletList:
    items: tuple[ListItem, ...]


@dataclass(frozen=True)
class NumberedList:
    items: tuple[ListItem, ...]


@dataclass(frozen=True)
class Note:
    text: str


@dataclass(frozen=True)
class Listing:
    lines: tuple[str, ...]


@dataclass(frozen=True)
class Table:
    caption: str
    label: str
    widths: tuple[int, ...]
    header: tuple[str, ...]
    rows: tuple[tuple[str, ...], ...]


@dataclass(frozen=True)
class Figure:
    figure_id: str
    caption: str


@dataclass(frozen=True)
class PageBreak:
    pass


@dataclass(frozen=True)
class Register:
    pass


Block = Heading | Paragraph | BulletList | NumberedList | Note | Listing | Table | Figure | PageBreak | Register


@dataclass
class Outline:
    doc: str
    purpose: str
    sources: list[str]
    references: list[str]
    approvers: list[str]
    blocks: list[Block] = field(default_factory=list)


def split_front_matter(text: str, name: str) -> tuple[dict[str, str], str]:
    if not text.startswith("---\n"):
        raise OutlineError(f"{name}: the main outline must start with front matter")
    end = text.find("\n---\n", 4)
    if end < 0:
        raise OutlineError(f"{name}: front matter is not closed")
    values: dict[str, str] = {}
    for line in text[4:end].splitlines():
        if not line.strip():
            continue
        key, sep, value = line.partition(":")
        if not sep or key.strip() not in FRONT_KEYS:
            raise OutlineError(f"{name}: unknown front matter line '{line}'")
        values[key.strip()] = value.strip()
    return values, text[end + 5 :]


def semicolon_list(value: str) -> list[str]:
    return [item.strip() for item in value.split(";") if item.strip()]


def expand(text: str, outlines_dir: Path, seen: tuple[str, ...]) -> list[str]:
    lines: list[str] = []
    for line in text.splitlines():
        stripped = line.strip()
        include = INCLUDE.match(stripped)
        generated = GENERATED.match(stripped)
        if include is None and generated is None:
            lines.append(line.rstrip())
            continue
        name = include.group(1) if include else "generated/" + generated.group(1)
        if name in seen:
            raise OutlineError(f"include loop through {name}")
        path = outlines_dir / f"{name}.md"
        if not path.exists():
            raise OutlineError(f"missing include {path}")
        part = path.read_text(encoding="utf-8")
        if part.startswith("---\n"):
            raise OutlineError(f"{path.name}: an included part has no front matter")
        lines.extend(expand(part, outlines_dir, seen + (name,)))
    return lines


def split_row(line: str) -> tuple[str, ...]:
    body = line.strip()
    if not (body.startswith("|") and body.endswith("|")):
        raise OutlineError(f"table row must start and end with a pipe: '{line[:80]}'")
    placeholder = "\u0000"
    cells = body[1:-1].replace("\\|", placeholder).split("|")
    return tuple(cell.strip().replace(placeholder, "|") for cell in cells)


def table_options(raw: str | None, name: str) -> tuple[str, tuple[int, ...]]:
    label = ""
    widths: tuple[int, ...] = ()
    for option in (raw or "").split():
        key, _, value = option.partition("=")
        if key == "id":
            label = value
            continue
        if key != "widths":
            raise OutlineError(f"{name}: unknown table option '{option}'")
        widths = tuple(int(part) for part in value.split(","))
        if sum(widths) != 100:
            raise OutlineError(f"{name}: table widths {value} do not add up to 100")
    return label, widths


class Parser:
    def __init__(self, lines: list[str], name: str) -> None:
        self.lines = lines
        self.name = name
        self.index = 0

    def peek(self) -> str:
        return self.lines[self.index] if self.index < len(self.lines) else ""

    def done(self) -> bool:
        return self.index >= len(self.lines)

    def take(self) -> str:
        line = self.lines[self.index]
        self.index += 1
        return line

    def where(self) -> str:
        return f"{self.name} line {self.index + 1}"

    def parse(self) -> list[Block]:
        blocks: list[Block] = []
        while not self.done():
            line = self.peek()
            if not line.strip():
                self.take()
                continue
            blocks.append(self.block(line))
        return blocks

    def block(self, line: str) -> Block:
        stripped = line.strip()
        if stripped == "[[pagebreak]]":
            self.take()
            return PageBreak()
        if stripped == "[[register]]":
            self.take()
            return Register()
        if stripped.startswith("[["):
            raise OutlineError(f"{self.where()}: unknown directive '{stripped}'")
        if stripped.startswith("```"):
            return self.listing()
        heading = HEADING.match(line)
        if heading:
            self.take()
            return Heading(len(heading.group(1)), heading.group(2).strip())
        figure = FIGURE.match(stripped)
        if figure:
            self.take()
            return Figure(figure.group(1), figure.group(2).strip())
        if TABLE_CAPTION.match(stripped):
            return self.table()
        if stripped.startswith("|"):
            raise OutlineError(f"{self.where()}: a table needs a 'Table: caption' line right above it")
        if stripped.startswith("> "):
            return self.note()
        if BULLET.match(line):
            return BulletList(self.items(BULLET))
        if NUMBERED.match(line):
            return NumberedList(self.items(NUMBERED))
        return self.paragraph()

    def listing(self) -> Listing:
        self.take()
        lines: list[str] = []
        while not self.done() and not self.peek().strip().startswith("```"):
            lines.append(self.take())
        if self.done():
            raise OutlineError(f"{self.where()}: listing is not closed")
        self.take()
        return Listing(tuple(lines))

    def table(self) -> Table:
        caption_match = TABLE_CAPTION.match(self.take().strip())
        assert caption_match is not None
        label, widths = table_options(caption_match.group(2), self.where())
        if not self.peek().strip().startswith("|"):
            raise OutlineError(f"{self.where()}: table caption without a table under it")
        header = split_row(self.take())
        separator = split_row(self.take()) if not self.done() else ()
        if not separator or not all(SEPARATOR_CELL.match(cell) for cell in separator):
            raise OutlineError(f"{self.where()}: second table line must be the |---| separator")
        rows: list[tuple[str, ...]] = []
        while not self.done() and self.peek().strip().startswith("|"):
            row = split_row(self.take())
            if len(row) != len(header):
                raise OutlineError(f"{self.where()}: row has {len(row)} cells, header has {len(header)}")
            rows.append(row)
        if widths and len(widths) != len(header):
            raise OutlineError(f"{self.where()}: {len(widths)} widths for {len(header)} columns")
        return Table(caption_match.group(1).strip(), label, widths, header, tuple(rows))

    def note(self) -> Note:
        parts: list[str] = []
        while not self.done() and self.peek().strip().startswith(">"):
            parts.append(self.take().strip().lstrip(">").strip())
        return Note(" ".join(part for part in parts if part))

    def items(self, pattern: re.Pattern[str]) -> tuple[ListItem, ...]:
        items: list[ListItem] = []
        while not self.done():
            line = self.peek()
            match = pattern.match(line)
            nested = BULLET.match(line) or NUMBERED.match(line)
            if match is None and not (items and nested and nested.group(1)):
                break
            found = match or nested
            assert found is not None
            self.take()
            depth = min(len(found.group(1)) // 2, 1)
            items.append(ListItem(found.group(2).strip(), depth, bool(BULLET.match(line))))
        return tuple(items)

    def paragraph(self) -> Paragraph:
        parts: list[str] = []
        while not self.done():
            line = self.peek()
            if not line.strip() or self.starts_block(line):
                break
            parts.append(self.take().strip())
        return Paragraph(" ".join(parts))

    def starts_block(self, line: str) -> bool:
        stripped = line.strip()
        return bool(
            HEADING.match(line)
            or BULLET.match(line)
            or NUMBERED.match(line)
            or FIGURE.match(stripped)
            or TABLE_CAPTION.match(stripped)
            or stripped.startswith(("|", "> ", "```", "[["))
        )


def check_text(text: str, where: str) -> None:
    for char, label in FORBIDDEN_CHARACTERS.items():
        if char in text:
            raise OutlineError(f"{where}: contains an {label}")
    lowered = text.lower()
    for phrase in BANNED_PHRASES:
        if re.search(r"\b" + re.escape(phrase) + r"\b", lowered):
            raise OutlineError(f"{where}: uses the banned phrase '{phrase}'")
    if EMOJI.search(text):
        raise OutlineError(f"{where}: contains an emoji")


def check_openers(blocks: list[Block], name: str) -> None:
    for block in blocks:
        if isinstance(block, Paragraph) and block.text.startswith(BANNED_OPENERS):
            raise OutlineError(f"{name}: paragraph opens with '{block.text.split()[0]}'")


def check_trackbase(text: str, name: str) -> None:
    for number, line in enumerate(text.splitlines(), start=1):
        if "trackbase" in line.lower() and not re.search(r"rename|renamed|D47|formerly|former name", line, re.I):
            raise OutlineError(f"{name} line {number}: 'TrackBase' outside the rename explanation")


def load(doc: str, outlines_dir: Path) -> Outline:
    path = outlines_dir / f"{doc}.md"
    if not path.exists():
        raise OutlineError(f"missing outline {path}")
    front, body = split_front_matter(path.read_text(encoding="utf-8"), path.name)
    if front.get("doc") != doc:
        raise OutlineError(f"{path.name}: front matter doc '{front.get('doc')}' does not match")
    if not front.get("purpose"):
        raise OutlineError(f"{path.name}: purpose is required")
    lines = expand(body, outlines_dir, (doc,))
    full_text = "\n".join(lines)
    check_text(full_text + front.get("purpose", ""), path.name)
    check_trackbase(full_text, path.name)
    blocks = Parser(lines, path.name).parse()
    check_openers(blocks, path.name)
    return Outline(
        doc=doc,
        purpose=front["purpose"],
        sources=semicolon_list(front.get("sources", "")),
        references=semicolon_list(front.get("references", "")),
        approvers=semicolon_list(front.get("approvers", "")),
        blocks=blocks,
    )
