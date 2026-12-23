<?php

declare(strict_types=1);

namespace App\Chat;

/**
 * Fields the public agent may see. The raw page URL is not one of them.
 */
final readonly class PublicChatTurn
{
    public function __construct(
        public string $message,
        public string $sessionId,
        public ?string $productHandle,
        public ?string $productName,
    ) {}
}
