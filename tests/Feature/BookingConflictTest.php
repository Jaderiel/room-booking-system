<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

function bookingUser(): User
{
    return User::factory()->create(['role' => 'staff']);
}

function makeConfirmedBooking(Room $room, string $date, string $start, string $end, string $status = 'confirmed'): Booking
{
    return Booking::factory()->create([
        'room_id' => $room->id,
        'booking_date' => $date,
        'start_time' => $start,
        'end_time' => $end,
        'status' => $status,
    ]);
}

test('exact overlap is rejected', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '10:00', 'end_time' => '12:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionHasErrors('start_time');
});

test('new booking starting during existing is rejected', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '11:00', 'end_time' => '13:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionHasErrors('start_time');
});

test('new booking ending during existing is rejected', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '09:00', 'end_time' => '11:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionHasErrors('start_time');
});

test('new booking fully containing existing is rejected', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '09:00', 'end_time' => '13:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionHasErrors('start_time');
});

test('adjacent booking before existing is allowed', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '08:00', 'end_time' => '10:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionDoesntHaveErrors('start_time');
});

test('adjacent booking after existing is allowed', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '12:00', 'end_time' => '14:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionDoesntHaveErrors('start_time');
});

test('same time in a different room is allowed', function () {
    $roomA = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    $roomB = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($roomA, '2026-09-01', '10:00', '12:00');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $roomB->id, 'booking_date' => '2026-09-01',
        'start_time' => '10:00', 'end_time' => '12:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionDoesntHaveErrors('start_time');
});

test('cancelled booking does not block the same slot', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00', 'cancelled');

    $this->actingAs(bookingUser())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '10:00', 'end_time' => '12:00',
        'title' => 'X', 'attendees' => 5,
    ])->assertSessionDoesntHaveErrors('start_time');
});

test('editing a booking excludes itself from its own conflict check', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    $booking = makeConfirmedBooking($room, '2026-09-01', '10:00', '12:00');

    $this->actingAs($booking->user)->put("/bookings/{$booking->id}", [
        'room_id' => $room->id, 'booking_date' => '2026-09-01',
        'start_time' => '10:00', 'end_time' => '12:00', // same time, unchanged
        'title' => 'Updated title', 'attendees' => 5,
    ])->assertSessionDoesntHaveErrors('start_time');
});