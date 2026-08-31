<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

function reportAdmin(): User { return User::factory()->create(['role' => 'administrator', 'status' => 'active']); }
function reportStaff(): User { return User::factory()->create(['role' => 'staff', 'status' => 'active']); }

test('guest cannot access reports', function () {
    $this->get('/reports')->assertRedirect('/login');
});

test('staff cannot access reports', function () {
    $this->actingAs(reportStaff())->get('/reports')->assertForbidden();
});

test('administrator can access reports', function () {
    $this->actingAs(reportAdmin())->get('/reports')->assertOk();
});

test('total bookings includes cancelled bookings', function () {
    $room = Room::factory()->create();
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'cancelled', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month');

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 2)->where('summary.cancelled', 1));
});

test('total hours excludes cancelled bookings', function () {
    $room = Room::factory()->create();
    Booking::factory()->create([
        'room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d'),
        'start_time' => '10:00:00', 'end_time' => '12:00:00',
    ]);
    Booking::factory()->create([
        'room_id' => $room->id, 'status' => 'cancelled', 'booking_date' => now()->format('Y-m-d'),
        'start_time' => '13:00:00', 'end_time' => '17:00:00', // would be 4 hrs if counted
    ]);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month');

    $response->assertInertia(fn ($page) => $page->where('summary.totalHours', 2.0));
});

test('room filter only includes that rooms bookings', function () {
    $roomA = Room::factory()->create();
    $roomB = Room::factory()->create();
    Booking::factory()->create(['room_id' => $roomA->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $roomB->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get("/reports?range=this-month&room={$roomA->id}");

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 1));
});

test('user filter only includes that users bookings', function () {
    $room = Room::factory()->create();
    $userA = reportStaff();
    $userB = reportStaff();
    Booking::factory()->create(['room_id' => $room->id, 'user_id' => $userA->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $room->id, 'user_id' => $userB->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get("/reports?range=this-month&user={$userA->id}");

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 1));
});

test('status filter works', function () {
    $room = Room::factory()->create();
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'cancelled', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month&status=cancelled');

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 1)->where('summary.cancelled', 1));
});

test('combined room and status filters work together', function () {
    $roomA = Room::factory()->create();
    $roomB = Room::factory()->create();
    Booking::factory()->create(['room_id' => $roomA->id, 'status' => 'completed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $roomA->id, 'status' => 'cancelled', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $roomB->id, 'status' => 'completed', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get("/reports?range=this-month&room={$roomA->id}&status=completed");

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 1));
});

test('bookings outside the date range are excluded', function () {
    $room = Room::factory()->create();
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => now()->addMonths(2)->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month');

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 1));
});

test('custom date range works', function () {
    $room = Room::factory()->create();
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => '2026-06-15']);
    Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => '2026-07-15']);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=custom&start=2026-06-01&end=2026-06-30');

    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 1));
});

test('most booked room appears first', function () {
    $roomA = Room::factory()->create(['name' => 'Popular Room']);
    $roomB = Room::factory()->create(['name' => 'Quiet Room']);
    Booking::factory(3)->create(['room_id' => $roomA->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    Booking::factory(1)->create(['room_id' => $roomB->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month');

    $response->assertInertia(fn ($page) => $page->where('mostBookedRooms.0.room', 'Popular Room'));
});

test('busiest days counts are correct', function () {
    $room = Room::factory()->create();
    $monday = \Carbon\Carbon::now()->startOfMonth()->next(\Carbon\Carbon::MONDAY);
    Booking::factory(2)->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => $monday->format('Y-m-d')]);

    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month');

    $response->assertInertia(fn ($page) => $page->where('busiestDays.0.day', 'Monday')->where('busiestDays.0.count', 2));
});

test('reports render gracefully with no bookings', function () {
    $response = $this->actingAs(reportAdmin())->get('/reports?range=this-month');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 0));
});

test('reports render gracefully when a filtered room has no bookings', function () {
    $room = Room::factory()->create();

    $response = $this->actingAs(reportAdmin())->get("/reports?range=this-month&room={$room->id}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->where('summary.totalBookings', 0));
});