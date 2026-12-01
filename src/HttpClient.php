<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class HttpClient
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @param array<int, string> $extraHeaders
     */
    public function fetch(string $url, int $maxBytes, array $extraHeaders = []): HttpResponse
    {
        $current = $url;
        $redirects = 0;

        while (true) {
            $normalized = UrlSafety::normalize($current, $this->config);
            if ($normalized === null) {
                return new HttpResponse(0, [], '', $current, 'invalid_url');
            }

            $parts = parse_url($normalized);
            if (!is_array($parts)) {
                return new HttpResponse(0, [], '', $normalized, 'invalid_url');
            }

            $host = (string) ($parts['host'] ?? '');
            $defaultPort = (strtolower((string) ($parts['scheme'] ?? '')) === 'https') ? 443 : 80;
            $port = isset($parts['port']) ? (int) $parts['port'] : $defaultPort;
            $safeIps = UrlSafety::resolveSafeIps($host, $this->config);
            if ($safeIps === null) {
                return new HttpResponse(0, [], '', $normalized, 'blocked_host');
            }

            $ch = curl_init($normalized);
            if ($ch === false) {
                return new HttpResponse(0, [], '', $normalized, 'curl_init_failed');
            }

            $headers = [];
            $status = 0;
            $body = '';
            $limited = false;

            $headerCallback = static function ($handle, string $line) use (&$headers, &$status, &$limited, $maxBytes): int {
                $length = strlen($line);
                $trimmed = trim($line);
                if ($trimmed === '') {
                    return $length;
                }

                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $trimmed, $match)) {
                    $code = (int) $match[1];
                    if ($status === 0 || $code >= 200) {
                        $status = $code;
                    }
                    return $length;
                }

                $colon = strpos($trimmed, ':');
                if ($colon === false) {
                    return $length;
                }

                $name = strtolower(trim(substr($trimmed, 0, $colon)));
                $value = trim(substr($trimmed, $colon + 1));
                if ($name === 'content-length' && (int) $value > $maxBytes) {
                    $limited = true;
                    return -1;
                }
                $headers[$name] = isset($headers[$name]) ? $headers[$name] . ', ' . $value : $value;

                return $length;
            };

            $writeCallback = static function ($handle, string $data) use (&$body, $maxBytes, &$limited): int {
                $length = strlen($data);
                if (strlen($body) + $length > $maxBytes) {
                    $limited = true;
                    return -1;
                }
                $body .= $data;

                return $length;
            };

            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_MAXREDIRS => 0,
                CURLOPT_CONNECTTIMEOUT => min(3, $this->config->timeout),
                CURLOPT_TIMEOUT => $this->config->timeout,
                CURLOPT_USERAGENT => $this->config->userAgent,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_ENCODING => '',
                CURLOPT_FAILONERROR => false,
                CURLOPT_HEADERFUNCTION => $headerCallback,
                CURLOPT_WRITEFUNCTION => $writeCallback,
                CURLOPT_HTTPHEADER => array_merge([
                    'Accept: image/avif,image/webp,image/png,image/svg+xml,image/*,*/*;q=0.8',
                    'Accept-Language: zh-CN,zh;q=0.9,en;q=0.8',
                ], $extraHeaders),
            ];

            if ($this->config->caBundle !== null && is_file($this->config->caBundle)) {
                $options[CURLOPT_CAINFO] = $this->config->caBundle;
            }

            if (defined('CURLOPT_PROTOCOLS')) {
                $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            }

            curl_setopt_array($ch, $options);

            $pin = UrlSafety::pin($host, $port, $this->config, $safeIps);
            if ($pin !== null) {
                $literal = strpos($host, '[') === 0 ? substr($host, 1, -1) : $host;
                $resolveHost = filter_var($literal, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $literal . ']' : $literal;
                curl_setopt($ch, CURLOPT_RESOLVE, [$resolveHost . ':' . $port . ':' . $pin]);
            }

            $executed = curl_exec($ch);
            $errorNumber = curl_errno($ch);
            $errorMessage = curl_error($ch);
            curl_close($ch);

            if ($limited) {
                return new HttpResponse(0, [], '', $normalized, 'response_too_large', true);
            }
            if ($executed === false || $errorNumber !== 0) {
                return new HttpResponse(0, $headers, '', $normalized, 'curl_error: ' . $errorMessage);
            }

            if ($status >= 300 && $status < 400 && isset($headers['location'])) {
                if ($redirects >= $this->config->maxRedirects) {
                    return new HttpResponse($status, $headers, '', $normalized, 'too_many_redirects');
                }

                $next = UrlSafety::resolveLocation($normalized, $headers['location'], $this->config);
                if ($next === null) {
                    return new HttpResponse($status, $headers, '', $normalized, 'invalid_redirect');
                }

                $redirects++;
                $current = $next;
                continue;
            }

            return new HttpResponse($status, $headers, $body, $normalized, null, $limited);
        }
    }
}
