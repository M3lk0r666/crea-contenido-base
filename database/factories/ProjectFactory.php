<?php

namespace Database\Factories;

use App\Enums\OutputMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        $nombre = 'Manual de '.fake()->unique()->word();

        return [
            'client_id' => Client::factory(),
            'name' => $nombre,
            'slug' => Str::slug($nombre),
            'type' => fake()->randomElement(ProjectType::cases()),
            'subtitle' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'version' => '1.0',
            'output_filename' => Str::slug($nombre).'.html',
            'output_mode' => OutputMode::SelfContained,
            'status' => ProjectStatus::EnEdicion,
        ];
    }
}
