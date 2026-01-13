<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\AutomationRule;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AutomationController extends Controller
{
    /**
     * Display a listing of automation rules for a project
     */
    public function index(Project $project)
    {
        // Verify user has access to this project
        if (!$project->team->isMember(auth()->user())) {
            abort(403, 'You do not have access to this project.');
        }

        $rules = $project->automationRules()->orderBy('created_at', 'desc')->get();

        // Get boards and columns for the project (for rule configuration)
        $boards = $project->boards()->with('columns')->get();

        return Inertia::render('Automation/Index', [
            'project' => $project->load('team'),
            'rules' => $rules,
            'boards' => $boards,
        ]);
    }

    /**
     * Store a newly created automation rule
     */
    public function store(Request $request, Project $project)
    {
        // Verify user has admin access
        $team = $project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if (!in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'Only admins and owners can create automation rules.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|in:ticket_moved,ticket_created,ticket_assigned',
            'trigger_config' => 'nullable|array',
            'actions_config' => 'required|array',
            'is_active' => 'boolean',
        ]);

        $rule = $project->automationRules()->create($validated);

        return redirect()->route('automations.index', $project->id)
            ->with('success', 'Automation rule created successfully');
    }

    /**
     * Update the specified automation rule
     */
    public function update(Request $request, Project $project, AutomationRule $automationRule)
    {
        // Verify user has admin access
        $team = $project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if (!in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'Only admins and owners can update automation rules.');
        }

        // Verify rule belongs to this project
        if ($automationRule->project_id !== $project->id) {
            abort(404, 'Automation rule not found for this project.');
        }

        $validated = $request->validate([
            'name' => 'string|max:255',
            'trigger_type' => 'in:ticket_moved,ticket_created,ticket_assigned',
            'trigger_config' => 'nullable|array',
            'actions_config' => 'array',
            'is_active' => 'boolean',
        ]);

        $automationRule->update($validated);

        return redirect()->route('automations.index', $project->id)
            ->with('success', 'Automation rule updated successfully');
    }

    /**
     * Toggle the active status of an automation rule
     */
    public function toggle(Request $request, Project $project, AutomationRule $automationRule)
    {
        // Verify user has admin access
        $team = $project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if (!in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'Only admins and owners can toggle automation rules.');
        }

        // Verify rule belongs to this project
        if ($automationRule->project_id !== $project->id) {
            abort(404, 'Automation rule not found for this project.');
        }

        $automationRule->update([
            'is_active' => !$automationRule->is_active,
        ]);

        return back();
    }

    /**
     * Remove the specified automation rule
     */
    public function destroy(Project $project, AutomationRule $automationRule)
    {
        // Verify user has admin access
        $team = $project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if (!in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'Only admins and owners can delete automation rules.');
        }

        // Verify rule belongs to this project
        if ($automationRule->project_id !== $project->id) {
            abort(404, 'Automation rule not found for this project.');
        }

        $automationRule->delete();

        return redirect()->route('automations.index', $project->id)
            ->with('success', 'Automation rule deleted successfully');
    }
}
