<?php

declare(strict_types=1);

$cacheDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'favicon-tests-' . bin2hex(random_bytes(4));
foreach ([
    'MKFAVICONFETCHER_TTL',
    'MKFAVICONFETCHER_NEGATIVE_TTL',
    'MKFAVICONFETCHER_STALE_TTL',
    'MKFAVICONFETCHER_TIMEOUT',
    'MKFAVICONFETCHER_MAX_REDIRECTS',
    'MKFAVICONFETCHER_MAX_IMAGE_BYTES',
    'MKFAVICONFETCHER_MAX_HTML_BYTES',
    'MKFAVICONFETCHER_MAX_CANDIDATES',
    'MKFAVICONFETCHER_ALLOW_PRIVATE_HOSTS',
    'MKFAVICONFETCHER_ALLOWED_PORTS',
    'MKFAVICONFETCHER_USER_AGENT',
    'MKFAVICONFETCHER_PRUNE_PROBABILITY',
    'MKFAVICONFETCHER_REFRESH_TOKEN',
    'MKFAVICONFETCHER_DEBUG_TOKEN',
    'MKFAVICONFETCHER_CA_BUNDLE',
    'MKFAVICONFETCHER_DEFAULT_FALLBACK',
    'MKFAVICONFETCHER_DEFAULT_FALLBACK_URL',
    'MKFAVICONFETCHER_DEFAULT_TEXT',
    'MKFAVICONFETCHER_DEFAULT_BG',
    'MKFAVICONFETCHER_DEFAULT_COLOR',
    'MKFAVICONFETCHER_DEFAULT_SIZE',
    'MKFAVICONFETCHER_CONFIG_FILE',
] as $name) {
    putenv($name);
}
putenv('MKFAVICONFETCHER_CACHE_DIR');
putenv('MKFAVICONFETCHER_CONFIG_FILE=' . $cacheDir . DIRECTORY_SEPARATOR . 'absent-config.php');

require dirname(__DIR__) . '/autoload.php';

use MkFaviconFetcher\Cache;
use MkFaviconFetcher\Config;
use MkFaviconFetcher\Fetcher;
use MkFaviconFetcher\HtmlParser;
use MkFaviconFetcher\ImageInspector;
use MkFaviconFetcher\Request;
use MkFaviconFetcher\StaticUrl;
use MkFaviconFetcher\SvgIconGenerator;
use MkFaviconFetcher\UrlSafety;

$checks = 0;
$failures = [];

$check = static function (bool $condition, string $message) use (&$checks, &$failures): void {
    $checks++;
    if (!$condition) {
        $failures[] = $message;
    }
};
$section = static function (string $name): void {
    echo '[' . $name . "]\n";
};

register_shutdown_function(static function () use ($cacheDir): void {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($cacheDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }
    @rmdir($cacheDir);
});

$defaultConfig = Config::fromEnv();
$expectedCacheDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'cache';
$check($defaultConfig->cacheDir === $expectedCacheDir, '默认缓存目录应为项目 cache 文件夹');
$check($defaultConfig->caBundle === null, '默认不应指定 CA 证书包');
putenv('MKFAVICONFETCHER_CA_BUNDLE=/path/to/ca-bundle.crt');
$check(Config::fromEnv()->caBundle === '/path/to/ca-bundle.crt', 'CA 证书包环境变量未生效');
putenv('MKFAVICONFETCHER_CA_BUNDLE');
putenv('MKFAVICONFETCHER_CACHE_DIR=' . $cacheDir);

$config = Config::fromEnv();

$section('配置默认值');
$check($config->ttl === 2592000, '成功缓存默认应为 30 天');
$check($config->negativeTtl === 86400, '失败缓存默认应为 1 天');
$check($config->defaultFallback === '404', 'fallback 默认应为 404');
$check($config->defaultFallbackUrl === '', 'fallback_url 默认应为空');
$check($config->defaultText === '', 'text 默认应为空');
$check($config->defaultBackground === '', 'bg 默认应为空');
$check($config->defaultColor === '', 'color 默认应为空');
$check($config->defaultSize === 64, 'size 默认应为 64');

putenv('MKFAVICONFETCHER_DEFAULT_FALLBACK=letter');
putenv('MKFAVICONFETCHER_DEFAULT_FALLBACK_URL=https://cdn.example.com/default.png');
putenv('MKFAVICONFETCHER_DEFAULT_TEXT=站');
putenv('MKFAVICONFETCHER_DEFAULT_BG=#123456');
putenv('MKFAVICONFETCHER_DEFAULT_COLOR=#abcdef');
putenv('MKFAVICONFETCHER_DEFAULT_SIZE=48');
$customDefaults = Config::fromEnv();
$check($customDefaults->defaultFallback === 'text', 'fallback 默认值应支持别名');
$check($customDefaults->defaultFallbackUrl === 'https://cdn.example.com/default.png', 'fallback_url 默认值环境变量未生效');
$check($customDefaults->defaultText === '站', 'text 默认值环境变量未生效');
$check($customDefaults->defaultBackground === '#123456', 'bg 默认值环境变量未生效');
$check($customDefaults->defaultColor === '#abcdef', 'color 默认值环境变量未生效');
$check($customDefaults->defaultSize === 48, 'size 默认值环境变量未生效');
putenv('MKFAVICONFETCHER_DEFAULT_FALLBACK=invalid');
$check(Config::fromEnv()->defaultFallback === '404', '非法 fallback 默认值应回落到 404');
putenv('MKFAVICONFETCHER_DEFAULT_FALLBACK=letter');
putenv('MKFAVICONFETCHER_DEFAULT_SIZE=999');
$check(Config::fromEnv()->defaultSize === 256, 'size 默认值应限制在 16–256');
putenv('MKFAVICONFETCHER_DEFAULT_FALLBACK');
putenv('MKFAVICONFETCHER_DEFAULT_FALLBACK_URL');
putenv('MKFAVICONFETCHER_DEFAULT_TEXT');
putenv('MKFAVICONFETCHER_DEFAULT_BG');
putenv('MKFAVICONFETCHER_DEFAULT_COLOR');
putenv('MKFAVICONFETCHER_DEFAULT_SIZE');

$section('config.php 配置');
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0777, true);
}
$configFile = $cacheDir . DIRECTORY_SEPARATOR . 'config.php';
file_put_contents($configFile, "<?php\nreturn [\n    'fallback' => 'image',\n    'fallback_url' => 'https://example.com/file.png',\n    'text' => '文件',\n    'bg' => '#abcdef',\n    'color' => '#010203',\n    'size' => 72,\n];\n");
putenv('MKFAVICONFETCHER_CONFIG_FILE=' . $configFile);
$fileConfig = Config::fromEnv();
$check($fileConfig->defaultFallback === 'url', 'config.php fallback 别名未生效');
$check($fileConfig->defaultFallbackUrl === 'https://example.com/file.png', 'config.php fallback_url 未生效');
$check($fileConfig->defaultText === '文件', 'config.php text 未生效');
$check($fileConfig->defaultBackground === '#abcdef', 'config.php bg 未生效');
$check($fileConfig->defaultColor === '#010203', 'config.php color 未生效');
$check($fileConfig->defaultSize === 72, 'config.php size 未生效');

putenv('MKFAVICONFETCHER_DEFAULT_TEXT=环境变量');
$check(Config::fromEnv()->defaultText === '环境变量', '环境变量应覆盖 config.php');
putenv('MKFAVICONFETCHER_DEFAULT_TEXT');

file_put_contents($configFile, implode("\n", [
    '<?php',
    'return [',
    "    'cache_dir' => '" . $cacheDir . "/custom-cache',",
    "    'ttl' => 123,",
    "    'negative_ttl' => 3600,",
    "    'stale_ttl' => 7200,",
    "    'timeout' => 9,",
    "    'max_redirects' => 7,",
    "    'max_image_bytes' => 4096,",
    "    'max_html_bytes' => 8192,",
    "    'max_candidates' => 6,",
    "    'allowed_ports' => [8080, 8443],",
    "    'allow_private_hosts' => true,",
    "    'user_agent' => 'ConfigAgent',",
    "    'ca_bundle' => '/tmp/ca.pem',",
    "    'prune_probability' => 0.25,",
    "    'refresh_token' => 'refresh-from-file',",
    "    'debug_token' => 'debug-from-file',",
    '];',
    '',
]));
putenv('MKFAVICONFETCHER_CACHE_DIR');
$fullFileConfig = Config::fromEnv();
$check($fullFileConfig->cacheDir === $cacheDir . '/custom-cache', 'config.php cache_dir 未生效');
$check($fullFileConfig->ttl === 123, 'config.php ttl 未生效');
$check($fullFileConfig->negativeTtl === 3600, 'config.php negative_ttl 未生效');
$check($fullFileConfig->staleTtl === 7200, 'config.php stale_ttl 未生效');
$check($fullFileConfig->timeout === 9, 'config.php timeout 未生效');
$check($fullFileConfig->maxRedirects === 7, 'config.php max_redirects 未生效');
$check($fullFileConfig->maxImageBytes === 4096, 'config.php max_image_bytes 未生效');
$check($fullFileConfig->maxHtmlBytes === 8192, 'config.php max_html_bytes 未生效');
$check($fullFileConfig->maxCandidates === 6, 'config.php max_candidates 未生效');
$check($fullFileConfig->allowedPorts === [8080, 8443], 'config.php allowed_ports 未生效');
$check($fullFileConfig->allowPrivateHosts === true, 'config.php allow_private_hosts 未生效');
$check($fullFileConfig->userAgent === 'ConfigAgent', 'config.php user_agent 未生效');
$check($fullFileConfig->caBundle === '/tmp/ca.pem', 'config.php ca_bundle 未生效');
$check($fullFileConfig->pruneProbability === 0.25, 'config.php prune_probability 未生效');
$check($fullFileConfig->refreshToken === 'refresh-from-file', 'config.php refresh_token 未生效');
$check($fullFileConfig->debugToken === 'debug-from-file', 'config.php debug_token 未生效');
putenv('MKFAVICONFETCHER_CACHE_DIR=' . $cacheDir);

putenv('MKFAVICONFETCHER_TTL=456');
$check(Config::fromEnv()->ttl === 456, '环境变量应覆盖 config.php 的 ttl');
putenv('MKFAVICONFETCHER_TTL');

file_put_contents($configFile, "<?php\nreturn ['allowed_ports' => '80, 443,abc', 'allow_private_hosts' => false, 'prune_probability' => 2];\n");
$coercedConfig = Config::fromEnv();
$check($coercedConfig->allowedPorts === [80, 443], 'config.php allowed_ports 字符串应被过滤');
$check($coercedConfig->allowPrivateHosts === false, 'config.php allow_private_hosts 应支持 false');
$check($coercedConfig->pruneProbability === 1.0, 'config.php prune_probability 应限制在 0–1');

file_put_contents($configFile, "<?php\nreturn ['defaults' => ['size' => 80, 'MKFAVICONFETCHER_DEFAULT_BG' => '#fff']];\n");
$nestedConfig = Config::fromEnv();
$check($nestedConfig->defaultSize === 80, 'config.php defaults 节点未生效');
$check($nestedConfig->defaultBackground === '#fff', 'config.php 环境变量形式键名未生效');

file_put_contents($configFile, "<?php\nreturn 'invalid';\n");
$check(Config::fromEnv()->defaultFallback === '404', 'config.php 返回值非数组时应忽略');
putenv('MKFAVICONFETCHER_CONFIG_FILE=' . $cacheDir . DIRECTORY_SEPARATOR . 'absent-config.php');

$section('URL 安全与重定向');
$check(UrlSafety::normalize('example.com/a?b=1', $config) === 'https://example.com/a?b=1', 'URL 规范化失败');
$check(UrlSafety::normalize('https://example.com/a/../b', $config) === 'https://example.com/b', 'URL 路径点段未折叠');
$check(UrlSafety::normalize('http://example.com:8080/', $config) === null, '非允许端口未被拒绝');
$check(!UrlSafety::isSafeHost('127.0.0.1', $config), '回环地址未被拦截');
$check(!UrlSafety::isSafeHost('10.0.0.1', $config), '私网地址未被拦截');
$check(!UrlSafety::isSafeHost('169.254.169.254', $config), '链路本地地址未被拦截');
$check(!UrlSafety::isSafeHost('[::1]', $config), 'IPv6 回环地址未被拦截');
$check(UrlSafety::isSafeHost('example.com', $config), '公网域名被误拦截');
$check(
    UrlSafety::resolveLocation('https://example.com/a/b', '../favicon.ico', $config) === 'https://example.com/favicon.ico',
    '相对重定向解析失败'
);
$check(
    UrlSafety::resolveLocation('https://example.com/a/', '//cdn.example.com/icon.png', $config) === 'https://cdn.example.com/icon.png',
    '协议相对重定向解析失败'
);
$check(
    UrlSafety::resolveLocation('https://example.com/a/b', '/x/../favicon.ico', $config) === 'https://example.com/favicon.ico',
    '绝对路径重定向点段未折叠'
);
$check(
    UrlSafety::resolveLocation('https://example.com/a/b', '#top', $config) === 'https://example.com/a/b',
    '纯 fragment 重定向解析失败'
);

$section('HTML 解析');
$candidates = HtmlParser::candidates(
    '<html><head><link rel="apple-touch-icon" href="/apple.png" type="image/png" sizes="180x180">'
    . '<link rel="icon" href="/favicon.ico" type="image/x-icon"></head></html>',
    'https://example.com/a/b',
    $config
);
$check(($candidates[0] ?? '') === 'https://example.com/apple.png', 'apple-touch-icon 未优先');
$check(in_array('https://example.com/favicon.ico', $candidates, true), '普通 icon 未解析');
$check(in_array('https://example.com/favicon.ico', HtmlParser::candidates('<html></html>', 'https://example.com/a/', $config), true), '默认 favicon.ico 未补充');

$section('图片类型识别');
$check(ImageInspector::detect("\x89PNG\r\n\x1A\n" . str_repeat("\x00", 24), []) === 'image/png', 'PNG 识别失败');
$check(ImageInspector::detect("\xFF\xD8\xFF\xE0" . str_repeat("\x00", 24), []) === 'image/jpeg', 'JPEG 识别失败');
$check(ImageInspector::detect('<svg onload="alert(1)"><rect/></svg>', ['content-type' => 'image/svg+xml']) === null, '危险 SVG 未被拒绝');
$check(ImageInspector::detect('<svg xmlns:svg="http://www.w3.org/2000/svg"><svg:script>alert(1)</svg:script></svg>', []) === null, '带命名空间的脚本未被拒绝');
$check(ImageInspector::detect('<svg><a href="java&#x73;cript:alert(1)">x</a></svg>', []) === null, '实体编码的脚本链接未被拒绝');
$check(ImageInspector::detect('<html><body>not an image</body></html>', ['content-type' => 'image/png']) === null, '非图片内容被 Content-Type 误判');
$check(ImageInspector::detect('<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>', ['content-type' => 'image/svg+xml']) === 'image/svg+xml', '安全 SVG 被拒绝');

$section('文字 SVG 生成');
$svg = SvgIconGenerator::generate('社区', 48, '#abc', null);
$check(strpos($svg, '<svg') === 0, 'SVG 根元素错误');
$check(strpos($svg, 'width="48"') !== false, 'SVG 尺寸错误');
$check(strpos($svg, 'fill="#aabbcc"') !== false, '三位颜色未展开');
$check(strpos($svg, '社') !== false, '中文首字母提取失败');
$check(strpos(SvgIconGenerator::generate('<script>', 32, null, null), '&lt;') !== false, 'SVG 文本未转义');
$check(strpos(SvgIconGenerator::generate('<script>', 32, null, null), '<script') === false, 'SVG 含脚本标签');
$check((bool) preg_match('/fill="#[0-9a-f]{6}"/', SvgIconGenerator::generate('abc', 32, null, null)), '默认调色板颜色异常');

$section('伪静态地址');
$payload = StaticUrl::encode([
    'url' => 'https://example.com/a?b=1',
    'fallback' => 'text',
    'text' => '社区',
    'size' => '32',
    'bg' => '#198456',
    'v' => '2',
]);
$check($payload !== '' && (bool) preg_match('/^[A-Za-z0-9_-]+$/', $payload), '伪静态 payload 不是 URL 安全 Base64');
$decoded = StaticUrl::decode($payload);
$check(is_array($decoded), '伪静态 payload 无法解码');
$check(($decoded['url'] ?? '') === 'https://example.com/a?b=1', '伪静态 url 解码错误');
$check(($decoded['text'] ?? '') === '社区', '伪静态中文解码错误');
$check(($decoded['size'] ?? '') === '32', '伪静态 size 解码错误');
$check(($decoded['v'] ?? '') === '2', '伪静态缓存版本解码错误');
$check(StaticUrl::payloadFromPath(StaticUrl::path($payload)) === $payload, '伪静态路径解析失败');
$check(StaticUrl::decode('bad!!') === null, '非法 payload 未被拒绝');
$injected = rtrim(strtr(base64_encode('{"u":"https://example.com","debug":"1"}'), '+/', '-_'), '=');
$check(StaticUrl::decode($injected) === null, '未知参数未被拒绝');
$check(StaticUrl::encode([]) === '', '缺少 url 时不应生成静态地址');

$section('极简伪静态地址');
$check(StaticUrl::urlFromRequestUri('/get/http://example.com') === 'http://example.com', '极简 http 路径解析失败');
$check(
    StaticUrl::urlFromRequestUri('/get/https://example.com/a/b?x=1') === 'https://example.com/a/b?x=1',
    '极简 https 路径与查询串解析失败'
);
$check(
    StaticUrl::urlFromRequestUri('/get/https%3A%2F%2Fexample.com%2Fa%3Fx%3D1') === 'https://example.com/a?x=1',
    '极简路径百分号解码失败'
);
$check(StaticUrl::urlFromRequestUri('/get/http://example.com/#top') === 'http://example.com/', '极简路径 fragment 未去除');
$check(StaticUrl::urlFromRequestUri('/get/ftp://example.com') === null, '非 http(s) 协议被误识别');
$check(StaticUrl::urlFromRequestUri('/get/example.com') === 'https://example.com', '极简无协议域名解析失败');
$check(
    StaticUrl::urlFromRequestUri('/get/example.com/a/b?x=1') === 'https://example.com/a/b?x=1',
    '极简无协议域名路径解析失败'
);
$check(StaticUrl::urlFromRequestUri('/get///example.com') === 'https://example.com', '协议相对路径解析失败');
$check(StaticUrl::urlFromRequestUri('/example.com') === null, '缺少极简前缀的路径被误识别');
$check(StaticUrl::urlFromRequestUri(StaticUrl::path($payload)) === null, '完整参数版路径被误识别为极简版');
$check(StaticUrl::urlFromRequestUri('/index.php?url=https://example.com') === null, '普通接口路径被误识别');
$check(StaticUrl::urlFromValue('localhost') === 'https://localhost', 'localhost 未默认使用 https');
$check(StaticUrl::urlFromValue('example.com:abc') === null, '无协议域名的非法端口未被拒绝');
$check(StaticUrl::urlFromValue('::1') === null, '未加方括号的 IPv6 被误识别');
$check(StaticUrl::urlFromValue('[::1]:80') === 'https://[::1]:80', '带方括号的 IPv6 解析失败');
$check(StaticUrl::urlFromRequestUri('/get/favicon.ico') === null, 'favicon.ico 被误识别为目标网址');
$check(StaticUrl::urlFromRequestUri('/get/cache/foo') === null, '项目目录被误识别为目标网址');
$check(StaticUrl::urlFromValue('http://example.com/a%20b') === 'http://example.com/a%20b', '已解码目标网址被二次解码');
$check(StaticUrl::urlFromValue('ftp://example.com') === null, '已解码的非 http(s) 网址被误识别');

$section('缓存读写');
$cache = new Cache($config);
$key = $cache->key(['case' => 'fresh']);
$cache->write($key, ['status' => 200, 'contentType' => 'image/png'], 'body', 60, 120);
$entry = $cache->read($key);
$check($entry !== null && $entry['fresh'] && $entry['body'] === 'body', '缓存读写失败');
$check($entry !== null && $entry['staleUntil'] - $entry['createdAt'] === 180, '自定义陈旧窗口应在过期后生效');
$check($entry !== null && $entry['staleUntil'] - $entry['expiresAt'] === 120, '过期后的陈旧窗口长度错误');
$staleKey = $cache->key(['case' => 'stale']);
$cache->write($staleKey, ['status' => 200, 'contentType' => 'image/png'], 'old', -1, 5);
$staleEntry = $cache->read($staleKey);
$check($staleEntry !== null && !$staleEntry['fresh'] && $staleEntry['stale'], '陈旧缓存标记错误');

putenv('MKFAVICONFETCHER_PRUNE_PROBABILITY=1');
$pruneCache = new Cache(Config::fromEnv());
$survivorKey = $cache->key(['case' => 'prune-fresh']);
$pruneCache->write($survivorKey, ['status' => 200], 'keep', 600, 60);
$survivorPath = $config->cacheDir . '/' . substr($survivorKey, 0, 2) . '/' . $survivorKey . '.cache';
touch($survivorPath, time() - 9 * 86400);
$expiredKey = $cache->key(['case' => 'prune-expired']);
$pruneCache->write($expiredKey, ['status' => 200], 'drop', -10, 5);
$expiredPath = $config->cacheDir . '/' . substr($expiredKey, 0, 2) . '/' . $expiredKey . '.cache';
touch($expiredPath, time() - 9 * 86400);
$lockPath = dirname($survivorPath) . '/old.lock';
file_put_contents($lockPath, '');
touch($lockPath, time() - 7200);
$pruneCache->write($cache->key(['case' => 'prune-trigger']), ['status' => 200], 'trigger', 60, 10);
$check(file_exists($survivorPath), '未过期缓存被清理误删');
$check(!file_exists($expiredPath), '过期缓存未被清理');
$check(!file_exists($lockPath), '陈旧锁文件未被清理');
putenv('MKFAVICONFETCHER_PRUNE_PROBABILITY');

$section('服务层兜底与缓存');
$makeRequest = static function (array $query, ?Config $source = null) use ($config): Request {
    $_GET = $query;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    return Request::fromGlobals($source ?? $config);
};
$service = new Fetcher($config);

$textResult = $service->handle($makeRequest([
    'url' => 'http://127.0.0.1/',
    'fallback' => 'text',
    'text' => '社区',
    'size' => '48',
    'bg' => '#123456',
]));
$check($textResult->status === 200, '文字兜底状态错误');
$check($textResult->source === 'fallback-text', '文字兜底来源错误');
$check(strpos($textResult->body, 'width="48"') !== false, '文字兜底尺寸错误');
$check(strpos($textResult->body, 'fill="#123456"') !== false, '文字兜底颜色错误');
$check($textResult->cacheState === 'MISS', '首次请求缓存状态错误');

$hitResult = $service->handle($makeRequest([
    'url' => 'http://127.0.0.1/',
    'fallback' => 'text',
    'text' => '社区',
    'size' => '48',
    'bg' => '#123456',
]));
$check($hitResult->cacheState === 'HIT', '重复请求未命中缓存');
$check($hitResult->body === $textResult->body, '缓存内容与首次结果不一致');
$check($hitResult->expiresAt - $hitResult->createdAt === 2592000, '成功结果缓存时间不是 30 天');

$notFound = $service->handle($makeRequest(['url' => 'http://127.0.0.1/']));
$check($notFound->status === 404, '默认 404 兜底状态错误');
$check($notFound->expiresAt - $notFound->createdAt === 86400, '失败结果缓存时间不是 1 天');

$chained = $service->handle($makeRequest([
    'url' => 'http://127.0.0.1/',
    'fallback' => 'url',
    'fallback_url' => 'http://127.0.0.1/default.png',
    'text' => '备',
]));
$check($chained->status === 200 && $chained->source === 'fallback-text', '指定图片失败后未回退到文字图标');

$section('可配置的默认参数');
$defaultRequest = $makeRequest(['url' => 'https://example.com'], $customDefaults);
$check($defaultRequest->fallback === 'text', '未传 fallback 时应使用配置默认值');
$check($defaultRequest->fallbackUrl === 'https://cdn.example.com/default.png', '未传 fallback_url 时应使用配置默认值');
$check($defaultRequest->text === '站', '未传 text 时应使用配置默认值');
$check($defaultRequest->background === '#123456', '未传 bg 时应使用配置默认值');
$check($defaultRequest->color === '#abcdef', '未传 color 时应使用配置默认值');
$check($defaultRequest->size === 48, '未传 size 时应使用配置默认值');

$overrideRequest = $makeRequest([
    'url' => 'https://example.com',
    'fallback' => '404',
    'fallback_url' => '',
    'text' => '显式',
    'bg' => '',
    'color' => '#010203',
    'size' => '96',
], $customDefaults);
$check($overrideRequest->fallback === '404', '显式 fallback 应覆盖默认值');
$check($overrideRequest->fallbackUrl === '', '显式空 fallback_url 应覆盖默认值');
$check($overrideRequest->text === '显式', '显式 text 应覆盖默认值');
$check($overrideRequest->background === null, '显式空 bg 应覆盖默认值');
$check($overrideRequest->color === '#010203', '显式 color 应覆盖默认值');
$check($overrideRequest->size === 96, '显式 size 应覆盖默认值');

$invalidFallback = $makeRequest(['url' => 'https://example.com', 'fallback' => 'invalid'], $customDefaults);
$check($invalidFallback->fallback === 'text', '非法 fallback 应使用配置默认值');
$invalidSize = $makeRequest(['url' => 'https://example.com', 'size' => 'invalid'], $customDefaults);
$check($invalidSize->size === 48, '非法 size 应使用配置默认值');

$defaultPayload = StaticUrl::encode([
    'url' => 'https://example.com',
    'fallback' => 'text',
    'fallback_url' => 'https://cdn.example.com/default.png',
    'text' => '站',
    'bg' => '#123456',
    'color' => '#abcdef',
    'size' => '48',
], $customDefaults);
$defaultDecoded = StaticUrl::decode($defaultPayload);
$check(
    is_array($defaultDecoded)
    && !isset($defaultDecoded['fallback'])
    && !isset($defaultDecoded['fallback_url'])
    && !isset($defaultDecoded['text'])
    && !isset($defaultDecoded['bg'])
    && !isset($defaultDecoded['color'])
    && !isset($defaultDecoded['size']),
    '伪静态应省略与默认值相同的参数'
);

$overridePayload = StaticUrl::encode([
    'url' => 'https://example.com',
    'fallback' => '404',
    'text' => '别',
    'bg' => '#010203',
    'color' => '#fedcba',
    'size' => '96',
], $customDefaults);
$overrideDecoded = StaticUrl::decode($overridePayload);
$check(
    ($overrideDecoded['fallback'] ?? '') === '404'
    && ($overrideDecoded['text'] ?? '') === '别'
    && ($overrideDecoded['bg'] ?? '') === '#010203'
    && ($overrideDecoded['color'] ?? '') === '#fedcba'
    && ($overrideDecoded['size'] ?? '') === '96',
    '伪静态应编码与默认值不同的参数'
);

$defaultService = new Fetcher($customDefaults);
$defaultResult = $defaultService->handle($makeRequest(['url' => 'http://127.0.0.1/'], $customDefaults));
$check(
    $defaultResult->status === 200
    && $defaultResult->source === 'fallback-text'
    && strpos($defaultResult->body, '站') !== false
    && strpos($defaultResult->body, 'width="48"') !== false
    && strpos($defaultResult->body, 'fill="#123456"') !== false
    && strpos($defaultResult->body, 'fill="#abcdef"') !== false,
    '服务端默认参数应在抓取失败时生效'
);

echo "\n";
if ($failures) {
    echo 'FAIL ' . count($failures) . '/' . $checks . ":\n- " . implode("\n- ", $failures) . "\n";
    exit(1);
}

echo "PASS {$checks} checks\n";
