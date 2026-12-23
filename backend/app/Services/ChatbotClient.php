<?php

namespace App\Services;

use App\Models\Chat;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Talks to the chatbot backend the way the storefront widget does. Every
 * method answers with the status and the decoded body; status 0 means the
 * chatbot could not be reached.
 */
class ChatbotClient
{
    public function __construct(private VisitorToken $tokens) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: int, body: array<string, mixed>}
     */
    public function chat(Chat $chat, array $payload): array
    {
        return $this->send($chat, fn (PendingRequest $request, string $base): Response => $request->post($base.'/chat', array_filter([
            ...$payload,
            'conversation_id' => $chat->conversation_id,
            'page' => $chat->page,
            'lang' => $chat->lang,
        ], fn (mixed $value): bool => $value !== null && $value !== '')));
    }

    /**
     * A free, read-only call that shows whether the token is accepted.
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public function ping(Chat $chat): array
    {
        return $this->send($chat, fn (PendingRequest $request, string $base): Response => $request->get($base.'/widget-config'));
    }

    /**
     * Start the flow the customer picked an order for.
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public function startFlow(Chat $chat, string $flow, string $orderNumber): array
    {
        return $this->send($chat, fn (PendingRequest $request, string $base): Response => $request->post($base.'/support/sessions', array_filter([
            'flow' => $flow,
            'order_number' => $orderNumber,
            'entry_point' => 'chat',
            'conversation_id' => $chat->conversation_id,
            'lang' => $chat->lang,
        ])));
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    public function flow(Chat $chat, string $sessionId): array
    {
        return $this->send($chat, fn (PendingRequest $request, string $base): Response => $request->get($base.'/support/sessions/'.$sessionId, ['lang' => $chat->lang]));
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<int|string, mixed>  $photos  A list, or lists keyed by item id.
     * @return array{status: int, body: array<string, mixed>}
     */
    public function advanceFlow(Chat $chat, string $sessionId, array $fields, array $photos = []): array
    {
        return $this->send($chat, function (PendingRequest $request, string $base) use ($chat, $sessionId, $fields, $photos): Response {
            $url = $base.'/support/sessions/'.$sessionId.'/advance';
            $fields = [...$fields, 'lang' => $chat->lang];

            if ($photos === []) {
                return $request->post($url, $fields);
            }

            foreach ($photos as $key => $value) {
                $files = is_array($value) ? $value : [$value];
                $name = is_array($value) ? "photos[{$key}][]" : 'photos[]';

                foreach ($files as $file) {
                    /** @var UploadedFile $file */
                    $request->attach($name, $file->getContent(), $file->getClientOriginalName());
                }
            }

            return $request->post($url, $this->multipart($fields));
        });
    }

    /**
     * Nested fields as the flat parts a multipart body needs.
     *
     * @param  array<int|string, mixed>  $fields
     * @return list<array{name: string, contents: string}>
     */
    private function multipart(array $fields, string $prefix = ''): array
    {
        $parts = [];

        foreach ($fields as $key => $value) {
            $name = $prefix === '' ? (string) $key : "{$prefix}[{$key}]";

            $parts = is_array($value)
                ? [...$parts, ...$this->multipart($value, $name)]
                : [...$parts, ['name' => $name, 'contents' => (string) $value]];
        }

        return $parts;
    }

    /**
     * @param  callable(PendingRequest, string): Response  $call
     * @return array{status: int, body: array<string, mixed>}
     */
    private function send(Chat $chat, callable $call): array
    {
        $connection = $chat->connection;
        $request = Http::acceptJson()->timeout(120)->withToken($this->tokens->issue($connection, $chat->email));

        try {
            $response = $call($request, rtrim($connection->chatbot_url, '/').'/api');
        } catch (ConnectionException $exception) {
            return ['status' => 0, 'body' => ['message' => 'Could not reach the chatbot: '.$exception->getMessage()]];
        }

        $body = $response->json();

        return ['status' => $response->status(), 'body' => is_array($body) ? $body : []];
    }
}
