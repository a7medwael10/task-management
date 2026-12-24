<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => null,
            'name' => rtrim(fake()->sentence(4), '.'),
            'priority' => 1,
        ];
    }
}
