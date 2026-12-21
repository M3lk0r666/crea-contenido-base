<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\User;
use App\Services\Import\ImportadorDeCarpeta;
use Illuminate\Console\Command;
use Throwable;

class ImportarCarpeta extends Command
{
    protected $signature = 'contenido:importar
        {carpeta : Ruta de la carpeta del generador anterior (la que tiene guia.txt)}
        {--cliente= : Identificador del cliente al que pertenece (por ejemplo uacm)}
        {--usuario= : Correo de quien queda como autor}
        {--creadores= : Correos separados por coma de quienes podrán trabajar el proyecto}
        {--proyecto= : Identificador del proyecto a actualizar, si ya existe}';

    protected $description = 'Importa una carpeta del generador anterior: secciones, páginas, capturas y PDFs.';

    public function handle(ImportadorDeCarpeta $importador): int
    {
        $carpeta = $this->argument('carpeta');

        if (! is_dir($carpeta)) {
            $this->error("No existe la carpeta {$carpeta}");

            return self::FAILURE;
        }

        $cliente = $this->resolverCliente();

        if (! $cliente) {
            return self::FAILURE;
        }

        $usuario = $this->option('usuario')
            ? User::firstWhere('email', \App\Support\CorreoDeUsuario::normalizar($this->option('usuario'))) // T-62
            : User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();

        $creadores = $this->resolverCreadores();

        if ($creadores === false) {
            return self::FAILURE;
        }

        $this->info("Importando «{$carpeta}» para {$cliente->name}…");

        try {
            $resultado = $importador->importar(
                $carpeta,
                $cliente,
                $usuario?->id,
                $creadores,
                $this->option('proyecto') ?: null,
            );
        } catch (Throwable $e) {
            $this->error('No se pudo importar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Listo: '.$resultado['proyecto']->name);
        $this->table(
            ['Secciones', 'Categorías', 'Páginas', 'Archivos', 'Creadores'],
            [[
                $resultado['secciones'],
                $resultado['categorias'],
                $resultado['paginas'],
                $resultado['medios'],
                $resultado['creadores'],
            ]]
        );

        if ($resultado['avisos'] !== []) {
            $this->newLine();
            $this->warn('Avisos ('.count($resultado['avisos']).'):');

            foreach ($resultado['avisos'] as $aviso) {
                $this->line('  - '.$aviso);
            }
        }

        $this->newLine();
        $this->line('Ábrelo en: /admin/proyectos/'.$resultado['proyecto']->id.'/contenido');

        return self::SUCCESS;
    }

    /**
     * Usuarios que podrán trabajar el proyecto.
     *
     * @return array<int, int>|false  false si alguno de los correos no existe
     */
    private function resolverCreadores(): array|false
    {
        $correos = collect(explode(',', (string) $this->option('creadores')))
            ->map(fn (string $c) => (string) \App\Support\CorreoDeUsuario::normalizar($c)) // T-62: trim y minúsculas
            ->filter()
            ->values();

        if ($correos->isEmpty()) {
            return [];
        }

        $usuarios = User::whereIn('email', $correos)->get();
        $faltantes = $correos->diff($usuarios->pluck('email'));

        if ($faltantes->isNotEmpty()) {
            $this->error('No existen estos usuarios: '.$faltantes->implode(', '));

            return false;
        }

        return $usuarios->pluck('id')->all();
    }

    private function resolverCliente(): ?Client
    {
        $slug = $this->option('cliente');

        if ($slug) {
            $cliente = Client::firstWhere('slug', $slug);

            if (! $cliente) {
                $this->error("No hay ningún cliente con el identificador «{$slug}».");
                $this->line('Clientes: '.Client::pluck('slug')->implode(', '));
            }

            return $cliente;
        }

        $clientes = Client::orderBy('name')->pluck('name', 'slug');

        if ($clientes->isEmpty()) {
            $this->error('No hay clientes. Crea uno primero en /admin/clientes.');

            return null;
        }

        $elegido = $this->choice('¿A qué cliente pertenece?', $clientes->values()->all());

        return Client::firstWhere('name', $elegido);
    }
}
