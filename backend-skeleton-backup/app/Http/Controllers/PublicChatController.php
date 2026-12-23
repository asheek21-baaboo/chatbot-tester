<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Chat\DailyCostCapExceeded;
use App\Chat\DailyCostLedger;
use App\Chat\OutputBudget;
use App\Chat\PublicChatResponder;
use App\Chat\PublicChatTurn;
use App\Http\PublicChatRateLimit;
use App\Http\PublicChatResponse;
use App\Http\Requests\PublicChatRequest;
use App\Storefront\InvalidStorefrontUrl;
use App\Storefront\StorefrontUrlParser;
use Illuminate\Http\JsonResponse;

final class PublicChatController extends Controller
{
    public function __invoke(
        PublicChatRequest $request,
        StorefrontUrlParser $urls,
        DailyCostLedger $ledger,
        OutputBudget $output,
        PublicChatResponder $responder,
    ): JsonResponse {
        $sessionId = (string) $request->validated('session_id');

        $rejection = PublicChatRateLimit::rejectIfExceeded(
            'public-chat:session:'.$sessionId,
            (int) config('public_chat.rate_limit_per_minute_session'),
        );

        if ($rejection !== null) {
            return $rejection;
        }

        $ceiling = (int) config('public_chat.per_request_cost_ceiling');

        try {
            $ledger->reserve($ceiling);
        } catch (DailyCostCapExceeded) {
            return PublicChatResponse::make('Too many requests.', 429);
        }

        $handle = null;
        $pageUrl = $request->validated('page_url');

        if (is_string($pageUrl) && $pageUrl !== '') {
            try {
                $handle = $urls->parse($pageUrl)->handle;
            } catch (InvalidStorefrontUrl) {
                return PublicChatResponse::make('The request could not be processed.', 422);
            }
        }

        $productName = $request->validated('product_name');
        $maxTokens = (int) config('public_chat.max_output_tokens');

        $turn = new PublicChatTurn(
            message: (string) $request->validated('message'),
            sessionId: $sessionId,
            productHandle: $handle,
            productName: is_string($productName) && $productName !== '' ? $productName : null,
        );

        $text = $output->clamp($responder->reply($turn, $maxTokens), $maxTokens);

        return PublicChatResponse::make($text, 200);
    }
}
