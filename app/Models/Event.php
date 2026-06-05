<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Observers\EventObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

/**
 * Event Model
 *
 * Represents an event in the system.
 * Status values: draft, published, cancelled, completed
 */
#[ObservedBy([EventObserver::class])]
class Event extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Status constants
     */
    const STATUS_DRAFT     = 'draft';
    const STATUS_PUBLISHED = 'published';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_COMPLETED = 'completed';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'location',
        'venue',
        'start_date',
        'end_date',
        'max_attendees',
        'status',
        'category',
        'image',
        'organizer_id',
        'is_free',
        'price',
    ];

    /**
     * Attribute casting.
     */
    protected $casts = [
        'start_date'   => 'datetime',
        'end_date'     => 'datetime',
        'is_free'      => 'boolean',
        'price'        => 'decimal:2',
        'max_attendees'=> 'integer',
    ];

    // ─── Accessors / Mutators ─────────────────────────────────────────

    /**
     * Get the event's banner image URL.
     */
    public function getImageUrlAttribute(): string
    {
        if ($this->image) {
            return asset('storage/' . $this->image);
        }
        return asset('images/event-placeholder.jpg');
    }

    /**
     * Get a short description (first 150 chars).
     */
    public function getShortDescriptionAttribute(): string
    {
        return \Str::limit($this->description, 150);
    }

    /**
     * Get available spots remaining.
     */
    public function getSpotsRemainingAttribute(): ?int
    {
        if (is_null($this->max_attendees)) {
            return null; // unlimited
        }
        return max(0, $this->max_attendees - $this->approvedRegistrations()->count());
    }

    /**
     * Check if the event is full.
     */
    public function getIsFullAttribute(): bool
    {
        if (is_null($this->max_attendees)) {
            return false;
        }
        return $this->approvedRegistrations()->count() >= $this->max_attendees;
    }

    /**
     * Get a formatted price string.
     */
    public function getFormattedPriceAttribute(): string
    {
        return $this->is_free ? 'Free' : 'R ' . number_format($this->price, 2);
    }

    /**
     * Get status badge colour for the UI.
     */
    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'success',
            self::STATUS_DRAFT     => 'secondary',
            self::STATUS_CANCELLED => 'danger',
            self::STATUS_COMPLETED => 'info',
            default                => 'secondary',
        };
    }

    // ─── Mutators ────────────────────────────────────────────────────

    /**
     * Auto-generate slug from title.
     */
    public function setTitleAttribute(string $value): void
    {
        $this->attributes['title'] = $value;
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = \Str::slug($value);
        }
    }

    // ─── Relationships ────────────────────────────────────────────────

    /**
     * Organizer of this event.
     */
    public function organizer()
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * All registrations for this event.
     */
    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Approved / confirmed registrations.
     */
    public function approvedRegistrations()
    {
        return $this->hasMany(Registration::class)->where('status', Registration::STATUS_APPROVED);
    }

    /**
     * Pending registrations.
     */
    public function pendingRegistrations()
    {
        return $this->hasMany(Registration::class)->where('status', Registration::STATUS_PENDING);
    }

    /**
     * Attendees who are approved for this event.
     */
    public function attendees()
    {
        return $this->belongsToMany(User::class, 'registrations')
                    ->wherePivot('status', Registration::STATUS_APPROVED)
                    ->withPivot('status', 'notes', 'registered_at')
                    ->withTimestamps();
    }

    // ─── Query Scopes ─────────────────────────────────────────────────

    /**
     * Only published events.
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Only upcoming events (start_date in the future).
     */
    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>', now())
                     ->orderBy('start_date', 'asc');
    }

    /**
     * Events happening this month.
     */
    public function scopeThisMonth($query)
    {
        return $query->whereMonth('start_date', now()->month)
                     ->whereYear('start_date', now()->year);
    }

    /**
     * Search events by keyword in title or description.
     */
    public function scopeSearch($query, string $keyword)
    {
        return $query->where(function ($q) use ($keyword) {
            $q->where('title', 'like', "%{$keyword}%")
              ->orWhere('description', 'like', "%{$keyword}%")
              ->orWhere('location', 'like', "%{$keyword}%");
        });
    }

    /**
     * Filter by category.
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}