<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationRule extends Model
{
    protected $fillable = [
        'project_id',
        'name',
        'trigger_type',
        'trigger_config',
        'actions_config',
        'is_active',
    ];

    protected $casts = [
        'trigger_config' => 'array',
        'actions_config' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the project this automation rule belongs to
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Scope to get only active rules
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get rules by trigger type
     */
    public function scopeByTrigger($query, string $triggerType)
    {
        return $query->where('trigger_type', $triggerType);
    }
}
