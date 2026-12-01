<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class ImageInspector
{
    /**
     * 只根据真实字节判断类型，不信任上游 Content-Type。
     * $headers 仅为兼容调用方保留，不参与判断。
     *
     * @param array<string, string> $headers
     */
    public static function detect(string $bytes, array $headers): ?string
    {
        if ($bytes === '' || strlen($bytes) < 8) {
            return null;
        }

        $magic = self::detectByMagic($bytes);
        if ($magic !== null) {
            return $magic;
        }

        if (function_exists('finfo_buffer')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = strtolower((string) finfo_buffer($finfo, $bytes));
                finfo_close($finfo);
                if (isset(self::allowedMimes()[$mime])) {
                    return $mime;
                }
            }
        }

        return null;
    }

    /** @return array<string, string> */
    private static function allowedMimes(): array
    {
        return [
            'image/png' => 'image/png',
            'image/jpeg' => 'image/jpeg',
            'image/gif' => 'image/gif',
            'image/webp' => 'image/webp',
            'image/bmp' => 'image/bmp',
            'image/x-icon' => 'image/x-icon',
            'image/vnd.microsoft.icon' => 'image/x-icon',
        ];
    }

    private static function detectByMagic(string $bytes): ?string
    {
        $head = substr($bytes, 0, 16);

        if (substr($head, 0, 8) === "\x89PNG\r\n\x1A\n") {
            return 'image/png';
        }
        if (substr($head, 0, 3) === "\xFF\xD8\xFF") {
            return 'image/jpeg';
        }
        if (substr($head, 0, 3) === 'GIF') {
            return 'image/gif';
        }
        if (substr($head, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if (substr($head, 0, 2) === 'BM') {
            return 'image/bmp';
        }
        if (substr($head, 0, 4) === "\x00\x00\x01\x00" && strlen($bytes) >= 6) {
            $count = unpack('v', substr($bytes, 4, 2));
            if (is_array($count) && ($count[1] ?? 0) > 0) {
                return 'image/x-icon';
            }
        }
        if (self::isSafeSvg($bytes)) {
            return 'image/svg+xml';
        }

        return null;
    }

    private static function isSafeSvg(string $bytes): bool
    {
        $head = substr(ltrim($bytes), 0, 4096);
        if (stripos($head, '<svg') === false) {
            return false;
        }

        $decoded = html_entity_decode($bytes, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_XML1, 'UTF-8');
        if (preg_match('/<!\s*DOCTYPE\b/i', $decoded)) {
            return false;
        }

        if (preg_match_all('/<\s*([A-Za-z_][A-Za-z0-9_.:-]*)/i', $decoded, $matches)) {
            $dangerous = ['script', 'foreignobject', 'animate', 'animatecolor', 'animatetransform', 'set', 'discard', 'handler', 'listener'];
            foreach ($matches[1] as $name) {
                $parts = explode(':', $name);
                if (in_array(strtolower((string) end($parts)), $dangerous, true)) {
                    return false;
                }
            }
        }

        return !preg_match(
            '/\bon[a-z]+\s*=|(?:href|src)\s*=\s*["\']?\s*(?:javascript|vbscript|data)\s*:|\burl\s*\(\s*["\']?\s*(?:javascript|vbscript|data)\s*:|@\s*import\b/i',
            $decoded
        );
    }
}
