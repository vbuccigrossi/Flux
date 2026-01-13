<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Notification;
use App\Models\Project;
use App\Models\SavedView;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $projectId = $request->input('project_id');

        // If no project specified, show all tickets user has access to
        $query = Ticket::query()->with(['project', 'assignee', 'reporter', 'labels']);

        if ($projectId) {
            $project = Project::findOrFail($projectId);

            // Verify user has access to this project's team
            if (!$project->team->users->contains(auth()->id())) {
                abort(403, 'You do not have access to this project.');
            }

            $query->where('project_id', $projectId);
        } else {
            // Only show tickets from projects in teams user belongs to
            $userTeamIds = auth()->user()->teams->pluck('id');
            $query->whereHas('project', function ($q) use ($userTeamIds) {
                $q->whereIn('team_id', $userTeamIds);
            });
        }

        // Apply filters
        if ($request->filled('type')) {
            $query->ofType($request->input('type'));
        }

        if ($request->filled('status')) {
            $query->withStatus($request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->withPriority($request->input('priority'));
        }

        if ($request->filled('assignee_id')) {
            $query->assignedTo($request->input('assignee_id'));
        }

        if ($request->filled('search')) {
            $query->search($request->input('search'));
        }

        if ($request->filled('labels')) {
            $labelIds = is_array($request->input('labels'))
                ? $request->input('labels')
                : explode(',', $request->input('labels'));
            $query->withLabels(array_map('intval', $labelIds));
        }

        $tickets = $query->orderBy('created_at', 'desc')->paginate(20);

        // Get available projects for filter dropdown
        $projects = Project::whereHas('team', function ($q) {
            $q->whereHas('users', function ($q) {
                $q->where('user_id', auth()->id());
            });
        })->get(['id', 'name', 'key']);

        // Get users for bulk assign (users in same teams as current user)
        $userTeamIds = auth()->user()->teams->pluck('id');
        $users = User::whereHas('teams', function ($q) use ($userTeamIds) {
            $q->whereIn('teams.id', $userTeamIds);
        })->get(['id', 'name', 'email']);

        // Get available labels (from selected project or all user's projects)
        if ($projectId) {
            $availableLabels = Label::where('project_id', $projectId)->get();
        } else {
            $projectIds = $projects->pluck('id');
            $availableLabels = Label::whereIn('project_id', $projectIds)->get();
        }

        // Get saved views for the current user
        $savedViews = SavedView::forUser(auth()->id())
            ->when($projectId, function ($q, $projectId) {
                $q->forProject($projectId);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Tickets/Index', [
            'tickets' => $tickets,
            'projects' => $projects,
            'users' => $users,
            'availableLabels' => $availableLabels,
            'savedViews' => $savedViews,
            'filters' => $request->only(['project_id', 'type', 'status', 'priority', 'assignee_id', 'search', 'labels']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get user's projects
        $projects = Project::whereHas('team', function ($q) {
            $q->whereHas('users', function ($q) {
                $q->where('user_id', auth()->id());
            });
        })->get(['id', 'name', 'key']);

        // Get users for assignment
        $users = User::all(['id', 'name', 'email']);

        return Inertia::render('Tickets/Create', [
            'projects' => $projects,
            'users' => $users,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:epic,story,task,bug',
            'status' => 'nullable|string',
            'priority' => 'required|in:low,medium,high,urgent',
            'assignee_id' => 'nullable|exists:users,id',
            'parent_id' => 'nullable|exists:tickets,id',
            'estimate' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'column_id' => 'nullable|exists:columns,id',
        ]);

        // Verify user has access to this project
        $project = Project::findOrFail($validated['project_id']);
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Set reporter as current user
        $validated['reporter_id'] = auth()->id();
        $validated['status'] = $validated['status'] ?? 'to_do';

        $ticket = Ticket::create($validated);

        // Send notification if assigned to someone else
        if ($ticket->assignee_id && $ticket->assignee_id !== auth()->id()) {
            Notification::notifyAssigned($ticket, $ticket->assignee, auth()->user());
        }

        // If created from board, redirect back to project
        if ($request->has('column_id')) {
            return redirect()->back();
        }

        return redirect()->route('tickets.show', $ticket->id)
            ->with('success', 'Ticket created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $ticket->load([
            'project',
            'assignee',
            'reporter',
            'parent',
            'children',
            'labels',
            'comments' => function ($query) {
                $query->with('user')->orderBy('created_at', 'desc');
            },
            'activityLogs' => function ($query) {
                $query->with('user')->orderBy('created_at', 'desc');
            },
            'gitLinks'
        ]);

        // Get all labels for this project for the label selector
        $projectLabels = $ticket->project->labels()->get();

        // Get team members for @mentions autocomplete
        $teamUsers = $ticket->project->team->users()->get(['users.id', 'users.name', 'users.email']);

        // Get watchers
        $watchers = $ticket->watchers()->get(['users.id', 'users.name', 'users.email']);
        $isWatching = $ticket->isWatchedBy(auth()->id());

        // Get time entries
        $timeEntries = $ticket->timeEntries()
            ->with('user:id,name,email')
            ->get()
            ->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'user' => $entry->user,
                    'minutes' => $entry->minutes,
                    'total_minutes' => $entry->total_minutes,
                    'description' => $entry->description,
                    'date' => $entry->date->format('Y-m-d'),
                    'is_running' => $entry->is_running,
                    'started_at' => $entry->started_at?->toIso8601String(),
                    'formatted_duration' => \App\Models\TimeEntry::formatDuration($entry->total_minutes),
                ];
            });

        $totalTimeLogged = $ticket->getTotalTimeLogged();

        return Inertia::render('Tickets/Show', [
            'ticket' => $ticket,
            'projectLabels' => $projectLabels,
            'teamUsers' => $teamUsers,
            'watchers' => $watchers,
            'isWatching' => $isWatching,
            'timeEntries' => $timeEntries,
            'totalTimeLogged' => $totalTimeLogged,
            'formattedTotalTime' => \App\Models\TimeEntry::formatDuration($totalTimeLogged),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $ticket->load(['project']);

        // Get users for assignment
        $users = User::all(['id', 'name', 'email']);

        // Get potential parent tickets (epics/stories only)
        $potentialParents = Ticket::where('project_id', $ticket->project_id)
            ->whereIn('type', ['epic', 'story'])
            ->where('id', '!=', $ticket->id)
            ->get(['id', 'title', 'type']);

        return Inertia::render('Tickets/Edit', [
            'ticket' => $ticket,
            'users' => $users,
            'potentialParents' => $potentialParents,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:epic,story,task,bug',
            'status' => 'required|string',
            'priority' => 'required|in:low,medium,high,urgent',
            'assignee_id' => 'nullable|exists:users,id',
            'parent_id' => 'nullable|exists:tickets,id',
            'estimate' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
        ]);

        // Track changes for notifications
        $oldAssigneeId = $ticket->assignee_id;
        $oldStatus = $ticket->status;

        $ticket->update($validated);

        // Send notification if assignee changed
        if ($validated['assignee_id'] && $validated['assignee_id'] != $oldAssigneeId) {
            $assignee = User::find($validated['assignee_id']);
            if ($assignee && $assignee->id !== auth()->id()) {
                Notification::notifyAssigned($ticket, $assignee, auth()->user());
            }
        }

        // Send notification if status changed
        if ($validated['status'] !== $oldStatus && $ticket->assignee_id && $ticket->assignee_id !== auth()->id()) {
            Notification::notifyStatusChanged($ticket, $oldStatus, $validated['status'], $ticket->assignee, auth()->user());
        }

        // If this is an AJAX/Inertia request that wants to stay on the same page
        // (e.g., drag-and-drop status update from kanban board)
        if ($request->header('X-Inertia') && $request->input('_preserve')) {
            return redirect()->back();
        }

        return redirect()->route('tickets.show', $ticket->id)
            ->with('success', 'Ticket updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ticket $ticket)
    {
        // Verify user has access to this ticket's project and is owner/admin
        $team = $ticket->project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if (!in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'Only team owners and admins can delete tickets.');
        }

        $projectId = $ticket->project_id;
        $ticket->delete();

        return redirect()->route('tickets.index', ['project_id' => $projectId])
            ->with('success', 'Ticket deleted successfully!');
    }

    /**
     * Bulk update multiple tickets.
     */
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'exists:tickets,id',
            'action' => 'required|in:status,priority,assignee,delete',
            'value' => 'nullable|string',
        ]);

        $ticketIds = $validated['ticket_ids'];
        $action = $validated['action'];
        $value = $validated['value'];

        // Get tickets and verify access
        $tickets = Ticket::whereIn('id', $ticketIds)->with('project.team')->get();

        foreach ($tickets as $ticket) {
            if (!$ticket->project->team->users->contains(auth()->id())) {
                abort(403, 'You do not have access to one or more selected tickets.');
            }
        }

        $count = count($tickets);

        switch ($action) {
            case 'status':
                if (!in_array($value, ['to_do', 'in_progress', 'in_review', 'done', 'blocked'])) {
                    return back()->with('error', 'Invalid status value.');
                }
                Ticket::whereIn('id', $ticketIds)->update(['status' => $value]);
                $message = "{$count} ticket(s) updated to " . str_replace('_', ' ', $value);
                break;

            case 'priority':
                if (!in_array($value, ['low', 'medium', 'high', 'urgent'])) {
                    return back()->with('error', 'Invalid priority value.');
                }
                Ticket::whereIn('id', $ticketIds)->update(['priority' => $value]);
                $message = "{$count} ticket(s) priority changed to {$value}";
                break;

            case 'assignee':
                $assigneeId = $value === 'unassign' ? null : $value;
                if ($assigneeId && !User::where('id', $assigneeId)->exists()) {
                    return back()->with('error', 'Invalid assignee.');
                }
                Ticket::whereIn('id', $ticketIds)->update(['assignee_id' => $assigneeId]);
                $message = $assigneeId ? "{$count} ticket(s) assigned" : "{$count} ticket(s) unassigned";
                break;

            case 'delete':
                // Check if user has permission to delete
                foreach ($tickets as $ticket) {
                    $team = $ticket->project->team;
                    $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;
                    if (!in_array($userRole, ['owner', 'admin'])) {
                        abort(403, 'Only team owners and admins can delete tickets.');
                    }
                }
                Ticket::whereIn('id', $ticketIds)->delete();
                $message = "{$count} ticket(s) deleted";
                break;

            default:
                return back()->with('error', 'Invalid action.');
        }

        return back()->with('success', $message);
    }
}
