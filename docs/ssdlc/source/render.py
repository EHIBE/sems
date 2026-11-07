from __future__ import annotations

import argparse
import re
import subprocess
import sys
import tempfile
from pathlib import Path

SCALE = 2
CHROME = Path(r"C:\Program Files\Google\Chrome\Application\chrome.exe")
SOURCE_DIR = Path(__file__).resolve().parent / "figures"
OUTPUT_DIR = Path(__file__).resolve().parent.parent / "figures"
SIZE_PATTERN = re.compile(r'<svg[^>]*?\bwidth="(\d+)"[^>]*?\bheight="(\d+)"', re.S)
FORBIDDEN = ("\u2013", "\u2014")


class RenderError(Exception):
    pass


def svg_size(svg: str, name: str) -> tuple[int, int]:
    match = SIZE_PATTERN.search(svg)
    if match is None:
        raise RenderError(f"{name}: the svg root needs integer width and height attributes")
    return int(match.group(1)), int(match.group(2))


def check_text(svg: str, name: str) -> None:
    for char in FORBIDDEN:
        if char in svg:
            raise RenderError(f"{name}: contains a forbidden dash U+{ord(char):04X}")


def html_page(svg: str) -> str:
    return (
        "<!doctype html><html><head><meta charset=\"utf-8\"><style>"
        "html,body{margin:0;padding:0;background:#ffffff;}svg{display:block;}"
        "</style></head><body>" + svg + "</body></html>"
    )


def render(svg_path: Path, output_dir: Path) -> Path:
    svg = svg_path.read_text(encoding="utf-8")
    check_text(svg, svg_path.name)
    width, height = svg_size(svg, svg_path.name)
    output = output_dir / (svg_path.stem + ".png")
    with tempfile.TemporaryDirectory() as tmp:
        page = Path(tmp) / "figure.html"
        page.write_text(html_page(svg), encoding="utf-8")
        result = subprocess.run(
            [
                str(CHROME),
                "--headless=new",
                "--disable-gpu",
                "--hide-scrollbars",
                f"--user-data-dir={Path(tmp) / 'profile'}",
                f"--force-device-scale-factor={SCALE}",
                f"--window-size={width},{height}",
                f"--screenshot={output}",
                page.as_uri(),
            ],
            capture_output=True,
            text=True,
            timeout=120,
        )
    if not output.exists():
        raise RenderError(f"{svg_path.name}: chrome produced no image ({result.stderr.strip()[:300]})")
    return output


def selected(names: list[str], source_dir: Path) -> list[Path]:
    if not names:
        return sorted(source_dir.glob("*.svg"))
    paths = [source_dir / (name.removesuffix(".svg") + ".svg") for name in names]
    missing = [path.name for path in paths if not path.exists()]
    if missing:
        raise RenderError("missing svg: " + ", ".join(missing))
    return paths


def main() -> int:
    parser = argparse.ArgumentParser(description="Render SEMS figure SVGs to PNG at 2x")
    parser.add_argument("names", nargs="*")
    args = parser.parse_args()
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    for path in selected(args.names, SOURCE_DIR):
        print(render(path, OUTPUT_DIR))
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except RenderError as error:
        print(f"render failed: {error}", file=sys.stderr)
        sys.exit(1)
