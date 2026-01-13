<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GitLink extends Model
{
    protected $fillable = [
        'ticket_id',
        'type',
        'provider',
        'external_id',
        'url',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * Get the ticket this git link belongs to
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Get the status from metadata
     */
    public function getStatusAttribute(): ?string
    {
        return $this->metadata['status'] ?? null;
    }

    /**
     * Get the title from metadata
     */
    public function getTitleAttribute(): ?string
    {
        return $this->metadata['title'] ?? null;
    }
}
