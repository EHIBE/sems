from __future__ import annotations

import json
import re
import sys
from dataclasses import dataclass
from pathlib import Path

SOURCE_DIR = Path(__file__).resolve().parent
REPO_DIR = SOURCE_DIR.parent.parent.parent
AREAS_FILE = SOURCE_DIR / "data" / "test-areas.json"
OUTPUT = SOURCE_DIR / "outlines" / "generated" / "test-catalogue.md"
SUMMARY = SOURCE_DIR / "outlines" / "generated" / "test-catalogue-summary.md"
FEATURES = (
    ("Accounts", "ACC"), ("Editions", "EDN"), ("Directory", "DIR"), ("Events", "EVT"), ("Submissions", "SUB"),
    ("Verification", "VER"), ("Scoring", "SCR"), ("Judging", "JDG"), ("Standings", "STD"),
    ("PublicRanking", "PUB"), ("Notifications", "NTF"), ("Audit", "AUD"), ("Settings", "SET"), ("Health", "HLT"),
)
FOLDERS = (
    ("Architecture", "ARC", "tests/Architecture", ("*.php",)),
    ("Access matrix", "ACM", "tests/AccessMatrix", ("*.php",)),
    ("End to end", "E2E", "tests/Feature", ("*.php",)),
    ("Unit", "UNT", "tests/Unit", ("*.php",)),
    ("Spikes", "SPK", "tests/Spikes", ("*.php",)),
    ("Volunteer app", "VOL", "frontend/apps/volunteer", ("*.test.ts",)),
    ("Judge app", "JUD", "frontend/apps/judge", ("*.test.ts",)),
    ("API client package", "APC", "frontend/packages/api-client", ("*.test.ts",)),
    ("Offline queue package", "OFQ", "frontend/packages/offline-queue", ("*.test.ts",)),
    ("Echo package", "ECH", "frontend/packages/echo", ("*.test.ts",)),
    ("UI kit package", "UIK", "frontend/packages/ui", ("*.test.ts",)),
    ("Public page", "PPG", "resources/js", ("*.test.ts",)),
)
CALL = re.compile(r"(?<![\w.])(it|test|arch)(\.each\((?:[^()]|\([^()]*\))*\))?\(\s*(['\"`])((?:\\.|(?!\3).)*)\3", re.S)
DESCRIBE = re.compile(r"(?<![\w.])describe\(\s*(['\"`])((?:\\.|(?!\1).)*)\1", re.S)
DATASET = re.compile(r"\}\)\s*->with\(|\)\s*->with\(")
FORBIDDEN = ("\u2013", "\u2014")


class CatalogueError(Exception):
    pass


@dataclass(frozen=True)
class TestCase:
    name: str
    file: str
    with_data: bool


@dataclass(frozen=True)
class Area:
    name: str
    code: str
    files: tuple[Path, ...]


def test_files(root: Path, patterns: tuple[str, ...]) -> list[Path]:
    files: set[Path] = set()
    for pattern in patterns:
        for path in root.rglob(pattern):
            if "node_modules" in path.parts or "dist" in path.parts:
                continue
            if pattern == "*.php" and not path.name.endswith("Test.php"):
                continue
            files.add(path)
    return sorted(files)


def areas() -> list[Area]:
    result = [
        Area(name, code, tuple(test_files(REPO_DIR / "app" / "Features" / name / "Tests", ("*.php",))))
        for name, code in FEATURES
    ]
    result += [Area(name, code, tuple(test_files(REPO_DIR / folder, patterns))) for name, code, folder, patterns in FOLDERS]
    return [area for area in result if area.files]


def unescape(text: str) -> str:
    return re.sub(r"\\(.)", r"\1", text)


def describe_context(source: str, position: int) -> str:
    names = [unescape(match.group(2)) for match in DESCRIBE.finditer(source, 0, position)]
    return names[-1] if names else ""


PLACEHOLDER = re.compile(r"%[sdifjoO#%]|\{?\$\{?[A-Za-z_][\w.]*\}?")


def readable(name: str, context: str) -> str:
    text = PLACEHOLDER.sub("(each case)", " ".join(unescape(name).split())).replace("((each case))", "(each case)")
    if context:
        text = f"{context}: {text}"
    text = text[0].upper() + text[1:] if text else text
    for char in FORBIDDEN:
        text = text.replace(char, ", ")
    return text.replace("|", "\\|")


def file_label(path: Path) -> str:
    if path.suffix == ".php":
        return path.stem
    relative = path.relative_to(REPO_DIR).as_posix()
    return relative.removesuffix(".test.ts").replace("/src/", "/")


def cases_in(path: Path) -> list[TestCase]:
    source = path.read_text(encoding="utf-8")
    calls = list(CALL.finditer(source))
    cases: list[TestCase] = []
    for number, match in enumerate(calls):
        end = calls[number + 1].start() if number + 1 < len(calls) else len(source)
        context = describe_context(source, match.start()) if path.suffix == ".ts" else ""
        with_data = bool(match.group(2)) or bool(DATASET.search(source, match.end(), end))
        cases.append(TestCase(readable(match.group(4), context), file_label(path), with_data))
    return cases


def area_cases(area: Area) -> list[TestCase]:
    cases = [case for path in area.files for case in cases_in(path)]
    if not cases:
        raise CatalogueError(f"{area.name}: test files hold no test")
    return cases


def write(areas_found: list[Area], intros: dict[str, str]) -> tuple[int, int]:
    missing = [area.name for area in areas_found if area.name not in intros]
    if missing:
        raise CatalogueError(f"no introduction in test-areas.json for {missing}")
    lines: list[str] = []
    summary = [
        "Table: Test areas, files and test cases on the day of the build {id=catalogue-summary widths=34,12,14,14,26}",
        "| Area | Code | Files | Test cases | Cases that run with data |",
        "|---|---|---|---|---|",
    ]
    total_files = total_cases = 0
    for area in areas_found:
        cases = area_cases(area)
        with_data = sum(1 for case in cases if case.with_data)
        total_files += len(area.files)
        total_cases += len(cases)
        summary.append(f"| {area.name} | {area.code} | {len(area.files)} | {len(cases)} | {with_data} |")
        lines += [f"## {area.name}", "", intros[area.name], ""]
        lines.append(f"Table: Test cases in the {area.name} area {{widths=14,58,8,20}}")
        lines += ["| ID | What we check | Data | File |", "|---|---|---|---|"]
        for number, case in enumerate(cases, start=1):
            lines.append(f"| TC-{area.code}-{number:03d} | {case.name} | {'Yes' if case.with_data else ''} | `{case.file}` |")
        lines.append("")
    summary.append(f"| **Total** |  | **{total_files}** | **{total_cases}** |  |")
    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    OUTPUT.write_text("\n".join(lines) + "\n", encoding="utf-8")
    SUMMARY.write_text("\n".join(summary) + "\n", encoding="utf-8")
    return total_files, total_cases


def main() -> int:
    intros: dict[str, str] = json.loads(AREAS_FILE.read_text(encoding="utf-8"))
    found = areas()
    files, cases = write(found, intros)
    print(f"{len(found)} areas, {files} files, {cases} test cases")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except CatalogueError as error:
        print(f"catalogue generation failed: {error}", file=sys.stderr)
        sys.exit(1)
