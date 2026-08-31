<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

function admin2(): User { return User::factory()->create(['role' => 'administrator']); }
function staff2(): User { return User::factory()->create(['role' => 'staff']); }

test('guest cannot create bookings', function () {
    $this->post('/bookings', [])->assertRedirect('/login');
});

test('guest cannot view bookings', function () {
    $this->get('/bookings/mine')->assertRedirect('/login');
});

test('authenticated user can create a valid booking', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00',
        'title' => 'Staff Meeting', 'attendees' => 5,
    ])->assertRedirect('/bookings/mine');

    $this->assertDatabaseHas('bookings', ['title' => 'Staff Meeting', 'status' => 'confirmed']);
});

test('past dates are rejected', function () {
    $room = Room::factory()->create(['status' => 'available']);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->subDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'title' => 'X', 'attendees' => 1,
    ])->assertSessionHasErrors('booking_date');
});

test('today is allowed', function () {
    $room = Room::factory()->create(['status' => 'available']);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'title' => 'X', 'attendees' => 1,
    ])->assertSessionDoesntHaveErrors('booking_date');
});

test('end time must be after start time', function () {
    $room = Room::factory()->create(['status' => 'available']);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '11:00', 'end_time' => '10:00', 'title' => 'X', 'attendees' => 1,
    ])->assertSessionHasErrors('end_time');
});

test('equal start and end times are rejected', function () {
    $room = Room::factory()->create(['status' => 'available']);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '10:00', 'title' => 'X', 'attendees' => 1,
    ])->assertSessionHasErrors('end_time');
});

test('attendees equal to capacity are allowed', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'title' => 'X', 'attendees' => 20,
    ])->assertSessionDoesntHaveErrors('attendees');
});

test('attendees above capacity are rejected', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'title' => 'X', 'attendees' => 21,
    ])->assertSessionHasErrors('attendees');
});

test('unavailable room cannot be booked', function () {
    $room = Room::factory()->create(['status' => 'unavailable']);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'title' => 'X', 'attendees' => 1,
    ])->assertSessionHasErrors('room_id');
});

test('maintenance room cannot be booked', function () {
    $room = Room::factory()->create(['status' => 'maintenance']);

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'title' => 'X', 'attendees' => 1,
    ])->assertSessionHasErrors('room_id');
});

test('user can update their own booking', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    $user = staff2();
    $booking = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $user->id]);

    $this->actingAs($user)->put("/bookings/{$booking->id}", [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '09:00', 'end_time' => '10:00', 'title' => 'Updated', 'attendees' => 2,
    ])->assertRedirect('/bookings/mine');

    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'title' => 'Updated']);
});

test('user cannot update another users booking', function () {
    $room = Room::factory()->create(['status' => 'available']);
    $owner = staff2();
    $intruder = staff2();
    $booking = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $owner->id]);

    $this->actingAs($intruder)->put("/bookings/{$booking->id}", [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '09:00', 'end_time' => '10:00', 'title' => 'Hijacked', 'attendees' => 2,
    ])->assertForbidden();
});

test('admin can update any booking', function () {
    $room = Room::factory()->create(['status' => 'available']);
    $owner = staff2();
    $booking = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $owner->id]);

    $this->actingAs(admin2())->put("/bookings/{$booking->id}", [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '09:00', 'end_time' => '10:00', 'title' => 'Admin edit', 'attendees' => 2,
    ])->assertRedirect('/bookings/mine');
});

test('user can cancel their own booking', function () {
    $user = staff2();
    $booking = Booking::factory()->create(['user_id' => $user->id, 'status' => 'confirmed']);

    $this->actingAs($user)->delete("/bookings/{$booking->id}")->assertRedirect();

    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
    $this->assertDatabaseCount('bookings', 1); // record preserved, not deleted
});

test('user cannot cancel another users booking', function () {
    $owner = staff2();
    $intruder = staff2();
    $booking = Booking::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($intruder)->delete("/bookings/{$booking->id}")->assertForbidden();
});

test('admin can cancel any booking', function () {
    $owner = staff2();
    $booking = Booking::factory()->create(['user_id' => $owner->id, 'status' => 'confirmed']);

    $this->actingAs(admin2())->delete("/bookings/{$booking->id}")->assertRedirect();
    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
});

test('cancelled bookings no longer block the room', function () {
    $room = Room::factory()->create(['status' => 'available', 'capacity' => 20]);
    $user = staff2();
    $booking = Booking::factory()->create([
        'room_id' => $room->id, 'user_id' => $user->id, 'status' => 'confirmed',
        'booking_date' => now()->addDay()->format('Y-m-d'), 'start_time' => '10:00', 'end_time' => '12:00',
    ]);

    $this->actingAs($user)->delete("/bookings/{$booking->id}");

    $this->actingAs(staff2())->post('/bookings', [
        'room_id' => $room->id, 'booking_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '12:00', 'title' => 'New booking', 'attendees' => 5,
    ])->assertSessionDoesntHaveErrors('start_time');
});

test('staff cannot access all bookings admin page', function () {
    $this->actingAs(staff2())->get('/bookings')->assertForbidden();
});

test('admin can access all bookings page', function () {
    $this->actingAs(admin2())->get('/bookings')->assertOk();
});

test('my bookings search works', function () {
    $user = staff2();
    Booking::factory()->create(['user_id' => $user->id, 'title' => 'Findable Meeting']);
    Booking::factory()->create(['user_id' => $user->id, 'title' => 'Other Session']);

    $this->actingAs($user)->get('/bookings/mine?search=Findable')
        ->assertInertia(fn ($page) => $page->component('Bookings/Mine')->has('bookings', 1));
});

test('my bookings status filter works', function () {
    $user = staff2();
    Booking::factory()->create(['user_id' => $user->id, 'status' => 'confirmed']);
    Booking::factory()->create(['user_id' => $user->id, 'status' => 'cancelled']);

    $this->actingAs($user)->get('/bookings/mine?status=cancelled')
        ->assertInertia(fn ($page) => $page->component('Bookings/Mine')->has('bookings', 1));
});