<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TimeEntry;
use Illuminate\Http\Request;

class TimeEntryController extends Controller
{
    /**
     * Get time entries for a ticket.
     */
    public function index(Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $entries = $ticket->timeEntries()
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
                    'formatted_duration' => TimeEntry::formatDuration($entry->total_minutes),
                    'created_at' => $entry->created_at,
                ];
            });

        $totalMinutes = $entries->sum('total_minutes');

        return response()->json([
            'entries' => $entries,
            'total_minutes' => $totalMinutes,
            'formatted_total' => TimeEntry::formatDuration($totalMinutes),
        ]);
    }

    /**
     * Store a new time entry.
     */
    public function store(Request $request, Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $validated = $request->validate([
            'minutes' => 'required|integer|min:1',
            'description' => 'nullable|string|max:500',
            'date' => 'nullable|date',
        ]);

        $entry = $ticket->timeEntries()->create([
            'user_id' => auth()->id(),
            'minutes' => $validated['minutes'],
            'description' => $validated['description'] ?? null,
            'date' => $validated['date'] ?? now()->toDateString(),
        ]);

        $entry->load('user:id,name,email');

        return response()->json([
            'entry' => [
                'id' => $entry->id,
                'user' => $entry->user,
                'minutes' => $entry->minutes,
                'total_minutes' => $entry->total_minutes,
                'description' => $entry->description,
                'date' => $entry->date->format('Y-m-d'),
                'is_running' => $entry->is_running,
                'formatted_duration' => TimeEntry::formatDuration($entry->minutes),
            ],
            'total_time' => TimeEntry::formatDuration($ticket->getTotalTimeLogged()),
        ], 201);
    }

    /**
     * Update a time entry.
     */
    public function update(Request $request, Ticket $ticket, TimeEntry $timeEntry)
    {
        // Verify ownership
        if ($timeEntry->user_id !== auth()->id()) {
            abort(403, 'You can only edit your own time entries.');
        }

        $validated = $request->validate([
            'minutes' => 'required|integer|min:1',
            'description' => 'nullable|string|max:500',
            'date' => 'nullable|date',
        ]);

        $timeEntry->update($validated);

        return response()->json([
            'entry' => [
                'id' => $timeEntry->id,
                'minutes' => $timeEntry->minutes,
                'description' => $timeEntry->description,
                'date' => $timeEntry->date->format('Y-m-d'),
                'formatted_duration' => TimeEntry::formatDuration($timeEntry->minutes),
            ],
            'total_time' => TimeEntry::formatDuration($ticket->getTotalTimeLogged()),
        ]);
    }

    /**
     * Delete a time entry.
     */
    public function destroy(Ticket $ticket, TimeEntry $timeEntry)
    {
        // Verify ownership or admin
        if ($timeEntry->user_id !== auth()->id()) {
            $team = $ticket->project->team;
            $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;
            if (!in_array($userRole, ['owner', 'admin'])) {
                abort(403, 'You can only delete your own time entries.');
            }
        }

        $timeEntry->delete();

        return response()->json([
            'success' => true,
            'total_time' => TimeEntry::formatDuration($ticket->getTotalTimeLogged()),
        ]);
    }

    /**
     * Start a timer on a ticket.
     */
    public function startTimer(Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        // Stop any existing running timers for this user
        TimeEntry::where('user_id', auth()->id())
            ->where('is_running', true)
            ->get()
            ->each(function ($entry) {
                $entry->stopTimer();
            });

        // Create a new time entry with running timer
        $entry = $ticket->timeEntries()->create([
            'user_id' => auth()->id(),
            'minutes' => 0,
            'date' => now()->toDateString(),
            'is_running' => true,
            'started_at' => now(),
        ]);

        $entry->load('user:id,name,email');

        return response()->json([
            'entry' => [
                'id' => $entry->id,
                'user' => $entry->user,
                'minutes' => 0,
                'total_minutes' => 0,
                'is_running' => true,
                'started_at' => $entry->started_at->toIso8601String(),
                'formatted_duration' => '0m',
            ],
        ], 201);
    }

    /**
     * Stop a running timer.
     */
    public function stopTimer(Ticket $ticket, TimeEntry $timeEntry)
    {
        // Verify ownership
        if ($timeEntry->user_id !== auth()->id()) {
            abort(403, 'You can only stop your own timer.');
        }

        $timeEntry->stopTimer();

        return response()->json([
            'entry' => [
                'id' => $timeEntry->id,
                'minutes' => $timeEntry->minutes,
                'total_minutes' => $timeEntry->minutes,
                'is_running' => false,
                'started_at' => null,
                'formatted_duration' => TimeEntry::formatDuration($timeEntry->minutes),
            ],
            'total_time' => TimeEntry::formatDuration($ticket->getTotalTimeLogged()),
        ]);
    }

    /**
     * Get currently running timer for user.
     */
    public function getRunningTimer()
    {
        $entry = TimeEntry::where('user_id', auth()->id())
            ->where('is_running', true)
            ->with(['ticket.project', 'user:id,name,email'])
            ->first();

        if (!$entry) {
            return response()->json(['running_timer' => null]);
        }

        return response()->json([
            'running_timer' => [
                'id' => $entry->id,
                'ticket_id' => $entry->ticket_id,
                'ticket_title' => $entry->ticket->title,
                'ticket_display_id' => $entry->ticket->display_id,
                'project_name' => $entry->ticket->project->name,
                'started_at' => $entry->started_at->toIso8601String(),
                'elapsed_minutes' => $entry->started_at->diffInMinutes(now()),
            ],
        ]);
    }
}
