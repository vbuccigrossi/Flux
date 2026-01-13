<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    /**
     * Get all labels for a project.
     */
    public function index(Project $project)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        $labels = $project->labels()->withCount('tickets')->get();

        return response()->json(['labels' => $labels]);
    }

    /**
     * Store a new label.
     */
    public function store(Request $request, Project $project)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'color' => 'required|string|regex:/^#[a-fA-F0-9]{6}$/',
            'description' => 'nullable|string|max:255',
        ]);

        // Check if label with same name exists
        if ($project->labels()->where('name', $validated['name'])->exists()) {
            return response()->json(['error' => 'A label with this name already exists.'], 422);
        }

        $label = $project->labels()->create($validated);

        return response()->json(['label' => $label], 201);
    }

    /**
     * Update a label.
     */
    public function update(Request $request, Project $project, Label $label)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify label belongs to project
        if ($label->project_id !== $project->id) {
            abort(404, 'Label not found.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'color' => 'required|string|regex:/^#[a-fA-F0-9]{6}$/',
            'description' => 'nullable|string|max:255',
        ]);

        // Check if another label with same name exists
        if ($project->labels()->where('name', $validated['name'])->where('id', '!=', $label->id)->exists()) {
            return response()->json(['error' => 'A label with this name already exists.'], 422);
        }

        $label->update($validated);

        return response()->json(['label' => $label]);
    }

    /**
     * Delete a label.
     */
    public function destroy(Project $project, Label $label)
    {
        // Verify user has access to this project
        if (!$project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify label belongs to project
        if ($label->project_id !== $project->id) {
            abort(404, 'Label not found.');
        }

        $label->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Add labels to a ticket.
     */
    public function attachToTicket(Request $request, Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $validated = $request->validate([
            'label_ids' => 'required|array',
            'label_ids.*' => 'exists:labels,id',
        ]);

        // Verify all labels belong to the same project
        $labels = Label::whereIn('id', $validated['label_ids'])->get();
        foreach ($labels as $label) {
            if ($label->project_id !== $ticket->project_id) {
                return response()->json(['error' => 'Labels must belong to the same project as the ticket.'], 422);
            }
        }

        $ticket->labels()->sync($validated['label_ids']);

        return response()->json([
            'success' => true,
            'labels' => $ticket->labels()->get(),
        ]);
    }

    /**
     * Remove a label from a ticket.
     */
    public function detachFromTicket(Ticket $ticket, Label $label)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $ticket->labels()->detach($label->id);

        return response()->json([
            'success' => true,
            'labels' => $ticket->labels()->get(),
        ]);
    }
}
