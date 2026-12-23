<?php

namespace App\Http\Controllers;

use App\Models\Scenario;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScenarioController extends Controller
{
    public function index(): View
    {
        return view('scenarios.index', ['scenarios' => Scenario::query()->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('scenarios.form', ['scenario' => new Scenario(['lang' => 'en'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Scenario::query()->create($this->validated($request));

        return to_route('scenarios.index')->with('status', 'Scenario saved.');
    }

    public function edit(Scenario $scenario): View
    {
        return view('scenarios.form', ['scenario' => $scenario]);
    }

    public function update(Request $request, Scenario $scenario): RedirectResponse
    {
        $scenario->update($this->validated($request));

        return to_route('scenarios.index')->with('status', 'Scenario saved.');
    }

    public function destroy(Scenario $scenario): RedirectResponse
    {
        $scenario->delete();

        return to_route('scenarios.index')->with('status', 'Scenario deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'flow' => ['nullable', 'string', 'max:8'],
            'message' => ['required', 'string', 'max:2000'],
            'lang' => ['required', 'in:en,de'],
            'page' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
