<?php

namespace App\Http\Controllers;

use App\Models\Initiative;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InitiativeController extends Controller
{
    public function index(): Response
    {
        // $this->authorize('viewAny', Initiative::class); // Optional since everyone can view
        $initiatives = Initiative::withCount('outreachSessions')->latest()->get();

        return response()
            ->view('initiatives.index', compact('initiatives'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function create(): View
    {
        $this->authorize('create', Initiative::class);
        return view('initiatives.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Initiative::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'custom_fields' => 'nullable|array', // We will accept JSON/Array of fields
            'custom_fields.*.label' => 'required|string',
            'custom_fields.*.description' => 'nullable|string',
            'custom_fields.*.type' => 'required|string|in:text,number,textarea,select,boolean,date,file,date_range',
            'custom_fields.*.required' => 'boolean',
            'custom_fields.*.options' => 'nullable|string', // comma separated for select
        ]);

        Initiative::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => 'active',
            'custom_fields' => $validated['custom_fields'] ?? [],
        ]);

        return redirect()->route('initiatives.index', ['refresh' => now()->timestamp])->with('success', 'Initiative created successfully.');
    }

    public function edit(Initiative $initiative): View
    {
        $this->authorize('update', $initiative);
        return view('initiatives.edit', compact('initiative'));
    }

    public function update(Request $request, Initiative $initiative)
    {
        $this->authorize('update', $initiative);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'custom_fields' => 'nullable|array',
            'custom_fields.*.label' => 'required|string',
            'custom_fields.*.description' => 'nullable|string',
            'custom_fields.*.type' => 'required|string|in:text,number,textarea,select,boolean,date,file,date_range',
            'custom_fields.*.required' => 'boolean',
            'custom_fields.*.options' => 'nullable|string',
        ]);

        $initiative->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'],
            'custom_fields' => $validated['custom_fields'] ?? [],
        ]);

        return redirect()->route('initiatives.index')->with('success', 'Initiative updated successfully.');
    }
}
