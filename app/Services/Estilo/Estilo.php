<?php

namespace App\Services\Estilo;

/**
 * Un estilo del entregable: maquetación, componentes e iconos.
 *
 * No se confunde con el tema. El tema son los colores y la tipografía del
 * cliente; el estilo es la forma del documento. Se combinan: GitManual con
 * la paleta de la UACM es una combinación válida, y no hace falta duplicar
 * nada para lograrla.
 *
 * Vive en disco, no en la base: un estilo es CSS, JavaScript y una plantilla,
 * o sea código. Así se versiona, se compara y se prueba, y un error de dedo
 * no rompe el entregable de todos los clientes.
 */
class Estilo
{
    public function __construct(
        /** Nombre de la carpeta: «netjer-corporativo». */
        public readonly string $id,
        public readonly string $nombre,
        public readonly string $descripcion,
        public readonly string $para,
        /** @var array<int, string> hojas de estilo, relativas a la carpeta */
        public readonly array $estilos,
        public readonly string $script,
        public readonly string $vista,
        public readonly bool $paquete,
        public readonly int $contrato,
        public readonly string $carpeta,
        /**
         * Qué hace este estilo con el tema.
         *
         * Las tres ranuras del tema no significan lo mismo en todos los
         * estilos: en el moderno institucional el principal pinta el menú
         * activo y los botones, y en el Handbook apenas tiñe un borde. Antes
         * el formulario de temas lo daba por hecho y rotulaba igual para
         * todos, así que mentía en dos de tres. Cada estilo lo declara aquí.
         *
         * @var array{ranuras?: array<string, array{ayuda: string, texto?: string}>, extra?: array<string, array{etiqueta: string, ayuda: string, omision: string, texto?: string}>, fijos?: array<int, array{etiqueta: string, color: string, porque: string}>}
         */
        public readonly array $tema = [],
    ) {}

    /** Ayuda de cada ranura fija, con la redacción de este estilo. */
    public const RANURAS = ['primario', 'secundario', 'acento'];

    /**
     * Qué pinta cada ranura fija en este estilo.
     *
     * @return array<string, array{ayuda: string, texto: string}>
     */
    public function ranuras(): array
    {
        $declaradas = $this->tema['ranuras'] ?? [];
        $salida = [];

        foreach (self::RANURAS as $id) {
            $salida[$id] = [
                'ayuda' => $declaradas[$id]['ayuda'] ?? 'Este estilo no declara qué hace con este color.',
                // «claro» = encima va texto blanco; «oscuro» = texto de tinta.
                'texto' => $declaradas[$id]['texto'] ?? 'claro',
                // Un estilo puede no usar una ranura: no se avisa de su
                // contraste ni se pinta como si cambiara algo.
                'usa' => $declaradas[$id]['usa'] ?? true,
            ];
        }

        return $salida;
    }

    /**
     * Los colores con los que sale de fábrica.
     *
     * Son los mismos que el CSS del estilo deja como respaldo en su `:root`,
     * declarados aquí para poder sembrar su apariencia base sin leer CSS.
     * Una prueba compara las dos fuentes, para que no se separen.
     *
     * @return array{primario: string, secundario: string, acento: string}
     */
    public function paleta(): array
    {
        $paleta = $this->tema['paleta'] ?? [];

        return [
            'primario' => $paleta['primario'] ?? '#2563EB',
            'secundario' => $paleta['secundario'] ?? '#4648D4',
            'acento' => $paleta['acento'] ?? '#A31F36',
        ];
    }

    /**
     * Qué tipografía usa, o null si trae la suya incrustada.
     *
     * El Handbook y Neo-brutalism no miran `--tipografia`: cargan sus propias
     * fuentes en `--tipografia-estilo`. Ofrecer el selector de tipografía en
     * esos dos sería ofrecer algo que no cambia nada.
     */
    public function tipografia(): ?string
    {
        $declarada = $this->tema['tipografia'] ?? 'sistema';

        return $declarada === false ? null : $declarada;
    }

    public function usaLaTipografiaDelTema(): bool
    {
        return $this->tipografia() !== null;
    }

    /**
     * Colores propios de este estilo, más allá de las tres ranuras.
     *
     * @return array<string, array{etiqueta: string, ayuda: string, omision: string, texto: string}>
     */
    public function coloresExtra(): array
    {
        $salida = [];

        foreach ($this->tema['extra'] ?? [] as $id => $datos) {
            $salida[$id] = [
                'etiqueta' => $datos['etiqueta'],
                'ayuda' => $datos['ayuda'],
                'omision' => $datos['omision'],
                'texto' => $datos['texto'] ?? 'claro',
            ];
        }

        return $salida;
    }

    /**
     * Lo que el tema no puede cambiar, y por qué.
     *
     * @return array<int, array{etiqueta: string, color: string, porque: string}>
     */
    public function coloresFijos(): array
    {
        return $this->tema['fijos'] ?? [];
    }

    /**
     * La plantilla Blade del estilo, o la compartida.
     *
     * Un estilo que solo cambia la apariencia no necesita copiar el armazón:
     * si no trae el suyo, usa el de «base». Así el marcado y los ids viven en
     * un solo lugar y un arreglo ahí los alcanza a todos.
     */
    public function plantilla(): string
    {
        return $this->tieneLoSuyo($this->vista.'.blade.php')
            ? "estilos::{$this->id}.{$this->vista}"
            : "estilos::base.{$this->vista}";
    }

    /** El JavaScript del estilo, o el compartido. */
    public function rutaDelScript(): string
    {
        return $this->tieneLoSuyo($this->script)
            ? $this->rutaDe($this->script)
            : $this->rutaCompartida($this->script);
    }

    public function usaElArmazonCompartido(): bool
    {
        return ! $this->tieneLoSuyo($this->vista.'.blade.php');
    }

    public function rutaDe(string $archivo): string
    {
        return $this->carpeta.DIRECTORY_SEPARATOR.$archivo;
    }

    private function tieneLoSuyo(string $archivo): bool
    {
        return is_file($this->rutaDe($archivo));
    }

    private function rutaCompartida(string $archivo): string
    {
        return dirname($this->carpeta).DIRECTORY_SEPARATOR.'base'.DIRECTORY_SEPARATOR.$archivo;
    }

    /**
     * La miniatura del selector, si el estilo trae una.
     *
     * Son capturas de verdad, no dibujos: se arman con el CSS real del estilo
     * y se fotografían, porque un dibujo hecho a mano se desfasa en cuanto el
     * estilo cambia. Hay que regenerarlas al tocar un estilo.
     */
    /**
     * Para qué sirve: colgarla de la dirección de la miniatura.
     *
     * La ruta que la sirve pide al navegador que la guarde un día, así que
     * sin esto una miniatura regenerada tarda 24 horas en verse. Con la fecha
     * del archivo en la URL, cambiar la imagen cambia la dirección.
     */
    public function versionDeMiniatura(): ?int
    {
        $ruta = $this->miniatura();

        return $ruta ? (filemtime($ruta) ?: null) : null;
    }

    public function miniatura(): ?string
    {
        foreach (['miniatura.webp', 'miniatura.png', 'miniatura.svg'] as $archivo) {
            if (is_file($ruta = $this->rutaDe($archivo))) {
                return $ruta;
            }
        }

        return null;
    }

    /** @return array{id: string, name: string, description: string} */
    public function comoOpcion(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nombre,
            'description' => $this->descripcion,
        ];
    }
}
