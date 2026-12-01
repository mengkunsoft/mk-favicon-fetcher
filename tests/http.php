<?php

declare(strict_types=1);

use MkFaviconFetcher\StaticUrl;

$root = dirname(__DIR__);
require $root . '/autoload.php';
$cacheDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'favicon-http-tests-' . bin2hex(random_bytes(4));
$logFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'favicon-http-tests-' . bin2hex(random_bytes(4)) . '.log';

foreach (['MKFAVICONFETCHER_TTL', 'MKFAVICONFETCHER_NEGATIVE_TTL', 'MKFAVICONFETCHER_STALE_TTL', 'MKFAVICONFETCHER_TIMEOUT', 'MKFAVICONFETCHER_MAX_REDIRECTS', 'MKFAVICONFETCHER_MAX_IMAGE_BYTES', 'MKFAVICONFETCHER_MAX_HTML_BYTES', 'MKFAVICONFETCHER_MAX_CANDIDATES', 'MKFAVICONFETCHER_ALLOW_PRIVATE_HOSTS', 'MKFAVICONFETCHER_ALLOWED_PORTS', 'MKFAVICONFETCHER_USER_AGENT', 'MKFAVICONFETCHER_PRUNE_PROBABILITY', 'MKFAVICONFETCHER_DEFAULT_FALLBACK', 'MKFAVICONFETCHER_DEFAULT_FALLBACK_URL', 'MKFAVICONFETCHER_DEFAULT_TEXT', 'MKFAVICONFETCHER_DEFAULT_BG', 'MKFAVICONFETCHER_DEFAULT_COLOR', 'MKFAVICONFETCHER_DEFAULT_SIZE', 'MKFAVICONFETCHER_CONFIG_FILE'] as $name) {
    putenv($name);
}
putenv('MKFAVICONFETCHER_CACHE_DIR=' . $cacheDir);
putenv('MKFAVICONFETCHER_CONFIG_FILE=' . $cacheDir . DIRECTORY_SEPARATOR . 'absent-config.php');
putenv('MKFAVICONFETCHER_DEBUG_TOKEN=http-test-token');

$port = random_int(18100, 18999);
$command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg($root)
    . ' ' . escapeshellarg($root . '/tests/router.php');
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $logFile, 'a'],
    2 => ['file', $logFile, 'a'],
];
$process = proc_open($command, $descriptors, $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "无法启动内置服务器\n");
    exit(1);
}
fclose($pipes[0]);

$cleanup = static function () use ($process, $cacheDir, $logFile): void {
    proc_terminate($process);
    proc_close($process);

    if (is_dir($cacheDir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cacheDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($cacheDir);
    }
    @unlink($logFile);
};
register_shutdown_function($cleanup);

$ready = false;
for ($attempt = 0; $attempt < 30; $attempt++) {
    $socket = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.2);
    if (is_resource($socket)) {
        fclose($socket);
        $ready = true;
        break;
    }
    usleep(100000);
}
if (!$ready) {
    fwrite(STDERR, "内置服务器未就绪\n");
    exit(1);
}

$request = static function (string $path, array $options = []) use ($port): array {
    $headers = [];
    $ch = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_NOBODY => (bool) ($options['head'] ?? false),
        CURLOPT_HTTPHEADER => $options['headers'] ?? [],
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
            $length = strlen($line);
            $position = strpos($line, ':');
            if ($position !== false) {
                $headers[strtolower(trim(substr($line, 0, $position)))] = trim(substr($line, $position + 1));
            }
            return $length;
        },
    ]);
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['status' => $status, 'body' => $body, 'headers' => $headers];
};

$checks = 0;
$failures = [];
$check = static function (bool $condition, string $message) use (&$checks, &$failures): void {
    $checks++;
    if (!$condition) {
        $failures[] = $message;
    }
};

$intro = $request('/index.php');
$check($intro['status'] === 200, '介绍页状态错误');
$check(strpos((string) ($intro['headers']['content-type'] ?? ''), 'text/html') !== false, '介绍页 Content-Type 错误');
$check(strpos($intro['body'], 'MkFaviconFetcher') !== false, '介绍页标题缺失');
$check(strpos($intro['body'], 'fallback=text') !== false, '介绍页示例缺失');
$check(strpos($intro['body'], '30 天') !== false, '介绍页缓存天数错误');
$check(strpos($intro['body'], '/static/v1.') !== false, '介绍页未展示完整参数版地址');
$check(strpos($intro['body'], '/get/') !== false, '介绍页未展示极简版地址');

$query = '/index.php?' . http_build_query([
    'url' => 'http://127.0.0.1/',
    'fallback' => 'text',
    'text' => '社区',
    'size' => '48',
]);
$api = $request($query);
$check($api['status'] === 200, '接口状态错误');
$check(strpos($api['body'], '<svg') === 0, '接口未返回 SVG');
$check(($api['headers']['x-mkfaviconfetcher-source'] ?? '') === 'fallback-text', '来源头错误');
$check(($api['headers']['x-mkfaviconfetcher-cache'] ?? '') === 'MISS', '首次请求缓存头错误');
$check(strpos((string) ($api['headers']['content-security-policy'] ?? ''), 'sandbox') !== false, 'SVG CSP 缺失');
$etag = $api['headers']['etag'] ?? '';
$check($etag !== '', 'ETag 缺失');

$cached = $request($query, ['headers' => ['If-None-Match: ' . $etag]]);
$check($cached['status'] === 304, '条件请求未返回 304');
$check($cached['body'] === '', '304 响应体非空');
$check(($cached['headers']['x-mkfaviconfetcher-cache'] ?? '') === 'HIT', '缓存命中头错误');

$wildcard = $request($query, ['headers' => ['If-None-Match: *']]);
$check($wildcard['status'] === 304, 'If-None-Match: * 未返回 304');

$head = $request($query, ['head' => true]);
$check($head['status'] === 200, 'HEAD 请求状态错误');
$check($head['body'] === '', 'HEAD 请求不应返回响应体');

$staticPath = StaticUrl::path(StaticUrl::encode([
    'url' => 'http://127.0.0.1/',
    'fallback' => 'text',
    'text' => '静态',
    'size' => '40',
]));
$static = $request($staticPath);
$check($static['status'] === 200, '伪静态请求状态错误');
$check(strpos($static['body'], 'width="40"') !== false, '伪静态请求未返回正确 SVG');
$check(($static['headers']['x-mkfaviconfetcher-static'] ?? '') === '1', '伪静态标识头缺失');
$check(strpos((string) ($static['headers']['cdn-cache-control'] ?? ''), 'max-age=') !== false, 'CDN 缓存头缺失');
$staticEtag = $static['headers']['etag'] ?? '';
$check($staticEtag !== '', '伪静态 ETag 缺失');

$staticCached = $request($staticPath, ['headers' => ['If-None-Match: ' . $staticEtag]]);
$check($staticCached['status'] === 304, '伪静态条件请求未返回 304');
$check(($staticCached['headers']['x-mkfaviconfetcher-cache'] ?? '') === 'HIT', '伪静态缓存未命中');

$invalidStatic = $request('/static/v1.bad!!.svg');
$check($invalidStatic['status'] === 400, '非法伪静态地址未返回 400');

$directStatic = $request('/get/http://127.0.0.1/');
$check($directStatic['status'] === 404, '极简伪静态状态错误');
$check(($directStatic['headers']['x-mkfaviconfetcher-static'] ?? '') === '1', '极简伪静态标识头缺失');
$check(($directStatic['headers']['x-mkfaviconfetcher-source'] ?? '') === 'error', '极简伪静态来源头错误');
$check(strpos($directStatic['body'], 'icon_not_found') !== false, '极简伪静态未解析目标网址');

$directEncoded = $request('/get/http%3A%2F%2F127.0.0.1%2F');
$check($directEncoded['status'] === 404, '百分号编码的极简伪静态状态错误');
$check(($directEncoded['headers']['x-mkfaviconfetcher-static'] ?? '') === '1', '百分号编码的极简伪静态标识头缺失');

$directBare = $request('/get/127.0.0.1/');
$check($directBare['status'] === 404, '无协议极简伪静态状态错误');
$check(($directBare['headers']['x-mkfaviconfetcher-static'] ?? '') === '1', '无协议极简伪静态标识头缺失');
$check(strpos($directBare['body'], 'icon_not_found') !== false, '无协议极简伪静态未解析目标网址');

$debugPath = '/index.php?' . http_build_query([
    'url' => 'http://127.0.0.1/',
    'fallback' => 'text',
    'debug' => '1',
    'token' => 'http-test-token',
]);
$debug = $request($debugPath);
$debugData = json_decode($debug['body'], true);
$check(is_array($debugData), '调试响应不是 JSON');
$check(isset($debugData['details']['page']['error']), '调试详情缺失');

echo "\n";
if ($failures) {
    echo 'FAIL ' . count($failures) . '/' . $checks . ":\n- " . implode("\n- ", $failures) . "\n";
    echo 'server log: ' . file_get_contents($logFile) . "\n";
    exit(1);
}

echo "PASS {$checks} HTTP checks\n";
