<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\PublicChatResponse;
use App\Storefront\InvalidStorefrontUrl;
use App\Storefront\StorefrontUrlParser;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

final class PublicChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->isJson()) {
            throw new HttpResponseException(
                PublicChatResponse::make('The request could not be processed.', 415),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $messageMax = max(1, (int) config('public_chat.max_message_chars'));
        $nameMax = max(1, (int) config('public_chat.max_product_name_chars'));

        return [
            'session_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,64}$/'],
            'message' => ['required', 'string', 'min:1', 'max:'.$messageMax, function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value) === 1) {
                    $fail('invalid');
                }
            }],
            'page_url' => ['nullable', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || $value === '') {
                    return;
                }

                try {
                    app(StorefrontUrlParser::class)->parse($value);
                } catch (InvalidStorefrontUrl) {
                    $fail('invalid');
                }
            }],
            'product_name' => ['nullable', 'string', 'max:'.$nameMax, function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value)) {
                    return;
                }

                if (preg_match('/[<>\x00-\x1f\x7f]/', $value) === 1) {
                    $fail('invalid');
                }
            }],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            PublicChatResponse::make('The request could not be processed.', 422),
        );
    }
}
