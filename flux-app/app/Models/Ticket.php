<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'project_id',
        'board_id',
        'column_id',
        'parent_id',
        'title',
        'description',
        'type',
        'status',
        'priority',
        'assignee_id',
        'reporter_id',
        'estimate',
        'cycle_id',
        'roadmap_item_id',
        'due_date',
        'sequence',
        'external_ref',
    ];

    protected $casts = [
        'due_date' => 'date',
        'estimate' => 'decimal:2',
    ];

    protected $appends = ['display_id'];

    // Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class);
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Ticket::class, 'parent_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('created_at', 'desc');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->orderBy('created_at', 'desc');
    }

    public function gitLinks(): HasMany
    {
        return $this->hasMany(GitLink::class)->orderBy('created_at', 'desc');
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->withTimestamps();
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_watchers')->withTimestamps();
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->orderBy('date', 'desc');
    }

    /**
     * Get total logged time in minutes.
     */
    public function getTotalTimeLogged(): int
    {
        return $this->timeEntries()->sum('minutes');
    }

    /**
     * Check if a user is watching this ticket.
     */
    public function isWatchedBy(?int $userId): bool
    {
        if (!$userId) return false;
        return $this->watchers()->where('user_id', $userId)->exists();
    }

    // Accessor for display ID (e.g., FT-123)
    protected function displayId(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->project
                ? strtoupper($this->project->key) . '-' . $this->id
                : 'TICKET-' . $this->id
        );
    }

    // Scopes for filtering
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeWithStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assignee_id', $userId);
    }

    public function scopeWithPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    public function scopeWithLabels($query, array $labelIds)
    {
        return $query->whereHas('labels', function ($q) use ($labelIds) {
            $q->whereIn('labels.id', $labelIds);
        });
    }
}
