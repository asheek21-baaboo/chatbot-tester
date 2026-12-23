@extends('layouts.app')

@section('content')
    <div class="title"><h1>Connections</h1><a class="button" href="{{ route('connections.create') }}">Add connection</a></div>

    @forelse ($connections as $connection)
        <section class="card">
            <div class="title">
                <h2>{{ $connection->name }}</h2>
                <div class="actions">
                    <a href="{{ route('connections.edit', $connection) }}">Edit</a>
                    <form method="post" action="{{ route('connections.destroy', $connection) }}" onsubmit="return confirm('Delete this connection and its chats?')">
                        @csrf @method('delete')
                        <button type="submit" class="link">Delete</button>
                    </form>
                </div>
            </div>
            <p><small>Chatbot</small> {{ $connection->chatbot_url }}<br><small>Orders</small> {{ $connection->data_api_url }}<br><small>Project</small> {{ $connection->project_slug }}</p>
            <form class="row" method="post" action="{{ route('connections.test', $connection) }}">
                @csrf
                <label class="grow">Test with email
                    <input type="email" name="email" value="{{ session('email') }}" required>
                </label>
                <button type="submit">Test</button>
            </form>
        </section>
    @empty
        <p>No connections yet.</p>
    @endforelse
@endsection
