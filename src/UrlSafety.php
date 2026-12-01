<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class UrlSafety
{
    public static function normalize(string $raw, Config $config): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || preg_match('/[\x00-\x1F\x7F]/', $raw)) {
            return null;
        }

        if (strpos($raw, '//') === 0) {
            $raw = 'https:' . $raw;
        } elseif (!preg_match('#^https?://#i', $raw)) {
            $raw = 'https://' . $raw;
        }

        $parts = parse_url($raw);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = (string) ($parts['host'] ?? '');
        $literal = self::stripBrackets($host);
        if (!self::validHost($literal)) {
            return null;
        }

        $host = strtolower(rtrim($literal, '.'));
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = isset($parts['port']) ? (int) $parts['port'] : $defaultPort;
        if (!in_array($port, $config->allowedPorts, true)) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        if ($path === '') {
            $path = '/';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        $path = self::collapsePath($path);

        $url = $scheme . '://' . self::formatAuthority($host, $port, $defaultPort) . $path;
        $query = (string) ($parts['query'] ?? '');
        if ($query !== '') {
            $url .= '?' . $query;
        }

        return $url;
    }

    /**
     * 一次性解析并校验主机；返回的 IP 列表可直接用于 CURLOPT_RESOLVE，
     * 避免校验与实际固定 IP 之间再次解析造成 DNS 重绑定。
     *
     * @return string[]|null
     */
    public static function resolveSafeIps(string $host, Config $config): ?array
    {
        $literal = self::stripBrackets($host);
        if (filter_var($literal, FILTER_VALIDATE_IP)) {
            return $config->allowPrivateHosts || self::isPublicIp($literal) ? [$literal] : null;
        }
        if (!self::validHost($literal)) {
            return null;
        }

        $ips = self::resolveIps($literal);
        if (!$ips) {
            return null;
        }
        if (!$config->allowPrivateHosts) {
            foreach ($ips as $ip) {
                if (!self::isPublicIp($ip)) {
                    return null;
                }
            }
        }

        return array_values(array_unique($ips));
    }

    public static function isSafeHost(string $host, Config $config): bool
    {
        return self::resolveSafeIps($host, $config) !== null;
    }

    /**
     * @param string[]|null $ips 已由 resolveSafeIps() 校验过的 IP；为 null 时重新解析（兼容旧调用）
     */
    public static function pin(string $host, int $port, Config $config, ?array $ips = null): ?string
    {
        $ips = $ips ?? self::resolveSafeIps($host, $config);
        if ($ips === null) {
            return null;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $ip;
            }
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return $ip;
            }
        }

        return null;
    }

    public static function resolveLocation(string $base, string $location, Config $config): ?string
    {
        $location = trim($location);
        $hasFragment = strpos($location, '#') !== false;
        $hashPos = strpos($location, '#');
        if ($hashPos !== false) {
            $location = substr($location, 0, $hashPos);
        }
        if ($location === '') {
            return $hasFragment ? self::normalize($base, $config) : null;
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $location)) {
            return self::normalize($location, $config);
        }
        if (strpos($location, '//') === 0) {
            $scheme = (string) (parse_url($base, PHP_URL_SCHEME) ?: 'https');
            return self::normalize($scheme . ':' . $location, $config);
        }

        $baseParts = parse_url($base);
        if (!is_array($baseParts)) {
            return null;
        }

        $scheme = strtolower((string) ($baseParts['scheme'] ?? 'https'));
        $host = self::stripBrackets((string) ($baseParts['host'] ?? ''));
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = isset($baseParts['port']) ? (int) $baseParts['port'] : $defaultPort;

        $query = null;
        $queryPos = strpos($location, '?');
        if ($queryPos !== false) {
            $query = substr($location, $queryPos + 1);
            $location = substr($location, 0, $queryPos);
        }

        if ($location === '') {
            $path = self::collapsePath((string) ($baseParts['path'] ?? '/'));
        } elseif ($location[0] === '/') {
            $path = self::collapsePath($location);
        } else {
            $basePath = (string) ($baseParts['path'] ?? '/');
            $slashPos = strrpos($basePath, '/');
            $directory = $slashPos === false ? '/' : substr($basePath, 0, $slashPos + 1);
            $path = self::collapsePath($directory . $location);
        }

        $url = $scheme . '://' . self::formatAuthority($host, $port, $defaultPort) . ($path === '' ? '/' : $path);
        if ($query !== null && $query !== '') {
            $url .= '?' . $query;
        }

        return self::normalize($url, $config);
    }

    private static function validHost(string $host): bool
    {
        if ($host === '') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        return (bool) preg_match(
            '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/i',
            $host
        );
    }

    private static function stripBrackets(string $host): string
    {
        if (strlen($host) >= 2 && $host[0] === '[' && substr($host, -1) === ']') {
            return substr($host, 1, -1);
        }

        return $host;
    }

    private static function formatAuthority(string $host, int $port, int $defaultPort): string
    {
        $authority = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $host . ']' : $host;
        if ($port !== $defaultPort) {
            $authority .= ':' . $port;
        }

        return $authority;
    }

    private static function collapsePath(string $path): string
    {
        $trailingSlash = strlen($path) > 1 && substr($path, -1) === '/';
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        $result = '/' . implode('/', $segments);
        return $trailingSlash && $result !== '/' ? $result . '/' : $result;
    }

    /** @return string[] */
    private static function resolveIps(string $host): array
    {
        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A + DNS_AAAA);
            if (is_array($records)) {
                $ips = [];
                foreach ($records as $record) {
                    if (isset($record['ip'])) {
                        $ips[] = $record['ip'];
                    }
                    if (isset($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
                if ($ips) {
                    return array_values(array_unique($ips));
                }
            }
        }

        if (function_exists('gethostbynamel')) {
            $ips = @gethostbynamel($host);
            if (is_array($ips)) {
                return array_values(array_unique($ips));
            }
        }

        return [];
    }

    private static function isPublicIp(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            foreach (self::ipv4BlockedRanges() as [$network, $prefix]) {
                if (self::inRange($ip, $network, $prefix)) {
                    return false;
                }
            }
            return true;
        }

        if (strlen($packed) === 16) {
            if (substr($packed, 0, 10) === str_repeat("\x00", 10) && substr($packed, 10, 2) === "\xff\xff") {
                return self::isPublicIp((string) inet_ntop(substr($packed, 12, 4)));
            }
            foreach (self::ipv6BlockedRanges() as [$network, $prefix]) {
                if (self::inRange($ip, $network, $prefix)) {
                    return false;
                }
            }
            return true;
        }

        return false;
    }

    /** @return array<int, array{0: string, 1: int}> */
    private static function ipv4BlockedRanges(): array
    {
        return [
            ['0.0.0.0', 8],
            ['10.0.0.0', 8],
            ['100.64.0.0', 10],
            ['127.0.0.0', 8],
            ['169.254.0.0', 16],
            ['172.16.0.0', 12],
            ['192.0.0.0', 24],
            ['192.0.2.0', 24],
            ['192.88.99.0', 24],
            ['192.168.0.0', 16],
            ['198.18.0.0', 15],
            ['198.51.100.0', 24],
            ['203.0.113.0', 24],
            ['224.0.0.0', 4],
            ['240.0.0.0', 4],
        ];
    }

    /** @return array<int, array{0: string, 1: int}> */
    private static function ipv6BlockedRanges(): array
    {
        return [
            ['::', 128],
            ['::1', 128],
            ['fc00::', 7],
            ['fe80::', 10],
            ['ff00::', 8],
            ['2001:db8::', 32],
            ['2001:10::', 28],
            ['2001:20::', 28],
        ];
    }

    private static function inRange(string $ip, string $network, int $prefix): bool
    {
        $address = @inet_pton($ip);
        $needle = @inet_pton($network);
        if ($address === false || $needle === false || strlen($address) !== strlen($needle)) {
            return false;
        }

        $wholeBytes = intdiv($prefix, 8);
        $remainingBits = $prefix % 8;
        if ($wholeBytes > 0 && substr($address, 0, $wholeBytes) !== substr($needle, 0, $wholeBytes)) {
            return false;
        }
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;
        return (ord($address[$wholeBytes]) & $mask) === (ord($needle[$wholeBytes]) & $mask);
    }
}
