<?php

use App\Services\Estilo\CatalogoDeEstilos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reparte los temas que ya existen entre los estilos con los que se usaban.
 *
 * Hasta ahora un proyecto elegía tema y estilo por separado. Al fundirlos, la
 * apariencia pasa a mandar sobre las dos cosas, así que cada proyecto tiene
 * que acabar apuntando a una apariencia que traiga **exactamente** el estilo y
 * los colores que ya tenía. Si un mismo tema se usaba con dos estilos
 * distintos, se parte en dos.
 *
 * El criterio que gobierna todo esto: **ningún documento puede cambiar de
 * aspecto.** Por eso se usan consultas y no modelos —un modelo cambia con el
 * código y esta migración tiene que seguir siendo válida dentro de un año— y
 * por eso la herencia se conserva: si un proyecto se veía como su cliente,
 * sigue heredando en vez de quedarse con una copia congelada.
 */
return new class extends Migration
{
    private string $predeterminado;

    /** El tema que aplica cuando nadie elige: hace de base de la herencia. */
    private ?object $porOmision = null;

    public function up(): void
    {
        $this->predeterminado = CatalogoDeEstilos::PREDETERMINADO;
        $this->porOmision = DB::table('themes')->where('is_default', true)->first();

        foreach (DB::table('clients')->get() as $cliente) {
            $this->repartirCliente($cliente);
        }

        foreach (DB::table('projects')->get() as $proyecto) {
            $this->repartirProyecto($proyecto);
        }

        // Las que nadie usaba se quedan con el estilo predeterminado: son
        // paletas sueltas y ese es el estilo con el que se inventaron.
        DB::table('themes')->whereNull('design')->update(['design' => $this->predeterminado]);
    }

    public function down(): void
    {
        // No se deshace: las copias que se crearon aquí pueden tener ya
        // proyectos apuntando, y borrarlas dejaría documentos sin apariencia.
        // Revertir el concepto es deshacer la migración anterior.
    }

    private function repartirCliente(object $cliente): void
    {
        $tema = $this->temaDe($cliente->theme_id) ?? $this->porOmision;

        if (! $tema) {
            return;
        }

        $apariencia = $this->aparienciaPara($tema, $cliente->design ?: $this->predeterminado);

        // Si acaba en la apariencia predeterminada, se queda sin elegir: así
        // sigue siendo el cliente que «usa la del sistema», que es un estado
        // real y no lo mismo que haber elegido esa a mano.
        $destino = $apariencia === $this->porOmision?->id ? null : $apariencia;

        if ($destino !== $cliente->theme_id) {
            DB::table('clients')->where('id', $cliente->id)->update(['theme_id' => $destino]);
        }
    }

    private function repartirProyecto(object $proyecto): void
    {
        $cliente = $proyecto->client_id
            ? DB::table('clients')->where('id', $proyecto->client_id)->first()
            : null;

        /*
         * La misma escalera que usa el sistema para armar: lo del proyecto,
         * si no lo del cliente, si no el predeterminado. Los tres eslabones
         * van explícitos; dar por hecho que «sin tema» ya significa «el
         * predeterminado» se saltaría el del cliente.
         */
        $tema = $this->temaDe($proyecto->theme_id)
            ?? $this->temaDe($cliente?->theme_id)
            ?? $this->porOmision;

        if (! $tema) {
            return;
        }

        $diseno = $proyecto->design ?: ($cliente?->design ?: $this->predeterminado);
        $apariencia = $this->aparienciaPara($tema, $diseno);

        /*
         * Si hereda bien, se deja heredando. Congelarle una copia propia
         * rompería lo que el sistema promete: cambiarle la apariencia al
         * cliente cambia la de todos sus documentos.
         */
        $heredaria = $cliente?->theme_id ?? $this->porOmision?->id;
        $destino = $apariencia === $heredaria ? null : $apariencia;

        if ($destino !== $proyecto->theme_id) {
            DB::table('projects')->where('id', $proyecto->id)->update(['theme_id' => $destino]);
        }
    }

    /** El tema de esa llave, o null si no hay llave: el eslabón siguiente decide. */
    private function temaDe(?int $id): ?object
    {
        return $id === null ? null : (DB::table('themes')->where('id', $id)->first() ?: null);
    }

    /**
     * Una apariencia con los colores de ese tema y ese estilo.
     *
     * Primero intenta que la propia fila sirva —lo normal, porque la mayoría
     * de los temas se usaban con un solo estilo—; si ya está comprometida con
     * otro estilo, busca una copia hecha antes y, si no hay, la crea.
     */
    private function aparienciaPara(object $tema, string $diseno): int
    {
        if ($tema->design === null) {
            DB::table('themes')->where('id', $tema->id)->update(['design' => $diseno]);
            $tema->design = $diseno;

            return $tema->id;
        }

        if ($tema->design === $diseno) {
            return $tema->id;
        }

        $gemela = $this->gemela($tema, $diseno);

        return $gemela ?: $this->duplicar($tema, $diseno);
    }

    /** ¿Ya se hizo esta misma copia para otro proyecto? */
    private function gemela(object $tema, string $diseno): ?int
    {
        $consulta = DB::table('themes')
            ->where('design', $diseno)
            ->where('is_base', false);

        foreach (['primary_color', 'secondary_color', 'accent_color', 'font_stack'] as $campo) {
            $tema->$campo === null
                ? $consulta->whereNull($campo)
                : $consulta->where($campo, $tema->$campo);
        }

        return $consulta->value('id');
    }

    private function duplicar(object $tema, string $diseno): int
    {
        $nombre = $tema->name.' · '.$this->nombreDelEstilo($diseno);

        return DB::table('themes')->insertGetId([
            'name' => $nombre,
            'slug' => $this->slugLibre($nombre),
            'design' => $diseno,
            'primary_color' => $tema->primary_color,
            'secondary_color' => $tema->secondary_color,
            'accent_color' => $tema->accent_color,
            'colors' => $tema->colors,
            'font_stack' => $tema->font_stack,
            // La copia nunca es la predeterminada ni una base: es de alguien.
            'is_default' => false,
            'is_base' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function nombreDelEstilo(string $diseno): string
    {
        $catalogo = app(CatalogoDeEstilos::class);

        return $catalogo->existe($diseno) ? $catalogo->resolver($diseno)->nombre : $diseno;
    }

    private function slugLibre(string $nombre): string
    {
        $base = Str::slug($nombre);
        $slug = $base;
        $n = 2;

        while (DB::table('themes')->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
};
