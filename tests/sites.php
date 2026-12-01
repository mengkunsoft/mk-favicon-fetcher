<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/autoload.php';

use MkFaviconFetcher\Config;
use MkFaviconFetcher\Fetcher;
use MkFaviconFetcher\ImageInspector;
use MkFaviconFetcher\Request;
use MkFaviconFetcher\Result;

/**
 * 真实网络冒烟测试：抓取一批常用站点的 favicon。
 * 不纳入默认 composer test，需联网运行。
 */
$siteGroups = [
    '搜索与门户' => [
        '百度' => 'https://www.baidu.com/',
        '必应' => 'https://www.bing.com/',
        '谷歌' => 'https://www.google.com/',
        '搜狗' => 'https://www.sogou.com/',
        '360 搜索' => 'https://www.so.com/',
        '雅虎' => 'https://www.yahoo.com/',
        'DuckDuckGo' => 'https://duckduckgo.com/',
        'Yandex' => 'https://yandex.com/',
        '腾讯' => 'https://www.qq.com/',
        '网易' => 'https://www.163.com/',
        '新浪' => 'https://www.sina.com.cn/',
        '搜狐' => 'https://www.sohu.com/',
    ],
    '社交与社区' => [
        '微博' => 'https://weibo.com/',
        '知乎' => 'https://www.zhihu.com/',
        '哔哩哔哩' => 'https://www.bilibili.com/',
        '豆瓣' => 'https://www.douban.com/',
        '百度贴吧' => 'https://tieba.baidu.com/',
        'V2EX' => 'https://www.v2ex.com/',
        '掘金' => 'https://juejin.cn/',
        'CSDN' => 'https://www.csdn.net/',
        'SegmentFault' => 'https://segmentfault.com/',
        '开源中国' => 'https://www.oschina.net/',
        'Facebook' => 'https://www.facebook.com/',
        'Instagram' => 'https://www.instagram.com/',
        'X' => 'https://x.com/',
        'LinkedIn' => 'https://www.linkedin.com/',
        'Reddit' => 'https://www.reddit.com/',
        'Quora' => 'https://www.quora.com/',
        'VK' => 'https://vk.com/',
    ],
    '开发与云服务' => [
        'GitHub' => 'https://github.com/',
        'GitLab' => 'https://gitlab.com/',
        'Gitee' => 'https://gitee.com/',
        'Stack Overflow' => 'https://stackoverflow.com/',
        'MDN' => 'https://developer.mozilla.org/',
        'npm' => 'https://www.npmjs.com/',
        'PyPI' => 'https://pypi.org/',
        'Docker' => 'https://www.docker.com/',
        'Kubernetes' => 'https://kubernetes.io/',
        'PHP' => 'https://www.php.net/',
        'Python' => 'https://www.python.org/',
        'Node.js' => 'https://nodejs.org/',
        'Go' => 'https://go.dev/',
        'Rust' => 'https://www.rust-lang.org/',
        'Apache' => 'https://www.apache.org/',
        'Nginx' => 'https://nginx.org/',
        'MySQL' => 'https://www.mysql.com/',
        'PostgreSQL' => 'https://www.postgresql.org/',
        'Microsoft' => 'https://www.microsoft.com/',
        'Apple' => 'https://www.apple.com/',
        'Vercel' => 'https://vercel.com/',
        'Netlify' => 'https://www.netlify.com/',
        'Cloudflare' => 'https://www.cloudflare.com/',
        'Figma' => 'https://www.figma.com/',
        'Notion' => 'https://www.notion.so/',
        'Atlassian' => 'https://www.atlassian.com/',
        'JetBrains' => 'https://www.jetbrains.com/',
        'Slack' => 'https://slack.com/',
        'Discord' => 'https://discord.com/',
        'Zoom' => 'https://zoom.us/',
    ],
    '电商与支付' => [
        '淘宝' => 'https://www.taobao.com/',
        '天猫' => 'https://www.tmall.com/',
        '京东' => 'https://www.jd.com/',
        '拼多多' => 'https://www.pinduoduo.com/',
        '苏宁易购' => 'https://www.suning.com/',
        'Amazon' => 'https://www.amazon.com/',
        'eBay' => 'https://www.ebay.com/',
        'AliExpress' => 'https://www.aliexpress.com/',
        'Walmart' => 'https://www.walmart.com/',
        '支付宝' => 'https://www.alipay.com/',
        'PayPal' => 'https://www.paypal.com/',
        'Stripe' => 'https://stripe.com/',
    ],
    '视频、音乐与生活' => [
        'YouTube' => 'https://www.youtube.com/',
        'Vimeo' => 'https://vimeo.com/',
        'Netflix' => 'https://www.netflix.com/',
        'Spotify' => 'https://www.spotify.com/',
        'SoundCloud' => 'https://soundcloud.com/',
        '爱奇艺' => 'https://www.iqiyi.com/',
        '优酷' => 'https://www.youku.com/',
        '网易云音乐' => 'https://music.163.com/',
        '抖音' => 'https://www.douyin.com/',
        'TikTok' => 'https://www.tiktok.com/',
        '携程' => 'https://www.ctrip.com/',
        '美团' => 'https://www.meituan.com/',
        '大众点评' => 'https://www.dianping.com/',
        '高德地图' => 'https://www.amap.com/',
        '百度地图' => 'https://map.baidu.com/',
    ],
    '百科、工具与邮箱' => [
        'Wikipedia' => 'https://www.wikipedia.org/',
        '中文维基百科' => 'https://zh.wikipedia.org/',
        'Internet Archive' => 'https://archive.org/',
        'Coursera' => 'https://www.coursera.org/',
        'LeetCode' => 'https://leetcode.com/',
        'HackerRank' => 'https://www.hackerrank.com/',
        'OpenStreetMap' => 'https://www.openstreetmap.org/',
        'Dropbox' => 'https://www.dropbox.com/',
        'Google Drive' => 'https://drive.google.com/',
        'Gmail' => 'https://mail.google.com/',
        'Outlook' => 'https://outlook.live.com/',
        'Canva' => 'https://www.canva.com/',
    ],
    '直接图片地址（direct）' => [
        'Google favicon.ico' => 'https://www.google.com/favicon.ico',
        'GitHub favicon.ico' => 'https://github.com/favicon.ico',
        '百度 favicon.ico' => 'https://www.baidu.com/favicon.ico',
        'Stack Overflow favicon.ico' => 'https://stackoverflow.com/favicon.ico',
    ],
];

function usage(): void
{
    echo <<<'TXT'
用法：php tests/sites.php [选项]

真实网络冒烟测试，逐站抓取 favicon 并校验返回的是合法图片；抓不到的站点记为 MISS，不直接判失败。

选项：
  --workers=N      并发进程数，默认 4（最大 16）
  --limit=N        只测前 N 个站点，默认全部
  --timeout=N      单次请求超时秒数，默认 5
  --min-success=N  最少成功抓到几个图标，默认 20；低于该值判失败
  --json=FILE      将完整结果写入 JSON 文件
  --help           显示本帮助

示例：
  php tests/sites.php
  php tests/sites.php --workers=8 --limit=30 --json=report.json
TXT;
    echo "\n";
}

/** @return array<string, mixed> */
function parseOptions(array $argv): array
{
    $options = [
        'workers' => 4,
        'limit' => 0,
        'timeout' => 5,
        'minSuccess' => 20,
        'json' => null,
        'workerIndex' => null,
        'jobsFile' => null,
        'resultFile' => null,
    ];

    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--help' || $argument === '-h') {
            usage();
            exit(0);
        }
        if (preg_match('/^--workers=(\d+)$/', $argument, $match) === 1) {
            $options['workers'] = max(1, min(16, (int) $match[1]));
            continue;
        }
        if (preg_match('/^--limit=(\d+)$/', $argument, $match) === 1) {
            $options['limit'] = max(0, (int) $match[1]);
            continue;
        }
        if (preg_match('/^--timeout=(\d+)$/', $argument, $match) === 1) {
            $options['timeout'] = max(1, min(30, (int) $match[1]));
            continue;
        }
        if (preg_match('/^--min-success=(\d+)$/', $argument, $match) === 1) {
            $options['minSuccess'] = max(0, (int) $match[1]);
            continue;
        }
        if (preg_match('/^--json=(.+)$/', $argument, $match) === 1) {
            $options['json'] = $match[1];
            continue;
        }
        if (preg_match('/^--worker=(\d+)$/', $argument, $match) === 1) {
            $options['workerIndex'] = (int) $match[1];
            continue;
        }
        if (preg_match('/^--jobs=(.+)$/', $argument, $match) === 1) {
            $options['jobsFile'] = $match[1];
            continue;
        }
        if (preg_match('/^--result=(.+)$/', $argument, $match) === 1) {
            $options['resultFile'] = $match[1];
            continue;
        }

        fwrite(STDERR, '未知参数：' . $argument . "\n");
        exit(1);
    }

    return $options;
}

/** @return array<int, array<string, string>> */
function flattenJobs(array $siteGroups): array
{
    $jobs = [];
    foreach ($siteGroups as $group => $sites) {
        foreach ($sites as $name => $url) {
            $jobs[] = [
                'index' => (string) count($jobs),
                'group' => (string) $group,
                'name' => (string) $name,
                'url' => (string) $url,
            ];
        }
    }

    return $jobs;
}

function removeTree(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }
    @rmdir($directory);
}

/** @return array<string, mixed> */
function describeResult(array $job, Result $result): array
{
    $mime = strtolower(trim((string) strtok($result->contentType, ';')));
    $detected = ImageInspector::detect($result->body, []);

    $error = '';
    $page = $result->debug['page'] ?? null;
    if (is_array($page) && isset($page['error']) && is_string($page['error'])) {
        $error = $page['error'];
    }
    if ($error === '') {
        $attempts = $result->debug['attempts'] ?? null;
        if (is_array($attempts)) {
            foreach ($attempts as $attempt) {
                if (is_array($attempt) && isset($attempt['error']) && is_string($attempt['error']) && $attempt['error'] !== '') {
                    $error = $attempt['error'];
                    break;
                }
            }
        }
    }

    $valid = true;
    $reason = 'ok';
    if ($result->status === 200) {
        if (!in_array($result->source, ['direct', 'discovered'], true)) {
            $valid = false;
            $reason = 'unexpected_source:' . $result->source;
        }
        if (strpos($mime, 'image/') !== 0) {
            $valid = false;
            $reason = 'non_image_content_type:' . $mime;
        }
        if ($detected === null) {
            $valid = false;
            $reason = 'image_signature_invalid';
        } elseif ($detected !== $mime) {
            $valid = false;
            $reason = 'content_type_mismatch:' . $mime . '/' . $detected;
        }
    } elseif ($result->status === 404) {
        $decoded = json_decode($result->body, true);
        if ($result->source !== 'error' || !is_array($decoded) || !isset($decoded['error'])) {
            $valid = false;
            $reason = 'invalid_error_body';
        } else {
            $reason = (string) $decoded['error'];
        }
    } else {
        $valid = false;
        $reason = 'http_' . $result->status;
    }

    return [
        'index' => (int) ($job['index'] ?? 0),
        'group' => (string) ($job['group'] ?? ''),
        'name' => (string) ($job['name'] ?? ''),
        'url' => (string) ($job['url'] ?? ''),
        'status' => $result->status,
        'source' => $result->source,
        'type' => $mime,
        'detected' => $detected ?? '',
        'bytes' => strlen($result->body),
        'valid' => $valid,
        'reason' => $reason,
        'error' => $error,
        'finalUrl' => $result->finalUrl ?? '',
    ];
}

/** @param array<string, mixed> $options */
function runWorker(array $options): void
{
    $jobsFile = $options['jobsFile'];
    $resultFile = $options['resultFile'];
    if (!is_string($jobsFile) || !is_string($resultFile)) {
        fwrite(STDERR, "worker 模式缺少 --jobs/--result 参数\n");
        exit(1);
    }

    $raw = @file_get_contents($jobsFile);
    $jobs = $raw === false ? null : json_decode($raw, true);
    if (!is_array($jobs)) {
        fwrite(STDERR, "worker 无法读取任务文件：{$jobsFile}\n");
        exit(1);
    }

    $config = Config::fromEnv();
    $fetcher = new Fetcher($config);
    $rows = [];

    foreach ($jobs as $job) {
        if (!is_array($job)) {
            continue;
        }
        $_GET = ['url' => (string) ($job['url'] ?? ''), 'fallback' => '404'];
        $_SERVER['REQUEST_METHOD'] = 'GET';

        try {
            $rows[] = describeResult($job, $fetcher->handle(Request::fromGlobals($config)));
        } catch (\Throwable $exception) {
            $rows[] = [
                'index' => (int) ($job['index'] ?? 0),
                'group' => (string) ($job['group'] ?? ''),
                'name' => (string) ($job['name'] ?? ''),
                'url' => (string) ($job['url'] ?? ''),
                'status' => 0,
                'source' => 'error',
                'type' => '',
                'detected' => '',
                'bytes' => 0,
                'valid' => false,
                'reason' => 'exception: ' . $exception->getMessage(),
                'error' => '',
                'finalUrl' => '',
            ];
        }
    }

    $json = json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($resultFile, $json) === false) {
        fwrite(STDERR, "worker 无法写入结果文件：{$resultFile}\n");
        exit(1);
    }
}

/** @param array<string, mixed> $options */
function main(array $options, array $siteGroups): void
{
    $jobs = flattenJobs($siteGroups);
    if ($options['limit'] > 0) {
        $jobs = array_slice($jobs, 0, (int) $options['limit']);
    }
    if ($jobs === []) {
        fwrite(STDERR, "没有可测试的站点\n");
        exit(1);
    }

    $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'favicon-sites-' . bin2hex(random_bytes(4));
    if (!mkdir($tempDir, 0775, true) && !is_dir($tempDir)) {
        fwrite(STDERR, "无法创建临时目录：{$tempDir}\n");
        exit(1);
    }
    register_shutdown_function(static function () use ($tempDir): void {
        removeTree($tempDir);
    });

    foreach ([
        'MKFAVICONFETCHER_TTL',
        'MKFAVICONFETCHER_NEGATIVE_TTL',
        'MKFAVICONFETCHER_STALE_TTL',
        'MKFAVICONFETCHER_ALLOWED_PORTS',
        'MKFAVICONFETCHER_ALLOW_PRIVATE_HOSTS',
        'MKFAVICONFETCHER_MAX_CANDIDATES',
        'MKFAVICONFETCHER_MAX_HTML_BYTES',
        'MKFAVICONFETCHER_MAX_IMAGE_BYTES',
    ] as $name) {
        putenv($name);
    }
    putenv('MKFAVICONFETCHER_CACHE_DIR=' . $tempDir . DIRECTORY_SEPARATOR . 'cache');
    putenv('MKFAVICONFETCHER_TIMEOUT=' . (int) $options['timeout']);
    putenv('MKFAVICONFETCHER_PRUNE_PROBABILITY=0');

    $workerCount = min((int) $options['workers'], count($jobs));
    $chunks = array_fill(0, $workerCount, []);
    foreach ($jobs as $position => $job) {
        $chunks[$position % $workerCount][] = $job;
    }

    echo '[常用站点 favicon] ' . count($jobs) . ' 个站点，' . $workerCount . ' 个并发，单次超时 ' . (int) $options['timeout'] . " 秒\n";
    echo "抓取中...\n\n";

    $workers = [];
    foreach ($chunks as $index => $chunk) {
        $jobsFile = $tempDir . DIRECTORY_SEPARATOR . 'jobs-' . $index . '.json';
        $resultFile = $tempDir . DIRECTORY_SEPARATOR . 'result-' . $index . '.json';
        $logFile = $tempDir . DIRECTORY_SEPARATOR . 'worker-' . $index . '.log';
        file_put_contents($jobsFile, json_encode($chunk, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
            . ' --worker=' . $index
            . ' --jobs=' . escapeshellarg($jobsFile)
            . ' --result=' . escapeshellarg($resultFile);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $logFile, 'a'],
            2 => ['file', $logFile, 'a'],
        ];
        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            $workers[] = ['exit' => 1, 'resultFile' => $resultFile, 'logFile' => $logFile];
            continue;
        }
        fclose($pipes[0]);
        $workers[] = ['process' => $process, 'resultFile' => $resultFile, 'logFile' => $logFile];
    }

    foreach ($workers as $index => $worker) {
        if (isset($worker['process'])) {
            $workers[$index]['exit'] = proc_close($worker['process']);
        }
    }

    $rows = [];
    $workerErrors = [];
    foreach ($workers as $worker) {
        if (($worker['exit'] ?? 0) !== 0) {
            $log = is_file($worker['logFile']) ? trim((string) file_get_contents($worker['logFile'])) : '';
            $workerErrors[] = '抓取进程异常退出（代码 ' . $worker['exit'] . '）：' . $log;
        }
        $raw = is_file($worker['resultFile']) ? @file_get_contents($worker['resultFile']) : false;
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data)) {
            $workerErrors[] = '抓取进程未返回有效结果：' . $worker['resultFile'];
            continue;
        }
        foreach ($data as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }
    }
    usort($rows, static function (array $a, array $b): int {
        return (int) ($a['index'] ?? 0) <=> (int) ($b['index'] ?? 0);
    });

    printf("%-4s %-14s %-18s %8s  %s\n", '结果', '来源', '类型', '字节', '站点');
    $success = 0;
    $miss = 0;
    $invalid = 0;
    foreach ($rows as $row) {
        $status = (int) ($row['status'] ?? 0);
        $valid = (bool) ($row['valid'] ?? false);
        if ($status === 200 && $valid) {
            $success++;
        } elseif ($status === 404 && $valid) {
            $miss++;
        } else {
            $invalid++;
        }

        $label = $status === 200 ? ($valid ? 'OK' : 'BAD') : ($status === 404 ? 'MISS' : 'BAD');
        $detail = (string) ($row['reason'] ?? '');
        if ((string) ($row['error'] ?? '') !== '') {
            $detail .= ' | ' . $row['error'];
        }
        $host = (string) (parse_url((string) ($row['url'] ?? ''), PHP_URL_HOST) ?? '');
        printf(
            "%-4s %-14s %-18s %8s  %s <%s> [%s]\n",
            $label,
            (string) ($row['source'] ?? ''),
            (string) ($row['type'] ?? '') !== '' ? (string) $row['type'] : '-',
            (int) ($row['bytes'] ?? 0) > 0 ? (string) $row['bytes'] : '-',
            (string) ($row['name'] ?? ''),
            $host,
            $detail
        );
    }

    echo "\n成功 {$success}/" . count($rows) . "，未抓到 {$miss}，异常 {$invalid}\n";

    $checks = 0;
    $failures = [];
    $check = static function (bool $condition, string $message) use (&$checks, &$failures): void {
        $checks++;
        if (!$condition) {
            $failures[] = $message;
        }
    };

    $check(count($rows) === count($jobs), '返回结果数量与站点数量不一致：' . count($rows) . '/' . count($jobs));
    foreach ($rows as $row) {
        if (!(bool) ($row['valid'] ?? false)) {
            $check(false, ($row['name'] ?? '未知站点') . '：' . ($row['reason'] ?? '未知错误'));
        }
    }
    $check($success >= (int) $options['minSuccess'], '成功数量 ' . $success . ' 低于阈值 ' . (int) $options['minSuccess']);
    foreach ($workerErrors as $message) {
        $check(false, $message);
    }

    if (is_string($options['json']) && $options['json'] !== '') {
        $report = [
            'generatedAt' => gmdate('c'),
            'total' => count($rows),
            'success' => $success,
            'miss' => $miss,
            'invalid' => $invalid,
            'workers' => $workerCount,
            'timeout' => (int) $options['timeout'],
            'rows' => $rows,
        ];
        $json = json_encode($report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $check($json !== false && @file_put_contents((string) $options['json'], $json) !== false, 'JSON 报告写入失败：' . $options['json']);
        echo 'JSON 报告：' . $options['json'] . "\n";
    }

    echo "\n";
    if ($failures) {
        echo 'FAIL ' . count($failures) . '/' . $checks . ":\n- " . implode("\n- ", $failures) . "\n";
        exit(1);
    }
    echo "PASS {$checks} site checks\n";
}

$options = parseOptions($argv);
if ($options['workerIndex'] !== null) {
    runWorker($options);
    exit(0);
}
main($options, $siteGroups);
