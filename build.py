#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-3.0-or-later
"""Build the Joomla plugin ZIP using only the Python standard library."""
from pathlib import Path
import hashlib
import re
import sys
import xml.etree.ElementTree as ET
import zipfile

ROOT = Path(__file__).resolve().parent
MANIFEST = "blackbrixpdfviewer.xml"
FILES = (
    MANIFEST,
    "services/provider.php",
    "src/Extension/Blackbrixpdfviewer.php",
    "src/Extension/Renderer.php",
    "src/Field/ViewercheckField.php",
    "language/de-DE/plg_content_blackbrixpdfviewer.ini",
    "language/de-DE/plg_content_blackbrixpdfviewer.sys.ini",
    "language/en-GB/plg_content_blackbrixpdfviewer.ini",
    "language/en-GB/plg_content_blackbrixpdfviewer.sys.ini",
    "README.md", "LICENSE", "DISCLAIMER.md", "SECURITY.md",
    "BUILD.md", "CHANGELOG.md", "THIRD_PARTY_LICENSES.md",
)


def main():
    manifest = ET.parse(ROOT / MANIFEST).getroot()
    version = (manifest.findtext("version") or "").strip()
    if not re.fullmatch(r"[0-9]+\.[0-9]+\.[0-9]+(?:-(?:alpha|beta|rc)[0-9]+(?:\.[0-9]+)*)?", version):
        raise ValueError(f"Invalid manifest version: {version!r}")
    if manifest.get("type") != "plugin" or manifest.get("group") != "content":
        raise ValueError("Unexpected extension type or group")
    if manifest.findtext("license") != "GPL-3.0-or-later":
        raise ValueError("Unexpected manifest licence")
    included = set(FILES)
    for node in manifest.findall("./files/filename") + manifest.findall("./languages/language"):
        if node.text not in included:
            raise ValueError(f"Manifest file missing from allowlist: {node.text}")
    for node in manifest.findall("./files/folder"):
        if not any(name.startswith(node.text + "/") for name in included):
            raise ValueError(f"Manifest folder missing from allowlist: {node.text}")
    entries = {}
    for name in sorted(included):
        path = ROOT / name
        if not path.is_file() or path.is_symlink() or ROOT not in path.resolve().parents:
            raise ValueError(f"Missing or unsafe source file: {name}")
        data = path.read_bytes()
        data.decode("utf-8")
        if data.startswith(b"\xef\xbb\xbf") or b"\r" in data:
            raise ValueError(f"Expected UTF-8 without BOM and LF line endings: {name}")
        entries[name] = data
    dist = ROOT / "dist"
    dist.mkdir(exist_ok=True)
    output = dist / f"plg_content_blackbrixpdfviewer-{version}.zip"
    temporary = output.with_suffix(".zip.tmp")
    try:
        with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_STORED) as archive:
            for name, data in entries.items():
                info = zipfile.ZipInfo(name, (1980, 1, 1, 0, 0, 0))
                info.create_system = 3
                info.external_attr = 0o100644 << 16
                info.compress_type = zipfile.ZIP_STORED
                archive.writestr(info, data)
        with zipfile.ZipFile(temporary) as archive:
            if archive.testzip() is not None or set(archive.namelist()) != included:
                raise ValueError("ZIP verification failed")
            if any(archive.read(name) != data for name, data in entries.items()):
                raise ValueError("ZIP content verification failed")
        temporary.replace(output)
    finally:
        if temporary.exists():
            temporary.unlink()
    digest = hashlib.sha256(output.read_bytes()).hexdigest()
    output.with_suffix(".zip.sha256").write_bytes(f"{digest}  {output.name}\n".encode("ascii"))
    print(f"Created {output} ({len(entries)} files)")
    print(f"SHA-256: {digest}")


if __name__ == "__main__":
    try:
        main()
    except (OSError, ValueError, ET.ParseError, zipfile.BadZipFile) as exc:
        print(f"Build failed: {exc}", file=sys.stderr)
        sys.exit(1)
