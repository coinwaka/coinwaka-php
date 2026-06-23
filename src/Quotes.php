<?php

declare(strict_types=1);

namespace Coinwaka;

class Quotes
{
    public function __construct(private Coinwaka $client)
    {
    }

    /**
     * @param array{source_currency:string,target_asset:string,amount:string,side?:string} $params
     * @return array<string,mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/quotes', ['body' => $params]);
    }
}
