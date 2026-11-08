from __future__ import annotations

import argparse
import json
import re
import sys
from dataclasses import dataclass, field
from pathlib import Path
from xml.sax.saxutils import escape

SOURCE_DIR = Path(__file__).resolve().parent
SCHEMA_DIR = SOURCE_DIR / "data" / "schema"
ANNOTATIONS = SOURCE_DIR / "data" / "table-annotations.json"
DICTIONARY = SOURCE_DIR / "outlines" / "generated" / "data-dictionary.md"
FIGURES_DIR = SOURCE_DIR / "figures"
FEATURE_ORDER = (
    "Accounts", "Editions", "Directory", "Events", "Scoring", "Submissions", "Verification", "Judging",
    "Standings", "PublicRanking", "Notifications", "Audit", "Settings", "Framework",
)
CANVAS_WIDTH = 1300
MAX_HEIGHT = 1500
BOX_WIDTH = 290
ROW_HEIGHT = 30
TITLE_HEIGHT = 40
COLUMN_GAP = 33
BOX_GAP = 34
MARGIN = 20
MAX_KEY_ROWS = 9
LINK_WIDTH = 52
FONT = 'font-family="Arial"'
FORBIDDEN = ("\u2013", "\u2014")


class SchemaError(Exception):
    pass


@dataclass(frozen=True)
class Column:
    name: str
    type: str
    nullable: bool
    default: str | None
    generated: bool
    auto_increment: bool


@dataclass(frozen=True)
class ForeignKey:
    columns: tuple[str, ...]
    table: str
    target_columns: tuple[str, ...]
    on_delete: str


@dataclass(frozen=True)
class Index:
    name: str
    columns: tuple[str, ...]
    kind: str


@dataclass(frozen=True)
class TableSchema:
    name: str
    columns: tuple[Column, ...]
    indexes: tuple[Index, ...]
    foreign_keys: tuple[ForeignKey, ...]

    def primary(self) -> set[str]:
        return {column for index in self.indexes if index.kind == "primary" for column in index.columns}

    def unique(self) -> set[str]:
        return {index.columns[0] for index in self.indexes if index.kind == "unique" and len(index.columns) == 1}

    def foreign(self) -> dict[str, ForeignKey]:
        return {key.columns[0]: key for key in self.foreign_keys if len(key.columns) == 1}


def attribute_values(raw: object) -> list[str]:
    if isinstance(raw, dict):
        return [str(value) for value in raw.values()]
    if isinstance(raw, list):
        return [str(value) for value in raw]
    return []


def index_kind(values: list[str]) -> str:
    for kind in ("primary", "unique"):
        if kind in values:
            return kind
    return "index"


def load_table(path: Path) -> TableSchema:
    data = json.loads(path.read_text(encoding="utf-8"))
    columns = tuple(
        Column(
            name=row["column"],
            type=row["type"],
            nullable="nullable" in attribute_values(row["attributes"]),
            default=row["default"],
            generated="stored" in attribute_values(row["attributes"]) or "virtual" in attribute_values(row["attributes"]),
            auto_increment="autoincrement" in attribute_values(row["attributes"]),
        )
        for row in data["columns"]
    )
    indexes = tuple(
        Index(row["name"], tuple(row["columns"]), index_kind(attribute_values(row["attributes"])))
        for row in data["indexes"]
    )
    foreign_keys = tuple(
        ForeignKey(tuple(row["columns"]), row["foreign_table"], tuple(row["foreign_columns"]), row["on_delete"])
        for row in data.get("foreign_keys", [])
    )
    return TableSchema(data["table"]["name"], columns, indexes, foreign_keys)


def load_schema() -> dict[str, TableSchema]:
    tables = {table.name: table for table in (load_table(path) for path in sorted(SCHEMA_DIR.glob("*.json")))}
    if not tables:
        raise SchemaError(f"no schema dumps in {SCHEMA_DIR}")
    return tables


def load_annotations(tables: dict[str, TableSchema]) -> dict[str, dict[str, object]]:
    annotations: dict[str, dict[str, object]] = json.loads(ANNOTATIONS.read_text(encoding="utf-8"))
    missing = sorted(set(tables) - set(annotations))
    extra = sorted(set(annotations) - set(tables))
    if missing or extra:
        raise SchemaError(f"annotations do not match the schema: missing {missing}, extra {extra}")
    for name, table in tables.items():
        notes = annotations[name].get("columns", {})
        assert isinstance(notes, dict)
        absent = [column.name for column in table.columns if column.name not in notes]
        if absent:
            raise SchemaError(f"{name}: no meaning for columns {absent}")
        if annotations[name].get("feature") not in FEATURE_ORDER:
            raise SchemaError(f"{name}: unknown feature {annotations[name].get('feature')}")
    return annotations


def cell(text: object) -> str:
    value = "" if text is None else str(text)
    for char in FORBIDDEN:
        if char in value:
            raise SchemaError(f"forbidden dash in '{value[:60]}'")
    return value.replace("|", "\\|").replace("\n", " ")


def key_label(table: TableSchema, column: Column) -> str:
    labels: list[str] = []
    if column.name in table.primary():
        labels.append("PK")
    foreign = table.foreign().get(column.name)
    if foreign is not None:
        labels.append(f"FK to {foreign.table}.{foreign.target_columns[0]}")
    if column.name in table.unique():
        labels.append("Unique")
    return ", ".join(labels)


def default_label(column: Column) -> str:
    if column.auto_increment:
        return "Auto increment"
    if column.generated:
        return "Generated"
    if column.default is None:
        return ""
    return str(column.default)


def table_section(table: TableSchema, notes: dict[str, object]) -> list[str]:
    columns = notes["columns"]
    assert isinstance(columns, dict)
    lines = [f"### `{table.name}`", ""]
    lines.append(f"- **Owner:** {cell(notes['feature'])}")
    lines.append(f"- **Purpose:** {cell(notes['purpose'])}")
    lines.append(f"- **Change rule:** {cell(notes['append_only'])}")
    lines.append(f"- **Edition scoping:** {cell(notes['edition_scoped'])}")
    lines.append(f"- **Personal data:** {cell(notes['personal_data'])}")
    checks = notes.get("checks") or []
    assert isinstance(checks, list)
    for check in checks:
        lines.append(f"- **Rule:** {cell(check)}")
    lines.append("")
    lines.append(f"Table: Columns of `{table.name}` {{widths=22,16,8,12,16,26}}")
    lines.append("| Column | Type | Null | Default | Key | Meaning |")
    lines.append("|---|---|---|---|---|---|")
    for column in table.columns:
        lines.append(
            f"| `{column.name}` | {cell(column.type)} | {'Yes' if column.nullable else 'No'} | "
            f"{cell(default_label(column))} | {cell(key_label(table, column))} | {cell(columns[column.name])} |"
        )
    lines.append("")
    secondary = [index for index in table.indexes if index.kind != "primary"]
    if secondary:
        lines.append(f"Table: Indexes of `{table.name}` {{widths=46,38,16}}")
        lines.append("| Index | Columns | Kind |")
        lines.append("|---|---|---|")
        for index in secondary:
            lines.append(f"| `{index.name}` | {cell(', '.join(index.columns))} | {index.kind.capitalize()} |")
        lines.append("")
    return lines


def ordered(tables: dict[str, TableSchema], annotations: dict[str, dict[str, object]]) -> list[tuple[str, list[str]]]:
    groups: list[tuple[str, list[str]]] = []
    for feature in FEATURE_ORDER:
        names = sorted(name for name in tables if annotations[name]["feature"] == feature)
        if names:
            groups.append((feature, names))
    return groups


NEWLINE = chr(10)
TYPE_SIZE = re.compile(r"^(\w+)\(([^)]*)\)(.*)$")


def type_and_size(raw: str) -> tuple[str, str]:
    match = TYPE_SIZE.match(raw)
    if match is None:
        return raw, ""
    return (match.group(1) + match.group(3)).strip(), match.group(2)


def definition_section(table: TableSchema, notes: dict[str, object]) -> list[str]:
    columns = notes["columns"]
    assert isinstance(columns, dict)
    purpose = cell(notes["purpose"]).rstrip(".")
    lines = [f"### `{table.name}` Table", ""]
    lines.append(f"{purpose}. Owner: {cell(notes['feature'])}. Change rule: {cell(notes['append_only']).rstrip('.')}.")
    lines.append("")
    lines.append(f"Table: The `{table.name}` table {{widths=24,14,9,11,42}}")
    lines.append("| Field Name | Data Type | Size | Auto Increment | Description |")
    lines.append("|---|---|---|---|---|")
    for column in table.columns:
        data_type, size = type_and_size(column.type)
        meaning = cell(columns[column.name])
        key = key_label(table, column)
        if key:
            meaning = f"{meaning} ({key})"
        if column.nullable:
            meaning = f"{meaning}. May be empty"
        lines.append(f"| `{column.name}` | {cell(data_type)} | {cell(size)} | {'Yes' if column.auto_increment else 'No'} | {meaning} |")
    lines.append("")
    return lines


def write_definition(tables: dict[str, TableSchema], annotations: dict[str, dict[str, object]], output: Path) -> None:
    lines: list[str] = []
    for _, names in ordered(tables, annotations):
        for name in names:
            lines.extend(definition_section(tables[name], annotations[name]))
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(NEWLINE.join(lines) + NEWLINE, encoding="utf-8")


def write_dictionary(tables: dict[str, TableSchema], annotations: dict[str, dict[str, object]]) -> None:
    lines: list[str] = []
    for feature, names in ordered(tables, annotations):
        lines.append(f"## {feature}")
        lines.append("")
        for name in names:
            lines.extend(table_section(tables[name], annotations[name]))
    DICTIONARY.parent.mkdir(parents=True, exist_ok=True)
    DICTIONARY.write_text("\n".join(lines) + "\n", encoding="utf-8")


@dataclass
class Box:
    name: str
    rows: list[str]
    x: int = 0
    y: int = 0
    row_index: dict[str, int] = field(default_factory=dict)

    @property
    def height(self) -> int:
        return TITLE_HEIGHT + ROW_HEIGHT * len(self.rows) + 8


def key_rows(table: TableSchema) -> tuple[list[str], dict[str, int]]:
    keys = table.primary() | set(table.foreign()) | table.unique()
    shown = [column.name for column in table.columns if column.name in keys][:MAX_KEY_ROWS]
    rows: list[str] = []
    index: dict[str, int] = {}
    for name in shown:
        marks = [mark for mark, present in (("PK", name in table.primary()), ("FK", name in table.foreign()), ("UQ", name in table.unique())) if present]
        index[name] = len(rows)
        rows.append(f"{name}  {' '.join(marks)}")
    hidden = len(table.columns) - len(shown)
    if hidden:
        rows.append(f"+ {hidden} more columns")
    return rows, index


def depth_of(name: str, members: set[str], tables: dict[str, TableSchema], seen: tuple[str, ...] = ()) -> int:
    parents = {key.table for key in tables[name].foreign_keys if key.table in members and key.table != name}
    if not parents or name in seen:
        return 0
    return 1 + max(depth_of(parent, members, tables, seen + (name,)) for parent in parents)


def layout_columns(groups: list[list[Box]]) -> list[list[Box]]:
    columns: list[list[Box]] = []
    for group in groups:
        current: list[Box] = []
        height = MARGIN
        for box in group:
            if current and height + box.height > MAX_HEIGHT - MARGIN:
                columns.append(current)
                current, height = [], MARGIN
            current.append(box)
            height += box.height + BOX_GAP
        if current:
            columns.append(current)
    return columns


def place(columns: list[list[Box]]) -> int:
    total_width = len(columns) * BOX_WIDTH + (len(columns) - 1) * COLUMN_GAP
    if total_width > CANVAS_WIDTH - 2 * MARGIN:
        raise SchemaError(f"ERD needs {len(columns)} columns, too wide for the page")
    start = (CANVAS_WIDTH - total_width) // 2
    bottom = 0
    for number, column in enumerate(columns):
        y = MARGIN
        for box in column:
            box.x = start + number * (BOX_WIDTH + COLUMN_GAP)
            box.y = y
            y += box.height + BOX_GAP
        bottom = max(bottom, y)
    return bottom - BOX_GAP + MARGIN


def box_svg(box: Box) -> str:
    dash = ""
    fill = "#f2f2f2"
    parts = [
        f'<rect x="{box.x}" y="{box.y}" width="{BOX_WIDTH}" height="{box.height}" fill="#ffffff" stroke="#222222" stroke-width="2"{dash}/>',
        f'<rect x="{box.x}" y="{box.y}" width="{BOX_WIDTH}" height="{TITLE_HEIGHT}" fill="{fill}" stroke="#222222" stroke-width="2"{dash}/>',
        f'<text x="{box.x + 10}" y="{box.y + 28}" {FONT} font-size="{24 if len(box.name) <= 20 else 22}" font-weight="bold" textLength="{min(BOX_WIDTH - 20, 14 * len(box.name))}" lengthAdjust="spacingAndGlyphs">{escape(box.name)}</text>',
    ]
    for number, row in enumerate(box.rows):
        y = box.y + TITLE_HEIGHT + ROW_HEIGHT * number + 23
        style = ' font-style="italic" fill="#555555"' if row.startswith("+ ") else ""
        parts.append(f'<text x="{box.x + 10}" y="{y}" {FONT} font-size="22"{style}>{escape(row)}</text>')
    return "".join(parts)


def anchor(box: Box, column: str | None, toward_x: int) -> tuple[int, int]:
    row = box.row_index.get(column, -1) if column else -1
    y = box.y + TITLE_HEIGHT // 2 if row < 0 else box.y + TITLE_HEIGHT + ROW_HEIGHT * row + ROW_HEIGHT // 2
    x = box.x + BOX_WIDTH if toward_x > box.x + BOX_WIDTH // 2 else box.x
    return x, y


def link_svg(child: Box, column: str, parent: Box) -> str:
    if child is parent:
        x, y = anchor(child, column, child.x + BOX_WIDTH * 2)
        return (
            f'<path d="M {x} {y} h 26 v -{max(20, y - child.y - 10)} h -26" fill="none" stroke="#555555" stroke-width="2" '
            'marker-start="url(#many)" marker-end="url(#one)"/>'
        )
    cx, cy = anchor(child, column, parent.x + BOX_WIDTH // 2)
    px, py = anchor(parent, None, child.x + BOX_WIDTH // 2)
    if child.x == parent.x:
        cx = px = child.x + BOX_WIDTH
        bend = cx + 40
        return (
            f'<path d="M {cx} {cy} C {bend} {cy}, {bend} {py}, {px} {py}" fill="none" stroke="#555555" stroke-width="2" '
            'marker-start="url(#many)" marker-end="url(#one)"/>'
        )
    middle = (cx + px) // 2
    return (
        f'<path d="M {cx} {cy} C {middle} {cy}, {middle} {py}, {px} {py}" fill="none" stroke="#555555" stroke-width="2" '
        'marker-start="url(#many)" marker-end="url(#one)"/>'
    )


MARKERS = (
    "<defs>"
    '<marker id="many" viewBox="0 0 20 20" refX="2" refY="10" markerWidth="24" markerHeight="24" orient="auto-start-reverse" markerUnits="userSpaceOnUse">'
    '<path d="M 2 10 L 18 2 M 2 10 L 18 10 M 2 10 L 18 18" fill="none" stroke="#222222" stroke-width="2"/></marker>'
    '<marker id="one" viewBox="0 0 20 20" refX="18" refY="10" markerWidth="24" markerHeight="24" orient="auto" markerUnits="userSpaceOnUse">'
    '<path d="M 10 2 L 10 18 M 16 2 L 16 18" fill="none" stroke="#222222" stroke-width="2"/></marker>'
    "</defs>"
)


def legend(y: int, has_links: bool, has_outside: bool) -> str:
    lines: list[str] = []
    if has_links:
        lines.append("Crow's foot marks the many side, the table that holds the foreign key; the double bar marks the one side.")
    if has_outside:
        lines.append("Foreign keys to tables of other features are listed above.")
    if not lines:
        lines.append("These tables have no foreign keys.")
    return "".join(
        f'<text x="{MARGIN}" y="{y + 30 * number}" {FONT} font-size="22">{escape(line)}</text>'
        for number, line in enumerate(lines)
    )


def link_lines(link: str) -> list[str]:
    if len(link) <= LINK_WIDTH:
        return [link]
    head, _, tail = link.partition(" to ")
    return [head + " to", "    " + tail]


def external_list(y: int, links: list[str]) -> tuple[str, int]:
    if not links:
        return "", y
    parts = [f'<text x="{MARGIN}" y="{y}" {FONT} font-size="24" font-weight="bold">Links to tables of other features</text>']
    lines = [line for link in links for line in link_lines(link)]
    half = (len(lines) + 1) // 2
    while half < len(lines) and lines[half].startswith("    "):
        half += 1
    for number, line in enumerate(lines):
        column = 0 if number < half else 1
        row = number if column == 0 else number - half
        x = MARGIN + column * (CANVAS_WIDTH // 2)
        parts.append(f'<text x="{x}" y="{y + 36 + 30 * row}" {FONT} font-size="22" xml:space="preserve">{escape(line)}</text>')
    return "".join(parts), y + 36 + 30 * max(half, len(lines) - half)


def svg_document(height: int, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{CANVAS_WIDTH}" height="{height}" viewBox="0 0 {CANVAS_WIDTH} {height}">'
        f'<rect width="{CANVAS_WIDTH}" height="{height}" fill="#ffffff"/>{MARKERS}{body}</svg>\n'
    )


def feature_erd(names: list[str], tables: dict[str, TableSchema], owner: dict[str, str]) -> str:
    members = set(names)
    boxes: dict[str, Box] = {}
    for name in names:
        rows, index = key_rows(tables[name])
        boxes[name] = Box(name, rows, row_index=index)
    depths: dict[int, list[Box]] = {}
    for name in names:
        depths.setdefault(depth_of(name, members, tables), []).append(boxes[name])
    bottom = place(layout_columns([depths[level] for level in sorted(depths)]))
    links = "".join(
        link_svg(boxes[name], key.columns[0], boxes[key.table])
        for name in names
        for key in tables[name].foreign_keys
        if key.table in members
    )
    outside = [
        f"{name}.{key.columns[0]} to {key.table} ({owner[key.table]})"
        for name in names
        for key in tables[name].foreign_keys
        if key.table not in members
    ]
    listing, end = external_list(bottom + 30, outside)
    height = end + 90
    if height > MAX_HEIGHT:
        raise SchemaError(f"ERD for {names[0]} is {height} units tall")
    shapes = "".join(box_svg(box) for box in boxes.values())
    return svg_document(height, links + shapes + listing + legend(height - 50, bool(links), bool(outside)))


def overview_erd(groups: list[tuple[str, list[str]]], tables: dict[str, TableSchema], owner: dict[str, str]) -> str:
    columns = 4
    width = (CANVAS_WIDTH - 2 * MARGIN - (columns - 1) * 24) // columns
    parts: list[str] = []
    y_offsets = [MARGIN] * columns
    for number, (feature, names) in enumerate(groups):
        column = min(range(columns), key=lambda index: y_offsets[index])
        x, y = MARGIN + column * (width + 24), y_offsets[column]
        height = TITLE_HEIGHT + ROW_HEIGHT * len(names) + 10
        parts.append(f'<rect x="{x}" y="{y}" width="{width}" height="{height}" fill="#ffffff" stroke="#222222" stroke-width="2"/>')
        parts.append(f'<rect x="{x}" y="{y}" width="{width}" height="{TITLE_HEIGHT}" fill="#d9d9d9" stroke="#222222" stroke-width="2"/>')
        parts.append(f'<text x="{x + 10}" y="{y + 28}" {FONT} font-size="24" font-weight="bold">{escape(feature)}</text>')
        for row, name in enumerate(names):
            parts.append(f'<text x="{x + 10}" y="{y + TITLE_HEIGHT + ROW_HEIGHT * row + 24}" {FONT} font-size="22">{escape(name)}</text>')
        y_offsets[column] = y + height + 24
    top = max(y_offsets) + 10
    counts: dict[tuple[str, str], int] = {}
    for name, table in tables.items():
        for key in table.foreign_keys:
            pair = (owner[name], owner[key.table])
            if pair[0] != pair[1]:
                counts[pair] = counts.get(pair, 0) + 1
    rows = sorted(counts.items(), key=lambda item: (FEATURE_ORDER.index(item[0][0]), FEATURE_ORDER.index(item[0][1])))
    parts.append(f'<text x="{MARGIN}" y="{top + 30}" {FONT} font-size="26" font-weight="bold">Foreign keys that cross a feature boundary</text>')
    line_height = 30
    half = (len(rows) + 1) // 2
    for number, ((child, parent), count) in enumerate(rows):
        column = 0 if number < half else 1
        y = top + 70 + line_height * (number if column == 0 else number - half)
        x = MARGIN + column * (CANVAS_WIDTH // 2)
        noun = "key" if count == 1 else "keys"
        parts.append(f'<text x="{x}" y="{y}" {FONT} font-size="22">{escape(child)} to {escape(parent)}: {count} {noun}</text>')
    height = top + 70 + line_height * half + MARGIN
    if height > MAX_HEIGHT:
        raise SchemaError(f"overview ERD is {height} units tall")
    return svg_document(height, "".join(parts))


def write_erds(tables: dict[str, TableSchema], annotations: dict[str, dict[str, object]]) -> list[str]:
    groups = ordered(tables, annotations)
    owner = {name: str(annotations[name]["feature"]) for name in tables}
    written = ["07-erd-overview"]
    (FIGURES_DIR / "07-erd-overview.svg").write_text(overview_erd(groups, tables, owner), encoding="utf-8")
    for feature, names in groups:
        slug = str(annotations[names[0]]["slug"])
        figure = f"07-erd-{slug}"
        (FIGURES_DIR / f"{figure}.svg").write_text(feature_erd(names, tables, owner), encoding="utf-8")
        written.append(figure)
    return written


def main() -> int:
    parser = argparse.ArgumentParser(description="Generate the SEMS data dictionary, database definition and ERDs")
    parser.add_argument("--definition", type=Path, help="also write the compilation-style database definition here")
    args = parser.parse_args()
    tables = load_schema()
    annotations = load_annotations(tables)
    if args.definition:
        write_definition(tables, annotations, args.definition)
    write_dictionary(tables, annotations)
    for figure in write_erds(tables, annotations):
        print(figure)
    print(f"{DICTIONARY.relative_to(SOURCE_DIR)}: {len(tables)} tables")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except SchemaError as error:
        print(f"schema generation failed: {error}", file=sys.stderr)
        sys.exit(1)
