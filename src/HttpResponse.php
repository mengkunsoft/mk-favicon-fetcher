<?php

declare(strict_types=1);

namespace MkFaviconFetcher;

final class HttpResponse
{
    public int $status;

    /** @var array<string, string> */
    public array $headers;

    public string $body;
    public string $finalUrl;
    public ?string $error;
    public bool $limited;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        int $status,
        array $headers,
        string $body,
        string $finalUrl,
        ?string $error = null,
        bool $limited = false
    ) {
        $this->status = $status;
        $this->headers = $headers;
        $this->body = $body;
        $this->finalUrl = $finalUrl;
        $this->error = $error;
        $this->limited = $limited;
    }

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
