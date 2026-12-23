<?php

namespace App\Services;

use App\Models\Chat;
use Illuminate\Support\Arr;

/**
 * Writes what the chatbot answered into the test chat.
 */
class RecordChatbotResponse
{
    /**
     * A reply from POST /api/chat.
     *
     * @param  array{status: int, body: array<string, mixed>}  $result
     */
    public function chat(Chat $chat, array $result, bool $typed): void
    {
        if ($this->failed($chat, $result)) {
            return;
        }

        $body = $result['body'];
        $chat->conversation_id = $body['conversation_id'] ?? $chat->conversation_id;

        if (isset($body['messages_remaining'], $body['max_messages'])) {
            $chat->limit = Arr::only($body, ['messages_remaining', 'max_messages']);
        }

        $reply = (string) ($body['reply'] ?? '');
        $approvals = $body['approvals'] ?? [];
        $picker = $body['support_picker'] ?? null;

        if ($reply !== '' || $approvals !== [] || $picker !== null) {
            $chat->addEntry('assistant', $reply, [
                'approvals' => $approvals,
                'picker' => $picker,
                'notice' => $body['notice'] ?? $body['disclaimer'] ?? null,
                'raw' => $body,
            ]);
        }

        if (isset($body['support']['session_id'])) {
            $this->step($chat, $body['support'], $reply);
        } elseif ($typed) {
            // The chatbot closes an open step when a typed message does not answer it.
            $chat->support = null;
        }

        $chat->save();
    }

    /**
     * A flow step from the support session endpoints.
     *
     * @param  array{status: int, body: array<string, mixed>}  $result
     */
    public function flow(Chat $chat, array $result): void
    {
        if ($this->failed($chat, $result)) {
            return;
        }

        $chat->conversation_id = $result['body']['conversation_id'] ?? $chat->conversation_id;
        $this->step($chat, $result['body']);
        $chat->save();
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function step(Chat $chat, array $session, string $alreadyShown = ''): void
    {
        $node = $session['node'] ?? [];
        $text = collect([$node['lead'] ?? null, $node['text'] ?? null])
            ->filter(fn (mixed $line): bool => is_string($line) && trim($line) !== '' && trim($line) !== trim($alreadyShown))
            ->implode("\n\n");

        $chat->support = $session;
        $chat->addEntry('flow', $text, [
            'step' => strtoupper((string) ($session['flow_key'] ?? '')).' · '.($session['current_node'] ?? ''),
            'end_state' => $session['end_state'] ?? null,
            'raw' => $session,
        ]);
    }

    /**
     * @param  array{status: int, body: array<string, mixed>}  $result
     */
    private function failed(Chat $chat, array $result): bool
    {
        if ($result['status'] >= 200 && $result['status'] < 300) {
            return false;
        }

        $errors = collect($result['body']['errors'] ?? [])->flatten()->implode(' ');
        $message = $errors !== '' ? $errors : ($result['body']['message'] ?? 'No details.');

        $chat->addEntry('error', trim(($result['status'] ?: '').' '.$message), ['raw' => $result['body']]);
        $chat->save();

        return true;
    }
}
