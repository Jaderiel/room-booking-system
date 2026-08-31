<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

test('guest cannot access calendar', function () {
    $this->get('/calendar')->assertRedirect('/login');
});

test('authenticated user can access calendar', function () {
    $this->actingAs(User::factory()->create())->get('/calendar')->assertOk();
});

test('confirmed bookings appear in calendar events', function () {
    $room = Room::factory()->create();
    $booking = Booking::factory()->create([
        'room_id' => $room->id, 'status' => 'confirmed',
        'booking_date' => now()->format('Y-m-d'),
    ]);

    $response = $this->actingAs(User::factory()->create())->getJson(
        '/calendar/events?start=' . now()->startOfMonth()->format('Y-m-d') . '&end=' . now()->endOfMonth()->format('Y-m-d')
    );

    $response->assertOk();
    $response->assertJsonFragment(['id' => $booking->id]);
});

test('cancelled bookings are excluded from default calendar events', function () {
    $room = Room::factory()->create();
    $booking = Booking::factory()->create([
        'room_id' => $room->id, 'status' => 'cancelled',
        'booking_date' => now()->format('Y-m-d'),
    ]);

    $response = $this->actingAs(User::factory()->create())->getJson(
        '/calendar/events?start=' . now()->startOfMonth()->format('Y-m-d') . '&end=' . now()->endOfMonth()->format('Y-m-d')
    );

    $response->assertJsonMissing(['id' => $booking->id]);
});

test('explicit cancelled status filter returns cancelled bookings', function () {
    $room = Room::factory()->create();
    $booking = Booking::factory()->create([
        'room_id' => $room->id, 'status' => 'cancelled',
        'booking_date' => now()->format('Y-m-d'),
    ]);

    $response = $this->actingAs(User::factory()->create())->getJson(
        '/calendar/events?start=' . now()->startOfMonth()->format('Y-m-d')
        . '&end=' . now()->endOfMonth()->format('Y-m-d') . '&status=cancelled'
    );

    $response->assertJsonFragment(['id' => $booking->id]);
});

test('room filter returns only bookings for that room', function () {
    $roomA = Room::factory()->create();
    $roomB = Room::factory()->create();
    $bookingA = Booking::factory()->create(['room_id' => $roomA->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    $bookingB = Booking::factory()->create(['room_id' => $roomB->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(User::factory()->create())->getJson(
        '/calendar/events?start=' . now()->startOfMonth()->format('Y-m-d')
        . '&end=' . now()->endOfMonth()->format('Y-m-d') . '&room=' . $roomA->id
    );

    $response->assertJsonFragment(['id' => $bookingA->id]);
    $response->assertJsonMissing(['id' => $bookingB->id]);
});

test('room and status filters work together', function () {
    $room = Room::factory()->create();
    $confirmed = Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => now()->format('Y-m-d')]);
    $completed = Booking::factory()->create(['room_id' => $room->id, 'status' => 'completed', 'booking_date' => now()->format('Y-m-d')]);

    $response = $this->actingAs(User::factory()->create())->getJson(
        '/calendar/events?start=' . now()->startOfMonth()->format('Y-m-d')
        . '&end=' . now()->endOfMonth()->format('Y-m-d') . '&room=' . $room->id . '&status=confirmed'
    );

    $response->assertJsonFragment(['id' => $confirmed->id]);
    $response->assertJsonMissing(['id' => $completed->id]);
});

test('calendar events only return bookings within the requested date range', function () {
    $room = Room::factory()->create();
    $inRange = Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => '2026-09-10']);
    $outOfRange = Booking::factory()->create(['room_id' => $room->id, 'status' => 'confirmed', 'booking_date' => '2026-10-15']);

    $response = $this->actingAs(User::factory()->create())->getJson(
        '/calendar/events?start=2026-09-01&end=2026-09-30'
    );

    $response->assertJsonFragment(['id' => $inRange->id]);
    $response->assertJsonMissing(['id' => $outOfRange->id]);
});