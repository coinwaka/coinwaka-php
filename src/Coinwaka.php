<?php

declare(strict_types=1);

namespace Coinwaka;

/**
 * Coinwaka Pay API client.
 *
 *   $coinwaka = new \Coinwaka\Coinwaka(['apiKey' => getenv('COINWAKA_SECRET_KEY')]);
 *   $intent = $coinwaka->paymentIntents->create([
 *     'amount' => '2500', 'currency' => 'KES', 'settlement_currency' => 'USDT',
 *     'payment_methods' => ['mpesa', 'card', 'coinwaka_balance'],
 *   ]);
 *   header('Location: ' . $intent['checkout_url']);
 */
class Coinwaka
{
    public PaymentIntents $paymentIntents;
    public PaymentLinks $paymentLinks;
    public Quotes $quotes;
    public Rates $rates;
    public Auth $auth;
    public Webhooks $webhooks;

    private string $apiKey;
    private string $baseUrl;
    private string $version = '2026-06-01';
    private int $timeoutMs;
    private int $maxRetries;

    /**
     * @param array{apiKey:string,baseUrl?:string,timeoutMs?:int,maxRetries?:int} $options
     */
    public function __construct(array $options)
    {
        if (empty($options['apiKey'])) {
            throw new \InvalidArgumentException('Coinwaka: `apiKey` is required.');
        }
        $this->apiKey = $options['apiKey'];
        $this->baseUrl = rtrim($options['baseUrl'] ?? 'https://api.coinwaka.com/v1', '/');
        $this->timeoutMs = $options['timeoutMs'] ?? 30000;
        $this->maxRetries = max(0, $options['maxRetries'] ?? 2);

        $this->paymentIntents = new PaymentIntents($this);
        $this->paymentLinks = new PaymentLinks($this);
        $this->quotes = new Quotes($this);
        $this->rates = new Rates($this);
        $this->auth = new Auth($this);
        $this->webhooks = new Webhooks();
    }

    /**
     * @param array{body?:mixed,query?:array<string,mixed>,idempotencyKey?:?string} $opts
     * @return array<string,mixed>
     */
    public function request(string $method, string $path, array $opts = []): array
    {
        $url = $this->baseUrl . $path;
        if (!empty($opts['query'])) {
            $query = array_filter($opts['query'], static fn ($v) => $v !== null);
            if ($query) {
                $url .= '?' . http_build_query($query);
            }
        }

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
            'Coinwaka-Version: ' . $this->version,
            'User-Agent: coinwaka-php/0.1.0',
        ];
        $body = null;
        if (array_key_exists('body', $opts)) {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($opts['body'] ?? new \stdClass());
        }
        // Idempotency: explicit, or auto-generated for POSTs so a retry is safe.
        $idempotencyKey = $opts['idempotencyKey']
            ?? ($method === 'POST' ? 'cwk_php_' . bin2hex(random_bytes(16)) : null);
        if ($idempotencyKey) {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }

        $lastError = null;
        for ($attempt = 0; $attempt <= $this->maxRetries; $attempt++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT_MS => $this->timeoutMs,
            ]);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($response === false || $curlError !== '') {
                $lastError = $curlError;
                if ($attempt < $this->maxRetries) {
                    usleep(250000 * (2 ** $attempt));
                    continue;
                }
                throw new CoinwakaError(0, null, "Coinwaka: request failed ({$curlError})");
            }

            $json = $response === '' ? [] : json_decode((string) $response, true);
            if ($status >= 200 && $status < 300) {
                return is_array($json) ? $json : [];
            }
            if (($status === 429 || $status >= 500) && $attempt < $this->maxRetries) {
                usleep(250000 * (2 ** $attempt));
                continue;
            }
            $errorBody = is_array($json) && isset($json['error']) && is_array($json['error'])
                ? $json['error']
                : null;
            throw new CoinwakaError($status, $errorBody);
        }

        throw new CoinwakaError(0, null, "Coinwaka: request failed ({$lastError})");
    }
}
