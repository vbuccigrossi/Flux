<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'ticket_id',
        'entity_type',
        'entity_id',
        'action',
        'data',
        'created_at',
    ];

    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    // Helper to format activity message
    public function getFormattedMessage(): string
    {
        $userName = $this->user ? $this->user->name : 'System';

        return match($this->action) {
            'created' => "{$userName} created this ticket",
            'updated' => "{$userName} updated " . $this->getChangedFields(),
            'moved_column' => "{$userName} moved from {$this->data['from']} to {$this->data['to']}",
            'assigned' => "{$userName} assigned to " . ($this->data['assignee'] ?? 'unassigned'),
            'priority_changed' => "{$userName} changed priority to {$this->data['priority']}",
            'status_changed' => "{$userName} changed status to {$this->data['status']}",
            default => "{$userName} {$this->action}",
        };
    }

    private function getChangedFields(): string
    {
        if (!isset($this->data['changes'])) {
            return 'the ticket';
        }

        $fields = array_keys($this->data['changes']);
        return implode(', ', $fields);
    }
}
