<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Chatbot tester')</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body>
    <header>
        <strong>Chatbot tester</strong>
        <nav>
            <a href="{{ route('run') }}" @class(['on' => request()->routeIs('run', 'chats.*')])>Run</a>
            <a href="{{ route('scenarios.index') }}" @class(['on' => request()->routeIs('scenarios.*')])>Scenarios</a>
            <a href="{{ route('connections.index') }}" @class(['on' => request()->routeIs('connections.*')])>Connections</a>
        </nav>
    </header>
    <main>
        @if (session('status'))
            <p class="banner ok">{{ session('status') }}</p>
        @endif
        @foreach (session('test', []) as $line)
            <p @class(['banner', 'ok' => $line['ok'], 'bad' => ! $line['ok']])>{{ $line['text'] }}</p>
        @endforeach
        @if ($errors->any())
            <p class="banner bad">{{ $errors->first() }}</p>
        @endif
        @yield('content')
    </main>
    @yield('scripts')
</body>
</html>
