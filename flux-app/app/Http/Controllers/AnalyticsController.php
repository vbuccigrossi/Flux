<?php

namespace App\Http\Controllers;

use App\Models\Cycle;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TimeEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AnalyticsController extends Controller
{
    /**
     * Display the analytics dashboard.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $projectId = $request->input('project_id');
        $dateRange = $request->input('range', '30'); // Default 30 days

        // Get user's accessible projects
        $userTeamIds = $user->teams->pluck('id');
        $accessibleProjects = Project::whereHas('team', function ($q) use ($userTeamIds) {
            $q->whereIn('teams.id', $userTeamIds);
        })->get(['id', 'name', 'key']);

        // If project specified, verify access
        if ($projectId) {
            $project = Project::findOrFail($projectId);
            if (!$project->team->users->contains($user->id)) {
                abort(403, 'You do not have access to this project.');
            }
        }

        // Calculate date range
        $endDate = Carbon::now();
        $startDate = match ($dateRange) {
            '7' => $endDate->copy()->subDays(7),
            '14' => $endDate->copy()->subDays(14),
            '30' => $endDate->copy()->subDays(30),
            '90' => $endDate->copy()->subDays(90),
            'all' => $endDate->copy()->subYears(10),
            default => $endDate->copy()->subDays(30),
        };

        // Build base query for tickets
        $ticketQuery = Ticket::query()
            ->whereHas('project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            });

        if ($projectId) {
            $ticketQuery->where('project_id', $projectId);
        }

        // Get all tickets for calculations
        $allTickets = $ticketQuery->get();

        // Ticket overview stats
        $ticketStats = [
            'total' => $allTickets->count(),
            'open' => $allTickets->whereIn('status', ['to_do', 'in_progress', 'in_review', 'blocked'])->count(),
            'completed' => $allTickets->where('status', 'done')->count(),
            'overdue' => $allTickets->filter(fn ($t) => $t->due_date && $t->due_date->isPast() && $t->status !== 'done')->count(),
        ];

        // Tickets by status
        $ticketsByStatus = [
            ['status' => 'To Do', 'count' => $allTickets->where('status', 'to_do')->count(), 'color' => '#64748b'],
            ['status' => 'In Progress', 'count' => $allTickets->where('status', 'in_progress')->count(), 'color' => '#06b6d4'],
            ['status' => 'In Review', 'count' => $allTickets->where('status', 'in_review')->count(), 'color' => '#d946ef'],
            ['status' => 'Done', 'count' => $allTickets->where('status', 'done')->count(), 'color' => '#10b981'],
            ['status' => 'Blocked', 'count' => $allTickets->where('status', 'blocked')->count(), 'color' => '#ef4444'],
        ];

        // Tickets by type
        $ticketsByType = [
            ['type' => 'Epic', 'count' => $allTickets->where('type', 'epic')->count(), 'color' => '#d946ef'],
            ['type' => 'Story', 'count' => $allTickets->where('type', 'story')->count(), 'color' => '#06b6d4'],
            ['type' => 'Task', 'count' => $allTickets->where('type', 'task')->count(), 'color' => '#facc15'],
            ['type' => 'Bug', 'count' => $allTickets->where('type', 'bug')->count(), 'color' => '#ef4444'],
        ];

        // Tickets by priority
        $ticketsByPriority = [
            ['priority' => 'Urgent', 'count' => $allTickets->where('priority', 'urgent')->count(), 'color' => '#ef4444'],
            ['priority' => 'High', 'count' => $allTickets->where('priority', 'high')->count(), 'color' => '#f97316'],
            ['priority' => 'Medium', 'count' => $allTickets->where('priority', 'medium')->count(), 'color' => '#06b6d4'],
            ['priority' => 'Low', 'count' => $allTickets->where('priority', 'low')->count(), 'color' => '#64748b'],
        ];

        // Velocity data - tickets completed per week over last N weeks
        $velocityData = [];
        $weeks = min(12, ceil($startDate->diffInDays($endDate) / 7));
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = $endDate->copy()->subWeeks($i)->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();

            $completedInWeek = Ticket::whereHas('project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            })
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->where('status', 'done')
            ->whereBetween('updated_at', [$weekStart, $weekEnd])
            ->count();

            $velocityData[] = [
                'week' => $weekStart->format('M d'),
                'completed' => $completedInWeek,
            ];
        }

        // Calculate average velocity
        $avgVelocity = count($velocityData) > 0
            ? round(collect($velocityData)->avg('completed'), 1)
            : 0;

        // Ticket creation trend - tickets created per day
        $creationTrend = [];
        $days = min(30, $startDate->diffInDays($endDate));
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = $endDate->copy()->subDays($i)->startOfDay();
            $nextDate = $date->copy()->addDay();

            $created = Ticket::whereHas('project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            })
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->whereBetween('created_at', [$date, $nextDate])
            ->count();

            $completed = Ticket::whereHas('project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            })
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->where('status', 'done')
            ->whereBetween('updated_at', [$date, $nextDate])
            ->count();

            $creationTrend[] = [
                'date' => $date->format('M d'),
                'created' => $created,
                'completed' => $completed,
            ];
        }

        // Time tracking summary
        $timeQuery = TimeEntry::query()
            ->whereHas('ticket.project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            });

        if ($projectId) {
            $timeQuery->whereHas('ticket', function ($q) use ($projectId) {
                $q->where('project_id', $projectId);
            });
        }

        $timeEntries = $timeQuery->whereBetween('date', [$startDate, $endDate])->get();
        $totalMinutesLogged = $timeEntries->sum('minutes');

        // Time logged per day
        $timeByDay = [];
        for ($i = min(14, $days) - 1; $i >= 0; $i--) {
            $date = $endDate->copy()->subDays($i)->format('Y-m-d');
            $minutesOnDay = $timeEntries->where('date', Carbon::parse($date))->sum('minutes');
            $timeByDay[] = [
                'date' => Carbon::parse($date)->format('M d'),
                'hours' => round($minutesOnDay / 60, 1),
            ];
        }

        // Top time consumers (tickets with most time logged)
        // Use whereHas to filter only tickets with time entries, then sort by sum
        $topTimeConsumers = Ticket::withSum('timeEntries', 'minutes')
            ->whereHas('project.team', function ($q) use ($userTeamIds) {
                $q->whereIn('teams.id', $userTeamIds);
            })
            ->whereHas('timeEntries') // Only tickets that have time entries
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->orderByDesc('time_entries_sum_minutes')
            ->limit(5)
            ->get(['id', 'title', 'project_id'])
            ->filter(fn ($ticket) => ($ticket->time_entries_sum_minutes ?? 0) > 0)
            ->map(function ($ticket) {
                return [
                    'id' => $ticket->id,
                    'title' => $ticket->title,
                    'display_id' => $ticket->display_id,
                    'minutes' => $ticket->time_entries_sum_minutes ?? 0,
                    'formatted' => TimeEntry::formatDuration($ticket->time_entries_sum_minutes ?? 0),
                ];
            })
            ->values();

        // Team workload - tickets per assignee
        $workloadData = $allTickets
            ->whereIn('status', ['to_do', 'in_progress', 'in_review'])
            ->groupBy('assignee_id')
            ->map(function ($tickets, $assigneeId) {
                $assignee = $tickets->first()->assignee;
                return [
                    'user_id' => $assigneeId,
                    'name' => $assignee ? $assignee->name : 'Unassigned',
                    'count' => $tickets->count(),
                    'in_progress' => $tickets->where('status', 'in_progress')->count(),
                    'to_do' => $tickets->where('status', 'to_do')->count(),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->take(10);

        // Cycle progress (if project selected)
        $cycleProgress = [];
        if ($projectId) {
            $cycles = Cycle::where('project_id', $projectId)
                ->whereIn('status', ['active', 'completed'])
                ->orderByDesc('start_date')
                ->limit(5)
                ->get();

            foreach ($cycles as $cycle) {
                $total = $cycle->tickets()->count();
                $completed = $cycle->tickets()->where('status', 'done')->count();
                $cycleProgress[] = [
                    'id' => $cycle->id,
                    'name' => $cycle->name,
                    'status' => $cycle->status,
                    'total' => $total,
                    'completed' => $completed,
                    'percentage' => $total > 0 ? round(($completed / $total) * 100) : 0,
                ];
            }
        }

        // Labels usage
        $labelsUsage = $allTickets
            ->flatMap(fn ($ticket) => $ticket->labels)
            ->groupBy('id')
            ->map(function ($labels) {
                $label = $labels->first();
                return [
                    'id' => $label->id,
                    'name' => $label->name,
                    'color' => $label->color,
                    'count' => $labels->count(),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->take(10);

        return Inertia::render('Analytics/Index', [
            'projects' => $accessibleProjects,
            'selectedProjectId' => $projectId ? (int) $projectId : null,
            'dateRange' => $dateRange,
            'ticketStats' => $ticketStats,
            'ticketsByStatus' => array_values($ticketsByStatus),
            'ticketsByType' => array_values($ticketsByType),
            'ticketsByPriority' => array_values($ticketsByPriority),
            'velocityData' => $velocityData,
            'avgVelocity' => $avgVelocity,
            'creationTrend' => $creationTrend,
            'timeStats' => [
                'total_minutes' => $totalMinutesLogged,
                'formatted_total' => TimeEntry::formatDuration($totalMinutesLogged),
                'avg_per_day' => $days > 0 ? TimeEntry::formatDuration((int) ($totalMinutesLogged / $days)) : '0m',
            ],
            'timeByDay' => $timeByDay,
            'topTimeConsumers' => $topTimeConsumers,
            'workloadData' => $workloadData,
            'cycleProgress' => $cycleProgress,
            'labelsUsage' => $labelsUsage,
        ]);
    }
}
