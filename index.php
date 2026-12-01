<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
header_remove('X-Powered-By');

require __DIR__ . '/autoload.php';

use MkFaviconFetcher\Config;
use MkFaviconFetcher\Fetcher;
use MkFaviconFetcher\Request;
use MkFaviconFetcher\StaticUrl;

function mkfaviconfetcher_render_intro(Config $config): void
{
    http_response_code(200);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'unsafe-inline'; script-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'");

    $template = <<<'HTML'
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MkFaviconFetcher</title>
<style>
:root {
    --bg: #f5f7fb;
    --card: #ffffff;
    --ink: #172033;
    --muted: #667085;
    --line: #e4e7ec;
    --brand: #4f46e5;
    --brand-soft: #eef2ff;
    --ok: #067647;
    --radius: 18px;
}
* { box-sizing: border-box; }
body {
    margin: 0;
    min-height: 100vh;
    color: var(--ink);
    background:
        radial-gradient(900px 420px at 12% -10%, #dbeafe 0%, transparent 60%),
        radial-gradient(760px 380px at 100% 0%, #ede9fe 0%, transparent 58%),
        var(--bg);
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Microsoft YaHei", "PingFang SC", sans-serif;
    line-height: 1.6;
}
.wrap { width: min(1080px, calc(100% - 40px)); margin: 0 auto; padding: 56px 0 64px; }
.hero { margin-bottom: 28px; }
.eyebrow {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 12px; border-radius: 999px;
    background: var(--brand-soft); color: var(--brand);
    font-size: 13px; font-weight: 700; letter-spacing: .04em;
}
h1 { margin: 18px 0 10px; font-size: clamp(30px, 5vw, 46px); line-height: 1.15; letter-spacing: -.03em; }
.lead { max-width: 760px; margin: 0; color: var(--muted); font-size: 17px; }
.stats { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
.stat {
    background: rgba(255,255,255,.78); border: 1px solid var(--line);
    border-radius: 999px; padding: 8px 14px; font-size: 13px; color: var(--muted);
}
.stat strong { color: var(--ink); }
.card {
    background: var(--card); border: 1px solid var(--line);
    border-radius: var(--radius); box-shadow: 0 18px 45px rgba(16,24,40,.06);
    padding: 26px; margin-bottom: 22px;
}
.card h2 { margin: 0 0 6px; font-size: 21px; }
.card .hint { margin: 0 0 20px; color: var(--muted); font-size: 14px; }
.try-grid { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(260px, .75fr); gap: 26px; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.field { display: flex; flex-direction: column; gap: 6px; }
.field.wide { grid-column: 1 / -1; }
label { font-size: 13px; font-weight: 650; }
input, select {
    width: 100%; min-height: 42px; padding: 9px 12px;
    border: 1px solid var(--line); border-radius: 11px;
    background: #fff; color: var(--ink); font: inherit; font-size: 14px;
}
input:focus, select:focus { outline: 3px solid rgba(79,70,229,.18); border-color: var(--brand); }
button {
    grid-column: 1 / -1; border: 0; border-radius: 11px;
    padding: 12px 18px; background: var(--brand); color: #fff;
    font: inherit; font-weight: 700; cursor: pointer;
    box-shadow: 0 10px 24px rgba(79,70,229,.24);
}
button:hover { filter: brightness(1.06); }
.preview {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    min-height: 248px; border-radius: 14px; border: 1px dashed var(--line);
    background: linear-gradient(180deg, #fafbff, #f2f4f9); padding: 20px; text-align: center;
}
.preview img { width: 72px; height: 72px; border-radius: 16px; box-shadow: 0 8px 20px rgba(16,24,40,.12); }
.preview p { margin: 14px 0 0; color: var(--muted); font-size: 13px; }
.url-box { margin-top: 14px; width: 100%; }
.url-box span { display: block; font-size: 12px; color: var(--muted); margin-bottom: 5px; }
code, pre {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 12.5px;
}
.url-box code { display: block; padding: 10px; border-radius: 10px; background: #0f172a; color: #e2e8f0; word-break: break-all; }
.two-col { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; }
pre { margin: 0; padding: 16px; border-radius: 12px; background: #0f172a; color: #e2e8f0; overflow-x: auto; white-space: pre-wrap; word-break: break-word; }
table { width: 100%; border-collapse: collapse; font-size: 14px; }
th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
th { color: var(--muted); font-weight: 650; width: 150px; }
td code { color: var(--brand); }
.badge { display: inline-block; padding: 2px 8px; border-radius: 999px; background: var(--brand-soft); color: var(--brand); font-size: 12px; font-weight: 700; }
.ok { color: var(--ok); }
footer { color: var(--muted); font-size: 13px; text-align: center; }
@media (max-width: 780px) {
    .try-grid, .two-col { grid-template-columns: 1fr; }
    .form-grid { grid-template-columns: 1fr; }
    .wrap { padding-top: 34px; }
}
</style>
</head>
<body>
<main class="wrap">
    <header class="hero">
        <span class="eyebrow">PHP · MkFaviconFetcher</span>
        <h1>MkFaviconFetcher</h1>
        <p class="lead">给站内链接配上站点图标。自动发现 favicon、跟随重定向、按内容校验图片类型，并把结果缓存起来；抓不到时可按你的规则返回 404、指定图片或文字 SVG。</p>
        <div class="stats">
            <span class="stat">成功缓存 <strong>{{TTL_DAYS}} 天</strong></span>
            <span class="stat">失败缓存 <strong>{{NEG_TTL_DAYS}} 天</strong></span>
            <span class="stat">最多尝试 <strong>{{MAX_CANDIDATES}} 个</strong>候选</span>
            <span class="stat">单次超时 <strong>{{TIMEOUT}} 秒</strong></span>
        </div>
    </header>

    <section class="card">
        <h2>试一下</h2>
        <p class="hint">填写后点击生成，下方会直接预览接口返回的图片，不会离开本页。</p>
        <div class="try-grid">
            <form class="form-grid" id="try-form">
                <div class="field wide">
                    <label for="url">目标网址</label>
                    <input id="url" type="url" placeholder="https://example.com" required>
                </div>
                <div class="field">
                    <label for="fallback">抓不到时</label>
                    <select id="fallback">
                        <option value="text"{{FALLBACK_TEXT_SELECTED}}>生成文字图标</option>
                        <option value="404"{{FALLBACK_404_SELECTED}}>返回 404</option>
                        <option value="url"{{FALLBACK_URL_SELECTED}}>使用指定图片</option>
                    </select>
                </div>
                <div class="field">
                    <label for="size">图标尺寸</label>
                    <input id="size" type="number" min="16" max="256" value="{{DEFAULT_SIZE_ATTR}}">
                </div>
                <div class="field" id="text-field">
                    <label for="text">图标文字</label>
                    <input id="text" type="text" value="{{DEFAULT_TEXT_ATTR}}" placeholder="留空则取域名首字母" maxlength="32">
                </div>
                <div class="field" id="fallback-url-field" hidden>
                    <label for="fallback-url">默认图片地址</label>
                    <input id="fallback-url" type="url" value="{{DEFAULT_FALLBACK_URL_ATTR}}" placeholder="https://cdn.example.com/default.png">
                </div>
                <div class="field">
                    <label for="bg">背景色</label>
                    <input id="bg" type="color" value="{{DEFAULT_BG_FORM_ATTR}}">
                </div>
                <div class="field">
                    <label for="color">文字颜色</label>
                    <input id="color" type="color" value="{{DEFAULT_COLOR_FORM_ATTR}}">
                </div>
                <div class="field">
                    <label for="version">缓存版本 v</label>
                    <input id="version" type="text" placeholder="改值可刷新 CDN" maxlength="32">
                </div>
                <button type="submit">生成预览</button>
            </form>
            <div>
                <div class="preview">
                    <img id="preview-img" alt="接口返回的图标" hidden>
                    <p id="preview-hint">填入网址后即可预览</p>
                </div>
                <div class="url-box">
                    <span>普通接口地址</span>
                    <code id="generated-url">—</code>
                </div>
                <div class="url-box">
                    <span>伪静态地址（推荐给 CDN，按 Path 缓存）</span>
                    <code id="generated-static-url">—</code>
                </div>
                <p class="hint" style="margin: 12px 0 0">极简形式使用独立路径 <code>/get/https://example.com</code> 或 <code>/get/example.com</code>，只传目标网址。</p>
            </div>
        </div>
    </section>

    <div class="two-col">
        <section class="card">
            <h2>常用示例</h2>
            <p class="hint">直接把下面的地址放进 <code>&lt;img src&gt;</code>。</p>
            <pre>&lt;!-- 抓不到就 404 --&gt;
&lt;img src="/index.php?url=https://example.com" width="16" height="16"&gt;

&lt;!-- 抓不到就用站点默认图 --&gt;
&lt;img src="/index.php?url=https://example.com&amp;fallback=url&amp;fallback_url=https%3A%2F%2Fcdn.example.com%2Fdefault.png"&gt;

&lt;!-- 抓不到就生成文字 SVG --&gt;
&lt;img src="/index.php?url=https://example.com&amp;fallback=text&amp;text=%E7%A4%BE%E5%8C%BA&amp;size=32"&gt;

&lt;!-- CDN 友好：参数编码在 Path 中，无查询串 --&gt;
&lt;img src="{{SAMPLE_STATIC_URL}}" width="32" height="32"&gt;

&lt;!-- 极简伪静态：目标网址写在 /get/ 之后（仅支持 url） --&gt;
&lt;img src="/get/https://example.com" width="32" height="32"&gt;

&lt;!-- 极简伪静态也可以省略协议，默认按 https 处理 --&gt;
&lt;img src="/get/example.com" width="32" height="32"&gt;</pre>
        </section>

        <section class="card">
            <h2>参数</h2>
            <p class="hint">所有参数都通过 GET 传入；<code>token</code> 不参与缓存 key。这些参数的默认值可由环境变量或项目根目录 <code>config.php</code> 指定。</p>
            <table>
                <tr><th>url</th><td>必填。目标站点或直接的图片地址。</td></tr>
                <tr><th>fallback</th><td><code>404</code> / <code>url</code> / <code>text</code>，默认 <code>{{DEFAULT_FALLBACK_DISPLAY}}</code>。</td></tr>
                <tr><th>fallback_url</th><td><code>fallback=url</code> 时的图片地址，默认 <code>{{DEFAULT_FALLBACK_URL_DISPLAY}}</code>。</td></tr>
                <tr><th>text</th><td>文字图标内容，只取第一个字符；默认 <code>{{DEFAULT_TEXT_DISPLAY}}</code>。</td></tr>
                <tr><th>bg</th><td>十六进制颜色，如 <code>#198456</code>；默认 <code>{{DEFAULT_BG_DISPLAY}}</code>。</td></tr>
                <tr><th>color</th><td>文字颜色，格式同上；默认 <code>{{DEFAULT_COLOR_DISPLAY}}</code>。</td></tr>
                <tr><th>size</th><td>16–256，默认 <code>{{DEFAULT_SIZE_DISPLAY}}</code>。</td></tr>
                <tr><th>debug / refresh</th><td>需配合服务端令牌 <code>token</code>。</td></tr>
            </table>
        </section>
    </div>

    <section class="card">
        <h2>响应与缓存</h2>
        <p class="hint">这些响应头方便你确认结果来自哪里，以及是否命中缓存。</p>
        <table>
            <tr><th>X-MkFaviconFetcher-Source</th><td><code>direct</code>、<code>discovered</code>、<code>fallback-url</code>、<code>fallback-text</code>、<code>error</code></td></tr>
            <tr><th>X-MkFaviconFetcher-Cache</th><td><code>HIT</code>、<code>MISS</code>、<code>STALE</code>、<code>BYPASS</code>、<code>OFF</code></td></tr>
            <tr><th>缓存校验</th><td><code>ETag</code>、<code>Last-Modified</code>、<code>Expires</code>；带 <code>If-None-Match</code> 命中时返回 <code class="ok">304</code>。</td></tr>
            <tr><th>SVG 安全</th><td><code>Content-Security-Policy</code> 与 <code>X-Content-Type-Options: nosniff</code>。</td></tr>
        </table>
    </section>

    <footer>无参数访问此页面即显示介绍；带上 <code>url</code> 参数时返回图片或 JSON。</footer>
</main>

<script>
(function () {
    var DEFAULT_FALLBACK = {{DEFAULT_FALLBACK_JSON}};
    var DEFAULT_FALLBACK_URL = {{DEFAULT_FALLBACK_URL_JSON}};
    var DEFAULT_TEXT = {{DEFAULT_TEXT_JSON}};
    var DEFAULT_SIZE = {{DEFAULT_SIZE_JSON}};
    var DEFAULT_BG_FORM = {{DEFAULT_BG_FORM_JSON}};
    var DEFAULT_COLOR_FORM = {{DEFAULT_COLOR_FORM_JSON}};

    var form = document.getElementById('try-form');
    var fallback = document.getElementById('fallback');
    var urlInput = document.getElementById('url');
    var textInput = document.getElementById('text');
    var fallbackUrlInput = document.getElementById('fallback-url');
    var sizeInput = document.getElementById('size');
    var bgInput = document.getElementById('bg');
    var colorInput = document.getElementById('color');
    var textField = document.getElementById('text-field');
    var fallbackUrlField = document.getElementById('fallback-url-field');
    var preview = document.getElementById('preview-img');
    var previewHint = document.getElementById('preview-hint');
    var versionInput = document.getElementById('version');
    var generated = document.getElementById('generated-url');
    var generatedStatic = document.getElementById('generated-static-url');

    function syncFields() {
        var mode = fallback.value;
        fallbackUrlField.hidden = mode !== 'url';
        textField.hidden = mode === '404';
    }

    function collectParams() {
        var params = { url: urlInput.value.trim(), fallback: fallback.value };
        if (fallback.value === 'url') {
            var fallbackValue = fallbackUrlInput.value.trim();
            if (fallbackValue !== '' && fallbackValue !== DEFAULT_FALLBACK_URL) {
                params.fallback_url = fallbackValue;
            }
        }
        var text = textInput.value.trim();
        if (fallback.value !== '404' && text !== '' && text !== DEFAULT_TEXT) {
            params.text = text;
        }
        var size = sizeInput.value.trim();
        if (size !== '' && Number(size) !== DEFAULT_SIZE) {
            params.size = size;
        }
        var bg = bgInput.value.trim();
        if (bg !== '' && bg.toLowerCase() !== DEFAULT_BG_FORM.toLowerCase()) {
            params.bg = bg;
        }
        var color = colorInput.value.trim();
        if (color !== '' && color.toLowerCase() !== DEFAULT_COLOR_FORM.toLowerCase()) {
            params.color = color;
        }
        var version = versionInput.value.trim();
        if (version !== '') {
            params.v = version;
        }
        return params;
    }

    function buildQueryUrl(params) {
        var target = new URL('index.php', window.location.href);
        Object.keys(params).forEach(function (key) {
            if (key !== 'v' && params[key] !== '') {
                target.searchParams.set(key, params[key]);
            }
        });
        return target.toString();
    }

    function base64UrlEncode(text) {
        var binary = '';
        if (typeof TextEncoder !== 'undefined') {
            var bytes = new TextEncoder().encode(text);
            for (var i = 0; i < bytes.length; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
        } else {
            binary = unescape(encodeURIComponent(text));
        }
        return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    function buildStaticUrl(params) {
        var data = { u: params.url };
        if (params.fallback && params.fallback !== DEFAULT_FALLBACK) {
            data.f = params.fallback;
        }
        if (params.fallback_url && params.fallback_url !== DEFAULT_FALLBACK_URL) {
            data.fu = params.fallback_url;
        }
        if (params.text) {
            data.t = params.text;
        }
        if (params.size) {
            data.s = params.size;
        }
        if (params.bg) {
            data.b = params.bg;
        }
        if (params.color) {
            data.c = params.color;
        }
        if (params.v) {
            data.v = params.v;
        }
        var payload = base64UrlEncode(JSON.stringify(data));
        return new URL('static/v1.' + payload + '.svg', window.location.href).toString();
    }

    fallback.addEventListener('change', syncFields);
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (urlInput.value.trim() === '') {
            return;
        }
        var params = collectParams();
        generated.textContent = buildQueryUrl(params);
        generatedStatic.textContent = buildStaticUrl(params);
        preview.src = generated.textContent;
        preview.hidden = false;
        previewHint.textContent = '预览使用普通地址；上方伪静态地址适合交给 CDN 缓存';
    });
    syncFields();
})();
</script>
</body>
</html>
HTML;

    $sampleStatic = StaticUrl::path(StaticUrl::encode([
        'url' => 'https://example.com',
        'fallback' => 'text',
        'text' => '社区',
        'size' => '32',
    ], $config));

    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $display = static fn (string $value): string => $value === '' ? '空' : $value;
    $selected = static fn (string $value): string => $config->defaultFallback === $value ? ' selected' : '';
    $colorInputValue = static function (string $value, string $fallback): string {
        $hex = strtolower(ltrim($value, '#'));
        if (preg_match('/^([0-9a-f])([0-9a-f])([0-9a-f])$/', $hex, $match)) {
            $hex = $match[1] . $match[1] . $match[2] . $match[2] . $match[3] . $match[3];
        }
        return preg_match('/^[0-9a-f]{6}$/', $hex) ? '#' . $hex : $fallback;
    };
    $bgForm = $colorInputValue($config->defaultBackground, '#4f46e5');
    $colorForm = $colorInputValue($config->defaultColor, '#ffffff');
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

    $html = strtr($template, [
        '{{TTL_DAYS}}' => (string) (int) round($config->ttl / 86400),
        '{{NEG_TTL_DAYS}}' => (string) (int) round($config->negativeTtl / 86400),
        '{{MAX_CANDIDATES}}' => (string) $config->maxCandidates,
        '{{TIMEOUT}}' => (string) $config->timeout,
        '{{SAMPLE_STATIC_URL}}' => htmlspecialchars($sampleStatic, ENT_QUOTES, 'UTF-8'),
        '{{FALLBACK_TEXT_SELECTED}}' => $selected('text'),
        '{{FALLBACK_404_SELECTED}}' => $selected('404'),
        '{{FALLBACK_URL_SELECTED}}' => $selected('url'),
        '{{DEFAULT_TEXT_ATTR}}' => $escape($config->defaultText),
        '{{DEFAULT_FALLBACK_URL_ATTR}}' => $escape($config->defaultFallbackUrl),
        '{{DEFAULT_SIZE_ATTR}}' => (string) $config->defaultSize,
        '{{DEFAULT_BG_FORM_ATTR}}' => $escape($bgForm),
        '{{DEFAULT_COLOR_FORM_ATTR}}' => $escape($colorForm),
        '{{DEFAULT_FALLBACK_DISPLAY}}' => $escape($config->defaultFallback),
        '{{DEFAULT_FALLBACK_URL_DISPLAY}}' => $escape($display($config->defaultFallbackUrl)),
        '{{DEFAULT_TEXT_DISPLAY}}' => $escape($display($config->defaultText)),
        '{{DEFAULT_BG_DISPLAY}}' => $escape($config->defaultBackground !== '' ? $config->defaultBackground : '自动生成'),
        '{{DEFAULT_COLOR_DISPLAY}}' => $escape($config->defaultColor !== '' ? $config->defaultColor : '#ffffff（内建）'),
        '{{DEFAULT_SIZE_DISPLAY}}' => (string) $config->defaultSize,
        '{{DEFAULT_FALLBACK_JSON}}' => (string) json_encode($config->defaultFallback, $jsonFlags),
        '{{DEFAULT_FALLBACK_URL_JSON}}' => (string) json_encode($config->defaultFallbackUrl, $jsonFlags),
        '{{DEFAULT_TEXT_JSON}}' => (string) json_encode($config->defaultText, $jsonFlags),
        '{{DEFAULT_SIZE_JSON}}' => (string) json_encode($config->defaultSize, $jsonFlags),
        '{{DEFAULT_BG_FORM_JSON}}' => (string) json_encode($bgForm, $jsonFlags),
        '{{DEFAULT_COLOR_FORM_JSON}}' => (string) json_encode($colorForm, $jsonFlags),
    ]);

    header('Content-Length: ' . strlen($html));
    echo $html;
}

$isStaticRoute = false;
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$directUrl = StaticUrl::urlFromRequestUri($requestUri);

if ($directUrl !== null) {
    $_GET = ['url' => $directUrl];
    $isStaticRoute = true;
} elseif (isset($_GET['__mkfaviconfetcher_url'])) {
    $rewritten = is_string($_GET['__mkfaviconfetcher_url']) ? $_GET['__mkfaviconfetcher_url'] : '';
    $directUrl = StaticUrl::urlFromValue(ltrim($rewritten, '/'));
    if ($directUrl === null) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['error' => 'invalid_static_url', 'message' => '伪静态地址无效'],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        exit;
    }
    $_GET = ['url' => $directUrl];
    $isStaticRoute = true;
} elseif (isset($_GET['__mkfaviconfetcher_static'])) {
    $payload = is_string($_GET['__mkfaviconfetcher_static']) ? trim($_GET['__mkfaviconfetcher_static']) : '';
    $decoded = StaticUrl::decode($payload);
    if ($decoded === null) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['error' => 'invalid_static_url', 'message' => '伪静态地址无效'],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        exit;
    }
    $_GET = $decoded;
    $isStaticRoute = true;
}

if (empty($_GET)) {
    mkfaviconfetcher_render_intro(Config::fromEnv());
    exit;
}

try {
    $config = Config::fromEnv();
    $request = Request::fromGlobals($config);
    $result = (new Fetcher($config))->handle($request);
} catch (\Throwable $exception) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        ['error' => 'internal_error', 'message' => '服务器内部错误'],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    exit;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Access-Control-Allow-Origin: *');
header('X-MkFaviconFetcher-Source: ' . $result->source);
header('X-MkFaviconFetcher-Cache: ' . $result->cacheState);
if ($isStaticRoute) {
    header('X-MkFaviconFetcher-Static: 1');
}
foreach ($result->headers as $name => $value) {
    header($name . ': ' . $value);
}

if ($request->debug) {
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'status' => $result->status,
        'source' => $result->source,
        'cache' => $result->cacheState,
        'contentType' => $result->contentType,
        'etag' => $result->etag,
        'expiresAt' => $result->expiresAt,
        'finalUrl' => $result->finalUrl,
        'details' => $result->debug,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$cacheable = $result->status >= 200 && $result->status < 400;
$maxAge = $result->cacheState === 'STALE' ? 60 : max(0, $result->expiresAt - time());

if ($cacheable) {
    header('Cache-Control: public, max-age=' . $maxAge);
    header('ETag: ' . $result->etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $result->createdAt) . ' GMT');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
    if ($isStaticRoute) {
        header('CDN-Cache-Control: public, max-age=' . $maxAge);
        header('Surrogate-Control: max-age=' . $maxAge);
    }
} else {
    header('Cache-Control: no-store');
}

$notModified = false;
if ($cacheable && $result->cacheState === 'HIT' && isset($_SERVER['HTTP_IF_NONE_MATCH'])) {
    $clientEtags = array_map('trim', explode(',', (string) $_SERVER['HTTP_IF_NONE_MATCH']));
    foreach ($clientEtags as $clientEtag) {
        if ($clientEtag === '*' || $clientEtag === $result->etag || $clientEtag === 'W/' . $result->etag) {
            $notModified = true;
            break;
        }
    }
}

http_response_code($notModified ? 304 : $result->status);
header('Content-Length: ' . ($notModified ? 0 : strlen($result->body)));

if ($notModified) {
    exit;
}

header('Content-Type: ' . $result->contentType);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method !== 'HEAD') {
    echo $result->body;
}
