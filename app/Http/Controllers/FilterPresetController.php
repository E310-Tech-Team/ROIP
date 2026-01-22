<?php

namespace App\Http\Controllers;

use App\Models\SavedFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FilterPresetController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'filters' => 'required|array',
            'is_default' => 'boolean',
        ]);

        $user = Auth::user();

        // If setting as default, unset other defaults
        if ($request->is_default) {
            SavedFilter::where('user_id', $user->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        $savedFilter = SavedFilter::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'filters' => $request->filters,
            'is_default' => $request->is_default ?? false,
        ]);

        return back()->with('success', 'Filter preset saved successfully!');
    }

    public function destroy($id)
    {
        $savedFilter = SavedFilter::findOrFail($id);
        
        // Check authorization
        if ($savedFilter->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $savedFilter->delete();

        return back()->with('success', 'Filter preset deleted successfully!');
    }

    public function setDefault($id)
    {
        $savedFilter = SavedFilter::findOrFail($id);
        
        // Check authorization
        if ($savedFilter->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Unset other defaults
        SavedFilter::where('user_id', Auth::id())
            ->where('is_default', true)
            ->update(['is_default' => false]);

        // Set this one as default
        $savedFilter->update(['is_default' => true]);

        return back()->with('success', 'Default filter preset updated!');
    }

    public function load($id)
    {
        $savedFilter = SavedFilter::findOrFail($id);
        
        // Check authorization (user's own or shared)
        if ($savedFilter->user_id !== Auth::id() && !$savedFilter->is_shared) {
            abort(403, 'Unauthorized action.');
        }

        // Return filters as JSON
        return response()->json($savedFilter->filters);
    }
}
