<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class Config
{
    private const FALLBACK_ALIASES = [
        '404' => '404',
        'none' => '404',
        'error' => '404',
        'url' => 'url',
        'image' => 'url',
        'default' => 'url',
        'text' => 'text',
        'letter' => 'text',
    ];

    public string $cacheDir;
    public int $ttl;
    public int $negativeTtl;
    public int $staleTtl;
    public int $timeout;
    public int $maxRedirects;
    public int $maxImageBytes;
    public int $maxHtmlBytes;
    public int $maxCandidates;

    /** @var int[] */
    public array $allowedPorts;

    public bool $allowPrivateHosts;
    public string $userAgent;
    public ?string $caBundle;
    public ?string $refreshToken;
    public ?string $debugToken;
    public float $pruneProbability;
    public string $defaultFallback;
    public string $defaultFallbackUrl;
    public string $defaultText;
    public string $defaultBackground;
    public string $defaultColor;
    public int $defaultSize;

    public static function fromEnv(): self
    {
        $config = new self();
        $values = self::loadConfigFile();

        $config->cacheDir = self::setting(
            $values,
            'cache_dir',
            'MKFAVICONFETCHER_CACHE_DIR',
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'cache'
        );
        $config->ttl = self::settingInt($values, 'ttl', 'MKFAVICONFETCHER_TTL', 2592000, 60, 31536000);
        $config->negativeTtl = self::settingInt($values, 'negative_ttl', 'MKFAVICONFETCHER_NEGATIVE_TTL', 86400, 0, 86400);
        $config->staleTtl = self::settingInt($values, 'stale_ttl', 'MKFAVICONFETCHER_STALE_TTL', 604800, 0, 2592000);
        $config->timeout = self::settingInt($values, 'timeout', 'MKFAVICONFETCHER_TIMEOUT', 5, 1, 30);
        $config->maxRedirects = self::settingInt($values, 'max_redirects', 'MKFAVICONFETCHER_MAX_REDIRECTS', 5, 0, 20);
        $config->maxImageBytes = self::settingInt($values, 'max_image_bytes', 'MKFAVICONFETCHER_MAX_IMAGE_BYTES', 2097152, 1024, 10485760);
        $config->maxHtmlBytes = self::settingInt($values, 'max_html_bytes', 'MKFAVICONFETCHER_MAX_HTML_BYTES', 2097152, 1024, 10485760);
        $config->maxCandidates = self::settingInt($values, 'max_candidates', 'MKFAVICONFETCHER_MAX_CANDIDATES', 10, 1, 50);
        $config->allowedPorts = self::settingPorts($values, 'allowed_ports', 'MKFAVICONFETCHER_ALLOWED_PORTS', [80, 443]);
        $config->allowPrivateHosts = self::settingBool($values, 'allow_private_hosts', 'MKFAVICONFETCHER_ALLOW_PRIVATE_HOSTS', false);
        $config->userAgent = self::setting(
            $values,
            'user_agent',
            'MKFAVICONFETCHER_USER_AGENT',
            'Mozilla/5.0 (compatible; MkFaviconFetcher/2.0; +https://github.com/mengkunsoft/mk-favicon-fetcher)'
        );

        $caBundle = self::setting($values, 'ca_bundle', 'MKFAVICONFETCHER_CA_BUNDLE', '');
        $config->caBundle = $caBundle !== '' ? $caBundle : null;

        $refreshToken = self::setting($values, 'refresh_token', 'MKFAVICONFETCHER_REFRESH_TOKEN', '');
        $debugToken = self::setting($values, 'debug_token', 'MKFAVICONFETCHER_DEBUG_TOKEN', '');
        $config->refreshToken = $refreshToken !== '' ? $refreshToken : null;
        $config->debugToken = $debugToken !== '' ? $debugToken : null;

        $config->pruneProbability = self::settingFloat(
            $values,
            'prune_probability',
            'MKFAVICONFETCHER_PRUNE_PROBABILITY',
            0.01,
            0.0,
            1.0
        );

        $config->defaultFallback = self::normalizeFallback(
            self::setting($values, 'fallback', 'MKFAVICONFETCHER_DEFAULT_FALLBACK', '404')
        ) ?? '404';
        $config->defaultFallbackUrl = trim(self::setting($values, 'fallback_url', 'MKFAVICONFETCHER_DEFAULT_FALLBACK_URL', ''));
        $config->defaultText = trim(self::setting($values, 'text', 'MKFAVICONFETCHER_DEFAULT_TEXT', ''));
        $config->defaultBackground = trim(self::setting($values, 'bg', 'MKFAVICONFETCHER_DEFAULT_BG', ''));
        $config->defaultColor = trim(self::setting($values, 'color', 'MKFAVICONFETCHER_DEFAULT_COLOR', ''));
        $config->defaultSize = self::settingInt($values, 'size', 'MKFAVICONFETCHER_DEFAULT_SIZE', 64, 16, 256);

        return $config;
    }

    public static function normalizeFallback(string $value): ?string
    {
        return self::FALLBACK_ALIASES[strtolower(trim($value))] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadConfigFile(): array
    {
        $path = self::env('MKFAVICONFETCHER_CONFIG_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php');
        if (!is_file($path)) {
            return [];
        }

        $values = require $path;
        if (!is_array($values)) {
            return [];
        }
        if (isset($values['defaults']) && is_array($values['defaults'])) {
            $values = array_merge($values, $values['defaults']);
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $values
     * @return mixed
     */
    private static function settingRaw(array $values, string $key, string $envName)
    {
        $envValue = getenv($envName);
        if ($envValue !== false && $envValue !== '') {
            return $envValue;
        }

        foreach ([$key, strtoupper($key), $envName] as $candidate) {
            if (array_key_exists($candidate, $values)) {
                return $values[$candidate];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function setting(array $values, string $key, string $envName, string $default): string
    {
        $raw = self::settingRaw($values, $key, $envName);
        if (is_string($raw) || is_int($raw) || is_float($raw)) {
            $text = trim((string) $raw);
            return $text === '' ? $default : $text;
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function settingInt(array $values, string $key, string $envName, int $default, int $min, int $max): int
    {
        $raw = self::settingRaw($values, $key, $envName);
        if (is_string($raw) || is_int($raw) || is_float($raw)) {
            $value = filter_var(trim((string) $raw), FILTER_VALIDATE_INT);
            if ($value !== false) {
                return min($max, max($min, (int) $value));
            }
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function settingBool(array $values, string $key, string $envName, bool $default): bool
    {
        $raw = self::settingRaw($values, $key, $envName);
        if (is_bool($raw)) {
            return $raw;
        }
        if (is_string($raw) || is_int($raw)) {
            $value = strtolower(trim((string) $raw));
            if (in_array($value, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($value, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function settingFloat(array $values, string $key, string $envName, float $default, float $min, float $max): float
    {
        $raw = self::settingRaw($values, $key, $envName);
        if (is_string($raw) || is_int($raw) || is_float($raw)) {
            $value = filter_var(trim((string) $raw), FILTER_VALIDATE_FLOAT);
            if ($value !== false) {
                return min($max, max($min, (float) $value));
            }
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $values
     * @return int[]
     */
    private static function settingPorts(array $values, string $key, string $envName, array $default): array
    {
        $raw = self::settingRaw($values, $key, $envName);
        if ($raw === null) {
            return $default;
        }

        $parts = [];
        if (is_array($raw)) {
            $parts = $raw;
        } elseif (is_string($raw) || is_int($raw)) {
            $parts = explode(',', (string) $raw);
        }

        $ports = [];
        foreach ($parts as $port) {
            if (!is_string($port) && !is_int($port)) {
                continue;
            }
            $value = filter_var(trim((string) $port), FILTER_VALIDATE_INT);
            if ($value !== false && $value >= 1 && $value <= 65535) {
                $ports[] = (int) $value;
            }
        }

        return $ports ? array_values(array_unique($ports)) : $default;
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);
        return $value === false || $value === '' ? $default : $value;
    }
}
