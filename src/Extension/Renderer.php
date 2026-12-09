<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace BlackBrix\Plugin\Content\Blackbrixpdfviewer\Extension;
defined('_JEXEC') or die;
final class Renderer
{
    public static function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    // Resolve against web root, preserving encoded filename segments.
    public static function url(string $root, string $directory, string $input): ?string
    {
        $input = trim(html_entity_decode($input, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        [$path, $fragment] = array_pad(explode('#', $input, 2), 2, '');
        if ($path === '' || !preg_match('/\.pdf$/i', $path) || str_starts_with($path, '/') || preg_match('~[:?\\\\\x00-\x1f\x7f]~', $path)) return null;
        if ($fragment !== '' && !preg_match('~^[a-zA-Z0-9_.,=+&%\-]+$~D', $fragment)) return null;
        if (!preg_match('~^[a-zA-Z0-9_.-]+(?:/[a-zA-Z0-9_.-]+)*/*$~D', $directory)) return null;
        $dirs = explode('/', trim($directory, '/'));
        if (array_intersect($dirs, ['.', '..'])) return null;
        $stack = array_values(array_filter(explode('/', trim($root, '/')), 'strlen'));
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') { if (!$stack) return null; array_pop($stack); continue; }
            if ($segment === '.' || $segment === '') continue;
            if (preg_match('/%(?![0-9a-f]{2})/i', $segment)) return null;
            $decoded = rawurldecode($segment);
            if (in_array($decoded, ['.', '..'], true) || preg_match('~[/\\\\:\x00-\x1f\x7f]~', $decoded)) return null;
            $stack[] = rawurlencode($decoded);
        }
        $pdf = '/' . implode('/', $stack);
        return rtrim($root, '/') . '/' . implode('/', $dirs) . '/web/viewer.html?file=' . rawurlencode($pdf) . ($fragment !== '' ? '#' . $fragment : '');
    }
    public static function render(string $text, string $root, string $dir, bool $lazy, bool $debug, bool $newTab): string
    {
        // Skip code examples and existing anchors; tags are intended as article text.
        $protected = '<(?:pre|code|script|style|textarea|a)\b[^>]*>.*?</(?:pre|code|script|style|textarea|a)\s*>|<!--[\s\S]*?-->';
        $parts = preg_split('~(' . $protected . ')~is', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $i => &$part) {
            // Link labels may contain HTML, but not nested anchors or block elements.
            if ($i % 2) continue;
            $part = preg_replace_callback('~\{pdf-link\s+([^{}<>\r\n]+)\}((?:(?!\{/?pdf-link\b).)*?)\{/pdf-link\}|<[^>]*>(*SKIP)(*F)~is', static function ($m) use ($root,$dir,$newTab) {
                $url = self::url($root,$dir,$m[1]);
                if ($url === null || trim($m[2]) === '' || preg_match('~</?(?:a|p|div|h[1-6]|table|ul|ol)\b~i',$m[2])) return $m[0];
                return '<a href="'.self::escape($url).'"'.($newTab?' target="_blank" rel="noopener noreferrer"':'').'>'.$m[2].'</a>';
            }, $part);
            $part = preg_replace_callback('~(?:<p(\s+[^<>]*?)?>\s*(\{pdf-viewer(?:-q)?\s+[^{}<>\r\n]+\})\s*</p>|(\{pdf-viewer(?:-q)?\s+[^{}<>\r\n]+\}))|<[^>]*>(*SKIP)(*F)~i', static function ($m) use ($root,$dir,$lazy,$debug) {
                $tag = $m[2] ?: $m[3];
                preg_match('~^\{pdf-viewer(-q)?\s+(.+)\}$~iD',$tag,$v);
                $url = self::url($root,$dir,$v[2]); if ($url === null) return $m[0];
                $land = !empty($v[1]);
                $out = '<div class="'.($land?'pdf-container-l':'pdf-container').'"><div class="'.($land?'pdf-framewrapper-l':'pdf-framewrapper-p').'"><iframe src="'.self::escape($url).'" title="PDF" allowfullscreen="allowfullscreen"'.($lazy?' loading="lazy"':'').'></iframe></div></div>';
                if (!empty($m[1])) $out = '<div'.$m[1].'>'.$out.'</div>';
                return $debug ? '<!-- BlackBrix PDF Viewer START -->'.$out.'<!-- BlackBrix PDF Viewer END -->' : $out;
            }, $part);
        }
        unset($part);
        return implode('', $parts);
    }
}
