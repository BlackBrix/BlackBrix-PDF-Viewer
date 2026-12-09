# Security Policy

## Supported Versions

The current stable release is 1.0.0. Development releases are superseded. No maintenance or security update schedule is promised.

## Security Measures

- Uses Joomla's site content preparation event and standard plugin configuration.
- Rejects absolute input URLs, leading slashes, unexpected path delimiters, encoded slash and backslash characters, encoded dot segments and traversal above the URL webroot.
- Restricts the configured viewer directory to simple relative path segments, and requires the input document path to end in `.pdf` (case-insensitive).
- Re-encodes filename segments and escapes generated `href` and `src` attributes.
- Uses `rel="noopener noreferrer"` for generated new-tab links.
- Does not fetch, parse, upload, store or proxy PDF files on the server.

## Deployment Recommendations

- Keep Joomla, PHP, PDF.js and the web server up to date; install PDF.js only from trusted sources.
- Host PDFs and the viewer on the same origin and configure appropriate server-side access controls for private documents.
- Limit article editing and plugin administration to trusted users; preserve Joomla's normal editor and text filtering policies.
- Test the configuration, security headers and content in a staging environment before deployment. Retain backups.

## Reporting a Vulnerability

Use the repository's private vulnerability reporting feature if available. If it is unavailable, request a private reporting channel from the maintainer without disclosing vulnerability details publicly. Include affected versions, a minimal reproduction and the observed impact. Do not submit credentials, private URLs or personal data. No response-time commitment is made.

## Security Limitations

The plugin is not an HTML sanitizer, a PDF validator, a malware scanner, an access-control system or a PDF.js security boundary. Existing article HTML, including inline link labels and paragraph attributes, is preserved; only trusted and appropriately filtered article content should be processed. Parent-directory paths within the URL webroot are intentionally supported. The viewer file check only tests local file presence, not browser access or PDF permissions. PDF.js is a separate dependency with its own security and browser compatibility considerations. The `.pdf` suffix does not guarantee that the server response contains a valid or safe PDF.
