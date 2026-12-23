<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Connection;
use App\Models\Scenario;
use App\Services\OrderDataClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RunController extends Controller
{
    /**
     * Choose a project and customer email, then a scenario to chat through.
     */
    public function __invoke(Request $request, OrderDataClient $orders): View
    {
        $validated = $request->validate([
            'connection' => ['nullable', 'integer'],
            'email' => ['nullable', 'email'],
        ]);

        $connections = Connection::query()->orderBy('name')->get();
        $connection = $connections->find($validated['connection'] ?? $request->session()->get('connection')) ?? $connections->first();
        $email = $validated['email'] ?? $request->session()->get('email');
        $result = null;

        if ($connection !== null && $email !== null) {
            $request->session()->put(['connection' => $connection->id, 'email' => $email]);
            $result = $orders->ordersByEmail($connection, $email);
        }

        return view('run', [
            'connections' => $connections,
            'connection' => $connection,
            'email' => $email,
            'result' => $result,
            'scenarios' => Scenario::query()->orderBy('name')->get(),
            'chats' => Chat::query()->with('connection')->latest('id')->limit(15)->get(),
        ]);
    }
}
