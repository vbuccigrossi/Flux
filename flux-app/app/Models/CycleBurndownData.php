<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CycleBurndownData extends Model
{
    protected $table = 'cycle_burndown_data';

    protected $fillable = [
        'cycle_id',
        'date',
        'remaining_points',
        'completed_points',
        'remaining_tickets',
        'completed_tickets',
    ];

    protected $casts = [
        'date' => 'date',
        'remaining_points' => 'decimal:2',
        'completed_points' => 'decimal:2',
    ];

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    /**
     * Record today's burndown data for a cycle.
     */
    public static function recordForCycle(Cycle $cycle): self
    {
        $totalPoints = $cycle->getTotalPoints();
        $completedPoints = $cycle->getCompletedPoints();
        $remainingPoints = $totalPoints - $completedPoints;

        $ticketCounts = $cycle->getTicketCounts();
        $completedTickets = $ticketCounts['done'];
        $remainingTickets = $ticketCounts['total'] - $completedTickets;

        return self::updateOrCreate(
            [
                'cycle_id' => $cycle->id,
                'date' => now()->toDateString(),
            ],
            [
                'remaining_points' => $remainingPoints,
                'completed_points' => $completedPoints,
                'remaining_tickets' => $remainingTickets,
                'completed_tickets' => $completedTickets,
            ]
        );
    }
}
