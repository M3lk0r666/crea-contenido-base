<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Page> */
class PageFactory extends Factory
{
    protected $model = Page::class;

    public function definition(): array
    {
        $titulo = Str::title(fake()->unique()->words(3, true));

        return [
            'section_id' => Section::factory(),
            'category_id' => null,
            'title' => $titulo,
            'slug' => Str::slug($titulo),
            'summary' => fake()->sentence(),
            'portal_path' => 'Administración de telefonía > Usuarios y salas',
            'tags' => 'alta, usuario, nuevo',
            'body_md' => "## Antes de empezar\n- Dato que se necesita.\n\n## Pasos\n1. Primer paso.\n2. Segundo paso.\n",
            'status' => PageStatus::Publicada,
        ];
    }

    public function borrador(): static
    {
        return $this->state(fn () => ['status' => PageStatus::Borrador]);
    }
}
