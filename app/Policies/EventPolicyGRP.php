<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

/**
 * EventPolicy
 *
 * Defines authorization rules for Event operations.
 * Naming convention per project spec: suffixed with group initials.
 * Change "GRP" to your group's initials.
 */
class EventPolicyGRP
{
    /**
     * Admins and organizers can view any event (even drafts).
     * Attendees/guests can only see published events.
     */
    public function viewAny(?User $user): bool
    {
        return true; // Public listing – filtered in controller
    }

    /**
     * View a single event.
     */
    public function view(?User $user, Event $event): bool
    {
        if ($event->status === Event::STATUS_PUBLISHED) {
            return true;
        }
        // Draft/cancelled only visible to admin or the organizer
        if (!$user) return false;
        return $user->isAdmin() || $user->id === $event->organizer_id;
    }

    /**
     * Only admins and organizers can create events.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOrganizer();
    }

    /**
     * Only the event's organizer or an admin can update it.
     */
    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin() || $user->id === $event->organizer_id;
    }

    /**
     * Only admin or the organizer can delete.
     */
    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin() || $user->id === $event->organizer_id;
    }

    /**
     * Only admin can force-delete (permanent).
     */
    public function forceDelete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /**
     * Attendees (and organizers/admins) can register for published events.
     */
    public function register(User $user, Event $event): bool
    {
        if ($event->status !== Event::STATUS_PUBLISHED) return false;
        if ($event->is_full) return false;
        if ($user->id === $event->organizer_id) return false; // organizer can't attend own event
        return true;
    }

    /**
     * Only the organizer or admin can manage (approve/decline) registrations.
     */
    public function manageRegistrations(User $user, Event $event): bool
    {
        return $user->isAdmin() || $user->id === $event->organizer_id;
    }
}