<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Centralizes all Reports/Analytics calculations.
 *
 * Status handling convention used consistently across this service:
 * - "Total Bookings" (summary card) includes ALL statuses, including cancelled —
 *   it represents booking *activity*, per spec §24.
 * - Every hours/usage-based metric (Total Hours, Average Duration, Room Utilization,
 *   Peak Booking Times, Busiest Days, Booking Trend) includes only 'confirmed' and
 *   'completed' bookings ("active" bookings below) and EXCLUDES 'cancelled' —
 *   a cancelled booking never represents real or scheduled room usage.
 */
class BookingReportService
{
    /** Assumed room operating hours, used only for utilization %, since the
     *  project has no existing operating-hours concept on the Room model. */
    private const OPERATING_START_HOUR = 8;  // 8:00 AM
    private const OPERATING_END_HOUR = 18;   // 6:00 PM
    private const OPERATING_DAYS = [1, 2, 3, 4, 5]; // Mon–Fri (Carbon: 0=Sun..6=Sat)

    public function __construct(
        private readonly Carbon $start,
        private readonly Carbon $end,
        private readonly ?int $roomId = null,
        private readonly ?int $userId = null,
        private readonly ?string $status = null,
    ) {}

    private function baseQuery()
    {
        return Booking::query()
            ->whereDate('booking_date', '>=', $this->start->toDateString())
            ->whereDate('booking_date', '<=', $this->end->toDateString())
            ->when($this->roomId, fn ($q) => $q->where('room_id', $this->roomId))
            ->when($this->userId, fn ($q) => $q->where('user_id', $this->userId))
            ->when($this->status && $this->status !== 'all', fn ($q) => $q->where('status', $this->status));
    }

    /** All bookings matching filters, any status — used for "Total Bookings" and status distribution. */
    private function allBookings(): Collection
    {
        return $this->baseQuery()->get(['id', 'room_id', 'user_id', 'title', 'booking_date', 'start_time', 'end_time', 'status']);
    }

    /** Confirmed + completed only — used for every hours/usage metric. */
    private function activeBookings(): Collection
    {
        return $this->baseQuery()->whereIn('status', ['confirmed', 'completed'])
            ->get(['id', 'room_id', 'user_id', 'title', 'booking_date', 'start_time', 'end_time', 'status']);
    }

    private function durationHours(Booking $booking): float
    {
        $start = Carbon::parse($booking->start_time);
        $end = Carbon::parse($booking->end_time);

        return $end->diffInMinutes($start) / 60;
    }

    public function summary(): array
    {
        $all = $this->allBookings();
        $active = $this->activeBookings();

        $totalHours = $active->sum(fn ($b) => $this->durationHours($b));
        $avgMinutes = $active->isEmpty() ? 0 : $active->avg(fn ($b) => $this->durationHours($b)) * 60;

        return [
            'totalBookings' => $all->count(),
            'confirmed' => $all->where('status', 'confirmed')->count(),
            'completed' => $all->where('status', 'completed')->count(),
            'cancelled' => $all->where('status', 'cancelled')->count(),
            'totalHours' => round($totalHours, 1),
            'averageDurationMinutes' => round($avgMinutes),
        ];
    }

    public function statusDistribution(): array
    {
        $all = $this->allBookings();
        $total = $all->count();

        return collect(['confirmed', 'completed', 'cancelled'])->map(function ($status) use ($all, $total) {
            $count = $all->where('status', $status)->count();
            return [
                'status' => $status,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100) : 0,
            ];
        })->values()->all();
    }

    /** Groups active bookings by day, week, or month depending on the range's span. */
    public function bookingTrend(): array
    {
        $active = $this->activeBookings();
        $spanDays = $this->start->diffInDays($this->end) + 1;

        // > 90 days: group by month. > 21 days: group by week. Otherwise: group by day.
        $groupBy = $spanDays > 90 ? 'month' : ($spanDays > 21 ? 'week' : 'day');

        $grouped = $active->groupBy(function ($booking) use ($groupBy) {
            $date = Carbon::parse($booking->booking_date);
            return match ($groupBy) {
                'month' => $date->format('Y-m'),
                'week' => $date->startOfWeek()->format('Y-m-d'),
                default => $date->format('Y-m-d'),
            };
        })->map->count()->sortKeys();

        return [
            'groupBy' => $groupBy,
            'points' => $grouped->map(fn ($count, $label) => ['label' => $label, 'count' => $count])->values()->all(),
        ];
    }

    public function mostBookedRooms(int $limit = 10): array
    {
        return $this->allBookings()
            ->groupBy('room_id')
            ->map(fn ($bookings, $roomId) => [
                'room_id' => $roomId,
                'count' => $bookings->count(),
            ])
            ->sortByDesc('count')
            ->take($limit)
            ->values()
            ->map(function ($row) {
                $room = Room::find($row['room_id']);
                return ['room' => $room?->name ?? 'Unknown', 'count' => $row['count']];
            })
            ->all();
    }

    /** Utilization = booked hours (active only) / available operating hours within the date range, per room. */
    public function roomUtilization(): array
    {
        $active = $this->activeBookings();
        $availableHoursInRange = $this->availableOperatingHours();

        $rooms = $this->roomId
            ? Room::where('id', $this->roomId)->get()
            : Room::orderBy('name')->get();

        return $rooms->map(function ($room) use ($active, $availableHoursInRange) {
            $roomBookings = $active->where('room_id', $room->id);
            $hours = $roomBookings->sum(fn ($b) => $this->durationHours($b));

            return [
                'room' => $room->name,
                'bookings' => $roomBookings->count(),
                'hours' => round($hours, 1),
                'utilization' => $availableHoursInRange > 0
                    ? min(100, round(($hours / $availableHoursInRange) * 100))
                    : 0,
            ];
        })->sortByDesc('utilization')->values()->all();
    }

    /** Total operating hours available within [start, end], counting only operating days/hours. */
    private function availableOperatingHours(): float
    {
        $hoursPerDay = self::OPERATING_END_HOUR - self::OPERATING_START_HOUR;
        $days = 0;
        $cursor = $this->start->copy();

        while ($cursor->lte($this->end)) {
            if (in_array($cursor->dayOfWeek, self::OPERATING_DAYS, true)) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days * $hoursPerDay;
    }

    /** Active bookings grouped into hourly buckets by start time, for a peak-times bar chart. */
    public function peakBookingTimes(): array
    {
        $active = $this->activeBookings();

        $buckets = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $buckets[$hour] = 0;
        }

        foreach ($active as $booking) {
            $hour = (int) Carbon::parse($booking->start_time)->format('G');
            $buckets[$hour]++;
        }

        // Trim to a readable window (only hours that ever have activity, padded slightly), fallback to 7am-8pm.
        $nonZeroHours = array_keys(array_filter($buckets));
        $minHour = $nonZeroHours ? max(0, min($nonZeroHours) - 1) : 7;
        $maxHour = $nonZeroHours ? min(23, max($nonZeroHours) + 1) : 20;

        $result = [];
        for ($hour = $minHour; $hour <= $maxHour; $hour++) {
            $result[] = ['hour' => $hour, 'count' => $buckets[$hour]];
        }

        return $result;
    }

    public function busiestDays(): array
    {
        $active = $this->activeBookings();
        $labels = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $counts = array_fill(0, 7, 0);
        foreach ($active as $booking) {
            $counts[Carbon::parse($booking->booking_date)->dayOfWeek]++;
        }

        // Present Monday-first for readability.
        $order = [1, 2, 3, 4, 5, 6, 0];

        return collect($order)->map(fn ($day) => ['day' => $labels[$day], 'count' => $counts[$day]])->all();
    }

    public function mostActiveUsers(int $limit = 10): array
    {
        return $this->allBookings()
            ->groupBy('user_id')
            ->map(fn ($bookings, $userId) => ['user_id' => $userId, 'count' => $bookings->count()])
            ->sortByDesc('count')
            ->take($limit)
            ->values()
            ->map(function ($row) {
                $user = User::find($row['user_id']);
                return ['name' => $user?->name ?? 'Unknown', 'count' => $row['count']];
            })
            ->all();
    }

    public function recentActivity(int $limit = 8): array
    {
        return $this->baseQuery()
            ->with(['room:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'room' => $b->room->name,
                'user' => $b->user->name,
                'booking_date' => $b->booking_date->format('Y-m-d'),
                'start_time' => $b->start_time,
                'status' => $b->status,
            ])
            ->all();
    }
}