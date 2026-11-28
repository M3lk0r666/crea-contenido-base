<?php

namespace Database\Factories;

use App\Enums\BuildStatus;
use App\Enums\OutputMode;
use App\Models\Build;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Build> */
class BuildFactory extends Factory
{
    protected $model = Build::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'user_id' => User::factory(),
            'status' => BuildStatus::Lista,
            'output_mode' => OutputMode::SelfContained,
            'filename' => 'documento.html',
            'disk_path' => null,
            'size' => 120_000,
            'pages_count' => 5,
            'images_count' => 3,
            'attachments_count' => 0,
            'compressed_images' => false,
            'warnings' => [],
            'duration_ms' => 450,
        ];
    }
}
