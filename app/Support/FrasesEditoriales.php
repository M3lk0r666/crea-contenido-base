<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Throwable;

/**
 * Frases del panel editorial de las pantallas de acceso (fase 6.7.5).
 *
 * El catálogo vive en resources/data/frases-autenticacion.json, separado de
 * la presentación. Es contenido de presentación: la vista lo escapa y nunca
 * lo pinta como HTML. No hay base de datos, ni administración, ni servicios
 * externos.
 *
 * Se elige una frase cada vez que se dibuja una pantalla de acceso completa
 * (recargar o pasar a otra pantalla trae otra). Para no repetir la anterior
 * se guarda en la sesión solo su identificador: nada de la persona, nada
 * sensible, ninguna cookie nueva. Cambiar el tema, mostrar la contraseña o
 * escribir no vuelven a pedir la página, así que la frase no cambia.
 *
 * Si el catálogo falta o está dañado, elegir() devuelve null y la pantalla
 * se dibuja sin frase: nunca impide entrar ni recuperar la contraseña.
 */
class FrasesEditoriales
{
    public const CLAVE_SESION = 'frase-editorial.anterior';

    public const CATEGORIAS = ['documentacion', 'escritura', 'aprendizaje', 'creatividad', 'excelencia', 'perseverancia'];

    /** @var array<string, list<array<string, mixed>>> catálogos ya leídos, por ruta */
    private static array $leidos = [];

    private readonly string $ruta;

    public function __construct(?string $ruta = null)
    {
        $this->ruta = $ruta ?? resource_path('data/frases-autenticacion.json');
    }

    /**
     * Las frases válidas del catálogo. Una entrada sin identificador, sin
     * texto, con categoría o tipo desconocidos, o histórica sin autor y
     * obra, se descarta.
     *
     * @return list<array<string, mixed>>
     */
    public function catalogo(): array
    {
        if (array_key_exists($this->ruta, self::$leidos)) {
            return self::$leidos[$this->ruta];
        }

        $frases = [];

        try {
            $datos = is_file($this->ruta) ? json_decode((string) file_get_contents($this->ruta), true) : null;

            foreach ((is_array($datos) ? ($datos['frases'] ?? []) : []) as $frase) {
                if ($this->esValida($frase)) {
                    $frases[] = $frase;
                }
            }
        } catch (Throwable) {
            $frases = [];
        }

        return self::$leidos[$this->ruta] = $frases;
    }

    /**
     * Una frase para la pantalla que se va a dibujar, distinta de la última
     * mostrada en esta sesión cuando hay más de una. Null si no hay catálogo.
     *
     * @return array<string, mixed>|null
     */
    public function elegir(?Session $sesion = null): ?array
    {
        $frases = $this->catalogo();

        if ($frases === []) {
            return null;
        }

        $anterior = $sesion?->get(self::CLAVE_SESION);
        $candidatas = array_values(array_filter($frases, fn (array $f) => $f['id'] !== $anterior));

        if ($candidatas === []) {
            $candidatas = $frases;
        }

        $frase = $candidatas[$this->azar(count($candidatas))];
        $sesion?->put(self::CLAVE_SESION, $frase['id']);

        return $frase;
    }

    /** Índice al azar entre 0 y $cuantas - 1 (las pruebas lo fijan). */
    protected function azar(int $cuantas): int
    {
        return random_int(0, $cuantas - 1);
    }

    /** Vacía la memoria de catálogos leídos (pruebas). */
    public static function olvidar(): void
    {
        self::$leidos = [];
    }

    private function esValida(mixed $frase): bool
    {
        if (! is_array($frase)) {
            return false;
        }

        foreach (['id', 'texto', 'categoria', 'tipo'] as $campo) {
            if (! is_string($frase[$campo] ?? null) || trim($frase[$campo]) === '') {
                return false;
            }
        }

        if (! in_array($frase['categoria'], self::CATEGORIAS, true) || ! in_array($frase['tipo'], ['original', 'historica'], true)) {
            return false;
        }

        if ($frase['tipo'] === 'historica') {
            return is_string($frase['autor'] ?? null) && trim($frase['autor']) !== ''
                && is_string($frase['obra'] ?? null) && trim($frase['obra']) !== '';
        }

        // Las reflexiones originales no se atribuyen a nadie.
        return ($frase['autor'] ?? null) === null;
    }
}
