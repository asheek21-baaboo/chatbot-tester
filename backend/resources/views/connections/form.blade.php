@extends('layouts.app')

@section('content')
    <h1>{{ $connection->exists ? 'Edit connection' : 'Add connection' }}</h1>
    <form class="card stack" method="post" action="{{ $connection->exists ? route('connections.update', $connection) : route('connections.store') }}">
        @csrf
        @if ($connection->exists) @method('put') @endif
        <label>Name <input name="name" value="{{ old('name', $connection->name) }}" required></label>
        <label>Chatbot URL <input name="chatbot_url" type="url" value="{{ old('chatbot_url', $connection->chatbot_url) }}" required></label>
        <label>Project slug <input name="project_slug" value="{{ old('project_slug', $connection->project_slug) }}" required></label>
        <label>Order data API URL <input name="data_api_url" type="url" value="{{ old('data_api_url', $connection->data_api_url) }}" required></label>
        <label>Shared secret
            <input name="secret" type="password" autocomplete="new-password" @required(! $connection->exists) placeholder="{{ $connection->exists ? 'Leave empty to keep the saved secret' : 'CHATBOT_PROJECT_SECRET of the host project' }}">
        </label>
        <button type="submit">Save</button>
    </form>
@endsection
