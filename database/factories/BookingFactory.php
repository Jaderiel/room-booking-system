<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = $this->faker->numberBetween(8, 15); // 8 AM - 3 PM start

        return [
            'room_id' => Room::factory(),
            'user_id' => User::factory(),
            'title' => $this->faker->randomElement([
                'Staff Meeting', 'Faculty Meeting', 'Training Session', 'Planning Meeting', 'Orientation',
            ]),
            'purpose' => $this->faker->sentence(),
            'booking_date' => $this->faker->dateTimeBetween('now', '+2 weeks')->format('Y-m-d'),
            'start_time' => sprintf('%02d:00:00', $start),
            'end_time' => sprintf('%02d:00:00', $start + 1),
            'attendees' => $this->faker->numberBetween(2, 10),
            'status' => 'confirmed',
            'notes' => null,
        ];
    }
}