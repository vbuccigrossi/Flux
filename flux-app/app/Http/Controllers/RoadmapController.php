<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\RoadmapItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RoadmapController extends Controller
{
    /**
     * Display a listing of roadmap items for a project
     */
    public function index(Project $project)
    {
        $roadmapItems = RoadmapItem::where('project_id', $project->id)
            ->with(['parent', 'children'])
            ->whereNull('parent_id') // Only get top-level items
            ->orderBy('target_start_date')
            ->get();

        return Inertia::render('Roadmap/Index', [
            'project' => $project->load('team'),
            'roadmapItems' => $roadmapItems,
        ]);
    }

    /**
     * Store a newly created roadmap item
     */
    public function store(Request $request, Project $project)
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:roadmap_items,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:planned,in_progress,completed',
            'target_start_date' => 'nullable|date',
            'target_end_date' => 'nullable|date|after_or_equal:target_start_date',
        ]);

        $roadmapItem = $project->roadmapItems()->create($validated);

        return redirect()->route('roadmap.index', $project->id)
            ->with('success', 'Roadmap item created successfully');
    }

    /**
     * Update the specified roadmap item
     */
    public function update(Request $request, Project $project, RoadmapItem $roadmapItem)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:planned,in_progress,completed',
            'target_start_date' => 'nullable|date',
            'target_end_date' => 'nullable|date|after_or_equal:target_start_date',
        ]);

        $roadmapItem->update($validated);

        return redirect()->route('roadmap.index', $project->id)
            ->with('success', 'Roadmap item updated successfully');
    }

    /**
     * Remove the specified roadmap item
     */
    public function destroy(Project $project, RoadmapItem $roadmapItem)
    {
        $roadmapItem->delete();

        return redirect()->route('roadmap.index', $project->id)
            ->with('success', 'Roadmap item deleted successfully');
    }
}
