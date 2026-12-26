# BlackBrix PDF Viewer v1.0.1

This patch limits PDF tag processing to article text in Joomla's single article, category blog, featured and archive views.

## Fixes

- All three PDF tags remain literal inside HTML headings from `h1` through `h6`, including headings with nested formatting, links or comments.
- Article titles, category descriptions, custom modules and unrelated content contexts are left alone.
- The plugin uses Joomla's current constructor signature to avoid a deprecated dispatcher argument.

## Updating from v1.0.0

Install `plg_content_blackbrixpdfviewer-1.0.1.zip` over the existing plugin and clear Joomla's caches. No content migration or PDF.js update is required. Existing settings are preserved. If a viewer or link was intentionally placed in a heading, move the tag into the article body. Use the installation ZIP under Assets. The automatic source archives are for development.

The installation ZIP includes the runtime files, manifest, translations and licence. Documentation and tests remain in the repository.

## Verification

Fresh installation and update from v1.0.0 were tested on Joomla 5.4.12 and Joomla 6.2.2 with PHP 8.5.14. Backward Compatibility 6 was disabled on Joomla 6. The checks covered server-generated HTML with SEF URLs enabled and disabled. Browser rendering of PDF.js depends on the separate viewer installation.

[Usage](https://github.com/BlackBrix/BlackBrix-PDF-Viewer/blob/v1.0.1/README.md) · [Changelog](https://github.com/BlackBrix/BlackBrix-PDF-Viewer/blob/v1.0.1/CHANGELOG.md) · [GPL-3.0-or-later](https://github.com/BlackBrix/BlackBrix-PDF-Viewer/blob/v1.0.1/LICENSE) · [Disclaimer](https://github.com/BlackBrix/BlackBrix-PDF-Viewer/blob/v1.0.1/DISCLAIMER.md)
