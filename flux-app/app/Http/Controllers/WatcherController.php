<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class WatcherController extends Controller
{
    /**
     * Toggle watch status for a ticket.
     */
    public function toggle(Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $userId = auth()->id();

        if ($ticket->isWatchedBy($userId)) {
            $ticket->watchers()->detach($userId);
            $message = 'You are no longer watching this ticket.';
            $watching = false;
        } else {
            $ticket->watchers()->attach($userId);
            $message = 'You are now watching this ticket.';
            $watching = true;
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'watching' => $watching,
                'watcher_count' => $ticket->watchers()->count(),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Get watchers for a ticket.
     */
    public function index(Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $watchers = $ticket->watchers()->get(['users.id', 'users.name', 'users.email']);

        return response()->json([
            'watchers' => $watchers,
            'is_watching' => $ticket->isWatchedBy(auth()->id()),
        ]);
    }

    /**
     * Add a user as a watcher.
     */
    public function store(Request $request, Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        // Verify the target user has access to the project
        if (!$ticket->project->team->users->contains($validated['user_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'User does not have access to this project.',
            ], 403);
        }

        // Add the watcher (won't fail if already watching due to unique constraint being handled by sync)
        $ticket->watchers()->syncWithoutDetaching([$validated['user_id']]);

        return response()->json([
            'success' => true,
            'watcher_count' => $ticket->watchers()->count(),
        ]);
    }

    /**
     * Remove a user as a watcher.
     */
    public function destroy(Ticket $ticket, int $userId)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        // Only allow removing self or if admin
        if ($userId !== auth()->id()) {
            $team = $ticket->project->team;
            $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;
            if (!in_array($userRole, ['owner', 'admin'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only remove yourself from watchers.',
                ], 403);
            }
        }

        $ticket->watchers()->detach($userId);

        return response()->json([
            'success' => true,
            'watcher_count' => $ticket->watchers()->count(),
        ]);
    }
}
