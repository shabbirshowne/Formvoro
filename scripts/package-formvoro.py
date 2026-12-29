#!/usr/bin/env python3
"""Build a clean development ZIP with the WordPress.org Formvoro folder slug."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile
import argparse

root = Path(__file__).resolve().parent.parent
source = root / "formvoro"
parser = argparse.ArgumentParser()
parser.add_argument("output", type=Path, help="New ZIP path (existing files are not overwritten)")
args = parser.parse_args()

with ZipFile(args.output, "x", compression=ZIP_DEFLATED, compresslevel=9) as archive:
    for path in sorted(source.rglob("*")):
        if any(part.startswith(".") for part in path.relative_to(source).parts):
            continue
        if path.is_symlink():
            raise ValueError(f"Symlink not allowed in package: {path}")
        if path.is_dir():
            archive.writestr((Path("formvoro") / path.relative_to(source)).as_posix() + "/", "")
            continue
        if not path.is_file():
            continue
        # Keep the original background-bearing concept in the project, not the package.
        if path.relative_to(source).as_posix() == "assets/formvoro-icon.png":
            continue
        archive.write(path, Path("formvoro") / path.relative_to(source))
print(f"Created development package: {args.output}")
