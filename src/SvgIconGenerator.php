<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class SvgIconGenerator
{
    private const PALETTE = [
        '#2563eb', '#7c3aed', '#db2777', '#dc2626',
        '#ea580c', '#ca8a04', '#16a34a', '#0891b2',
        '#4f46e5', '#9333ea', '#0f766e', '#be123c',
    ];

    public static function generate(string $text, int $size, ?string $background, ?string $color): string
    {
        $character = self::firstCharacter($text);
        $fill = self::normalizeColor($background) ?? self::paletteColor($text);
        $foreground = self::normalizeColor($color) ?? '#ffffff';

        $radius = (int) round($size * 0.22);
        $fontSize = (int) round($size * 0.54);
        $label = htmlspecialchars($character, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size
            . '" viewBox="0 0 ' . $size . ' ' . $size . '" role="img" aria-label="' . $label . '">'
            . '<rect width="' . $size . '" height="' . $size . '" rx="' . $radius . '" fill="' . $fill . '"/>'
            . '<text x="50%" y="50%" dy=".35em" text-anchor="middle" '
            . "font-family=\"system-ui,-apple-system,'Segoe UI',Roboto,'Microsoft YaHei','PingFang SC','Noto Sans CJK SC',sans-serif\" "
            . 'font-size="' . $fontSize . '" font-weight="600" fill="' . $foreground . '">'
            . $label . '</text>'
            . '</svg>';
    }

    private static function firstCharacter(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '';
        if (!preg_match('//u', $text)) {
            return '?';
        }
        $text = trim($text);
        if ($text === '') {
            return '?';
        }

        if (function_exists('mb_substr')) {
            $character = mb_substr($text, 0, 1, 'UTF-8');
            if (function_exists('mb_strtoupper')) {
                $character = mb_strtoupper($character, 'UTF-8');
            }
            return $character;
        }

        if (preg_match('/[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|[\xE0-\xEF][\x80-\xBF]{2}|[\xF0-\xF4][\x80-\xBF]{3}/', $text, $match)) {
            $character = $match[0];
            return strlen($character) === 1 ? strtoupper($character) : $character;
        }

        return '?';
    }

    private static function normalizeColor(?string $color): ?string
    {
        if ($color === null) {
            return null;
        }
        $color = trim($color);
        if (preg_match('/^#?([0-9a-f]{3})$/i', $color, $match)) {
            $hex = $match[1];
            return '#' . strtolower($hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]);
        }
        if (preg_match('/^#?([0-9a-f]{6})$/i', $color, $match)) {
            return '#' . strtolower($match[1]);
        }

        return null;
    }

    private static function paletteColor(string $text): string
    {
        $hash = hash('sha256', $text);
        $index = hexdec(substr($hash, 0, 2)) % count(self::PALETTE);

        return self::PALETTE[$index];
    }
}
