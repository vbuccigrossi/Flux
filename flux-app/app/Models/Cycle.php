<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cycle extends Model
{
    protected $fillable = [
        'project_id',
        'name',
        'start_date',
        'end_date',
        'goal',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function burndownData(): HasMany
    {
        return $this->hasMany(CycleBurndownData::class)->orderBy('date');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    // Stats methods
    public function getTotalPoints(): float
    {
        return $this->tickets()->sum('estimate') ?? 0;
    }

    public function getCompletedPoints(): float
    {
        return $this->tickets()
            ->where('status', 'done')
            ->sum('estimate') ?? 0;
    }

    public function getTicketCounts(): array
    {
        return [
            'total' => $this->tickets()->count(),
            'to_do' => $this->tickets()->where('status', 'to_do')->count(),
            'in_progress' => $this->tickets()->where('status', 'in_progress')->count(),
            'done' => $this->tickets()->where('status', 'done')->count(),
        ];
    }

    public function getCompletionPercentage(): int
    {
        $total = $this->getTotalPoints();
        if ($total == 0) {
            return 0;
        }

        $completed = $this->getCompletedPoints();
        return (int) round(($completed / $total) * 100);
    }

    /**
     * Generate burndown chart data including ideal line.
     */
    public function getBurndownChartData(): array
    {
        $startDate = $this->start_date;
        $endDate = $this->end_date;
        $totalPoints = $this->getTotalPoints();

        // Calculate total working days (excluding weekends)
        $workingDays = 0;
        $currentDate = $startDate->copy();
        while ($currentDate <= $endDate) {
            if (!$currentDate->isWeekend()) {
                $workingDays++;
            }
            $currentDate->addDay();
        }

        // Generate ideal burndown line
        $idealData = [];
        $pointsPerDay = $workingDays > 0 ? $totalPoints / $workingDays : 0;
        $remainingIdeal = $totalPoints;
        $currentDate = $startDate->copy();
        $dayIndex = 0;

        while ($currentDate <= $endDate) {
            $idealData[] = [
                'date' => $currentDate->format('Y-m-d'),
                'value' => round($remainingIdeal, 2),
            ];

            if (!$currentDate->isWeekend()) {
                $remainingIdeal = max(0, $remainingIdeal - $pointsPerDay);
            }

            $currentDate->addDay();
        }

        // Get actual burndown data
        $actualData = $this->burndownData()
            ->orderBy('date')
            ->get()
            ->map(function ($data) {
                return [
                    'date' => $data->date->format('Y-m-d'),
                    'remaining_points' => (float) $data->remaining_points,
                    'completed_points' => (float) $data->completed_points,
                    'remaining_tickets' => $data->remaining_tickets,
                    'completed_tickets' => $data->completed_tickets,
                ];
            })
            ->toArray();

        // Generate date labels
        $labels = [];
        $currentDate = $startDate->copy();
        while ($currentDate <= $endDate) {
            $labels[] = $currentDate->format('M j');
            $currentDate->addDay();
        }

        return [
            'labels' => $labels,
            'ideal' => $idealData,
            'actual' => $actualData,
            'total_points' => $totalPoints,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
        ];
    }

    /**
     * Record today's burndown snapshot.
     */
    public function recordBurndownSnapshot(): CycleBurndownData
    {
        return CycleBurndownData::recordForCycle($this);
    }
}
