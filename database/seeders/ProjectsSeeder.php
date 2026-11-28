<?php

namespace Database\Seeders;

use App\Enums\OutputMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectsSeeder extends Seeder
{
    public function run(): void
    {
        $uacm = Client::where('slug', 'uacm')->first();
        $demo = Client::where('slug', 'demo')->first();

        if (! $uacm || ! $demo) {
            $this->command?->error('Faltan los clientes. Ejecuta primero ClientsSeeder.');

            return;
        }

        $proyectos = [
            [
                'client_id' => $uacm->id,
                'slug' => 'guia-telefonia',
                'name' => 'Guía de Administración de Telefonía',
                'subtitle' => 'UACM · Sede GaDi · Implementado por Netjer Networks',
                'description' => 'Administración diaria del portal de Zoom Phone y guías de uso de los teléfonos.',
                'type' => ProjectType::Guia,
                'version' => '1.0',
                'output_filename' => 'Guia-Telefonia-UACM.html',
                'output_mode' => OutputMode::SelfContained,
                'status' => ProjectStatus::EnEdicion,
            ],
            [
                'client_id' => $uacm->id,
                'slug' => 'manual-pbx-grandstream',
                'name' => 'Manual de la PBX Grandstream',
                'subtitle' => 'UACM · Una PBX por sede',
                'description' => 'Pendiente: se llenará cuando se implemente la PBX.',
                'type' => ProjectType::Manual,
                'version' => '0.1',
                'output_filename' => 'Manual-PBX-Grandstream-UACM.html',
                'output_mode' => OutputMode::Folder,
                'status' => ProjectStatus::EnEdicion,
            ],
            [
                'client_id' => $demo->id,
                'slug' => 'manual-demo',
                'name' => 'Manual Demo',
                'subtitle' => 'Proyecto de ejemplo para probar el sistema',
                'description' => 'Sirve para probar el editor, la vista previa y la construcción.',
                'type' => ProjectType::Manual,
                'version' => '1.0',
                'output_filename' => 'Manual-Demo.html',
                'output_mode' => OutputMode::SelfContained,
                'status' => ProjectStatus::EnEdicion,
            ],
        ];

        foreach ($proyectos as $datos) {
            $proyecto = Project::updateOrCreate(
                ['client_id' => $datos['client_id'], 'slug' => $datos['slug']],
                $datos
            );
            $this->command?->info("Proyecto {$proyecto->name} listo.");
        }

        // Asignación de creadores, para probar que cada quien ve lo suyo.
        $creador = User::where('email', 'creador@local.test')->first();
        $creador2 = User::where('email', 'creador2@local.test')->first();

        // syncWithoutDetaching: volver a sembrar no debe quitar asignaciones hechas a mano.
        $creador?->projects()->syncWithoutDetaching(
            Project::where('client_id', $uacm->id)->pluck('id')
        );

        $creador2?->projects()->syncWithoutDetaching(
            Project::where('client_id', $demo->id)->pluck('id')
        );

        $this->command?->info('Creadores asignados: creador@local.test → UACM, creador2@local.test → Demo.');
    }
}
