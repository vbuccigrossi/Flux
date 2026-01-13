<?php

namespace App\Http\Controllers;

use App\Models\Cycle;
use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CycleController extends Controller
{
    /**
     * Display cycles for a project
     */
    public function index(Project $project)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        $cycles = $project->cycles()
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(function ($cycle) {
                return [
                    'id' => $cycle->id,
                    'name' => $cycle->name,
                    'start_date' => $cycle->start_date->format('Y-m-d'),
                    'end_date' => $cycle->end_date->format('Y-m-d'),
                    'goal' => $cycle->goal,
                    'status' => $cycle->status,
                    'total_points' => $cycle->getTotalPoints(),
                    'completed_points' => $cycle->getCompletedPoints(),
                    'completion_percentage' => $cycle->getCompletionPercentage(),
                    'ticket_counts' => $cycle->getTicketCounts(),
                ];
            });

        return Inertia::render('Cycles/Index', [
            'project' => $project,
            'cycles' => $cycles,
        ]);
    }

    /**
     * Store a new cycle
     */
    public function store(Request $request, Project $project)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'goal' => 'nullable|string',
            'status' => 'nullable|in:planned,active,completed',
        ]);

        $cycle = $project->cycles()->create([
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'goal' => $validated['goal'] ?? null,
            'status' => $validated['status'] ?? 'planned',
        ]);

        return redirect()->route('cycles.show', [$project, $cycle])
            ->with('success', 'Cycle created successfully!');
    }

    /**
     * Display a specific cycle with stats
     */
    public function show(Project $project, Cycle $cycle)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify cycle belongs to project
        if ($cycle->project_id !== $project->id) {
            abort(404, 'Cycle not found for this project.');
        }

        $cycle->load(['tickets' => function ($query) {
            $query->with(['assignee', 'reporter', 'labels']);
        }]);

        $stats = [
            'total_points' => $cycle->getTotalPoints(),
            'completed_points' => $cycle->getCompletedPoints(),
            'completion_percentage' => $cycle->getCompletionPercentage(),
            'ticket_counts' => $cycle->getTicketCounts(),
        ];

        // Record today's burndown snapshot for active cycles
        if ($cycle->status === 'active') {
            $cycle->recordBurndownSnapshot();
        }

        $burndownData = $cycle->getBurndownChartData();

        return Inertia::render('Cycles/Show', [
            'project' => $project,
            'cycle' => $cycle,
            'stats' => $stats,
            'burndownData' => $burndownData,
        ]);
    }

    /**
     * Update cycle details
     */
    public function update(Request $request, Project $project, Cycle $cycle)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify cycle belongs to project
        if ($cycle->project_id !== $project->id) {
            abort(404, 'Cycle not found for this project.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'goal' => 'nullable|string',
            'status' => 'required|in:planned,active,completed',
        ]);

        $cycle->update($validated);

        return back()->with('success', 'Cycle updated successfully!');
    }

    /**
     * Delete a cycle
     */
    public function destroy(Project $project, Cycle $cycle)
    {
        // Verify user has access to this project and is owner/admin
        $team = $project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if (!in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'Only team owners and admins can delete cycles.');
        }

        // Verify cycle belongs to project
        if ($cycle->project_id !== $project->id) {
            abort(404, 'Cycle not found for this project.');
        }

        $cycle->delete();

        return redirect()->route('cycles.index', $project)
            ->with('success', 'Cycle deleted successfully!');
    }
}
