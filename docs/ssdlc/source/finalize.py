from __future__ import annotations

import argparse
import re
import subprocess
import sys
import time
import zipfile
from pathlib import Path

SOURCE_DIR = Path(__file__).resolve().parent
SSDLC_DIR = SOURCE_DIR.parent
TEMPLATE = SSDLC_DIR.parent / "format" / "document-format.docx"
SCRIPT = SOURCE_DIR / "finalize.ps1"
WORD_TIMEOUT_SECONDS = 600
ORGANISATION = "Junior Programmers Group"
ARIAL_FONTS = '<w:rFonts w:ascii="Arial" w:eastAsia="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
FONT_PARTS = ("word/document.xml", "word/styles.xml", "word/numbering.xml", "word/footer1.xml")
HEADER = "word/header1.xml"
HEADER_RELS = "word/_rels/header1.xml.rels"
TEMPLATE_LOGO = "word/media/image1.png"
LOGO = "word/media/jpg-header-logo.png"
RUN_WITHOUT_PROPERTIES = re.compile(r"<w:r>(?!<w:rPr>)")
FOOTER_RUN_PROPERTIES = '<w:r><w:rPr>' + ARIAL_FONTS + '<w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>'


WORD_EXIT_WAIT_SECONDS = 60


class FinalizeError(Exception):
    pass


AUTOMATION_QUERY = (
    "Get-CimInstance Win32_Process -Filter \"Name='WINWORD.EXE'\" | "
    "Where-Object { $_.CommandLine -like '*/Automation*' } | Measure-Object | Select-Object -ExpandProperty Count"
)


STOP_AUTOMATION = (
    "Get-CimInstance Win32_Process -Filter \"Name='WINWORD.EXE'\" | "
    "Where-Object { $_.CommandLine -like '*/Automation*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }"
)


def word_running() -> bool:
    result = subprocess.run(["powershell.exe", "-NoProfile", "-Command", AUTOMATION_QUERY], capture_output=True, text=True)
    return result.stdout.strip() not in ("", "0")


def wait_for_word_exit() -> None:
    deadline = time.monotonic() + WORD_EXIT_WAIT_SECONDS
    while word_running():
        if time.monotonic() > deadline:
            raise FinalizeError("Word is still running from an earlier pass")
        time.sleep(1)


def run_word(document: Path, mode: str) -> str:
    command = [
        "powershell.exe",
        "-NoProfile",
        "-ExecutionPolicy",
        "Bypass",
        "-File",
        str(SCRIPT),
        "-Document",
        str(document),
        "-Mode",
        mode,
    ]
    wait_for_word_exit()
    try:
        result = subprocess.run(command, capture_output=True, text=True, timeout=WORD_TIMEOUT_SECONDS)
    except subprocess.TimeoutExpired as error:
        subprocess.run(["powershell.exe", "-NoProfile", "-Command", STOP_AUTOMATION], capture_output=True)
        raise FinalizeError(f"{document.name}: Word did not finish in {WORD_TIMEOUT_SECONDS} s") from error
    if result.returncode != 0:
        raise FinalizeError(f"{document.name}: Word failed: {result.stderr.strip()[:500]}")
    return result.stdout.strip()


def explicit_fonts(xml: str) -> str:
    return re.sub(r"<w:rFonts\b[^>]*/>", ARIAL_FONTS, xml)


def core_properties(xml: str) -> str:
    return re.sub(
        r"<cp:lastModifiedBy>[^<]*</cp:lastModifiedBy>|<cp:lastModifiedBy/>",
        f"<cp:lastModifiedBy>{ORGANISATION}</cp:lastModifiedBy>",
        xml,
    )


def header_target(parts: dict[str, bytes]) -> str:
    rels = parts["word/_rels/document.xml.rels"].decode("utf-8")
    match = re.search(r'Type="[^"]*/header" Target="([^"]+)"', rels)
    if match is None or match.group(1) != "header1.xml":
        raise FinalizeError("Word renamed the header part, the template header cannot be restored")
    return match.group(1)


def referenced_media(parts: dict[str, bytes]) -> set[str]:
    targets: set[str] = set()
    for name, data in parts.items():
        if name.endswith(".rels") and name != HEADER_RELS:
            targets.update("word/" + target for target in re.findall(r'Target="(media/[^"]+)"', data.decode("utf-8")))
    return targets


def built_header(document: Path) -> tuple[bytes, str, bytes]:
    with zipfile.ZipFile(document) as package:
        header = package.read(HEADER)
        rels = package.read(HEADER_RELS).decode("utf-8")
        target = re.findall(r'Target="(media/[^"]+)"', rels)
        if len(target) != 1:
            raise FinalizeError(f"{document.name}: the built header must reference exactly one image")
        logo = package.read("word/" + target[0])
    return header, rels.replace(f'Target="{target[0]}"', 'Target="media/image1.png"'), logo


def restore_header(parts: dict[str, bytes], header: bytes, rels: str, logo: bytes) -> None:
    old = re.findall(r'Target="(media/[^"]+)"', parts.get(HEADER_RELS, b"").decode("utf-8"))
    in_use = referenced_media(parts)
    for target in old:
        if "word/" + target not in in_use:
            parts.pop("word/" + target, None)
    parts[HEADER] = header
    parts[HEADER_RELS] = rels.replace('Target="media/image1.png"', 'Target="media/jpg-header-logo.png"').encode("utf-8")
    parts[LOGO] = logo


def postfix(document: Path, original: tuple[bytes, str, bytes]) -> None:
    with zipfile.ZipFile(document) as package:
        parts = {name: package.read(name) for name in package.namelist()}
    header_target(parts)
    for name in FONT_PARTS:
        if name in parts:
            parts[name] = explicit_fonts(parts[name].decode("utf-8")).encode("utf-8")
    footer = parts["word/footer1.xml"].decode("utf-8")
    parts["word/footer1.xml"] = RUN_WITHOUT_PROPERTIES.sub(FOOTER_RUN_PROPERTIES, footer).encode("utf-8")
    parts["docProps/core.xml"] = core_properties(parts["docProps/core.xml"].decode("utf-8")).encode("utf-8")
    restore_header(parts, *original)
    temporary = document.with_suffix(".tmp")
    with zipfile.ZipFile(temporary, "w", zipfile.ZIP_DEFLATED) as package:
        for name, data in parts.items():
            package.writestr(name, data)
    temporary.replace(document)


def move_pdf(document: Path, pdf_dir: Path) -> None:
    exported = document.with_suffix(".pdf")
    if not exported.exists():
        raise FinalizeError(f"{document.name}: Word wrote no PDF")
    pdf_dir.mkdir(parents=True, exist_ok=True)
    exported.replace(pdf_dir / exported.name)


def main() -> int:
    parser = argparse.ArgumentParser(description="Update fields in Word, export PDFs and restore the template header")
    parser.add_argument("documents", nargs="+", type=Path)
    parser.add_argument("--pdf", type=Path, required=True)
    args = parser.parse_args()
    for document in args.documents:
        if not document.exists():
            raise FinalizeError(f"missing {document}")
        original = built_header(document)
        print(document.name, run_word(document.resolve(), "update"))
        postfix(document, original)
        print(document.name, run_word(document.resolve(), "pdf"))
        move_pdf(document.resolve(), args.pdf.resolve())
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except FinalizeError as error:
        print(f"finalize failed: {error}", file=sys.stderr)
        sys.exit(1)
