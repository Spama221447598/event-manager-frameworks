<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Registration Model
 *
 * Pivot model for the many-to-many between Users and Events.
 * Status: pending, approved, declined, cancelled
 */
class Registration extends Model
{
    use HasFactory;

    const STATUS_PENDING   = 'pending';
    const STATUS_APPROVED  = 'approved';
    const STATUS_DECLINED  = 'declined';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'event_id',
        'status',
        'notes',
        'registered_at',
        'organizer_notes',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────

    /**
     * The attendee (user) for this registration.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The event for this registration.
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    // ─── Query Scopes ─────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeDeclined($query)
    {
        return $query->where('status', self::STATUS_DECLINED);
    }

    // ─── Accessors ────────────────────────────────────────────────────

    /**
     * Get a human-readable status badge.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED  => '<span class="badge bg-success">Approved</span>',
            self::STATUS_PENDING   => '<span class="badge bg-warning text-dark">Pending</span>',
            self::STATUS_DECLINED  => '<span class="badge bg-danger">Declined</span>',
            self::STATUS_CANCELLED => '<span class="badge bg-secondary">Cancelled</span>',
            default                => '<span class="badge bg-secondary">Unknown</span>',
        };
    }
}