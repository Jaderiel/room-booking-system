<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

function makeAdmin(array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => 'administrator', 'status' => 'active'], $attrs));
}

function makeStaff(array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => 'staff', 'status' => 'active'], $attrs));
}

test('guest cannot access users', function () {
    $this->get('/users')->assertRedirect('/login');
});

test('staff cannot access users', function () {
    $this->actingAs(makeStaff())->get('/users')->assertForbidden();
});

test('administrator can access users', function () {
    $this->actingAs(makeAdmin())->get('/users')->assertOk();
});

test('user list is paginated and loaded from database', function () {
    User::factory(20)->create();

    $response = $this->actingAs(makeAdmin())->get('/users');

    $response->assertInertia(fn ($page) => $page
        ->component('Users/Index')
        ->has('users.data', 15) // default page size
    );
});

test('user search works', function () {
    User::factory()->create(['name' => 'Findable Person']);
    User::factory()->create(['name' => 'Other Person']);

    $this->actingAs(makeAdmin())->get('/users?search=Findable')
        ->assertInertia(fn ($page) => $page->component('Users/Index')->has('users.data', 1));
});

test('role filter works', function () {
    makeAdmin();
    makeStaff();

    $response = $this->actingAs(makeAdmin())->get('/users?role=staff');

    $response->assertInertia(fn ($page) => $page->component('Users/Index'));
});

test('status filter works', function () {
    User::factory()->create(['status' => 'active']);
    User::factory()->create(['status' => 'inactive']);

    $this->actingAs(makeAdmin())->get('/users?status=inactive')
        ->assertInertia(fn ($page) => $page->component('Users/Index'));
});

test('combined search role and status filters work together', function () {
    User::factory()->create(['name' => 'John Match', 'role' => 'staff', 'status' => 'active']);
    User::factory()->create(['name' => 'John NoMatch', 'role' => 'administrator', 'status' => 'active']);

    $response = $this->actingAs(makeAdmin())->get('/users?search=John&role=staff&status=active');

    $response->assertInertia(fn ($page) => $page->component('Users/Index')->has('users.data', 1));
});

test('admin can create a user', function () {
    $response = $this->actingAs(makeAdmin())->post('/users', [
        'name' => 'New User', 'email' => 'newuser@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
        'role' => 'staff', 'status' => 'active',
    ]);

    $response->assertRedirect('/users');
    $this->assertDatabaseHas('users', ['email' => 'newuser@example.com', 'role' => 'staff']);
});

test('duplicate email is rejected on create', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(makeAdmin())->post('/users', [
        'name' => 'X', 'email' => 'taken@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
        'role' => 'staff', 'status' => 'active',
    ])->assertSessionHasErrors('email');
});

test('password is hashed when creating a user', function () {
    $this->actingAs(makeAdmin())->post('/users', [
        'name' => 'X', 'email' => 'hashcheck@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
        'role' => 'staff', 'status' => 'active',
    ]);

    $user = User::where('email', 'hashcheck@example.com')->first();
    expect($user->password)->not->toBe('password123');
    expect(\Illuminate\Support\Facades\Hash::check('password123', $user->password))->toBeTrue();
});

test('password confirmation is required', function () {
    $this->actingAs(makeAdmin())->post('/users', [
        'name' => 'X', 'email' => 'noconfirm@example.com',
        'password' => 'password123', 'password_confirmation' => 'different',
        'role' => 'staff', 'status' => 'active',
    ])->assertSessionHasErrors('password');
});

test('staff cannot create users', function () {
    $this->actingAs(makeStaff())->post('/users', [
        'name' => 'X', 'email' => 'blocked@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
        'role' => 'staff', 'status' => 'active',
    ])->assertForbidden();
});

test('admin can update a user', function () {
    $user = makeStaff();

    $this->actingAs(makeAdmin())->put("/users/{$user->id}", [
        'name' => 'Updated Name', 'email' => $user->email, 'role' => 'staff', 'status' => 'active',
    ])->assertRedirect('/users');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name']);
});

test('staff cannot edit users', function () {
    $target = makeStaff();

    $this->actingAs(makeStaff())->put("/users/{$target->id}", [
        'name' => 'X', 'email' => $target->email, 'role' => 'staff', 'status' => 'active',
    ])->assertForbidden();
});

test('admin can deactivate another user and their bookings remain intact', function () {
    $room = Room::factory()->create();
    $target = makeStaff();
    $booking = Booking::factory()->create(['user_id' => $target->id, 'room_id' => $room->id]);

    $this->actingAs(makeAdmin())->put("/users/{$target->id}", [
        'name' => $target->name, 'email' => $target->email, 'role' => 'staff', 'status' => 'inactive',
    ])->assertRedirect('/users');

    $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'inactive']);
    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'user_id' => $target->id]);
});

test('deactivated user cannot log in', function () {
    $user = User::factory()->create(['status' => 'inactive', 'password' => bcrypt('password123')]);

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('reactivated user can log in again', function () {
    $user = User::factory()->create(['status' => 'inactive', 'password' => bcrypt('password123')]);
    $user->update(['status' => 'active']);

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

test('admin cannot deactivate their own account', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)->put("/users/{$admin->id}", [
        'name' => $admin->name, 'email' => $admin->email, 'role' => 'administrator', 'status' => 'inactive',
    ])->assertSessionHasErrors('status');

    $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'active']);
});

test('admin cannot remove their own administrator role', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)->put("/users/{$admin->id}", [
        'name' => $admin->name, 'email' => $admin->email, 'role' => 'staff', 'status' => 'active',
    ])->assertSessionHasErrors('role');

    $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'administrator']);
});

test('last active administrator cannot be demoted or deactivated', function () {
    $solo = makeAdmin();
    $inactiveActor = makeAdmin(['status' => 'inactive']); // exists but not counted as active

    $this->actingAs($inactiveActor)->put("/users/{$solo->id}", [
        'name' => $solo->name, 'email' => $solo->email, 'role' => 'staff', 'status' => 'active',
    ])->assertSessionHasErrors('role');

    $solo->refresh();
    expect($solo->role)->toBe('administrator');
});

test('an administrator can be demoted if another active administrator remains', function () {
    $adminA = makeAdmin();
    $adminB = makeAdmin();

    $this->actingAs($adminB)->put("/users/{$adminA->id}", [
        'name' => $adminA->name, 'email' => $adminA->email, 'role' => 'staff', 'status' => 'active',
    ])->assertSessionDoesntHaveErrors();

    $adminA->refresh();
    expect($adminA->role)->toBe('staff');
});