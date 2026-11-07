from __future__ import annotations

import argparse
import hashlib
import posixpath
import re
import sys
import zipfile
from dataclasses import dataclass, field
from pathlib import Path

import build as bd
import outline as ol

SOURCE_DIR = Path(__file__).resolve().parent
SSDLC_DIR = SOURCE_DIR.parent
TEMPLATE = SSDLC_DIR.parent / "format" / "document-format.docx"
ORGANISATION = "Junior Programmers Group"
PAGE = '<w:pgSz w:w="12240" w:h="15840"/>'
MARGINS = '<w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="{header}" w:footer="{footer}" w:gutter="0"/>'
DOUBLE_SPACING = 'w:line="480"'
FONT_SIZE = "24"
FORBIDDEN_PARTS = ("word/comments.xml", "word/vbaProject.bin")
FORBIDDEN_MARKUP = ("<w:ins ", "<w:del ", "<w:vanish/>", "w:linkedImage", 'TargetMode="External"')
TEXT = re.compile(r"<w:t(?: [^>]*)?>([^<]*)</w:t>")


@dataclass
class Report:
    name: str
    problems: list[str] = field(default_factory=list)

    def fail(self, message: str) -> None:
        self.problems.append(message)


def read_parts(path: Path) -> dict[str, bytes]:
    with zipfile.ZipFile(path) as package:
        return {name: package.read(name) for name in package.namelist()}


def text(parts: dict[str, bytes], name: str) -> str:
    return parts[name].decode("utf-8") if name in parts else ""


def check_section(document: str, layout: bd.Layout, report: Report) -> None:
    margins = MARGINS.format(header=layout.header_distance, footer=layout.footer_distance)
    for expected in (PAGE, margins, "<w:headerReference", "<w:footerReference"):
        if expected not in document:
            report.fail(f"section properties miss {expected[:40]}")


def check_header(parts: dict[str, bytes], template: dict[str, bytes], layout: bd.Layout, report: Report) -> None:
    expected = bd.header_part(template["word/header1.xml"].decode("utf-8"), layout).encode("utf-8")
    if parts.get("word/header1.xml") != expected:
        report.fail("word/header1.xml differs from the template header for this layout")
    targets = re.findall(r'Target="(media/[^"]+)"', text(parts, "word/_rels/header1.xml.rels"))
    if len(targets) != 1 or parts.get("word/" + targets[0]) != template.get("word/media/image1.png"):
        report.fail("the header does not show the template logo")
        return
    shared = [name for name in parts if name.endswith(".rels") and name != "word/_rels/header1.xml.rels" and targets[0] in text(parts, name)]
    if shared:
        report.fail(f"the header logo file is also used by {shared}")
    if "PAGE" not in text(parts, "word/footer1.xml"):
        report.fail("the footer has no page number")


def check_fonts(parts: dict[str, bytes], report: Report) -> None:
    for name, data in parts.items():
        if not name.endswith(".xml") or not name.startswith("word/"):
            continue
        xml = data.decode("utf-8")
        for fonts in re.findall(r"<w:rFonts\b[^>]*/>", xml):
            values = set(re.findall(r'w:(?:ascii|hAnsi|cs|eastAsia)="([^"]*)"', fonts))
            if "Theme" in fonts or values - {"Arial"}:
                report.fail(f"{name}: font other than Arial: {fonts[:120]}")
                break
        if name == "word/header1.xml":
            continue
        sizes = set(re.findall(r'<w:sz(?:Cs)? w:val="(\d+)"/>', xml))
        if sizes - {FONT_SIZE}:
            report.fail(f"{name}: font sizes other than 12 pt: {sorted(sizes - {FONT_SIZE})}")


def check_text(parts: dict[str, bytes], report: Report) -> None:
    for name, data in parts.items():
        if not (name.endswith(".xml") or name.endswith(".rels")):
            continue
        xml = data.decode("utf-8")
        for char, label in ol.FORBIDDEN_CHARACTERS.items():
            if char in xml:
                report.fail(f"{name}: contains an {label}")
    words = " ".join(TEXT.findall(text(parts, "word/document.xml")))
    lowered = words.lower()
    for phrase in ol.BANNED_PHRASES:
        if re.search(r"\b" + re.escape(phrase) + r"\b", lowered):
            report.fail(f"document text uses the banned phrase '{phrase}'")
    for match in re.finditer(r"trackbase", lowered):
        window = lowered[max(0, match.start() - 300) : match.end() + 300]
        if not re.search(r"rename|renamed|d47|formerly|former name", window):
            report.fail("'TrackBase' appears outside the rename explanation")
            break
    if DOUBLE_SPACING not in text(parts, "word/document.xml"):
        report.fail("no double spaced body paragraph")


def check_package(parts: dict[str, bytes], report: Report) -> None:
    for name in FORBIDDEN_PARTS:
        if name in parts:
            report.fail(f"forbidden part {name}")
    document = text(parts, "word/document.xml")
    for marker in FORBIDDEN_MARKUP:
        if marker in document:
            report.fail(f"forbidden markup {marker}")
    types = text(parts, "[Content_Types].xml")
    defaults = set(re.findall(r'<Default Extension="([^"]+)"', types))
    overrides = set(re.findall(r'<Override PartName="/([^"]+)"', types))
    for name in parts:
        if name.endswith("/") or name in overrides or name.rsplit(".", 1)[-1] in defaults:
            continue
        report.fail(f"[Content_Types].xml does not cover {name}")
    for rels_name in [name for name in parts if name.endswith(".rels")]:
        base = posixpath.dirname(posixpath.dirname(rels_name))
        for target in re.findall(r'Target="([^"]+)"', text(parts, rels_name)):
            resolved = posixpath.normpath(posixpath.join(base, target)) if not target.startswith("/") else target[1:]
            if resolved not in parts:
                report.fail(f"{rels_name}: missing target {target}")


def figure_hashes() -> set[str]:
    return {hashlib.sha256(path.read_bytes()).hexdigest() for path in (SSDLC_DIR / "figures").glob("*.png")}


def check_figures(parts: dict[str, bytes], figures: set[str], report: Report) -> None:
    rels = text(parts, "word/_rels/document.xml.rels")
    used = set(re.findall(r'r:embed="([^"]+)"', text(parts, "word/document.xml")))
    for relation, target in re.findall(r'Id="([^"]+)" Type="[^"]*/image" Target="([^"]+)"', rels):
        if relation in used and hashlib.sha256(parts.get("word/" + target, b"")).hexdigest() not in figures:
            report.fail(f"body image {target} is not one of the rendered figures")


def check_properties(parts: dict[str, bytes], report: Report) -> None:
    core = text(parts, "docProps/core.xml")
    if f"<dc:creator>{ORGANISATION}</dc:creator>" not in core:
        report.fail("creator is not Junior Programmers Group")
    if f"<cp:lastModifiedBy>{ORGANISATION}</cp:lastModifiedBy>" not in core:
        report.fail("last modified by is not Junior Programmers Group")
    if "<dc:title>SEMS " not in core:
        report.fail("title property is not set")
    app = text(parts, "docProps/app.xml")
    for tag in ("Company", "Manager"):
        value = re.search(rf"<{tag}>([^<]+)</{tag}>", app)
        if value:
            report.fail(f"app.xml carries a {tag}: {value.group(1)}")


def check(path: Path, template: dict[str, bytes], figures: set[str], layout: bd.Layout) -> Report:
    report = Report(path.name)
    parts = read_parts(path)
    check_section(text(parts, "word/document.xml"), layout, report)
    check_header(parts, template, layout, report)
    check_fonts(parts, report)
    check_text(parts, report)
    check_package(parts, report)
    check_properties(parts, report)
    check_figures(parts, figures, report)
    return report


def main() -> int:
    parser = argparse.ArgumentParser(description="Check the SEMS SSDLC Word documents against the format rules")
    parser.add_argument("documents", nargs="*", type=Path)
    parser.add_argument("--layout", choices=sorted(bd.LAYOUTS), default="full")
    args = parser.parse_args()
    documents = args.documents or sorted(SSDLC_DIR.glob("*.docx"))
    if not documents:
        print("no documents to check", file=sys.stderr)
        return 1
    template = read_parts(TEMPLATE)
    figures = figure_hashes()
    failed = 0
    for path in documents:
        report = check(path, template, figures, bd.LAYOUTS[args.layout])
        status = "ok" if not report.problems else "FAILED"
        print(f"{report.name}: {status}")
        for problem in report.problems:
            print(f"  - {problem}")
        failed += bool(report.problems)
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
