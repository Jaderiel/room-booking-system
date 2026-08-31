<?php

use App\Models\Room;
use App\Models\User;

function admin(): User
{
    return User::factory()->create(['role' => 'administrator']);
}

function staff(): User
{
    return User::factory()->create(['role' => 'staff']);
}

test('authenticated user can view room list', function () {
    $this->actingAs(staff())
        ->get('/rooms')
        ->assertOk();
});

test('admin can create a room', function () {
    $response = $this->actingAs(admin())->post('/rooms', [
        'name' => 'Conference Room X',
        'room_number' => '999',
        'building' => 'Main Building',
        'floor' => '1st Floor',
        'capacity' => 10,
        'status' => 'available',
        'features' => ['Projector'],
    ]);

    $response->assertRedirect('/rooms');
    $this->assertDatabaseHas('rooms', ['room_number' => '999']);
});

test('admin can update a room', function () {
    $room = Room::factory()->create();

    $response = $this->actingAs(admin())->put("/rooms/{$room->id}", [
        'name' => 'Updated Room Name',
        'room_number' => $room->room_number,
        'building' => $room->building,
        'floor' => $room->floor,
        'capacity' => $room->capacity,
        'status' => 'available',
    ]);

    $response->assertRedirect('/rooms');
    $this->assertDatabaseHas('rooms', ['id' => $room->id, 'name' => 'Updated Room Name']);
});

test('admin can deactivate a room', function () {
    $room = Room::factory()->create(['status' => 'available']);

    $this->actingAs(admin())->delete("/rooms/{$room->id}")->assertRedirect('/rooms');

    $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'unavailable']);
});

test('staff can view rooms', function () {
    $this->actingAs(staff())->get('/rooms')->assertOk();
});

test('staff cannot create a room', function () {
    $this->actingAs(staff())->post('/rooms', [
        'name' => 'X', 'room_number' => '1', 'building' => 'B', 'floor' => '1',
        'capacity' => 5, 'status' => 'available',
    ])->assertForbidden();
});

test('staff cannot update a room', function () {
    $room = Room::factory()->create();

    $this->actingAs(staff())->put("/rooms/{$room->id}", [
        'name' => 'X', 'room_number' => $room->room_number, 'building' => $room->building,
        'floor' => $room->floor, 'capacity' => $room->capacity, 'status' => 'available',
    ])->assertForbidden();
});

test('staff cannot deactivate a room', function () {
    $room = Room::factory()->create();

    $this->actingAs(staff())->delete("/rooms/{$room->id}")->assertForbidden();
});

test('room name is required', function () {
    $this->actingAs(admin())->post('/rooms', [
        'room_number' => '1', 'building' => 'B', 'floor' => '1', 'capacity' => 5, 'status' => 'available',
    ])->assertSessionHasErrors('name');
});

test('room number is required', function () {
    $this->actingAs(admin())->post('/rooms', [
        'name' => 'X', 'building' => 'B', 'floor' => '1', 'capacity' => 5, 'status' => 'available',
    ])->assertSessionHasErrors('room_number');
});

test('building is required', function () {
    $this->actingAs(admin())->post('/rooms', [
        'name' => 'X', 'room_number' => '1', 'floor' => '1', 'capacity' => 5, 'status' => 'available',
    ])->assertSessionHasErrors('building');
});

test('capacity must be positive', function () {
    $this->actingAs(admin())->post('/rooms', [
        'name' => 'X', 'room_number' => '1', 'building' => 'B', 'floor' => '1', 'capacity' => 0, 'status' => 'available',
    ])->assertSessionHasErrors('capacity');
});

test('invalid status is rejected', function () {
    $this->actingAs(admin())->post('/rooms', [
        'name' => 'X', 'room_number' => '1', 'building' => 'B', 'floor' => '1', 'capacity' => 5, 'status' => 'closed',
    ])->assertSessionHasErrors('status');
});

test('duplicate room number within the same building is rejected', function () {
    Room::factory()->create(['building' => 'Main Building', 'room_number' => '101']);

    $this->actingAs(admin())->post('/rooms', [
        'name' => 'X', 'room_number' => '101', 'building' => 'Main Building',
        'floor' => '1', 'capacity' => 5, 'status' => 'available',
    ])->assertSessionHasErrors('room_number');
});

test('same room number in a different building is allowed', function () {
    Room::factory()->create(['building' => 'Main Building', 'room_number' => '101']);

    $this->actingAs(admin())->post('/rooms', [
        'name' => 'X', 'room_number' => '101', 'building' => 'Annex',
        'floor' => '1', 'capacity' => 5, 'status' => 'available',
    ])->assertSessionDoesntHaveErrors('room_number');
});

test('room search returns matching rooms', function () {
    Room::factory()->create(['name' => 'Findable Room']);
    Room::factory()->create(['name' => 'Different Room']);

    $response = $this->actingAs(staff())->get('/rooms?search=Findable');

    $response->assertInertia(fn ($page) => $page
        ->component('Rooms/Index')
        ->has('rooms', 1)
    );
});

test('status filter returns only matching rooms', function () {
    Room::factory()->create(['status' => 'available']);
    Room::factory()->create(['status' => 'maintenance']);

    $response = $this->actingAs(staff())->get('/rooms?status=maintenance');

    $response->assertInertia(fn ($page) => $page
        ->component('Rooms/Index')
        ->has('rooms', 1)
    );
});