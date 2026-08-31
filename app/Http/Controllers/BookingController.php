<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    use AuthorizesRequests;

    /** Admin-wide list: /bookings */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Booking::class);

        $bookings = Booking::query()
            ->with(['room:id,name,room_number', 'user:id,name'])
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->when($request->room_id, fn ($q) => $q->where('room_id', $request->room_id))
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->status && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->date, fn ($q) => $q->whereDate('booking_date', $request->date))
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Bookings/Index', [
            'bookings' => $bookings,
            'filters' => $request->only('search', 'room_id', 'user_id', 'status', 'date'),
            'rooms' => Room::orderBy('name')->get(['id', 'name']),
            'users' => \App\Models\User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Own bookings: /bookings/mine */
    public function mine(Request $request): Response
    {
        $bookings = Booking::query()
            ->where('user_id', $request->user()->id)
            ->with('room:id,name,room_number')
            ->when($request->search, fn ($q, $search) => $q->where('title', 'like', "%{$search}%"))
            ->when($request->status && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->date, fn ($q) => $q->whereDate('booking_date', $request->date))
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->get();

        return Inertia::render('Bookings/Mine', [
            'bookings' => $bookings,
            'filters' => $request->only('search', 'status', 'date'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Booking::class);

        return Inertia::render('Bookings/Create', [
            'rooms' => Room::where('status', 'available')->orderBy('name')->get(),
            'preselectedRoomId' => $request->integer('room') ?: null,
        ]);
    }

    public function store(StoreBookingRequest $request): \Illuminate\Http\RedirectResponse
    {
        Booking::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'status' => 'confirmed',
        ]);

        return redirect()->route('bookings.mine')->with('success', 'Booking created successfully.');
    }

    public function show(Booking $booking): Response
    {
        $this->authorize('view', $booking);

        $booking->load(['room', 'user:id,name']);

        return Inertia::render('Bookings/Show', [
            'booking' => $booking,
        ]);
    }

    public function edit(Booking $booking): Response
    {
        $this->authorize('update', $booking);

        return Inertia::render('Bookings/Edit', [
            'booking' => $booking,
            'rooms' => Room::where('status', 'available')
                ->orWhere('id', $booking->room_id) // keep current room selectable even if since made unavailable
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): \Illuminate\Http\RedirectResponse
    {
        $booking->update($request->validated());

        return redirect()->route('bookings.mine')->with('success', 'Booking updated successfully.');
    }

    public function destroy(Booking $booking): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('delete', $booking);

        // Cancel, never hard-delete — preserves booking history.
        $booking->update(['status' => 'cancelled']);

        return redirect()->back()->with('success', 'Booking cancelled successfully.');
    }

    /** Lightweight endpoint for the availability check in the booking form. */
    public function checkAvailability(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'exclude_booking_id' => ['nullable', 'integer'],
        ]);

        $conflict = Booking::conflictingBooking(
            $request->integer('room_id'),
            $request->input('booking_date'),
            $request->input('start_time'),
            $request->input('end_time'),
            $request->input('exclude_booking_id'),
        );

        if ($conflict) {
            return response()->json([
                'available' => false,
                'message' => sprintf(
                    'This room is already booked from %s to %s.',
                    date('g:i A', strtotime($conflict->start_time)),
                    date('g:i A', strtotime($conflict->end_time)),
                ),
            ]);
        }

        return response()->json(['available' => true]);
    }
}