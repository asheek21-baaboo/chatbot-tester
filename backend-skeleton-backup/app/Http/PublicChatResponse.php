<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\JsonResponse;

final class PublicChatResponse
{
    public const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

    public static function make(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status, [], self::JSON_FLAGS);
    }
}
