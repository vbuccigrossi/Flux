<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Store a new comment
     */
    public function store(Request $request, Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        $validated = $request->validate([
            'body' => 'required|string',
        ]);

        $comment = $ticket->comments()->create([
            'user_id' => auth()->id(),
            'body' => $validated['body'],
        ]);

        $comment->load('user');

        // Log activity
        ActivityLog::create([
            'user_id' => auth()->id(),
            'ticket_id' => $ticket->id,
            'entity_type' => 'ticket',
            'entity_id' => $ticket->id,
            'action' => 'commented',
            'data' => ['comment_id' => $comment->id],
            'created_at' => now(),
        ]);

        // Parse @mentions and notify mentioned users
        $mentionedUserIds = $this->parseMentions($validated['body']);
        $notifiedUserIds = [];

        foreach ($mentionedUserIds as $userId) {
            // Don't notify self
            if ($userId === auth()->id()) {
                continue;
            }

            // Verify mentioned user has access to this project
            $user = User::find($userId);
            if ($user && $ticket->project->team->users->contains($userId)) {
                Notification::notifyMentioned($ticket, $comment, $user, auth()->user());
                $notifiedUserIds[] = $userId;
            }
        }

        // Notify assignee if different from commenter and not already mentioned
        if ($ticket->assignee_id && $ticket->assignee_id !== auth()->id() && !in_array($ticket->assignee_id, $notifiedUserIds)) {
            Notification::notifyCommented($ticket, $comment, $ticket->assignee, auth()->user());
            $notifiedUserIds[] = $ticket->assignee_id;
        }

        // Notify reporter if different from commenter, assignee, and not already mentioned
        if ($ticket->reporter_id && $ticket->reporter_id !== auth()->id() && !in_array($ticket->reporter_id, $notifiedUserIds)) {
            Notification::notifyCommented($ticket, $comment, $ticket->reporter, auth()->user());
            $notifiedUserIds[] = $ticket->reporter_id;
        }

        // Notify watchers (excluding already notified users and self)
        $watchers = $ticket->watchers()->whereNotIn('users.id', $notifiedUserIds)->get();
        foreach ($watchers as $watcher) {
            if ($watcher->id !== auth()->id()) {
                Notification::notifyCommented($ticket, $comment, $watcher, auth()->user());
            }
        }

        return back()->with('success', 'Comment added successfully!');
    }

    /**
     * Parse @mentions from comment body and return array of user IDs.
     */
    private function parseMentions(string $body): array
    {
        // Match @username patterns (alphanumeric, dots, underscores, hyphens)
        preg_match_all('/@(\w+(?:[.-]\w+)*)/', $body, $matches);

        if (empty($matches[1])) {
            return [];
        }

        // Find users by name (case-insensitive search)
        $userIds = [];
        foreach ($matches[1] as $username) {
            // Try exact match first, then partial match
            $user = User::whereRaw('LOWER(REPLACE(name, " ", "")) = ?', [strtolower($username)])
                ->orWhereRaw('LOWER(name) = ?', [strtolower(str_replace(['.', '-', '_'], ' ', $username))])
                ->first();

            if ($user) {
                $userIds[] = $user->id;
            }
        }

        return array_unique($userIds);
    }

    /**
     * Update an existing comment
     */
    public function update(Request $request, Ticket $ticket, Comment $comment)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        // Verify user owns this comment
        if ($comment->user_id !== auth()->id()) {
            abort(403, 'You can only edit your own comments.');
        }

        $validated = $request->validate([
            'body' => 'required|string',
        ]);

        $comment->update($validated);

        return back()->with('success', 'Comment updated successfully!');
    }

    /**
     * Delete a comment
     */
    public function destroy(Ticket $ticket, Comment $comment)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->users->contains(auth()->id())) {
            abort(403, 'You do not have access to this ticket.');
        }

        // Check if user owns comment or is team owner/admin
        $team = $ticket->project->team;
        $userRole = $team->users->where('id', auth()->id())->first()?->pivot->role;

        if ($comment->user_id !== auth()->id() && !in_array($userRole, ['owner', 'admin'])) {
            abort(403, 'You can only delete your own comments.');
        }

        $comment->delete();

        return back()->with('success', 'Comment deleted successfully!');
    }
}
