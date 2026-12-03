<?php

namespace Database\Factories;

use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Classroom> */
class ClassroomFactory extends Factory
{
    protected $model = Classroom::class;

    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return ['name' => "Classroom {$number}", 'code' => "ROOM-{$number}", 'capacity' => 20, 'status' => 'active'];
    }
}
