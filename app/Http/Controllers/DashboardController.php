<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'stats' => [
                'totalRooms' => Room::count(),
                'availableRooms' => Room::where('status', 'available')->count(),
                'todaysBookings' => Booking::where('status', 'confirmed')
                    ->whereDate('booking_date', now()->format('Y-m-d'))
                    ->count(),
                'upcomingBookings' => Booking::where('status', 'confirmed')
                    ->where('booking_date', '>=', now()->format('Y-m-d'))
                    ->count(),
            ],
        ]);
    }
}