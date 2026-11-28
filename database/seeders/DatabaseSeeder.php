<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            SettingsSeeder::class,
            PageTemplatesSeeder::class,
            UsersSeeder::class,
            ClientsSeeder::class,
            ProjectsSeeder::class,
        ]);
    }
}
