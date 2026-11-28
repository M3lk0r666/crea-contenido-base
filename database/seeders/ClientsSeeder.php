<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientsSeeder extends Seeder
{
    public const CLIENTES = [
        [
            'name' => 'Universidad Autónoma de la Ciudad de México',
            'slug' => 'uacm',
            'contact_name' => 'Jefatura de Redes y Telecomunicaciones',
            'contact_email' => 'redes@uacm.edu.mx',
            'contact_phone' => '55 1107 0280',
            'notes' => "Cliente con varias sedes (sitios).\nTelefonía en Zoom Phone, con migración a PBX Grandstream.",
        ],
        [
            'name' => 'Demo S.A. de C.V.',
            'slug' => 'demo',
            'contact_name' => 'Área de Sistemas',
            'contact_email' => 'sistemas@demo.test',
            'contact_phone' => '55 0000 0000',
            'notes' => 'Cliente de ejemplo para pruebas del sistema.',
        ],
    ];

    public function run(): void
    {
        foreach (self::CLIENTES as $datos) {
            Client::updateOrCreate(['slug' => $datos['slug']], $datos);
            $this->command?->info("Cliente {$datos['name']} listo.");
        }
    }
}
