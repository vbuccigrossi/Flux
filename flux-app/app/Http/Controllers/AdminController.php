<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Team;
use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminController extends Controller
{
    /**
     * Display the admin panel.
     */
    public function index()
    {
        $users = User::withCount('teams')->get();

        $stats = [
            'total_users' => User::count(),
            'total_admins' => User::where('is_admin', true)->count(),
            'total_teams' => Team::count(),
            'total_projects' => Project::count(),
            'total_tickets' => Ticket::count(),
        ];

        return Inertia::render('Admin/Index', [
            'users' => $users,
            'stats' => $stats,
        ]);
    }

    /**
     * Toggle admin status for a user.
     */
    public function toggleAdmin(User $user)
    {
        // Prevent removing admin from yourself
        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot remove admin status from yourself.']);
        }

        $user->update(['is_admin' => !$user->is_admin]);

        return back()->with('success', $user->is_admin
            ? "Admin access granted to {$user->name}"
            : "Admin access removed from {$user->name}");
    }

    /**
     * Create a new admin user.
     */
    public function createAdmin(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'is_admin' => true,
        ]);

        return back()->with('success', "Admin user {$user->name} created successfully!");
    }

    /**
     * Delete a user.
     */
    public function deleteUser(User $user)
    {
        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        // Prevent deleting the last admin
        if ($user->is_admin && User::where('is_admin', true)->count() === 1) {
            return back()->withErrors(['error' => 'Cannot delete the last admin user.']);
        }

        $userName = $user->name;
        $user->delete();

        return back()->with('success', "User {$userName} has been deleted.");
    }
}
