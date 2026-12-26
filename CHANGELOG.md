# Changelog

## [1.0.1] - 2026-12-24

### Fixed

- Protect heading contents, including nested HTML, for portrait viewers, landscape viewers and full-page links.
- Limit replacements to article text in the matching core frontend views. Preserve category descriptions and module content.
- Respect quoted angle brackets in HTML attributes and matching end tags in protected elements.
- Remove the deprecated dispatcher argument when constructing the content plugin.

### Changed

- Keep documentation in the source repository and ship only the manifest, plugin files, translations and licence in the installation ZIP.
- Add regression tests for protected HTML and content event handling.

## [1.0.0] - 2026-12-09

### Added

- Public English documentation, licence, disclaimer, security policy and build instructions.
- Deterministic installation-package build and generic renderer regression tests.

### Changed

- First stable version based on the tested 0.1.0-alpha1.1 development baseline.
- Neutral PDF.js directory default (`media/pdfjs/`) for new installations; an explicitly saved configuration remains applicable.
- GPL-3.0-or-later licensing and SPDX identifiers.
- No changes to the tag renderer or content-event handling.

## [0.1.0-alpha1.1]

### Changed

- Expanded German and English inline backend help for all five fields.
- Rendering logic unchanged from alpha1.

## [0.1.0-alpha1]

### Added

- Initial portrait, landscape and full-page link tags.
- Joomla-relative paths, PDF.js fragments, URL encoding and HTML attribute escaping.
- Configurable PDF.js directory, viewer file check, lazy loading, debug comments and new-tab policy.
- German and English backend translations.
