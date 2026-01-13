<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProjectController extends Controller
{
    /**
     * Display a listing of projects.
     */
    public function index(Request $request)
    {
        $teamId = $request->get('team_id');

        if ($teamId) {
            // Show projects for a specific team
            $team = Team::findOrFail($teamId);
            abort_unless($team->isMember(auth()->user()), 403);

            $projects = $team->projects()->withCount('tickets')->get();

            return Inertia::render('Projects/Index', [
                'team' => $team,
                'projects' => $projects,
            ]);
        }

        // Show all projects the user has access to
        $user = auth()->user();
        $teams = Team::all(); // User has access to all teams for now

        $projects = Project::whereIn('team_id', $teams->pluck('id'))
            ->with('team')
            ->withCount('tickets')
            ->orderBy('name')
            ->get();

        return Inertia::render('Projects/Index', [
            'team' => null,
            'projects' => $projects,
        ]);
    }

    /**
     * Store a newly created project in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'team_id' => 'required|exists:teams,id',
            'name' => 'required|string|max:255',
            'key' => 'required|string|max:5|uppercase|regex:/^[A-Z]{2,5}$/',
            'description' => 'nullable|string',
        ]);

        $team = Team::findOrFail($validated['team_id']);

        // Ensure user is at least a member
        abort_unless($team->isMember(auth()->user()), 403);

        // Check if key is unique for this team
        $exists = Project::where('team_id', $team->id)
            ->where('key', $validated['key'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['key' => 'This project key is already used in this team.']);
        }

        $project = Project::create($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project created successfully!');
    }

    /**
     * Display the specified project.
     */
    public function show(Project $project)
    {
        $project->load('team', 'boards');

        // Ensure user is a team member
        abort_unless($project->team->isMember(auth()->user()), 403);

        // Load the main board with its columns and tickets for inline display
        $boardData = null;
        $mainBoard = $project->boards->first();

        if ($mainBoard) {
            $mainBoard->load([
                'columns' => function ($query) {
                    $query->orderBy('sort_order');
                },
                'columns.tickets' => function ($query) {
                    $query->with(['assignee', 'reporter'])
                          ->orderBy('sequence');
                }
            ]);
            $boardData = $mainBoard;
        }

        // Get team members for assignment
        $users = $project->team->users()->get(['users.id', 'users.name', 'users.email']);

        // Get cycles for this project
        $cycles = $project->cycles()->orderBy('start_date', 'desc')->get();

        // Get roadmap items for this project
        $roadmapItems = $project->roadmapItems()->orderBy('start_date', 'asc')->get();

        // Get team members with workload data
        $teamMembers = $project->team->users()
            ->get(['users.id', 'users.name', 'users.email'])
            ->map(function ($user) use ($project) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'assigned_tickets_count' => \App\Models\Ticket::where('project_id', $project->id)
                        ->where('assignee_id', $user->id)
                        ->count(),
                    'total_estimate' => \App\Models\Ticket::where('project_id', $project->id)
                        ->where('assignee_id', $user->id)
                        ->sum('estimate') ?? 0,
                ];
            });

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'boardData' => $boardData,
            'users' => $users,
            'cycles' => $cycles,
            'roadmapItems' => $roadmapItems,
            'teamMembers' => $teamMembers,
        ]);
    }

    /**
     * Update the specified project in storage.
     */
    public function update(Request $request, Project $project)
    {
        $project->load('team');

        // Ensure user is admin or owner
        abort_unless($project->team->isAdmin(auth()->user()), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $project->update($validated);

        return back()->with('success', 'Project updated successfully!');
    }

    /**
     * Remove the specified project from storage (archive).
     */
    public function destroy(Project $project)
    {
        $project->load('team');

        // Only admins and owners can archive projects
        abort_unless($project->team->isAdmin(auth()->user()), 403);

        // Soft archive by marking as inactive
        $project->update(['is_active' => false]);

        return redirect()->route('projects.index', ['team_id' => $project->team_id])
            ->with('success', 'Project archived successfully!');
    }
}
