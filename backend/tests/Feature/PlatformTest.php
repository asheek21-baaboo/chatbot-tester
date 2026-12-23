<?php

use App\Models\Chat;
use App\Models\Connection;
use App\Models\Scenario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

it('stores the secret encrypted and keeps it when the edit leaves it empty', function () {
    $connection = testConnection();

    expect(DB::table('connections')->value('secret'))->not->toContain('test-secret');

    $this->put(route('connections.update', $connection), [...$connection->only('name', 'chatbot_url', 'project_slug', 'data_api_url'), 'secret' => ''])
        ->assertRedirect();

    expect($connection->fresh()->secret)->toBe('test-secret');
});

it('loads orders with a signed data API request', function () {
    testConnection();
    Http::fake(['shop.test/*' => Http::response(['orders' => [['order_number' => 'bb1', 'status' => 'Open', 'order_date' => '2026-12-01']]])]);

    $this->get(route('run', ['email' => 'jane@example.com']))->assertOk()->assertSee('bb1');

    Http::assertSent(function (Request $request) {
        $expected = hash_hmac('sha256', implode("\n", [
            $request->header('X-Chat-Timestamp')[0], 'get', '/api/chat-data/orders-by-email', 'email=jane%40example.com',
        ]), 'test-secret');

        return $request->header('X-Chat-Signature')[0] === $expected;
    });
});

it('starts a chat with the picked order in the scenario message', function () {
    $connection = testConnection();
    $this->seed(DatabaseSeeder::class);
    $scenario = Scenario::query()->where('name', 'F3 · Cancel order')->firstOrFail();
    $data = ['connection_id' => $connection->id, 'email' => 'jane@example.com', 'scenario_id' => $scenario->id];

    $this->post(route('chats.store'), $data)->assertSessionHasErrors('order_number');

    $this->post(route('chats.store'), [...$data, 'order_number' => 'bb1'])->assertRedirect();

    expect(Chat::query()->sole()->opening_message)->toBe('Please cancel my order bb1.');
    $this->get(route('chats.show', Chat::query()->sole()))->assertOk();
});

it('sends a message as the customer and records the reply and flow step', function () {
    $chat = testChat();
    Http::fake(['bot.test/*' => Http::response([
        'reply' => 'Here is your order.',
        'conversation_id' => '0198c2b4-0000-7000-8000-000000000001',
        'messages_remaining' => 4,
        'max_messages' => 5,
        'support' => ['session_id' => 's1', 'flow_key' => 'f1', 'current_node' => 'd1', 'end_state' => null, 'node' => ['type' => 'choice', 'text' => 'Anything else?']],
    ])]);

    $this->postJson(route('chats.message', $chat), ['message' => 'Where is my order?'])
        ->assertOk()
        ->assertJsonPath('entries.1.text', 'Here is your order.')
        ->assertJsonPath('entries.2.text', 'Anything else?')
        ->assertJsonPath('support.session_id', 's1');

    Http::assertSent(function (Request $request) {
        [$encoded, $signature] = explode('.', str_replace('Bearer ', '', $request->header('Authorization')[0]));
        $payload = json_decode(base64_decode(strtr($encoded, '-_', '+/')), true);

        return $request->url() === 'https://bot.test/api/chat'
            && $signature === hash_hmac('sha256', $encoded, 'test-secret')
            && $payload['project'] === 'shop'
            && $payload['email'] === 'jane@example.com';
    });

    // Typing while the step is open names it, so the chatbot can treat the text as its answer.
    $this->postJson(route('chats.message', $chat), ['message' => 'No'])->assertOk();

    Http::assertSent(fn (Request $request) => ($request->data()['support_session_id'] ?? null) === 's1');
});

it('shows chatbot errors in the transcript', function () {
    Http::fake(['bot.test/*' => Http::response(['message' => 'Unauthenticated.'], 401)]);

    $this->postJson(route('chats.message', testChat()), ['message' => 'Hi'])
        ->assertOk()
        ->assertJsonPath('entries.1.role', 'error')
        ->assertJsonPath('entries.1.text', '401 Unauthenticated.');
});

it('forwards photos for each item to the open flow step', function () {
    $chat = testChat(['support' => ['session_id' => 's1', 'current_node' => 'd2']]);
    Http::fake(['bot.test/*' => Http::response(['session_id' => 's1', 'flow_key' => 'f2', 'current_node' => 'd3', 'node' => []])]);

    $this->post(route('chats.advance', $chat), [
        'label' => 'Sent item details',
        'photos' => ['item-1' => [UploadedFile::fake()->image('a.jpg')]],
        'sealed' => ['item-2' => '1'],
    ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('support.current_node', 'd3');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://bot.test/api/support/sessions/s1/advance'
        && $request->isMultipart()
        && str_contains($request->body(), 'name="photos[item-1][]"; filename="a.jpg"')
        && str_contains($request->body(), 'name="sealed[item-2]"'));
});

it('refuses requests from other machines', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])->get('/')->assertForbidden();
});

it('renders every admin page', function () {
    $connection = testConnection();
    $this->seed(DatabaseSeeder::class);

    foreach ([
        route('connections.index'), route('connections.create'), route('connections.edit', $connection),
        route('scenarios.index'), route('scenarios.create'), route('scenarios.edit', Scenario::query()->firstOrFail()),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    expect(Connection::query()->count())->toBe(1);
});
