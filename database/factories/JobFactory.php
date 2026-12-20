<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class JobFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->jobTitle(),
            'company_name' => fake()->company(),
            'location' => fake()->city(),
            'description' => fake()->paragraph(),
            'employment_type' => fake()->randomElement([
                'full-time',
                'part-time',
                'contract',
                'internship',
            ]),
            'salary_min' => 500000,
            'salary_max' => 1000000,
            'status' => 'draft',
            'user_id' => User::factory(),
        ];
    }
}