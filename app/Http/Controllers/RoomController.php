<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Room;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Room::class);

        $rooms = Room::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('room_number', 'like', "%{$search}%")
                        ->orWhere('building', 'like', "%{$search}%");
                });
            })
            ->when($request->status && $request->status !== 'all', function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderBy('name')
            ->get();

        return Inertia::render('Rooms/Index', [
            'rooms' => $rooms,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Room::class);

        return Inertia::render('Rooms/Create');
    }

    public function store(StoreRoomRequest $request): \Illuminate\Http\RedirectResponse
    {
        // StoreRoomRequest::authorize() already checks 'create', so no extra check needed here.
        Room::create($request->validated());

        return redirect()->route('rooms.index')->with('success', 'Room created successfully.');
    }

    public function show(Room $room): Response
    {
        $this->authorize('view', $room);

        $room->load(['bookings' => function ($query) {
            $query->where('status', 'confirmed')
                ->where('booking_date', '>=', now()->format('Y-m-d'))
                ->orderBy('booking_date')
                ->orderBy('start_time')
                ->with('user:id,name')
                ->limit(10);
        }]);

        return Inertia::render('Rooms/Show', [
            'room' => $room,
        ]);
    }

    public function edit(Room $room): Response
    {
        $this->authorize('update', $room);

        return Inertia::render('Rooms/Edit', [
            'room' => $room,
        ]);
    }

    public function update(UpdateRoomRequest $request, Room $room): \Illuminate\Http\RedirectResponse
    {
        // UpdateRoomRequest::authorize() already checks 'update', so no extra check needed here.
        $room->update($request->validated());

        return redirect()->route('rooms.index')->with('success', 'Room updated successfully.');
    }

    public function destroy(Room $room): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('delete', $room);

        // We never hard-delete rooms: booking history may reference them.
        $room->update(['status' => 'unavailable']);

        return redirect()->route('rooms.index')->with('success', 'Room deactivated.');
    }
}