<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => 'administrator',
            'status' => 'active',
        ]);

        $staff = User::factory(2)->create([
            'role' => 'staff',
            'status' => 'active',
        ]);

        $rooms = Room::factory(5)->create();

        $users = $staff->push($admin);

        // Deliberately non-overlapping: distinct rooms/dates per booking.
        $bookingDefs = [
            ['date' => now()->addDay(), 'start' => '09:00:00', 'end' => '10:00:00', 'title' => 'Staff Meeting'],
            ['date' => now()->addDay(), 'start' => '10:30:00', 'end' => '11:30:00', 'title' => 'Faculty Meeting'],
            ['date' => now()->addDays(2), 'start' => '13:00:00', 'end' => '14:30:00', 'title' => 'Training Session'],
            ['date' => now()->addDays(3), 'start' => '09:00:00', 'end' => '10:00:00', 'title' => 'Planning Meeting'],
            ['date' => now()->addDays(4), 'start' => '14:00:00', 'end' => '15:00:00', 'title' => 'Orientation'],
        ];

        foreach ($bookingDefs as $i => $def) {
            Booking::factory()->create([
                'room_id' => $rooms[$i % $rooms->count()]->id,
                'user_id' => $users->random()->id,
                'title' => $def['title'],
                'booking_date' => $def['date']->format('Y-m-d'),
                'start_time' => $def['start'],
                'end_time' => $def['end'],
            ]);
        }
    }
}