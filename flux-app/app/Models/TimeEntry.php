<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class TimeEntry extends Model
{
    protected $fillable = [
        'ticket_id',
        'user_id',
        'minutes',
        'description',
        'date',
        'started_at',
        'is_running',
    ];

    protected $casts = [
        'date' => 'date',
        'started_at' => 'datetime',
        'is_running' => 'boolean',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the total minutes including running time.
     */
    public function getTotalMinutesAttribute(): int
    {
        $total = $this->minutes;

        if ($this->is_running && $this->started_at) {
            $runningMinutes = $this->started_at->diffInMinutes(now());
            $total += $runningMinutes;
        }

        return $total;
    }

    /**
     * Format minutes as hours:minutes string.
     */
    public static function formatDuration(int $minutes): string
    {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dm', $hours, $mins);
        }

        return sprintf('%dm', $mins);
    }

    /**
     * Start the timer.
     */
    public function startTimer(): self
    {
        $this->update([
            'is_running' => true,
            'started_at' => now(),
        ]);

        return $this;
    }

    /**
     * Stop the timer and record elapsed time.
     */
    public function stopTimer(): self
    {
        if ($this->is_running && $this->started_at) {
            $elapsedMinutes = $this->started_at->diffInMinutes(now());
            $this->update([
                'is_running' => false,
                'minutes' => $this->minutes + $elapsedMinutes,
                'started_at' => null,
            ]);
        }

        return $this;
    }

    /**
     * Scope to get entries for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get entries for a date range.
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope to get running timers.
     */
    public function scopeRunning($query)
    {
        return $query->where('is_running', true);
    }
}
