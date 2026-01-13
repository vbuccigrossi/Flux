<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Column extends Model
{
    protected $fillable = [
        'board_id',
        'name',
        'sort_order',
        'wip_limit',
        'category',
    ];

    protected $casts = [
        'wip_limit' => 'integer',
        'sort_order' => 'integer',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->orderBy('sequence');
    }

    // Check if column is at WIP limit
    public function isAtWipLimit(): bool
    {
        if (!$this->wip_limit) {
            return false;
        }

        return $this->tickets()->count() >= $this->wip_limit;
    }
}
