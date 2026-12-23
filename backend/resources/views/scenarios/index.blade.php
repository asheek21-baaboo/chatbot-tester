@extends('layouts.app')

@section('content')
    <div class="title"><h1>Scenarios</h1><a class="button" href="{{ route('scenarios.create') }}">Add scenario</a></div>
    <section class="card">
        <table>
            @forelse ($scenarios as $scenario)
                <tr>
                    <td><strong>{{ $scenario->name }}</strong> <small>{{ $scenario->lang }}</small><br><small>{{ $scenario->message }}</small></td>
                    <td class="end">
                        <div class="actions">
                            <a href="{{ route('scenarios.edit', $scenario) }}">Edit</a>
                            <form method="post" action="{{ route('scenarios.destroy', $scenario) }}" onsubmit="return confirm('Delete this scenario?')">
                                @csrf @method('delete')
                                <button type="submit" class="link">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td>No scenarios yet.</td></tr>
            @endforelse
        </table>
    </section>
@endsection
