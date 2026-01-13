<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Unified search across multiple entities
     */
    public function index(Request $request)
    {
        $query = $request->input('q', '');
        $type = $request->input('type', 'all'); // tickets, projects, all

        if (strlen($query) < 2) {
            return response()->json([
                'tickets' => [],
                'projects' => [],
            ]);
        }

        $results = [];

        // Get user's teams to scope search
        $userTeamIds = auth()->user()->teams->pluck('id');

        // Search tickets
        if ($type === 'all' || $type === 'tickets') {
            $results['tickets'] = $this->searchTickets($query, $userTeamIds);
        }

        // Search projects
        if ($type === 'all' || $type === 'projects') {
            $results['projects'] = $this->searchProjects($query, $userTeamIds);
        }

        return response()->json($results);
    }

    /**
     * Search tickets by ID, title, and description
     */
    protected function searchTickets(string $query, $userTeamIds)
    {
        $tickets = Ticket::query()
            ->with(['project', 'assignee'])
            ->whereHas('project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            });

        // Check if query matches ticket ID pattern (e.g., FT-123)
        if (preg_match('/^([A-Z]{2,5})-(\d+)$/i', $query, $matches)) {
            $projectKey = strtoupper($matches[1]);
            $ticketId = $matches[2];

            $exactMatch = $tickets->whereHas('project', function ($q) use ($projectKey) {
                $q->where('key', $projectKey);
            })->where('id', $ticketId)->first();

            if ($exactMatch) {
                return [[
                    'id' => $exactMatch->id,
                    'display_id' => $exactMatch->display_id,
                    'title' => $exactMatch->title,
                    'type' => $exactMatch->type,
                    'status' => $exactMatch->status,
                    'project' => [
                        'id' => $exactMatch->project->id,
                        'name' => $exactMatch->project->name,
                        'key' => $exactMatch->project->key,
                    ],
                ]];
            }
        }

        // Fuzzy search in title and description
        return $tickets
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get()
            ->map(function ($ticket) {
                return [
                    'id' => $ticket->id,
                    'display_id' => $ticket->display_id,
                    'title' => $ticket->title,
                    'type' => $ticket->type,
                    'status' => $ticket->status,
                    'project' => [
                        'id' => $ticket->project->id,
                        'name' => $ticket->project->name,
                        'key' => $ticket->project->key,
                    ],
                ];
            });
    }

    /**
     * Search projects by name and key
     */
    protected function searchProjects(string $query, $userTeamIds)
    {
        return Project::query()
            ->with('team')
            ->whereIn('team_id', $userTeamIds)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('key', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get()
            ->map(function ($project) {
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'key' => $project->key,
                    'team' => [
                        'id' => $project->team->id,
                        'name' => $project->team->name,
                    ],
                ];
            });
    }
}
