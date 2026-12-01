<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class HtmlParser
{
    /**
     * @return string[]
     */
    public static function candidates(string $html, string $pageUrl, Config $config): array
    {
        $baseUrl = $pageUrl;
        $links = [];

        if (class_exists(\DOMDocument::class)) {
            $previous = libxml_use_internal_errors(true);
            $dom = new \DOMDocument();
            $loaded = $dom->loadHTML('<?xml encoding="UTF-8"?>' . $html);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            if ($loaded) {
                $baseNodes = $dom->getElementsByTagName('base');
                foreach ($baseNodes as $baseNode) {
                    $href = $baseNode->getAttribute('href');
                    if ($href !== '') {
                        $resolvedBase = UrlSafety::resolveLocation($pageUrl, $href, $config);
                        if ($resolvedBase !== null) {
                            $baseUrl = $resolvedBase;
                        }
                        break;
                    }
                }

                foreach ($dom->getElementsByTagName('link') as $link) {
                    $href = trim($link->getAttribute('href'));
                    if ($href === '') {
                        continue;
                    }
                    $rel = strtolower($link->getAttribute('rel'));
                    if (strpos($rel, 'icon') === false) {
                        continue;
                    }
                    $links[] = [
                        'href' => $href,
                        'rel' => $rel,
                        'type' => strtolower($link->getAttribute('type')),
                        'sizes' => strtolower($link->getAttribute('sizes')),
                    ];
                }
            }
        }

        if (!$links) {
            $baseUrl = self::regexBase($html, $pageUrl, $config);
            $links = self::regexLinks($html);
        }

        $scored = [];
        $seen = [];
        foreach ($links as $link) {
            $absolute = UrlSafety::resolveLocation($baseUrl, $link['href'], $config);
            if ($absolute === null || isset($seen[$absolute])) {
                continue;
            }
            $seen[$absolute] = true;
            $scored[] = [
                'url' => $absolute,
                'score' => self::score($link),
            ];
        }

        foreach (['/favicon.ico', '/favicon.png', '/apple-touch-icon.png'] as $default) {
            $absolute = UrlSafety::resolveLocation($baseUrl, $default, $config);
            if ($absolute !== null && !isset($seen[$absolute])) {
                $seen[$absolute] = true;
                $scored[] = [
                    'url' => $absolute,
                    'score' => -100,
                ];
            }
        }

        usort($scored, static function (array $left, array $right): int {
            return $right['score'] <=> $left['score'];
        });

        $result = [];
        foreach (array_slice($scored, 0, $config->maxCandidates) as $item) {
            $result[] = $item['url'];
        }

        return $result;
    }

    /**
     * @param array{href: string, rel: string, type: string, sizes: string} $link
     */
    private static function score(array $link): int
    {
        $score = 0;
        $rel = preg_split('/\s+/', $link['rel']) ?: [];
        if (in_array('apple-touch-icon', $rel, true) || in_array('apple-touch-icon-precomposed', $rel, true)) {
            $score += 40;
        }
        if (in_array('shortcut', $rel, true)) {
            $score += 10;
        }

        $type = $link['type'];
        if ($type === 'image/png') {
            $score += 25;
        } elseif ($type === 'image/x-icon' || $type === 'image/vnd.microsoft.icon') {
            $score += 15;
        } elseif ($type === 'image/svg+xml') {
            $score -= 15;
        } elseif ($type === '') {
            $score -= 5;
        }

        $sizes = $link['sizes'];
        if (strpos($sizes, 'any') !== false) {
            $score += 20;
        } elseif (preg_match('/\b(\d{2,3})x\1\b/', $sizes, $match) && (int) $match[1] >= 64) {
            $score += 15;
        }

        return $score;
    }

    private static function regexBase(string $html, string $pageUrl, Config $config): string
    {
        if (preg_match('/<base\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1/i', $html, $match)) {
            $resolved = UrlSafety::resolveLocation($pageUrl, html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $config);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return $pageUrl;
    }

    /**
     * @return array<int, array{href: string, rel: string, type: string, sizes: string}>
     */
    private static function regexLinks(string $html): array
    {
        $links = [];
        if (!preg_match_all('/<link\b[^>]*>/i', $html, $matches)) {
            return $links;
        }

        foreach ($matches[0] as $tag) {
            if (!preg_match('/\brel\s*=\s*(["\'])(.*?)\1/i', $tag, $rel)) {
                continue;
            }
            $relValue = strtolower(html_entity_decode($rel[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (strpos($relValue, 'icon') === false) {
                continue;
            }
            if (!preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $tag, $href)) {
                continue;
            }

            $type = '';
            if (preg_match('/\btype\s*=\s*(["\'])(.*?)\1/i', $tag, $typeMatch)) {
                $type = strtolower(html_entity_decode($typeMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            $sizes = '';
            if (preg_match('/\bsizes\s*=\s*(["\'])(.*?)\1/i', $tag, $sizeMatch)) {
                $sizes = strtolower(html_entity_decode($sizeMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }

            $links[] = [
                'href' => html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'rel' => $relValue,
                'type' => $type,
                'sizes' => $sizes,
            ];
        }

        return $links;
    }
}
