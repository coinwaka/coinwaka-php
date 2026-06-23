<?php

declare(strict_types=1);

namespace Coinwaka;

class Auth
{
    public function __construct(private Coinwaka $client)
    {
    }

    /**
     * Verify a key without moving anything (the safe way to test a live key).
     *
     * @return array<string,mixed>
     */
    public function verify(): array
    {
        return $this->client->request('GET', '/auth/verify');
    }
}
