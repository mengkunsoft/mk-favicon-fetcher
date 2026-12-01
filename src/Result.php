<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class Result
{
    public int $status;
    public string $body;
    public string $contentType;
    public string $source;
    public string $cacheState;
    public int $createdAt;
    public int $expiresAt;
    public string $etag;
    public ?string $finalUrl;

    /** @var array<string, string> */
    public array $headers;

    /** @var array<string, mixed> */
    public array $debug;

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $debug
     */
    public function __construct(
        int $status,
        string $body,
        string $contentType,
        string $source,
        string $cacheState,
        int $createdAt,
        int $expiresAt,
        array $headers = [],
        array $debug = [],
        ?string $finalUrl = null
    ) {
        $this->status = $status;
        $this->body = $body;
        $this->contentType = $contentType;
        $this->source = $source;
        $this->cacheState = $cacheState;
        $this->createdAt = $createdAt;
        $this->expiresAt = $expiresAt;
        $this->headers = $headers;
        $this->debug = $debug;
        $this->finalUrl = $finalUrl;
        $this->etag = '';
    }
}
