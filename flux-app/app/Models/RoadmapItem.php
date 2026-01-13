<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoadmapItem extends Model
{
    protected $fillable = [
        'project_id',
        'parent_id',
        'name',
        'description',
        'status',
        'target_start_date',
        'target_end_date',
    ];

    protected $casts = [
        'target_start_date' => 'date',
        'target_end_date' => 'date',
    ];

    /**
     * Get the project this roadmap item belongs to
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the parent roadmap item (for hierarchy)
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(RoadmapItem::class, 'parent_id');
    }

    /**
     * Get child roadmap items
     */
    public function children(): HasMany
    {
        return $this->hasMany(RoadmapItem::class, 'parent_id');
    }

    /**
     * Get all tickets associated with this roadmap item
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
