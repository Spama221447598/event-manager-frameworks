<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

/**
 * RegistrationPolicy
 *
 * Defines authorization rules for Registration operations.
 */
class RegistrationPolicyGRP
{
    /**
     * Only admin or event organizer can view all registrations.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOrganizer();
    }

    /**
     * View a single registration.
     * The attendee can see their own registration; organizer/admin can see all.
     */
    public function view(User $user, Registration $registration): bool
    {
        return $user->isAdmin()
            || $user->id === $registration->user_id
            || $user->id === $registration->event->organizer_id;
    }

    /**
     * Only attendees can create registrations (for themselves).
     */
    public function create(User $user): bool
    {
        return $user->isAttendee();
    }

    /**
     * Organizer or admin can approve/decline registrations.
     */
    public function update(User $user, Registration $registration): bool
    {
        return $user->isAdmin()
            || $user->id === $registration->event->organizer_id;
    }

    /**
     * Attendee can cancel their own; admin can delete any.
     */
    public function delete(User $user, Registration $registration): bool
    {
        return $user->isAdmin()
            || $user->id === $registration->user_id;
    }
}