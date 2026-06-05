<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * EventControllerGRP
 *
 * Resource controller for Event CRUD operations.
 * Naming follows project spec: controller name suffixed with group initials.
 *
 * Replace "GRP" with your group initials (e.g., ABC).
 */
class EventControllerGRP extends Controller
{
    /**
     * Inject the EventService via dependency injection.
     */
    public function __construct(private readonly EventService $eventService)
    {
        // Apply auth middleware to all routes
        $this->middleware('auth')->except(['index', 'show']);
    }

    /**
     * Display a listing of published events.
     * GET /events
     */
    public function index(Request $request)
    {
        $query = Event::published()->with('organizer')->upcoming();

        // Search
        if ($search = $request->input('search')) {
            $query->search($search);
        }

        // Category filter
        if ($category = $request->input('category')) {
            $query->byCategory($category);
        }

        $events = $query->paginate(9)->withQueryString();

        $categories = Event::published()->distinct()->pluck('category')->filter()->sort();

        return view('events.index', compact('events', 'categories'));
    }

    /**
     * Show the form for creating a new event.
     * GET /events/create
     */
    public function create()
    {
        Gate::authorize('create', Event::class);

        return view('events.create');
    }

    /**
     * Store a newly created event in storage.
     * POST /events
     */
    public function store(StoreEventRequest $request)
    {
        Gate::authorize('create', Event::class);

        $data = $request->validated();

        // Handle image upload
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('events', 'public');
        }

        $data['organizer_id'] = auth()->id();

        $event = Event::create($data);

        return redirect()->route('events.show', $event)
                         ->with('success', 'Event created successfully!');
    }

    /**
     * Display the specified event.
     * GET /events/{event}
     */
    public function show(Event $event)
    {
        Gate::authorize('view', $event);

        $event->load(['organizer', 'registrations.user']);

        // Check if current user is registered
        $userRegistration = auth()->check()
            ? $event->registrations()->where('user_id', auth()->id())->first()
            : null;

        $relatedEvents = Event::published()
                              ->upcoming()
                              ->where('id', '!=', $event->id)
                              ->where('category', $event->category)
                              ->limit(3)
                              ->get();

        return view('events.show', compact('event', 'userRegistration', 'relatedEvents'));
    }

    /**
     * Show the form for editing the specified event.
     * GET /events/{event}/edit
     */
    public function edit(Event $event)
    {
        Gate::authorize('update', $event);

        return view('events.edit', compact('event'));
    }

    /**
     * Update the specified event in storage.
     * PUT /events/{event}
     */
    public function update(UpdateEventRequest $request, Event $event)
    {
        Gate::authorize('update', $event);

        $data = $request->validated();

        // Handle image replacement
        if ($request->hasFile('image')) {
            if ($event->image) {
                Storage::disk('public')->delete($event->image);
            }
            $data['image'] = $request->file('image')->store('events', 'public');
        }

        $event->update($data);

        return redirect()->route('events.show', $event)
                         ->with('success', 'Event updated successfully!');
    }

    /**
     * Remove the specified event from storage (soft delete).
     * DELETE /events/{event}
     */
    public function destroy(Event $event)
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return redirect()->route('events.index')
                         ->with('success', 'Event deleted successfully.');
    }

    /**
     * Show all events managed by the current organizer (or all for admin).
     * GET /my-events
     */
    public function myEvents(Request $request)
    {
        $query = auth()->user()->isAdmin()
            ? Event::query()
            : Event::where('organizer_id', auth()->id());

        $events = $query->with('registrations')->latest()->paginate(10);
        $stats  = $this->eventService->getDashboardStats(auth()->user());

        return view('events.my-events', compact('events', 'stats'));
    }
}