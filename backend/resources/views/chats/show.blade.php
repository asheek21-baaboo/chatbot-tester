@extends('layouts.app')

@section('title', $chat->scenario_name)

@section('content')
    <div class="title">
        <div>
            <h1>{{ $chat->scenario_name }}</h1>
            <small>{{ $chat->email }} · {{ $chat->order_number ?? 'no order' }} · {{ $chat->connection->name }} · {{ $chat->lang }}</small>
        </div>
        <form method="post" action="{{ route('chats.destroy', $chat) }}" onsubmit="return confirm('Delete this transcript?')">
            @csrf @method('delete')
            <button type="submit" class="link">Delete</button>
        </form>
    </div>

    <div id="log" class="log" aria-live="polite"></div>
    <div id="panel"></div>
    <p id="busy" class="busy" hidden>Waiting for the chatbot…</p>
    <p id="fail" class="banner bad" hidden></p>

    <form id="composer" class="composer">
        <input id="message" autocomplete="off" maxlength="2000" placeholder="Type a reply">
        <button type="submit">Send</button>
    </form>
    <small id="limit"></small>
@endsection

@section('scripts')
    <script>
        window.chat = {{ Js::from([
            'state' => $chat->state(),
            'opening' => $chat->opening_message,
            'urls' => [
                'message' => route('chats.message', $chat),
                'pick' => route('chats.pick', $chat),
                'advance' => route('chats.advance', $chat),
                'refresh' => route('chats.refresh', $chat),
            ],
        ]) }};
    </script>
    <script src="{{ asset('assets/chat.js') }}"></script>
@endsection
