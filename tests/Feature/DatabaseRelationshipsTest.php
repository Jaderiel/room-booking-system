<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

test('a room can have many bookings', function () {
    $room = Room::factory()->create();
    Booking::factory(3)->create(['room_id' => $room->id]);

    expect($room->bookings)->toHaveCount(3);
});

test('a booking belongs to a room', function () {
    $booking = Booking::factory()->create();

    expect($booking->room)->toBeInstanceOf(Room::class);
});

test('a booking belongs to a user', function () {
    $booking = Booking::factory()->create();

    expect($booking->user)->toBeInstanceOf(User::class);
});

test('a user can have many bookings', function () {
    $user = User::factory()->create();
    Booking::factory(2)->create(['user_id' => $user->id]);

    expect($user->bookings)->toHaveCount(2);
});