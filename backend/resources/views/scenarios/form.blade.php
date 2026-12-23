@extends('layouts.app')

@section('content')
    <h1>{{ $scenario->exists ? 'Edit scenario' : 'Add scenario' }}</h1>
    <form class="card stack" method="post" action="{{ $scenario->exists ? route('scenarios.update', $scenario) : route('scenarios.store') }}">
        @csrf
        @if ($scenario->exists) @method('put') @endif
        <label>Name <input name="name" value="{{ old('name', $scenario->name) }}" required></label>
        <label>First message
            <textarea name="message" rows="3" required>{{ old('message', $scenario->message) }}</textarea>
            <small>Write {order_number} where the picked order number belongs.</small>
        </label>
        <label>Flow (label only) <input name="flow" value="{{ old('flow', $scenario->flow) }}" placeholder="f1"></label>
        <label>Language
            <select name="lang">
                <option value="en" @selected(old('lang', $scenario->lang) === 'en')>English</option>
                <option value="de" @selected(old('lang', $scenario->lang) === 'de')>German</option>
            </select>
        </label>
        <label>Page the customer is on (optional)
            <input name="page" value="{{ old('page', $scenario->page) }}" placeholder="/orders/{order_number}">
        </label>
        <button type="submit">Save</button>
    </form>
@endsection
