<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Calendar/Index', [
            'rooms' => Room::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Returns bookings within [start, end] (inclusive), optionally filtered by room/status/search.
     * By default (no status param) cancelled bookings are excluded — the calendar prioritizes
     * active bookings. Passing status=cancelled or status=all opts back in explicitly.
     */
    public function events(Request $request): JsonResponse
    {
        $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'room' => ['nullable', 'integer', 'exists:rooms,id'],
            'status' => ['nullable', Rule::in(['all', 'confirmed', 'cancelled', 'completed'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $bookings = Booking::query()
            ->with(['room:id,name,room_number', 'user:id,name'])
            ->whereDate('booking_date', '>=', $request->input('start'))
            ->whereDate('booking_date', '<=', $request->input('end'))
            ->when($request->input('room'), fn ($q, $room) => $q->where('room_id', $room))
            ->when($request->input('search'), function ($q, $search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('title', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhereHas('room', fn ($r) => $r->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->input('status') === 'all', fn ($q) => $q)
            ->when(
                $request->input('status') && $request->input('status') !== 'all',
                fn ($q) => $q->where('status', $request->input('status'))
            )
            ->when(! $request->input('status'), fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get(['id', 'room_id', 'user_id', 'title', 'purpose', 'booking_date', 'start_time', 'end_time', 'attendees', 'status']);

        return response()->json($bookings);
    }
}