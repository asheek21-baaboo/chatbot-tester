<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class PublicChatExceptionRenderer
{
    public function __invoke(Throwable $exception, Request $request): ?Response
    {
        if (! $request->is('api/public/*')) {
            return null;
        }

        if ($exception instanceof HttpResponseException) {
            return $exception->getResponse();
        }

        $status = $exception instanceof ValidationException
            ? 422
            : ($exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500);

        $message = match ($status) {
            503 => 'The assistant is unavailable.',
            429 => 'Too many requests.',
            default => 'The request could not be processed.',
        };

        return PublicChatResponse::make($message, $status);
    }
}
