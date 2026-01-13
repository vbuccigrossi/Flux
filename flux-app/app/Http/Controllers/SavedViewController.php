<?php

namespace App\Http\Controllers;

use App\Models\SavedView;
use Illuminate\Http\Request;

class SavedViewController extends Controller
{
    /**
     * Get all saved views for the current user.
     */
    public function index(Request $request)
    {
        $projectId = $request->input('project_id');

        $query = SavedView::forUser(auth()->id())
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($projectId) {
            $query->forProject($projectId);
        }

        $views = $query->get();

        return response()->json(['views' => $views]);
    }

    /**
     * Store a new saved view.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'project_id' => 'nullable|exists:projects,id',
            'filters' => 'required|array',
            'is_default' => 'boolean',
        ]);

        // If setting as default, unset other defaults
        if ($validated['is_default'] ?? false) {
            SavedView::forUser(auth()->id())
                ->when($validated['project_id'] ?? null, function ($q, $projectId) {
                    $q->where('project_id', $projectId);
                }, function ($q) {
                    $q->whereNull('project_id');
                })
                ->update(['is_default' => false]);
        }

        $view = SavedView::create([
            'user_id' => auth()->id(),
            'project_id' => $validated['project_id'] ?? null,
            'name' => $validated['name'],
            'filters' => $validated['filters'],
            'is_default' => $validated['is_default'] ?? false,
            'sort_order' => SavedView::forUser(auth()->id())->max('sort_order') + 1,
        ]);

        return response()->json(['view' => $view], 201);
    }

    /**
     * Update a saved view.
     */
    public function update(Request $request, SavedView $savedView)
    {
        // Verify ownership
        if ($savedView->user_id !== auth()->id()) {
            abort(403, 'You can only edit your own saved views.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'filters' => 'required|array',
            'is_default' => 'boolean',
        ]);

        // If setting as default, unset other defaults
        if ($validated['is_default'] ?? false) {
            SavedView::forUser(auth()->id())
                ->where('id', '!=', $savedView->id)
                ->when($savedView->project_id, function ($q, $projectId) {
                    $q->where('project_id', $projectId);
                }, function ($q) {
                    $q->whereNull('project_id');
                })
                ->update(['is_default' => false]);
        }

        $savedView->update($validated);

        return response()->json(['view' => $savedView]);
    }

    /**
     * Delete a saved view.
     */
    public function destroy(SavedView $savedView)
    {
        // Verify ownership
        if ($savedView->user_id !== auth()->id()) {
            abort(403, 'You can only delete your own saved views.');
        }

        $savedView->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Set a view as default.
     */
    public function setDefault(SavedView $savedView)
    {
        // Verify ownership
        if ($savedView->user_id !== auth()->id()) {
            abort(403, 'You can only modify your own saved views.');
        }

        // Unset other defaults in the same scope
        SavedView::forUser(auth()->id())
            ->where('id', '!=', $savedView->id)
            ->when($savedView->project_id, function ($q, $projectId) {
                $q->where('project_id', $projectId);
            }, function ($q) {
                $q->whereNull('project_id');
            })
            ->update(['is_default' => false]);

        $savedView->update(['is_default' => true]);

        return response()->json(['view' => $savedView]);
    }
}
