<?php

namespace App\Support;

/** Very small HTML sanitizer for admin-written website pages (removes scripts, event handlers, javascript: urls). */
class Html
{
    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }
        if ($html === strip_tags($html)) {
            return nl2br(e($html));
        }
        $allowed = '<p><br><b><strong><i><em><u><h1><h2><h3><h4><ul><ol><li><a><img><table><thead><tbody><tr><th><td><blockquote><span><div><hr>';
        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, $allowed);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*/i', '$1=$2#', $html);
        return $html;
    }
}
