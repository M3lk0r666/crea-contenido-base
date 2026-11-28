<?php

namespace App\Console\Commands;

use App\Services\Import\Word\ConvertidorDeWord;
use App\Services\Import\Word\ValidadorDeWord;
use Illuminate\Console\Command;
use Throwable;

/**
 * Convierte un .docx en la carpeta que sabe importar contenido:importar.
 *
 * Se detiene si el documento no pasa la validación, porque convertir un
 * documento con errores produce una carpeta incompleta y el fallo se nota
 * mucho después, ya con el proyecto creado.
 */
class ConvertirWord extends Command
{
    protected $signature = 'contenido:convertir-word
        {archivo : Ruta del .docx}
        {carpeta : Carpeta donde dejar el resultado}
        {--forzar : Convierte aunque la validación encuentre errores}';

    protected $description = 'Convierte un documento de Word en una carpeta lista para contenido:importar.';

    public function handle(ValidadorDeWord $validador, ConvertidorDeWord $convertidor): int
    {
        $archivo = (string) $this->argument('archivo');

        try {
            $revision = $validador->revisar($archivo);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $revision->sirve() && ! $this->option('forzar')) {
            $this->newLine();
            $this->line('  <fg=red;options=bold>El documento todavía tiene errores.</>');

            foreach ($revision->errores() as $error) {
                $this->line('  <fg=red>ERROR</>  '.$error->mensaje);

                if ($error->donde !== null) {
                    $this->line('         <fg=gray>'.$error->donde.'</>');
                }
            }

            $this->newLine();
            $this->line('  Córrelo con <options=bold>contenido:validar-word</> para verlos en detalle, '
                .'o repite con <options=bold>--forzar</> si quieres convertirlo así.');
            $this->newLine();

            return self::FAILURE;
        }

        try {
            $r = $convertidor->convertir($archivo, (string) $this->argument('carpeta'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('  <options=bold>'.$r['titulo'].'</>');
        $this->line('  <fg=green>'.$r['secciones'].' secciones · '.$r['paginas'].' páginas · '
            .$r['imagenes'].' capturas</> <fg=gray>('.$r['descartadas'].' descartadas por repetirse '
            .'en cada página: el membrete)</>');
        $this->line('  <fg=gray>'.$r['carpeta'].'</>');

        foreach ($r['avisos'] as $aviso) {
            $this->line('  <fg=yellow>AVISO</>  '.$aviso);
        }

        $this->newLine();
        $this->line('  Revisa la carpeta y, cuando esté bien, impórtala:');
        $this->line('  <options=bold>php artisan contenido:importar "'.$r['carpeta'].'" --cliente=IDENTIFICADOR</>');
        $this->newLine();

        return self::SUCCESS;
    }
}
