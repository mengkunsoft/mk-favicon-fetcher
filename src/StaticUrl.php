<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class StaticUrl
{
    private const FULL_PREFIX = '/static/';
    private const SIMPLE_PREFIX = '/get/';
    private const VERSION = 'v1';
    private const MAX_PAYLOAD_LENGTH = 4096;
    private const MAX_URL_LENGTH = 2048;

    /** @var string[] */
    private const RESERVED_BARE_PATHS = [
        'index.php',
        'cache/',
        'src/',
        'tests/',
        'autoload.php',
        'composer.json',
        'readme.md',
        '.htaccess',
        'favicon.ico',
        'robots.txt',
        '.well-known/',
    ];

    /** @var array<string, string> */
    private const SHORT_KEYS = [
        'url' => 'u',
        'fallback' => 'f',
        'fallback_url' => 'fu',
        'text' => 't',
        'bg' => 'b',
        'color' => 'c',
        'size' => 's',
        'v' => 'v',
    ];

    /**
     * @param array<string, mixed> $params
     */
    public static function encode(array $params, ?Config $config = null): string
    {
        $data = [];
        $url = self::string($params['url'] ?? null);
        if ($url === '') {
            return '';
        }
        $data['u'] = $url;

        $defaultFallback = $config !== null
            ? (Config::normalizeFallback($config->defaultFallback) ?? '404')
            : '404';
        $defaultFallbackUrl = $config !== null ? self::string($config->defaultFallbackUrl) : '';
        $defaultText = $config !== null ? self::string($config->defaultText) : '';
        $defaultBackground = $config !== null ? self::string($config->defaultBackground) : '';
        $defaultColor = $config !== null ? self::string($config->defaultColor) : '';
        $defaultSize = $config !== null ? min(256, max(16, $config->defaultSize)) : 64;

        $fallback = Config::normalizeFallback(self::string($params['fallback'] ?? null));
        if ($fallback !== null && $fallback !== $defaultFallback) {
            $data['f'] = $fallback;
        }

        foreach (['fallback_url' => 'fu', 'text' => 't', 'bg' => 'b', 'color' => 'c', 'v' => 'v'] as $long => $short) {
            $value = self::string($params[$long] ?? null);
            if ($value === '') {
                continue;
            }
            if (($long === 'fallback_url' && $value === $defaultFallbackUrl)
                || ($long === 'text' && $value === $defaultText)
                || ($long === 'bg' && strcasecmp($value, $defaultBackground) === 0)
                || ($long === 'color' && strcasecmp($value, $defaultColor) === 0)) {
                continue;
            }
            $data[$short] = $value;
        }

        $size = filter_var(self::string($params['size'] ?? null), FILTER_VALIDATE_INT);
        if ($size !== false) {
            $size = min(256, max(16, (int) $size));
            if ($size !== $defaultSize) {
                $data['s'] = (string) $size;
            }
        }

        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return '';
        }

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /**
     * @return array<string, string>|null
     */
    public static function decode(string $payload): ?array
    {
        if ($payload === '' || strlen($payload) > self::MAX_PAYLOAD_LENGTH) {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $payload)) {
            return null;
        }

        $base64 = strtr($payload, '-_', '+/');
        $remainder = strlen($base64) % 4;
        if ($remainder !== 0) {
            $base64 .= str_repeat('=', 4 - $remainder);
        }

        $json = base64_decode($base64, true);
        if ($json === false) {
            return null;
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return null;
        }

        $longKeys = array_flip(self::SHORT_KEYS);
        $result = [];
        foreach ($data as $key => $value) {
            if (!is_string($key) || !isset($longKeys[$key]) || (!is_string($value) && !is_int($value))) {
                return null;
            }
            $textValue = (string) $value;
            if ($longKeys[$key] === 'url' && ($textValue === '' || strlen($textValue) > 2048)) {
                return null;
            }
            if ($longKeys[$key] === 'fallback' && Config::normalizeFallback($textValue) === null) {
                return null;
            }
            if ($longKeys[$key] === 'size') {
                if (filter_var($textValue, FILTER_VALIDATE_INT) === false) {
                    return null;
                }
                $textValue = (string) min(256, max(16, (int) $textValue));
            }
            $result[$longKeys[$key]] = $textValue;
        }

        return isset($result['url']) ? $result : null;
    }

    public static function path(string $payload): string
    {
        return self::FULL_PREFIX . self::VERSION . '.' . $payload . '.svg';
    }

    public static function payloadFromPath(string $path): ?string
    {
        $path = (string) (parse_url($path, PHP_URL_PATH) ?? $path);
        $pattern = '#^' . preg_quote(self::FULL_PREFIX, '#') . self::VERSION . '\.([A-Za-z0-9_-]+)\.svg$#';

        return preg_match($pattern, $path, $match) ? $match[1] : null;
    }

    /**
     * 从 /get/example.com 这类极简伪静态地址中还原目标网址。
     * 百分号编码会被解码，因此 ? 可写成 %3F 以保持 CDN 缓存键只依赖 Path。
     */
    public static function urlFromRequestUri(string $requestUri): ?string
    {
        if (strpos($requestUri, self::SIMPLE_PREFIX) !== 0) {
            return null;
        }

        $target = substr($requestUri, strlen(self::SIMPLE_PREFIX));

        return self::urlFromValue(rawurldecode($target));
    }

    /**
     * 校验已经由 Web 服务器或 PHP 解码过的目标网址，不再做二次解码。
     * 不带协议时按 https:// 处理，与 url 参数的行为一致。
     */
    public static function urlFromValue(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return null;
        }

        $lower = strtolower($value);
        foreach (self::RESERVED_BARE_PATHS as $prefix) {
            if (strpos($lower, $prefix) === 0) {
                return null;
            }
        }

        if (strpos($value, '//') === 0) {
            $value = 'https:' . $value;
        } elseif (!preg_match('#^https?://#i', $value)) {
            if (!self::looksLikeBareHost($value)) {
                return null;
            }
            $value = 'https://' . $value;
        }

        $hash = strpos($value, '#');
        if ($hash !== false) {
            $value = substr($value, 0, $hash);
        }

        $value = trim($value);

        return $value === '' || strlen($value) > self::MAX_URL_LENGTH ? null : $value;
    }

    private static function looksLikeBareHost(string $value): bool
    {
        $authority = substr($value, 0, strcspn($value, '/?#'));
        if ($authority === '' || strpos($authority, '@') !== false) {
            return false;
        }
        if ($authority[0] !== '[' && substr_count($authority, ':') > 1) {
            return false;
        }

        if ($authority[0] === '[') {
            $close = strpos($authority, ']');
            if ($close === false) {
                return false;
            }
            $host = substr($authority, 1, $close - 1);
            $rest = substr($authority, $close + 1);
            if ($rest !== '' && !self::validPort($rest)) {
                return false;
            }
        } else {
            $colon = strrpos($authority, ':');
            if ($colon !== false) {
                $host = substr($authority, 0, $colon);
                if (!self::validPort(substr($authority, $colon))) {
                    return false;
                }
            } else {
                $host = $authority;
            }
        }

        if ($host === '') {
            return false;
        }
        if (strcasecmp($host, 'localhost') === 0 || filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        return (bool) preg_match(
            '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i',
            $host
        );
    }

    private static function validPort(string $withColon): bool
    {
        if (strlen($withColon) < 2 || $withColon[0] !== ':' || !ctype_digit(substr($withColon, 1))) {
            return false;
        }

        $port = (int) substr($withColon, 1);

        return $port >= 1 && $port <= 65535;
    }

    private static function string($value): string
    {
        return is_string($value) || is_int($value) ? trim((string) $value) : '';
    }
}
