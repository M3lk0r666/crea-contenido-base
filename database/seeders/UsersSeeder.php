<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Usuarios de prueba. Contraseña: password. Solo en local y testing
     * (DatabaseSeeder); nunca en una instalación real.
     */
    public const USUARIOS = [
        ['Administrador', 'admin@local.test', 'admin'],
        ['Creador de Contenido', 'creador@local.test', 'creador'],
        ['Segundo Creador', 'creador2@local.test', 'creador'],
    ];

    public function run(): void
    {
        foreach (self::USUARIOS as [$nombre, $correo, $rol]) {
            $usuario = User::firstOrCreate(
                ['email' => $correo],
                [
                    'name' => $nombre,
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            // Una cuenta que ya existía se deja como está: ni su contraseña ni
            // su rol cambian al volver a sembrar (fase 6.7.1.1).
            if ($usuario->wasRecentlyCreated) {
                $usuario->syncRoles([$rol]);
                $this->command?->info("Usuario {$correo} ({$rol}) creado.");
            } else {
                $this->command?->info("Usuario {$correo} ya existía: sin cambios.");
            }
        }

        $this->command?->warn('Contraseña de todos los usuarios de prueba: password');
    }
}
