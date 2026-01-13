<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Project;
use App\Models\Ticket;
use App\Services\AutomationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BoardController extends Controller
{
    /**
     * Display the kanban board for a project
     */
    public function show(Project $project, Board $board)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify board belongs to project
        if ($board->project_id !== $project->id) {
            abort(404, 'Board not found for this project.');
        }

        // Load board with columns and tickets
        $board->load([
            'columns' => function ($query) {
                $query->orderBy('sort_order');
            },
            'columns.tickets' => function ($query) {
                $query->with(['assignee', 'reporter'])
                      ->orderBy('sequence');
            }
        ]);

        return Inertia::render('Boards/Show', [
            'project' => $project,
            'board' => $board,
        ]);
    }

    /**
     * Update board settings
     */
    public function update(Request $request, Project $project, Board $board)
    {
        // Verify user has access
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify board belongs to project
        if ($board->project_id !== $project->id) {
            abort(404, 'Board not found for this project.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'view_type' => 'nullable|string',
        ]);

        $board->update($validated);

        return back()->with('success', 'Board updated successfully!');
    }

    /**
     * Move a ticket to a different column
     */
    public function moveTicket(Request $request, Project $project, Board $board)
    {
        // Verify user has access
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        $validated = $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
            'column_id' => 'required|exists:columns,id',
            'sequence' => 'required|integer|min:0',
        ]);

        $ticket = Ticket::findOrFail($validated['ticket_id']);

        // Verify ticket belongs to this project
        if ($ticket->project_id !== $project->id) {
            abort(403, 'Ticket does not belong to this project.');
        }

        // Store old column for automation context
        $oldColumnId = $ticket->column_id;

        // Update ticket column and sequence
        $ticket->update([
            'column_id' => $validated['column_id'],
            'sequence' => $validated['sequence'],
            'board_id' => $board->id,
        ]);

        // Trigger automation rules for ticket_moved event
        $automationService = new AutomationService();
        $automationService->executeForEvent('ticket_moved', $ticket, [
            'old_column_id' => $oldColumnId,
        ]);

        return back();
    }

    /**
     * Create a new board for a project
     */
    public function store(Request $request, Project $project)
    {
        // Verify user has access
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'view_type' => 'nullable|string',
        ]);

        $board = $project->boards()->create([
            'name' => $validated['name'],
            'view_type' => $validated['view_type'] ?? 'kanban',
        ]);

        // Create default columns
        $defaultColumns = [
            ['name' => 'To Do', 'sort_order' => 0, 'category' => 'todo'],
            ['name' => 'In Progress', 'sort_order' => 1, 'category' => 'in_progress'],
            ['name' => 'Review', 'sort_order' => 2, 'category' => 'in_progress'],
            ['name' => 'Done', 'sort_order' => 3, 'category' => 'done'],
        ];

        foreach ($defaultColumns as $columnData) {
            $board->columns()->create($columnData);
        }

        return redirect()->route('boards.show', [$project, $board])
            ->with('success', 'Board created successfully!');
    }
}
