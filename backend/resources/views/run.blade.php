@extends('layouts.app')

@section('content')
    @if ($connections->isEmpty())
        <section class="card">
            <h2>Start with a connection</h2>
            <p>Add the project whose orders and chatbot you want to test.</p>
            <a class="button" href="{{ route('connections.create') }}">Add connection</a>
        </section>
    @else
        <form class="card row" method="get" action="{{ route('run') }}">
            <label>Project
                <select name="connection">
                    @foreach ($connections as $option)
                        <option value="{{ $option->id }}" @selected($option->is($connection))>{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grow">Customer email
                <input type="email" name="email" value="{{ $email }}" required placeholder="customer@example.com">
            </label>
            <button type="submit">Load orders</button>
        </form>

        @if ($result !== null)
            @if ($result['error'])
                <p class="banner bad">{{ $result['error'] }}</p>
            @endif
            <p class="banner warn">Chats are real: they can create tickets and returns, and cancel orders in the connected system. Use a test customer.</p>

            <form method="post" action="{{ route('chats.store') }}">
                @csrf
                <input type="hidden" name="connection_id" value="{{ $connection->id }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <section class="card">
                    <h2>Order</h2>
                    @forelse ($result['orders'] as $order)
                        <label class="pick">
                            <input type="radio" name="order_number" value="{{ $order['order_number'] }}" @checked($loop->first)>
                            <span><strong>{{ $order['order_number'] }}</strong> {{ $order['status'] }} <small>{{ $order['order_date'] }}</small></span>
                        </label>
                    @empty
                        <p>No orders for this email. Scenarios without an order number still work.</p>
                    @endforelse
                </section>

                <section class="card">
                    <h2>Scenarios</h2>
                    <table>
                        @forelse ($scenarios as $scenario)
                            <tr>
                                <td><strong>{{ $scenario->name }}</strong><br><small>{{ $scenario->message }}</small></td>
                                <td class="end"><button type="submit" name="scenario_id" value="{{ $scenario->id }}">Chat</button></td>
                            </tr>
                        @empty
                            <tr><td>No scenarios yet. <a href="{{ route('scenarios.create') }}">Add one</a>.</td></tr>
                        @endforelse
                    </table>
                </section>
            </form>
        @endif
    @endif

    @if ($chats->isNotEmpty())
        <section class="card">
            <h2>Recent chats</h2>
            <table>
                @foreach ($chats as $chat)
                    <tr>
                        <td><a href="{{ route('chats.show', $chat) }}">{{ $chat->scenario_name }}</a><br><small>{{ $chat->email }} · {{ $chat->order_number ?? 'no order' }} · {{ $chat->connection->name }}</small></td>
                        <td class="end"><small>{{ $chat->created_at->diffForHumans() }}</small></td>
                    </tr>
                @endforeach
            </table>
        </section>
    @endif
@endsection
