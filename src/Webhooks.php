<?php

declare(strict_types=1);

namespace Coinwaka;

class Webhooks
{
    /**
     * Verify a webhook signature and return the decoded event. Throws a
     * CoinwakaError if the signature is invalid or the timestamp is stale.
     *
     * The signature is HMAC-SHA256 (hex) over `<timestamp>.<rawBody>`, where
     * timestamp is the `Coinwaka-Timestamp` header and the signature is the
     * `Coinwaka-Signature` header. Pass the RAW request body.
     *
     * @return array<string,mixed>
     */
    public function verify(
        string $payload,
        string $signature,
        string $timestamp,
        string $secret,
        int $toleranceSec = 300
    ): array {
        if (!is_numeric($timestamp)) {
            throw new CoinwakaError(400, ['code' => 'invalid_signature', 'message' => 'Bad timestamp.']);
        }
        $ts = (int) $timestamp;
        if ($ts <= 0 || abs(time() - $ts) > $toleranceSec) {
            throw new CoinwakaError(
                400,
                ['code' => 'invalid_signature', 'message' => 'Timestamp outside tolerance.']
            );
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        if (!hash_equals($expected, $signature)) {
            throw new CoinwakaError(
                400,
                ['code' => 'invalid_signature', 'message' => 'Signature mismatch.']
            );
        }
        $event = json_decode($payload, true);
        if (!is_array($event)) {
            throw new CoinwakaError(400, ['code' => 'invalid_signature', 'message' => 'Invalid payload.']);
        }
        return $event;
    }
}
