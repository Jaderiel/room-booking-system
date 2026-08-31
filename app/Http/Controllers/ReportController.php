<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\User;
use App\Services\BookingReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewReports', User::class); // see UserPolicy addition below

        $request->validate([
            'range' => ['nullable', Rule::in(['today', 'this-week', 'this-month', 'last-month', 'this-year', 'custom'])],
            'start' => ['nullable', 'date', 'required_if:range,custom'],
            'end' => ['nullable', 'date', 'required_if:range,custom', 'after_or_equal:start'],
            'room' => ['nullable', 'integer', 'exists:rooms,id'],
            'user' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(['all', 'confirmed', 'completed', 'cancelled'])],
        ]);

        $range = $request->input('range', 'this-month');
        [$start, $end] = $this->resolveDateRange($range, $request->input('start'), $request->input('end'));

        $service = new BookingReportService(
            $start,
            $end,
            $request->integer('room') ?: null,
            $request->integer('user') ?: null,
            $request->input('status'),
        );

        return Inertia::render('Reports/Index', [
            'filters' => [
                'range' => $range,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'room' => $request->integer('room') ?: null,
                'user' => $request->integer('user') ?: null,
                'status' => $request->input('status', 'all'),
            ],
            'rooms' => Room::orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'summary' => $service->summary(),
            'statusDistribution' => $service->statusDistribution(),
            'bookingTrend' => $service->bookingTrend(),
            'mostBookedRooms' => $service->mostBookedRooms(),
            'roomUtilization' => $service->roomUtilization(),
            'peakBookingTimes' => $service->peakBookingTimes(),
            'busiestDays' => $service->busiestDays(),
            'mostActiveUsers' => $service->mostActiveUsers(),
            'recentActivity' => $service->recentActivity(),
        ]);
    }

    private function resolveDateRange(string $range, ?string $customStart, ?string $customEnd): array
    {
        $now = Carbon::now();

        return match ($range) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'this-week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'last-month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'this-year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [Carbon::parse($customStart)->startOfDay(), Carbon::parse($customEnd)->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()], // 'this-month'
        };
    }
}