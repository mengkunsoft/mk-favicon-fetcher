<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class Request
{
    public string $url;
    public string $fallback;
    public string $fallbackUrl;
    public string $text;
    public ?string $background;
    public ?string $color;
    public int $size;
    public bool $refresh;
    public bool $debug;

    public static function fromGlobals(Config $config): self
    {
        $request = new self();

        $defaultFallback = Config::normalizeFallback($config->defaultFallback) ?? '404';

        $request->url = self::stringValue($_GET['url'] ?? '');
        $fallback = self::stringValue($_GET['fallback'] ?? '');
        if ($fallback === '') {
            $fallback = $defaultFallback;
        }
        $request->fallback = Config::normalizeFallback($fallback) ?? $defaultFallback;
        $request->fallbackUrl = self::stringValue($_GET['fallback_url'] ?? $config->defaultFallbackUrl);
        $request->text = self::stringValue($_GET['text'] ?? $config->defaultText);
        $request->background = self::optionalString($_GET['bg'] ?? $config->defaultBackground);
        $request->color = self::optionalString($_GET['color'] ?? $config->defaultColor);

        $defaultSize = min(256, max(16, $config->defaultSize));
        $size = filter_var(self::stringValue($_GET['size'] ?? (string) $defaultSize), FILTER_VALIDATE_INT);
        $request->size = $size === false ? $defaultSize : min(256, max(16, (int) $size));

        $token = self::stringValue($_GET['token'] ?? '');
        $refreshRequested = self::stringValue($_GET['refresh'] ?? '') === '1';
        $debugRequested = self::stringValue($_GET['debug'] ?? '') === '1';

        $request->refresh = $refreshRequested
            && $config->refreshToken !== null
            && self::sameToken($config->refreshToken, $token);
        $request->debug = $debugRequested
            && $config->debugToken !== null
            && self::sameToken($config->debugToken, $token);

        return $request;
    }

    private static function stringValue($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private static function optionalString($value): ?string
    {
        $string = self::stringValue($value);
        return $string === '' ? null : $string;
    }

    private static function sameToken(string $expected, string $provided): bool
    {
        return function_exists('hash_equals') ? hash_equals($expected, $provided) : $expected === $provided;
    }
}
