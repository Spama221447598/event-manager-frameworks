<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
 HEAD

use Database\Factories\UserFactory;
 f5fe564d49d9b915edf037349d39e4429fd556aa
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
 HEAD
/**
 * User Model
 *
 * Represents a user in the system with role-based access control.
 * Roles: admin, organizer, attendee
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role constants
     */
    const ROLE_ADMIN = 'admin';
    const ROLE_ORGANIZER = 'organizer';
    const ROLE_ATTENDEE = 'attendee';

    /**

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
 f5fe564d49d9b915edf037349d39e4429fd556aa
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
 HEAD
        'role',
        'phone',
        'bio',
        'avatar',

 f5fe564d49d9b915edf037349d39e4429fd556aa
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
 HEAD

    // ─── Role Helpers ────────────────────────────────────────────────

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Check if the user is an organizer.
     */
    public function isOrganizer(): bool
    {
        return $this->role === self::ROLE_ORGANIZER;
    }

    /**
     * Check if the user is an attendee.
     */
    public function isAttendee(): bool
    {
        return $this->role === self::ROLE_ATTENDEE;
    }

    // ─── Accessors / Mutators ─────────────────────────────────────────

    /**
     * Get a formatted display name with role badge.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->name . ' (' . ucfirst($this->role) . ')';
    }

    /**
     * Get avatar URL, falling back to a generated placeholder.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=6366f1&color=fff';
    }

    // ─── Relationships ────────────────────────────────────────────────

    /**
     * Events created by this user (as organizer).
     */
    public function organizedEvents()
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    /**
     * Event registrations for this user.
     */
    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Events this user is registered for.
     */
    public function registeredEvents()
    {
        return $this->belongsToMany(Event::class, 'registrations')
                    ->withPivot('status', 'notes', 'registered_at')
                    ->withTimestamps();
    }

    // ─── Query Scopes ─────────────────────────────────────────────────

    /**
     * Scope to get only admins.
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', self::ROLE_ADMIN);
    }

    /**
     * Scope to get only organizers.
     */
    public function scopeOrganizers($query)
    {
        return $query->where('role', self::ROLE_ORGANIZER);
    }

    /**
     * Scope to get only attendees.
     */
    public function scopeAttendees($query)
    {
        return $query->where('role', self::ROLE_ATTENDEE);
    }
}

}
 f5fe564d49d9b915edf037349d39e4429fd556aa
