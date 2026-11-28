<?php

namespace Database\Factories;

use App\Enums\SectionStatus;
use App\Models\Project;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Section> */
class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        $nombre = fake()->unique()->words(2, true);

        return [
            'project_id' => Project::factory(),
            'name' => Str::title($nombre),
            'slug' => Str::slug($nombre),
            'description' => fake()->sentence(),
            'status' => SectionStatus::Activa,
        ];
    }

    public function enPreparacion(): static
    {
        return $this->state(fn () => ['status' => SectionStatus::EnPreparacion]);
    }
}
