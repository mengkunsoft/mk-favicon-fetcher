# MkFaviconFetcher

![PHP 版本](https://img.shields.io/badge/PHP-%3E%3D7.4-777BB4?logo=php&logoColor=white) ![项目版本](https://img.shields.io/badge/version-2.0.0-blue) ![运行时依赖](https://img.shields.io/badge/runtime%20dependencies-none-brightgreen) ![许可证](https://img.shields.io/badge/license-MIT-blue)

一个可直接部署到 PHP 站点的 favicon 抓取接口，用于在站内链接旁展示目标站点图标。具备自动发现、文件缓存、SSRF 防护、多层兜底与 CDN 友好的伪静态地址；文字兜底图标直接输出 SVG，不依赖 GD 或字体文件。

直接访问 `index.php` 可查看接口文档页并进行在线测试。

## 目录

- [特性](#特性)
- [快速开始](#快速开始)
- [接口说明](#接口说明)
- [CDN 伪静态](#cdn-伪静态)
- [配置](#配置)
- [缓存策略](#缓存策略)
- [安全设计](#安全设计)
- [项目结构](#项目结构)
- [测试](#测试)
- [故障排查](#故障排查)
- [贡献](#贡献)
- [许可证](#许可证)

## 特性

- **零构建部署**：纯 PHP 实现，不需要执行 `composer install`，内置 PSR-4 自动加载。
- **自动发现图标**：支持目标图片直链，也可解析页面中的 `link[rel=icon]` 候选地址。
- **多层兜底**：抓不到时可按配置返回 `404`、指定图片，或按文字生成 SVG 图标。
- **高性能缓存**：文件缓存 + 文件锁防击穿 + 条件请求（`ETag` / `304`）+ 陈旧内容兜底。
- **CDN 友好**：提供参数编码在 Path 中的静态地址，缓存键只看路径，不受查询串影响。
- **安全优先**：校验协议、端口、重定向与 DNS 解析结果，降低 SSRF / DNS 重绑定风险。
- **可观测性**：通过响应头暴露来源、缓存状态与静态模式，并支持令牌保护的调试接口。

## 快速开始

### 环境要求

| 依赖 | 要求 | 说明 |
| --- | --- | --- |
| PHP | `>= 7.4` | 推荐使用受支持的最新版本 |
| `ext-curl` | 必需 | 抓取目标站点 |
| `ext-fileinfo` | 必需 | 按文件头识别图片类型 |
| `ext-json` | 必需 | 处理配置与伪静态参数 |
| `ext-dom` | 推荐 | 更准确地解析页面中的 icon 声明；缺失时自动降级为正则 |
| `ext-mbstring` | 推荐 | 更准确地处理非 ASCII 文本首字母 |

### 部署步骤

1. 将项目文件放到 Web 站点目录，确保 PHP 进程对 `cache/` 具有写权限。缓存目录默认自动创建，也可通过 `MKFAVICONFETCHER_CACHE_DIR` 指定其他位置。
2. Apache 站点直接使用项目自带的 `.htaccess`；Nginx 站点参考[伪静态配置](#cdn-伪静态)。
3. 确认 Web 禁止直接访问 `cache/` 与 `config.php`。Apache 已自带规则，Nginx 请补充 `deny all`。
4. 访问 `/index.php` 查看介绍页；访问 `/index.php?url=https://example.com` 验证接口。
5. 按需编辑 `config.php`（文件已提供注释模板），或通过环境变量覆盖默认值。

部署检查清单：

- [ ] PHP 版本与扩展满足要求
- [ ] `cache/` 可写且禁止 Web 直接访问
- [ ] `config.php` 禁止 Web 直接访问
- [ ] 伪静态规则已配置（如使用静态地址）
- [ ] 调试令牌 / 刷新令牌仅在服务端配置，不写入公开配置

最小可用示例：

```html
<img src="/index.php?url=https://example.com" width="16" height="16" alt="">
```

## 接口说明

### 入口

```text
GET /index.php?url=<target>
```

成功时返回真实图片内容；抓不到时根据 `fallback` 配置返回 `404`、图片或 SVG 文字图标。

### 请求参数

| 参数 | 默认值 | 说明 |
| --- | --- | --- |
| `url` | 必填 | 目标站点地址，或直接指向图片的地址。缺省协议按 `https://` 处理。 |
| `fallback` | `404`（可配置） | 未抓到时的处理：`404`、`url`、`text`。别名：`none` / `error` → `404`，`image` / `default` → `url`，`letter` → `text`。 |
| `fallback_url` | 空（可配置） | `fallback=url` 时使用的图片地址，同样经过安全校验与缓存。 |
| `text` | 空（可配置） | `fallback=text` 时生成图标的文字；只取第一个 Unicode 字符。`fallback=url` 且指定图片失败时也会作为二次兜底。 |
| `bg` | 自动生成（可配置） | 文字图标背景色，支持 `#RGB` / `#RRGGBB`；缺省时按文本哈希从调色板取色。 |
| `color` | `#ffffff`（可配置） | 文字图标前景色，格式同上；为空时使用内建 `#ffffff`。 |
| `size` | `64`（可配置） | 文字图标尺寸，范围 `16`–`256`。 |
| `v` | 空 | 仅伪静态地址支持：缓存版本号，改值可生成新 Path 以刷新 CDN。 |
| `refresh` / `debug` / `token` | 关闭 | 强制刷新与调试，需配合服务端令牌，仅用于普通查询地址。 |

请求中显式传入的值优先；未传入时使用服务端配置的缺省值。伪静态地址中省略的参数同样使用缺省值。

### 响应头

| 响应头 | 说明 |
| --- | --- |
| `Content-Type` | 真实图片类型；文字兜底为 `image/svg+xml`。 |
| `Cache-Control` / `Expires` / `Last-Modified` / `ETag` | 浏览器与 CDN 缓存控制；命中条件请求时返回 `304`。 |
| `X-MkFaviconFetcher-Source` | 图标来源：`direct`、`discovered`、`fallback-url`、`fallback-text`、`error`。 |
| `X-MkFaviconFetcher-Cache` | 缓存状态：`HIT`、`MISS`、`STALE`、`BYPASS`、`OFF`。 |
| `X-MkFaviconFetcher-Static` | 伪静态地址为 `1`。 |
| `CDN-Cache-Control` / `Surrogate-Control` | 伪静态地址提供的 CDN 专用缓存提示。 |
| `Warning: 110` | 返回陈旧内容时附带。 |
| `Content-Security-Policy` | SVG 响应附加 `default-src 'none'; sandbox`。 |
| `X-Content-Type-Options` | `nosniff`。 |

### 使用示例

```html
<!-- 直接展示，抓不到就返回 404 -->
<img src="/index.php?url=https://example.com" width="16" height="16" alt="">

<!-- 抓不到时使用站点默认图片 -->
<img src="/index.php?url=https://example.com&fallback=url&fallback_url=https%3A%2F%2Fcdn.example.com%2Fdefault.png" width="16" height="16" alt="">

<!-- 抓不到时按文字生成 SVG 图标 -->
<img src="/index.php?url=https://example.com&fallback=text&text=%E7%A4%BE%E5%8C%BA&size=32&bg=%23198656" width="32" height="32" alt="">

<!-- 完整参数版：参数编码在 Path 中，无查询串 -->
<img src="/static/v1.eyJ1IjoiaHR0cHM6Ly9leGFtcGxlLmNvbSIsImYiOiJ0ZXh0IiwidCI6IuekvuWMuiIsInMiOiIzMiJ9.svg" width="32" height="32" alt="">

<!-- 极简版：目标网址写在 /get/ 之后 -->
<img src="/get/https://example.com" width="32" height="32" alt="">

<!-- 极简版也可以省略协议，默认按 https 处理 -->
<img src="/get/example.com" width="32" height="32" alt="">
```

### 调试与强制刷新

先在服务端设置令牌；令牌为空时对应功能关闭。

```powershell
$env:MKFAVICONFETCHER_DEBUG_TOKEN = 'your-secret'
$env:MKFAVICONFETCHER_REFRESH_TOKEN = 'your-secret'
```

- `/index.php?url=...&debug=1&token=your-secret`：返回 JSON，包含候选 URL、抓取状态、错误原因、命中状态等。
- `/index.php?url=...&refresh=1&token=your-secret`：跳过新鲜缓存，强制重新抓取并覆盖缓存。

伪静态地址不接受 `debug`、`refresh`、`token`，避免把调试能力暴露到 CDN。

## CDN 伪静态

两种静态地址使用不同的 Path 前缀，互不混淆：

```text
/static/v1.{base64url}.svg   # 完整参数版
/get/{target}                # 极简版：目标网址直接跟在前缀后
```

### 完整参数版

Path 格式为 `/static/v1.{base64url}.svg`，其中 `{base64url}` 是参数 JSON 的 URL 安全 Base64 编码（无 `=` 填充）。例如：

```text
/static/v1.eyJ1IjoiaHR0cHM6Ly9leGFtcGxlLmNvbSIsImYiOiJ0ZXh0IiwidCI6IuekvuWMuiIsInMiOiIzMiJ9.svg
```

特点：

- 参数全部编码在 Path 中，没有查询串，CDN 直接按 URI 缓存即可。
- 短字段名（`u` / `f` / `fu` / `t` / `b` / `c` / `s` / `v`）保证地址尽量短；中文按 UTF-8 编码后再 Base64URL。
- `.svg` 只是缓存规则用的后缀；响应 `Content-Type` 仍是真实图片类型。
- 想强制刷新 CDN 时，在 payload 中加 `v`（介绍页表单里的“缓存版本 v”），Path 变化后即可拿到新副本；源站缓存不因 `v` 变化而重复抓取。

### 极简版

极简版把目标网址写在 `/get/` 之后：

```text
/get/http://example.com            # 等价于 url=http://example.com
/get/https://example.com/a/b       # 等价于 url=https://example.com/a/b
/get/example.com                   # 缺省协议按 https 处理
/get/example.com/a/b
```

极简版只支持 `url`，不支持 `fallback`、`text`、`v` 等选项；抓不到时按服务端配置的兜底默认值处理（未配置时为 `404`）。需要自定义兜底时请使用完整参数版。

如果目标网址自带查询串，建议把 `?` 写成 `%3F`（如 `/get/https://example.com/a%3Fb=1`）：服务端会解码还原，同时 CDN 的缓存键仍然只看 Path。

### Web 服务器配置

Apache 站点可直接使用项目自带的 `.htaccess`：

```apache
RewriteEngine On
RewriteBase /

RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^static/v1\.([A-Za-z0-9_-]+)\.svg$ index.php?__mkfaviconfetcher_static=$1 [L]

RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^get/(https?://.+)$ index.php?__mkfaviconfetcher_url=$1 [L,B,NC]

RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^get/([a-z0-9][a-z0-9.-]*(?:/.*)?)$ index.php?__mkfaviconfetcher_url=$1 [L,B,NC]
```

Nginx 配置示例：

```nginx
location = /config.php { deny all; }
location ^~ /cache/ { deny all; }

location ~ ^/static/v1\.([A-Za-z0-9_-]+)\.svg$ {
    rewrite ^ /index.php?__mkfaviconfetcher_static=$1 last;
}

location ~* ^/get/(https?://.+) {
    rewrite ^ /index.php?__mkfaviconfetcher_url=$1 last;
}

location ~* ^/get/([a-z0-9][a-z0-9.-]*(/.*)?)$ {
    rewrite ^ /index.php?__mkfaviconfetcher_url=$1 last;
}
```

如果站点部署在子目录，需同步调整 `.htaccess` 的 `RewriteBase` 与 Nginx 正则前缀。

### CDN 建议

- 缓存键只包含 Path，忽略 Query String；极简版的目标查询串请写成 `%3F`。
- 缓存规则匹配 `/static/*` 和 `/get/*` 两个前缀即可，不会碰到站点其他路径。
- 优先遵循源站 `Cache-Control` / `CDN-Cache-Control`；成功结果为 30 天，失败 / 404 为 1 天。
- 更新图标时优先改 `v` 让 Path 变化，源站缓存不因 `v` 变化而重复抓取。

## 配置

### 配置优先级

从高到低：

```text
请求参数 > 环境变量 > config.php > 程序内建默认值
```

环境变量会覆盖 `config.php` 中同名的项，适合按部署环境调整。

### 环境变量

| 变量 | 默认值 | 说明 |
| --- | --- | --- |
| `MKFAVICONFETCHER_CACHE_DIR` | 项目根目录 `cache/` | 缓存目录，自动创建且需可写；Web 应禁止直接访问。 |
| `MKFAVICONFETCHER_TTL` | `2592000` | 成功结果缓存秒数，默认 30 天。 |
| `MKFAVICONFETCHER_NEGATIVE_TTL` | `86400` | 失败 / 404 结果缓存秒数，默认 1 天。 |
| `MKFAVICONFETCHER_STALE_TTL` | `604800` | 成功结果过期后可继续作为兜底提供的秒数。 |
| `MKFAVICONFETCHER_TIMEOUT` | `5` | 单次请求超时秒数。 |
| `MKFAVICONFETCHER_MAX_REDIRECTS` | `5` | 手动跟随重定向上限。 |
| `MKFAVICONFETCHER_MAX_IMAGE_BYTES` | `2097152` | 图片最大字节数。 |
| `MKFAVICONFETCHER_MAX_HTML_BYTES` | `2097152` | HTML 最大字节数。 |
| `MKFAVICONFETCHER_MAX_CANDIDATES` | `10` | 最多尝试的候选 icon 数量。 |
| `MKFAVICONFETCHER_ALLOWED_PORTS` | `80,443` | 允许的端口，逗号分隔。 |
| `MKFAVICONFETCHER_ALLOW_PRIVATE_HOSTS` | `false` | 设为 `1` 才允许 localhost / 内网地址，仅建议本地开发使用。 |
| `MKFAVICONFETCHER_USER_AGENT` | `Mozilla/5.0 (compatible; MkFaviconFetcher/2.0; ...)` | 抓取使用的 UA。 |
| `MKFAVICONFETCHER_CA_BUNDLE` | 空 | 自定义 CA 证书包路径；本机 CA 链不完整时使用。 |
| `MKFAVICONFETCHER_PRUNE_PROBABILITY` | `0.01` | 每次写入时触发过期缓存清理的概率。 |
| `MKFAVICONFETCHER_DEFAULT_FALLBACK` | `404` | `fallback` 的缺省值，支持 `404` / `url` / `text` 及别名。 |
| `MKFAVICONFETCHER_DEFAULT_FALLBACK_URL` | 空 | `fallback_url` 的缺省值，填站点统一默认图片地址。 |
| `MKFAVICONFETCHER_DEFAULT_TEXT` | 空 | `text` 的缺省值，填站点统一默认文字。 |
| `MKFAVICONFETCHER_DEFAULT_BG` | 空 | `bg` 的缺省值，支持 `#RGB` / `#RRGGBB`；为空时按文字哈希取色。 |
| `MKFAVICONFETCHER_DEFAULT_COLOR` | 空 | `color` 的缺省值；为空时使用内建 `#ffffff`。 |
| `MKFAVICONFETCHER_DEFAULT_SIZE` | `64` | `size` 的缺省值，自动限制在 `16`–`256`。 |
| `MKFAVICONFETCHER_CONFIG_FILE` | 项目根目录 `config.php` | 改为其他 PHP 文件路径即可换用别的配置文件。 |
| `MKFAVICONFETCHER_DEBUG_TOKEN` / `MKFAVICONFETCHER_REFRESH_TOKEN` | 空 | 为空表示对应功能关闭。 |

示例：

```bash
export MKFAVICONFETCHER_DEFAULT_FALLBACK=text
export MKFAVICONFETCHER_DEFAULT_TEXT=站
export MKFAVICONFETCHER_DEFAULT_FALLBACK_URL=https://cdn.example.com/default.png
export MKFAVICONFETCHER_DEFAULT_BG='#198456'
export MKFAVICONFETCHER_DEFAULT_SIZE=48
```

Windows PowerShell：

```powershell
$env:MKFAVICONFETCHER_DEFAULT_FALLBACK = 'text'
$env:MKFAVICONFETCHER_DEFAULT_TEXT = '站'
$env:MKFAVICONFETCHER_DEFAULT_FALLBACK_URL = 'https://cdn.example.com/default.png'
$env:MKFAVICONFETCHER_DEFAULT_BG = '#198456'
$env:MKFAVICONFETCHER_DEFAULT_SIZE = '48'
```

### config.php

项目根目录的 `config.php` 是可选配置文件。上表中的每一项都可以在这里配置，键名就是变量名去掉 `MKFAVICONFETCHER_` 前缀并转为小写：

```php
<?php

return [
    'cache_dir' => dirname(__DIR__) . '/cache',
    'ttl' => 2592000,
    'negative_ttl' => 86400,
    'stale_ttl' => 604800,
    'timeout' => 5,
    'max_redirects' => 5,
    'max_image_bytes' => 2097152,
    'max_html_bytes' => 2097152,
    'max_candidates' => 10,
    'allowed_ports' => [80, 443], // 也可写成 '80,443'
    'allow_private_hosts' => false,
    'user_agent' => 'Mozilla/5.0 (compatible; MkFaviconFetcher/2.0)',
    'ca_bundle' => '',
    'prune_probability' => 0.01,
    'refresh_token' => '',
    'debug_token' => '',

    'fallback' => 'text',
    'fallback_url' => 'https://cdn.example.com/default.png',
    'text' => '站',
    'bg' => '#198456',
    'color' => '#ffffff',
    'size' => 48,
];
```

也支持放在 `defaults` 子数组中，或直接写 `MKFAVICONFETCHER_*` 形式的键名。`allowed_ports` 支持数组或逗号分隔字符串，`allow_private_hosts` 支持布尔值或 `1` / `0`、`true` / `false` 等。

项目自带的 [`config.php`](config.php) 是全部配置项都注释掉的模板，按需取消注释即可。默认路径是项目根目录的 `config.php`，可通过 `MKFAVICONFETCHER_CONFIG_FILE` 指向其他文件。

Apache 自带的 `.htaccess` 已拒绝 Web 直接访问；Nginx 请加上：

```nginx
location = /config.php { deny all; }
```

## 缓存策略

- 成功结果默认缓存 **30 天**（`2592000` 秒），失败（含 404）结果默认缓存 **1 天**（`86400` 秒），避免反复抓取。
- 成功结果过期后允许在 `MKFAVICONFETCHER_STALE_TTL` 内继续提供陈旧内容；失败 / 404 结果的陈旧窗口最多为负缓存的两倍，避免长期返回过期 404。
- 若后台刷新失败或并发刷新尚未完成，会返回旧内容并带上 `Warning: 110` 与 `X-MkFaviconFetcher-Cache: STALE`。
- 同一 key 使用文件锁防止缓存击穿；未拿到锁且没有旧内容时会短暂等待，最多约 1 秒。
- 响应带 `ETag`、`Last-Modified`、`Expires` 和 `Cache-Control`。命中缓存时带上匹配的 `If-None-Match` 会返回 `304`。
- 缓存 key 包含所有影响输出的参数；`v`、`token` 不参与源站缓存 key。

## 安全设计

- 仅允许 `http` / `https`，禁止 URL 中携带用户名密码，默认只放行 `80` / `443` 端口。
- 每一跳重定向都会重新解析、校验域名与 IP，并限制跳数，避免跳转到内网。
- 每次请求只解析一次 DNS，解析结果中含私网 IP 时整批拒绝；通过 `CURLOPT_RESOLVE` 固定选定 IP，降低 DNS 重绑定风险。
- 同时校验 IPv4 / IPv6 私网、回环、链路本地、组播、保留地址段。
- 图片类型按文件头判断，不信任上游 `Content-Type`；不安全 SVG（脚本、`foreignObject`、事件属性、`javascript:` 等）会被拒绝。
- 所有 SVG 响应都会附加 `Content-Security-Policy: default-src 'none'; sandbox` 与 `X-Content-Type-Options: nosniff`。
- `debug` / `refresh` 仅在服务端配置令牌后启用，且不接受伪静态地址访问。

如发现安全问题，请不要提交公开 Issue；可通过仓库提供的私密渠道联系维护者。

## 项目结构

```text
.
├── index.php                  # 接口入口与介绍页
├── autoload.php               # 内置 PSR-4 自动加载
├── config.php                 # 可选配置模板
├── .htaccess                  # Apache 伪静态与访问拒绝规则
├── src/
│   ├── Cache.php              # 文件缓存、锁与过期清理
│   ├── Config.php             # 配置读取与归一化
│   ├── Fetcher.php            # 抓取编排与兜底策略
│   ├── HtmlParser.php         # HTML 中的 icon 候选解析
│   ├── HttpClient.php         # cURL 请求与重定向跟随
│   ├── HttpResponse.php       # HTTP 响应封装
│   ├── ImageInspector.php     # 图片文件头识别
│   ├── Request.php            # 请求参数解析与校验
│   ├── Result.php             # 抓取结果封装
│   ├── StaticUrl.php          # 伪静态地址编解码
│   ├── SvgIconGenerator.php   # 文字 SVG 图标生成
│   └── UrlSafety.php          # URL / IP 安全校验
├── tests/
│   ├── run.php                # 单元测试
│   ├── http.php               # HTTP 集成测试
│   ├── router.php             # 内置服务器路由
│   └── sites.php              # 真实站点联网校验
├── cache/
│   └── .htaccess              # 拒绝 Web 直接访问缓存
├── composer.json              # 元信息与测试脚本
└── README.md
```

## 测试

项目自带无第三方依赖的测试：

```bash
php tests/run.php
php tests/http.php
php tests/sites.php
```

也可通过 Composer 脚本运行：

```bash
composer test
composer test:http
composer test:sites
```

| 命令 | 覆盖范围 |
| --- | --- |
| `tests/run.php` | 配置默认值、URL 安全、重定向解析、HTML 解析、图片识别、SVG 生成、伪静态编解码与极简路径解析、缓存读写、兜底与缓存命中。 |
| `tests/http.php` | 通过 `tests/router.php` 启动 PHP 内置服务器，验证介绍页、普通接口、伪静态接口、CDN 缓存头、`304`、`HEAD` 与调试 JSON。 |
| `tests/sites.php` | 联网抓取常用站点的 favicon，校验每次成功响应都是字节层面合法的图片、类型与响应头一致。 |

`tests/sites.php` 不会在默认 `composer test` 中运行，因为它依赖外网。可按需调整：

```bash
php tests/sites.php --workers=8 --limit=30 --timeout=8 --min-success=10 --json=report.json
```

该测试使用每次运行独立的临时缓存目录，不污染项目的 `cache/`；`--json` 可导出每个站点的状态、来源、类型、字节数、错误原因与最终 URL。若本机 HTTPS 证书链不完整，请按上文设置 `MKFAVICONFETCHER_CA_BUNDLE`。

## 故障排查

### HTTPS 抓取失败

开启调试后查看 `details.page.error`：

```text
/index.php?url=https%3A%2F%2Fexample.com%2F&fallback=text&debug=1&token=your-secret
```

如果错误是：

```text
curl_error: SSL certificate problem: self-signed certificate in certificate chain
```

说明目标站点本身可访问，但本机 PHP 的 CA 信任链不完整，不是 favicon 解析逻辑的问题。可在 `php.ini` 配置：

```ini
curl.cainfo=<路径>/ca-bundle.crt
openssl.cafile=<路径>/ca-bundle.crt
```

或设置环境变量（重启 Web 服务后生效）：

```bash
export MKFAVICONFETCHER_CA_BUNDLE=<路径>/ca-bundle.crt
```

Windows PowerShell：

```powershell
$env:MKFAVICONFETCHER_CA_BUNDLE = '<路径>/ca-bundle.crt'
```

修复后需要让已缓存的失败结果失效：用 `refresh=1&token=...`，或删除 `cache/` 下对应缓存文件。

不建议把 `CURLOPT_SSL_VERIFYPEER` 关掉来绕过；那会牺牲中间人攻击防护。

### 静态地址返回 404

依次检查：

1. 伪静态规则是否已启用，且站点部署在子目录时 `RewriteBase` / Nginx 正则前缀是否正确。
2. 请求路径是否以 `/static/v1.` 或 `/get/` 开头，且 `.svg` 后缀未被其他规则拦截。
3. 极简版的目标查询串是否已将 `?` 写成 `%3F`。
4. Web 服务器是否将请求正确转发到 `index.php`。

## 贡献

欢迎通过 Issue 反馈问题、通过 Pull Request 提交改进。提交前请：

1. 阅读并遵循现有代码风格，不引入第三方运行时依赖。
2. 为新增或修改的行为补充测试。
3. 运行 `composer test` 或 `php tests/run.php`、`php tests/http.php` 确认通过。
4. 在 PR 中说明变更背景、影响范围与验证方式。

安全漏洞请勿公开提交；按[安全设计](#安全设计)中的方式联系维护者。

## 许可证

本项目采用 [MIT License](LICENSE)。你可以自由使用、复制、修改、合并、发布、分发、再许可和 / 或销售本软件副本，但需保留版权声明与许可声明。详见 [`LICENSE`](LICENSE)。
