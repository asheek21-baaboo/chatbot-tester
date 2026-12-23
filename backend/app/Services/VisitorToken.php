<?php

namespace App\Services;

use App\Models\Connection;

/**
 * The signed token a host site gives its logged-in customer, so the chatbot
 * treats the test as that customer.
 */
class VisitorToken
{
    public function issue(Connection $connection, string $email): string
    {
        $encoded = rtrim(strtr(base64_encode((string) json_encode([
            'project' => $connection->project_slug,
            'uid' => 'tester-'.substr(hash('sha256', strtolower($email)), 0, 16),
            'email' => $email,
            'name' => strstr($email, '@', true) ?: 'Tester',
            'exp' => time() + 7200,
        ], JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');

        return $encoded.'.'.hash_hmac('sha256', $encoded, $connection->secret);
    }
}
