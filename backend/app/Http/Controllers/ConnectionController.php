<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConnectionRequest;
use App\Models\Chat;
use App\Models\Connection;
use App\Services\ChatbotClient;
use App\Services\OrderDataClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConnectionController extends Controller
{
    public function index(): View
    {
        return view('connections.index', ['connections' => Connection::query()->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('connections.form', ['connection' => new Connection([
            'name' => 'customer-baaboo (local)',
            'chatbot_url' => 'https://chatbot-backend.test',
            'project_slug' => 'customer-baaboo',
            'data_api_url' => 'https://customer-baaboo.test/api/chat-data',
        ])]);
    }

    public function store(ConnectionRequest $request): RedirectResponse
    {
        Connection::query()->create($request->validated());

        return to_route('connections.index')->with('status', 'Connection saved.');
    }

    public function edit(Connection $connection): View
    {
        return view('connections.form', ['connection' => $connection]);
    }

    public function update(ConnectionRequest $request, Connection $connection): RedirectResponse
    {
        $data = $request->validated();

        // An empty secret field keeps the saved one.
        if (blank($data['secret'] ?? null)) {
            unset($data['secret']);
        }

        $connection->update($data);

        return to_route('connections.index')->with('status', 'Connection saved.');
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        $connection->delete();

        return to_route('connections.index')->with('status', 'Connection deleted.');
    }

    /**
     * Check the secret against both the data API and the chatbot.
     */
    public function test(Request $request, Connection $connection, OrderDataClient $orders, ChatbotClient $chatbot): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'email']])['email'];

        $data = $orders->ordersByEmail($connection, $email);
        $bot = $chatbot->ping((new Chat(['email' => $email]))->setRelation('connection', $connection));

        return to_route('connections.index')->with('test', [
            $data['error'] === null
                ? ['ok' => true, 'text' => 'Data API: OK, '.count($data['orders']).' order(s) for '.$email.'.']
                : ['ok' => false, 'text' => $data['error']],
            $bot['status'] === 200
                ? ['ok' => true, 'text' => 'Chatbot: OK, token accepted.']
                : ['ok' => false, 'text' => 'Chatbot answered '.$bot['status'].': '.($bot['body']['message'] ?? 'unexpected response')],
        ]);
    }
}
