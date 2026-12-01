<?php

declare(strict_types=1);

use MkFaviconFetcher\StaticUrl;

require dirname(__DIR__) . '/autoload.php';

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$directUrl = StaticUrl::urlFromRequestUri($requestUri);
if ($directUrl !== null) {
    $_GET = ['__mkfaviconfetcher_url' => $directUrl];
    require dirname(__DIR__) . '/index.php';
    return true;
}

$path = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '');
if (preg_match('#^/static/v1\.([^/]+)\.svg$#', $path, $match)) {
    $_GET = ['__mkfaviconfetcher_static' => $match[1]];
    require dirname(__DIR__) . '/index.php';
    return true;
}

return false;
