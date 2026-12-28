<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\MicroJob;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

class MicroJobFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $title = fake()->sentence(5),
            'slug' => Str::slug($title),
            'instructions' => fake()->paragraphs(2, true),
            'currency_code' => 'USD',
            'reward_minor' => fake()->numberBetween(10, 500),
            'slots_total' => fake()->numberBetween(5, 100),
            'status' => 'draft',
            'expires_at' => now()->addDays(14),
        ];
    }
}
