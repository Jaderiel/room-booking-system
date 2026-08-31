<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        $roomNames = [
            'Conference Room A', 'Conference Room B', 'Training Room',
            'Meeting Room 1', 'Meeting Room 2', 'Boardroom', 'Seminar Hall',
        ];

        $featureOptions = ['Projector', 'TV', 'Whiteboard', 'Air Conditioning', 'Computer', 'Sound System'];

        return [
            'name' => $this->faker->unique()->randomElement($roomNames),
            'room_number' => (string) $this->faker->unique()->numberBetween(100, 499),
            'building' => $this->faker->randomElement(['Main Building', 'Annex', 'North Wing']),
            'floor' => $this->faker->randomElement(['1st Floor', '2nd Floor', '3rd Floor']),
            'capacity' => $this->faker->randomElement([6, 8, 10, 15, 20, 30]),
            'description' => $this->faker->sentence(),
            'status' => 'available',
            'features' => $this->faker->randomElements($featureOptions, $this->faker->numberBetween(1, 4)),
        ];
    }
}