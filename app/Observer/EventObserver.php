<?php

namespace App\Observers;

use App\Models\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * EventObserver
 *
 * Hooks into Eloquent lifecycle events for the Event model.
 */
class EventObserver
{
    /**
     * Handle the Event "creating" event.
     * Ensure slug is unique before saving.
     */
    public function creating(Event $event): void
    {
        if (empty($event->slug)) {
            $event->slug = $this->generateUniqueSlug($event->title);
        }

        // Default status
        if (empty($event->status)) {
            $event->status = Event::STATUS_DRAFT;
        }

        Log::info("Event creating: {$event->title}");
    }

    /**
     * Handle the Event "created" event.
     */
    public function created(Event $event): void
    {
        Log::info("Event created with ID {$event->id}: {$event->title}");
    }

    /**
     * Handle the Event "updating" event.
     */
    public function updating(Event $event): void
    {
        // Regenerate slug if title changed
        if ($event->isDirty('title')) {
            $event->slug = $this->generateUniqueSlug($event->title, $event->id);
        }
    }

    /**
     * Handle the Event "updated" event.
     */
    public function updated(Event $event): void
    {
        Log::info("Event updated: {$event->id} - {$event->title}");
    }

    /**
     * Handle the Event "deleted" event.
     */
    public function deleted(Event $event): void
    {
        Log::info("Event soft-deleted: {$event->id} - {$event->title}");
    }

    /**
     * Handle the Event "restored" event.
     */
    public function restored(Event $event): void
    {
        Log::info("Event restored: {$event->id}");
    }

    /**
     * Generate a unique URL slug for the event title.
     */
    private function generateUniqueSlug(string $title, ?int $exceptId = null): string
    {
        $slug = Str::slug($title);
        $count = 0;

        while (true) {
            $candidate = $count === 0 ? $slug : "{$slug}-{$count}";
            $query = Event::where('slug', $candidate);
            if ($exceptId) {
                $query->where('id', '!=', $exceptId);
            }
            if (!$query->exists()) {
                return $candidate;
            }
            $count++;
        }
    }
}