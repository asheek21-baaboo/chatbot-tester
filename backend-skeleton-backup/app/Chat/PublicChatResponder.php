<?php

declare(strict_types=1);

namespace App\Chat;

interface PublicChatResponder
{
    public function reply(PublicChatTurn $turn, int $maxOutputTokens): string;
}
