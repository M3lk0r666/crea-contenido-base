<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Media> */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    public function definition(): array
    {
        $nombre = fake()->unique()->slug(2);

        return [
            'project_id' => Project::factory(),
            'path' => "imagenes/{$nombre}.png",
            'kind' => Media::IMAGEN,
            'disk_path' => "proyectos/1/{$nombre}.png",
            'original_name' => "{$nombre}.png",
            'mime' => 'image/png',
            'size' => 120_000,
            'width' => 1200,
            'height' => 800,
        ];
    }
}
