# Build from Source

## Requirements

- Python 3.9 or later, standard library only.
- A complete checkout or extracted source archive of the repository.
- Optional: PHP CLI 8.4 or 8.5 for renderer regression checks and PHP linting.

No Joomla installation, Composer, Node.js or PDF.js download is needed for the build.

## Windows (PowerShell)

Open PowerShell in the repository directory:

```powershell
py -3 build.py
```

If the Python launcher is unavailable, use `python build.py` with an appropriate Python version.

## Linux

Open a terminal in the repository directory:

```bash
python3 build.py
```

The script can also be called by its path from any working directory. It locates the source relative to itself, reads the version from the Joomla manifest and writes the installation package and a SHA-256 checksum into `dist/` within the repository. It uses an explicit allowlist, fixed ZIP metadata and uncompressed ZIP entries for byte-reproducible output given identical source bytes. It does not modify the source files. A repeated build replaces the local output for that version; do not replace already published stable release assets with modified builds.

For this release the output is `dist/plg_content_blackbrixpdfviewer-1.0.0.zip` and its `.sha256` file. The ZIP contains the manifest, plugin files, language files and selected public documentation. Build tooling and tests are excluded from the installation package.

## Optional renderer regression checks

From the repository root:

```text
php tests/renderer_test.php
```

These generic PHP checks do not require a Joomla installation. They exercise URL generation and HTML replacement, not Joomla's installer, event dispatch, the web server or real browser rendering. Test the built package in Joomla separately before publication or production deployment.
