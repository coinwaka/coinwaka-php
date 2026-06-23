<?php

declare(strict_types=1);

namespace Coinwaka;

class Rates
{
    public function __construct(private Coinwaka $client)
    {
    }

    /** @return array<string,mixed> */
    public function retrieve(): array
    {
        return $this->client->request('GET', '/rates');
    }
}
