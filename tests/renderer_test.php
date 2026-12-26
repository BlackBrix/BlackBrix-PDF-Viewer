<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Generic standalone renderer regression tests. No Joomla bootstrap required.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
define('_JEXEC', 1);
require __DIR__ . '/../src/Extension/Renderer.php';
use BlackBrix\Plugin\Content\Blackbrixpdfviewer\Extension\Renderer;

$count = 0;
function check(bool $ok, string $label): void {
    global $count;
    if (!$ok) { fwrite(STDERR, "FAIL: $label\n"); exit(1); }
    ++$count;
}
$dir = 'media/pdfjs/';
$root = '/cms';
$prefix = '/cms/media/pdfjs/web/viewer.html?file=';
$url = fn(string $path) => Renderer::url($root, $dir, $path);
$render = fn(string $s, bool $lazy = true, bool $debug = false, bool $tab = true) => Renderer::render($s, $root, $dir, $lazy, $debug, $tab);
check($url('images/example.pdf') === $prefix . '%2Fcms%2Fimages%2Fexample.pdf', 'Joomla-relative path');
check($url('../documents/example.pdf') === $prefix . '%2Fdocuments%2Fexample.pdf', 'Sibling path');
check(Renderer::url('', $dir, 'images/example.pdf') === '/media/pdfjs/web/viewer.html?file=%2Fimages%2Fexample.pdf', 'Webroot installation');
check($url('images/My%20R%C3%A9sum%C3%A9.pdf#page=2&zoom=page-width') === $prefix . '%2Fcms%2Fimages%2FMy%2520R%25C3%25A9sum%25C3%25A9.pdf#page=2&zoom=page-width', 'Encoded filename and fragment');
check($url('images/hash%23name.pdf') === $prefix . '%2Fcms%2Fimages%2Fhash%2523name.pdf', 'Encoded hash');
foreach (['https://example.com/a.pdf', '/images/a.pdf', '../../a.pdf', 'images/a.txt', 'images/%2e%2e/a.pdf', 'images/a%2fb.pdf', 'images/a%5cb.pdf', 'images/a%ZZ.pdf', 'images/a.pdf?x=1', 'images/a.pdf#<script>'] as $bad) {
    check($url($bad) === null, 'Reject ' . $bad);
}
check(Renderer::url($root, '../viewer', 'images/a.pdf') === null, 'Reject viewer traversal');
check(Renderer::url($root, '/viewer', 'images/a.pdf') === null, 'Reject absolute viewer directory');
$portrait = $render('<p>{pdf-viewer images/example.pdf}</p>');
check(str_starts_with($portrait, '<div class="pdf-container"><div class="pdf-framewrapper-p">'), 'Portrait and paragraph removal');
check(str_contains($portrait, 'loading="lazy"'), 'Lazy attribute');
check(!str_contains($render('{pdf-viewer images/example.pdf}', false), 'loading='), 'Lazy disabled');
$landscape = $render('<p class="example">{pdf-viewer-q images/example.pdf}</p>', true, true);
check(str_contains($landscape, '<div class="example"><div class="pdf-container-l"><div class="pdf-framewrapper-l">'), 'Landscape and paragraph attributes');
check(str_starts_with($landscape, '<!-- BlackBrix PDF Viewer START -->'), 'Debug comments');
check(!str_contains($portrait, '<!--'), 'Debug disabled');
$label = '<p>Read {pdf-link images/example.pdf#page=2&amp;zoom=page-width}<strong>the report</strong>{/pdf-link} now.</p>';
$link = $render($label);
check(str_starts_with($link, '<p>Read <a href="') && str_ends_with($link, '<strong>the report</strong></a> now.</p>'), 'Link preserves inline label and paragraph');
check(str_contains($link, '#page=2&amp;zoom=page-width"'), 'HTML-escaped fragment');
check(str_contains($link, 'target="_blank" rel="noopener noreferrer"'), 'New-tab attributes');
check(!str_contains($render($label, true, false, false), 'target='), 'Same-tab option');
check($render('<pre>{pdf-viewer images/example.pdf}</pre>') === '<pre>{pdf-viewer images/example.pdf}</pre>', 'Protected code example');
check($render('<p>{pdf-viewer https://example.com/a.pdf}</p>') === '<p>{pdf-viewer https://example.com/a.pdf}</p>', 'Invalid tag unchanged');
check(substr_count($render('{pdf-viewer images/a.pdf}{pdf-viewer-q images/b.pdf}'), '<iframe ') === 2, 'Multiple embeds');
check($render($link) === $link && $render($portrait) === $portrait, 'Output idempotence');

$examples = [
    '{pdf-viewer images/example.pdf}',
    '{pdf-viewer-q ../files/example.pdf}',
    '{pdf-link images/example.pdf}<em>Read</em>{/pdf-link}',
];
foreach (range(1, 6) as $level) {
    foreach ($examples as $index => $tag) {
        $heading = "<H$level class=\"title\" data-test='2 > 1'>\n"
            . "<span><a href=\"#top\">Top</a><code>note</code></span>"
            . "<!-- </h$level> --><strong>$tag</strong>\n</h$level>";
        $outside = "<p>$tag</p>";
        $expected = $render($outside);
        check($expected !== $outside
            && $render($outside . $heading . $outside) === $expected . $heading . $expected,
            "H$level protects tag $index only inside the heading");
    }
}
foreach (['pre', 'code', 'script', 'style', 'textarea', 'a'] as $element) {
    $html = "<$element>" . implode('', $examples) . "</$element>";
    check($render($html . $examples[0]) === $html . $portrait, "Protected $element");
}
foreach ([
    '<!-- <h2>{pdf-viewer images/example.pdf}</h2> -->',
    '<h3><span title="</h3>">Title</span>{pdf-viewer images/example.pdf}</h3>',
    '<pre><code>example</code>{pdf-viewer images/example.pdf}</pre>',
    '<h4><script>const text = "</h4>";</script>{pdf-viewer images/example.pdf}</h4>',
    '<a href="#"><h2>Heading</h2>{pdf-viewer images/example.pdf}</a>',
    '<h1>First</h1><h6>{pdf-viewer images/example.pdf}</h6>',
    '{pdf-link images/example.pdf}Text<h3>Heading</h3>Text{/pdf-link}',
    '<span title="2 > 1 {pdf-viewer images/example.pdf}">Text</span>',
] as $protected) {
    check($render($protected . $examples[0]) === $protected . $portrait, "Preserve $protected");
}
$unclosed = '<h5>Title ' . implode('', $examples);
check($render($unclosed) === $unclosed, 'Unclosed heading preserves the remaining input');
echo "PASS: $count renderer checks\n";
