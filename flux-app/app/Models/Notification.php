<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'link',
        'actor_id',
        'notifiable_type',
        'notifiable_id',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    // Notification types
    const TYPE_ASSIGNED = 'assigned';
    const TYPE_MENTIONED = 'mentioned';
    const TYPE_COMMENTED = 'commented';
    const TYPE_STATUS_CHANGED = 'status_changed';
    const TYPE_TICKET_CREATED = 'ticket_created';
    const TYPE_DUE_SOON = 'due_soon';
    const TYPE_OVERDUE = 'overdue';

    /**
     * The user who receives this notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user who triggered this notification.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * The notifiable entity (ticket, comment, etc.).
     */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope for unread notifications.
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope for read notifications.
     */
    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(): void
    {
        if (is_null($this->read_at)) {
            $this->update(['read_at' => now()]);
        }
    }

    /**
     * Mark notification as unread.
     */
    public function markAsUnread(): void
    {
        $this->update(['read_at' => null]);
    }

    /**
     * Check if notification is read.
     */
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    /**
     * Create a notification for ticket assignment.
     */
    public static function notifyAssigned(Ticket $ticket, User $assignee, User $actor): self
    {
        return self::create([
            'user_id' => $assignee->id,
            'type' => self::TYPE_ASSIGNED,
            'title' => 'Ticket Assigned',
            'message' => "{$actor->name} assigned you to {$ticket->display_id}: {$ticket->title}",
            'link' => route('tickets.show', $ticket->id),
            'actor_id' => $actor->id,
            'notifiable_type' => Ticket::class,
            'notifiable_id' => $ticket->id,
        ]);
    }

    /**
     * Create a notification for new comment.
     */
    public static function notifyCommented(Ticket $ticket, Comment $comment, User $recipient, User $actor): self
    {
        return self::create([
            'user_id' => $recipient->id,
            'type' => self::TYPE_COMMENTED,
            'title' => 'New Comment',
            'message' => "{$actor->name} commented on {$ticket->display_id}: {$ticket->title}",
            'link' => route('tickets.show', $ticket->id),
            'actor_id' => $actor->id,
            'notifiable_type' => Comment::class,
            'notifiable_id' => $comment->id,
        ]);
    }

    /**
     * Create a notification for status change.
     */
    public static function notifyStatusChanged(Ticket $ticket, string $oldStatus, string $newStatus, User $recipient, User $actor): self
    {
        $formattedOld = str_replace('_', ' ', $oldStatus);
        $formattedNew = str_replace('_', ' ', $newStatus);

        return self::create([
            'user_id' => $recipient->id,
            'type' => self::TYPE_STATUS_CHANGED,
            'title' => 'Status Changed',
            'message' => "{$actor->name} changed {$ticket->display_id} from {$formattedOld} to {$formattedNew}",
            'link' => route('tickets.show', $ticket->id),
            'actor_id' => $actor->id,
            'notifiable_type' => Ticket::class,
            'notifiable_id' => $ticket->id,
        ]);
    }

    /**
     * Create a notification for @mention.
     */
    public static function notifyMentioned(Ticket $ticket, Comment $comment, User $mentionedUser, User $actor): self
    {
        return self::create([
            'user_id' => $mentionedUser->id,
            'type' => self::TYPE_MENTIONED,
            'title' => 'You were mentioned',
            'message' => "{$actor->name} mentioned you in a comment on {$ticket->display_id}: {$ticket->title}",
            'link' => route('tickets.show', $ticket->id),
            'actor_id' => $actor->id,
            'notifiable_type' => Comment::class,
            'notifiable_id' => $comment->id,
        ]);
    }
}
