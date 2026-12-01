<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class Fetcher
{
    private Config $config;
    private HttpClient $http;
    private Cache $cache;

    public function __construct(Config $config)
    {
        $this->config = $config;
        $this->http = new HttpClient($config);
        $this->cache = new Cache($config);
    }

    public function handle(Request $request): Result
    {
        $target = UrlSafety::normalize($request->url, $this->config);
        if ($target === null) {
            return $this->errorResult(400, 'invalid_url', 'URL 无效或不被允许');
        }

        $key = $this->cache->key([
            'v' => 3,
            'url' => $target,
            'fallback' => $request->fallback,
            'fallback_url' => UrlSafety::normalize($request->fallbackUrl, $this->config) ?? $request->fallbackUrl,
            'text' => $request->text,
            'bg' => $request->background,
            'color' => $request->color,
            'size' => $request->size,
        ]);

        $cached = $this->cache->read($key);
        if (!$request->refresh && $cached !== null && $cached['fresh']) {
            return $this->fromCache($key, $cached, 'HIT');
        }

        $stale = ($cached !== null && $cached['stale']) ? $cached : null;
        $lock = null;

        if ($this->cache->isAvailable()) {
            $lock = $this->cache->acquire($key, true);
            if ($lock === null) {
                if ($stale !== null) {
                    return $this->fromCache($key, $stale, 'STALE');
                }

                for ($attempt = 0; $attempt < 20; $attempt++) {
                    usleep(50000);
                    $cached = $this->cache->read($key);
                    if (!$request->refresh && $cached !== null && $cached['fresh']) {
                        return $this->fromCache($key, $cached, 'HIT');
                    }
                    $lock = $this->cache->acquire($key, true);
                    if ($lock !== null) {
                        break;
                    }
                }

                if ($lock === null) {
                    return $this->errorResult(503, 'cache_busy', '缓存正在更新，请稍后重试');
                }
            }

            $cached = $this->cache->read($key);
            if (!$request->refresh && $cached !== null && $cached['fresh']) {
                $this->cache->release($lock);
                return $this->fromCache($key, $cached, 'HIT');
            }
        }

        try {
            $result = $this->resolve($request, $target);
        } catch (\Throwable $exception) {
            $extra = ['exception' => $exception->getMessage()];
            if ($stale !== null) {
                if ($lock !== null) {
                    $this->cache->release($lock);
                }
                return $this->fromCache($key, $stale, 'STALE', $extra);
            }
            $result = $this->errorResult(502, 'fetch_failed', '抓取失败，请稍后重试', $extra);
        }

        $success = $result->status >= 200 && $result->status < 300;
        $ttl = $success ? $this->config->ttl : $this->config->negativeTtl;
        $staleTtl = $success
            ? $this->config->staleTtl
            : min($this->config->staleTtl, $ttl);
        $now = time();
        $result->createdAt = $now;
        $result->expiresAt = $now + $ttl;
        $result->etag = $this->etag($key, $result->body);

        $this->cache->write($key, [
            'status' => $result->status,
            'contentType' => $result->contentType,
            'source' => $result->source,
            'etag' => $result->etag,
            'headers' => $result->headers,
            'debug' => $result->debug,
            'finalUrl' => $result->finalUrl,
        ], $result->body, $ttl, $staleTtl);

        if ($lock !== null) {
            $this->cache->release($lock);
        }

        if ($request->refresh) {
            $result->cacheState = 'BYPASS';
        } elseif (!$this->cache->isAvailable()) {
            $result->cacheState = 'OFF';
        } else {
            $result->cacheState = 'MISS';
        }

        return $result;
    }

    private function resolve(Request $request, string $target): Result
    {
        $debug = [
            'target' => $target,
            'attempts' => [],
        ];

        $page = $this->http->fetch($target, $this->config->maxHtmlBytes);
        $debug['page'] = [
            'status' => $page->status,
            'finalUrl' => $page->finalUrl,
            'error' => $page->error,
            'limited' => $page->limited,
        ];

        $icon = null;
        if ($page->isSuccessful()) {
            $type = ImageInspector::detect($page->body, $page->headers);
            if ($type !== null) {
                $icon = [
                    'body' => $page->body,
                    'type' => $type,
                    'url' => $page->finalUrl,
                    'source' => 'direct',
                ];
            } else {
                $candidates = HtmlParser::candidates($page->body, $page->finalUrl, $this->config);
                $debug['candidates'] = count($candidates);

                foreach ($candidates as $candidate) {
                    $response = $this->http->fetch($candidate, $this->config->maxImageBytes);
                    $candidateType = ImageInspector::detect($response->body, $response->headers);
                    $debug['attempts'][] = [
                        'url' => $candidate,
                        'status' => $response->status,
                        'type' => $candidateType,
                        'error' => $response->error,
                    ];

                    if ($response->isSuccessful() && $candidateType !== null) {
                        $icon = [
                            'body' => $response->body,
                            'type' => $candidateType,
                            'url' => $response->finalUrl,
                            'source' => 'discovered',
                        ];
                        break;
                    }
                }
            }
        }

        if ($icon !== null) {
            return $this->successResult(
                $icon['body'],
                $icon['type'],
                $icon['source'],
                $icon['url'],
                $debug
            );
        }

        return $this->fallback($request, $target, $debug);
    }

    private function fallback(Request $request, string $target, array $debug): Result
    {
        if ($request->fallback === 'url' && $request->fallbackUrl !== '') {
            $fallbackUrl = UrlSafety::normalize($request->fallbackUrl, $this->config);
            if ($fallbackUrl === null) {
                $debug['fallback_url'] = ['error' => 'invalid_url'];
            } else {
                $response = $this->http->fetch($fallbackUrl, $this->config->maxImageBytes);
                $type = ImageInspector::detect($response->body, $response->headers);
                $debug['fallback_url'] = [
                    'url' => $response->finalUrl,
                    'status' => $response->status,
                    'type' => $type,
                    'error' => $response->error,
                ];

                if ($response->isSuccessful() && $type !== null) {
                    return $this->successResult(
                        $response->body,
                        $type,
                        'fallback-url',
                        $response->finalUrl,
                        $debug
                    );
                }
            }
        }

        if ($request->fallback === 'text' || ($request->fallback === 'url' && $request->text !== '')) {
            $text = $request->text !== '' ? $request->text : self::labelFromUrl($target);
            $svg = SvgIconGenerator::generate($text, $request->size, $request->background, $request->color);

            return $this->successResult($svg, 'image/svg+xml', 'fallback-text', $target, $debug);
        }

        return $this->errorResult(404, 'icon_not_found', '未找到可用的图标', $debug);
    }

    private function successResult(
        string $body,
        string $contentType,
        string $source,
        ?string $finalUrl,
        array $debug
    ): Result {
        $headers = [];
        if ($contentType === 'image/svg+xml') {
            $headers['Content-Security-Policy'] = "default-src 'none'; sandbox";
            $contentType .= '; charset=UTF-8';
        }

        return new Result(
            200,
            $body,
            $contentType,
            $source,
            'MISS',
            time(),
            time() + $this->config->ttl,
            $headers,
            $debug,
            $finalUrl
        );
    }

    private function errorResult(
        int $status,
        string $code,
        string $message,
        array $debug = []
    ): Result {
        $payload = ['error' => $code, 'message' => $message];
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return new Result(
            $status,
            $json === false ? '{}' : $json,
            'application/json; charset=utf-8',
            'error',
            'MISS',
            time(),
            time() + $this->config->negativeTtl,
            [],
            $debug
        );
    }

    private function fromCache(string $key, array $cached, string $state, array $extraDebug = []): Result
    {
        $headers = is_array($cached['headers'] ?? null) ? $cached['headers'] : [];
        if ($state === 'STALE') {
            $headers['Warning'] = '110 - "Response is Stale"';
        }

        $debug = is_array($cached['debug'] ?? null) ? $cached['debug'] : [];
        $debug = array_merge($debug, $extraDebug);

        $result = new Result(
            (int) ($cached['status'] ?? 500),
            (string) ($cached['body'] ?? ''),
            (string) ($cached['contentType'] ?? 'application/json; charset=utf-8'),
            (string) ($cached['source'] ?? 'error'),
            $state,
            (int) ($cached['createdAt'] ?? time()),
            (int) ($cached['expiresAt'] ?? time()),
            $headers,
            $debug,
            isset($cached['finalUrl']) ? (string) $cached['finalUrl'] : null
        );
        $result->etag = (string) ($cached['etag'] ?? $this->etag($key, $result->body));

        return $result;
    }

    private function etag(string $key, string $body): string
    {
        return '"' . hash('sha256', $key . "\x00" . $body) . '"';
    }

    private static function labelFromUrl(string $url): string
    {
        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        $label = explode('.', $host)[0];

        return $label === '' ? '?' : $label;
    }
}
