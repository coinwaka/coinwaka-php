<?php

declare(strict_types=1);

namespace Coinwaka;

class PaymentIntents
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
        return $this->client->request('POST', '/payment-intents', [
            'body' => $params,
            'idempotencyKey' => $options['idempotencyKey'] ?? null,
        ]);
    }

    /** @return array<string,mixed> */
    public function retrieve(string $id): array
    {
        return $this->client->request('GET', '/payment-intents/' . rawurlencode($id));
    }

    /**
     * @param array{limit?:int,starting_after?:string,status?:string} $params
     * @return array<string,mixed>
     */
    public function all(array $params = []): array
    {
        return $this->client->request('GET', '/payment-intents', ['query' => $params]);
    }

    /** @return array<string,mixed> */
    public function cancel(string $id): array
    {
        return $this->client->request('POST', '/payment-intents/' . rawurlencode($id) . '/cancel');
    }

    /**
     * @param array{reason?:string} $params
     * @return array<string,mixed>
     */
    public function refundRequest(string $id, array $params = []): array
    {
        return $this->client->request(
            'POST',
            '/payment-intents/' . rawurlencode($id) . '/refund-request',
            ['body' => $params]
        );
    }
}
