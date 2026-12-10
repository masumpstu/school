<?php

namespace App\Support;

/** Font & colour settings that apply to the whole software (admin panels + public site). */
class Theme
{
    public const FONTS = [
        'Hind Siliguri' => 'Hind Siliguri',
        'Noto Sans Bengali' => 'Noto Sans Bengali',
        'Baloo Da 2' => 'Baloo Da 2',
        'Tiro Bangla' => 'Tiro Bangla',
        'Anek Bangla' => 'Anek Bangla',
        'Inter' => 'Inter (English)',
        'Poppins' => 'Poppins (English)',
    ];

    public const PRESETS = [
        'Ocean Blue' => ['primary' => '#2563eb', 'secondary' => '#f59e0b', 'sidebar' => '#0f172a', 'sidebar_text' => '#cbd5e1', 'page' => '#f1f5f9'],
        'Emerald' => ['primary' => '#059669', 'secondary' => '#f97316', 'sidebar' => '#064e3b', 'sidebar_text' => '#d1fae5', 'page' => '#f0fdf4'],
        'Royal Purple' => ['primary' => '#7c3aed', 'secondary' => '#ec4899', 'sidebar' => '#1e1b4b', 'sidebar_text' => '#ddd6fe', 'page' => '#f5f3ff'],
        'Crimson' => ['primary' => '#dc2626', 'secondary' => '#0ea5e9', 'sidebar' => '#1f2937', 'sidebar_text' => '#e5e7eb', 'page' => '#fef2f2'],
        'Teal Light' => ['primary' => '#0d9488', 'secondary' => '#eab308', 'sidebar' => '#ffffff', 'sidebar_text' => '#334155', 'page' => '#f8fafc'],
        'Bangladesh' => ['primary' => '#006a4e', 'secondary' => '#f42a41', 'sidebar' => '#003d2c', 'sidebar_text' => '#e2f5ee', 'page' => '#f3f7f5'],
    ];

    public static function values(?array $s = null): array
    {
        $s ??= tenant()?->setting('theme', []) ?? [];
        $d = self::PRESETS['Ocean Blue'];
        $hex = fn ($k) => isset($s[$k]) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $s[$k]) ? $s[$k] : $d[$k];
        $size = (int) ($s['font_size'] ?? 15);
        $radius = $s['radius'] ?? 'md';
        $font = $s['font'] ?? 'Hind Siliguri';
        return [
            'primary' => $hex('primary'), 'secondary' => $hex('secondary'), 'sidebar' => $hex('sidebar'),
            'sidebar_text' => $hex('sidebar_text'), 'page' => $hex('page'),
            'font' => array_key_exists($font, self::FONTS) ? $font : 'Hind Siliguri',
            'font_size' => in_array($size, [13, 14, 15, 16, 17, 18], true) ? $size : 15,
            'radius' => in_array($radius, ['none', 'sm', 'md', 'lg', 'xl'], true) ? $radius : 'md',
        ];
    }

    public static function rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return '37 99 235';
        }
        return hexdec(substr($hex, 0, 2)).' '.hexdec(substr($hex, 2, 2)).' '.hexdec(substr($hex, 4, 2));
    }

    public static function css(?array $s = null): string
    {
        $v = static::values($s);
        $radius = ['none' => '0', 'sm' => '0.3rem', 'md' => '0.6rem', 'lg' => '0.9rem', 'xl' => '1.25rem'][$v['radius']];
        return ':root{--c-primary:'.static::rgb($v['primary']).';--c-secondary:'.static::rgb($v['secondary'])
            .';--c-sidebar:'.static::rgb($v['sidebar']).';--c-sidebar-text:'.static::rgb($v['sidebar_text'])
            .';--c-page:'.static::rgb($v['page']).";--font-body:'".$v['font']."';--font-size:".$v['font_size'].'px;--radius:'.$radius.';}';
    }
}
