<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Scenario;
use App\Services\ChatbotClient;
use App\Services\RecordChatbotResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ChatController extends Controller
{
    public function __construct(private ChatbotClient $chatbot, private RecordChatbotResponse $record) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'connection_id' => ['required', 'exists:connections,id'],
            'email' => ['required', 'email'],
            'scenario_id' => ['required', 'exists:scenarios,id'],
            'order_number' => ['nullable', 'string', 'max:64'],
        ]);

        $scenario = Scenario::query()->findOrFail($validated['scenario_id']);
        $orderNumber = $validated['order_number'] ?? null;

        if ($scenario->needsOrder() && $orderNumber === null) {
            return back()->withErrors(['order_number' => 'This scenario needs an order. Pick one first.']);
        }

        $fill = fn (?string $text): ?string => $text === null ? null : str_replace(Scenario::ORDER_PLACEHOLDER, (string) $orderNumber, $text);

        $chat = Chat::query()->create([
            'connection_id' => $validated['connection_id'],
            'scenario_name' => $scenario->name,
            'email' => $validated['email'],
            'order_number' => $orderNumber,
            'lang' => $scenario->lang,
            'page' => $fill($scenario->page),
            'opening_message' => $fill($scenario->message),
        ]);

        return to_route('chats.show', $chat);
    }

    public function show(Chat $chat): View
    {
        return view('chats.show', ['chat' => $chat->load('connection')]);
    }

    public function destroy(Chat $chat): RedirectResponse
    {
        $chat->delete();

        return to_route('run');
    }

    /**
     * A typed message, or the answer to the chatbot's approval buttons.
     */
    public function message(Request $request, Chat $chat): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required_without:decisions', 'nullable', 'string', 'max:2000'],
            'decisions' => ['nullable', 'array'],
            'decisions.*.action' => ['required', 'in:approve,reject'],
            'label' => ['nullable', 'string', 'max:500'],
        ]);

        $decisions = $validated['decisions'] ?? null;
        $chat->addEntry('user', $decisions === null ? $validated['message'] : ($validated['label'] ?? 'Decision'));
        // Saved first, so a reload during a slow reply does not send it again.
        $chat->save();

        $payload = $decisions === null
            ? ['message' => $validated['message'], 'support_session_id' => $this->openSessionId($chat)]
            : ['decisions' => $decisions];

        $this->record->chat($chat, $this->chatbot->chat($chat, $payload), typed: $decisions === null);

        return response()->json($chat->state());
    }

    public function pick(Request $request, Chat $chat): JsonResponse
    {
        $validated = $request->validate([
            'flow' => ['required', 'string', 'max:8'],
            'order_number' => ['required', 'string', 'max:64'],
        ]);

        $chat->addEntry('user', 'Picked order '.$validated['order_number']);
        $this->record->flow($chat, $this->chatbot->startFlow($chat, $validated['flow'], $validated['order_number']));

        return response()->json($chat->state());
    }

    /**
     * Answer the open flow step: a button, a form, photos or Back.
     */
    public function advance(Request $request, Chat $chat): JsonResponse
    {
        $request->validate([
            'label' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array'],
        ]);

        $sessionId = $chat->support['session_id'] ?? null;
        abort_if($sessionId === null, 409, 'No flow step is open.');

        $chat->addEntry('user', (string) $request->input('label', 'Continue'));
        $fields = Arr::except($request->post(), ['_token', 'label', 'photos']);

        $this->record->flow($chat, $this->chatbot->advanceFlow($chat, $sessionId, $fields, $request->file('photos', [])));

        return response()->json($chat->state());
    }

    /**
     * Re-read a step that waits on something outside the chat.
     */
    public function refresh(Chat $chat): JsonResponse
    {
        $sessionId = $chat->support['session_id'] ?? null;
        abort_if($sessionId === null, 409, 'No flow step is open.');

        $result = $this->chatbot->flow($chat, $sessionId);

        // Only a changed step is worth a new line in the transcript.
        if ($result['status'] !== 200 || ($result['body']['current_node'] ?? null) !== $chat->support['current_node']) {
            $this->record->flow($chat, $result);
        }

        return response()->json($chat->state());
    }

    private function openSessionId(Chat $chat): ?string
    {
        return empty($chat->support['end_state']) ? ($chat->support['session_id'] ?? null) : null;
    }
}
