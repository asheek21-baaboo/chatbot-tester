<?php

declare(strict_types=1);

namespace App\Chat;

/**
 * Placeholder until the public agent is connected. It does not read the visitor's text.
 */
final class StaticPublicChatResponder implements PublicChatResponder
{
    public function reply(PublicChatTurn $turn, int $maxOutputTokens): string
    {
        return 'Thanks. I can help with products on this store.';
    }
}
