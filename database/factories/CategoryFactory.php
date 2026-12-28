<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $name = Str::title(fake()->unique()->words(2, true)),
            'slug' => Str::slug($name),
            'icon' => 'briefcase',
        ];
    }
}
