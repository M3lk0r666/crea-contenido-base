<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Lo que toda instalación necesita. Se puede volver a sembrar: crea lo
        // que falte y respeta lo que ya existe (roles personalizados incluidos).
        $this->call([
            RolesSeeder::class,
            SettingsSeeder::class,
            PageTemplatesSeeder::class,
        ]);

        /*
         * Datos de prueba (usuarios con contraseña «password», clientes y
         * proyectos de ejemplo): solo en desarrollo y en las pruebas. En una
         * instalación real no se siembra ninguna cuenta: la primera es la
         * Super Admin, creada con «php artisan user:super-admin» (fase 6.7.1.1).
         */
        if (app()->environment(['local', 'testing'])) {
            $this->call([
                UsersSeeder::class,
                ClientsSeeder::class,
                ProjectsSeeder::class,
            ]);
        }
    }
}
