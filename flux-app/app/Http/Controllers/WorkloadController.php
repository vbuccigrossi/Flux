<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Cycle;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WorkloadController extends Controller
{
    /**
     * Display workload view for a project and cycle
     */
    public function index(Request $request, Project $project)
    {
        // Verify user has access to this project
        if (!$project->team->isMember(auth()->user())) {
            abort(403, 'You do not have access to this project.');
        }

        // Get cycle_id from request
        $cycleId = $request->input('cycle_id');

        // Get all cycles for this project for the dropdown
        $cycles = $project->cycles()->orderBy('start_date', 'desc')->get(['id', 'name', 'start_date', 'end_date']);

        // If no cycle selected, use the most recent active cycle
        if (!$cycleId && $cycles->count() > 0) {
            $activeCycle = $cycles->where('status', 'active')->first();
            $cycleId = $activeCycle ? $activeCycle->id : $cycles->first()->id;
        }

        $selectedCycle = $cycleId ? Cycle::find($cycleId) : null;

        // Get team members
        $teamMembers = $project->team->users()->get();

        $workloadData = [];

        if ($selectedCycle) {
            // Get all tickets for this cycle
            $tickets = Ticket::where('cycle_id', $selectedCycle->id)
                ->where('project_id', $project->id)
                ->with(['assignee', 'reporter'])
                ->get();

            // Calculate workload per user
            foreach ($teamMembers as $user) {
                $assignedTickets = $tickets->where('assignee_id', $user->id);
                $totalEstimate = $assignedTickets->sum('estimate') ?? 0;

                $capacity = $user->default_capacity ?? 20; // Default to 20 points
                $utilization = $capacity > 0 ? ($totalEstimate / $capacity) * 100 : 0;

                // Determine status
                $status = 'under';
                if ($utilization >= 100) {
                    $status = 'over';
                } elseif ($utilization >= 80) {
                    $status = 'at';
                }

                $workloadData[] = [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'capacity' => $capacity,
                    'assigned' => $totalEstimate,
                    'utilization' => round($utilization, 1),
                    'status' => $status,
                    'tickets' => $assignedTickets->map(function ($ticket) {
                        return [
                            'id' => $ticket->id,
                            'display_id' => $ticket->display_id,
                            'title' => $ticket->title,
                            'estimate' => $ticket->estimate ?? 0,
                            'status' => $ticket->status,
                            'type' => $ticket->type,
                        ];
                    })->values(),
                ];
            }
        }

        return Inertia::render('Workload/Index', [
            'project' => $project->load('team'),
            'cycles' => $cycles,
            'selectedCycle' => $selectedCycle,
            'workloadData' => $workloadData,
        ]);
    }
}
