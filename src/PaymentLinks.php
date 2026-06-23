<?php

declare(strict_types=1);

namespace Coinwaka;

class PaymentLinks
{
    public function __construct(private Coinwaka $client)
    {
    }

    /**
     * @param array<string,mixed> $params
     * @param array{idempotencyKey?:string} $options
     * @return array<string,mixed>
     */
    public function create(array $params, array $options = []): array
    {
        return $this->client->request('POST', '/payment-links', [
            'body' => $params,
            'idempotencyKey' => $options['idempotencyKey'] ?? null,
        ]);
    }

    /** @return array<string,mixed> */
    public function retrieve(string $id): array
    {
        return $this->client->request('GET', '/payment-links/' . rawurlencode($id));
    }
}
