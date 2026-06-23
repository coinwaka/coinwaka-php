<?php

declare(strict_types=1);

namespace Coinwaka;

/**
 * Thrown for any non-2xx Coinwaka API response, carrying the standard error
 * envelope fields (spec §24). `getRequestId()` is what you quote to support.
 */
class CoinwakaError extends \Exception
{
    public string $type;
    public ?string $apiCode;
    public ?string $param;
    public ?string $requestId;
    public int $statusCode;
    public ?string $docsUrl;

    /**
     * @param array<string,mixed>|null $body The decoded `error` object, if any.
     */
    public function __construct(int $status, ?array $body = null, ?string $fallback = null)
    {
        $message = $body['message'] ?? $fallback ?? "Coinwaka API error (HTTP {$status})";
        parent::__construct($message);
        $this->type = $body['type'] ?? 'api_error';
        $this->apiCode = $body['code'] ?? null;
        $this->param = $body['param'] ?? null;
        $this->requestId = $body['request_id'] ?? null;
        $this->statusCode = $status;
        $this->docsUrl = $body['docs_url'] ?? null;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }
}
