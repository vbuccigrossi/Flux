<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TeamController extends Controller
{
    /**
     * Display a listing of the user's teams.
     */
    public function index()
    {
        $teams = auth()->user()->teams()->withCount('projects')->get();

        return Inertia::render('Teams/Index', [
            'teams' => $teams,
        ]);
    }

    /**
     * Store a newly created team in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $team = Team::create($validated);

        // Add the creator as owner
        $team->users()->attach(auth()->id(), ['role' => 'owner']);

        return redirect()->route('teams.index')
            ->with('success', 'Team created successfully!');
    }

    /**
     * Display the specified team.
     */
    public function show(Team $team)
    {
        // Ensure user is a member
        abort_unless($team->isMember(auth()->user()), 403);

        $team->load(['projects', 'users']);

        return Inertia::render('Teams/Show', [
            'team' => $team,
        ]);
    }

    /**
     * Update the specified team in storage.
     */
    public function update(Request $request, Team $team)
    {
        // Ensure user is admin or owner
        abort_unless($team->isAdmin(auth()->user()), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $team->update($validated);

        return back()->with('success', 'Team updated successfully!');
    }

    /**
     * Remove the specified team from storage.
     */
    public function destroy(Team $team)
    {
        // Only owners can delete teams
        abort_unless($team->isOwner(auth()->user()), 403);

        $team->delete();

        return redirect()->route('teams.index')
            ->with('success', 'Team deleted successfully!');
    }

    /**
     * Add a member to the team.
     */
    public function addMember(Request $request, Team $team)
    {
        // Ensure user is admin or owner
        abort_unless($team->isAdmin(auth()->user()), 403);

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role' => 'required|in:member,admin,owner',
        ]);

        $user = \App\Models\User::where('email', $validated['email'])->first();

        // Check if user is already a member
        if ($team->users()->where('user_id', $user->id)->exists()) {
            return back()->withErrors(['email' => 'This user is already a team member.']);
        }

        $team->users()->attach($user->id, ['role' => $validated['role']]);

        return back()->with('success', 'Team member added successfully!');
    }

    /**
     * Remove a member from the team.
     */
    public function removeMember(Team $team, \App\Models\User $user)
    {
        // Ensure current user is admin or owner
        abort_unless($team->isAdmin(auth()->user()), 403);

        // Don't allow removing the last owner
        if ($team->isOwner($user)) {
            $ownerCount = $team->users()->wherePivot('role', 'owner')->count();
            if ($ownerCount <= 1) {
                return back()->withErrors(['error' => 'Cannot remove the last owner from the team.']);
            }
        }

        $team->users()->detach($user->id);

        return back()->with('success', 'Team member removed successfully!');
    }
}
