<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $nombre = fake()->unique()->words(2, true);

        return [
            'section_id' => Section::factory(),
            'name' => Str::title($nombre),
            'slug' => Str::slug($nombre),
        ];
    }
}
