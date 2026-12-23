<?php

namespace App\Services;

use App\Models\Connection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Reads orders from the project's signed chat data API, the same one the
 * chatbot reads.
 */
class OrderDataClient
{
    /**
     * @return array{orders: list<array<string, mixed>>, error: ?string}
     */
    public function ordersByEmail(Connection $connection, string $email): array
    {
        $url = rtrim($connection->data_api_url, '/').'/orders-by-email';
        $query = ['email' => $email];
        $timestamp = (string) time();

        $signature = hash_hmac('sha256', implode("\n", [
            $timestamp,
            'get',
            parse_url($url, PHP_URL_PATH) ?: '/',
            http_build_query($query),
        ]), $connection->secret);

        try {
            $response = Http::acceptJson()
                ->timeout(20)
                ->withHeaders(['X-Chat-Timestamp' => $timestamp, 'X-Chat-Signature' => $signature])
                ->get($url, $query);
        } catch (ConnectionException $exception) {
            return ['orders' => [], 'error' => 'Could not reach the data API: '.$exception->getMessage()];
        }

        if (! $response->successful() || ! is_array($response->json('orders'))) {
            return ['orders' => [], 'error' => 'Data API answered '.$response->status().': '.($response->json('message') ?? 'unexpected response')];
        }

        return ['orders' => array_values($response->json('orders')), 'error' => null];
    }
}
