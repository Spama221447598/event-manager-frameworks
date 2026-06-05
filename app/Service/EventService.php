<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
use App\Notifications\NewRegistrationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * EventService
 *
 * Encapsulates business logic for event and registration management.
 * Used via dependency injection in controllers.
 */
class EventService
{
    /**
     * Register an attendee for an event.
     *
     * @throws \Exception if already registered or event is full
     */
    public function registerAttendee(User $user, Event $event, array $data = []): Registration
    {
        // Prevent duplicate registrations
        $existing = Registration::where('user_id', $user->id)
                                ->where('event_id', $event->id)
                                ->whereNotIn('status', [Registration::STATUS_CANCELLED, Registration::STATUS_DECLINED])
                                ->first();

        if ($existing) {
            throw new \Exception('You are already registered for this event.');
        }

        if ($event->is_full) {
            throw new \Exception('This event is fully booked.');
        }

        return DB::transaction(function () use ($user, $event, $data) {
            $registration = Registration::create([
                'user_id'       => $user->id,
                'event_id'      => $event->id,
                'status'        => Registration::STATUS_PENDING,
                'notes'         => $data['notes'] ?? null,
                'registered_at' => now(),
            ]);

            // Notify organizer of new registration
            try {
                $event->organizer->notify(new NewRegistrationNotification($registration));
            } catch (\Exception $e) {
                Log::warning('Failed to send organizer notification: ' . $e->getMessage());
            }

            return $registration;
        });
    }

    /**
     * Approve a pending registration.
     */
    public function approveRegistration(Registration $registration, ?string $organizerNotes = null): Registration
    {
        $registration->update([
            'status'          => Registration::STATUS_APPROVED,
            'organizer_notes' => $organizerNotes,
        ]);

        try {
            $registration->user->notify(new RegistrationStatusNotification($registration));
        } catch (\Exception $e) {
            Log::warning('Failed to send approval notification: ' . $e->getMessage());
        }

        return $registration;
    }

    /**
     * Decline a pending registration.
     */
    public function declineRegistration(Registration $registration, ?string $organizerNotes = null): Registration
    {
        $registration->update([
            'status'          => Registration::STATUS_DECLINED,
            'organizer_notes' => $organizerNotes,
        ]);

        try {
            $registration->user->notify(new RegistrationStatusNotification($registration));
        } catch (\Exception $e) {
            Log::warning('Failed to send decline notification: ' . $e->getMessage());
        }

        return $registration;
    }

    /**
     * Cancel a registration (by the attendee themselves).
     */
    public function cancelRegistration(Registration $registration): Registration
    {
        $registration->update(['status' => Registration::STATUS_CANCELLED]);
        return $registration;
    }

    /**
     * Get events grouped by month for a calendar view.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getCalendarEvents(int $year, int $month): \Illuminate\Support\Collection
    {
        return Event::published()
                    ->whereYear('start_date', $year)
                    ->whereMonth('start_date', $month)
                    ->with('organizer')
                    ->orderBy('start_date')
                    ->get();
    }

    /**
     * Get dashboard statistics for an admin or organizer.
     */
    public function getDashboardStats(User $user): array
    {
        $eventQuery = $user->isAdmin()
            ? Event::query()
            : Event::where('organizer_id', $user->id);

        return [
            'total_events'      => (clone $eventQuery)->count(),
            'published_events'  => (clone $eventQuery)->where('status', Event::STATUS_PUBLISHED)->count(),
            'upcoming_events'   => (clone $eventQuery)->upcoming()->count(),
            'total_registrations' => Registration::whereIn(
                'event_id', (clone $eventQuery)->pluck('id')
            )->count(),
            'pending_registrations' => Registration::whereIn(
                'event_id', (clone $eventQuery)->pluck('id')
            )->pending()->count(),
        ];
    }
}