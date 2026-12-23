<?php

declare(strict_types=1);

namespace App\Chat;

/**
 * Hard ceiling on assistant text. Four characters stand in for one token.
 */
final class OutputBudget
{
    public function clamp(string $text, ?int $maxTokens = null): string
    {
        $tokens = $maxTokens ?? (int) config('public_chat.max_output_tokens');

        if ($tokens < 1) {
            return '';
        }

        $maxBytes = $tokens * 4;

        if (strlen($text) <= $maxBytes) {
            return $text;
        }

        return mb_strcut($text, 0, $maxBytes, 'UTF-8');
    }
}
