<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class Cache
{
    private string $directory;
    private float $pruneProbability;
    private bool $available;
    private int $staleTtl;

    public function __construct(Config $config)
    {
        $this->directory = rtrim($config->cacheDir, '/\\');
        $this->pruneProbability = $config->pruneProbability;
        $this->staleTtl = $config->staleTtl;
        $this->available = self::ensureDirectory($this->directory);
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    /**
     * @param array<string, mixed> $parts
     */
    public function key(array $parts): string
    {
        $json = json_encode($parts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', $json === false ? '' : $json);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(string $key): ?array
    {
        if (!$this->available) {
            return null;
        }

        $handle = @fopen($this->path($key), 'rb');
        if ($handle === false) {
            return null;
        }

        @flock($handle, LOCK_SH);
        $line = fgets($handle);
        $body = (string) stream_get_contents($handle);
        @flock($handle, LOCK_UN);
        fclose($handle);

        if ($line === false) {
            return null;
        }

        $meta = json_decode(trim($line), true);
        if (!is_array($meta) || strlen($body) !== (int) ($meta['bodyLength'] ?? -1)) {
            return null;
        }

        $now = time();
        $meta['body'] = $body;
        $meta['fresh'] = $now < (int) ($meta['expiresAt'] ?? 0);
        $meta['stale'] = $now < (int) ($meta['staleUntil'] ?? 0);

        return $meta;
    }

    /**
     * @param array<string, mixed> $meta
     */
    public function write(string $key, array $meta, string $body, int $ttl, ?int $staleTtl = null): void
    {
        if (!$this->available) {
            return;
        }

        $directory = dirname($this->path($key));
        if (!self::ensureDirectory($directory)) {
            $this->available = false;
            return;
        }

        $now = time();
        $window = $staleTtl ?? $this->staleTtl;
        $meta['createdAt'] = $now;
        $meta['expiresAt'] = $now + $ttl;
        $meta['staleUntil'] = $now + $ttl + max(0, $window);
        $meta['bodyLength'] = strlen($body);

        $json = json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        $path = $this->path($key);
        $temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporary, $json . "\n" . $body, LOCK_EX) === false) {
            return;
        }
        @chmod($temporary, 0644);
        if (!@rename($temporary, $path)) {
            @unlink($temporary);
            return;
        }

        if ($this->pruneProbability > 0 && random_int(1, 100000) <= (int) ($this->pruneProbability * 100000)) {
            $this->prune();
        }
    }

    /**
     * @return resource|null
     */
    public function acquire(string $key, bool $nonBlocking = true)
    {
        if (!$this->available) {
            return null;
        }

        $directory = dirname($this->path($key));
        if (!self::ensureDirectory($directory)) {
            return null;
        }

        $handle = @fopen($directory . DIRECTORY_SEPARATOR . substr($key, 2) . '.lock', 'c');
        if ($handle === false) {
            return null;
        }

        $acquired = $nonBlocking
            ? @flock($handle, LOCK_EX | LOCK_NB)
            : @flock($handle, LOCK_EX);
        if (!$acquired) {
            fclose($handle);
            return null;
        }

        return $handle;
    }

    /**
     * @param resource $handle
     */
    public function release($handle): void
    {
        @flock($handle, LOCK_UN);
        fclose($handle);
    }

    private function path(string $key): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . substr($key, 0, 2) . DIRECTORY_SEPARATOR . $key . '.cache';
    }

    private function prune(): void
    {
        $now = time();
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . '*') ?: [];
        foreach ($files as $file) {
            if (substr($file, -6) === '.cache') {
                $staleUntil = self::readStaleUntil($file);
                if ($staleUntil !== null && $staleUntil > $now) {
                    continue;
                }
                @unlink($file);
            } elseif (substr($file, -5) === '.lock' || substr($file, -4) === '.tmp') {
                $modified = @filemtime($file);
                if ($modified !== false && $modified < $now - 3600) {
                    @unlink($file);
                }
            }
        }
    }

    private static function readStaleUntil(string $file): ?int
    {
        $handle = @fopen($file, 'rb');
        if ($handle === false) {
            return null;
        }
        $line = fgets($handle);
        fclose($handle);
        if ($line === false) {
            return null;
        }
        $meta = json_decode(trim($line), true);
        if (!is_array($meta) || !isset($meta['staleUntil'])) {
            return null;
        }

        return (int) $meta['staleUntil'];
    }

    private static function ensureDirectory(string $directory): bool
    {
        return is_dir($directory) || (@mkdir($directory, 0775, true) && is_dir($directory)) || is_dir($directory);
    }
}
